<?php
// GET /api/support/tickets

$payload  = auth_required();
$username = $payload['username'];

// Kurucu/admin tüm biletleri görür
$user = Supabase::selectOne('users', "username=eq.$username");
$roleId = $user['role_id'] ?? 'oyuncu';

$role = Supabase::selectOne('roles', "id=eq.$roleId");
$isStaff = $role['staff'] ?? false;

if ($isStaff) {
    $tickets = Supabase::select('support_tickets', 'order=updated_at.desc');
} else {
    $tickets = Supabase::select('support_tickets', "username=eq.$username&order=updated_at.desc");
}

json_ok($tickets);
