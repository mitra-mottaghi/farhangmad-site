<?php
require_once __DIR__ . '/helpers.php';
require_method('GET');

$user = current_user();
if (!$user) {
    json_error('برای مشاهده سفارش‌ها باید وارد حساب کاربری شوید.', 401);
}

$pdo = get_db();
$stmt = $pdo->prepare(
    'SELECT id, items_json, total_amount, status, created_at
     FROM orders WHERE user_id = ? ORDER BY id DESC LIMIT 50'
);
$stmt->execute([$user['id']]);
$rows = $stmt->fetchAll();

$orders = array_map(function ($r) {
    $items = json_decode($r['items_json'], true);
    return [
        'id' => (int) $r['id'],
        'items' => is_array($items) ? $items : [],
        'total' => (int) $r['total_amount'],
        'status' => $r['status'],
        'created_at' => $r['created_at'],
    ];
}, $rows);

json_response(['ok' => true, 'orders' => $orders]);
