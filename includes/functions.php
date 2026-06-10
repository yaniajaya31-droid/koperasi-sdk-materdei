<?php
// Fungsi-fungsi helper umum

// Sanitasi output untuk mencegah XSS
function e($str) {
    return htmlspecialchars($str ?? '', ENT_QUOTES, 'UTF-8');
}

// Format mata uang Rupiah
function rupiah($angka) {
    return 'Rp ' . number_format((float)$angka, 0, ',', '.');
}

// Format tanggal Indonesia
function tgl_id($tgl) {
    if (!$tgl) return '-';
    $bulan = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
    $ts = strtotime($tgl);
    return date('d', $ts) . ' ' . $bulan[(int)date('m', $ts) - 1] . ' ' . date('Y H:i', $ts);
}

// Generate CSRF token
function csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

// Verifikasi CSRF token
function csrf_verify($token) {
    if (empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token ?? '')) {
        http_response_code(419);
        die('CSRF token tidak valid. Silakan refresh halaman.');
    }
    return true;
}

// Field CSRF untuk form
function csrf_field() {
    return '<input type="hidden" name="csrf_token" value="' . csrf_token() . '">';
}

// Flash message
function set_flash($type, $msg) {
    $_SESSION['flash'] = ['type' => $type, 'msg' => $msg];
}

function get_flash() {
    if (!empty($_SESSION['flash'])) {
        $f = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $f;
    }
    return null;
}

// Redirect
function redirect($url) {
    header('Location: ' . $url);
    exit;
}

// Sanitasi input
function sanitize($data) {
    if (is_array($data)) {
        return array_map('sanitize', $data);
    }
    return trim(strip_tags($data ?? ''));
}

// Cek role
function has_role($roles) {
    if (empty($_SESSION['user'])) return false;
    if (!is_array($roles)) $roles = [$roles];
    return in_array($_SESSION['user']['role'], $roles);
}

// Pagination helper
function paginate($total, $page, $per = PER_PAGE) {
    $pages = max(1, ceil($total / $per));
    $page = max(1, min($page, $pages));
    return [
        'page' => $page,
        'pages' => $pages,
        'per' => $per,
        'offset' => ($page - 1) * $per,
        'total' => $total,
    ];
}

// Render pagination link HTML
function render_pagination($info, $url) {
    if ($info['pages'] <= 1) return '';
    $html = '<nav class="pagination">';
    $sep = strpos($url, '?') !== false ? '&' : '?';
    for ($i = 1; $i <= $info['pages']; $i++) {
        $active = $i == $info['page'] ? 'active' : '';
        $html .= '<a class="page-link ' . $active . '" href="' . $url . $sep . 'page=' . $i . '">' . $i . '</a>';
    }
    $html .= '</nav>';
    return $html;
}
