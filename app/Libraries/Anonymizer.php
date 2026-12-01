<?php

namespace App\Libraries;

/**
 * PII redaction ported from the Sting9 Go anonymizer.
 */
class Anonymizer
{
    public function anonymize(string $content): string
    {
        $result = $content;

        $result = preg_replace('/\b\d{3}-\d{2}-\d{4}\b/', '[SSN_REDACTED]', $result) ?? $result;
        $result = preg_replace('/\b(?:\d{4}[-\s]?){3}\d{4}(?:\d{0,3})?\b|\b\d{13,19}\b/', '[CC_REDACTED]', $result) ?? $result;
        $result = preg_replace('/(?:Account|Acct|Account\s*#|Acct\s*#|Account\s*Number|A\/C)\s*:?\s*\d{8,16}\b/i', '[ACCOUNT_REDACTED]', $result) ?? $result;
        $result = preg_replace('/\b[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+\.[A-Za-z]{2,}\b/', '[EMAIL_REDACTED]', $result) ?? $result;
        $result = preg_replace('/(?:\+?1[-.\s]?)?\(?[0-9]{3}\)?[-.\s]?[0-9]{3}[-.\s]?[0-9]{4}\b|\b[0-9]{3}[-.\s][0-9]{4}\b/', '[PHONE_REDACTED]', $result) ?? $result;
        $result = preg_replace('/(?i)\b(?:[0-9a-f]{1,4}:){7}[0-9a-f]{1,4}\b|(?:[0-9a-f]{1,4}:)*:(?:[0-9a-f]{1,4}:)*[0-9a-f]{1,4}\b/', '[IP_REDACTED]', $result) ?? $result;

        $result = preg_replace_callback('/\b(?:[0-9]{1,3}\.){3}[0-9]{1,3}\b/', static function (array $m): string {
            $ip = $m[0];
            if ($ip === '127.0.0.1' || $ip === '0.0.0.0' || str_starts_with($ip, '192.168.') || str_starts_with($ip, '10.')) {
                return $ip;
            }

            return '[IP_REDACTED]';
        }, $result) ?? $result;

        $result = preg_replace('/\b\d+\s+[A-Za-z0-9\s,]+(?:Street|St|Avenue|Ave|Road|Rd|Boulevard|Blvd|Lane|Ln|Drive|Dr|Court|Ct|Circle|Cir|Way)\b/i', '[ADDRESS_REDACTED]', $result) ?? $result;

        return $result;
    }

    /**
     * @return list<string>
     */
    public function extractUrls(string $content): array
    {
        preg_match_all('#https?://[^\s<>"{}|\\\\^`\[\]]+#', $content, $matches);
        $urls = $matches[0] ?? [];

        return array_values(array_unique($urls));
    }
}
