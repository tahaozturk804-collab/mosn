<?php // /api/store/bulk-discount
if ($method === 'GET') { $row = Supabase::selectOne('store_bulk_discount', 'id=eq.1'); json_ok($row['config'] ?? []); }
$payload = auth_required(); require_kurucu($payload);
$b = body();
Supabase::update('store_bulk_discount', 'id=eq.1', ['config' => $b]);
json_ok();
