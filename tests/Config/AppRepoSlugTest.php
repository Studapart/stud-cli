<?php

declare(strict_types=1);

namespace App\Tests\Config;

use PHPUnit\Framework\TestCase;

final class AppRepoSlugTest extends TestCase
{
    public function testUpdateAndInstallReadReleasesFromHousinganywhere(): void
    {
        $root = dirname(__DIR__, 2);
        $config = require $root . '/src/config/app.php';

        self::assertSame('housinganywhere/stud-cli', $config['repo_slug']);
        self::assertStringContainsString(
            "'repo_slug' => 'housinganywhere/stud-cli'",
            (string) file_get_contents($root . '/scripts/dump-config.php'),
        );

        $setup = (string) file_get_contents($root . '/setup-stud.sh');
        self::assertStringContainsString('https://github.com/housinganywhere/stud-cli', $setup);
        self::assertStringContainsString('https://api.github.com/repos/housinganywhere/stud-cli/releases/latest', $setup);
        self::assertStringNotContainsString('https://github.com/Studapart/stud-cli', $setup);
        self::assertStringNotContainsString('https://api.github.com/repos/Studapart/stud-cli/releases/latest', $setup);
    }
}
