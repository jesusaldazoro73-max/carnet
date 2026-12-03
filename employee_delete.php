<?php
require_once __DIR__ . '/config.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('dashboard.php');
}
verify_csrf();

$id = (int) ($_POST['id'] ?? 0);
$emp = get_employee($id);
if (!$emp) {
    flash('error', 'El empleado no existe.');
    redirect('dashboard.php');
}

if (!empty($emp['photo'])) {
    remove_upload($emp['photo']);
}

$stmt = db()->prepare('DELETE FROM employees WHERE id = ?');
$stmt->execute([$id]);

flash('success', 'Carnet eliminado.');
redirect('dashboard.php');
