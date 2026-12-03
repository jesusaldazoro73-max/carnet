<?php
require_once __DIR__ . '/config.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('dashboard.php');
}
verify_csrf();

$id = (int) ($_POST['id'] ?? 0);
$companyId = (int) ($_POST['company_id'] ?? 0);
$firstName = trim($_POST['first_name'] ?? '');
$lastName = trim($_POST['last_name'] ?? '');
$cedula = trim($_POST['cedula'] ?? '');
$department = trim($_POST['department'] ?? '');
$puesto = trim($_POST['puesto'] ?? '');
$email = trim($_POST['email'] ?? '');

if ($firstName === '' || $lastName === '' || $cedula === '' || !$companyId) {
    flash('error', 'Completa el nombre, apellido, cédula y empresa.');
    redirect('employee_form.php' . ($id ? '?id=' . $id : ''));
}

if (!get_company($companyId)) {
    flash('error', 'La empresa seleccionada no existe.');
    redirect('employee_form.php' . ($id ? '?id=' . $id : ''));
}

$photoX = max(0, min(100, (float) ($_POST['photo_x'] ?? 50)));
$photoY = max(0, min(100, (float) ($_POST['photo_y'] ?? 50)));
$photoZoom = max(100, min(300, (float) ($_POST['photo_zoom'] ?? 100)));
$nameBold = isset($_POST['name_bold']) ? 1 : 0;
$departmentBold = isset($_POST['department_bold']) ? 1 : 0;
$cedulaBold = isset($_POST['cedula_bold']) ? 1 : 0;
$puestoBold = isset($_POST['puesto_bold']) ? 1 : 0;
$removePhoto = !empty($_POST['remove_photo']);

$existing = $id > 0 ? get_employee($id) : null;
if ($id > 0 && !$existing) {
    flash('error', 'El empleado no existe.');
    redirect('dashboard.php');
}

$photoPath = $existing['photo'] ?? null;

try {
    $newPhoto = upload_file('photo', 'photos');
    if ($newPhoto !== null) {
        if ($photoPath) {
            remove_upload($photoPath);
        }
        $photoPath = $newPhoto;
    } elseif ($removePhoto && $photoPath) {
        remove_upload($photoPath);
        $photoPath = null;
        $photoX = 50;
        $photoY = 50;
        $photoZoom = 100;
    }
} catch (RuntimeException $ex) {
    flash('error', $ex->getMessage());
    redirect('employee_form.php' . ($id ? '?id=' . $id : ''));
}

if ($existing) {
    $stmt = db()->prepare('UPDATE employees SET
        company_id = ?, first_name = ?, last_name = ?, cedula = ?, department = ?, puesto = ?, email = ?, photo = ?,
        name_bold = ?, department_bold = ?, cedula_bold = ?, puesto_bold = ?, photo_x = ?, photo_y = ?, photo_zoom = ?
        WHERE id = ?');
    $stmt->execute([
        $companyId, $firstName, $lastName, $cedula, $department, $puesto, $email, $photoPath,
        $nameBold, $departmentBold, $cedulaBold, $puestoBold, $photoX, $photoY, $photoZoom, $id,
    ]);
    flash('success', 'Carnet actualizado correctamente.');
    redirect('employee_form.php?id=' . $id);
}

$stmt = db()->prepare('INSERT INTO employees
    (company_id, first_name, last_name, cedula, department, puesto, email, photo,
     name_bold, department_bold, cedula_bold, puesto_bold, photo_x, photo_y, photo_zoom, created_at)
    VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
$stmt->execute([
    $companyId, $firstName, $lastName, $cedula, $department, $puesto, $email, $photoPath,
    $nameBold, $departmentBold, $cedulaBold, $puestoBold, $photoX, $photoY, $photoZoom, date('c'),
]);

$newId = (int) db()->lastInsertId();
flash('success', 'Empleado agregado con el ID ' . $newId . '. Aparece en la lista de abajo.');
redirect('employee_form.php');
