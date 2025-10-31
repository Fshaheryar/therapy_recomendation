<?php
declare(strict_types=1);

/**
 * Simple file-based bucket: one request per 3 seconds per IP.
 * Throws 429 on violation.
 */
final class RateLimiter
{
    private const WINDOW = 3; // seconds
    private string $dir;

    public function __construct(?string $dir = null)
    {
        $this->dir = $dir ?: sys_get_temp_dir();
    }

    public function assertAllowed(string $ip): void
    {
        $safeIp = preg_replace('/[^a-zA-Z0-9_\-\.]/','_', $ip) ?: 'unknown';
        $file = $this->dir . DIRECTORY_SEPARATOR . "therapy_demo_rate_" . $safeIp;

        $now = time();
        $last = @file_exists($file) ? (int)@file_get_contents($file) : 0;
        if ($last && ($now - $last) < self::WINDOW) {
            http_response_code(429);
            header('Content-Type: application/json');
            echo json_encode(['ok'=>false, 'error'=>'Too many requests. Please wait a moment.']);
            exit;
        }
        @file_put_contents($file, (string)$now);
    }
}
