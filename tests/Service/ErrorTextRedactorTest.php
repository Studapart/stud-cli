<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Config\SecretKeyPolicy;
use App\Service\ErrorTextRedactor;
use PHPUnit\Framework\TestCase;

final class ErrorTextRedactorTest extends TestCase
{
    private ErrorTextRedactor $redactor;

    protected function setUp(): void
    {
        parent::setUp();
        $this->redactor = new ErrorTextRedactor();
    }

    public function testReturnsEmptyStringUnchanged(): void
    {
        self::assertSame('', $this->redactor->redact(''));
    }

    public function testRedactsAuthorizationHeaders(): void
    {
        $input = 'HTTP 401 with Authorization: Bearer ghp_secretToken123 and Basic dXNlcjpwYXNz';
        $result = $this->redactor->redact($input);

        self::assertStringNotContainsString('ghp_secretToken123', $result);
        self::assertStringNotContainsString('dXNlcjpwYXNz', $result);
        self::assertStringContainsString(SecretKeyPolicy::REDACTED_PLACEHOLDER, $result);
    }

    public function testRedactsUrlCredentialsAndQueryTokens(): void
    {
        $input = 'Failed calling https://alice:s3cr3t@jira.example.com/api?api_token=tok_999&foo=bar';
        $result = $this->redactor->redact($input);

        self::assertStringNotContainsString('alice:s3cr3t', $result);
        self::assertStringNotContainsString('tok_999', $result);
        self::assertStringContainsString('foo=bar', $result);
    }

    public function testRedactsKeyValueSecretPairs(): void
    {
        $input = 'Config error: JIRA_API_TOKEN="my-secret" password=hunter2 normal=ok';
        $result = $this->redactor->redact($input);

        self::assertStringNotContainsString('my-secret', $result);
        self::assertStringNotContainsString('hunter2', $result);
        self::assertStringContainsString('normal=ok', $result);
    }
}
