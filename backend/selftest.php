<?php
declare(strict_types=1);
require_once __DIR__ . '/config.php';

header('Content-Type: application/json');

$checks = [
  'php_version_ok' => version_compare(PHP_VERSION, '8.1.0', '>='),
  'curl_loaded'    => extension_loaded('curl'),
  'json_loaded'    => extension_loaded('json'),
  'api_key_present'=> get_openrouter_api_key() !== '',
];

echo json_encode([
  'ok' => !in_array(false, $checks, true),
  'php_version' => PHP_VERSION,
  'checks' => $checks,
]);
