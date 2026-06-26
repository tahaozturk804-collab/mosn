<?php
// POST /api/store/coupon/check
// Body: { "code": "INDIRIM10", "items": [...] }

$payload  = auth_required();
$b        = body();
$code     = strtoupper(trim($b['code'] ?? ''));
$items    = $b['items'] ?? [];
$username = $payload['username'];

if (!$code) json_err('Kupon kodu gerekli.');

$coupon = Supabase::selectOne('store_coupons', "code=eq.$code");
if (!$coupon) json_err('Kupon bulunamadı.');

if (!$coupon['never_expiry'] && $coupon['expiry'] && strtotime($coupon['expiry']) < time()) {
    json_err('Kupon süresi dolmuş.');
}
if ($coupon['usage_limit'] !== null && $coupon['used_count'] >= $coupon['usage_limit']) {
    json_err('Kupon kullanım limiti doldu.');
}
$myUses = $coupon['usage_by_user'][$username] ?? 0;
if ($coupon['per_customer'] !== null && $myUses >= $coupon['per_customer']) {
    json_err('Bu kuponu artık kullanamazsın.');
}

$subtotal = 0;
$eligible = 0;
$pids     = $coupon['product_ids'] ?? [];
foreach ($items as $item) {
    $line = (float)($item['price'] ?? 0) * (int)($item['qty'] ?? 1);
    $subtotal += $line;
    if ($coupon['apply_all'] || in_array($item['productId'] ?? '', $pids)) {
        $eligible += $line;
    }
}

$minPay = (float)($coupon['min_payment'] ?? 0);
if ($eligible < $minPay) {
    json_err("Uygun ürünlerde en az $minPay kredi tutarı gerekiyor.");
}

$discount = $eligible * ((float)$coupon['discount_percent'] / 100);
json_ok([
    'discount'        => round($discount, 2),
    'eligible'        => round($eligible, 2),
    'subtotal'        => round($subtotal, 2),
    'discount_percent'=> $coupon['discount_percent'],
]);
