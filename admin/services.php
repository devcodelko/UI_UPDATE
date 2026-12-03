<?php
require_once __DIR__ . '/includes/auth.php';

$action = $_GET['action'] ?? 'list';
$id = $_GET['id'] ?? null;

if ($action === 'create') {
    require_permission('services', 'create');
} elseif ($action === 'edit' || $action === 'toggle') {
    require_permission('services', 'edit');
} elseif ($action === 'delete') {
    require_permission('services', 'delete');
} else {
    require_permission('services', 'view');
}

$editItem = null;

if ($id) {
    $editItem = get_item('services', $id);
}

// Handle Form Submission (Create / Update)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    if (isset($_POST['action_type']) && $_POST['action_type'] === 'save_header') {
        require_permission('services', 'edit');
        $oldHeader = get_page_header('services');
        $subtitle = trim($_POST['header_subtitle'] ?? 'Our Core Services');
        $title = trim($_POST['header_title'] ?? 'Results-Driven Technology Services');
        $desc = trim($_POST['header_desc'] ?? '');
        $newHeader = ['subtitle' => $subtitle, 'title' => $title, 'desc' => $desc];

        save_page_header('services', $newHeader);
        log_activity('UPDATE', 'services', 'header', 'Updated Services page header banner', $oldHeader, $newHeader);

        set_flash('success', 'Services page banner header successfully updated!');
        header('Location: services');
        exit;
    }

    $serviceId = !empty($_POST['id']) ? (int)$_POST['id'] : null;
    if ($serviceId) {
        require_permission('services', 'edit');
        $oldSrv = get_item('services', $serviceId);
    } else {
        require_permission('services', 'create');
        $oldSrv = null;
    }
    $title = trim($_POST['title'] ?? '');
    $slug = trim($_POST['slug'] ?? '');
    if (empty($slug)) {
        $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $title)));
    }
    $icon = trim($_POST['icon'] ?? 'fal fa-code');
    $shortDesc = trim($_POST['short_desc'] ?? '');
    $fullDesc = trim($_POST['full_desc'] ?? '');

    // Image handling
    $image = $editItem['image'] ?? 'assets/img/services/service-cloud.png';
    $uploadedImage = upload_image('image');
    if ($uploadedImage) {
        $image = $uploadedImage;
    } elseif (!empty($_POST['custom_image'])) {
        $image = trim($_POST['custom_image']);
    }

    // Features / bullet points
    $features = [];
    if (!empty($_POST['features'])) {
        $lines = explode("\n", $_POST['features']);
        foreach ($lines as $line) {
            $trimmed = trim($line);
            if (!empty($trimmed)) {
                $features[] = $trimmed;
            }
        }
    }

    $serviceData = [
        'id' => $serviceId,
        'title' => $title,
        'slug' => $slug,
        'icon' => $icon,
        'image' => $image,
        'short_desc' => $shortDesc,
        'full_desc' => $fullDesc,
        'features' => $features,
        'is_active' => $oldSrv ? (int)($oldSrv['is_active'] ?? 1) : 1
    ];

    $savedSrv = save_item('services', $serviceData);
    $savedId = $savedSrv['id'] ?? $serviceId;
    if ($serviceId) {
        log_activity('UPDATE', 'services', $savedId, "Updated service '{$title}'", $oldSrv, $savedSrv);
    } else {
        log_activity('CREATE', 'services', $savedId, "Created service '{$title}'", null, $savedSrv);
    }
    set_flash('success', 'Service successfully saved!');
    header('Location: services');
    exit;
}

// Handle Toggle Active/Inactive
if ($action === 'toggle' && $id) {
    handle_admin_toggle_request('services', 'services', $id, 'services', 'title', 'Service');
}

// Handle Delete
if ($action === 'delete' && $id) {
    require_permission('services', 'delete');
    verify_csrf();
    $oldSrv = get_item('services', $id);
    delete_item('services', $id);
    log_activity('DELETE', 'services', $id, "Deleted service '" . ($oldSrv['title'] ?? "#{$id}") . "'", $oldSrv, null);
    set_flash('success', 'Service has been deleted.');
    header('Location: services');
    exit;
}

$pageTitle = 'Services Management';
$currentMenu = 'services';
require_once __DIR__ . '/includes/header.php';

$services = get_data('services');
$servicesHeader = get_page_header('services');
?>

<?php if ($action === 'create' || $action === 'edit'): ?>
    <!-- Form Card -->
    <div class="row">
        <div class="col-lg-9 mx-auto">
            <div class="admin-card">
                <div class="admin-card-header">
                    <h3 class="admin-card-title">
                        <i class="fas fa-<?= $action === 'edit' ? 'edit' : 'plus-circle'; ?> text-primary me-2"></i>
                        <?= $action === 'edit' ? 'Edit Service' : 'Add New Service'; ?>
                    </h3>
                    <a href="services" class="btn btn-sm btn-outline-admin"><i class="fas fa-arrow-left me-1"></i> Back to List</a>
                </div>
                <div class="admin-card-body">
                    <form method="POST" action="services" enctype="multipart/form-data">
                        <input type="hidden" name="csrf_token" value="<?= csrf_token(); ?>">
                        <?php if ($editItem): ?>
                            <input type="hidden" name="id" value="<?= htmlspecialchars($editItem['id']); ?>">
                        <?php endif; ?>

                        <div class="row g-3 mb-3">
                            <div class="col-md-8">
                                <label class="form-label">Service Title</label>
                                <input type="text" name="title" class="form-control" value="<?= htmlspecialchars($editItem['title'] ?? ''); ?>" required placeholder="e.g. Data Bank Management">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">FontAwesome Icon Class</label>
                                <input type="text" name="icon" class="form-control" value="<?= htmlspecialchars($editItem['icon'] ?? 'fal fa-code'); ?>" placeholder="e.g. fal fa-database">
                            </div>
                            <div class="col-12">
                                <label class="form-label">URL Slug (Optional, auto-generated if left blank)</label>
                                <input type="text" name="slug" class="form-control" value="<?= htmlspecialchars($editItem['slug'] ?? ''); ?>" placeholder="e.g. data-bank-management">
                            </div>

                            <div class="col-12">
                                <label class="form-label">Service Illustration / Graphic</label>
                                <?php
                                $savedImg = ($action === 'edit' && !empty($editItem['image'])) ? $editItem['image'] : '';
                                $previewSrc = !empty($savedImg) ? ('../' . htmlspecialchars($savedImg)) : admin_dummy_image_uri('image');
                                ?>
                                <div class="d-flex align-items-center gap-3 mb-2 p-2 border rounded bg-light">
                                    <img id="serviceImgPreview" src="<?= $previewSrc; ?>" alt="Service Illustration Preview" style="width: 70px; height: 70px; object-fit: contain; background: #fff; padding: 4px; border-radius: 6px; border: 1px solid #ddd;">
                                    <div>
                                        <div id="serviceImgLabel" class="fw-semibold fs-13px text-dark">
                                            <?= !empty($savedImg) ? 'Current Image:' : 'No Image Uploaded'; ?>
                                        </div>
                                        <div id="serviceImgName" class="fs-12px text-muted fw-medium">
                                            <?= !empty($savedImg) ? htmlspecialchars(basename($savedImg)) : 'Upload an image below'; ?>
                                        </div>
                                    </div>
                                </div>
                                <input type="file" name="image" id="serviceImageInput" class="form-control" accept="image/*">
                                <div class="form-text">Upload PNG, JPG, WebP or SVG service illustration.</div>
                            </div>

                            <div class="col-12">
                                <label class="form-label">Short Summary (Displayed on Home Page slider & Services Page)</label>
                                <textarea name="short_desc" class="form-control" rows="3" required><?= htmlspecialchars($editItem['short_desc'] ?? ''); ?></textarea>
                            </div>
                            <div class="col-12">
                                <label class="form-label">Full Description (Optional extended details)</label>
                                <textarea name="full_desc" class="form-control" rows="3"><?= htmlspecialchars($editItem['full_desc'] ?? ''); ?></textarea>
                            </div>
                            <div class="col-12">
                                <label class="form-label">Key Features / Deliverables (One per line)</label>
                                <textarea name="features" class="form-control" rows="4" placeholder="Enterprise Data Warehousing &amp; Lakes&#10;Automated ETL / ELT Data Pipelines"><?= htmlspecialchars(implode("\n", $editItem['features'] ?? [])); ?></textarea>
                            </div>
                        </div>

                        <div class="d-flex justify-content-end gap-2">
                            <a href="services" class="btn btn-outline-admin">Cancel</a>
                            <button type="submit" class="btn btn-primary-admin px-4">Save Service</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', function () {
        var fileInput = document.getElementById('serviceImageInput');
        var previewImg = document.getElementById('serviceImgPreview');
        var labelEl = document.getElementById('serviceImgLabel');
        var nameEl = document.getElementById('serviceImgName');

        var originalSrc = previewImg ? previewImg.getAttribute('src') : '';
        var originalLabel = labelEl ? labelEl.textContent.trim() : '';
        var originalName = nameEl ? nameEl.textContent.trim() : '';

        if (fileInput && previewImg) {
            fileInput.addEventListener('change', function () {
                var file = this.files && this.files[0];
                if (file && file.type.match(/^image\//i)) {
                    var reader = new FileReader();
                    reader.onload = function (e) {
                        previewImg.src = e.target.result;
                        if (labelEl) labelEl.textContent = 'Selected Image:';
                        if (nameEl) nameEl.textContent = file.name;
                    };
                    reader.readAsDataURL(file);
                } else {
                    previewImg.src = originalSrc;
                    if (labelEl) labelEl.textContent = originalLabel;
                    if (nameEl) nameEl.textContent = originalName;
                }
            });
        }
    });
    </script>

<?php else: ?>
    <?php if (has_permission('services', 'edit')): ?>
    <!-- Page Banner / Header Card -->
    <div class="admin-card mb-4">
        <div class="admin-card-header">
            <h3 class="admin-card-title"><i class="fas fa-heading text-primary me-2"></i> Services Page Banner / Header Section</h3>
        </div>
        <div class="admin-card-body">
            <form method="POST" action="services">
                <input type="hidden" name="csrf_token" value="<?= csrf_token(); ?>">
                <input type="hidden" name="action_type" value="save_header">
                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="form-label fw-bold">Sub-title / Badge</label>
                        <input type="text" name="header_subtitle" class="form-control" value="<?= htmlspecialchars($servicesHeader['subtitle'] ?? 'Our Core Services'); ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold">Main Banner Heading</label>
                        <input type="text" name="header_title" class="form-control" value="<?= htmlspecialchars($servicesHeader['title'] ?? 'Results-Driven Technology Services'); ?>" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-bold">Description Paragraph</label>
                        <textarea name="header_desc" class="form-control" rows="2" placeholder="Banner summary paragraph"><?= htmlspecialchars($servicesHeader['desc'] ?? ''); ?></textarea>
                    </div>
                </div>
                <div class="d-flex justify-content-end">
                    <button type="submit" class="btn btn-primary-admin px-4"><i class="fas fa-save me-1"></i> Save Header Section</button>
                </div>
            </form>
        </div>
    </div>
    <?php endif; ?>

    <!-- List Table -->
    <div class="admin-card">
        <div class="admin-card-header">
            <h3 class="admin-card-title"><i class="fas fa-cogs text-primary me-2"></i> All Services (<?= count($services); ?>)</h3>
            <?php if (has_permission('services', 'create')): ?>
            <a href="services?action=create" class="btn btn-sm btn-primary-admin"><i class="fas fa-plus me-1"></i> Add Service</a>
            <?php endif; ?>
        </div>
        <div class="table-responsive">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th style="width: 70px;">Graphic</th>
                        <th style="width: 50px;">Icon</th>
                        <th>Service Title</th>
                        <th>Short Description</th>
                        <th>Features</th>
                        <th>Status</th>
                        <th class="text-end" style="width: 100px;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($services)): ?>
                        <tr><td colspan="7" class="text-center py-4 text-muted">No services found. Click "Add Service" to create one.</td></tr>
                    <?php else: ?>
                        <?php foreach ($services as $srv):
                            $isActive = (!isset($srv['is_active']) || (int)$srv['is_active'] === 1);
                        ?>
                            <tr>
                                <td>
                                    <img src="../<?= htmlspecialchars(!empty($srv['image']) ? $srv['image'] : 'assets/img/services/service-cloud.png'); ?>" alt="" style="width: 48px; height: 48px; object-fit: contain; border-radius: 6px; border: 1px solid var(--border-color); background: #fff; padding: 2px;">
                                </td>
                                <td>
                                    <div class="p-2 border rounded bg-light text-center text-primary fs-5" style="width: 44px; height: 44px;">
                                        <i class="<?= htmlspecialchars($srv['icon'] ?? 'fal fa-code'); ?>"></i>
                                    </div>
                                </td>
                                <td>
                                    <strong><?= htmlspecialchars($srv['title']); ?></strong>
                                </td>
                                <td class="fs-13px text-muted" style="max-width: 300px;">
                                    <?= htmlspecialchars($srv['short_desc'] ?? ''); ?>
                                </td>
                                <td>
                                    <span class="badge bg-light text-dark border"><?= count($srv['features'] ?? []); ?> points</span>
                                </td>
                                <td>
                                    <?= render_admin_status_toggle('services', $srv['id'], $isActive, has_permission('services', 'edit')); ?>
                                </td>
                                <td class="text-end">
                                    <div class="action-btns">
                                        <?= render_admin_view_btn([
                                            'title'    => $srv['title'] ?? '',
                                            'subtitle' => 'Slug: ' . ($srv['slug'] ?? ''),
                                            'badge'    => $isActive ? 'Active' : 'Inactive',
                                            'badgeCls' => $isActive ? 'bg-success' : 'bg-secondary',
                                            'image'    => '../' . (!empty($srv['image']) ? $srv['image'] : 'assets/img/services/service-cloud.png'),
                                            'fields'   => [
                                                ['label' => 'Icon Class', 'value' => $srv['icon'] ?? '—'],
                                                ['label' => 'Features Count', 'value' => count($srv['features'] ?? []) . ' points']
                                            ],
                                            'sections' => [
                                                ['title' => 'Short Summary', 'text' => $srv['short_desc'] ?? ''],
                                                ['title' => 'Full Description', 'text' => $srv['full_desc'] ?? ''],
                                                ['title' => 'Key Features & Deliverables', 'list' => $srv['features'] ?? []]
                                            ],
                                            'editUrl'   => has_permission('services', 'edit') ? 'services?action=edit&id=' . urlencode((string)$srv['id']) : '',
                                            'publicUrl' => '../services'
                                        ]); ?>
                                        <?php if (has_permission('services', 'edit')): ?>
                                        <a href="services?action=edit&id=<?= urlencode($srv['id']); ?>" class="btn btn-sm btn-outline-admin" title="Edit"><i class="fas fa-edit"></i></a>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<?php
require_once __DIR__ . '/includes/footer.php';
?>
