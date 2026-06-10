<?php
// Wajib login & proteksi role
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/functions.php';

if (session_status() === PHP_SESSION_NONE) session_start();

function require_login() {
    if (empty($_SESSION['user'])) {
        redirect(BASE_URL . '/pages/auth/login.php');
    }
}

function require_role($roles) {
    require_login();
    if (!has_role($roles)) {
        http_response_code(403);
        die('<div style="font-family:sans-serif;padding:40px;text-align:center"><h1>403 Akses ditolak</h1><p>Anda tidak memiliki hak akses untuk halaman ini.</p><a href="' . BASE_URL . '/pages/dashboard/index.php">Kembali ke Dashboard</a></div>');
    }
}

function log_login_history($pdo, $user_id, $status) {
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    $ua = $_SERVER['HTTP_USER_AGENT'] ?? '';
    $stmt = $pdo->prepare("INSERT INTO histori_login (user_id, ip_address, user_agent, status) VALUES (?, ?, ?, ?)");
    $stmt->execute([$user_id, $ip, $ua, $status]);
}

function is_login_locked($pdo, $username) {
    $stmt = $pdo->prepare("SELECT COUNT(*) AS c, MAX(attempt_time) AS last FROM login_attempts WHERE username = ? AND attempt_time > (NOW() - INTERVAL ? MINUTE)");
    $stmt->execute([$username, LOGIN_LOCKOUT_MINUTES]);
    $row = $stmt->fetch();
    return $row && $row['c'] >= LOGIN_MAX_ATTEMPTS;
}

function record_login_attempt($pdo, $username) {
    $stmt = $pdo->prepare("INSERT INTO login_attempts (username, ip_address) VALUES (?, ?)");
    $stmt->execute([$username, $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0']);
}

function clear_login_attempts($pdo, $username) {
    $stmt = $pdo->prepare("DELETE FROM login_attempts WHERE username = ?");
    $stmt->execute([$username]);
}