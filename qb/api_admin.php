<?php
require 'config.php';
require 'ai_config.php';

$action = $_GET['action'] ?? 'status';

if ($action === 'status') {
    json_out(['loggedIn' => !empty($_SESSION['admin']), 'csrf' => csrf_token()]);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_out(['error' => 'POST only'], 405);
}
$in = json_decode(file_get_contents('php://input'), true);
if (!is_array($in) || !hash_equals($_SESSION['csrf'] ?? '', (string)($in['csrf'] ?? ''))) {
    json_out(['error' => 'Bad token'], 403);
}

if ($action === 'login') {
    if (password_verify((string)($in['password'] ?? ''), ADMIN_PASSWORD_HASH)) {
        session_regenerate_id(true);
        $_SESSION['admin'] = true;
        json_out(['ok' => true, 'csrf' => csrf_token()]);
    }
    sleep(1); // slow down brute force a bit
    json_out(['error' => 'Wrong password'], 401);
}

if ($action === 'logout') {
    $_SESSION = [];
    session_destroy();
    json_out(['ok' => true]);
}

json_out(['error' => 'Unknown action'], 400);
