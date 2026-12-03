<?php
require_once __DIR__ . '/config.php';
require_admin();

$companies = get_companies();
$pageTitle = 'Empresas';
require APP_ROOT . '/includes/header.php';
?>

<div class="page-head">
    <div>
        <h1>Empresas</h1>
        <p class="muted">Cada empresa tiene su propio diseño de carnet vertical.</p>
    </div>
    <div class="page-actions">
        <a class="btn btn-primary" href="company_form.php">+ Nueva empresa</a>
    </div>
</div>

<?php if (!$companies): ?>
    <div class="empty"><p>No hay empresas creadas.</p></div>
<?php else: ?>
    <div class="company-grid">
        <?php foreach ($companies as $c):
            $count = (int) db()->query('SELECT COUNT(*) FROM employees WHERE company_id = ' . (int) $c['id'])->fetchColumn();
            ?>
            <div class="company-tile">
                <div class="company-tile-head">
                    <div class="company-tile-brand">
                        <?php if (!empty($c['logo'])): ?>
                            <img class="company-tile-logo" src="<?= e($c['logo']) ?>" alt="Logo de <?= e($c['name']) ?>">
                        <?php else: ?>
                            <span class="company-tile-logo company-tile-nologo"><?= e(strtoupper(substr($c['name'], 0, 1))) ?></span>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="company-tile-body">
                    <p class="muted"><?= $count ?> empleado(s)</p>
                    <div class="tile-actions">
                        <a class="btn btn-sm" href="company_form.php?id=<?= (int) $c['id'] ?>">Diseñar</a>
                        <?php if ($count > 0): ?>
                            <a class="btn btn-sm" target="_blank" href="print.php?company=<?= (int) $c['id'] ?>">Imprimir</a>
                        <?php endif; ?>
                        <form class="inline" method="post" action="company_delete.php" data-confirm="¿Eliminar la empresa <?= e($c['name']) ?> y todos sus carnets?" data-confirm-label="Eliminar empresa">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
                            <button class="btn btn-sm btn-danger" type="submit">Eliminar</button>
                        </form>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php require APP_ROOT . '/includes/footer.php'; ?>
