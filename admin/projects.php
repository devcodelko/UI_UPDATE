<?php
require_once __DIR__ . '/includes/auth.php';

$action = $_GET['action'] ?? 'list';
$tab = $_GET['tab'] ?? 'cards';
$id = $_GET['id'] ?? null;

if ($action === 'create') {
    require_permission('projects', 'create');
} elseif ($action === 'edit' || $action === 'toggle' || $action === 'restore_default_screenshots') {
    require_permission('projects', 'edit');
} elseif ($action === 'delete' || $action === 'delete_screenshot') {
    require_permission('projects', 'delete');
} else {
    require_permission('projects', 'view');
}

$editItem = null;

if ($id) {
    $editItem = get_item('projects', $id);
}

// Load Project Page Settings (Hero, Client Review, 3D Screenshots Slider)
$projectPage = get_data('projects_page');
if (empty($projectPage)) {
    $projectPage = [
        'hero' => [
            'subtitle' => 'Project Portfolio',
            'title' => 'Results-Driven Projects & Case Studies'
        ],
        'review' => [
            'quote' => '“The team at @Varion Advisors is incredibly dedicated, knowledgeable, and helpful. The delivered platforms were robust, modern, and high performing.”',
            'author_title' => 'Enterprise Partner',
            'author_role' => 'Technology Lead',
            'show_share' => true
        ],
        'screenshots' => [
            'assets/img/screenshots/apps/credil-4.png',
            'assets/img/screenshots/apps/training-2.png',
            'assets/img/screenshots/apps/daylogs-2.png',
            'assets/img/screenshots/apps/geotagging-2.png',
            'assets/img/screenshots/apps/credil-5.png',
            'assets/img/screenshots/apps/training-3.png',
            'assets/img/screenshots/apps/daylogs-3.png',
            'assets/img/screenshots/apps/geotagging-4.png',
            'assets/img/screenshots/apps/training-4.png',
            'assets/img/screenshots/apps/daylogs-4.png',
            'assets/img/screenshots/apps/geotagging-3.png',
            'assets/img/screenshots/apps/credil-4.png'
        ]
    ];
}

// -------------------------------------------------------------
// Handle POST Requests
// -------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $formType = $_POST['form_type'] ?? 'card';

    // 0. Handle Project Page Banner Header Save from Cards Tab
    if ($formType === 'save_header') {
        require_permission('projects', 'edit');
        $oldPage = $projectPage;
        $projectPage['hero']['subtitle'] = trim($_POST['hero_subtitle'] ?? 'Project Portfolio');
        $projectPage['hero']['title'] = trim($_POST['hero_title'] ?? 'Results-Driven Projects & Case Studies');

        save_page_header('projects', [
            'subtitle' => $projectPage['hero']['subtitle'],
            'title' => $projectPage['hero']['title']
        ]);
        save_data('projects_page', $projectPage);
        log_activity('UPDATE', 'projects', 'header', 'Updated Projects page header banner', $oldPage['hero'] ?? null, $projectPage['hero']);

        set_flash('success', 'Projects page banner header successfully updated!');
        header('Location: projects?tab=cards');
        exit;
    }

    // 1. Handle Project Page Settings & Showcase Gallery Update
    if ($formType === 'page_settings') {
        require_permission('projects', 'edit');
        $oldPage = $projectPage;
        $projectPage['hero']['subtitle'] = trim($_POST['hero_subtitle'] ?? 'Project Portfolio');
        $projectPage['hero']['title'] = trim($_POST['hero_title'] ?? 'Results-Driven Projects & Case Studies');

        save_page_header('projects', [
            'subtitle' => $projectPage['hero']['subtitle'],
            'title' => $projectPage['hero']['title']
        ]);

        $projectPage['review']['quote'] = trim($_POST['review_quote'] ?? '');
        $projectPage['review']['author_title'] = trim($_POST['author_title'] ?? 'Enterprise Partner');
        $projectPage['review']['author_role'] = trim($_POST['author_role'] ?? 'Technology Lead');
        $projectPage['review']['show_share'] = !empty($_POST['show_share']);

        // Handle New Showcase Screenshots Upload
        if (!empty($_FILES['new_screenshots']['name'][0])) {
            foreach ($_FILES['new_screenshots']['name'] as $idx => $fname) {
                if ($_FILES['new_screenshots']['error'][$idx] === UPLOAD_ERR_OK) {
                    $ext = strtolower(pathinfo($fname, PATHINFO_EXTENSION));
                    if (in_array($ext, ['png', 'jpg', 'jpeg', 'webp'])) {
                        $safeName = 'gallery_' . time() . '_' . bin2hex(random_bytes(3)) . '.' . $ext;
                        if (move_uploaded_file($_FILES['new_screenshots']['tmp_name'][$idx], UPLOAD_DIR . '/' . $safeName)) {
                            $projectPage['screenshots'][] = 'assets/img/uploads/' . $safeName;
                        }
                    }
                }
            }
        }

        save_data('projects_page', $projectPage);
        log_activity('UPDATE', 'projects', 'page_settings', 'Updated Projects page review & screenshots', $oldPage, $projectPage);
        set_flash('success', 'Project page content & screenshots gallery updated successfully!');
        header('Location: projects?tab=page_settings');
        exit;
    }

    // 2. Handle Project Card Save (Create / Edit)
    $projectId = !empty($_POST['id']) ? (int)$_POST['id'] : null;
    if ($projectId) {
        require_permission('projects', 'edit');
        $oldProj = get_item('projects', $projectId);
    } else {
        require_permission('projects', 'create');
        $oldProj = null;
    }
    $title = trim($_POST['title'] ?? '');
    $category = trim($_POST['category'] ?? 'ENTERPRISE SOLUTION');
    $desc = trim($_POST['description'] ?? '');
    $color = trim($_POST['color'] ?? '#0284c7');
    $status = trim($_POST['status'] ?? 'Live');
    $badgeClass = ($status === 'Development') ? 'badge-dev' : 'badge-live';

    // Checklist
    $checklist = [];
    if (!empty($_POST['checklist'])) {
        $lines = explode("\n", $_POST['checklist']);
        foreach ($lines as $line) {
            $t = trim($line);
            if (!empty($t)) $checklist[] = $t;
        }
    }

    // Action buttons
    $actions = [];
    $liveLink = trim($_POST['live_link'] ?? '');
    $demoLink = trim($_POST['demo_link'] ?? '');
    if (!empty($liveLink)) {
        $actions[] = ['url' => $liveLink, 'label' => 'Live Demo'];
    }
    if (!empty($demoLink)) {
        $actions[] = ['url' => $demoLink, 'label' => 'Explore Portal'];
    }

    // Screenshots
    $screenshots = $editItem['screenshots'] ?? [];
    if (!empty($_FILES['screenshots']['name'][0])) {
        foreach ($_FILES['screenshots']['name'] as $idx => $fname) {
            if ($_FILES['screenshots']['error'][$idx] === UPLOAD_ERR_OK) {
                $ext = strtolower(pathinfo($fname, PATHINFO_EXTENSION));
                if (in_array($ext, ['png', 'jpg', 'jpeg', 'webp', 'svg'])) {
                    $safe = 'project_' . time() . '_' . bin2hex(random_bytes(3)) . '.' . $ext;
                    move_uploaded_file($_FILES['screenshots']['tmp_name'][$idx], UPLOAD_DIR . '/' . $safe);
                    $screenshots[] = 'assets/img/uploads/' . $safe;
                }
            }
        }
    }

    // Gradient based on color
    $gradient = $editItem['gradient'] ?? 'linear-gradient(135deg, #38bdf8 0%, #2563eb 100%)';
    if (!empty($_POST['gradient'])) {
        $gradient = trim($_POST['gradient']);
    }

    $projectData = [
        'id' => $projectId,
        'title' => $title,
        'category' => $category,
        'color' => $color,
        'gradient' => $gradient,
        'status' => $status,
        'badge_class' => $badgeClass,
        'desc' => $desc,
        'description' => $desc,
        'checklist' => $checklist,
        'actions' => $actions,
        'screenshots' => $screenshots,
        'live_link' => $liveLink,
        'is_active' => $oldProj ? (int)($oldProj['is_active'] ?? 1) : 1
    ];

    $savedProj = save_item('projects', $projectData);
    $savedId = $savedProj['id'] ?? $projectId;
    if ($projectId) {
        log_activity('UPDATE', 'projects', $savedId, "Updated project card '{$title}'", $oldProj, $savedProj);
    } else {
        log_activity('CREATE', 'projects', $savedId, "Created project card '{$title}'", null, $savedProj);
    }
    set_flash('success', 'Project card successfully saved!');
    header('Location: projects?tab=cards');
    exit;
}

// -------------------------------------------------------------
// Handle Delete Screenshot from 3D Gallery
// -------------------------------------------------------------
if ($action === 'delete_screenshot') {
    require_permission('projects', 'delete');
    verify_csrf();
    $scIdx = isset($_GET['idx']) ? (int)$_GET['idx'] : -1;
    if ($scIdx >= 0 && isset($projectPage['screenshots'][$scIdx])) {
        $removedImg = $projectPage['screenshots'][$scIdx];
        array_splice($projectPage['screenshots'], $scIdx, 1);
        save_data('projects_page', $projectPage);
        log_activity('DELETE', 'projects', "screenshot_{$scIdx}", "Removed project showcase screenshot", ['screenshot' => $removedImg], null);
        set_flash('success', 'Showcase screenshot removed successfully.');
    }
    header('Location: projects?tab=page_settings');
    exit;
}

// -------------------------------------------------------------
// Handle Restore Default Screenshots
// -------------------------------------------------------------
if ($action === 'restore_default_screenshots') {
    require_permission('projects', 'edit');
    verify_csrf();
    $oldScreens = $projectPage['screenshots'] ?? [];
    $projectPage['screenshots'] = [
        'assets/img/screenshots/apps/credil-4.png',
        'assets/img/screenshots/apps/training-2.png',
        'assets/img/screenshots/apps/daylogs-2.png',
        'assets/img/screenshots/apps/geotagging-2.png',
        'assets/img/screenshots/apps/credil-5.png',
        'assets/img/screenshots/apps/training-3.png',
        'assets/img/screenshots/apps/daylogs-3.png',
        'assets/img/screenshots/apps/geotagging-4.png',
        'assets/img/screenshots/apps/training-4.png',
        'assets/img/screenshots/apps/daylogs-4.png',
        'assets/img/screenshots/apps/geotagging-3.png',
        'assets/img/screenshots/apps/credil-4.png'
    ];
    save_data('projects_page', $projectPage);
    log_activity('UPDATE', 'projects', 'screenshots_reset', 'Restored default project showcase screenshots', $oldScreens, $projectPage['screenshots']);
    set_flash('success', 'Default showcase screenshots restored.');
    header('Location: projects?tab=page_settings');
    exit;
}

// -------------------------------------------------------------
// Handle Project Card Active/Inactive Toggle
// -------------------------------------------------------------
if ($action === 'toggle' && $id) {
    handle_admin_toggle_request('projects', 'projects', $id, 'projects?tab=cards', 'title', 'Project card');
}

// -------------------------------------------------------------
// Handle Project Card Delete
// -------------------------------------------------------------
if ($action === 'delete' && $id) {
    require_permission('projects', 'delete');
    verify_csrf();
    $oldProj = get_item('projects', $id);
    delete_item('projects', $id);
    log_activity('DELETE', 'projects', $id, "Deleted project card '" . ($oldProj['title'] ?? "#{$id}") . "'", $oldProj, null);
    set_flash('success', 'Project card deleted.');
    header('Location: projects?tab=cards');
    exit;
}

$projects = get_data('projects');

$pageTitle = 'Projects Management';
$currentMenu = 'projects';
require_once __DIR__ . '/includes/header.php';
?>

<?php if ($action === 'create' || $action === 'edit'): ?>
    <!-- Project Card Form -->
    <div class="row">
        <div class="col-lg-9 mx-auto">
            <div class="admin-card">
                <div class="admin-card-header">
                    <h3 class="admin-card-title">
                        <i class="fas fa-<?= $action === 'edit' ? 'edit' : 'plus-circle'; ?> text-primary me-2"></i>
                        <?= $action === 'edit' ? 'Edit Showcase Project Card' : 'Add New Project Card'; ?>
                    </h3>
                    <a href="projects?tab=cards" class="btn btn-sm btn-outline-admin"><i class="fas fa-arrow-left me-1"></i> Back to Projects</a>
                </div>
                <div class="admin-card-body">
                    <form method="POST" action="projects" enctype="multipart/form-data">
                        <input type="hidden" name="csrf_token" value="<?= csrf_token(); ?>">
                        <input type="hidden" name="form_type" value="card">
                        <?php if ($editItem): ?>
                            <input type="hidden" name="id" value="<?= htmlspecialchars($editItem['id']); ?>">
                        <?php endif; ?>

                        <div class="row g-3 mb-3">
                            <div class="col-md-7">
                                <label class="form-label">Project Name <span class="text-danger">*</span></label>
                                <input type="text" name="title" class="form-control" value="<?= htmlspecialchars($editItem['title'] ?? ''); ?>" required placeholder="e.g. e-Office">
                            </div>
                            <div class="col-md-5">
                                <label class="form-label">Category Tag (Upper Title) <span class="text-danger">*</span></label>
                                <input type="text" name="category" class="form-control" value="<?= htmlspecialchars($editItem['category'] ?? 'ENTERPRISE CRM & WORKFLOWS'); ?>" required placeholder="e.g. ENTERPRISE CRM &amp; WORKFLOWS">
                            </div>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-4">
                                <label class="form-label">Accent Theme Color</label>
                                <div class="input-group">
                                    <input type="color" name="color" class="form-control form-control-color" value="<?= htmlspecialchars($editItem['color'] ?? '#0284c7'); ?>">
                                    <input type="text" class="form-control" value="<?= htmlspecialchars($editItem['color'] ?? '#0284c7'); ?>" readonly>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Status Badge</label>
                                <select name="status" class="form-select">
                                    <option value="Live" <?= (($editItem['status'] ?? 'Live') === 'Live') ? 'selected' : ''; ?>>Live (Active)</option>
                                    <option value="Development" <?= (($editItem['status'] ?? '') === 'Development') ? 'selected' : ''; ?>>Development</option>
                                    <option value="Beta" <?= (($editItem['status'] ?? '') === 'Beta') ? 'selected' : ''; ?>>Beta</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Gradient Style</label>
                                <input type="text" name="gradient" class="form-control" value="<?= htmlspecialchars($editItem['gradient'] ?? 'linear-gradient(135deg, #38bdf8 0%, #2563eb 100%)'); ?>" placeholder="CSS linear-gradient(...)">
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Project Description</label>
                            <textarea name="description" class="form-control" rows="3" placeholder="Overview of what the platform delivers..."><?= htmlspecialchars($editItem['desc'] ?? ($editItem['description'] ?? '')); ?></textarea>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Checklist Bullet Points (One per line)</label>
                            <textarea name="checklist" class="form-control" rows="4" placeholder="Digital file tracking &amp; document movement&#10;Automated task approval &amp; dispatch routing&#10;Role-based security &amp; audit trails"><?= htmlspecialchars(implode("\n", $editItem['checklist'] ?? [])); ?></textarea>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label">Live Link (URL)</label>
                                <input type="url" name="live_link" class="form-control" value="<?= htmlspecialchars($editItem['live_link'] ?? ($editItem['actions'][0]['url'] ?? '')); ?>" placeholder="https://example.com/live">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Secondary / Portal Link (URL)</label>
                                <input type="url" name="demo_link" class="form-control" value="<?= htmlspecialchars($editItem['actions'][1]['url'] ?? ''); ?>" placeholder="https://example.com/demo">
                            </div>
                        </div>

                        <div class="mb-4">
                            <label class="form-label">Screenshots / Logo Images (Select up to 2)</label>
                            <?php $hasProjectImgs = ($action === 'edit' && !empty($editItem['screenshots'])); ?>
                            <div id="projectScreenshotsPreview" class="d-flex flex-wrap gap-3 mb-2 p-2 border rounded bg-light">
                                <?php if ($hasProjectImgs): ?>
                                    <?php foreach ($editItem['screenshots'] as $sc): ?>
                                        <div class="d-flex align-items-center gap-2 bg-white border rounded p-2">
                                            <img src="../<?= htmlspecialchars($sc); ?>" alt="Screenshot" style="width: 56px; height: 56px; border-radius: 6px; object-fit: cover;">
                                            <small class="text-muted fw-medium"><?= htmlspecialchars(basename($sc)); ?></small>
                                        </div>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <div class="d-flex align-items-center gap-3">
                                        <img src="<?= admin_dummy_image_uri('image'); ?>" alt="Image Preview" style="width: 64px; height: 64px; object-fit: contain; background: #fff; padding: 4px; border-radius: 6px; border: 1px solid #ddd;">
                                        <div>
                                            <div class="fw-semibold fs-13px text-dark">No Images Uploaded</div>
                                            <small class="text-muted fw-medium">Upload up to 2 images below</small>
                                        </div>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <input type="file" name="screenshots[]" id="projectScreenshotsInput" class="form-control" multiple accept="image/*">
                            <div class="form-text">First image is used as Logo/Card icon; second is rendered as Device Screen Mockup.</div>
                        </div>

                        <div class="d-flex justify-content-end gap-2">
                            <a href="projects?tab=cards" class="btn btn-outline-admin">Cancel</a>
                            <button type="submit" class="btn btn-admin-primary">
                                <i class="fas fa-save me-1"></i> <?= $action === 'edit' ? 'Update Project Card' : 'Save Project Card'; ?>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', function () {
        var input = document.getElementById('projectScreenshotsInput');
        var box = document.getElementById('projectScreenshotsPreview');
        if (!input || !box) return;

        var originalHtml = box.innerHTML;
        input.addEventListener('change', function () {
            var files = Array.prototype.slice.call(this.files || []).filter(function (f) {
                return f.type && f.type.match(/^image\//i);
            });
            if (files.length === 0) {
                box.innerHTML = originalHtml;
                return;
            }
            box.innerHTML = '';
            files.slice(0, 2).forEach(function (file) {
                var item = document.createElement('div');
                item.className = 'd-flex align-items-center gap-2 bg-white border rounded p-2';
                var img = document.createElement('img');
                img.style.width = '56px';
                img.style.height = '56px';
                img.style.borderRadius = '6px';
                img.style.objectFit = 'cover';
                var label = document.createElement('small');
                label.className = 'text-muted fw-medium';
                label.textContent = file.name;
                item.appendChild(img);
                item.appendChild(label);
                box.appendChild(item);

                var reader = new FileReader();
                reader.onload = function (e) { img.src = e.target.result; };
                reader.readAsDataURL(file);
            });
        });
    });
    </script>

<?php else: ?>
    <!-- Top Navigation Header -->
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
        <div>
            <h2 class="h4 fw-bold mb-1">Projects &amp; Portfolio Management</h2>
            <p class="text-muted mb-0">Manage all flagship applications, client testimonial review, and 3D showcase screenshots.</p>
        </div>
        <div class="d-flex gap-2">
            <?php if ($tab === 'cards' && has_permission('projects', 'create')): ?>
                <a href="projects?action=create" class="btn btn-admin-primary">
                    <i class="fas fa-plus me-1"></i> Add New Project Card
                </a>
            <?php endif; ?>
            <a href="../project.php" target="_blank" class="btn btn-outline-admin">
                <i class="fas fa-external-link-alt me-1"></i> View Live Page
            </a>
        </div>
    </div>

    <!-- Navigation Tabs -->
    <ul class="nav nav-pills mb-4 gap-2 border-bottom pb-3">
        <li class="nav-item">
            <a class="nav-link <?= $tab === 'cards' ? 'active' : ''; ?> px-4 py-2" href="projects?tab=cards">
                <i class="fas fa-layer-group me-2"></i> Stacking Project Cards (<?= count($projects); ?>)
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?= $tab === 'page_settings' ? 'active' : ''; ?> px-4 py-2" href="projects?tab=page_settings">
                <i class="fas fa-sliders-h me-2"></i> Page Review &amp; 3D Showcase Gallery
            </a>
        </li>
    </ul>

    <?php if ($tab === 'page_settings'): ?>
        <!-- Tab 2: Page Content & 3D Screenshots Gallery -->
        <div class="row g-4">
            <!-- Left Column: Page Header & Client Review Form -->
            <div class="col-lg-7">
                <div class="admin-card">
                    <div class="admin-card-header">
                        <h3 class="admin-card-title">
                            <i class="fas fa-quote-left text-primary me-2"></i> Page Header &amp; Client Review Section
                        </h3>
                    </div>
                    <div class="admin-card-body">
                        <form method="POST" action="projects?tab=page_settings" enctype="multipart/form-data">
                            <input type="hidden" name="csrf_token" value="<?= csrf_token(); ?>">
                            <input type="hidden" name="form_type" value="page_settings">

                            <div class="mb-3">
                                <label class="form-label fw-bold">Page Header Subtitle</label>
                                <input type="text" name="hero_subtitle" class="form-control" value="<?= htmlspecialchars($projectPage['hero']['subtitle'] ?? 'Project Portfolio'); ?>" required>
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-bold">Page Header Title</label>
                                <input type="text" name="hero_title" class="form-control" value="<?= htmlspecialchars($projectPage['hero']['title'] ?? 'Results-Driven Projects & Case Studies'); ?>" required>
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-bold">Client Review / Testimonial Quote <span class="text-danger">*</span></label>
                                <textarea name="review_quote" class="form-control" rows="4" required><?= htmlspecialchars($projectPage['review']['quote'] ?? ''); ?></textarea>
                                <div class="form-text">Tip: '@Varion Advisors' inside quote will be automatically styled with highlight color.</div>
                            </div>

                            <div class="row g-3 mb-3">
                                <div class="col-md-6">
                                    <label class="form-label fw-bold">Author Organization / Title</label>
                                    <input type="text" name="author_title" class="form-control" value="<?= htmlspecialchars($projectPage['review']['author_title'] ?? 'Enterprise Partner'); ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-bold">Author Designation / Role</label>
                                    <input type="text" name="author_role" class="form-control" value="<?= htmlspecialchars($projectPage['review']['author_role'] ?? 'Technology Lead'); ?>" required>
                                </div>
                            </div>

                            <div class="mb-4">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" name="show_share" id="showShareSwitch" value="1" <?= !empty($projectPage['review']['show_share']) ? 'checked' : ''; ?>>
                                    <label class="form-check-label fw-semibold" for="showShareSwitch">Display Social Share Buttons (Twitter, Facebook, Pinterest, LinkedIn)</label>
                                </div>
                            </div>

                            <hr class="my-4">

                            <h5 class="fw-bold mb-3"><i class="fas fa-upload text-primary me-2"></i> Add New Screenshots to 3D Slider</h5>
                            <div class="mb-3">
                                <input type="file" name="new_screenshots[]" class="form-control" multiple accept="image/*">
                                <div class="form-text">Upload vertical mobile / web application screenshots (PNG, JPG, WEBP). They will be added to the 3D phone mockup slider.</div>
                            </div>

                            <?php if (has_permission('projects', 'edit')): ?>
                            <div class="d-flex justify-content-end">
                                <button type="submit" class="btn btn-admin-primary px-4">
                                    <i class="fas fa-save me-1"></i> Save Changes
                                </button>
                            </div>
                            <?php endif; ?>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Right Column: Current 3D Screenshots Slider Gallery -->
            <div class="col-lg-5">
                <div class="admin-card">
                    <div class="admin-card-header d-flex justify-content-between align-items-center">
                        <h3 class="admin-card-title mb-0">
                            <i class="fas fa-mobile-alt text-primary me-2"></i> 3D Slider Slides (<?= count($projectPage['screenshots'] ?? []); ?>)
                        </h3>
                        <?php if (has_permission('projects', 'edit')): ?>
                        <a href="projects?action=restore_default_screenshots&csrf=<?= csrf_token(); ?>" class="btn btn-sm btn-outline-secondary">
                            <i class="fas fa-undo me-1"></i> Reset
                        </a>
                        <?php endif; ?>
                    </div>
                    <div class="admin-card-body p-3">
                        <p class="text-muted small mb-3">These screenshots slide through the 3D phone mockup frame at the bottom of the projects page.</p>

                        <?php if (empty($projectPage['screenshots'])): ?>
                            <div class="text-center py-4 text-muted">
                                <i class="fas fa-images fs-3 mb-2 d-block"></i>
                                No screenshots active in the 3D slider. Use the form on the left to upload or click "Reset".
                            </div>
                        <?php else: ?>
                            <div class="row g-2" style="max-height: 520px; overflow-y: auto;">
                                <?php foreach ($projectPage['screenshots'] as $idx => $scImg): ?>
                                    <div class="col-6 col-sm-4">
                                        <div class="position-relative border rounded p-1 text-center bg-light">
                                            <img src="../<?= htmlspecialchars($scImg); ?>" alt="Screenshot <?= $idx + 1; ?>" style="height: 110px; width: 100%; object-fit: cover; border-radius: 4px;">
                                            <div class="d-flex justify-content-between align-items-center mt-1 px-1">
                                                <small class="text-muted fs-11px">#<?= $idx + 1; ?></small>
                                                <?php if (has_permission('projects', 'delete')): ?>
                                                <a href="projects?action=delete_screenshot&idx=<?= $idx; ?>&csrf=<?= csrf_token(); ?>" class="text-danger" title="Remove Slide">
                                                    <i class="fas fa-trash-alt fs-12px"></i>
                                                </a>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

    <?php else: ?>
        <?php if (has_permission('projects', 'edit')): ?>
        <!-- Page Banner / Header Card -->
        <div class="admin-card mb-4">
            <div class="admin-card-header">
                <h3 class="admin-card-title"><i class="fas fa-heading text-primary me-2"></i> Projects Page Banner / Header Section</h3>
            </div>
            <div class="admin-card-body">
                <form method="POST" action="projects?tab=cards">
                    <input type="hidden" name="csrf_token" value="<?= csrf_token(); ?>">
                    <input type="hidden" name="form_type" value="save_header">
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Sub-title / Badge</label>
                            <input type="text" name="hero_subtitle" class="form-control" value="<?= htmlspecialchars($projectPage['hero']['subtitle'] ?? 'Project Portfolio'); ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Main Banner Heading</label>
                            <input type="text" name="hero_title" class="form-control" value="<?= htmlspecialchars($projectPage['hero']['title'] ?? 'Results-Driven Projects & Case Studies'); ?>" required>
                        </div>
                    </div>
                    <div class="d-flex justify-content-end">
                        <button type="submit" class="btn btn-primary-admin px-4"><i class="fas fa-save me-1"></i> Save Header Section</button>
                    </div>
                </form>
            </div>
        </div>
        <?php endif; ?>

        <!-- Tab 1: Stacking Project Cards Table -->
        <div class="admin-card">
            <div class="admin-table-responsive">
                <table class="table admin-table align-middle">
                    <thead>
                        <tr>
                            <th style="width: 48px;">#</th>
                            <th style="min-width: 190px;">Project Name</th>
                            <th style="min-width: 220px;">Category</th>
                            <th style="min-width: 100px;">Status</th>
                            <th style="min-width: 130px;">Color Theme</th>
                            <th style="min-width: 110px;">Visibility</th>
                            <th style="width: 100px;" class="text-end">Manage</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($projects)): ?>
                            <tr>
                                <td colspan="7" class="text-center py-4 text-muted">No projects found. Click "Add New Project" to add one.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($projects as $p):
                                $isActive = (!isset($p['is_active']) || (int)$p['is_active'] === 1);
                            ?>
                                <tr>
                                    <td><?= $p['id']; ?></td>
                                    <td>
                                        <strong class="text-dark fs-15px"><?= htmlspecialchars($p['title'] ?? ''); ?></strong>
                                        <div class="small text-muted" style="max-width: 250px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;"><?= htmlspecialchars($p['desc'] ?? ''); ?></div>
                                    </td>
                                    <td>
                                        <span class="badge border" style="background-color: <?= htmlspecialchars($p['color'] ?? '#0284c7'); ?>15; color: <?= htmlspecialchars($p['color'] ?? '#0284c7'); ?>;">
                                            <?= htmlspecialchars($p['category'] ?? ''); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge <?= ($p['status'] ?? 'Live') === 'Development' ? 'bg-warning-subtle text-warning border border-warning' : 'bg-success-subtle text-success border border-success'; ?>">
                                            <?= htmlspecialchars($p['status'] ?? 'Live'); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <span style="display: inline-block; width: 16px; height: 16px; border-radius: 4px; background: <?= htmlspecialchars($p['color'] ?? '#0284c7'); ?>;"></span>
                                            <small><?= htmlspecialchars($p['color'] ?? '#0284c7'); ?></small>
                                        </div>
                                    </td>
                                    <td>
                                        <?= render_admin_status_toggle('projects', $p['id'], $isActive, has_permission('projects', 'edit')); ?>
                                    </td>
                                    <td class="text-end">
                                        <div class="action-btns">
                                            <?= render_admin_view_btn([
                                                'title'    => $p['title'] ?? '',
                                                'subtitle' => $p['category'] ?? '',
                                                'badge'    => $isActive ? 'Active' : 'Inactive',
                                                'badgeCls' => $isActive ? 'bg-success' : 'bg-secondary',
                                                'fields'   => [
                                                    ['label' => 'Delivery Status', 'value' => $p['status'] ?? 'Live'],
                                                    ['label' => 'Color Theme', 'value' => $p['color'] ?? '#0284c7'],
                                                    ['label' => 'Live URL', 'value' => !empty($p['live_link']) ? $p['live_link'] : '—']
                                                ],
                                                'sections' => [
                                                    ['title' => 'Description', 'text' => $p['desc'] ?? ($p['description'] ?? '')],
                                                    ['title' => 'Highlights / Checklist', 'list' => $p['checklist'] ?? []],
                                                    ['title' => 'Tags', 'tags' => $p['tags'] ?? []]
                                                ],
                                                'editUrl'   => has_permission('projects', 'edit') ? 'projects?action=edit&id=' . urlencode((string)$p['id']) : '',
                                                'publicUrl' => '../project'
                                            ]); ?>
                                            <?php if (has_permission('projects', 'edit')): ?>
                                            <a href="projects?action=edit&id=<?= $p['id']; ?>" class="btn btn-sm btn-outline-admin" title="Edit">
                                                <i class="fas fa-edit"></i>
                                            </a>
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
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
