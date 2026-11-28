<?php
require_once __DIR__ . '/config.php';
header('Content-Type: text/html; charset=utf-8');

$pdo = get_db();

function show_table_structure(PDO $pdo, string $table): string {
    try {
        $stmt = $pdo->query("DESCRIBE `$table`");
        $rows = $stmt->fetchAll();
        $html = "<table><tr><th>ستون</th><th>نوع</th><th>Null؟</th><th>کلید</th><th>پیش‌فرض</th></tr>";
        foreach ($rows as $r) {
            $html .= "<tr><td>{$r['Field']}</td><td>{$r['Type']}</td><td>{$r['Null']}</td><td>{$r['Key']}</td><td>" . ($r['Default'] ?? 'NULL') . "</td></tr>";
        }
        $html .= "</table>";
        return $html;
    } catch (PDOException $e) {
        return "<p class='err'>این جدول اصلاً پیدا نشد یا خطا داد: " . htmlspecialchars($e->getMessage()) . "</p>";
    }
}

$testResult = '';
try {
    $testPhone = '09' . random_int(100000000, 999999999);
    $stmt = $pdo->prepare('INSERT INTO users (name, phone, password_hash) VALUES (?, ?, ?)');
    $stmt->execute(['تست خودکار', $testPhone, password_hash('test123456', PASSWORD_DEFAULT)]);
    $testId = $pdo->lastInsertId();
    $pdo->prepare('DELETE FROM users WHERE id = ?')->execute([$testId]);
    $testResult = "<p class='ok'>✅ یک ثبت‌نام آزمایشی کاملاً موفق بود. یعنی مشکل جای دیگری است، نه در جدول users.</p>";
} catch (Throwable $e) {
    $testResult = "<p class='err'>❌ این خطای دقیق هنگام ثبت‌نام آزمایشی رخ داد:<br><b>" . htmlspecialchars($e->getMessage()) . "</b></p>";
}
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
<meta charset="UTF-8">
<title>تشخیص دیتابیس</title>
<style>
body{font-family:Tahoma,sans-serif;background:#F5FAF8;padding:30px 20px;color:#0F2E38;}
.box{max-width:720px;margin:0 auto 20px;background:#fff;border:1px solid #DCEAE6;border-radius:14px;padding:22px;}
h2{font-size:15px;margin-bottom:14px;}
.ok{color:#1a7f37;font-weight:bold;}
.err{color:#C5504A;font-weight:bold;background:#FBE7E5;padding:12px;border-radius:8px;}
table{width:100%;border-collapse:collapse;font-size:12.5px;}
td,th{border:1px solid #DCEAE6;padding:6px 8px;text-align:right;}
th{background:#E4F3F0;}
</style>
</head>
<body>
<div class="box"><h2>۱. نتیجه تست ثبت‌نام واقعی</h2><?php echo $testResult; ?></div>
<div class="box"><h2>۲. ساختار فعلی جدول users</h2><?php echo show_table_structure($pdo, 'users'); ?></div>
<div class="box"><h2>۳. ساختار فعلی جدول reviews</h2><?php echo show_table_structure($pdo, 'reviews'); ?></div>
<div class="box"><h2>۴. ساختار فعلی جدول orders</h2><?php echo show_table_structure($pdo, 'orders'); ?></div>
</body>
</html>
