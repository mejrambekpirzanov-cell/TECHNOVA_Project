<?php
require dirname(__DIR__, 2) . '/src/bootstrap.php';
api_require_method('GET');
api_require_token();

try {
    $pdo = api_db();
    $groups = $pdo->query("SELECT * FROM groups ORDER BY id")->fetchAll();
    $members = $pdo->query("
        SELECT user_id, group_id, weight
        FROM user_groups
        ORDER BY group_id, user_id
    ")->fetchAll();

    api_ok([
        'groups' => $groups,
        'memberships' => $members
    ]);
} catch (Throwable $e) {
    api_error(500, 'SERVER_ERROR', 'Could not load groups');
}