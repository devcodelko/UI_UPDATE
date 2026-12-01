<?php
require_once __DIR__ . '/includes/auth.php';

$action = $_GET['action'] ?? 'list';
$id = $_GET['id'] ?? null;
$editItem = null;

if ($id) {
    $editItem = get_item('testimonials', $id);
}

// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $testiId = !empty($_POST['id']) ? (int)$_POST['id'] : null;
    $name = trim($_POST['name'] ?? '');
    $role = trim($_POST['role'] ?? '');
    $content = trim($_POST['content'] ?? '');
    $rating = (int)($_POST['rating'] ?? 5);

    $avatar = $editItem['avatar'] ?? 'assets/img/testi/1.jpg';
    $uploadedAvatar = upload_image('avatar');
    if ($uploadedAvatar) {
        $avatar = $uploadedAvatar;
    }

    $testiData = [
        'id' => $testiId,
        'name' => $name,
        'role' => $role,
        'avatar' => $avatar,
        'content' => $content,
        'rating' => $rating
    ];

    save_item('testimonials', $testiData);
    set_flash('success', 'Testimonial saved successfully!');
    header('Location: testimonials');
    exit;
}

// Handle Delete
if ($action === 'delete' && $id) {
    verify_csrf();
    delete_item('testimonials', $id);
    set_flash('success', 'Testimonial deleted successfully.');
    header('Location: testimonials');
    exit;
}

$pageTitle = 'Testimonials Management';
$currentMenu = 'testimonials';
require_once __DIR__ . '/includes/header.php';

$testimonials = get_data('testimonials');
?>

<?php if ($action === 'create' || $action === 'edit'): ?>
    <!-- Form Card -->
    <div class="row">
        <div class="col-lg-8 mx-auto">
            <div class="admin-card">
                <div class="admin-card-header">
                    <h3 class="admin-card-title">
                        <i class="fas fa-<?= $action === 'edit' ? 'edit' : 'quote-left'; ?> text-primary me-2"></i>
                        <?= $action === 'edit' ? 'Edit Testimonial' : 'Add Testimonial'; ?>
                    </h3>
                    <a href="testimonials" class="btn btn-sm btn-outline-admin"><i class="fas fa-arrow-left me-1"></i> Back to List</a>
                </div>
                <div class="admin-card-body">
                    <form method="POST" action="testimonials" enctype="multipart/form-data">
                        <input type="hidden" name="csrf_token" value="<?= csrf_token(); ?>">
                        <?php if ($editItem): ?>
                            <input type="hidden" name="id" value="<?= htmlspecialchars($editItem['id']); ?>">
                        <?php endif; ?>

                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label">Client Name <span class="text-danger">*</span></label>
                                <input type="text" name="name" class="form-control" value="<?= htmlspecialchars($editItem['name'] ?? ''); ?>" required placeholder="e.g. Dr. Arvind Kashyap">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Designation / Company <span class="text-danger">*</span></label>
                                <input type="text" name="role" class="form-control" value="<?= htmlspecialchars($editItem['role'] ?? ''); ?>" required placeholder="e.g. Director, UP State Corp">
                            </div>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label">Client Avatar / Photo</label>
                                <?php $hasAvatar = ($action === 'edit' && !empty($editItem['avatar'])); ?>
                                <div class="d-flex align-items-center gap-3 mb-2 p-2 border rounded bg-light">
                                    <img src="<?= $hasAvatar ? ('../' . htmlspecialchars($editItem['avatar'])) : admin_dummy_image_uri('avatar'); ?>" alt="Avatar Preview" style="width: 52px; height: 52px; border-radius: 50%; object-fit: cover; border: 1px solid #e2e8f0; background: #fff;">
                                    <div>
                                        <div class="fw-semibold fs-13px text-dark" data-img-status><?= $hasAvatar ? 'Current Avatar:' : 'No Avatar Uploaded'; ?></div>
                                        <small class="text-muted fw-medium" data-img-name><?= $hasAvatar ? htmlspecialchars(basename($editItem['avatar'])) : 'Upload an avatar below'; ?></small>
                                    </div>
                                </div>
                                <input type="file" name="avatar" class="form-control" accept="image/*">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Rating (Stars)</label>
                                <select name="rating" class="form-select">
                                    <option value="5" <?= (($editItem['rating'] ?? 5) == 5) ? 'selected' : ''; ?>>5 Stars (⭐⭐⭐⭐⭐)</option>
                                    <option value="4" <?= (($editItem['rating'] ?? 5) == 4) ? 'selected' : ''; ?>>4 Stars (⭐⭐⭐⭐)</option>
                                    <option value="3" <?= (($editItem['rating'] ?? 5) == 3) ? 'selected' : ''; ?>>3 Stars (⭐⭐⭐)</option>
                                </select>
                            </div>
                        </div>

                        <div class="mb-4">
                            <label class="form-label">Client Feedback / Testimonial Text <span class="text-danger">*</span></label>
                            <textarea name="content" class="form-control" rows="4" required placeholder="What did the client say about working with Varion?"><?= htmlspecialchars($editItem['content'] ?? ''); ?></textarea>
                        </div>

                        <div class="d-flex justify-content-end gap-2">
                            <a href="testimonials" class="btn btn-outline-admin">Cancel</a>
                            <button type="submit" class="btn btn-admin-primary">
                                <i class="fas fa-save me-1"></i> <?= $action === 'edit' ? 'Update Testimonial' : 'Save Testimonial'; ?>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

<?php else: ?>
    <!-- Listing View -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="h4 fw-bold mb-1">Testimonials</h2>
            <p class="text-muted mb-0">Client feedback and endorsements displayed on the Home and About pages.</p>
        </div>
        <a href="testimonials?action=create" class="btn btn-admin-primary">
            <i class="fas fa-plus me-1"></i> Add Testimonial
        </a>
    </div>

    <div class="admin-card">
        <div class="admin-table-responsive">
            <table class="table admin-table">
                <thead>
                    <tr>
                        <th style="width: 60px;">Photo</th>
                        <th>Client</th>
                        <th>Feedback</th>
                        <th>Rating</th>
                        <th style="width: 140px;" class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($testimonials)): ?>
                        <tr>
                            <td colspan="5" class="text-center py-4 text-muted">No testimonials found. Click "Add Testimonial" to add one.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($testimonials as $t): ?>
                            <tr>
                                <td>
                                    <img src="../<?= htmlspecialchars($t['avatar'] ?? 'assets/img/team/team_1.jpg'); ?>" alt="" style="width: 44px; height: 44px; object-fit: cover; border-radius: 50%; border: 1px solid var(--border-color);">
                                </td>
                                <td>
                                    <strong class="text-dark"><?= htmlspecialchars($t['name'] ?? ''); ?></strong>
                                    <div class="small text-muted"><?= htmlspecialchars($t['role'] ?? ''); ?></div>
                                </td>
                                <td>
                                    <div style="max-width: 400px; white-space: normal;" class="text-secondary small">
                                        "<?= htmlspecialchars($t['content'] ?? ''); ?>"
                                    </div>
                                </td>
                                <td>
                                    <span class="text-warning">
                                        <?= str_repeat('★', (int)($t['rating'] ?? 5)); ?>
                                    </span>
                                </td>
                                <td class="text-end">
                                    <div class="action-btns">
                                        <a href="testimonials?action=edit&id=<?= $t['id']; ?>" class="btn btn-sm btn-outline-admin" title="Edit">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="testimonials?action=delete&id=<?= $t['id']; ?>&csrf=<?= csrf_token(); ?>" class="btn btn-sm btn-outline-danger" title="Delete">
                                            <i class="fas fa-trash-alt"></i>
                                        </a>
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
