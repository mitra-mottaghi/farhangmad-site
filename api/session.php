<?php
require_once __DIR__ . '/helpers.php';
$user = current_user();
json_response(['ok' => true, 'user' => $user]);
