<?php
// POST /api/user/kredi/spend
// Body: { "amount": 50, "note": "..." }

$payload  = auth_required();
$b        = body();
$amount   = (float)($b['amount'] ?? 0);
$note     = trim($b['note'] ?? '');
$username = $payload['username'];

if ($amount <= 0) json_err('Geçersiz miktar.');

$user = Supabase::selectOne('users', "username=eq.$username");
if (!$user) json_err('Kullanıcı bulunamadı.', 404);

if ((float)$user['kredi'] < $amount) {
    json_err('Yetersiz bakiye.');
}

$newKredi  = (float)$user['kredi'] - $amount;
$history   = $user['credit_history'] ?? [];
$history[] = [
    'id'     => time(),
    'ts'     => time() * 1000,
    'amount' => $amount,
    'type'   => 'remove',
    'date'   => date('d.m.Y H:i'),
    'note'   => $note,
];

Supabase::update('users', "username=eq.$username", [
    'kredi'          => $newKredi,
    'credit_history' => $history,
]);

json_ok(['kredi' => $newKredi]);
