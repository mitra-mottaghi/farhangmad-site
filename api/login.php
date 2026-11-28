<?php
require_once __DIR__ . '/helpers.php';
require_method('POST');
start_app_session();

$input = read_json_body();
$phone = trim((string)($input['phone'] ?? ''));
$password = (string)($input['password'] ?? '');

if (!preg_match('/^09\d{9}$/', $phone) || $password === '') {
    json_error('شماره همراه یا رمز عبور نامعتبر است.');
}

$pdo = get_db();
$stmt = $pdo->prepare('SELECT id, name, phone, password_hash FROM users WHERE phone = ? LIMIT 1');
$stmt->execute([$phone]);
$user = $stmt->fetch();

if (!$user || !password_verify($password, $user['password_hash'])) {
    json_error('شماره همراه یا رمز عبور اشتباه است.', 401);
}

session_regenerate_id(true);
$_SESSION['user_id'] = (int) $user['id'];
$_SESSION['user_name'] = $user['name'];
$_SESSION['user_phone'] = $user['phone'];

json_response(['ok' => true, 'user' => ['id' => (int)$user['id'], 'name' => $user['name'], 'phone' => $user['phone']]]);
