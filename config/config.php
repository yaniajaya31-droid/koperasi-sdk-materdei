<?php
// Konfigurasi umum aplikasi
define('APP_NAME', 'Sistem Informasi Koperasi SDK Mater Dei');
define('APP_SHORT', 'Koperasi SDK Mater Dei');
define('BASE_URL', 'http://localhost/koperasi_sdk_materdei');
define('UPLOAD_PATH', __DIR__ . '/../assets/img/');
define('TIMEZONE', 'Asia/Jakarta');
date_default_timezone_set(TIMEZONE);

// Rate limit login
define('LOGIN_MAX_ATTEMPTS', 5);
define('LOGIN_LOCKOUT_MINUTES', 15);

// Pagination
define('PER_PAGE', 10);
