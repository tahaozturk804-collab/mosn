<?php
// POST /api/applications/submit
// Body: { form_data: { ... } }

$payload  = auth_required();
$username = $payload['username'];
$b        = body();

$user = Supabase::selectOne('users', "username=eq.$username");
if (!$user) json_err('Kullanıcı bulunamadı.', 404);

// Bekleyen başvuru var mı?
$existing = Supabase::selectOne('staff_applications', "username=eq.$username&status=eq.pending");
if ($existing) json_err('Zaten bekleyen bir başvurun var.');

Supabase::insert('staff_applications', [
    'username'  => $username,
    'user_id'   => $user['id'],
    'form_data' => $b['form_data'] ?? [],
    'status'    => 'pending',
]);

json_ok();
