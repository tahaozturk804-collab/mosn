<?php
// POST /api/auth/login
// Body: { "username": "...", "password": "..." }

$b        = body();
$username = trim($b['username'] ?? '');
$password = $b['password'] ?? '';

if (!$username || !$password) {
    json_err('Kullanıcı adı ve şifre gerekli.');
}

$user = Supabase::selectOne('users', "username=eq.$username");

if (!$user) {
    json_err('Kullanıcı bulunamadı.');
}

if (!password_verify($password, $user['password_hash'])) {
    json_err('Şifre yanlış.');
}

if ($user['blocked']) {
    json_err('Hesabın banlandı: ' . ($user['block_reason'] ?: 'Sebep belirtilmedi.'));
}

// lastSeen güncelle
Supabase::update('users', "id=eq.{$user['id']}", [
    'last_seen' => date('c'),
]);

// Login history ekle
$history = $user['login_history'] ?? [];
$history[] = [
    'ts'   => time() * 1000,
    'date' => date('d.m.Y H:i'),
    'ua'   => substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 120),
    'ip'   => $_SERVER['REMOTE_ADDR'] ?? '',
];
if (count($history) > 100) {
    $history = array_slice($history, -100);
}
Supabase::update('users', "id=eq.{$user['id']}", [
    'login_history' => $history,
]);

// JWT üret
$token = JWT::encode([
    'id'       => $user['id'],
    'username' => $user['username'],
    'role'     => $user['role_id'],
]);

// Cookie olarak da set et (opsiyonel)
setcookie('mc_token', $token, time() + SESSION_TTL, '/', '', true, true);

json_ok([
    'token'    => $token,
    'username' => $user['username'],
    'role'     => $user['role_id'],
    'kredi'    => $user['kredi'],
    'avatar'   => $user['avatar'],
]);
