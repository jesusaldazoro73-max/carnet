<?php
require_once __DIR__ . '/config.php';
$user = require_login();

$companies = get_companies();

$companyFilter = (int) ($_GET['company'] ?? 0);
$q = trim($_GET['q'] ?? '');

$where = [];
$params = [];
if ($companyFilter > 0) {
    $where[] = 'e.company_id = ?';
    $params[] = $companyFilter;
}
if ($q !== '') {
    $where[] = '(e.first_name LIKE ? OR e.last_name LIKE ? OR e.cedula LIKE ? OR e.department LIKE ? OR e.email LIKE ?)';
    $like = '%' . $q . '%';
    array_push($params, $like, $like, $like, $like, $like);
}

$sql = 'SELECT e.*, c.name AS company_name, c.logo AS company_logo FROM employees e JOIN companies c ON c.id = e.company_id';
if ($where) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}
$sql .= ' ORDER BY e.id ASC';

$stmt = db()->prepare($sql);
$stmt->execute($params);
$employees = $stmt->fetchAll();

$pageTitle = 'Carnets';
$filteredCompany = $companyFilter ? get_company($companyFilter) : null;
require APP_ROOT . '/includes/header.php';
?>

<div class="page-head">
    <div>
        <h1 class="company-heading">
            <?php if (!empty($filteredCompany['logo'])): ?>
                <img class="company-head-logo" src="<?= e($filteredCompany['logo']) ?>" alt="">
            <?php endif; ?>
            Carnets<?= $filteredCompany ? ' · ' . e($filteredCompany['name']) : '' ?>
        </h1>
        <p class="muted"><?= count($employees) ?> carnet(es) encontrados.</p>
    </div>
    <div class="page-actions">
        <?php if (is_admin()): ?>
            <a class="btn btn-primary" href="employee_form.php">+ Nuevo empleado</a>
        <?php endif; ?>
        <?php if ($companyFilter): ?>
            <a class="btn" target="_blank" href="print.php?company=<?= $companyFilter ?>">Imprimir empresa</a>
        <?php else: ?>
            <a class="btn" href="print.php">Imprimir carnets</a>
        <?php endif; ?>
    </div>
</div>

<form class="filters" method="get">
    <input type="text" name="q" placeholder="Buscar por nombre, cédula, departamento o correo" value="<?= e($q) ?>">
    <select name="company">
        <option value="0">Todas las empresas</option>
        <?php foreach ($companies as $c): ?>
            <option value="<?= (int) $c['id'] ?>" <?= $companyFilter === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
        <?php endforeach; ?>
    </select>
    <button class="btn" type="submit">Filtrar</button>
    <?php if ($q !== '' || $companyFilter): ?>
        <a class="btn btn-ghost" href="dashboard.php">Limpiar</a>
    <?php endif; ?>
</form>

<?php if (!$employees): ?>
    <div class="empty">
        <p>No hay empleados registrados todavía.</p>
        <?php if (is_admin()): ?>
            <a class="btn btn-primary" href="employee_form.php">Registrar el primero</a>
        <?php endif; ?>
    </div>
<?php else: ?>
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Foto</th>
                    <th>Nombre y apellido</th>
                    <th>Cédula</th>
                    <th>Empresa</th>
                    <th>Departamento</th>
                    <th>Puesto</th>
                    <th>Correo</th>
                    <th class="actions-col">Acciones</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($employees as $emp): ?>
                <tr>
                    <td><span class="id-pill"><?= (int) $emp['id'] ?></span></td>
                    <td>
                        <?php if ($emp['photo']): ?>
                            <img class="thumb" src="<?= e($emp['photo']) ?>" alt="">
                        <?php else: ?>
                            <span class="thumb thumb-empty">-</span>
                        <?php endif; ?>
                    </td>
                    <td><strong><?= e(trim($emp['first_name'] . ' ' . $emp['last_name'])) ?></strong></td>
                    <td><?= e($emp['cedula']) ?></td>
                    <td>
                        <span class="company-cell">
                            <?php if (!empty($emp['company_logo'])): ?>
                                <img class="company-mini" src="<?= e($emp['company_logo']) ?>" alt="">
                            <?php endif; ?>
                            <?= e($emp['company_name']) ?>
                        </span>
                    </td>
                    <td><?= e($emp['department'] ?: '—') ?></td>
                    <td><?= e($emp['puesto'] ?: '—') ?></td>
                    <td><?= e($emp['email'] ?: '—') ?></td>
                    <td class="actions-col">
                        <a class="btn btn-sm" target="_blank" href="card.php?id=<?= (int) $emp['id'] ?>">Ver</a>
                        <?php if (is_admin()): ?>
                            <a class="btn btn-sm" href="employee_form.php?id=<?= (int) $emp['id'] ?>">Editar</a>
                            <form class="inline" method="post" action="employee_delete.php" data-confirm="¿Eliminar el carnet de <?= e(trim($emp['first_name'] . ' ' . $emp['last_name'])) ?>?" data-confirm-label="Eliminar carnet">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= (int) $emp['id'] ?>">
                                <button class="btn btn-sm btn-danger" type="submit">Eliminar</button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<?php require APP_ROOT . '/includes/footer.php'; ?>
