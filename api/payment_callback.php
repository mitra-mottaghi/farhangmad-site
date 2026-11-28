<?php
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/zarinpal.php';

$orderId = (int) ($_GET['order_id'] ?? 0);
$status = $_GET['Status'] ?? '';
$authority = $_GET['Authority'] ?? '';

$pdo = get_db();
$stmt = $pdo->prepare('SELECT id, total_amount FROM orders WHERE id = ? LIMIT 1');
$stmt->execute([$orderId]);
$order = $stmt->fetch();

if (!$order) {
    header('Location: /payment_result.html?status=error&msg=' . urlencode('سفارش پیدا نشد.'));
    exit;
}

if ($status !== 'OK') {
    $pdo->prepare("UPDATE orders SET payment_status = 'failed' WHERE id = ?")->execute([$orderId]);
    header('Location: /payment_result.html?status=cancelled&order=' . $orderId);
    exit;
}

$verify = zp_verify_payment((int) $order['total_amount'], $authority);

if ($verify['ok']) {
    $pdo->prepare("UPDATE orders SET payment_status = 'paid', zarinpal_ref_id = ?, status = 'processing' WHERE id = ?")
        ->execute([$verify['ref_id'], $orderId]);
    header('Location: /payment_result.html?status=success&order=' . $orderId . '&ref=' . urlencode($verify['ref_id']));
    exit;
}

$pdo->prepare("UPDATE orders SET payment_status = 'failed' WHERE id = ?")->execute([$orderId]);
header('Location: /payment_result.html?status=failed&order=' . $orderId . '&msg=' . urlencode($verify['error']));
exit;
