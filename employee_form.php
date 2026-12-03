<?php
require_once __DIR__ . '/config.php';
require_admin();

$companies = get_companies();
if (!$companies) {
    flash('error', 'Primero debes crear una empresa antes de agregar empleados.');
    redirect('companies.php');
}

$id = (int) ($_GET['id'] ?? 0);
$emp = null;
if ($id > 0) {
    $emp = get_employee($id);
    if (!$emp) {
        flash('error', 'El empleado no existe.');
        redirect('dashboard.php');
    }
}

$defaults = [
    'company_id' => (int) $companies[0]['id'],
    'first_name' => '',
    'last_name' => '',
    'cedula' => '',
    'department' => '',
    'puesto' => '',
    'email' => '',
    'photo' => '',
    'name_bold' => 1,
    'cedula_bold' => 1,
    'department_bold' => 0,
    'puesto_bold' => 0,
    'photo_x' => 50,
    'photo_y' => 50,
    'photo_zoom' => 100,
];
$data = $emp ? array_merge($defaults, $emp) : $defaults;

$selectedCompany = get_company((int) $data['company_id']) ?: $companies[0];
foreach ($companies as $c) {
    if ((int) $c['id'] === (int) $data['company_id']) {
        $selectedCompany = $c;
        break;
    }
}

$companiesJson = [];
foreach ($companies as $c) {
    $companiesJson[(string) $c['id']] = [
        'name' => $c['name'],
        'bg_image' => $c['bg_image'] ? $c['bg_image'] : '',
    ];
}

$editing = $emp !== null;
$fullName = trim($data['first_name'] . ' ' . $data['last_name']);
$pageTitle = $editing ? 'Editar carnet' : 'Nuevo empleado';

$listStmt = db()->query('SELECT e.*, c.name AS company_name, c.logo AS company_logo FROM employees e JOIN companies c ON c.id = e.company_id ORDER BY e.id ASC');
$employees = $listStmt->fetchAll();

require APP_ROOT . '/includes/header.php';
?>

<div class="page-head">
    <div>
        <h1><?= $emp ? 'Editar carnet' : 'Nuevo empleado' ?></h1>
        <p class="muted">
            <?php if ($emp): ?>
                ID de la persona: <span class="id-pill"><?= (int) $emp['id'] ?></span> · Edita foto, nombre, departamento o cédula.
            <?php else: ?>
                El ID se asignará automáticamente al guardar (1, 2, 3...).
            <?php endif; ?>
        </p>
    </div>
    <div class="page-actions">
        <?php if ($emp): ?>
            <a class="btn" target="_blank" href="card.php?id=<?= (int) $emp['id'] ?>">Ver carnet</a>
            <a class="btn" target="_blank" href="print.php?employee=<?= (int) $emp['id'] ?>">Imprimir</a>
            <a class="btn" href="employee_form.php">+ Nuevo empleado</a>
        <?php endif; ?>
        <a class="btn btn-ghost" href="dashboard.php">Volver</a>
    </div>
</div>

<div class="editor-grid<?= $editing ? '' : ' single' ?>">
    <form class="card-panel" method="post" action="employee_save.php" enctype="multipart/form-data" id="employeeForm">
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= $emp ? (int) $emp['id'] : 0 ?>">
        <input type="hidden" name="photo_x" id="photo_x" value="<?= e($data['photo_x']) ?>">
        <input type="hidden" name="photo_y" id="photo_y" value="<?= e($data['photo_y']) ?>">
        <input type="hidden" name="photo_zoom" id="photo_zoom" value="<?= e($data['photo_zoom']) ?>">
        <?php if (!$editing): ?>
            <input type="hidden" name="name_bold" value="1">
            <input type="hidden" name="cedula_bold" value="1">
        <?php endif; ?>

        <div class="field">
            <label for="company_id">Empresa donde trabajará</label>
            <select name="company_id" id="company_id" required>
                <?php foreach ($companies as $c): ?>
                    <option value="<?= (int) $c['id'] ?>" <?= (int) $data['company_id'] === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="grid-2">
            <div class="field">
                <label for="first_name">Nombre</label>
                <input type="text" name="first_name" id="first_name" value="<?= e($data['first_name']) ?>" required>
            </div>
            <div class="field">
                <label for="last_name">Apellido</label>
                <input type="text" name="last_name" id="last_name" value="<?= e($data['last_name']) ?>" required>
            </div>
        </div>

        <div class="grid-2">
            <div class="field">
                <label for="cedula">Cédula</label>
                <input type="text" name="cedula" id="cedula" value="<?= e($data['cedula']) ?>" placeholder="V-12345678" required>
            </div>
            <div class="field">
                <label for="department">Departamento</label>
                <input type="text" name="department" id="department" value="<?= e($data['department']) ?>">
            </div>
        </div>

        <div class="grid-2">
            <div class="field">
                <label for="puesto">Puesto <span class="hint">(opcional)</span></label>
                <input type="text" name="puesto" id="puesto" value="<?= e($data['puesto']) ?>">
            </div>
            <div class="field">
                <label for="email">Correo</label>
                <input type="email" name="email" id="email" value="<?= e($data['email']) ?>">
            </div>
        </div>

        <div class="field">
            <label for="photo">Foto de la persona</label>
            <div class="dropzone" id="dropzone">
                <input type="file" name="photo" id="photo" accept="image/*" hidden>
                <p><strong>Arrastra la foto aquí</strong> o <button type="button" class="link-btn" id="pickPhoto">haz clic para elegirla</button></p>
                <small>Cualquier imagen: JPG, PNG, WEBP, GIF, BMP, TIFF, AVIF o HEIC (máx. 30 MB).<?= $editing ? ' Luego arrastra la foto en la vista previa para acomodarla.' : '' ?></small>
                <div class="photo-selection">
                    <img id="photoSelectedThumb" class="photo-selected-thumb" alt="" style="display:none;">
                    <small id="photoStatus"></small>
                </div>
            </div>
            <?php if (!empty($data['photo'])): ?>
                <small class="muted">Foto actual: <?= e(basename($data['photo'])) ?></small>
                <label class="check" style="margin-top:6px;"><input type="checkbox" name="remove_photo" id="remove_photo" value="1"> Quitar foto actual</label>
            <?php endif; ?>
        </div>

        <?php if ($editing): ?>
        <div class="custom-panel">
            <h3>Ajustes del carnet</h3>
            <div class="check-row">
                <label class="check"><input type="checkbox" name="name_bold" id="name_bold" value="1" <?= !empty($data['name_bold']) ? 'checked' : '' ?>> Nombre en negrilla</label>
                <label class="check"><input type="checkbox" name="department_bold" id="department_bold" value="1" <?= !empty($data['department_bold']) ? 'checked' : '' ?>> Departamento en negrilla</label>
                <label class="check"><input type="checkbox" name="cedula_bold" id="cedula_bold" value="1" <?= !empty($data['cedula_bold']) ? 'checked' : '' ?>> Cédula en negrilla</label>
                <label class="check"><input type="checkbox" name="puesto_bold" id="puesto_bold" value="1" <?= !empty($data['puesto_bold']) ? 'checked' : '' ?>> Puesto en negrilla</label>
            </div>
            <div class="field">
                <label for="zoomRange">Zoom de la foto: <span id="zoomLabel"><?= e($data['photo_zoom']) ?>%</span></label>
                <input type="range" id="zoomRange" min="100" max="300" step="5" value="<?= e($data['photo_zoom']) ?>">
            </div>
            <button type="button" class="btn btn-sm btn-ghost" id="resetPhoto">Centrar foto</button>
        </div>
        <?php endif; ?>

        <div class="form-actions">
            <button class="btn btn-primary" type="submit"><?= $emp ? 'Guardar cambios' : 'Guardar empleado' ?></button>
            <a class="btn btn-ghost" href="dashboard.php">Cancelar</a>
        </div>
    </form>

    <?php if ($editing): ?>
    <div class="preview-panel">
        <h3>Vista previa</h3>
        <p class="muted">Arrastra la foto dentro del marco para acomodarla.</p>
        <div class="carnet" id="previewCard" style="<?= card_style($selectedCompany) ?>">
            <div class="carnet-content">
                <div class="carnet-logo"></div>
                <div class="carnet-photo" id="previewPhotoFrame">
                    <?php if (!empty($data['photo'])): ?>
                        <img id="previewPhoto" src="<?= e($data['photo']) ?>" alt="Foto"
                             style="object-position:<?= e($data['photo_x']) ?>% <?= e($data['photo_y']) ?>%;transform:scale(<?= ((float) $data['photo_zoom'] / 100) ?>);">
                    <?php else: ?>
                        <img id="previewPhoto" alt="Foto" style="display:none;">
                    <?php endif; ?>
                </div>
                <div class="carnet-name" id="previewName" style="font-weight:<?= !empty($data['name_bold']) ? '700' : '400' ?>"><?= e($fullName ?: 'Nombre Apellido') ?></div>
                <div class="carnet-company" id="previewCompany"><?= e($selectedCompany['name']) ?></div>
                <div class="carnet-department" id="previewDepartment" style="<?= empty($data['department']) ? 'display:none;' : '' ?>font-weight:<?= !empty($data['department_bold']) ? '700' : '400' ?>"><?= e($data['department']) ?></div>
                <div class="carnet-cedula" id="previewCedula" style="font-weight:<?= !empty($data['cedula_bold']) ? '700' : '400' ?>">C.I. <?= e($data['cedula'] ?: 'V-00000000') ?></div>
                <div class="carnet-puesto" id="previewPuesto" style="<?= empty($data['puesto']) ? 'display:none;' : '' ?>font-weight:<?= !empty($data['puesto_bold']) ? '700' : '400' ?>"><?= e($data['puesto']) ?></div>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<div class="employee-list">
    <div class="page-head">
        <div>
            <h2>Personas agregadas</h2>
            <p class="muted">Busca y edita la información de cualquier persona.</p>
        </div>
    </div>

    <div class="filters">
        <input type="search" id="peopleSearch" placeholder="Buscar por nombre, apellido, cédula, empresa, departamento, puesto o correo...">
    </div>

    <?php if (!$employees): ?>
        <div class="empty"><p>Todavía no has agregado personas.</p></div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table" id="peopleTable">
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
                <?php foreach ($employees as $person): ?>
                    <?php
                    $searchText = implode(' ', [
                        $person['id'],
                        $person['first_name'],
                        $person['last_name'],
                        $person['cedula'],
                        $person['company_name'],
                        $person['puesto'],
                        $person['department'],
                        $person['email'],
                    ]);
                    ?>
                    <tr data-search="<?= e($searchText) ?>">
                        <td><span class="id-pill"><?= (int) $person['id'] ?></span></td>
                        <td>
                            <?php if ($person['photo']): ?>
                                <img class="thumb" src="<?= e($person['photo']) ?>" alt="">
                            <?php else: ?>
                                <span class="thumb thumb-empty">-</span>
                            <?php endif; ?>
                        </td>
                        <td><strong><?= e(trim($person['first_name'] . ' ' . $person['last_name'])) ?></strong></td>
                        <td><?= e($person['cedula']) ?></td>
                        <td>
                            <span class="company-cell">
                                <?php if (!empty($person['company_logo'])): ?>
                                    <img class="company-mini" src="<?= e($person['company_logo']) ?>" alt="">
                                <?php endif; ?>
                                <?= e($person['company_name']) ?>
                            </span>
                        </td>
                        <td><?= e($person['department'] ?: '—') ?></td>
                        <td><?= e($person['puesto'] ?: '—') ?></td>
                        <td><?= e($person['email'] ?: '—') ?></td>
                        <td class="actions-col">
                            <a class="btn btn-sm" href="employee_form.php?id=<?= (int) $person['id'] ?>">Editar</a>
                            <a class="btn btn-sm" target="_blank" href="card.php?id=<?= (int) $person['id'] ?>">Ver</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <p id="peopleNoResults" class="muted" style="display:none; margin-top:12px;">No se encontraron personas con esa búsqueda.</p>
    <?php endif; ?>
</div>

<script>
    window.COMPANIES = <?= json_encode($companiesJson, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
</script>
<script src="assets/employee-form.js?v=<?= (int) @filemtime(APP_ROOT . '/assets/employee-form.js') ?>"></script>
<?php require APP_ROOT . '/includes/footer.php'; ?>
