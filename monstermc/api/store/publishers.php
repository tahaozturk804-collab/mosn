<?php // /api/store/publishers
if ($method === 'GET') { json_ok(Supabase::select('store_publishers', 'order=name.asc')); }
$payload = auth_required(); require_kurucu($payload);
$b = body();
if ($method === 'POST') {
    $data = ['name' => trim($b['name'] ?? ''), 'description' => trim($b['description'] ?? ''), 'avatar' => trim($b['avatar'] ?? '')];
    if (!empty($b['id'])) { Supabase::update('store_publishers', "id=eq.{$b['id']}", $data); json_ok(); }
    json_ok(Supabase::insert('store_publishers', $data));
}
if ($method === 'DELETE') { Supabase::delete('store_publishers', "id=eq.{$b['id']}"); json_ok(); }
json_err('Method not allowed.', 405);
