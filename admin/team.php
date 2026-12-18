<?php
require_once __DIR__ . '/includes/auth.php';

$action = $_GET['action'] ?? 'list';
$id = $_GET['id'] ?? null;

if ($action === 'create') {
    require_permission('team', 'create');
} elseif ($action === 'edit' || $action === 'toggle') {
    require_permission('team', 'edit');
} elseif ($action === 'delete') {
    require_permission('team', 'delete');
} else {
    require_permission('team', 'view');
}

$editItem = null;

if ($id) {
    $editItem = get_item('team', $id);
}

// Handle Form Submission (Create / Update)
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    verify_csrf();

    if (isset($_POST['action_type']) && $_POST['action_type'] === 'save_header') {
        require_permission('team', 'edit');
        $oldHeader = get_page_header('team');
        $subtitle = trim($_POST['header_subtitle'] ?? 'Our Leadership & Experts');
        $title = trim($_POST['header_title'] ?? 'Meet The Minds Driving Innovation');
        $newHeader = ['subtitle' => $subtitle, 'title' => $title];

        save_page_header('team', $newHeader);
        log_activity('UPDATE', 'team', 'header', 'Updated Team page header banner', $oldHeader, $newHeader);

        set_flash('success', 'Team page banner header successfully updated!');
        header('Location: team');
        exit;
    }

    $memberId = !empty($_POST['id']) ? (int)$_POST['id'] : null;
    if ($memberId) {
        require_permission('team', 'edit');
        $oldMember = get_item('team', $memberId);
    } else {
        require_permission('team', 'create');
        $oldMember = null;
    }
    $name = trim($_POST['name'] ?? '');
    $role = trim($_POST['role'] ?? '');
    $skillTag = trim($_POST['skill_tag'] ?? 'Advisory');
    $bio = trim($_POST['bio'] ?? '');
    $linkedin = trim($_POST['linkedin'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $isActive = isset($_POST['is_active']) ? 1 : 0;

    // Current or new photo
    $photo = $editItem['photo'] ?? 'assets/img/team/member-5.jpg';
    $uploadedPhoto = upload_image('photo');
    if ($uploadedPhoto) {
        $photo = $uploadedPhoto;
    }

    $teamData = [
        'id' => $memberId,
        'name' => $name,
        'role' => $role,
        'role_badge' => '',
        'skill_tag' => $skillTag,
        'photo' => $photo,
        'bio' => $bio,
        'linkedin' => $linkedin,
        'email' => $email,
        'is_active' => $isActive
    ];

    $savedMember = save_item('team', $teamData);
    $savedId = $savedMember['id'] ?? $memberId;
    if ($memberId) {
        log_activity('UPDATE', 'team', $savedId, "Updated team member '{$name}'", $oldMember, $savedMember);
    } else {
        log_activity('CREATE', 'team', $savedId, "Added team member '{$name}'", null, $savedMember);
    }
    set_flash('success', 'Team member successfully saved!');
    header('Location: team');
    exit;
}

// Handle Status Toggle (1-click from table)
if ($action === 'toggle' && $id) {
    handle_admin_toggle_request('team', 'team', $id, 'team', 'name', 'Team member');
}

// Handle Delete
if ($action === 'delete' && $id) {
    require_permission('team', 'delete');
    verify_csrf();
    $oldMember = get_item('team', $id);
    delete_item('team', $id);
    log_activity('DELETE', 'team', $id, "Deleted team member '" . ($oldMember['name'] ?? "#{$id}") . "'", $oldMember, null);
    set_flash('success', 'Team member deleted successfully.');
    header('Location: team');
    exit;
}

$pageTitle = 'Team Management';
$currentMenu = 'team';
require_once __DIR__ . '/includes/header.php';

$teamMembers = get_data('team');
$teamHeader = get_page_header('team');
?>

<?php if ($action === 'create' || $action === 'edit'): ?>
    <!-- Form Card -->
    <div class="row">
        <div class="col-lg-8 mx-auto">
            <div class="admin-card">
                <div class="admin-card-header">
                    <h3 class="admin-card-title">
                        <i class="fas fa-<?= $action === 'edit' ? 'edit' : 'user-plus'; ?> text-primary me-2"></i>
                        <?= $action === 'edit' ? 'Edit Team Member' : 'Add Team Member'; ?>
                    </h3>
                    <a href="team" class="btn btn-sm btn-outline-admin"><i class="fas fa-arrow-left me-1"></i> Back to List</a>
                </div>
                <div class="admin-card-body">
                    <form method="POST" action="team" enctype="multipart/form-data">
                        <input type="hidden" name="csrf_token" value="<?= csrf_token(); ?>">
                        <?php if ($editItem): ?>
                            <input type="hidden" name="id" value="<?= htmlspecialchars($editItem['id']); ?>">
                        <?php endif; ?>

                        <!-- Member Visibility Toggle Switch -->
                        <?php $isMemberActive = (!isset($editItem['is_active']) || (int)$editItem['is_active'] === 1); ?>
                        <div class="card bg-light border mb-4 p-3 rounded-3">
                            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                                <div class="d-flex align-items-center gap-3">
                                    <div class="rounded-circle bg-white border d-flex align-items-center justify-content-center shadow-sm" style="width: 44px; height: 44px;">
                                        <i class="fas fa-eye text-primary fs-5"></i>
                                    </div>
                                    <div>
                                        <label for="memberStatusSwitch" class="form-label fw-bold mb-0 text-dark fs-15px cursor-pointer">
                                            Member Visibility Status
                                        </label>
                                        <div class="text-muted fs-13px">When turned <strong>ON</strong>, this team member is displayed publicly on the website. Turn <strong>OFF</strong> to hide.</div>
                                    </div>
                                </div>
                                <div class="d-flex align-items-center gap-3">
                                    <div class="form-check form-switch fs-4 mb-0">
                                        <input class="form-check-input" type="checkbox" role="switch" name="is_active" value="1" id="memberStatusSwitch" <?= $isMemberActive ? 'checked' : ''; ?> style="cursor: pointer;">
                                    </div>
                                    <span id="memberStatusBadge" class="badge <?= $isMemberActive ? 'bg-success' : 'bg-secondary'; ?> fs-13px px-3 py-2">
                                        <?= $isMemberActive ? 'Active (Visible on Frontend)' : 'Inactive (Hidden from Frontend)'; ?>
                                    </span>
                                </div>
                            </div>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label">Full Name <span class="text-danger">*</span></label>
                                <input type="text" name="name" class="form-control" value="<?= htmlspecialchars($editItem['name'] ?? ''); ?>" required placeholder="e.g. Kunal Deshmukh">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Primary Role / Designation <span class="text-danger">*</span></label>
                                <input type="text" name="role" class="form-control" value="<?= htmlspecialchars($editItem['role'] ?? ''); ?>" required placeholder="e.g. Managing Director &amp; CEO">
                            </div>
                            <div class="col-md-12">
                                <label class="form-label">Skill / Domain Tag</label>
                                <input type="text" name="skill_tag" class="form-control" value="<?= htmlspecialchars($editItem['skill_tag'] ?? ''); ?>" placeholder="e.g. Public Policy &amp; e-Gov Specialist">
                                <div class="form-text">Domain specialty pill tag at bottom of card.</div>
                            </div>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label">Email Address</label>
                                <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($editItem['email'] ?? ''); ?>" placeholder="name@varionadvisors.com">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">LinkedIn Profile URL</label>
                                <input type="url" name="linkedin" class="form-control" value="<?= htmlspecialchars($editItem['linkedin'] ?? ''); ?>" placeholder="https://linkedin.com/in/username">
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold">Profile Photo</label>
                            <?php $hasTeamPhoto = ($action === 'edit' && !empty($editItem['photo'])); ?>
                            <!-- Live Photo Preview Box -->
                            <div class="d-flex align-items-center gap-3 mb-2 p-2 rounded-3 bg-light border" id="photoPreviewBox">
                                <div class="position-relative" style="width: 76px; height: 76px; flex-shrink: 0;">
                                    <img id="teamPhotoPreview" src="<?= $hasTeamPhoto ? ('../' . htmlspecialchars($editItem['photo'])) : admin_dummy_image_uri('avatar'); ?>" alt="Preview" style="width: 100%; height: 100%; object-fit: cover; border-radius: 8px; border: 2px solid #e2e8f0; background: #fff;">
                                    <span id="photoNewBadge" class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-success" style="font-size: 10px; display: none;">
                                        New
                                    </span>
                                </div>
                                <div class="flex-grow-1">
                                    <div id="photoStatusText" class="fw-semibold text-dark fs-14px">
                                        <?= $hasTeamPhoto ? 'Current Photo:' : 'No Photo Uploaded'; ?>
                                    </div>
                                    <small id="photoInfoText" class="text-muted d-block text-break">
                                        <?= $hasTeamPhoto ? htmlspecialchars(basename($editItem['photo'])) : 'Upload a photo below'; ?>
                                    </small>
                                    <button type="button" class="btn btn-sm btn-link text-danger p-0 mt-1" id="cancelPhotoBtn" style="display: none; text-decoration: none; font-size: 12px;">
                                        <i class="fas fa-times-circle me-1"></i> Cancel &amp; Revert to Previous Photo
                                    </button>
                                </div>
                            </div>

                            <input type="file" name="photo" id="teamPhotoInput" class="form-control" accept="image/jpeg,image/png,image/webp,image/gif,image/svg+xml">
                            <div class="form-text">Recommended size: 600x700px. JPG, PNG, WebP or SVG format. Selecting a new image previews it immediately above.</div>
                        </div>

                        <div class="mb-4">
                            <label class="form-label">Professional Bio / Summary</label>
                            <textarea name="bio" class="form-control" rows="4" placeholder="Brief professional background, expertise and achievements..."><?= htmlspecialchars($editItem['bio'] ?? ''); ?></textarea>
                        </div>

                        <div class="d-flex justify-content-end gap-2">
                            <a href="team" class="btn btn-outline-admin">Cancel</a>
                            <button type="submit" class="btn btn-admin-primary">
                                <i class="fas fa-save me-1"></i> <?= $action === 'edit' ? 'Update Member' : 'Save Member'; ?>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // Toggle Switch handler
        var sw = document.getElementById('memberStatusSwitch');
        var badge = document.getElementById('memberStatusBadge');
        if (sw && badge) {
            sw.addEventListener('change', function() {
                if (this.checked) {
                    badge.className = 'badge bg-success fs-13px px-3 py-2';
                    badge.textContent = 'Active (Visible on Frontend)';
                } else {
                    badge.className = 'badge bg-secondary fs-13px px-3 py-2';
                    badge.textContent = 'Inactive (Hidden from Frontend)';
                }
            });
        }

        // Live Photo Preview Handler
        var photoInput = document.getElementById('teamPhotoInput');
        var previewBox = document.getElementById('photoPreviewBox');
        var previewImg = document.getElementById('teamPhotoPreview');
        var newBadge = document.getElementById('photoNewBadge');
        var statusText = document.getElementById('photoStatusText');
        var infoText = document.getElementById('photoInfoText');
        var cancelBtn = document.getElementById('cancelPhotoBtn');

        var originalSrc = previewImg ? previewImg.getAttribute('src') : '';
        var originalStatus = statusText ? statusText.textContent.trim() : '';
        var originalInfo = infoText ? infoText.textContent.trim() : '';
        var hasOriginal = !!originalSrc;

        if (photoInput && previewImg) {
            photoInput.addEventListener('change', function() {
                var file = this.files && this.files[0];
                if (file) {
                    if (!file.type.match(/^image\//i)) {
                        alert('Please choose a valid image file (JPG, PNG, WebP).');
                        this.value = '';
                        return;
                    }

                    var reader = new FileReader();
                    reader.onload = function(e) {
                        previewImg.src = e.target.result;
                        if (previewBox) {
                            previewBox.style.setProperty('display', 'flex', 'important');
                        }
                        if (newBadge) {
                            newBadge.style.display = 'inline-block';
                        }
                        if (statusText) {
                            statusText.textContent = 'Selected Photo:';
                        }
                        if (infoText) {
                            infoText.textContent = file.name;
                        }
                        if (cancelBtn) {
                            cancelBtn.style.display = 'inline-block';
                        }
                    };
                    reader.readAsDataURL(file);
                }
            });

            if (cancelBtn) {
                cancelBtn.addEventListener('click', function() {
                    photoInput.value = '';
                    previewImg.src = originalSrc;
                    if (statusText) statusText.textContent = originalStatus;
                    if (infoText) infoText.textContent = originalInfo;
                    if (newBadge) newBadge.style.display = 'none';
                    cancelBtn.style.display = 'none';
                });
            }
        }
    });
    </script>

<?php else: ?>
    <?php if (has_permission('team', 'edit')): ?>
    <!-- Page Banner / Header Card -->
    <div class="admin-card mb-4">
        <div class="admin-card-header">
            <h3 class="admin-card-title"><i class="fas fa-heading text-primary me-2"></i> Team Page Banner / Header Section</h3>
        </div>
        <div class="admin-card-body">
            <form method="POST" action="team">
                <input type="hidden" name="csrf_token" value="<?= csrf_token(); ?>">
                <input type="hidden" name="action_type" value="save_header">
                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="form-label fw-bold">Sub-title / Badge</label>
                        <input type="text" name="header_subtitle" class="form-control" value="<?= htmlspecialchars($teamHeader['subtitle'] ?? 'Our Leadership & Experts'); ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold">Main Banner Heading</label>
                        <input type="text" name="header_title" class="form-control" value="<?= htmlspecialchars($teamHeader['title'] ?? 'Meet The Minds Driving Innovation'); ?>" required>
                    </div>
                </div>
                <div class="d-flex justify-content-end">
                    <button type="submit" class="btn btn-primary-admin px-4"><i class="fas fa-save me-1"></i> Save Header Section</button>
                </div>
            </form>
        </div>
    </div>
    <?php endif; ?>

    <!-- Listing View -->
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h2 class="h4 fw-bold mb-1">Team Members</h2>
            <p class="text-muted mb-0">Manage leadership, executive advisors, and department heads displayed on the website.</p>
        </div>
        <?php if (has_permission('team', 'create')): ?>
        <a href="team?action=create" class="btn btn-admin-primary text-nowrap flex-shrink-0">
            <i class="fas fa-plus me-1"></i> Add New Member
        </a>
        <?php endif; ?>
    </div>

    <div class="admin-card">
        <div class="admin-table-responsive">
            <table class="table admin-table align-middle">
                <thead>
                    <tr>
                        <th style="width: 60px;">Photo</th>
                        <th>Name</th>
                        <th>Designation</th>
                        <th>Skill / Domain</th>
                        <th>Contact</th>
                        <th>Status</th>
                        <th style="width: 140px;" class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($teamMembers)): ?>
                        <tr>
                            <td colspan="7" class="text-center py-4 text-muted">No team members found. Click "Add New Member" to create one.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($teamMembers as $m): ?>
                            <tr>
                                <td>
                                    <img src="../<?= htmlspecialchars($m['photo'] ?? 'assets/img/team/member-5.jpg'); ?>" alt="" style="width: 44px; height: 44px; object-fit: cover; border-radius: 6px; border: 1px solid var(--border-color);">
                                </td>
                                <td>
                                    <strong class="text-dark"><?= htmlspecialchars($m['name'] ?? ''); ?></strong>
                                </td>
                                <td>
                                    <div class="fw-bold text-dark"><?= htmlspecialchars($m['role'] ?? ''); ?></div>
                                </td>
                                <td>
                                    <span class="badge bg-light text-dark border"><?= htmlspecialchars($m['skill_tag'] ?? 'Advisory'); ?></span>
                                </td>
                                <td>
                                    <div><small><?= htmlspecialchars($m['email'] ?? '—'); ?></small></div>
                                    <?php if (!empty($m['linkedin'])): ?>
                                        <a href="<?= htmlspecialchars($m['linkedin']); ?>" target="_blank" class="text-primary fs-12px"><i class="fab fa-linkedin me-1"></i>Profile</a>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php $isActive = (!isset($m['is_active']) || (int)$m['is_active'] === 1); ?>
                                    <?= render_admin_status_toggle('team', $m['id'], $isActive, has_permission('team', 'edit')); ?>
                                </td>
                                <td class="text-end">
                                    <div class="action-btns">
                                        <?= render_admin_view_btn([
                                            'title'      => $m['name'] ?? '',
                                            'subtitle'   => $m['role'] ?? '',
                                            'badge'      => $isActive ? 'Active' : 'Inactive',
                                            'badgeCls'   => $isActive ? 'bg-success' : 'bg-secondary',
                                            'image'      => '../' . (!empty($m['photo']) ? $m['photo'] : 'assets/img/team/member-5.jpg'),
                                            'imageRound' => true,
                                            'fields'     => [
                                                ['label' => 'Domain / Skill Tag', 'value' => $m['skill_tag'] ?? 'Advisory'],
                                                ['label' => 'Email', 'value' => !empty($m['email']) ? $m['email'] : '—'],
                                                ['label' => 'LinkedIn', 'value' => !empty($m['linkedin']) ? $m['linkedin'] : '—']
                                            ],
                                            'sections'   => [
                                                ['title' => 'Bio / Professional Summary', 'text' => $m['bio'] ?? '']
                                            ],
                                            'editUrl'    => has_permission('team', 'edit') ? 'team?action=edit&id=' . urlencode((string)$m['id']) : '',
                                            'publicUrl'  => '../team'
                                        ]); ?>
                                        <?php if (has_permission('team', 'edit')): ?>
                                        <a href="team?action=edit&id=<?= $m['id']; ?>" class="btn btn-sm btn-outline-admin" title="Edit">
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

<?php require_once __DIR__ . '/includes/footer.php'; ?>
