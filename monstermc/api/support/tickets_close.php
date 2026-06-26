<?php
// POST /api/support/tickets/close
// Body: { "ticket_id": "..." }

$payload  = auth_required();
$username = $payload['username'];
$b        = body();
$tid      = trim($b['ticket_id'] ?? '');

if (!$tid) json_err('Bilet ID gerekli.');

$ticket = Supabase::selectOne('support_tickets', "id=eq.$tid");
if (!$ticket) json_err('Bilet bulunamadı.', 404);

if ($ticket['username'] !== $username) {
    $user = Supabase::selectOne('users', "username=eq.$username");
    $role = Supabase::selectOne('roles', "id=eq.{$user['role_id']}");
    if (!($role['staff'] ?? false)) json_err('Yetki yok.', 403);
}

Supabase::update('support_tickets', "id=eq.$tid", [
    'status'     => 'closed',
    'updated_at' => date('c'),
]);

json_ok();
