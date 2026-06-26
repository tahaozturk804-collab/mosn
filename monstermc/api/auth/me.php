<?php
// GET /api/auth/me

$payload = auth_required();

$user = Supabase::selectOne('users', "username=eq.{$payload['username']}");
if (!$user) {
    json_err('Kullanıcı bulunamadı.', 404);
}

if ($user['blocked']) {
    json_err('Hesabın banlandı.', 403);
}

// Hassas alanları çıkar
unset($user['password_hash']);

json_ok($user);
