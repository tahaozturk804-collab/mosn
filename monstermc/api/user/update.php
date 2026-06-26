<?php
// POST /api/user/update
// Body: { "phone", "discord", "avatar", "password_new" (opsiyonel), "password_current" }

$payload  = auth_required();
$b        = body();
$username = $payload['username'];

$user = Supabase::selectOne('users', "username=eq.$username");
if (!$user) json_err('Kullanıcı bulunamadı.', 404);

$update = [];

if (isset($b['phone']))   $update['phone']   = trim($b['phone']);
if (isset($b['discord'])) $update['discord'] = trim($b['discord']);
if (isset($b['avatar']))  $update['avatar']  = trim($b['avatar']);

// Şifre değişikliği
if (!empty($b['password_new'])) {
    if (!password_verify($b['password_current'] ?? '', $user['password_hash'])) {
        json_err('Mevcut şifre yanlış.');
    }
    if (strlen($b['password_new']) < 6) {
        json_err('Yeni şifre en az 6 karakter olmalı.');
    }
    $update['password_hash'] = password_hash($b['password_new'], PASSWORD_BCRYPT);
}

if (empty($update)) json_err('Güncellenecek alan yok.');

Supabase::update('users', "username=eq.$username", $update);
json_ok();
