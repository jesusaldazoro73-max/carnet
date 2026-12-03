<?php
require_once __DIR__ . '/config.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('companies.php');
}
verify_csrf();

$id = (int) ($_POST['id'] ?? 0);
$name = trim($_POST['name'] ?? '');

if ($name === '') {
    flash('error', 'El nombre de la empresa es obligatorio.');
    redirect('company_form.php' . ($id ? '?id=' . $id : ''));
}

$existing = $id > 0 ? get_company($id) : null;
if ($id > 0 && !$existing) {
    flash('error', 'La empresa no existe.');
    redirect('companies.php');
}

$design = $existing['bg_image'] ?? null;
$designBack = $existing['bg_image_back'] ?? null;
$logo = $existing['logo'] ?? null;

try {
    $newLogo = upload_file('logo', 'logos');
    if ($newLogo !== null) {
        if ($logo) {
            remove_upload($logo);
        }
        $logo = $newLogo;
    }

    $newDesign = upload_file('bg_image', 'designs');
    if ($newDesign !== null) {
        if ($design) {
            remove_upload($design);
        }
        $design = $newDesign;
    }

    $newDesignBack = upload_file('bg_image_back', 'designs');
    if ($newDesignBack !== null) {
        if ($designBack) {
            remove_upload($designBack);
        }
        $designBack = $newDesignBack;
    }
} catch (RuntimeException $ex) {
    flash('error', $ex->getMessage());
    redirect('company_form.php' . ($id ? '?id=' . $id : ''));
}

if ($existing) {
    $stmt = db()->prepare('UPDATE companies SET name = ?, logo = ?, bg_image = ?, bg_image_back = ? WHERE id = ?');
    $stmt->execute([$name, $logo, $design, $designBack, $id]);
    flash('success', 'Diseño de la empresa actualizado.');
    redirect('companies.php');
}

$stmt = db()->prepare('INSERT INTO companies (name, logo, bg_image, bg_image_back, created_at) VALUES (?, ?, ?, ?, ?)');
$stmt->execute([$name, $logo, $design, $designBack, date('c')]);

flash('success', 'Empresa creada correctamente.');
redirect('companies.php');
