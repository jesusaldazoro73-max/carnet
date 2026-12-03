<?php
require_once __DIR__ . '/config.php';
require_login();
require_once APP_ROOT . '/includes/card.php';

$id = (int) ($_GET['id'] ?? 0);
$emp = get_employee($id);
if (!$emp) {
    flash('error', 'El carnet solicitado no existe.');
    redirect('dashboard.php');
}
$company = get_company((int) $emp['company_id']);

$pageTitle = 'Carnet #' . $id;
$extraHead = '<style>@page { size: 54mm 86mm; margin: 0; }</style>';
require APP_ROOT . '/includes/header.php';
?>

<div class="page-head no-print">
    <div>
        <h1>Carnet #<?= (int) $emp['id'] ?></h1>
        <p class="muted"><?= e(trim($emp['first_name'] . ' ' . $emp['last_name'])) ?> · <?= e($company['name']) ?></p>
    </div>
    <div class="page-actions">
        <a class="btn btn-ghost" href="dashboard.php">Volver</a>
        <?php if (is_admin()): ?>
            <a class="btn" href="employee_form.php?id=<?= (int) $emp['id'] ?>">Editar</a>
        <?php endif; ?>
        <button class="btn btn-primary" type="button" onclick="window.print()">Imprimir</button>
    </div>
</div>

<div class="single-card-wrap">
    <?= render_card($emp, $company) ?>
</div>

<?php $back = render_card_back($company); ?>
<?php if ($back !== ''): ?>
<div class="single-card-wrap back-card-wrap">
    <div>
        <p class="muted no-print center-text">Reverso</p>
        <?= $back ?>
    </div>
</div>
<?php endif; ?>

<?php require APP_ROOT . '/includes/footer.php'; ?>
