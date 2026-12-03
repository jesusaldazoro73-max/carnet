<?php
require_once __DIR__ . '/config.php';

$user = current_user();
if ($user) {
    redirect($user['role'] === 'admin' ? 'companies.php' : 'dashboard.php');
}
redirect('login.php');
