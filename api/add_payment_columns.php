<?php
require_once __DIR__ . '/config.php';
header('Content-Type: text/html; charset=utf-8');

$pdo = get_db();

function run_step(PDO $pdo, string $label, string $sql): string {
    try {
        $pdo->exec($sql);
        return "<div class='ok'>✅ $label</div>";
    } catch (PDOException $e) {
        $msg = $e->getMessage();
        if (stripos($msg, 'Duplicate column') !== false) {
            return "<div class='skip'>⏭️ $label — قبلاً انجام شده بود، رد شد</div>";
        }
        return "<div class='err'>❌ $label — خطا: " . htmlspecialchars($msg) . "</div>";
    }
}

$rows = [];
$rows[] = run_step($pdo, 'افزودن ستون وضعیت پرداخت', "ALTER TABLE orders ADD COLUMN payment_status VARCHAR(20) NOT NULL DEFAULT 'unpaid' AFTER status");
$rows[] = run_step($pdo, 'افزودن ستون کد پیگیری درگاه (Authority)', "ALTER TABLE orders ADD COLUMN zarinpal_authority VARCHAR(64) NULL AFTER payment_status");
$rows[] = run_step($pdo, 'افزودن ستون شماره تراکنش (Ref ID)', "ALTER TABLE orders ADD COLUMN zarinpal_ref_id VARCHAR(64) NULL AFTER zarinpal_authority");

$hasError = false;
foreach ($rows as $r) { if (strpos($r, "class='err'") !== false) $hasError = true; }
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
<meta charset="UTF-8">
<title>افزودن ستون‌های پرداخت</title>
<style>
body{font-family:Tahoma,sans-serif;background:#F5FAF8;padding:30px 20px;color:#0F2E38;}
.box{max-width:640px;margin:0 auto;background:#fff;border:1px solid #DCEAE6;border-radius:14px;padding:22px;}
.ok{color:#1a7f37;padding:6px 0;font-size:14px;}
.skip{color:#8a6d00;padding:6px 0;font-size:14px;}
.err{color:#C5504A;padding:6px 0;font-size:14px;}
.summary{margin-top:16px;padding:14px;border-radius:10px;font-weight:bold;}
.summary.good{background:#E4F3F0;color:#1B6E6B;}
.summary.bad{background:#FBE7E5;color:#C5504A;}
</style>
</head>
<body>
<div class="box">
  <h2>نتیجه</h2>
  <?php echo implode('', $rows); ?>
  <div class="summary <?php echo $hasError ? 'bad' : 'good'; ?>">
    <?php echo $hasError ? 'یکی از مراحل خطا داد.' : 'تمام شد! دیتابیس برای درگاه پرداخت آماده است.'; ?>
  </div>
</div>
</body>
</html>
