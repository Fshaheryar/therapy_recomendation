<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';

final class OpenRouterClient
{
    private string $apiKey;
    private string $model;
    private string $baseUrl;

    public function __construct(string $apiKey, string $model, string $baseUrl = OPENROUTER_BASE_URL)
    {
        $this->apiKey = $apiKey;
        $this->model  = $model;
        $this->baseUrl = rtrim($baseUrl, '/');
    }

    /**
     * @param array<int,array<string,string>> $messages
     * @param array<string,string>|null $response_format e.g. ["type" => "json_object"]
     * @return array<mixed> Parsed JSON response from OpenRouter
     * @throws RuntimeException on HTTP or cURL error
     */
    public function complete(array $messages, ?array $response_format = null): array
    {
        $url = $this->baseUrl . '/chat/completions';

        $payload = [
            'model' => $this->model,
            'messages' => $messages,
            'temperature' => 0.2,
        ];

        if ($response_format !== null) {
            $payload['response_format'] = $response_format;
        }

        $ch = curl_init($url);
        if ($ch === false) {
            throw new \RuntimeException('Failed to init cURL');
        }

        $headers = [
            'Authorization: Bearer ' . $this->apiKey,
            'HTTP-Referer: http://localhost', // placeholder
            'X-Title: Therapy Recommender Demo',
            'Content-Type: application/json',
        ];

        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 30,
        ]);

        $raw = curl_exec($ch);
        $errNo = curl_errno($ch);
        $http = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        if ($errNo) {
            $err = curl_error($ch);
            curl_close($ch);
            throw new \RuntimeException('cURL error: ' . $err);
        }
        curl_close($ch);

        if ($http < 200 || $http >= 300) {
            // Bubble up details (but do not leak API key)
            $snippet = is_string($raw) ? substr($raw, 0, 400) : '';
            throw new \RuntimeException("OpenRouter HTTP $http: $snippet");
        }

        $json = json_decode((string)$raw, true);
        if (!is_array($json)) {
            throw new \RuntimeException('Invalid JSON from OpenRouter');
        }

        return $json;
    }
}
