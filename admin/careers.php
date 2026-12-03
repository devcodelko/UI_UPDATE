<?php
require_once __DIR__ . '/includes/auth.php';

$action = $_GET['action'] ?? 'list';
$id = $_GET['id'] ?? null;

if ($action === 'create') {
    require_permission('careers', 'create');
} elseif ($action === 'edit' || $action === 'toggle') {
    require_permission('careers', 'edit');
} elseif ($action === 'delete') {
    require_permission('careers', 'delete');
} else {
    require_permission('careers', 'view');
}

$editItem = null;

if ($id) {
    $editItem = get_item('careers', $id);
}

// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    if (isset($_POST['action_type']) && $_POST['action_type'] === 'save_header') {
        require_permission('careers', 'edit');
        $oldHeader = get_page_header('careers');
        $subtitle = trim($_POST['header_subtitle'] ?? 'Careers');
        $title = trim($_POST['header_title'] ?? "We're Looking For Talented People");
        $newHeader = ['subtitle' => $subtitle, 'title' => $title];

        save_page_header('careers', $newHeader);
        log_activity('UPDATE', 'careers', 'header', 'Updated Careers page header banner', $oldHeader, $newHeader);

        set_flash('success', 'Careers page banner header successfully updated!');
        header('Location: careers');
        exit;
    }

    $careerId = !empty($_POST['id']) ? (int)$_POST['id'] : null;
    if ($careerId) {
        require_permission('careers', 'edit');
        $oldItem = get_item('careers', $careerId);
    } else {
        require_permission('careers', 'create');
        $oldItem = null;
    }
    $title = trim($_POST['title'] ?? '');
    $fullTitle = trim($_POST['full_title'] ?? $title);
    $slug = trim($_POST['slug'] ?? '');
    if (empty($slug)) {
        $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $title)));
    }
    $department = trim($_POST['department'] ?? 'Technology');
    $tag = trim($_POST['tag'] ?? 'Engineering');
    $location = trim($_POST['location'] ?? 'Lucknow & Mumbai (Hybrid)');
    $type = trim($_POST['type'] ?? 'Full Time');
    $experience = trim($_POST['experience'] ?? '2 - 5 Years');
    $vacancy = trim($_POST['vacancy'] ?? '02 Openings');
    $salary = trim($_POST['salary'] ?? 'Competitive');
    $overview = trim($_POST['overview'] ?? '');
    $isActive = isset($_POST['is_active']) ? 1 : 0;

    // Responsibilities
    $responsibilities = [];
    if (!empty($_POST['responsibilities'])) {
        $lines = explode("\n", $_POST['responsibilities']);
        foreach ($lines as $l) {
            $t = trim($l);
            if (!empty($t)) $responsibilities[] = $t;
        }
    }

    // Requirements
    $requirements = [];
    if (!empty($_POST['requirements'])) {
        $lines = explode("\n", $_POST['requirements']);
        foreach ($lines as $l) {
            $t = trim($l);
            if (!empty($t)) $requirements[] = $t;
        }
    }

    $careerData = [
        'id' => $careerId,
        'title' => $title,
        'full_title' => $fullTitle,
        'slug' => $slug,
        'department' => $department,
        'tag' => $tag,
        'location' => $location,
        'type' => $type,
        'experience' => $experience,
        'vacancy' => $vacancy,
        'salary' => $salary,
        'overview' => $overview,
        'responsibilities' => $responsibilities,
        'requirements' => $requirements,
        'is_active' => $isActive
    ];

    $savedCareer = save_item('careers', $careerData);
    $savedId = $savedCareer['id'] ?? $careerId;
    if ($careerId) {
        log_activity('UPDATE', 'careers', $savedId, "Updated job opening '{$title}'", $oldItem, $savedCareer);
    } else {
        log_activity('CREATE', 'careers', $savedId, "Created job opening '{$title}'", null, $savedCareer);
    }
    set_flash('success', 'Job opening successfully saved!');
    header('Location: careers');
    exit;
}

// Handle Status Toggle
if ($action === 'toggle' && $id) {
    handle_admin_toggle_request('careers', 'careers', $id, 'careers', 'title', 'Job opening');
}

// Handle Delete
if ($action === 'delete' && $id) {
    require_permission('careers', 'delete');
    verify_csrf();
    $oldItem = get_item('careers', $id);
    delete_item('careers', $id);
    log_activity('DELETE', 'careers', $id, "Deleted job opening '" . ($oldItem['title'] ?? "#{$id}") . "'", $oldItem, null);
    set_flash('success', 'Job opening deleted successfully.');
    header('Location: careers');
    exit;
}

$pageTitle = 'Careers & Job Postings';
$currentMenu = 'careers';
require_once __DIR__ . '/includes/header.php';

$careers = get_data('careers');
$careersHeader = get_page_header('careers');
?>

<?php if ($action === 'create' || $action === 'edit'): ?>
    <!-- Form Card -->
    <div class="row">
        <div class="col-lg-9 mx-auto">
            <div class="admin-card">
                <div class="admin-card-header">
                    <h3 class="admin-card-title">
                        <i class="fas fa-<?= $action === 'edit' ? 'edit' : 'briefcase'; ?> text-primary me-2"></i>
                        <?= $action === 'edit' ? 'Edit Job Opening' : 'Post New Job Opening'; ?>
                    </h3>
                    <a href="careers" class="btn btn-sm btn-outline-admin"><i class="fas fa-arrow-left me-1"></i> Back to Jobs</a>
                </div>
                <div class="admin-card-body">
                    <form method="POST" action="careers">
                        <input type="hidden" name="csrf_token" value="<?= csrf_token(); ?>">
                        <?php if ($editItem): ?>
                            <input type="hidden" name="id" value="<?= htmlspecialchars($editItem['id']); ?>">
                        <?php endif; ?>

                        <!-- Job Visibility Toggle Switch -->
                        <?php $isJobActive = (!isset($editItem['is_active']) || (int)$editItem['is_active'] === 1); ?>
                        <div class="card bg-light border mb-4 p-3 rounded-3">
                            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                                <div class="d-flex align-items-center gap-3">
                                    <div class="rounded-circle bg-white border d-flex align-items-center justify-content-center shadow-sm" style="width: 44px; height: 44px;">
                                        <i class="fas fa-eye text-primary fs-5"></i>
                                    </div>
                                    <div>
                                        <label for="jobStatusSwitch" class="form-label fw-bold mb-0 text-dark fs-15px cursor-pointer">
                                            Job Visibility Status
                                        </label>
                                        <div class="text-muted fs-13px">When turned <strong>ON</strong>, this job post is displayed publicly on the website. Turn <strong>OFF</strong> to hide it.</div>
                                    </div>
                                </div>
                                <div class="d-flex align-items-center gap-3">
                                    <div class="form-check form-switch fs-4 mb-0">
                                        <input class="form-check-input" type="checkbox" role="switch" name="is_active" value="1" id="jobStatusSwitch" <?= $isJobActive ? 'checked' : ''; ?> style="cursor: pointer;">
                                    </div>
                                    <span id="jobStatusBadge" class="badge <?= $isJobActive ? 'bg-success' : 'bg-secondary'; ?> fs-13px px-3 py-2">
                                        <?= $isJobActive ? 'Active (Visible on Frontend)' : 'Inactive (Hidden from Frontend)'; ?>
                                    </span>
                                </div>
                            </div>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label">Job Title <span class="text-danger">*</span></label>
                                <input type="text" name="title" class="form-control" value="<?= htmlspecialchars($editItem['title'] ?? ''); ?>" required placeholder="e.g. Product Designer">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Full Display Title</label>
                                <input type="text" name="full_title" class="form-control" value="<?= htmlspecialchars($editItem['full_title'] ?? ($editItem['title'] ?? '')); ?>" placeholder="e.g. Creative Product Designer (UI/UX Expert)">
                            </div>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-4">
                                <label class="form-label">URL Slug</label>
                                <input type="text" name="slug" class="form-control" value="<?= htmlspecialchars($editItem['slug'] ?? ''); ?>" placeholder="e.g. product-designer">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Department</label>
                                <input type="text" name="department" class="form-control" value="<?= htmlspecialchars($editItem['department'] ?? 'Design &amp; UX'); ?>" placeholder="e.g. Design &amp; UX">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Category Badge</label>
                                <input type="text" name="tag" class="form-control" value="<?= htmlspecialchars($editItem['tag'] ?? 'Design / Creative'); ?>" placeholder="e.g. Design / Creative">
                            </div>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-3">
                                <label class="form-label">Location</label>
                                <input type="text" name="location" class="form-control" value="<?= htmlspecialchars($editItem['location'] ?? 'Lucknow & Mumbai (Hybrid)'); ?>">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Employment Type</label>
                                <select name="type" class="form-select">
                                    <option value="Full Time" <?= (($editItem['type'] ?? 'Full Time') === 'Full Time') ? 'selected' : ''; ?>>Full Time</option>
                                    <option value="Part Time" <?= (($editItem['type'] ?? '') === 'Part Time') ? 'selected' : ''; ?>>Part Time</option>
                                    <option value="Contract" <?= (($editItem['type'] ?? '') === 'Contract') ? 'selected' : ''; ?>>Contract</option>
                                    <option value="Internship" <?= (($editItem['type'] ?? '') === 'Internship') ? 'selected' : ''; ?>>Internship</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Experience</label>
                                <input type="text" name="experience" class="form-control" value="<?= htmlspecialchars($editItem['experience'] ?? '2 - 5 Years'); ?>" placeholder="e.g. 2 - 5 Years">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Offered CTC / Salary</label>
                                <input type="text" name="salary" class="form-control" value="<?= htmlspecialchars($editItem['salary'] ?? '₹ 8.0 - 15.0 LPA'); ?>" placeholder="e.g. ₹ 8.0 - 15.0 LPA">
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Role Overview / Summary</label>
                            <textarea name="overview" class="form-control" rows="3" placeholder="Brief summary of this role..."><?= htmlspecialchars($editItem['overview'] ?? ''); ?></textarea>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label">Key Responsibilities (One per line)</label>
                                <textarea name="responsibilities" class="form-control" rows="6" placeholder="Conceptualize and craft intuitive user experiences...&#10;Collaborate with cross-functional teams..."><?= htmlspecialchars(implode("\n", $editItem['responsibilities'] ?? [])); ?></textarea>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Requirements &amp; Qualifications (One per line)</label>
                                <textarea name="requirements" class="form-control" rows="6" placeholder="Demonstrated mastery of Figma...&#10;Solid grasp of typography, layout..."><?= htmlspecialchars(implode("\n", $editItem['requirements'] ?? [])); ?></textarea>
                            </div>
                        </div>

                        <div class="d-flex justify-content-end gap-2">
                            <a href="careers" class="btn btn-outline-admin">Cancel</a>
                            <button type="submit" class="btn btn-admin-primary">
                                <i class="fas fa-save me-1"></i> <?= $action === 'edit' ? 'Update Job' : 'Post Job'; ?>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        var sw = document.getElementById('jobStatusSwitch');
        var badge = document.getElementById('jobStatusBadge');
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
    });
    </script>

<?php else: ?>
    <?php if (has_permission('careers', 'edit')): ?>
    <!-- Page Banner / Header Card -->
    <div class="admin-card mb-4">
        <div class="admin-card-header">
            <h3 class="admin-card-title"><i class="fas fa-heading text-primary me-2"></i> Careers Page Banner / Header Section</h3>
        </div>
        <div class="admin-card-body">
            <form method="POST" action="careers">
                <input type="hidden" name="csrf_token" value="<?= csrf_token(); ?>">
                <input type="hidden" name="action_type" value="save_header">
                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="form-label fw-bold">Sub-title / Badge</label>
                        <input type="text" name="header_subtitle" class="form-control" value="<?= htmlspecialchars($careersHeader['subtitle'] ?? 'Careers'); ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold">Main Banner Heading</label>
                        <input type="text" name="header_title" class="form-control" value="<?= htmlspecialchars($careersHeader['title'] ?? "We're Looking For Talented People"); ?>" required>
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
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="h4 fw-bold mb-1">Careers &amp; Job Postings</h2>
            <p class="text-muted mb-0">Manage all open career vacancies, toggle frontend visibility, and manage details.</p>
        </div>
        <?php if (has_permission('careers', 'create')): ?>
        <a href="careers?action=create" class="btn btn-admin-primary">
            <i class="fas fa-plus me-1"></i> Post New Job
        </a>
        <?php endif; ?>
    </div>

    <div class="admin-card">
        <div class="admin-table-responsive">
            <table class="table admin-table align-middle">
                <thead>
                    <tr>
                        <th>Job Title</th>
                        <th>Department</th>
                        <th>Location</th>
                        <th>Type</th>
                        <th>Experience</th>
                        <th>Offered CTC</th>
                        <th>Status</th>
                        <th style="width: 140px;" class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($careers)): ?>
                        <tr>
                            <td colspan="8" class="text-center py-4 text-muted">No job openings found. Click "Post New Job" to create one.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($careers as $c): ?>
                            <tr>
                                <td>
                                    <div class="fw-bold text-dark"><?= htmlspecialchars($c['title'] ?? ''); ?></div>
                                </td>
                                <td>
                                    <span class="badge bg-light text-dark border"><?= htmlspecialchars($c['department'] ?? 'General'); ?></span>
                                </td>
                                <td><small><?= htmlspecialchars($c['location'] ?? '—'); ?></small></td>
                                <td><span class="badge bg-success-subtle text-success border border-success-subtle"><?= htmlspecialchars($c['type'] ?? 'Full Time'); ?></span></td>
                                <td><?= htmlspecialchars($c['experience'] ?? '—'); ?></td>
                                <td><strong class="color-orange4 fs-13px"><?= htmlspecialchars($c['salary'] ?? 'Competitive'); ?></strong></td>
                                <td>
                                    <?php $isActive = (!isset($c['is_active']) || (int)$c['is_active'] === 1); ?>
                                    <?= render_admin_status_toggle('careers', $c['id'], $isActive, has_permission('careers', 'edit')); ?>
                                </td>
                                <td class="text-end">
                                    <div class="action-btns">
                                        <?= render_admin_view_btn([
                                            'title'    => $c['title'] ?? '',
                                            'subtitle' => ($c['department'] ?? 'General') . ' • ' . ($c['location'] ?? '—'),
                                            'badge'    => $isActive ? 'Active' : 'Inactive',
                                            'badgeCls' => $isActive ? 'bg-success' : 'bg-secondary',
                                            'fields'   => [
                                                ['label' => 'Employment Type', 'value' => $c['type'] ?? 'Full Time'],
                                                ['label' => 'Experience', 'value' => $c['experience'] ?? '—'],
                                                ['label' => 'Offered CTC', 'value' => $c['salary'] ?? 'Competitive'],
                                                ['label' => 'Vacancies', 'value' => $c['vacancy'] ?? '01']
                                            ],
                                            'sections' => [
                                                ['title' => 'Role Overview', 'text' => $c['overview'] ?? ''],
                                                ['title' => 'Responsibilities', 'list' => $c['responsibilities'] ?? []],
                                                ['title' => 'Requirements', 'list' => $c['requirements'] ?? []]
                                            ],
                                            'editUrl'   => has_permission('careers', 'edit') ? 'careers?action=edit&id=' . urlencode((string)$c['id']) : '',
                                            'publicUrl' => '../career-details.php?role=' . urlencode((string)($c['slug'] ?? ''))
                                        ]); ?>
                                        <a href="../career-details.php?role=<?= urlencode($c['slug']); ?>" target="_blank" class="btn btn-sm btn-outline-secondary" title="Open Job Page">
                                            <i class="fas fa-external-link-alt"></i>
                                        </a>
                                        <?php if (has_permission('careers', 'edit')): ?>
                                        <a href="careers?action=edit&id=<?= $c['id']; ?>" class="btn btn-sm btn-outline-admin" title="Edit">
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
