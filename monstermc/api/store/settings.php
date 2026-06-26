<?php
// GET  /api/store/settings
// POST /api/store/settings  (kurucu)

if ($method === 'GET') {
    $row = Supabase::selectOne('store_settings', 'id=eq.1');
    json_ok($row);
}

$payload = auth_required();
require_kurucu($payload);

$b = body();
Supabase::update('store_settings', 'id=eq.1', [
    'server_name' => trim($b['server_name'] ?? ''),
    'server_ip'   => trim($b['server_ip'] ?? ''),
    'currency'    => trim($b['currency'] ?? 'TL'),
    'logo'        => trim($b['logo'] ?? ''),
    'extra'       => $b['extra'] ?? [],
]);
json_ok();
