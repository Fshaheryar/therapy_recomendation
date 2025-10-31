<?php
/**
 * Configuration (with optional hardcoded secrets).
 * Prefer environment variables. If you **must** hardcode for a quick test,
 * fill the *_HARDCODE constants below. Leaving them blank falls back to getenv().
 *
 * SECURITY NOTE: Hardcoding secrets in files is risky on shared hosting.
 * Remove the hardcoded key after testing.
 */

declare(strict_types=1);

const OPENROUTER_BASE_URL = 'https://openrouter.ai/api/v1';

/**
 * ========= HARD-CODE HERE FOR QUICK TESTING =========
 * Put your key between the quotes. Example: 'sk-or-v1-XYZ...'
 * Leave as '' to use environment variables instead.
 */
const OPENROUTER_API_KEY_HARDCODE = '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';
const OPENROUTER_MODEL_HARDCODE   = 'openai/gpt-4o'; // or 'openrouter/auto'
const APP_ENV_HARDCODE            = 'production'; // 'production' or 'development'
/**
 * ====================================================
 */

/**
 * Resolve a setting: hardcoded value wins if non-empty; else getenv(); else default.
 */
function app_setting(string $name, string $default = ''): string
{
    static $hardcoded = [
        'OPENROUTER_API_KEY' => OPENROUTER_API_KEY_HARDCODE,
        'OPENROUTER_MODEL'   => OPENROUTER_MODEL_HARDCODE,
        'APP_ENV'            => APP_ENV_HARDCODE,
    ];
    $val = $hardcoded[$name] ?? '';
    if (is_string($val) && $val !== '') {
        return $val;
    }
    $env = getenv($name);
    return is_string($env) && $env !== '' ? $env : $default;
}

/** Helpers used by api.php */
function get_openrouter_api_key(): string { return app_setting('OPENROUTER_API_KEY', ''); }
function get_openrouter_model(): string   { return app_setting('OPENROUTER_MODEL', 'openai/gpt-4o'); }
function get_app_env(): string            { return app_setting('APP_ENV', 'development'); }

/** Common security headers */
function apply_security_headers(): void {
    // Allow self + jsdelivr for Chart.js
    header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; style-src 'self'; script-src 'self' https://cdn.jsdelivr.net; connect-src 'self'; base-uri 'none'; form-action 'self'; frame-ancestors 'none'");
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: no-referrer');
    header('X-Frame-Options: DENY');

    // CORS (demo): allow same-origin; fallback * for hPanel previews
    if (isset($_SERVER['HTTP_ORIGIN'])) {
        header('Access-Control-Allow-Origin: ' . $_SERVER['HTTP_ORIGIN']);
        header('Vary: Origin');
    } else {
        header('Access-Control-Allow-Origin: *');
    }
    header('Access-Control-Allow-Methods: POST, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type');
}
