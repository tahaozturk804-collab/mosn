<?php
// POST /api/support/tickets/reply
// Body: { "ticket_id": "...", "message": "..." }

$payload  = auth_required();
$username = $payload['username'];
$b        = body();
$tid      = trim($b['ticket_id'] ?? '');
$message  = trim($b['message'] ?? '');

if (!$tid || !$message) json_err('Bilet ID ve mesaj gerekli.');

$ticket = Supabase::selectOne('support_tickets', "id=eq.$tid");
if (!$ticket) json_err('Bilet bulunamadı.', 404);
if ($ticket['status'] === 'closed') json_err('Kapalı bilete mesaj gönderilemez.');

// Yetki: kendi bileti veya staff
if ($ticket['username'] !== $username) {
    $user = Supabase::selectOne('users', "username=eq.$username");
    $role = Supabase::selectOne('roles', "id=eq.{$user['role_id']}");
    if (!($role['staff'] ?? false)) json_err('Yetki yok.', 403);
}

$messages   = $ticket['messages'] ?? [];
$messages[] = [
    'id'      => uniqid('msg_'),
    'author'  => $username,
    'role'    => $payload['role'],
    'content' => $message,
    'ts'      => time() * 1000,
    'date'    => date('d.m.Y H:i'),
];

Supabase::update('support_tickets', "id=eq.$tid", [
    'messages'   => $messages,
    'updated_at' => date('c'),
]);

json_ok();
