<?php
// POST /api/auth/verify-code
// Body: { "email": "...", "code": "123456" }

$b     = body();
$email = strtolower(trim($b['email'] ?? ''));
$code  = trim($b['code'] ?? '');

if (!$email || !$code) {
    json_err('E-posta ve kod gerekli.');
}

$row = Supabase::selectOne(
    'otp_codes',
    "email=eq.$email&used=eq.false&order=created_at.desc"
);

if (!$row) {
    json_err('Kod bulunamadı veya süresi dolmuş.');
}

if (strtotime($row['expires_at']) < time()) {
    json_err('Kodun süresi dolmuş.');
}

if ($row['code'] !== $code) {
    json_err('Kod hatalı.');
}

// Kullanıldı olarak işaretle
Supabase::update('otp_codes', "id=eq.{$row['id']}", ['used' => true]);

json_ok();
