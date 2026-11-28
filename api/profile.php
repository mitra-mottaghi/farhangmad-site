<?php
require_once __DIR__ . '/helpers.php';
require_method('GET');

$user = current_user();
if (!$user) {
    json_error('برای مشاهده این بخش باید وارد حساب کاربری شوید.', 401);
}

$pdo = get_db();
$stmt = $pdo->prepare('SELECT name, phone, city, postal_code, address FROM users WHERE id = ? LIMIT 1');
$stmt->execute([$user['id']]);
$row = $stmt->fetch();

if (!$row) {
    json_error('کاربر یافت نشد.', 404);
}

json_response(['ok' => true, 'profile' => $row]);
