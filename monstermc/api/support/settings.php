<?php // /api/support/settings
if ($method === 'GET') { json_ok(Supabase::selectOne('support_settings', 'id=eq.1')); }
$payload = auth_required(); require_kurucu($payload);
$b = body();
Supabase::update('support_settings', 'id=eq.1', [
    'message_template'     => $b['message_template'] ?? '',
    'email_on_reply'       => (bool)($b['email_on_reply'] ?? false),
    'max_active_unlimited' => (bool)($b['max_active_unlimited'] ?? true),
    'max_active'           => (int)($b['max_active'] ?? 3),
]);
json_ok();
