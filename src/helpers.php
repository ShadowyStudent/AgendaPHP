<?php
if (session_status() === PHP_SESSION_NONE) session_start();

function esc($str) {
    return htmlspecialchars($str ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function set_flash($type, $message) {
    if (session_status() === PHP_SESSION_NONE) session_start();
    if (!isset($_SESSION['flash']) || !is_array($_SESSION['flash'])) $_SESSION['flash'] = [];
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function get_flashes() {
    if (session_status() === PHP_SESSION_NONE) session_start();
    $flashes = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $flashes;
}

function old($key, $default = '') {
    if (session_status() === PHP_SESSION_NONE) session_start();
    if (empty($_SESSION['old']) || !array_key_exists($key, $_SESSION['old'])) return $default;
    return $_SESSION['old'][$key];
}

function set_old(array $data) {
    if (session_status() === PHP_SESSION_NONE) session_start();
    $_SESSION['old'] = $data;
}

function clear_old() {
    if (session_status() === PHP_SESSION_NONE) session_start();
    unset($_SESSION['old']);
}

function generate_csrf_token() {
    if (session_status() === PHP_SESSION_NONE) session_start();
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf_token($token) {
    if (session_status() === PHP_SESSION_NONE) session_start();
    if (empty($token) || empty($_SESSION['csrf_token'])) return false;
    return hash_equals($_SESSION['csrf_token'], $token);
}

$csrf_token = generate_csrf_token();