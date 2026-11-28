<?php
/**
 * One-time database setup/repair script. Open this file directly in
 * your browser (e.g. farhangmed.ir/api/migrate.php) and it will bring
 * your database up to date automatically — safe to run more than once.
 */
require_once __DIR__ . '/config.php';

header('Content-Type: text/html; charset=utf-8');

function run_step(PDO $pdo, string $label, string $sql): string {
    try {
        $pdo->exec($sql);
        return "<div class='ok'>✅ $label</div>";
    } catch (PDOException $e) {
        $msg = $e->getMessage();
        $alreadyDone = (
            stripos($msg, "doesn't exist") !== false ||
            stripos($msg, 'Unknown column') !== false ||
            stripos($msg, 'check that column/key exists') !== false ||
            stripos($msg, 'Duplicate') !== false ||
            stripos($msg, "can't DROP") !== false
        );
        if ($alreadyDone) {
            return "<div class='skip'>⏭️ $label — قبلاً انجام شده بود، رد شد</div>";
        }
        return "<div class='err'>❌ $label — خطا: " . htmlspecialchars($msg) . "</div>";
    }
}

$pdo = get_db();
$rows = [];

$rows[] = run_step($pdo, 'ساخت جدول کاربران (در صورت نبودن)', "CREATE TABLE IF NOT EXISTS users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  phone VARCHAR(20) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  city VARCHAR(100) NULL,
  postal_code VARCHAR(20) NULL,
  address VARCHAR(500) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

$rows[] = run_step($pdo, 'حذف ایندکس قدیمی ایمیل', "ALTER TABLE users DROP INDEX uniq_email");
$rows[] = run_step($pdo, 'حذف ستون ایمیل (دیگر لازم نیست)', "ALTER TABLE users DROP COLUMN email");
$rows[] = run_step($pdo, 'الزامی‌کردن شماره همراه', "ALTER TABLE users MODIFY phone VARCHAR(20) NOT NULL");
$rows[] = run_step($pdo, 'یکتا کردن شماره همراه', "ALTER TABLE users ADD UNIQUE KEY uniq_phone (phone)");

$rows[] = run_step($pdo, 'ساخت جدول نظرات (در صورت نبودن)', "CREATE TABLE IF NOT EXISTS reviews (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  product_id VARCHAR(120) NOT NULL,
  user_id INT UNSIGNED NULL,
  guest_name VARCHAR(100) NULL,
  rating TINYINT UNSIGNED NOT NULL,
  review_text TEXT NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_product (product_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

$rows[] = run_step($pdo, 'ساخت جدول سفارش‌ها (در صورت نبودن)', "CREATE TABLE IF NOT EXISTS orders (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  items_json TEXT NOT NULL,
  total_amount INT UNSIGNED NOT NULL,
  shipping_name VARCHAR(100) NOT NULL,
  shipping_phone VARCHAR(20) NOT NULL,
  shipping_city VARCHAR(100) NOT NULL,
  shipping_postal_code VARCHAR(20) NOT NULL,
  shipping_address VARCHAR(500) NOT NULL,
  status VARCHAR(20) NOT NULL DEFAULT 'pending',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

$hasError = false;
foreach ($rows as $r) { if (strpos($r, "class='err'") !== false) $hasError = true; }
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
<meta charset="UTF-8">
<title>به‌روزرسانی پایگاه داده</title>
<style>
body{font-family:Tahoma,sans-serif;background:#F5FAF8;padding:40px 20px;color:#0F2E38;}
.box{max-width:640px;margin:0 auto;background:#fff;border:1px solid #DCEAE6;border-radius:16px;padding:32px;}
h1{font-size:20px;margin-bottom:20px;}
.ok{color:#1a7f37;padding:8px 0;font-size:14px;}
.skip{color:#8a6d00;padding:8px 0;font-size:14px;}
.err{color:#C5504A;padding:8px 0;font-size:14px;}
.summary{margin-top:24px;padding:16px;border-radius:10px;font-weight:bold;}
.summary.good{background:#E4F3F0;color:#1B6E6B;}
.summary.bad{background:#FBE7E5;color:#C5504A;}
a.back{display:inline-block;margin-top:20px;color:#1B6E6B;font-weight:bold;text-decoration:none;}
</style>
</head>
<body>
<div class="box">
  <h1>نتیجه به‌روزرسانی پایگاه داده</h1>
  <?php echo implode('', $rows); ?>
  <div class="summary <?php echo $hasError ? 'bad' : 'good'; ?>">
    <?php echo $hasError
      ? 'برخی مراحل با خطا مواجه شدند — پیام قرمزرنگ بالا را برای بررسی بیشتر ارسال کنید.'
      : 'همه‌چیز آماده است! الان می‌توانید ثبت‌نام و ورود را امتحان کنید.'; ?>
  </div>
  <a class="back" href="../register.html">بازگشت به صفحه ثبت‌نام ←</a>
</div>
</body>
</html>
