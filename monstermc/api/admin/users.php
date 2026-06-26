<?php
// GET  /api/admin/users          → tüm kullanıcıları listele
// POST /api/admin/users          → (kullanıcı oluştur — admin panelinden)

$payload = auth_required();
require_kurucu($payload);

if ($method === 'GET') {
    $users = Supabase::select('users', 'order=registered_at.desc&select=id,username,email,phone,discord,kredi,verified,role_id,avatar,blocked,block_reason,total_spent,last_seen,registered_at,subscriptions,credit_history,chest,chest_history,market_history,login_history,logs,cart');
    json_ok($users);
}

json_err('Method not allowed.', 405);
