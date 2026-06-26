<?php
// POST /api/payment/paytr/callback
// PayTR'den gelen ödeme bildirimi

$body = file_get_contents('php://input');
parse_str($body, $params);

$merchantOid = $params['merchant_oid'] ?? '';
$status      = $params['status'] ?? '';
$totalAmount = $params['total_amount'] ?? '0';
$hash        = $params['hash'] ?? '';

// Hash doğrula
$expected = base64_encode(hash_hmac('sha256',
    $merchantOid . PAYTR_MERCHANT_SALT . $totalAmount . $status,
    PAYTR_MERCHANT_KEY,
    true
));

if ($expected !== $hash) {
    http_response_code(400);
    echo 'PAYTR_HASH_ERROR';
    exit;
}

if ($status === 'success') {
    $username = explode('-', $merchantOid)[0];
    $amount   = (float)$totalAmount / 100;

    if ($username && $amount > 0) {
        $user = Supabase::selectOne('users', "username=eq.$username");
        if ($user) {
            $newKredi = (float)$user['kredi'] + $amount;
            $history  = $user['credit_history'] ?? [];
            $history[] = [
                'id'     => time(),
                'ts'     => time() * 1000,
                'amount' => $amount,
                'type'   => 'add',
                'date'   => date('d.m.Y H:i'),
                'note'   => "PayTR ödeme: $merchantOid",
            ];
            Supabase::update('users', "username=eq.$username", [
                'kredi'          => $newKredi,
                'credit_history' => $history,
            ]);
        }
    }
}

echo 'OK';
exit;
