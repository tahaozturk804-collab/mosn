<?php
// GET /api/admin/audit
$payload = auth_required();
require_kurucu($payload);

$rows = Supabase::select('admin_audit', 'order=created_at.desc&limit=500');
json_ok($rows);
