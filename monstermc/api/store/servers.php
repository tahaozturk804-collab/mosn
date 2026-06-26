<?php // /api/store/servers
if ($method === 'GET') { json_ok(Supabase::select('store_servers', 'active=eq.true')); }
$payload = auth_required(); require_kurucu($payload);
$b = body();
if ($method === 'POST') {
    if (!empty($b['id'])) { Supabase::update('store_servers', "id=eq.{$b['id']}", ['name' => $b['name'] ?? '', 'description' => $b['description'] ?? '', 'active' => (bool)($b['active'] ?? true)]); json_ok(); }
    json_ok(Supabase::insert('store_servers', ['name' => trim($b['name'] ?? ''), 'description' => trim($b['description'] ?? ''), 'active' => true]));
}
if ($method === 'DELETE') { Supabase::delete('store_servers', "id=eq.{$b['id']}"); json_ok(); }
json_err('Method not allowed.', 405);
