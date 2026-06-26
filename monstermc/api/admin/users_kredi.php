<?php
// POST /api/admin/users/kredi
// Body: { "username": "...", "amount": 50, "note": "..." }

$payload = auth_required();
require_kurucu($payload);

$b        = body();
$username = trim($b['username'] ?? '');
$amount   = (float)($b['amount'] ?? 0);
$note     = trim($b['note'] ?? 'Yönetim tarafından gönderildi');

if (!$username || $amount <= 0) json_err('Kullanıcı adı ve geçerli miktar gerekli.');

$user = Supabase::selectOne('users', "username=eq.$username");
if (!$user) json_err('Kullanıcı bulunamadı.');

$newKredi  = (float)$user['kredi'] + $amount;
$history   = $user['credit_history'] ?? [];
$history[] = [
    'id'     => time(),
    'ts'     => time() * 1000,
    'amount' => $amount,
    'type'   => 'add',
    'date'   => date('d.m.Y H:i'),
    'note'   => $note,
];

Supabase::update('users', "username=eq.$username", [
    'kredi'          => $newKredi,
    'credit_history' => $history,
]);

Supabase::insert('admin_audit', [
    'actor'   => $payload['username'],
    'summary' => 'Kredi gönderildi',
    'detail'  => "$username: +$amount kredi",
]);

json_ok(['kredi' => $newKredi]);
