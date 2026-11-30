<?php
require dirname(__DIR__, 2) . '/src/bootstrap.php';
api_require_method('GET');
api_require_token();

try {
    $q = api_db()->query("
        SELECT p.id, p.name, p.category_id, c.name AS category_name,
               p.subcategory, p.price, p.stock, p.brand,
               p.variant, p.warranty, p.status
        FROM products p
        LEFT JOIN categories c ON c.id = p.category_id
        ORDER BY p.id
    ");
    api_ok($q->fetchAll());
} catch (Throwable $e) {
    api_error(500, 'SERVER_ERROR', 'Could not load products');
}