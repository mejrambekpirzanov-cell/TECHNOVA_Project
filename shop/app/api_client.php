<?php
declare(strict_types=1);

// Конфигурация API хранится вне публичной папки сайта.
require_once 'C:/xamppp/TECHNOVA_Data_API/config.php';

define('API_BASE_URL', 'http://127.0.0.1:8081/v1');

function api_request(string $endpoint, string $method = 'GET', ?array $data = null): array {
    $url = API_BASE_URL . '/' . ltrim($endpoint, '/');

    $ch = curl_init($url);

    $headers = [
        'X-API-Token: ' . API_TOKEN,
        'Accept: application/json'
    ];

    $options = [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_TIMEOUT => 15,
        CURLOPT_CUSTOMREQUEST => $method
    ];

    if ($data !== null) {
        $headers[] = 'Content-Type: application/json; charset=utf-8';
        $options[CURLOPT_HTTPHEADER] = $headers;
        $options[CURLOPT_POSTFIELDS] = json_encode(
            $data,
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
        );
    }

    curl_setopt_array($ch, $options);

    $response = curl_exec($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);

    curl_close($ch);

    if ($response === false) {
        throw new RuntimeException('API недоступен: ' . $error);
    }

    $result = json_decode($response, true);

    if (!is_array($result)) {
        throw new RuntimeException('API вернул некорректный JSON.');
    }

    if ($status < 200 || $status >= 300 || empty($result['ok'])) {
        $message = $result['error']['message'] ?? 'Ошибка API';
        throw new RuntimeException($message, $status);
    }

    return $result['data'] ?? [];
}
