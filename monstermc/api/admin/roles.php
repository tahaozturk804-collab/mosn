<?php
// GET  /api/admin/roles      → listele
// POST /api/admin/roles      → oluştur/güncelle (body: {id, name, priority, staff, permissions})
// DELETE /api/admin/roles    → sil (body: {id})

$payload = auth_required();
require_kurucu($payload);

if ($method === 'GET') {
    $rows = Supabase::select('roles', 'order=priority.desc');
    json_ok($rows);
}

if ($method === 'POST') {
    $b = body();
    $id   = trim($b['id'] ?? '');
    $name = trim($b['name'] ?? '');
    if (!$id || !$name) json_err('id ve name gerekli.');

    $data = [
        'id'          => $id,
        'name'        => $name,
        'priority'    => (int)($b['priority'] ?? 0),
        'staff'       => (bool)($b['staff'] ?? false),
        'permissions' => $b['permissions'] ?? [],
    ];

    $exists = Supabase::selectOne('roles', "id=eq.$id");
    if ($exists) {
        Supabase::update('roles', "id=eq.$id", $data);
    } else {
        Supabase::insert('roles', $data);
    }
    json_ok();
}

if ($method === 'DELETE') {
    $b  = body();
    $id = trim($b['id'] ?? '');
    if (!$id) json_err('id gerekli.');
    if (in_array($id, ['kurucu', 'oyuncu'])) json_err('Bu rol silinemez.');
    Supabase::delete('roles', "id=eq.$id");
    json_ok();
}

json_err('Method not allowed.', 405);
