<?php
declare(strict_types=1);

require dirname(__DIR__) . '/src/bootstrap.php';

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';

if ($path === '/health') {
    header('Content-Type: application/json');
    echo json_encode([
        'status' => 'ok',
        'service' => getenv('APP_NAME') ?: 'Stockroom',
        'time' => gmdate(DATE_ATOM),
    ], JSON_THROW_ON_ERROR);
    exit;
}

if ($path === '/import' && $method === 'POST') {
    handle_import();
}

if ($path === '/items' && $method === 'POST') {
    create_item();
}

if ($path === '/' || $path === '/items') {
    render('dashboard', [
        'items' => inventory_all(),
        'notice' => flash_take(),
    ]);
    exit;
}

if ($path === '/import') {
    render('import', ['notice' => flash_take()]);
    exit;
}

http_response_code(404);
render('404');

