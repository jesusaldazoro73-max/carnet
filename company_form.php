<?php
require_once __DIR__ . '/config.php';
require_admin();

$id = (int) ($_GET['id'] ?? 0);
$company = null;
if ($id > 0) {
    $company = get_company($id);
    if (!$company) {
        flash('error', 'La empresa no existe.');
        redirect('companies.php');
    }
}

$data = $company ?: [
    'name' => '',
    'logo' => '',
    'bg_image' => '',
    'bg_image_back' => '',
];

$pageTitle = $company ? 'Diseño de empresa' : 'Nueva empresa';
require APP_ROOT . '/includes/header.php';
?>

<div class="page-head">
    <div>
        <h1><?= $company ? 'Diseño de empresa' : 'Nueva empresa' ?></h1>
        <p class="muted">Sube la imagen del diseño que tendrá el carnet vertical. El sistema no coloca ningún diseño propio.</p>
    </div>
    <div class="page-actions">
        <a class="btn btn-ghost" href="companies.php">Volver</a>
    </div>
</div>

<div class="editor-grid">
    <form class="card-panel" method="post" action="company_save.php" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= $company ? (int) $company['id'] : 0 ?>">

        <div class="field">
            <label for="name">Nombre de la empresa</label>
            <input type="text" name="name" id="name" value="<?= e($data['name']) ?>" required>
        </div>

        <div class="field">
            <label for="logo">Logo de la empresa</label>
            <div class="dropzone" id="logoDropzone">
                <input type="file" name="logo" id="logo" accept="image/*" hidden>
                <p><strong>Arrastra el logo aquí</strong> o <button type="button" class="link-btn" id="pickLogo">haz clic para elegirlo</button></p>
                <small>Para identificar la empresa en las listas. Medida recomendada: 200 × 200 px (cuadrado, PNG con fondo transparente).</small>
                <div class="photo-selection">
                    <img id="logoPreview" class="photo-selected-thumb" alt="" src="<?= !empty($data['logo']) ? e($data['logo']) : '' ?>" style="display:<?= !empty($data['logo']) ? 'block' : 'none' ?>;">
                    <small id="logoStatus"></small>
                </div>
            </div>
        </div>

        <div class="field">
            <label for="bg_image">Diseño del frente del carnet</label>
            <div class="dropzone" id="designDropzone">
                <input type="file" name="bg_image" id="bg_image" accept="image/*" hidden>
                <p><strong>Arrastra la imagen aquí</strong> o <button type="button" class="link-btn" id="pickDesign">haz clic para elegirla</button></p>
                <small>Imagen vertical de 54 x 86 mm (JPG, PNG, WEBP, GIF, BMP, TIFF, AVIF o HEIC; máx. 30 MB).</small>
                <small id="frontStatus" class="upload-status"></small>
            </div>
            <?php if (!empty($data['bg_image'])): ?>
                <small class="muted">Diseño actual: <?= e(basename($data['bg_image'])) ?></small>
            <?php endif; ?>
        </div>

        <div class="field">
            <label for="bg_image_back">Diseño del reverso del carnet</label>
            <div class="dropzone" id="backDropzone">
                <input type="file" name="bg_image_back" id="bg_image_back" accept="image/*" hidden>
                <p><strong>Arrastra la imagen aquí</strong> o <button type="button" class="link-btn" id="pickBackDesign">haz clic para elegirla</button></p>
                <small>Opcional. Misma medida vertical de 54 x 86 mm (máx. 30 MB).</small>
                <small id="backStatus" class="upload-status"></small>
            </div>
            <?php if (!empty($data['bg_image_back'])): ?>
                <small class="muted">Reverso actual: <?= e(basename($data['bg_image_back'])) ?></small>
            <?php endif; ?>
        </div>

        <div class="form-actions">
            <button class="btn btn-primary" type="submit"><?= $company ? 'Guardar diseño' : 'Crear empresa' ?></button>
            <a class="btn btn-ghost" href="companies.php">Cancelar</a>
        </div>
    </form>

    <div class="preview-panel">
        <h3>Frente <span class="measure">54 × 86 mm</span></h3>
        <div class="carnet" id="frontPreview" style="<?= card_style($data) ?>"></div>
        <?php if (empty($data['bg_image'])): ?><p class="muted">Sin imagen</p><?php endif; ?>

        <h3>Reverso <span class="measure">54 × 86 mm</span></h3>
        <div class="carnet" id="backPreview" style="<?= card_back_style($data) ?>"></div>
        <?php if (empty($data['bg_image_back'])): ?><p class="muted">Sin imagen</p><?php endif; ?>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var frontPreview = document.getElementById('frontPreview');
    var backPreview = document.getElementById('backPreview');

    function setupDropzone(inputId, dropzoneId, pickId, preview, statusId) {
        var input = document.getElementById(inputId);
        var dropzone = document.getElementById(dropzoneId);
        var pick = document.getElementById(pickId);
        var status = document.getElementById(statusId);

        function showDesign(file) {
            if (!file) return;
            if (status) status.textContent = 'Imagen lista: ' + file.name;
            var reader = new FileReader();
            reader.onload = function (ev) {
                preview.style.backgroundImage = "url('" + ev.target.result + "')";
            };
            reader.readAsDataURL(file);
        }

        pick.addEventListener('click', function () { input.click(); });
        input.addEventListener('change', function () {
            if (this.files && this.files[0]) showDesign(this.files[0]);
        });

        dropzone.addEventListener('click', function (event) {
            if (event.target.closest('button')) return;
            input.click();
        });
        ['dragenter', 'dragover'].forEach(function (name) {
            dropzone.addEventListener(name, function (event) {
                event.preventDefault();
                dropzone.classList.add('dragging');
            });
        });
        ['dragleave', 'drop'].forEach(function (name) {
            dropzone.addEventListener(name, function (event) {
                event.preventDefault();
                dropzone.classList.remove('dragging');
            });
        });
        dropzone.addEventListener('drop', function (event) {
            var files = event.dataTransfer && event.dataTransfer.files;
            if (!files || !files.length) return;
            try {
                var dt = new DataTransfer();
                dt.items.add(files[0]);
                input.files = dt.files;
            } catch (err) {}
            showDesign(files[0]);
        });
    }

    setupDropzone('bg_image', 'designDropzone', 'pickDesign', frontPreview, 'frontStatus');
    setupDropzone('bg_image_back', 'backDropzone', 'pickBackDesign', backPreview, 'backStatus');

    (function setupLogo() {
        var input = document.getElementById('logo');
        var dropzone = document.getElementById('logoDropzone');
        var pick = document.getElementById('pickLogo');
        var preview = document.getElementById('logoPreview');
        var status = document.getElementById('logoStatus');

        function showLogo(file) {
            if (!file) return;
            if (status) status.textContent = 'Logo listo: ' + file.name;
            var reader = new FileReader();
            reader.onload = function (ev) {
                preview.src = ev.target.result;
                preview.style.display = 'block';
            };
            reader.readAsDataURL(file);
        }

        pick.addEventListener('click', function () { input.click(); });
        input.addEventListener('change', function () {
            if (this.files && this.files[0]) showLogo(this.files[0]);
        });
        dropzone.addEventListener('click', function (event) {
            if (event.target.closest('button')) return;
            input.click();
        });
        ['dragenter', 'dragover'].forEach(function (name) {
            dropzone.addEventListener(name, function (event) {
                event.preventDefault();
                dropzone.classList.add('dragging');
            });
        });
        ['dragleave', 'drop'].forEach(function (name) {
            dropzone.addEventListener(name, function (event) {
                event.preventDefault();
                dropzone.classList.remove('dragging');
            });
        });
        dropzone.addEventListener('drop', function (event) {
            var files = event.dataTransfer && event.dataTransfer.files;
            if (!files || !files.length) return;
            try {
                var dt = new DataTransfer();
                dt.items.add(files[0]);
                input.files = dt.files;
            } catch (err) {}
            showLogo(files[0]);
        });
    })();
});
</script>
<?php require APP_ROOT . '/includes/footer.php'; ?>
