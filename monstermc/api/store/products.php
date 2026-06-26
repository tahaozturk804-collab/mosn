<?php
// GET  /api/store/products        → tüm ürünler (herkese açık)
// POST /api/store/products        → ekle/güncelle (kurucu)
// DELETE /api/store/products      → sil (kurucu)

if ($method === 'GET') {
    $rows = Supabase::select('store_products', 'active=eq.true&order=sort_order.asc');
    json_ok($rows);
}

$payload = auth_required();
require_kurucu($payload);

if ($method === 'POST') {
    $b = body();
    $data = [
        'name'          => trim($b['name'] ?? ''),
        'description'   => trim($b['description'] ?? ''),
        'price'         => (float)($b['price'] ?? 0),
        'days'          => (int)($b['days'] ?? 0),
        'stock'         => isset($b['stock']) ? (int)$b['stock'] : null,
        'role_to_give'  => trim($b['role_to_give'] ?? ''),
        'category_id'   => $b['category_id'] ?? null,
        'publisher_id'  => $b['publisher_id'] ?? null,
        'active'        => (bool)($b['active'] ?? true),
        'sort_order'    => (int)($b['sort_order'] ?? 0),
        'extra'         => $b['extra'] ?? [],
    ];
    if (!$data['name']) json_err('Ürün adı gerekli.');

    if (!empty($b['id'])) {
        Supabase::update('store_products', "id=eq.{$b['id']}", $data);
        json_ok(['id' => $b['id']]);
    } else {
        $row = Supabase::insert('store_products', $data);
        json_ok($row);
    }
}

if ($method === 'DELETE') {
    $b  = body();
    $id = $b['id'] ?? '';
    if (!$id) json_err('id gerekli.');
    Supabase::delete('store_products', "id=eq.$id");
    json_ok();
}

json_err('Method not allowed.', 405);
