<?php
// POST /api/admin/users/chest
// Body: { "username": "...", "name": "VIP", "days": 30 }

$payload = auth_required();
require_kurucu($payload);

$b        = body();
$username = trim($b['username'] ?? '');
$name     = trim($b['name'] ?? '');
$days     = (int)($b['days'] ?? 0);

if (!$username || !$name) json_err('Kullanıcı adı ve eşya adı gerekli.');

$user = Supabase::selectOne('users', "username=eq.$username");
if (!$user) json_err('Kullanıcı bulunamadı.');

$item = [
    'id'        => uniqid('chest_'),
    'name'      => $name,
    'days'      => $days,
    'addedAt'   => time() * 1000,
    'addedDate' => date('d.m.Y H:i'),
];

$chest        = $user['chest'] ?? [];
$chest[]      = $item;
$chestHistory = $user['chest_history'] ?? [];
$chestHistory[] = array_merge($item, ['sentBy' => $payload['username']]);

Supabase::update('users', "username=eq.$username", [
    'chest'         => $chest,
    'chest_history' => $chestHistory,
]);

Supabase::insert('admin_audit', [
    'actor'   => $payload['username'],
    'summary' => 'Sandık eşyası gönderildi',
    'detail'  => "$username: $name",
]);

json_ok();
