<?php
require_once __DIR__ . '/helpers.php';
require_method('POST');
start_app_session();

$input = read_json_body();
$productId = trim((string)($input['product_id'] ?? ''));
$rating = (int)($input['rating'] ?? 0);
$text = trim((string)($input['text'] ?? ''));
$guestName = trim((string)($input['guest_name'] ?? ''));

if ($productId === '' || mb_strlen($productId) > 120) {
    json_error('شناسه محصول نامعتبر است.');
}
if ($rating < 1 || $rating > 5) {
    json_error('امتیاز باید بین ۱ تا ۵ باشد.');
}
if ($text === '' || mb_strlen($text) > 2000) {
    json_error('متن نظر نمی‌تواند خالی یا بیش از حد طولانی باشد.');
}

$user = current_user();
$userId = $user['id'] ?? null;

if (!$userId) {
    if ($guestName === '') {
        $guestName = 'کاربر مهمان';
    }
    if (mb_strlen($guestName) > 100) {
        json_error('نام وارد شده بیش از حد طولانی است.');
    }
}

$pdo = get_db();
$stmt = $pdo->prepare(
    'INSERT INTO reviews (product_id, user_id, guest_name, rating, review_text) VALUES (?, ?, ?, ?, ?)'
);
$stmt->execute([
    $productId,
    $userId,
    $userId ? null : $guestName,
    $rating,
    $text,
]);

json_response(['ok' => true]);
