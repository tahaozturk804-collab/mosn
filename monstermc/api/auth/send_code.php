<?php
// POST /api/auth/send-code
// Body: { "email": "..." }

$b     = body();
$email = strtolower(trim($b['email'] ?? ''));

if (!$email || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    json_err('Geçerli e-posta gir.');
}

// Eski OTP'leri temizle
Supabase::delete('otp_codes', "email=eq.$email");

// Yeni kod üret
$code      = str_pad(random_int(100000, 999999), 6, '0', STR_PAD_LEFT);
$expiresAt = date('c', strtotime('+10 minutes'));

Supabase::insert('otp_codes', [
    'email'      => $email,
    'code'       => $code,
    'expires_at' => $expiresAt,
    'used'       => false,
]);

// Mail gönder (Resend)
$html = <<<HTML
<div style="font-family:sans-serif;background:#0a0812;color:#e8e4ff;padding:48px 32px;border-radius:20px;max-width:480px;margin:auto">
  <div style="font-size:26px;font-weight:900;margin-bottom:24px">
    <span style="background:linear-gradient(135deg,#9333ea,#ff6a00);-webkit-background-clip:text;-webkit-text-fill-color:transparent">MONSTER</span>MC
  </div>
  <p style="color:#a09cc0;margin:0 0 20px">E-posta adresini doğrulamak için kodu gir:</p>
  <div style="background:#1a1728;border:1px solid rgba(147,51,234,0.4);border-radius:14px;padding:24px;text-align:center;font-size:42px;font-weight:900;letter-spacing:14px;color:#fff">
    $code
  </div>
  <p style="color:#6b688a;font-size:12px;margin-top:20px;line-height:1.6">
    10 dakika geçerlidir.<br>Bu maili sen istemediysen dikkate alma.
  </p>
</div>
HTML;

$ch = curl_init('https://api.resend.com/emails');
curl_setopt_array($ch, [
    CURLOPT_POST           => true,
    CURLOPT_HTTPHEADER     => [
        'Content-Type: application/json',
        'Authorization: Bearer ' . RESEND_API_KEY,
    ],
    CURLOPT_POSTFIELDS     => json_encode([
        'from'    => 'MonsterMC <onboarding@resend.dev>',
        'to'      => [$email],
        'subject' => 'MonsterMC — E-posta Doğrulama Kodu',
        'html'    => $html,
    ]),
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT        => 10,
]);
$raw  = curl_exec($ch);
$code_http = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($code_http >= 300) {
    json_err('Mail gönderilemedi. Resend API hatası.', 500);
}

json_ok();
