<?php // /api/support/quick-replies
$payload = auth_required();
if ($method === 'GET') { json_ok(Supabase::select('support_quick_replies', '')); }
require_kurucu($payload);
$b = body();
if ($method === 'POST') {
    $data = ['title' => trim($b['title'] ?? ''), 'content' => trim($b['content'] ?? '')];
    if (!empty($b['id'])) { Supabase::update('support_quick_replies', "id=eq.{$b['id']}", $data); json_ok(); }
    json_ok(Supabase::insert('support_quick_replies', $data));
}
if ($method === 'DELETE') { Supabase::delete('support_quick_replies', "id=eq.{$b['id']}"); json_ok(); }
json_err('Method not allowed.', 405);
