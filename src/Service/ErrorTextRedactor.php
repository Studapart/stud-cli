<?php

declare(strict_types=1);

namespace App\Service;

use App\Config\SecretKeyPolicy;

/**
 * Redacts secrets, tokens, and credentials from free-text error messages and stack traces.
 */
final class ErrorTextRedactor
{
    private const PLACEHOLDER = SecretKeyPolicy::REDACTED_PLACEHOLDER;

    /**
     * @var list<array{pattern: string, replacement: string}>
     */
    private const RULES = [
        // Authorization headers (Bearer / Basic / Token)
        [
            'pattern' => '/\b(Bearer|Basic|Token)\s+[A-Za-z0-9\-._~+\/]+=*/i',
            'replacement' => '$1 ' . self::PLACEHOLDER,
        ],
        // Credentials embedded in URLs: https://user:pass@host
        [
            'pattern' => '/(https?:\/\/)([^:@\s\/]+):([^@\s\/]+)@/i',
            'replacement' => '$1' . self::PLACEHOLDER . '@',
        ],
        // Sensitive query parameters in URLs
        [
            'pattern' => '/([?&](?:[a-z0-9_]*?(?:token|secret|password|passwd|api_?key|auth)[a-z0-9_]*)=)([^&\s#]+)/i',
            'replacement' => '$1' . self::PLACEHOLDER,
        ],
        // Key=value or Key: value pairs for secret names
        [
            'pattern' => '/(\b[a-z0-9_]*?(?:token|secret|password|passwd|api_?key|authorization)\b\s*[:=]\s*)(["\']?)([^\s"\',;\]}]+)\2/i',
            'replacement' => '$1$2' . self::PLACEHOLDER . '$2',
        ],
    ];

    public function redact(string $text): string
    {
        if ($text === '') {
            return '';
        }

        $redacted = $text;
        foreach (self::RULES as $rule) {
            $result = preg_replace($rule['pattern'], $rule['replacement'], $redacted);
            if ($result !== null) {
                $redacted = $result;
            }
        }

        return $redacted;
    }
}
