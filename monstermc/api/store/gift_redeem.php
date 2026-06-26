<?php
// POST /api/store/gift/redeem
// Body: { "code": "HEDIYE123" }

$payload  = auth_required();
$username = $payload['username'];
$b        = body();
$code     = strtoupper(trim($b['code'] ?? ''));

if (!$code) json_err('Hediye kodunu yaz.');

$gift = Supabase::selectOne('store_gifts', "code=eq.$code");
if (!$gift) json_err('Geçersiz kod.');
if ($gift['used']) json_err('Bu kod daha önce kullanılmış.');

$user = Supabase::selectOne('users', "username=eq.$username");
if (!$user) json_err('Kullanıcı bulunamadı.', 404);

$rewardText = '';

if ($gift['reward_type'] === 'kredi' && $gift['amount'] > 0) {
    $newKredi = (float)$user['kredi'] + (float)$gift['amount'];
    $history  = $user['credit_history'] ?? [];
    $history[] = ['id' => time(), 'ts' => time() * 1000, 'amount' => $gift['amount'], 'type' => 'add', 'date' => date('d.m.Y H:i'), 'note' => 'Hediye kodu: ' . $code];
    Supabase::update('users', "username=eq.$username", ['kredi' => $newKredi, 'credit_history' => $history]);
    $rewardText = $gift['amount'] . ' kredi';

} elseif ($gift['reward_type'] === 'chest' && $gift['item_name']) {
    $chest = $user['chest'] ?? [];
    $chest[] = ['id' => uniqid('chest_'), 'name' => $gift['item_name'], 'days' => $gift['item_days'], 'addedAt' => time() * 1000, 'addedDate' => date('d.m.Y H:i')];
    Supabase::update('users', "username=eq.$username", ['chest' => $chest]);
    $rewardText = $gift['item_name'];
}

// Kodu kullanıldı işaretle
Supabase::update('store_gifts', "id=eq.{$gift['id']}", ['used' => true, 'used_by' => $username, 'used_at' => date('c')]);

// Log
Supabase::insert('gift_redeem_log', ['username' => $username, 'code' => $code, 'reward' => $rewardText]);

json_ok(['reward' => $rewardText]);
