<?php
// GET  /api/user/cart              → sepeti getir
// POST /api/user/cart              → sepete ekle / güncelle
// DELETE /api/user/cart            → sepeti temizle

$payload  = auth_required();
$username = $payload['username'];

$user = Supabase::selectOne('users', "username=eq.$username");
if (!$user) json_err('Kullanıcı bulunamadı.', 404);

// GET — sepeti döndür
if ($method === 'GET') {
    json_ok($user['cart'] ?? []);
}

// POST — ürün ekle
if ($method === 'POST') {
    $b    = body();
    $name = trim($b['name'] ?? '');
    $price = (float)($b['price'] ?? 0);
    $days  = (int)($b['days'] ?? 0);
    $pid   = trim($b['productId'] ?? '');
    $role  = trim($b['roleToGive'] ?? '');

    if (!$name || $price <= 0) json_err('Geçersiz ürün.');

    $key  = $pid ? "pid:$pid" : "{$name}__{$days}__$price";
    $cart = $user['cart'] ?? [];
    $idx  = array_search($key, array_column($cart, 'key'));

    if ($idx !== false) {
        $cart[$idx]['qty'] = ($cart[$idx]['qty'] ?? 1) + 1;
    } else {
        $cart[] = [
            'key'        => $key,
            'name'       => $name,
            'price'      => $price,
            'days'       => $days,
            'qty'        => 1,
            'productId'  => $pid ?: null,
            'roleToGive' => $role,
        ];
    }

    Supabase::update('users', "username=eq.$username", ['cart' => $cart]);
    json_ok($cart);
}

// DELETE — sepeti temizle
if ($method === 'DELETE') {
    Supabase::update('users', "username=eq.$username", ['cart' => []]);
    json_ok();
}

json_err('Method not allowed.', 405);
