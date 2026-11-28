<?php
require_once __DIR__ . '/helpers.php';
require_method('POST');

$user = current_user();
if (!$user) {
    json_error('برای این کار باید وارد حساب کاربری شوید.', 401);
}

$input = read_json_body();
$city = trim((string)($input['city'] ?? ''));
$postalCode = trim((string)($input['postal_code'] ?? ''));
$address = trim((string)($input['address'] ?? ''));

if ($city === '' || mb_strlen($city) > 100) {
    json_error('شهر را وارد کنید.');
}
if ($postalCode === '' || !preg_match('/^\d{10}$/', $postalCode)) {
    json_error('کد پستی باید ۱۰ رقم باشد.');
}
if ($address === '' || mb_strlen($address) > 500) {
    json_error('آدرس را کامل وارد کنید.');
}

$pdo = get_db();
$stmt = $pdo->prepare('UPDATE users SET city = ?, postal_code = ?, address = ? WHERE id = ?');
$stmt->execute([$city, $postalCode, $address, $user['id']]);

json_response(['ok' => true]);
