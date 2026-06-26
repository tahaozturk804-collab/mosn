<?php
// POST /api/admin/users/delete
// Body: { "username": "..." }

$payload = auth_required();
require_kurucu($payload);

$b        = body();
$username = trim($b['username'] ?? '');

if (!$username) json_err('Kullanıcı adı gerekli.');
if (strtolower($username) === 'admin') json_err('Admin silinemez.');

Supabase::delete('users', "username=eq.$username");

Supabase::insert('admin_audit', [
    'actor'   => $payload['username'],
    'summary' => 'Kullanıcı silindi',
    'detail'  => $username,
]);

json_ok();
