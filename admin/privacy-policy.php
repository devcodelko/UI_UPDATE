<?php
require_once __DIR__ . '/includes/auth.php';

$policy = get_data('privacy_policy');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    require_permission('privacy_policy', 'edit');
    verify_csrf();
    $oldPolicy = $policy;

    $policy['title'] = trim($_POST['title'] ?? 'Privacy Policy');
    $policy['subtitle'] = trim($_POST['subtitle'] ?? 'Legal & Compliance');
    $policy['last_updated'] = trim($_POST['last_updated'] ?? 'Jan 1, 2023');
    $policy['meta_title'] = trim($_POST['meta_title'] ?? 'Privacy Policy | Varion Advisors Analytics');
    $policy['meta_description'] = trim($_POST['meta_description'] ?? '');
    $policy['meta_keywords'] = trim($_POST['meta_keywords'] ?? 'Privacy Policy, Varion Advisors Analytics, Data Privacy, User Terms, Data Security, IT Consulting Privacy');

    $policy['company_name'] = trim($_POST['company_name'] ?? 'Varion Advisors Analytics Pvt Ltd');
    $policy['contact_address'] = trim($_POST['contact_address'] ?? '7th Floor, Summit Building, Vibhuti Khand, Gomti Nagar, Lucknow-226010');
    $policy['contact_email'] = trim($_POST['contact_email'] ?? 'info@varionadvisors.com');
    $policy['contact_phone'] = trim($_POST['contact_phone'] ?? '+91 92364 54882');

    $policy['content'] = $_POST['content'] ?? '';

    save_data('privacy_policy', $policy);
    save_page_seo('privacy-policy', [
        'page_name' => 'Privacy Policy (privacy-policy)',
        'meta_title' => $policy['meta_title'],
        'meta_desc' => $policy['meta_description'],
        'meta_keywords' => $policy['meta_keywords']
    ]);
    log_activity('UPDATE', 'privacy_policy', 'privacy_policy_data', 'Updated Privacy Policy page content & metadata', $oldPolicy, $policy);
    set_flash('success', 'Privacy Policy content successfully updated!');
    header('Location: privacy-policy');
    exit;
}

require_permission('privacy_policy', 'view');

$pageTitle = 'Privacy Policy Management';
$currentMenu = 'privacy-policy';
require_once __DIR__ . '/includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="h4 fw-bold mb-1">Privacy Policy Management</h2>
        <p class="text-muted mb-0">Manage legal privacy policy text, version date, and official contact disclosures.</p>
    </div>
    <a href="../privacy-policy" target="_blank" class="btn btn-outline-admin">
        <i class="fas fa-external-link-alt me-1"></i> View Live Page
    </a>
</div>

<div class="row">
    <div class="col-lg-10 mx-auto">
        <form method="POST" action="privacy-policy">
            <input type="hidden" name="csrf_token" value="<?= csrf_token(); ?>">

            <!-- 1. Header & Meta Details -->
            <div class="admin-card mb-4">
                <div class="admin-card-header">
                    <h3 class="admin-card-title"><i class="fas fa-heading text-primary me-2"></i> Page Header &amp; Metadata</h3>
                </div>
                <div class="admin-card-body">
                    <div class="row g-3 mb-3">
                        <div class="col-md-4">
                            <label class="form-label">Page Main Title <span class="text-danger">*</span></label>
                            <input type="text" name="title" class="form-control" value="<?= htmlspecialchars($policy['title'] ?? 'Privacy Policy'); ?>" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Header Badge / Subtitle</label>
                            <input type="text" name="subtitle" class="form-control" value="<?= htmlspecialchars($policy['subtitle'] ?? 'Legal & Compliance'); ?>" placeholder="e.g. Legal &amp; Compliance">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Last Updated Date <span class="text-danger">*</span></label>
                            <input type="text" name="last_updated" class="form-control" value="<?= htmlspecialchars($policy['last_updated'] ?? 'Jan 1, 2023'); ?>" required placeholder="e.g. Jan 1, 2023">
                        </div>
                    </div>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Meta Browser Title</label>
                            <input type="text" name="meta_title" class="form-control" value="<?= htmlspecialchars($policy['meta_title'] ?? 'Privacy Policy | Varion Advisors Analytics'); ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Meta Search Description</label>
                            <input type="text" name="meta_description" class="form-control" value="<?= htmlspecialchars($policy['meta_description'] ?? ''); ?>" placeholder="Brief summary for search engines...">
                        </div>
                        <div class="col-12 mt-2">
                            <label class="form-label">Meta Keywords</label>
                            <input type="text" name="meta_keywords" class="form-control" value="<?= htmlspecialchars($policy['meta_keywords'] ?? 'Privacy Policy, Varion Advisors Analytics, Data Privacy, User Terms, Data Security, IT Consulting Privacy'); ?>" placeholder="Comma-separated SEO keywords...">
                        </div>
                    </div>
                </div>
            </div>

            <!-- 2. Rich WYSIWYG Editor for Policy Content -->
            <div class="admin-card mb-4">
                <div class="admin-card-header d-flex justify-content-between align-items-center">
                    <h3 class="admin-card-title"><i class="fas fa-file-contract text-warning me-2"></i> Policy Content (Rich WYSIWYG Editor)</h3>
                    <span class="badge bg-light text-dark border">Summernote Editor</span>
                </div>
                <div class="admin-card-body">
                    <div class="mb-2">
                        <label class="form-label fw-bold">Full Privacy Policy Document</label>
                        <textarea name="content" class="form-control rich-editor" data-height="520" placeholder="Write or edit the privacy policy content here..."><?= htmlspecialchars($policy['content'] ?? ''); ?></textarea>
                        <small class="text-muted d-block mt-2">
                            <i class="fas fa-info-circle me-1"></i> Use the editor toolbar to format headings (H1–H6), bold/italic, lists (bullets &amp; numbers), links, alignment, tables, and colors.
                        </small>
                    </div>
                </div>
            </div>

            <!-- 3. Legal Contact Disclosures -->
            <div class="admin-card mb-4">
                <div class="admin-card-header">
                    <h3 class="admin-card-title"><i class="fas fa-address-card text-success me-2"></i> Official Contact Disclosures (Section 7)</h3>
                </div>
                <div class="admin-card-body">
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label">Company Legal Name</label>
                            <input type="text" name="company_name" class="form-control" value="<?= htmlspecialchars($policy['company_name'] ?? 'Varion Advisors Analytics Pvt Ltd'); ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Official Contact Email</label>
                            <input type="email" name="contact_email" class="form-control" value="<?= htmlspecialchars($policy['contact_email'] ?? 'info@varionadvisors.com'); ?>">
                        </div>
                    </div>
                    <div class="row g-3">
                        <div class="col-md-8">
                            <label class="form-label">Registered / Corporate Address</label>
                            <input type="text" name="contact_address" class="form-control" value="<?= htmlspecialchars($policy['contact_address'] ?? '7th Floor, Summit Building, Vibhuti Khand, Gomti Nagar, Lucknow-226010'); ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Contact Phone</label>
                            <input type="text" name="contact_phone" class="form-control" value="<?= htmlspecialchars($policy['contact_phone'] ?? '+91 92364 54882'); ?>">
                        </div>
                    </div>
                </div>
            </div>

            <!-- Submit Button Bar -->
            <?php if (has_permission('privacy_policy', 'edit')): ?>
            <div class="d-flex justify-content-end gap-2 pb-5">
                <a href="index" class="btn btn-outline-admin">Cancel</a>
                <button type="submit" class="btn btn-admin-primary px-4">
                    <i class="fas fa-save me-1"></i> Save Privacy Policy
                </button>
            </div>
            <?php endif; ?>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
