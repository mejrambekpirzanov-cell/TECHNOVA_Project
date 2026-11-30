<?php
require dirname(__DIR__, 2) . '/src/bootstrap.php';

api_require_token();

$pdo = api_db();
$method = $_SERVER['REQUEST_METHOD'] ?? '';

if ($method === 'GET') {
    $userId = isset($_GET['user_id'])
        ? trim((string)$_GET['user_id'])
        : '';

    $limit = isset($_GET['limit'])
        ? filter_var($_GET['limit'], FILTER_VALIDATE_INT)
        : 100;

    if ($limit === false || $limit < 1 || $limit > 500) {
        api_error(400, 'INVALID_LIMIT', 'Limit must be from 1 to 500');
    }

    try {
        if ($userId !== '') {
            $check = $pdo->prepare("SELECT id FROM users WHERE id = ?");
            $check->execute([$userId]);

            if (!$check->fetch()) {
                api_error(404, 'USER_NOT_FOUND', 'User not found');
            }

            $stmt = $pdo->prepare("
                SELECT id, session_id, user_id, product_id,
                       event_type, details, created_at
                FROM events
                WHERE user_id = ?
                ORDER BY created_at DESC, id
                LIMIT ?
            ");
            $stmt->bindValue(1, $userId);
            $stmt->bindValue(2, $limit, PDO::PARAM_INT);
            $stmt->execute();
        } else {
            $stmt = $pdo->prepare("
                SELECT id, session_id, user_id, product_id,
                       event_type, details, created_at
                FROM events
                ORDER BY created_at DESC, id
                LIMIT ?
            ");
            $stmt->bindValue(1, $limit, PDO::PARAM_INT);
            $stmt->execute();
        }

        api_ok($stmt->fetchAll());
    } catch (Throwable $e) {
        api_error(500, 'SERVER_ERROR', 'Could not load events');
    }
}

if ($method === 'POST') {
    $data = api_read_json();

    $id = isset($data['id']) ? trim((string)$data['id']) : '';
    $userId = isset($data['user_id']) ? trim((string)$data['user_id']) : '';
    $productId = isset($data['product_id']) && $data['product_id'] !== null
        ? trim((string)$data['product_id'])
        : null;
    $sessionId = isset($data['session_id']) && $data['session_id'] !== null
        ? trim((string)$data['session_id'])
        : null;
    $eventType = isset($data['event_type'])
        ? trim((string)$data['event_type'])
        : '';
    $details = isset($data['details'])
        ? trim((string)$data['details'])
        : '';
    $createdAt = isset($data['created_at'])
        ? trim((string)$data['created_at'])
        : date('Y-m-d H:i:s');

    if ($id === '' || strlen($id) > 100 ||
        !preg_match('/^[A-Za-z0-9_-]+$/', $id)) {
        api_error(400, 'INVALID_EVENT_ID', 'Invalid event id');
    }

    if ($userId === '' || strlen($userId) > 50) {
        api_error(400, 'INVALID_USER_ID', 'Invalid user_id');
    }

    if ($eventType === '' || strlen($eventType) > 100) {
        api_error(400, 'INVALID_EVENT_TYPE', 'Invalid event_type');
    }

    if (strlen($details) > 1000 || strlen($createdAt) > 50) {
        api_error(400, 'INVALID_DATA', 'Event data is too long');
    }

    if ($productId !== '' && $productId !== null && strlen($productId) > 50) {
        api_error(400, 'INVALID_PRODUCT_ID', 'Invalid product_id');
    }

    if ($sessionId !== '' && $sessionId !== null && strlen($sessionId) > 100) {
        api_error(400, 'INVALID_SESSION_ID', 'Invalid session_id');
    }

    if ($productId === '') {
        $productId = null;
    }

    if ($sessionId === '') {
        $sessionId = null;
    }

    $updates = isset($data['preference_updates'])
        ? $data['preference_updates']
        : [];

    if (!is_array($updates)) {
        api_error(400, 'INVALID_PREFERENCES', 'Invalid preference_updates');
    }

    $normalizedUpdates = [];

    foreach ($updates as $update) {
        if (!is_array($update) ||
            !isset($update['preference_id']) ||
            !isset($update['value']) ||
            !is_numeric($update['value'])) {
            api_error(400, 'INVALID_PREFERENCES', 'Invalid preference update');
        }

        $preferenceId = trim((string)$update['preference_id']);
        $value = (float)$update['value'];

        if ($preferenceId === '' || $value < 0 || $value > 1) {
            api_error(400, 'INVALID_PREFERENCES', 'Preference value must be from 0 to 1');
        }

        if (isset($normalizedUpdates[$preferenceId])) {
            api_error(400, 'INVALID_PREFERENCES', 'Duplicate preference id');
        }

        $normalizedUpdates[$preferenceId] = $value;
    }

    try {
        $check = $pdo->prepare("SELECT id FROM users WHERE id = ?");
        $check->execute([$userId]);

        if (!$check->fetch()) {
            api_error(404, 'USER_NOT_FOUND', 'User not found');
        }

        $check = $pdo->prepare("SELECT event_type FROM event_rules WHERE event_type = ?");
        $check->execute([$eventType]);

        if (!$check->fetch()) {
            api_error(400, 'INVALID_EVENT_TYPE', 'Unknown event type');
        }

        if ($productId !== null) {
            $check = $pdo->prepare("SELECT id FROM products WHERE id = ?");
            $check->execute([$productId]);

            if (!$check->fetch()) {
                api_error(404, 'PRODUCT_NOT_FOUND', 'Product not found');
            }
        }

        if ($sessionId !== null) {
            $check = $pdo->prepare("
                SELECT id FROM sessions
                WHERE id = ? AND user_id = ?
            ");
            $check->execute([$sessionId, $userId]);

            if (!$check->fetch()) {
                api_error(400, 'INVALID_SESSION', 'Session does not belong to user');
            }
        }

        foreach ($normalizedUpdates as $preferenceId => $value) {
            $check = $pdo->prepare("SELECT id FROM preferences WHERE id = ?");
            $check->execute([$preferenceId]);

            if (!$check->fetch()) {
                api_error(400, 'INVALID_PREFERENCE', 'Unknown preference id');
            }
        }

        $existing = $pdo->prepare("
            SELECT id, session_id, user_id, product_id, event_type, details
            FROM events WHERE id = ?
        ");
        $existing->execute([$id]);
        $oldEvent = $existing->fetch();

        if ($oldEvent) {
            $same = $oldEvent['user_id'] === $userId
                && $oldEvent['product_id'] === $productId
                && $oldEvent['session_id'] === $sessionId
                && $oldEvent['event_type'] === $eventType
                && $oldEvent['details'] === $details;

            if (!$same) {
                api_error(409, 'EVENT_ID_CONFLICT', 'Event id already exists');
            }

            api_ok([
                'event_id' => $id,
                'duplicate' => true,
                'message' => 'Event was already recorded'
            ]);
        }

        $pdo->beginTransaction();

        $stmt = $pdo->prepare("
            INSERT INTO events
                (id, session_id, user_id, product_id, event_type, details, created_at)
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ");

        $stmt->execute([
            $id, $sessionId, $userId, $productId,
            $eventType, $details, $createdAt
        ]);

        $updateStmt = $pdo->prepare("
            INSERT INTO user_preferences
                (user_id, preference_id, value, updated_at)
            VALUES (?, ?, ?, ?)
            ON CONFLICT(user_id, preference_id)
            DO UPDATE SET
                value = excluded.value,
                updated_at = excluded.updated_at
        ");

        foreach ($normalizedUpdates as $preferenceId => $value) {
            $updateStmt->execute([
                $userId,
                $preferenceId,
                $value,
                $createdAt
            ]);
        }

        $pdo->commit();

        api_ok([
            'event_id' => $id,
            'duplicate' => false,
            'preferences_updated' => count($normalizedUpdates)
        ], 201);

    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        api_error(500, 'SERVER_ERROR', 'Could not save event');
    }
}

header('Allow: GET, POST');
api_error(405, 'METHOD_NOT_ALLOWED', 'Method not allowed');