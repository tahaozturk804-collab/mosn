<?php
// ============================================================
//  MonsterMC API — index.php (router)
//  Tüm istekler buraya gelir
//  .htaccess: RewriteRule ^api/(.*)$ api/index.php?route=$1
// ============================================================

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

require_once __DIR__ . '/../config/db.php';

$route  = trim($_GET['route'] ?? '', '/');
$method = $_SERVER['REQUEST_METHOD'];

// ── Route map ────────────────────────────────────────────────
$routes = [
    'auth/send-code'        => 'auth/send_code.php',
    'auth/verify-code'      => 'auth/verify_code.php',
    'auth/register'         => 'auth/register.php',
    'auth/login'            => 'auth/login.php',
    'auth/me'               => 'auth/me.php',
    'auth/logout'           => 'auth/logout.php',

    'user/update'           => 'user/update.php',
    'user/kredi/add'        => 'user/kredi_add.php',
    'user/kredi/spend'      => 'user/kredi_spend.php',
    'user/cart'             => 'user/cart.php',
    'user/chest'            => 'user/chest.php',

    'admin/users'           => 'admin/users.php',
    'admin/users/block'     => 'admin/users_block.php',
    'admin/users/delete'    => 'admin/users_delete.php',
    'admin/users/role'      => 'admin/users_role.php',
    'admin/users/kredi'     => 'admin/users_kredi.php',
    'admin/users/chest'     => 'admin/users_chest.php',
    'admin/audit'           => 'admin/audit.php',
    'admin/roles'           => 'admin/roles.php',

    'news'                  => 'news/news.php',
    'news/save'             => 'news/save.php',
    'news/delete'           => 'news/delete.php',

    'support/categories'    => 'support/categories.php',
    'support/tickets'       => 'support/tickets.php',
    'support/tickets/create'=> 'support/tickets_create.php',
    'support/tickets/reply' => 'support/tickets_reply.php',
    'support/tickets/close' => 'support/tickets_close.php',
    'support/quick-replies' => 'support/quick_replies.php',
    'support/settings'      => 'support/settings.php',

    'store/categories'      => 'store/categories.php',
    'store/products'        => 'store/products.php',
    'store/publishers'      => 'store/publishers.php',
    'store/coupons'         => 'store/coupons.php',
    'store/coupon/check'    => 'store/coupon_check.php',
    'store/orders'          => 'store/orders.php',
    'store/checkout'        => 'store/checkout.php',
    'store/gifts'           => 'store/gifts.php',
    'store/gift/redeem'     => 'store/gift_redeem.php',
    'store/settings'        => 'store/settings.php',
    'store/servers'         => 'store/servers.php',
    'store/bulk-discount'   => 'store/bulk_discount.php',

    'applications'          => 'applications/applications.php',
    'applications/submit'   => 'applications/submit.php',
    'applications/review'   => 'applications/review.php',

    'payment/paytr/callback'=> 'payment/paytr_callback.php',
    'payment/paytr/sync'    => 'payment/paytr_sync.php',
];

if (!isset($routes[$route])) {
    http_response_code(404);
    echo json_encode(['ok' => false, 'error' => "Route not found: $route"]);
    exit;
}

$file = __DIR__ . '/' . $routes[$route];
if (!file_exists($file)) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => "Handler missing: {$routes[$route]}"]);
    exit;
}

require $file;
