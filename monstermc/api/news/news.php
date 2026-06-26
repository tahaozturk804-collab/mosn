<?php // /api/news
if ($method === 'GET') { json_ok(Supabase::select('news', 'order=created_at.desc')); }
$payload = auth_required(); require_kurucu($payload);
$b = body();
if ($method === 'POST') {
    $data = ['title' => trim($b['title'] ?? ''), 'content' => trim($b['content'] ?? ''), 'category' => trim($b['category'] ?? 'Genel'), 'author' => $payload['username'], 'pinned' => (bool)($b['pinned'] ?? false), 'updated_at' => date('c')];
    if (!$data['title']) json_err('Başlık gerekli.');
    if (!empty($b['id'])) { Supabase::update('news', "id=eq.{$b['id']}", $data); json_ok(); }
    json_ok(Supabase::insert('news', $data));
}
if ($method === 'DELETE') { Supabase::delete('news', "id=eq.{$b['id']}"); json_ok(); }
json_err('Method not allowed.', 405);
