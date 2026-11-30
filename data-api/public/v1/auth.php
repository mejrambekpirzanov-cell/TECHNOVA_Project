<?php
declare(strict_types=1);

require_once __DIR__ . '/../../src/bootstrap.php';

api_require_token();
api_require_method('POST');

$data = api_read_json();

$login = $data['login'] ?? null;
$password = $data['password'] ?? null;

if (!is_string($login) || trim($login) === '' ||
    !is_string($password) || $password === '') {
    api_error(400, 'VALIDATION_ERROR', 'Login and password are required');
}

if (strlen($login) > 50 || strlen($password) > 200) {
    api_error(400, 'VALIDATION_ERROR', 'Invalid login or password length');
}

try {
    $pdo = api_db();

    $stmt = $pdo->prepare(
        'SELECT id, name, password_hash, group_code, behavior
         FROM users
         WHERE id = :login
         LIMIT 1'
    );

    $stmt->execute([':login' => trim($login)]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password_hash'])) {
        api_error(401, 'INVALID_CREDENTIALS', 'Invalid login or password');
    }

    api_ok([
        'user' => [
            'id' => $user['id'],
            'name' => $user['name'],
            'group_code' => $user['group_code'],
            'behavior' => $user['behavior']
        ]
    ]);
} catch (Throwable $e) {
    api_error(500, 'INTERNAL_ERROR', 'Internal server error');
}
