<?php
/**
 * Zarinpal payment gateway integration.
 * All prices in this project are in Toman; Zarinpal's API works in
 * Rial, so every amount sent to Zarinpal is multiplied by 10.
 */
require_once __DIR__ . '/config.php';

function zp_base_url(): string {
    return ZARINPAL_SANDBOX ? 'https://sandbox.zarinpal.com' : 'https://api.zarinpal.com';
}
function zp_startpay_base(): string {
    return ZARINPAL_SANDBOX ? 'https://sandbox.zarinpal.com/pg/StartPay/' : 'https://www.zarinpal.com/pg/StartPay/';
}

function zp_call(string $path, array $payload): ?array {
    $ch = curl_init(zp_base_url() . $path);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode($payload),
        CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Accept: application/json'],
        CURLOPT_TIMEOUT => 15,
    ]);
    $response = curl_exec($ch);
    curl_close($ch);
    if ($response === false) return null;
    $data = json_decode($response, true);
    return is_array($data) ? $data : null;
}

/**
 * Start a payment. Returns ['ok'=>true, 'authority'=>.., 'payment_url'=>..]
 * or ['ok'=>false, 'error'=>'...'].
 */
function zp_request_payment(int $amountToman, string $description, string $callbackUrl, string $mobile = ''): array {
    $payload = [
        'merchant_id' => ZARINPAL_MERCHANT_ID,
        'amount' => $amountToman * 10,
        'callback_url' => $callbackUrl,
        'description' => $description,
    ];
    if ($mobile !== '') {
        $payload['metadata'] = ['mobile' => $mobile];
    }

    $data = zp_call('/pg/v4/payment/request.json', $payload);
    if ($data === null) {
        return ['ok' => false, 'error' => 'اتصال به درگاه پرداخت برقرار نشد.'];
    }
    $code = $data['data']['code'] ?? null;
    if ($code === 100) {
        $authority = $data['data']['authority'];
        return ['ok' => true, 'authority' => $authority, 'payment_url' => zp_startpay_base() . $authority];
    }
    $errMsg = $data['errors']['message'] ?? ('خطای درگاه پرداخت (کد ' . ($code ?? '؟') . ')');
    return ['ok' => false, 'error' => $errMsg];
}

/**
 * Verify a payment after the user returns from Zarinpal.
 * Returns ['ok'=>true, 'ref_id'=>..] or ['ok'=>false, 'error'=>'...'].
 */
function zp_verify_payment(int $amountToman, string $authority): array {
    $payload = [
        'merchant_id' => ZARINPAL_MERCHANT_ID,
        'amount' => $amountToman * 10,
        'authority' => $authority,
    ];
    $data = zp_call('/pg/v4/payment/verify.json', $payload);
    if ($data === null) {
        return ['ok' => false, 'error' => 'اتصال به درگاه پرداخت برای تایید تراکنش برقرار نشد.'];
    }
    $code = $data['data']['code'] ?? null;
    if ($code === 100 || $code === 101) {
        return ['ok' => true, 'ref_id' => (string)($data['data']['ref_id'] ?? '')];
    }
    $errMsg = $data['errors']['message'] ?? ('تایید تراکنش ناموفق بود (کد ' . ($code ?? '؟') . ')');
    return ['ok' => false, 'error' => $errMsg];
}
