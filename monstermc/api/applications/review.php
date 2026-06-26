<?php
// POST /api/applications/review
// Body: { "id": "...", "status": "approved"/"rejected", "note": "..." }

$payload = auth_required();
require_kurucu($payload);

$b      = body();
$id     = trim($b['id'] ?? '');
$status = trim($b['status'] ?? '');
$note   = trim($b['note'] ?? '');

if (!$id || !in_array($status, ['approved', 'rejected'])) {
    json_err('id ve geçerli status gerekli.');
}

Supabase::update('staff_applications', "id=eq.$id", [
    'status'      => $status,
    'reviewer'    => $payload['username'],
    'review_note' => $note,
    'reviewed_at' => date('c'),
]);

Supabase::insert('admin_audit', [
    'actor'   => $payload['username'],
    'summary' => 'Başvuru ' . ($status === 'approved' ? 'onaylandı' : 'reddedildi'),
    'detail'  => "id: $id",
]);

json_ok();
