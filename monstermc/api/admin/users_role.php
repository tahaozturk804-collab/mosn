<?php
// POST /api/admin/users/role
// Body: { "username": "...", "role": "admin" }

$payload = auth_required();
require_kurucu($payload);

$b        = body();
$username = trim($b['username'] ?? '');
$role     = trim($b['role'] ?? '');

if (!$username || !$role) json_err('Kullanıcı adı ve rol gerekli.');

// Rol var mı?
$exists = Supabase::selectOne('roles', "id=eq.$role");
if (!$exists) json_err('Geçersiz rol.');

Supabase::update('users', "username=eq.$username", ['role_id' => $role]);

Supabase::insert('admin_audit', [
    'actor'   => $payload['username'],
    'summary' => 'Rol değiştirildi',
    'detail'  => "$username → $role",
]);

json_ok();
