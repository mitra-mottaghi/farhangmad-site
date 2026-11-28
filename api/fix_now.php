<?php
require_once __DIR__ . '/config.php';
header('Content-Type: text/html; charset=utf-8');

$pdo = get_db();

function run_step(PDO $pdo, string $label, string $sql, array $skipPatterns = ['Duplicate column']): string {
    try {
        $pdo->exec($sql);
        return "<div class='ok'>✅ $label</div>";
    } catch (PDOException $e) {
        $msg = $e->getMessage();
        foreach ($skipPatterns as $p) {
            if (stripos($msg, $p) !== false) {
                return "<div class='skip'>⏭️ $label — قبلاً انجام شده بود، رد شد</div>";
            }
        }
        return "<div class='err'>❌ $label — خطا: " . htmlspecialchars($msg) . "</div>";
    }
}

$rows = [];

// Add the missing columns (this is the real fix — these were never added before)
$rows[] = run_step($pdo, 'افزودن ستون شماره همراه', "ALTER TABLE users ADD COLUMN phone VARCHAR(20) NULL AFTER password_hash");
$rows[] = run_step($pdo, 'افزودن ستون شهر', "ALTER TABLE users ADD COLUMN city VARCHAR(100) NULL AFTER phone");
$rows[] = run_step($pdo, 'افزودن ستون کد پستی', "ALTER TABLE users ADD COLUMN postal_code VARCHAR(20) NULL AFTER city");
$rows[] = run_step($pdo, 'افزودن ستون آدرس', "ALTER TABLE users ADD COLUMN address VARCHAR(500) NULL AFTER postal_code");

// Any old test rows won't have a phone number — give them a harmless placeholder so we can safely require phone going forward
$rows[] = run_step($pdo, 'پر کردن شماره‌های خالی قدیمی (در صورت وجود)', "UPDATE users SET phone = CONCAT('temp_', id) WHERE phone IS NULL OR phone = ''", ['—never-skip—']);

$rows[] = run_step($pdo, 'الزامی‌کردن شماره همراه', "ALTER TABLE users MODIFY phone VARCHAR(20) NOT NULL", ['—never-skip—']);
$rows[] = run_step($pdo, 'یکتا کردن شماره همراه', "ALTER TABLE users ADD UNIQUE KEY uniq_phone (phone)", ['Duplicate key name']);

$hasError = false;
foreach ($rows as $r) { if (strpos($r, "class='err'") !== false) $hasError = true; }

// show the final structure so we can both confirm visually
try {
    $stmt = $pdo->query("DESCRIBE users");
    $cols = $stmt->fetchAll();
    $structHtml = "<table><tr><th>ستون</th><th>نوع</th><th>Null؟</th></tr>";
    foreach ($cols as $c) {
        $structHtml .= "<tr><td>{$c['Field']}</td><td>{$c['Type']}</td><td>{$c['Null']}</td></tr>";
    }
    $structHtml .= "</table>";
} catch (PDOException $e) {
    $structHtml = "خطا در خواندن ساختار نهایی.";
}
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
<meta charset="UTF-8">
<title>تعمیر نهایی جدول کاربران</title>
<style>
body{font-family:Tahoma,sans-serif;background:#F5FAF8;padding:30px 20px;color:#0F2E38;}
.box{max-width:640px;margin:0 auto 20px;background:#fff;border:1px solid #DCEAE6;border-radius:14px;padding:22px;}
.ok{color:#1a7f37;padding:6px 0;font-size:14px;}
.skip{color:#8a6d00;padding:6px 0;font-size:14px;}
.err{color:#C5504A;padding:6px 0;font-size:14px;}
.summary{margin-top:16px;padding:14px;border-radius:10px;font-weight:bold;}
.summary.good{background:#E4F3F0;color:#1B6E6B;}
.summary.bad{background:#FBE7E5;color:#C5504A;}
table{width:100%;border-collapse:collapse;font-size:12.5px;margin-top:10px;}
td,th{border:1px solid #DCEAE6;padding:6px 8px;text-align:right;}
th{background:#E4F3F0;}
a{display:inline-block;margin-top:16px;color:#1B6E6B;font-weight:bold;text-decoration:none;}
</style>
</head>
<body>
<div class="box">
  <h2>مراحل تعمیر</h2>
  <?php echo implode('', $rows); ?>
  <div class="summary <?php echo $hasError ? 'bad' : 'good'; ?>">
    <?php echo $hasError ? 'یکی از مراحل خطا داد — لطفاً از همین صفحه اسکرین‌شات بفرستید.' : 'تمام شد! الان ثبت‌نام باید کار کند.'; ?>
  </div>
  <a href="../register.html">رفتن به صفحه ثبت‌نام ←</a>
</div>
<div class="box">
  <h2>ساختار نهایی جدول users</h2>
  <?php echo $structHtml; ?>
</div>
</body>
</html>
