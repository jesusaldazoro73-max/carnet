<?php
require_once __DIR__ . '/config.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('companies.php');
}
verify_csrf();

$id = (int) ($_POST['id'] ?? 0);
$company = get_company($id);
if (!$company) {
    flash('error', 'La empresa no existe.');
    redirect('companies.php');
}

$stmt = db()->prepare('SELECT photo FROM employees WHERE company_id = ?');
$stmt->execute([$id]);
foreach ($stmt->fetchAll() as $row) {
    if (!empty($row['photo'])) {
        remove_upload($row['photo']);
    }
}

if (!empty($company['bg_image'])) {
    remove_upload($company['bg_image']);
}
if (!empty($company['bg_image_back'])) {
    remove_upload($company['bg_image_back']);
}
if (!empty($company['logo'])) {
    remove_upload($company['logo']);
}

$stmt = db()->prepare('DELETE FROM companies WHERE id = ?');
$stmt->execute([$id]);

flash('success', 'Empresa y sus carnets fueron eliminados.');
redirect('companies.php');
