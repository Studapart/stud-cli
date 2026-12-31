<?php

declare(strict_types=1);

namespace App\Tests\Service;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Process\Process;

final class CheckPhpFloorScriptTest extends TestCase
{
    public function testRejectsAnUnpatchedLine(): void
    {
        $floor = $this->composerPhpFloor();

        foreach ($this->unpatchedVersionsFor($floor) as $version) {
            $process = $this->runFloor($version);

            self::assertSame(1, $process->getExitCode(), $version);
            self::assertStringContainsString("PHP {$floor} or newer is required.", $process->getErrorOutput());
        }
    }

    public function testAcceptsAPatchedLine(): void
    {
        $floor = $this->composerPhpFloor();

        foreach ([$floor, '8.6.0'] as $version) {
            $process = $this->runFloor($version);

            self::assertSame(0, $process->getExitCode(), $process->getErrorOutput() . ' ' . $version);
        }
    }

    /**
     * @return list<string>
     */
    private function unpatchedVersionsFor(string $floor): array
    {
        $versions = ['8.3.21', '8.4.27'];
        [$major, $minor, $patch] = array_map('intval', explode('.', $floor));
        if ($patch > 0) {
            $versions[] = sprintf('%d.%d.%d', $major, $minor, $patch - 1);
        } elseif ($minor > 0) {
            $versions[] = sprintf('%d.%d.99', $major, $minor - 1);
        }

        return $versions;
    }

    private function composerPhpFloor(): string
    {
        $composer = json_decode((string) file_get_contents(dirname(__DIR__, 2) . '/composer.json'), true, 512, JSON_THROW_ON_ERROR);

        return ltrim((string) $composer['require']['php'], '>=');
    }

    private function runFloor(string $version): Process
    {
        $process = new Process([
            PHP_BINARY,
            dirname(__DIR__, 2) . '/scripts/check-php-floor.php',
            $version,
        ]);
        $process->run();

        return $process;
    }
}
