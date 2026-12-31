<?php

declare(strict_types=1);

namespace App\Tests\Service;

use PHPUnit\Framework\TestCase;

final class PhpFloorConsistencyTest extends TestCase
{
    /**
     * Canonical files where any 8.5.x patch literal must match the floor in composer.json.
     * Excludes CHANGELOG.md history, composer.lock (generated), test rejection fixtures,
     * and the separate portable runtime pin in scripts/download-portable-runtime.
     *
     * @var list<string>
     */
    private const CANONICAL_DOC_ALLOWLIST = [
        'CONTRIBUTING.md',
        'documentation/development/index.md',
        'documentation/github-actions.md',
        'documentation/setup/index.md',
        'documentation/setup/linux-wsl.md',
        'documentation/setup/macos.md',
        'documentation/setup/phar.md',
        '.cursor/PROJECT_CONTEXT.md',
        '.github/actions/stud-cli-setup/action.yml',
    ];

    public function testComposerPlatformMatchesRequirePhp(): void
    {
        $composer = $this->readComposerJson();
        $floor = $this->extractPhpFloor($composer);

        self::assertSame($floor, $composer['config']['platform']['php'] ?? null);
    }

    public function testGeneratedAppConfigMatchesComposerPhpFloor(): void
    {
        $floor = $this->extractPhpFloor($this->readComposerJson());
        $appConfig = require $this->repoRoot() . '/src/config/app.php';

        self::assertIsArray($appConfig);
        self::assertSame($floor, $appConfig['php_minimum'] ?? null);
    }

    public function testPortableRuntimePinIsAtLeastPhpFloor(): void
    {
        $floor = $this->extractPhpFloor($this->readComposerJson());
        $runtimeVersion = $this->extractPortableRuntimePin();

        self::assertTrue(
            version_compare($runtimeVersion, $floor, '>='),
            sprintf('Portable runtime pin %s must be >= PHP floor %s.', $runtimeVersion, $floor),
        );
    }

    public function testPortableRuntimeDocMatchesRuntimePin(): void
    {
        $runtimeVersion = $this->extractPortableRuntimePin();
        [$major, $minor] = explode('.', $runtimeVersion);
        $pattern = '/\b' . preg_quote("{$major}.{$minor}.", '/') . '\d+\b/';

        $content = file_get_contents($this->repoRoot() . '/documentation/stud-portable-prototype.md');
        self::assertIsString($content);
        preg_match_all($pattern, $content, $matches);
        self::assertNotEmpty($matches[0]);

        foreach ($matches[0] as $found) {
            self::assertSame(
                $runtimeVersion,
                $found,
                "Drifting portable runtime version '{$found}' in documentation/stud-portable-prototype.md; expected '{$runtimeVersion}'.",
            );
        }
    }

    public function testStandaloneInstallerMatchesComposerPhpFloor(): void
    {
        $floor = $this->extractPhpFloor($this->readComposerJson());
        $script = file_get_contents($this->repoRoot() . '/setup-stud.sh');
        self::assertIsString($script);

        self::assertSame(1, preg_match('/^MIN_PHP_VERSION="(\d+\.\d+\.\d+)"/m', $script, $matches));
        self::assertSame($floor, $matches[1]);
    }

    public function testCanonicalDocsHaveNoDriftingPatchLiterals(): void
    {
        $floor = $this->extractPhpFloor($this->readComposerJson());
        [$major, $minor] = explode('.', $floor);
        $pattern = '/\b' . preg_quote("{$major}.{$minor}.", '/') . '\d+\b/';

        foreach (self::CANONICAL_DOC_ALLOWLIST as $relativePath) {
            $content = file_get_contents($this->repoRoot() . '/' . $relativePath);
            self::assertIsString($content, "Missing allowlisted file: {$relativePath}");
            preg_match_all($pattern, $content, $matches);

            foreach ($matches[0] as $found) {
                self::assertSame(
                    $floor,
                    $found,
                    "Drifting PHP version literal '{$found}' in {$relativePath}; expected '{$floor}' from composer.json.",
                );
            }
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function readComposerJson(): array
    {
        $raw = file_get_contents($this->repoRoot() . '/composer.json');
        self::assertIsString($raw);
        $decoded = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($decoded);

        return $decoded;
    }

    /**
     * @param array<string, mixed> $composer
     */
    private function extractPhpFloor(array $composer): string
    {
        $constraint = $composer['require']['php'] ?? null;
        self::assertIsString($constraint);
        self::assertSame(1, preg_match('/^>=(\d+\.\d+\.\d+)$/', $constraint, $matches));

        return $matches[1];
    }

    private function extractPortableRuntimePin(): string
    {
        $script = file_get_contents($this->repoRoot() . '/scripts/download-portable-runtime');
        self::assertIsString($script);
        self::assertSame(1, preg_match('/^RUNTIME_PHP_VERSION="(\d+\.\d+\.\d+)"/m', $script, $matches));

        return $matches[1];
    }

    private function repoRoot(): string
    {
        return dirname(__DIR__, 2);
    }
}
