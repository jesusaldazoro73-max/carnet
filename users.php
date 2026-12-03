<?php
require_once __DIR__ . '/config.php';
$me = require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'create') {
        $username = trim($_POST['username'] ?? '');
        $fullName = trim($_POST['full_name'] ?? '');
        $password = (string) ($_POST['password'] ?? '');
        $role = ($_POST['role'] ?? 'printer') === 'admin' ? 'admin' : 'printer';

        if ($username === '' || $password === '') {
            flash('error', 'Usuario y contraseña son obligatorios.');
        } elseif (strlen($password) < 4) {
            flash('error', 'La contraseña debe tener al menos 4 caracteres.');
        } else {
            $stmt = db()->prepare('SELECT COUNT(*) FROM users WHERE username = ?');
            $stmt->execute([$username]);
            if ((int) $stmt->fetchColumn() > 0) {
                flash('error', 'Ese nombre de usuario ya existe.');
            } else {
                $stmt = db()->prepare('INSERT INTO users (username, password, full_name, role, created_at) VALUES (?,?,?,?,?)');
                $stmt->execute([$username, password_hash($password, PASSWORD_DEFAULT), $fullName, $role, date('c')]);
                flash('success', 'Usuario "' . $username . '" creado con el rol ' . role_label($role) . '.');
            }
        }
    } elseif ($action === 'role') {
        $userId = (int) ($_POST['user_id'] ?? 0);
        $role = ($_POST['role'] ?? 'printer') === 'admin' ? 'admin' : 'printer';

        $stmt = db()->prepare('SELECT * FROM users WHERE id = ?');
        $stmt->execute([$userId]);
        $target = $stmt->fetch();

        if (!$target) {
            flash('error', 'El usuario no existe.');
        } elseif ($userId === (int) $me['id']) {
            flash('error', 'No puedes cambiar tu propio rol.');
        } elseif ($target['role'] === 'admin' && $role !== 'admin' && (int) db()->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn() <= 1) {
            flash('error', 'Debe existir al menos un administrador.');
        } else {
            $stmt = db()->prepare('UPDATE users SET role = ? WHERE id = ?');
            $stmt->execute([$role, $userId]);
            flash('success', 'Rol actualizado a ' . role_label($role) . '.');
        }
    } elseif ($action === 'password') {
        $userId = (int) ($_POST['user_id'] ?? 0);
        $password = (string) ($_POST['password'] ?? '');
        if (strlen($password) < 4) {
            flash('error', 'La contraseña debe tener al menos 4 caracteres.');
        } else {
            $stmt = db()->prepare('UPDATE users SET password = ? WHERE id = ?');
            $stmt->execute([password_hash($password, PASSWORD_DEFAULT), $userId]);
            flash('success', 'Contraseña actualizada.');
        }
    } elseif ($action === 'delete') {
        $userId = (int) ($_POST['user_id'] ?? 0);
        if ($userId === (int) $me['id']) {
            flash('error', 'No puedes eliminar tu propio usuario.');
        } else {
            $stmt = db()->prepare('SELECT * FROM users WHERE id = ?');
            $stmt->execute([$userId]);
            $target = $stmt->fetch();
            if ($target && $target['role'] === 'admin' && (int) db()->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn() <= 1) {
                flash('error', 'Debe existir al menos un administrador.');
            } elseif ($target) {
                $stmt = db()->prepare('DELETE FROM users WHERE id = ?');
                $stmt->execute([$userId]);
                flash('success', 'Usuario eliminado.');
            }
        }
    }

    redirect('users.php');
}

$users = db()->query('SELECT * FROM users ORDER BY role ASC, username ASC')->fetchAll();
$pageTitle = 'Usuarios';
require APP_ROOT . '/includes/header.php';
?>

<div class="page-head">
    <div>
        <h1>Usuarios</h1>
        <p class="muted">Los administradores gestionan todo; los impresores solo pueden ver e imprimir carnets.</p>
    </div>
</div>

<div class="editor-grid">
    <div class="card-panel">
        <h3>Crear usuario</h3>
        <form method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="create">
            <div class="grid-2">
                <div class="field">
                    <label for="username">Usuario</label>
                    <input type="text" name="username" id="username" required>
                </div>
                <div class="field">
                    <label for="full_name">Nombre completo</label>
                    <input type="text" name="full_name" id="full_name">
                </div>
            </div>
            <div class="grid-2">
                <div class="field">
                    <label for="password">Contraseña</label>
                    <input type="text" name="password" id="password" required>
                </div>
                <div class="field">
                    <label for="role">Rol</label>
                    <select name="role" id="role">
                        <option value="printer">Impresor (solo imprimir)</option>
                        <option value="admin">Administrador</option>
                    </select>
                </div>
            </div>
            <button class="btn btn-primary" type="submit">Crear usuario</button>
        </form>
    </div>
</div>

<div class="table-wrap">
    <table class="data-table">
        <thead>
            <tr>
                <th>Usuario</th>
                <th>Nombre</th>
                <th>Rol</th>
                <th>Cambiar rol</th>
                <th>Restablecer contraseña</th>
                <th class="actions-col">Eliminar</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($users as $u): ?>
            <tr>
                <td><strong><?= e($u['username']) ?></strong><?= (int) $u['id'] === (int) $me['id'] ? ' <span class="badge">tú</span>' : '' ?></td>
                <td><?= e($u['full_name'] ?: '—') ?></td>
                <td><span class="role-badge role-<?= e($u['role']) ?>"><?= e(role_label($u['role'])) ?></span></td>
                <td>
                    <?php if ((int) $u['id'] !== (int) $me['id']): ?>
                        <form class="inline" method="post">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="role">
                            <input type="hidden" name="user_id" value="<?= (int) $u['id'] ?>">
                            <select name="role">
                                <option value="printer" <?= $u['role'] === 'printer' ? 'selected' : '' ?>>Impresor</option>
                                <option value="admin" <?= $u['role'] === 'admin' ? 'selected' : '' ?>>Administrador</option>
                            </select>
                            <button class="btn btn-sm" type="submit">Guardar</button>
                        </form>
                    <?php else: ?>
                        <span class="muted">—</span>
                    <?php endif; ?>
                </td>
                <td>
                    <form class="inline" method="post">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="password">
                        <input type="hidden" name="user_id" value="<?= (int) $u['id'] ?>">
                        <input type="text" name="password" placeholder="Nueva contraseña" required>
                        <button class="btn btn-sm" type="submit">Cambiar</button>
                    </form>
                </td>
                <td class="actions-col">
                    <?php if ((int) $u['id'] !== (int) $me['id']): ?>
                        <form class="inline" method="post" data-confirm="¿Eliminar el usuario <?= e($u['username']) ?>?" data-confirm-label="Eliminar usuario">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="user_id" value="<?= (int) $u['id'] ?>">
                            <button class="btn btn-sm btn-danger" type="submit">Eliminar</button>
                        </form>
                    <?php else: ?>
                        <span class="muted">—</span>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php require APP_ROOT . '/includes/footer.php'; ?>
