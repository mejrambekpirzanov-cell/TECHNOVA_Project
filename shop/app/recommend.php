<?php
declare(strict_types=1);

require_once __DIR__ . '/api_client.php';

function recommendation_list(?array $user): array {
    $products = api_request('products.php');
    $matrices = api_request('product-matrices.php');

    $prefs = [];
    $group = $user['group_code'] ?? null;
    $context = [];

    foreach ($matrices['user_preferences'] ?? [] as $row) {
        if ($user && $row['user_id'] === $user['id']) {
            $prefs[$row['preference_id']] = (float)$row['value'];
        }
    }

    if ($user) {
        $eventData = api_request(
            'events.php?user_id=' . rawurlencode($user['id']) . '&limit=500'
        );

        $events = $eventData['events'] ?? $eventData;

        if (is_array($events)) {
            usort($events, function ($a, $b) {
                return strcmp(
                    $b['created_at'] ?? '',
                    $a['created_at'] ?? ''
                );
            });

            $allowed = [
                'Просмотр товара',
                'Повторный просмотр',
                'Добавление в избранное',
                'Добавление в корзину',
                'Покупка'
            ];

            foreach ($events as $event) {
                if (
                    !empty($event['product_id']) &&
                    in_array($event['event_type'] ?? '', $allowed, true) &&
                    !in_array($event['product_id'], $context, true)
                ) {
                    $context[] = $event['product_id'];
                }

                if (count($context) >= 12) {
                    break;
                }
            }
        }
    }

    $groupPrefs = [];
    foreach ($matrices['group_preferences'] ?? [] as $row) {
        if ($group && $row['group_id'] === $group) {
            $groupPrefs[$row['preference_id']] = (float)$row['value'];
        }
    }

    $groupCategories = [];
    foreach ($matrices['group_categories'] ?? [] as $row) {
        if ($group && $row['group_id'] === $group) {
            $groupCategories[$row['category_id']] = (float)$row['value'];
        }
    }

    $productFeatures = [];
    foreach ($matrices['product_preferences'] ?? [] as $row) {
        $productFeatures[$row['product_id']][$row['preference_id']] =
            (float)$row['value'];
    }

    $relations = $matrices['product_relations'] ?? [];

    $out = [];

    foreach ($products as $p) {
        if ((int)($p['stock'] ?? 0) <= 0) {
            continue;
        }

        if (($p['status'] ?? '') !== 'В продаже') {
            continue;
        }

        $id = $p['id'];
        $features = $productFeatures[$id] ?? [];

        // Личное соответствие.
        $personal = 0.5;
        $den = 0;
        $num = 0;

        foreach ($prefs as $key => $value) {
            $feature = $features[$key] ?? 0.5;
            $weight = abs($value - 0.5);

            if ($weight > 0) {
                $num += (($value >= 0.5) ? $feature : (1 - $feature)) * $weight;
                $den += $weight;
            }
        }

        if ($den > 0) {
            $personal = $num / $den;
        }

        // Соответствие предпочтениям группы.
        $groupScore = 0.5;
        $sum = 0;
        $groupDen = 0;

        foreach ($features as $key => $feature) {
            if (!isset($groupPrefs[$key])) {
                continue;
            }

            $value = $groupPrefs[$key];
            $weight = abs($value - 0.5);

            if ($weight > 0) {
                $sum += (($value >= 0.5) ? $feature : (1 - $feature)) * $weight;
                $groupDen += $weight;
            }
        }

        if ($groupDen > 0) {
            $groupScore = $sum / $groupDen;
        }

        // Соответствие категории.
        $categoryScore = 0.5;
        $categoryId = $p['category_id'] ?? null;

        if ($categoryId !== null && isset($groupCategories[$categoryId])) {
            $categoryScore = $groupCategories[$categoryId];
        }

        // Связи с ранее просмотренными товарами.
        $relation = 0.5;
        $relationSum = 0;
        $relationCount = 0;

        if ($context) {
            foreach ($relations as $row) {
                if (
                    in_array($row['source_product_id'], $context, true) &&
                    $row['target_product_id'] === $id
                ) {
                    $relationSum += (float)$row['weight'];
                    $relationCount++;
                }
            }
        }

        if ($relationCount > 0) {
            $relation = $relationSum / $relationCount;
        }

        $total =
            0.55 * $personal +
            0.20 * $groupScore +
            0.15 * $categoryScore +
            0.10 * $relation;

        $p['category'] = $p['category_name'] ?? '';
        $p['personal'] = $personal;
        $p['group_score'] = $groupScore;
        $p['category_score'] = $categoryScore;
        $p['relation_score'] = $relation;
        $p['score'] = $total;

        $out[] = $p;
    }

    usort($out, function ($a, $b) {
        return ($b['score'] <=> $a['score'])
            ?: strcmp($a['id'], $b['id']);
    });

    return $out;
}

function update_preferences_from_event(
    string $userId,
    string $productId,
    string $type
): void {
    $weights = [
        'Просмотр товара' => 0.10,
        'Повторный просмотр' => 0.15,
        'Добавление в избранное' => 0.25,
        'Добавление в корзину' => 0.35,
        'Покупка' => 0.50,
        'Возврат товара' => -0.40
    ];

    if (!isset($weights[$type])) {
        return;
    }

    $matrices = api_request('product-matrices.php');

    $features = [];
    foreach ($matrices['product_preferences'] ?? [] as $row) {
        if ($row['product_id'] === $productId) {
            $features[$row['preference_id']] = (float)$row['value'];
        }
    }

    $current = [];
    foreach ($matrices['user_preferences'] ?? [] as $row) {
        if ($row['user_id'] === $userId) {
            $current[$row['preference_id']] = (float)$row['value'];
        }
    }

    $updates = [];

    foreach ($features as $preferenceId => $feature) {
        if (!array_key_exists($preferenceId, $current)) {
            continue;
        }

        $newValue = $current[$preferenceId]
            + $weights[$type] * ($feature - 0.5) * 0.25;

        $newValue = max(0, min(1, $newValue));

        $updates[] = [
            'preference_id' => $preferenceId,
            'value' => $newValue
        ];
    }

    api_request('events.php', 'POST', [
        'id' => 'LIVE' . bin2hex(random_bytes(8)),
        'session_id' => null,
        'user_id' => $userId,
        'product_id' => $productId,
        'event_type' => $type,
        'details' => 'Действие из интерфейса магазина',
        'preference_updates' => $updates
    ]);
}
