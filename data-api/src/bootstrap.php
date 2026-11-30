<?php
declare(strict_types=1);

function api_json(int $status, array $body): void {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function api_ok(array $data, int $status = 200): void {
    api_json($status, ['ok' => true, 'data' => $data]);
}

function api_error(int $status, string $code, string $message): void {
    api_json($status, [
        'ok' => false,
        'error' => ['code' => $code, 'message' => $message]
    ]);
}

require dirname(__DIR__) . '/config.php';

function api_db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        if (!is_file(DB_PATH)) {
            api_error(503, 'DATABASE_UNAVAILABLE', 'Database unavailable');
        }
        try {
            $pdo = new PDO('sqlite:' . DB_PATH);
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
            $pdo->exec('PRAGMA foreign_keys = ON');
        } catch (Throwable $e) {
            api_error(503, 'DATABASE_UNAVAILABLE', 'Database unavailable');
        }
    }
    return $pdo;
}

function api_require_token(): void {
    $received = $_SERVER['HTTP_X_API_TOKEN'] ?? '';
    if (!is_string($received) || !hash_equals(API_TOKEN, $received)) {
        api_error(401, 'UNAUTHORIZED', 'Invalid service token');
    }
}

function api_require_method(string $method): void {
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== $method) {
        header('Allow: ' . $method);
        api_error(405, 'METHOD_NOT_ALLOWED', 'Method not allowed');
    }
}

function api_read_json(): array {
    $raw = file_get_contents('php://input');
    $data = json_decode($raw ?: '', true);
    if (!is_array($data)) {
        api_error(400, 'INVALID_JSON', 'Invalid JSON body');
    }
    return $data;
}