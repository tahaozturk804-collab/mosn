<?php
// POST /api/support/tickets/create
// Body: { "category_id": "ban-itiraz", "subject": "...", "message": "..." }

$payload     = auth_required();
$username    = $payload['username'];
$b           = body();
$category_id = trim($b['category_id'] ?? '');
$subject     = trim($b['subject'] ?? '');
$message     = trim($b['message'] ?? '');

if (!$category_id || !$subject || !$message) {
    json_err('Kategori, konu ve mesaj gerekli.');
}

$user = Supabase::selectOne('users', "username=eq.$username");
if (!$user) json_err('Kullanıcı bulunamadı.', 404);

$ticket = Supabase::insert('support_tickets', [
    'user_id'     => $user['id'],
    'username'    => $username,
    'category_id' => $category_id,
    'subject'     => $subject,
    'status'      => 'open',
    'messages'    => [[
        'id'       => uniqid('msg_'),
        'author'   => $username,
        'role'     => $payload['role'],
        'content'  => $message,
        'ts'       => time() * 1000,
        'date'     => date('d.m.Y H:i'),
    ]],
]);

json_ok($ticket);
