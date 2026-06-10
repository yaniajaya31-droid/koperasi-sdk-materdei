<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../../config/config.php';
$_SESSION = [];
session_destroy();
header('Location: ' . BASE_URL . '/pages/auth/login.php');
exit;
