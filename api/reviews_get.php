<?php
require_once __DIR__ . '/helpers.php';
require_method('GET');

$productId = trim((string)($_GET['product_id'] ?? ''));
if ($productId === '' || mb_strlen($productId) > 120) {
    json_error('شناسه محصول نامعتبر است.');
}

$pdo = get_db();
$stmt = $pdo->prepare(
    'SELECT r.id, r.rating, r.review_text, r.created_at, r.guest_name, u.name AS user_name
     FROM reviews r
     LEFT JOIN users u ON u.id = r.user_id
     WHERE r.product_id = ?
     ORDER BY r.created_at DESC'
);
$stmt->execute([$productId]);
$rows = $stmt->fetchAll();

$reviews = array_map(function ($r) {
    return [
        'id' => (int) $r['id'],
        'name' => $r['user_name'] ?: ($r['guest_name'] ?: 'کاربر مهمان'),
        'rating' => (int) $r['rating'],
        'text' => $r['review_text'],
        'created_at' => $r['created_at'],
    ];
}, $rows);

json_response(['ok' => true, 'reviews' => $reviews, 'count' => count($reviews)]);
