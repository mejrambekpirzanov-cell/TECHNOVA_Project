<?php
declare(strict_types=1);
require dirname(__DIR__, 2) . '/src/bootstrap.php';

api_require_method('GET');

try {
    api_db();
    api_ok([
        'service' => 'TECHNOVA Data API',
        'status' => 'available',
        'version' => '1.0'
    ]);
} catch (Throwable $e) {
    api_error(503, 'SERVICE_UNAVAILABLE', 'Service unavailable');
}