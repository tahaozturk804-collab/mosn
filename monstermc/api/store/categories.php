<?php
// /api/store/categories
if ($method === 'GET') {
    $rows = Supabase::select('store_categories', 'order=sort_order.asc');
    json_ok($rows);
}
$payload = auth_required(); require_kurucu($payload);
if ($method === 'POST') {
    $b = body();
    if (!empty($b['id'])) {
        Supabase::update('store_categories', "id=eq.{$b['id']}", ['name' => $b['name'] ?? '', 'sort_order' => (int)($b['sort_order'] ?? 0)]);
        json_ok();
    }
    $row = Supabase::insert('store_categories', ['name' => trim($b['name'] ?? ''), 'sort_order' => (int)($b['sort_order'] ?? 0)]);
    json_ok($row);
}
if ($method === 'DELETE') {
    $b = body(); Supabase::delete('store_categories', "id=eq.{$b['id']}"); json_ok();
}
json_err('Method not allowed.', 405);
