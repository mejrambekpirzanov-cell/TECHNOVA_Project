<?php
require dirname(__DIR__, 2) . '/src/bootstrap.php';
api_require_method('GET');
api_require_token();

try {
    $pdo = api_db();
    $preferences = $pdo->query("SELECT * FROM preferences ORDER BY id")->fetchAll();

    $result = ['preferences' => $preferences];

    if (isset($_GET['user_id'])) {
        $userId = trim((string)$_GET['user_id']);
        if ($userId === '' || strlen($userId) > 50) {
            api_error(400, 'INVALID_USER_ID', 'Invalid user_id');
        }

        $stmt = $pdo->prepare("
            SELECT preference_id, value, updated_at
            FROM user_preferences
            WHERE user_id = ?
            ORDER BY preference_id
        ");
        $stmt->execute([$userId]);
        $result['user_preferences'] = $stmt->fetchAll();
    }

    api_ok($result);
} catch (Throwable $e) {
    api_error(500, 'SERVER_ERROR', 'Could not load preferences');
}