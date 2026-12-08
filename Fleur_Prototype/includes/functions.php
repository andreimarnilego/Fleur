<?php
require_once __DIR__ . '/db.php';

function e(?string $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function text_length(string $value): int
{
    return function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') : strlen($value);
}

function json_response(array $data, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function read_json_body(): array
{
    $raw = file_get_contents('php://input');
    if ($raw === false || trim($raw) === '') return [];
    $data = json_decode($raw, true);
    if (!is_array($data)) json_response(['success' => false, 'message' => 'Invalid JSON request body.'], 400);
    return $data;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf_token'];
}

function verify_csrf(?string $token): void
{
    if (!$token || empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
        http_response_code(419);
        exit('Your session token expired. Refresh the page and try again.');
    }
}

function require_admin_page(): void
{
    if (empty($_SESSION['user_id']) || !in_array($_SESSION['role'] ?? '', ['admin', 'staff'], true)) {
        header('Location: ' . BASE_URL . '/admin/login.php');
        exit;
    }
}

function require_admin_api(): void
{
    if (empty($_SESSION['user_id']) || !in_array($_SESSION['role'] ?? '', ['admin', 'staff'], true)) {
        json_response(['success' => false, 'message' => 'Administrator authentication is required.'], 401);
    }
}

function peso(float|int|string $amount): string
{
    return '₱' . number_format((float)$amount, 2);
}

function order_code(): string
{
    return 'FLR-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(8)));
}

function valid_date(string $date): bool
{
    $d = DateTime::createFromFormat('Y-m-d', $date);
    return $d && $d->format('Y-m-d') === $date && $date >= date('Y-m-d');
}

function get_order_items(array $items, bool $checkStock = true): array
{
    if (!is_array($items) || empty($items) || count($items) > 30) {
        json_response(['success' => false, 'message' => 'Select between 1 and 30 items.'], 422);
    }

    $ids = [];
    foreach ($items as $item) {
        if (!is_array($item)) json_response(['success' => false, 'message' => 'Invalid item in request.'], 422);
        $id = filter_var($item['product_id'] ?? null, FILTER_VALIDATE_INT);
        $qty = filter_var($item['quantity'] ?? null, FILTER_VALIDATE_INT);
        if (!$id || !$qty || $qty < 1 || $qty > 100) {
            json_response(['success' => false, 'message' => 'Each item must have a valid product and quantity (1–100).'], 422);
        }
        $ids[$id] = ($ids[$id] ?? 0) + $qty;
    }

    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $stmt = db()->prepare("SELECT id, sku, name, category, price, stock, unit_label, icon FROM products WHERE is_active = 1 AND id IN ($placeholders)");
    $stmt->execute(array_keys($ids));
    $products = [];
    foreach ($stmt->fetchAll() as $product) $products[(int)$product['id']] = $product;

    foreach ($ids as $qty) {
        if ($qty > 100) json_response(['success' => false, 'message' => 'The total quantity for one product cannot exceed 100.'], 422);
    }

    $normalized = [];
    $subtotal = 0.0;
    foreach ($ids as $id => $qty) {
        if (!isset($products[$id])) json_response(['success' => false, 'message' => 'A selected product is unavailable. Refresh the catalog and try again.'], 409);
        $product = $products[$id];
        if ($checkStock && (int)$product['stock'] < $qty) {
            json_response(['success' => false, 'message' => $product['name'] . ' has only ' . (int)$product['stock'] . ' ' . $product['unit_label'] . '(s) available.'], 409);
        }
        $line = (float)$product['price'] * $qty;
        $subtotal += $line;
        $normalized[] = [
            'product_id' => (int)$product['id'],
            'name' => $product['name'],
            'category' => $product['category'],
            'quantity' => $qty,
            'unit_price' => (float)$product['price'],
            'line_total' => round($line, 2),
            'stock' => (int)$product['stock'],
            'unit_label' => $product['unit_label'],
        ];
    }
    return ['items' => $normalized, 'subtotal' => round($subtotal, 2), 'total' => round($subtotal, 2)];
}

function api_base(): string
{
    return BASE_URL . '/api/v1';
}
