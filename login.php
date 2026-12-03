<?php
require_once __DIR__ . '/config.php';

$current = current_user();
if ($current) {
    redirect($current['role'] === 'admin' ? 'companies.php' : 'dashboard.php');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $username = trim($_POST['username'] ?? '');
    $password = (string) ($_POST['password'] ?? '');

    $stmt = db()->prepare('SELECT * FROM users WHERE username = ?');
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password'])) {
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int) $user['id'];
        flash('success', 'Bienvenido, ' . ($user['full_name'] ?: $user['username']) . '.');
        redirect($user['role'] === 'admin' ? 'companies.php' : 'dashboard.php');
    }

    $error = 'Usuario o contraseña incorrectos.';
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Iniciar sesión · Carnetización</title>
    <link rel="stylesheet" href="assets/style.css?v=<?= (int) @filemtime(APP_ROOT . '/assets/style.css') ?>">
</head>
<body class="login-body">
    <div class="login-card">
        <div class="login-brand"><span class="brand-mark">ID</span></div>
        <h1>Sistema de Carnetización</h1>
        <p class="muted">Ingresa con tus credenciales para continuar.</p>

        <?php if ($error): ?>
            <div class="flash flash-error"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="post" autocomplete="off">
            <?= csrf_field() ?>
            <label>Usuario
                <input type="text" name="username" required autofocus>
            </label>
            <label>Contraseña
                <input type="password" name="password" required>
            </label>
            <button class="btn btn-primary btn-block" type="submit">Entrar</button>
        </form>
    </div>
</body>
</html>
