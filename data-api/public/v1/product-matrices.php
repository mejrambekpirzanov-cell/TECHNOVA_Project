<?php
require dirname(__DIR__, 2) . '/src/bootstrap.php';
api_require_method('GET');
api_require_token();

try {
    $pdo = api_db();

    $result = [];

    $queries = [
        'user_preferences' => "
            SELECT user_id, preference_id, value, updated_at
            FROM user_preferences
            ORDER BY user_id, preference_id
        ",
        'group_preferences' => "
            SELECT group_id, preference_id, value
            FROM group_preferences
            ORDER BY group_id, preference_id
        ",
        'group_categories' => "
            SELECT group_id, category_id, value
            FROM group_categories
            ORDER BY group_id, category_id
        ",
        'product_preferences' => "
            SELECT product_id, preference_id, value
            FROM product_preferences
            ORDER BY product_id, preference_id
        ",
        'product_relations' => "
            SELECT source_product_id, target_product_id,
                   relation_type, weight
            FROM product_relations
            ORDER BY source_product_id, target_product_id
        "
    ];

    foreach ($queries as $name => $sql) {
        $result[$name] = $pdo->query($sql)->fetchAll();
    }

    api_ok($result);
} catch (Throwable $e) {
    api_error(500, 'SERVER_ERROR', 'Could not load product matrices');
}