<?php
// GET  /api/store/coupons   → kurucu
// POST /api/store/coupons   → oluştur/güncelle
// DELETE                    → sil

$payload = auth_required();
require_kurucu($payload);

if ($method === 'GET') {
    json_ok(Supabase::select('store_coupons', 'order=id.desc'));
}

if ($method === 'POST') {
    $b = body();
    $data = [
        'code'             => strtoupper(trim($b['code'] ?? '')),
        'discount_percent' => (float)($b['discount_percent'] ?? 0),
        'apply_all'        => (bool)($b['apply_all'] ?? true),
        'product_ids'      => $b['product_ids'] ?? [],
        'min_payment'      => (float)($b['min_payment'] ?? 0),
        'usage_limit'      => isset($b['usage_limit']) ? (int)$b['usage_limit'] : null,
        'per_customer'     => isset($b['per_customer']) ? (int)$b['per_customer'] : null,
        'never_expiry'     => (bool)($b['never_expiry'] ?? true),
        'expiry'           => $b['expiry'] ?? null,
    ];
    if (!$data['code']) json_err('Kupon kodu gerekli.');

    if (!empty($b['id'])) {
        Supabase::update('store_coupons', "id=eq.{$b['id']}", $data);
    } else {
        Supabase::insert('store_coupons', $data);
    }
    json_ok();
}

if ($method === 'DELETE') {
    $b = body();
    Supabase::delete('store_coupons', "id=eq.{$b['id']}");
    json_ok();
}

json_err('Method not allowed.', 405);
