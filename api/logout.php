<?php
require_once __DIR__ . '/helpers.php';
start_app_session();
$_SESSION = [];
session_destroy();
json_response(['ok' => true]);
