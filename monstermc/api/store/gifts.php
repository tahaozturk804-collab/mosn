<?php // /api/store/gifts
$payload = auth_required(); require_kurucu($payload);
if ($method === 'GET') { json_ok(Supabase::select('store_gifts', 'order=id.desc')); }
$b = body();
if ($method === 'POST') {
    $data = ['code' => strtoupper(trim($b['code'] ?? '')), 'reward_type' => $b['reward_type'] ?? 'kredi', 'amount' => (float)($b['amount'] ?? 0), 'item_name' => trim($b['item_name'] ?? ''), 'item_days' => (int)($b['item_days'] ?? 0)];
    if (!$data['code']) json_err('Kod gerekli.');
    if (!empty($b['id'])) { Supabase::update('store_gifts', "id=eq.{$b['id']}", $data); json_ok(); }
    json_ok(Supabase::insert('store_gifts', $data));
}
if ($method === 'DELETE') { Supabase::delete('store_gifts', "id=eq.{$b['id']}"); json_ok(); }
json_err('Method not allowed.', 405);
