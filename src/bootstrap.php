<?php
declare(strict_types=1);

const DATA_FILE = __DIR__ . '/../data/inventory.json';
const MAX_IMPORT_ROWS = 500;

session_name('stockroom_session');
session_start();

function inventory_all(): array
{
    if (!is_file(DATA_FILE)) {
        return seed_inventory();
    }

    $handle = fopen(DATA_FILE, 'rb');
    if ($handle === false) {
        return [];
    }

    try {
        flock($handle, LOCK_SH);
        $contents = stream_get_contents($handle);
    } finally {
        flock($handle, LOCK_UN);
        fclose($handle);
    }

    $decoded = json_decode($contents ?: '[]', true);
    return is_array($decoded) ? $decoded : [];
}

function inventory_save(array $items): void
{
    $directory = dirname(DATA_FILE);
    if (!is_dir($directory)) {
        mkdir($directory, 0770, true);
    }

    $handle = fopen(DATA_FILE, 'c+b');
    if ($handle === false) {
        throw new RuntimeException('Inventory storage is unavailable.');
    }

    try {
        if (!flock($handle, LOCK_EX)) {
            throw new RuntimeException('Could not lock inventory storage.');
        }
        ftruncate($handle, 0);
        rewind($handle);
        fwrite($handle, json_encode(array_values($items), JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));
        fflush($handle);
    } finally {
        flock($handle, LOCK_UN);
        fclose($handle);
    }
}

function seed_inventory(): array
{
    $items = [
        ['sku' => 'CAB-USB-C-2M', 'name' => 'USB-C cable, 2 m', 'quantity' => 46, 'location' => 'A-03'],
        ['sku' => 'ADP-HDMI-USBC', 'name' => 'USB-C HDMI adapter', 'quantity' => 12, 'location' => 'A-07'],
        ['sku' => 'KEY-WL-104', 'name' => 'Wireless keyboard', 'quantity' => 8, 'location' => 'B-11'],
        ['sku' => 'HUB-USB-7P', 'name' => 'Powered USB hub', 'quantity' => 5, 'location' => 'B-14'],
    ];
    inventory_save($items);
    return $items;
}

function create_item(): never
{
    csrf_check();
    $sku = strtoupper(trim((string) ($_POST['sku'] ?? '')));
    $name = trim((string) ($_POST['name'] ?? ''));
    $location = strtoupper(trim((string) ($_POST['location'] ?? '')));
    $quantity = filter_var($_POST['quantity'] ?? null, FILTER_VALIDATE_INT);

    if (!preg_match('/^[A-Z0-9-]{3,32}$/', $sku) || $name === '' || $quantity === false || $quantity < 0) {
        flash_set('Please check the item fields and try again.', 'error');
        redirect('/');
    }

    $items = inventory_all();
    $items[] = compact('sku', 'name', 'quantity', 'location');
    inventory_save($items);
    flash_set("Added {$sku} to inventory.");
    redirect('/');
}

function handle_import(): never
{
    csrf_check();
    $upload = $_FILES['inventory_file'] ?? null;

    if (!is_array($upload) || ($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        flash_set('Choose a CSV file to import.', 'error');
        redirect('/import');
    }

    if (($upload['size'] ?? 0) > 2 * 1024 * 1024) {
        flash_set('The import file must be smaller than 2 MB.', 'error');
        redirect('/import');
    }

    $handle = fopen((string) $upload['tmp_name'], 'rb');
    if ($handle === false) {
        flash_set('The uploaded file could not be read.', 'error');
        redirect('/import');
    }

    $items = inventory_all();
    $imported = 0;
    fgetcsv($handle); // header
    while (($row = fgetcsv($handle)) !== false && $imported < MAX_IMPORT_ROWS) {
        if (count($row) < 4) {
            continue;
        }
        [$sku, $name, $quantity, $location] = array_map('trim', array_slice($row, 0, 4));
        if (!preg_match('/^[A-Za-z0-9-]{3,32}$/', $sku) || !ctype_digit($quantity)) {
            continue;
        }
        $items[] = [
            'sku' => strtoupper($sku),
            'name' => $name,
            'quantity' => (int) $quantity,
            'location' => strtoupper($location),
        ];
        $imported++;
    }
    fclose($handle);

    inventory_save($items);
    flash_set("Imported {$imported} inventory rows.");
    redirect('/');
}

function csrf_token(): string
{
    return $_SESSION['csrf'] ??= bin2hex(random_bytes(24));
}

function csrf_check(): void
{
    $provided = (string) ($_POST['_token'] ?? '');
    if (!hash_equals(csrf_token(), $provided)) {
        http_response_code(419);
        exit('The form expired. Go back and try again.');
    }
}

function flash_set(string $message, string $type = 'success'): void
{
    $_SESSION['flash'] = compact('message', 'type');
}

function flash_take(): ?array
{
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return is_array($flash) ? $flash : null;
}

function redirect(string $path): never
{
    header('Location: ' . $path, true, 303);
    exit;
}

function render(string $view, array $data = []): void
{
    extract($data, EXTR_SKIP);
    require __DIR__ . '/../templates/' . $view . '.php';
}

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

