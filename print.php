<?php
require_once __DIR__ . '/config.php';
require_login();
require_once APP_ROOT . '/includes/card.php';

$companies = get_companies();
$companyId = (int) ($_GET['company'] ?? 0);
$employeeId = (int) ($_GET['employee'] ?? 0);

if ($employeeId > 0) {
    $stmt = db()->prepare('SELECT * FROM employees WHERE id = ?');
    $stmt->execute([$employeeId]);
    $employee = $stmt->fetch();

    if (!$employee) {
        flash('error', 'El carnet no existe.');
        redirect('print.php');
    }

    $company = get_company((int) $employee['company_id']);
    if (!$company) {
        flash('error', 'La empresa no existe.');
        redirect('print.php');
    }

    $employeeName = trim($employee['first_name'] . ' ' . $employee['last_name']);
    $pageTitle = 'Imprimir carnet';
    $extraHead = '<style>@page { size: A4; margin: 8mm; }</style>';
    require APP_ROOT . '/includes/header.php';
    ?>
    <div class="page-head no-print">
        <div>
            <h1>Imprimir carnet</h1>
            <p class="muted"><?= e($employeeName) ?> · <?= e($company['name']) ?></p>
        </div>
        <div class="page-actions">
            <a class="btn btn-ghost" href="print.php">Elegir otra persona</a>
            <?php if (is_admin()): ?>
                <a class="btn" href="employee_form.php?id=<?= (int) $employee['id'] ?>">Editar carnet</a>
            <?php endif; ?>
            <button class="btn btn-primary" type="button" onclick="window.print()">Imprimir</button>
        </div>
    </div>

    <div class="print-sheet">
        <?= render_card($employee, $company) ?>
        <?= render_card_back($company) ?>
    </div>
    <?php
    require APP_ROOT . '/includes/footer.php';
    exit;
}

if ($companyId === 0) {
    $stmt = db()->query('SELECT e.id, e.first_name, e.last_name, e.company_id, c.name AS company_name FROM employees e JOIN companies c ON c.id = e.company_id ORDER BY c.name ASC, e.first_name ASC, e.last_name ASC');
    $people = $stmt->fetchAll();

    $peopleJson = [];
    foreach ($people as $person) {
        $peopleJson[] = [
            'id' => (int) $person['id'],
            'name' => trim($person['first_name'] . ' ' . $person['last_name']),
            'company' => (int) $person['company_id'],
            'companyName' => $person['company_name'],
        ];
    }

    $pageTitle = 'Imprimir carnets';
    require APP_ROOT . '/includes/header.php';
    ?>
    <div class="page-head">
        <div>
            <h1>Imprimir carnets</h1>
            <p class="muted">Elige una persona para imprimir su carnet, o una empresa para imprimir todos sus carnets.</p>
        </div>
    </div>

    <?php if (!$companies): ?>
        <div class="empty"><p>Primero crea una empresa y agrega personas.</p></div>
    <?php else: ?>
        <form class="print-picker" method="get" action="print.php">
            <div class="print-field">
                <label for="printCompany">Empresa</label>
                <select name="company" id="printCompany">
                    <option value="0">Todas las empresas</option>
                    <?php foreach ($companies as $c): ?>
                        <option value="<?= (int) $c['id'] ?>"><?= e($c['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="print-field">
                <label for="printEmployee">Persona</label>
                <select name="employee" id="printEmployee">
                    <option value="0">Elige una persona</option>
                </select>
            </div>
            <div class="print-picker-actions">
                <button class="btn btn-primary" type="submit" id="printGo" disabled>Imprimir</button>
            </div>
        </form>

        <div class="print-hint" id="printHint">
            <p>Selecciona una persona o una empresa para continuar.</p>
        </div>

        <script>
            window.printPeople = <?= json_encode($peopleJson, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
        </script>
    <?php endif; ?>
    <?php
    require APP_ROOT . '/includes/footer.php';
    exit;
}

$company = get_company($companyId);
if (!$company) {
    flash('error', 'La empresa no existe.');
    redirect('print.php');
}

$stmt = db()->prepare('SELECT * FROM employees WHERE company_id = ? ORDER BY id ASC');
$stmt->execute([$companyId]);
$employees = $stmt->fetchAll();

$pageTitle = 'Imprimir ' . $company['name'];
$extraHead = '<style>@page { size: A4; margin: 8mm; }</style>';
require APP_ROOT . '/includes/header.php';
?>

<div class="page-head no-print">
    <div>
        <h1><?= e($company['name']) ?></h1>
        <p class="muted"><?= count($employees) ?> carnet(es) para imprimir.</p>
    </div>
    <div class="page-actions">
        <a class="btn btn-ghost" href="print.php">Elegir persona o empresa</a>
        <button class="btn btn-primary" type="button" onclick="window.print()">Imprimir</button>
    </div>
</div>

<?php if (!$employees): ?>
    <div class="empty"><p>Esta empresa no tiene empleados registrados.</p></div>
<?php else: ?>
    <div class="print-sheet">
        <?php foreach ($employees as $emp): ?>
            <?= render_card($emp, $company) ?>
            <?= render_card_back($company) ?>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php require APP_ROOT . '/includes/footer.php'; ?>
