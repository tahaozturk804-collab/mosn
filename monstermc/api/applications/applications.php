<?php // /api/applications
$payload = auth_required();
if ($method === 'GET') {
    if (is_kurucu($payload)) {
        json_ok(Supabase::select('staff_applications', 'order=created_at.desc'));
    }
    $username = $payload['username'];
    json_ok(Supabase::select('staff_applications', "username=eq.$username&order=created_at.desc"));
}
json_err('Method not allowed.', 405);
