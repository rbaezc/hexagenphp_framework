<?php
namespace HexaGen\Core\Queue;

/**
 * Encodes jobs to store them in the queue.
 *
 * Format: "hg1:<base64(serialize(job))>:<hmac-sha256>"
 *
 * - base64: serialize() produces NUL bytes for private/protected properties;
 *   PostgreSQL rejects/truncates them in TEXT columns and the job got corrupted.
 * - HMAC with APP_KEY: unserialize() on untrusted data allows object
 *   injection. Only payloads signed by this application are unserialized, so
 *   someone with write access to the jobs table or to Redis cannot
 *   inject arbitrary objects.
 */
final class JobPayload
{
    private const PREFIX = 'hg1';

    public static function encode(Job $job): string
    {
        $body = base64_encode(serialize($job));
        return self::PREFIX . ':' . $body . ':' . self::sign($body);
    }

    public static function decode(string $payload): Job
    {
        $parts = explode(':', $payload);
        if (count($parts) !== 3 || $parts[0] !== self::PREFIX) {
            throw new \RuntimeException('Job payload in an unrecognized format.');
        }

        [, $body, $signature] = $parts;
        if (!hash_equals(self::sign($body), $signature)) {
            throw new \RuntimeException('Invalid signature in the job payload.');
        }

        $raw = base64_decode($body, true);
        $job = $raw === false ? false : unserialize($raw);

        if (!$job instanceof Job) {
            throw new \RuntimeException('The payload does not contain a valid Job.');
        }

        return $job;
    }

    private static function sign(string $body): string
    {
        $key = (string) getenv('APP_KEY');
        if ($key === '') {
            throw new \RuntimeException('APP_KEY is not set; it is required to sign queue jobs.');
        }
        return hash_hmac('sha256', $body, $key);
    }
}
