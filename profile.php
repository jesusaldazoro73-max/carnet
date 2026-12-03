<?php
require_once __DIR__ . '/config.php';
$me = require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $current = (string) ($_POST['current'] ?? '');
    $new = (string) ($_POST['new'] ?? '');
    $confirm = (string) ($_POST['confirm'] ?? '');

    if (!password_verify($current, $me['password'])) {
        flash('error', 'La contraseña actual no es correcta.');
    } elseif (strlen($new) < 4) {
        flash('error', 'La nueva contraseña debe tener al menos 4 caracteres.');
    } elseif ($new !== $confirm) {
        flash('error', 'Las contraseñas nuevas no coinciden.');
    } else {
        $stmt = db()->prepare('UPDATE users SET password = ? WHERE id = ?');
        $stmt->execute([password_hash($new, PASSWORD_DEFAULT), $me['id']]);
        flash('success', 'Tu contraseña fue actualizada.');
    }
    redirect('profile.php');
}

$pageTitle = 'Mi cuenta';
require APP_ROOT . '/includes/header.php';
?>

<div class="page-head">
    <div>
        <h1>Mi cuenta</h1>
        <p class="muted"><?= e($me['full_name'] ?: $me['username']) ?> · <?= e(role_label($me['role'])) ?></p>
    </div>
</div>

<div class="card-panel narrow">
    <h3>Cambiar contraseña</h3>
    <form method="post">
        <?= csrf_field() ?>
        <div class="field">
            <label for="current">Contraseña actual</label>
            <input type="password" name="current" id="current" required>
        </div>
        <div class="grid-2">
            <div class="field">
                <label for="new">Nueva contraseña</label>
                <input type="password" name="new" id="new" required>
            </div>
            <div class="field">
                <label for="confirm">Repetir nueva contraseña</label>
                <input type="password" name="confirm" id="confirm" required>
            </div>
        </div>
        <button class="btn btn-primary" type="submit">Actualizar contraseña</button>
    </form>
</div>

<?php require APP_ROOT . '/includes/footer.php'; ?>
