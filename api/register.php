<?php
require_once __DIR__ . '/helpers.php';
require_method('POST');
start_app_session();

$input = read_json_body();
$name = trim((string)($input['name'] ?? ''));
$phone = trim((string)($input['phone'] ?? ''));
$password = (string)($input['password'] ?? '');

if ($name === '' || mb_strlen($name) > 100) {
    json_error('نام را درست وارد کنید.');
}
if (!preg_match('/^09\d{9}$/', $phone)) {
    json_error('شماره همراه را به‌صورت صحیح وارد کنید (مثلاً 09123456789).');
}
if (mb_strlen($password) < 6) {
    json_error('رمز عبور باید حداقل ۶ کاراکتر باشد.');
}

$pdo = get_db();

$stmt = $pdo->prepare('SELECT id FROM users WHERE phone = ? LIMIT 1');
$stmt->execute([$phone]);
if ($stmt->fetch()) {
    json_error('این شماره همراه قبلاً ثبت شده است. اگر حساب دارید، وارد شوید.');
}

$hash = password_hash($password, PASSWORD_DEFAULT);
$stmt = $pdo->prepare('INSERT INTO users (name, phone, password_hash) VALUES (?, ?, ?)');
$stmt->execute([$name, $phone, $hash]);
$userId = (int) $pdo->lastInsertId();

$_SESSION['user_id'] = $userId;
$_SESSION['user_name'] = $name;
$_SESSION['user_phone'] = $phone;

json_response(['ok' => true, 'user' => ['id' => $userId, 'name' => $name, 'phone' => $phone]]);
