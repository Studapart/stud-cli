<?php

declare(strict_types=1);

namespace App\Tests\Service;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\Process\Process;

class BuildPharScriptTest extends TestCase
{
    private const HTTP_CLIENT_TRAIT = 'vendor/symfony/http-client/HttpClientTrait.php';

    private string $repoRoot;

    private string $workspace;

    protected function setUp(): void
    {
        $this->repoRoot = dirname(__DIR__, 2);
        $this->workspace = sys_get_temp_dir() . '/build-phar-' . bin2hex(random_bytes(6));
    }

    protected function tearDown(): void
    {
        (new Filesystem())->remove($this->workspace);
    }

    public function testDryRunRepacksWithoutDownloadingTheCastorPhar(): void
    {
        $process = new Process(
            [
                $this->repoRoot . '/scripts/build-phar',
                '--version',
                '4.0.0-dev',
                '--output',
                $this->repoRoot . '/.cursor/tmp/stud-dry-run.phar',
                '--dry-run',
            ],
            $this->repoRoot
        );
        $process->mustRun();

        self::assertSame(
            "repack_args=--logo-file src/repack/logo.php --app-name stud --app-version 4.0.0-dev\n",
            $process->getOutput()
        );
    }

    public function testBuildLoadsCastorFromTheProjectDependencies(): void
    {
        $process = $this->runBuild([self::HTTP_CLIENT_TRAIT]);

        self::assertSame(0, $process->getExitCode(), $process->getErrorOutput());
        self::assertStringContainsString('project autoloader', $process->getOutput());
        self::assertFileExists($this->workspace . '/dist/stud.phar');
        self::assertDirectoryDoesNotExist($this->workspace . '/.castor-vendor');
    }

    public function testBuildRejectsASecondDependencyTree(): void
    {
        $this->assertBuildRejected($this->runBuild([self::HTTP_CLIENT_TRAIT, '.castor-src/' . self::HTTP_CLIENT_TRAIT]));
    }

    public function testBuildRejectsAnUnreadablePhar(): void
    {
        $this->assertBuildRejected($this->runBuild([]));
    }

    /**
     * Runs the real script in a workspace where a fake Castor writes the PHAR.
     *
     * @param list<string> $pharEntries files in the PHAR; an empty list writes a file that is not a PHAR
     */
    private function runBuild(array $pharEntries): Process
    {
        $filesystem = new Filesystem();
        $filesystem->copy($this->repoRoot . '/scripts/build-phar', $this->workspace . '/scripts/build-phar');
        $filesystem->dumpFile($this->workspace . '/vendor/autoload.php', "<?php echo 'project autoloader';");
        $filesystem->dumpFile($this->workspace . '/entries.json', json_encode($pharEntries, JSON_THROW_ON_ERROR));
        $filesystem->dumpFile($this->workspace . '/fake-castor.php', <<<'PHP'
<?php
require '.castor-vendor/vendor/autoload.php';
$entries = json_decode(file_get_contents('entries.json'), true);
if ($entries === []) {
    file_put_contents('stud.linux-amd64.phar', 'garbage');
    exit(0);
}
$phar = new Phar('stud.linux-amd64.phar');
foreach ($entries as $entry) {
    $phar[$entry] = '<?php';
}
PHP);
        $this->writeExecutable('vendor/bin/castor', 'exec "' . PHP_BINARY . '" -dphar.readonly=0 fake-castor.php');
        $this->writeExecutable('bin/composer', 'exit 0');
        $this->writeExecutable('bin/box', 'exit 0');

        $process = new Process(
            [$this->workspace . '/scripts/build-phar', '--version', '4.0.0-dev', '--output', $this->workspace . '/dist/stud.phar'],
            $this->workspace,
            ['PATH' => $this->workspace . '/bin:' . getenv('PATH')]
        );
        $process->run();

        return $process;
    }

    private function writeExecutable(string $path, string $body): void
    {
        $filesystem = new Filesystem();
        $filesystem->dumpFile($this->workspace . '/' . $path, "#!/usr/bin/env sh\n{$body}\n");
        $filesystem->chmod($this->workspace . '/' . $path, 0755);
    }

    private function assertBuildRejected(Process $process): void
    {
        self::assertSame(1, $process->getExitCode());
        self::assertStringContainsString('exactly one dependency tree', $process->getErrorOutput());
        self::assertFileDoesNotExist($this->workspace . '/dist/stud.phar');
        self::assertFileDoesNotExist($this->workspace . '/stud.linux-amd64.phar');
        self::assertDirectoryDoesNotExist($this->workspace . '/.castor-vendor');
    }
}
