<?php
// POST /api/auth/register
// Body: { "username", "email", "password", "phone" }
// OTP daha önce verify-code ile doğrulanmış olmalı

$b        = body();
$username = trim($b['username'] ?? '');
$email    = strtolower(trim($b['email'] ?? ''));
$password = $b['password'] ?? '';
$phone    = trim($b['phone'] ?? '');

if (!$username || !$email || !$password) {
    json_err('Zorunlu alanları doldur.');
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    json_err('Geçersiz e-posta.');
}
if (strtolower($username) === 'admin') {
    json_err('Bu kullanıcı adı kullanılamaz.');
}
if (strlen($password) < 6) {
    json_err('Şifre en az 6 karakter olmalı.');
}

// OTP doğrulandı mı?
$otp = Supabase::selectOne(
    'otp_codes',
    "email=eq.$email&used=eq.true&order=created_at.desc"
);
if (!$otp) {
    json_err('E-posta doğrulanmamış. Önce kodu doğrula.');
}

// Kullanıcı adı / email çakışması
if (Supabase::selectOne('users', "username=eq.$username")) {
    json_err('Bu kullanıcı adı zaten alınmış.');
}
if (Supabase::selectOne('users', "email=eq.$email")) {
    json_err('Bu e-posta zaten kayıtlı.');
}

// bcrypt hash — Supabase pgcrypto ile
$hash = password_hash($password, PASSWORD_BCRYPT);

$user = Supabase::insert('users', [
    'username'      => $username,
    'email'         => $email,
    'phone'         => $phone,
    'password_hash' => $hash,
    'verified'      => true,
]);

if (!$user) {
    json_err('Kayıt oluşturulamadı. Tekrar dene.', 500);
}

// OTP'yi temizle
Supabase::delete('otp_codes', "email=eq.$email");

json_ok(['username' => $user['username']]);
