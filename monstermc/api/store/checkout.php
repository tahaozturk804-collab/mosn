<?php
// POST /api/store/checkout
// Body: { "coupon_code": "..." }  — sepetteki ürünler doğrudan user'dan alınır

$payload  = auth_required();
$username = $payload['username'];

$user = Supabase::selectOne('users', "username=eq.$username");
if (!$user) json_err('Kullanıcı bulunamadı.', 404);

$cart = $user['cart'] ?? [];
if (empty($cart)) json_err('Sepet boş.');

$b           = body();
$couponCode  = strtoupper(trim($b['coupon_code'] ?? ''));
$discount    = 0;
$coupon      = null;

// Kupon uygula
if ($couponCode) {
    $coupon = Supabase::selectOne('store_coupons', "code=eq.$couponCode");
    if (!$coupon) json_err('Kupon bulunamadı.');
    // Sona erme
    if (!$coupon['never_expiry'] && $coupon['expiry'] && strtotime($coupon['expiry']) < time()) {
        json_err('Kupon süresi dolmuş.');
    }
    // Kullanım limiti
    if ($coupon['usage_limit'] !== null && $coupon['used_count'] >= $coupon['usage_limit']) {
        json_err('Kupon kullanım limiti doldu.');
    }
    // Kişi başı limit
    $myUses = $coupon['usage_by_user'][$username] ?? 0;
    if ($coupon['per_customer'] !== null && $myUses >= $coupon['per_customer']) {
        json_err('Bu kuponu artık kullanamazsın.');
    }
}

// Toplam hesapla
$subtotal = 0;
foreach ($cart as $item) {
    $subtotal += (float)($item['price'] ?? 0) * (int)($item['qty'] ?? 1);
}

if ($coupon) {
    $eligible = 0;
    $pids     = $coupon['product_ids'] ?? [];
    foreach ($cart as $item) {
        if ($coupon['apply_all'] || in_array($item['productId'] ?? '', $pids)) {
            $eligible += (float)($item['price'] ?? 0) * (int)($item['qty'] ?? 1);
        }
    }
    $minPay = (float)($coupon['min_payment'] ?? 0);
    if ($eligible < $minPay) {
        json_err("Uygun ürünlerde en az $minPay kredi tutarı gerekiyor.");
    }
    $discount = $eligible * ((float)$coupon['discount_percent'] / 100);
}

$total = max(0, $subtotal - $discount);

if ((float)$user['kredi'] < $total) {
    json_err('Yetersiz bakiye. Gereken: ' . round($total, 2) . ' kredi.');
}

// Krediyi düş
$newKredi    = (float)$user['kredi'] - $total;
$newTotalSpent = (float)($user['total_spent'] ?? 0) + $total;
$creditHistory = $user['credit_history'] ?? [];
$creditHistory[] = [
    'id'     => time(),
    'ts'     => time() * 1000,
    'amount' => $total,
    'type'   => 'remove',
    'date'   => date('d.m.Y H:i'),
    'note'   => 'Mağaza satın alımı',
];

// Abonelikler / roller ekle
$subscriptions = $user['subscriptions'] ?? [];
$marketHistory = $user['market_history'] ?? [];

foreach ($cart as $item) {
    for ($q = 0; $q < (int)($item['qty'] ?? 1); $q++) {
        if ($item['days'] > 0) {
            $subscriptions[] = [
                'id'      => uniqid('sub_'),
                'name'    => $item['name'],
                'days'    => $item['days'],
                'addedAt' => date('d.m.Y H:i'),
                'expiry'  => date('d.m.Y', strtotime('+' . $item['days'] . ' days')),
            ];
        }
        $marketHistory[] = [
            'id'    => uniqid('mh_'),
            'name'  => $item['name'],
            'price' => $item['price'],
            'date'  => date('d.m.Y H:i'),
        ];
    }

    // Rol verme
    if (!empty($item['roleToGive'])) {
        Supabase::update('users', "username=eq.$username", ['role_id' => $item['roleToGive']]);
    }
}

Supabase::update('users', "username=eq.$username", [
    'kredi'          => $newKredi,
    'total_spent'    => $newTotalSpent,
    'credit_history' => $creditHistory,
    'subscriptions'  => $subscriptions,
    'market_history' => $marketHistory,
    'cart'           => [],
]);

// Sipariş kaydı
Supabase::insert('store_orders', [
    'user_id'     => $user['id'],
    'username'    => $username,
    'items'       => $cart,
    'total'       => $total,
    'coupon_code' => $couponCode,
    'discount'    => $discount,
    'status'      => 'completed',
]);

// Kupon kullanım sayacını artır
if ($coupon) {
    $usageByUser = $coupon['usage_by_user'] ?? [];
    $usageByUser[$username] = ($usageByUser[$username] ?? 0) + 1;
    Supabase::update('store_coupons', "id=eq.{$coupon['id']}", [
        'used_count'    => $coupon['used_count'] + 1,
        'usage_by_user' => $usageByUser,
    ]);
}

json_ok([
    'kredi'    => $newKredi,
    'total'    => $total,
    'discount' => $discount,
]);
