<?php
require_once __DIR__ . '/helpers.php';
require_method('POST');

$user = current_user();
if (!$user) {
    json_error('برای ثبت سفارش باید وارد حساب کاربری شوید.', 401);
}

$input = read_json_body();
$items = $input['items'] ?? [];
if (!is_array($items) || count($items) === 0) {
    json_error('سبد خرید خالی است.');
}

$total = 0;
$cleanItems = [];
foreach ($items as $item) {
    $name = trim((string)($item['name'] ?? ''));
    $price = (int)($item['price'] ?? 0);
    $qty = (int)($item['qty'] ?? 0);
    if ($name === '' || $price <= 0 || $qty <= 0 || $qty > 999) {
        json_error('اطلاعات یکی از اقلام سبد خرید نامعتبر است.');
    }
    $total += $price * $qty;
    $cleanItems[] = ['name' => $name, 'price' => $price, 'qty' => $qty];
}

$pdo = get_db();
$stmt = $pdo->prepare('SELECT name, phone, city, postal_code, address FROM users WHERE id = ? LIMIT 1');
$stmt->execute([$user['id']]);
$profile = $stmt->fetch();

if (!$profile || !$profile['phone'] || !$profile['city'] || !$profile['postal_code'] || !$profile['address']) {
    json_error('اطلاعات ارسال شما ناقص است. لطفاً از پشتیبانی برای تکمیل پروفایل کمک بگیرید.', 422);
}

$stmt = $pdo->prepare(
    'INSERT INTO orders (user_id, items_json, total_amount, shipping_name, shipping_phone, shipping_city, shipping_postal_code, shipping_address)
     VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
);
$stmt->execute([
    $user['id'],
    json_encode($cleanItems, JSON_UNESCAPED_UNICODE),
    $total,
    $profile['name'],
    $profile['phone'],
    $profile['city'],
    $profile['postal_code'],
    $profile['address'],
]);

$orderId = (int) $pdo->lastInsertId();

$paymentUrl = null;
if (ZARINPAL_CONFIGURED) {
    require_once __DIR__ . '/zarinpal.php';
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? '';
    $callbackUrl = $scheme . '://' . $host . '/api/payment_callback.php?order_id=' . $orderId;

    $pay = zp_request_payment($total, 'خرید از فرهنگ‌مد — سفارش #' . $orderId, $callbackUrl, $profile['phone']);
    if ($pay['ok']) {
        $pdo->prepare('UPDATE orders SET zarinpal_authority = ? WHERE id = ?')
            ->execute([$pay['authority'], $orderId]);
        $paymentUrl = $pay['payment_url'];
    }
    // If the gateway request fails, we deliberately fall through: the order
    // stays saved (payment_status='unpaid') and the customer sees the normal
    // "we'll contact you" confirmation instead of losing their order.
}

json_response(['ok' => true, 'order_id' => $orderId, 'total' => $total, 'payment_url' => $paymentUrl]);
