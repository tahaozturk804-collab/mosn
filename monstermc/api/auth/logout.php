<?php
// POST /api/auth/logout
setcookie('mc_token', '', time() - 3600, '/', '', true, true);
json_ok();
