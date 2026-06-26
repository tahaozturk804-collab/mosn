<?php
// POST /api/admin/users/block
// Body: { "username": "...", "blocked": true/false, "reason": "..." }

$payload = auth_required();
require_kurucu($payload);

$b        = body();
$username = trim($b['username'] ?? '');
$blocked  = (bool)($b['blocked'] ?? true);
$reason   = trim($b['reason'] ?? '');

if (!$username) json_err('Kullanıcı adı gerekli.');
if (strtolower($username) === 'admin') json_err('Admin banlanamaz.');

$ok = Supabase::update('users', "username=eq.$username", [
    'blocked'      => $blocked,
    'block_reason' => $reason,
]);

if (!$ok) json_err('İşlem başarısız.', 500);

// Audit log
Supabase::insert('admin_audit', [
    'actor'   => $payload['username'],
    'summary' => $blocked ? 'Kullanıcı banlandı' : 'Ban kaldırıldı',
    'detail'  => "$username" . ($reason ? ": $reason" : ''),
]);

json_ok();
