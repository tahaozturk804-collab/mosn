<?php // /api/support/categories
if ($method === 'GET') { json_ok(Supabase::select('support_categories', '')); }
$payload = auth_required(); require_kurucu($payload);
$b = body();
if ($method === 'POST') {
    $data = ['id' => trim($b['id'] ?? ''), 'name' => trim($b['name'] ?? ''), 'role_permissions' => $b['role_permissions'] ?? []];
    if (!$data['id'] || !$data['name']) json_err('id ve name gerekli.');
    if (Supabase::selectOne('support_categories', "id=eq.{$data['id']}")) {
        Supabase::update('support_categories', "id=eq.{$data['id']}", $data);
    } else {
        Supabase::insert('support_categories', $data);
    }
    json_ok();
}
if ($method === 'DELETE') { Supabase::delete('support_categories', "id=eq.{$b['id']}"); json_ok(); }
json_err('Method not allowed.', 405);
