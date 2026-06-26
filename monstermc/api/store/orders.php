<?php
// GET /api/store/orders
$payload = auth_required();
if (is_kurucu($payload)) {
    json_ok(Supabase::select('store_orders', 'order=created_at.desc&limit=500'));
} else {
    $username = $payload['username'];
    json_ok(Supabase::select('store_orders', "username=eq.$username&order=created_at.desc"));
}
