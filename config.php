<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

date_default_timezone_set('America/Caracas');

define('APP_ROOT', __DIR__);
define('DB_PATH', APP_ROOT . '/data/carnet.sqlite');
define('UPLOAD_PATH', APP_ROOT . '/uploads');

define('DEFAULT_ADMIN_USER', 'admin');
define('DEFAULT_ADMIN_PASS', 'Admin2026!');

require_once APP_ROOT . '/includes/db.php';
require_once APP_ROOT . '/includes/helpers.php';
