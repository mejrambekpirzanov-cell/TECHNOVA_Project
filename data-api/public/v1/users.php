<?php
require dirname(__DIR__, 2) . '/src/bootstrap.php';
api_require_method('GET');
api_require_token();

try {
    $q = api_db()->query("SELECT id, name, group_code, behavior FROM users ORDER BY id");
    api_ok($q->fetchAll());
} catch (Throwable $e) {
    api_error(500, 'SERVER_ERROR', 'Could not load users');
}