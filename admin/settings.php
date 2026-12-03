<?php
require_once __DIR__ . '/includes/auth.php';

$settings = get_data('settings');
$contactHeader = get_page_header('contact');

// Helper to extract clean 10-digit Indian mobile number for input display
$extract10Digits = function($val) {
    $digits = preg_replace('/[^0-9]/', '', (string)$val);
    if (strlen($digits) === 12 && str_starts_with($digits, '91')) {
        $digits = substr($digits, 2);
    } elseif (strlen($digits) === 11 && str_starts_with($digits, '0')) {
        $digits = substr($digits, 1);
    } elseif (strlen($digits) > 10) {
        $digits = substr($digits, -10);
    }
    return $digits;
};

// Helper to normalize mobile numbers consistently (+91 XXXXX XXXXX) before saving
$normalizePhone = function($val, $fallback) use ($extract10Digits) {
    $val = trim((string)$val);
    if (empty($val)) return $fallback;
    $digits = $extract10Digits($val);
    if (strlen($digits) === 10) {
        return '+91 ' . substr($digits, 0, 5) . ' ' . substr($digits, 5);
    }
    return $fallback;
};

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_permission('settings', 'edit');
    verify_csrf();
    $oldSettings = $settings;

    $settings['site_name'] = trim($_POST['site_name'] ?? '');
    $settings['site_tagline'] = trim($_POST['site_tagline'] ?? '');
    $settings['email'] = trim($_POST['email'] ?? '');

    $settings['phone'] = $normalizePhone($_POST['phone'] ?? '', $settings['phone'] ?? '+91 92364 54882');
    $settings['phone_raw'] = '+' . preg_replace('/[^0-9]/', '', $settings['phone']);

    $settings['phone_lucknow'] = $normalizePhone($_POST['phone_lucknow'] ?? '', $settings['phone_lucknow'] ?? $settings['phone']);
    $settings['phone_lucknow_raw'] = '+' . preg_replace('/[^0-9]/', '', $settings['phone_lucknow']);

    $settings['phone_mumbai'] = $normalizePhone($_POST['phone_mumbai'] ?? '', $settings['phone_mumbai'] ?? $settings['phone']);
    $settings['phone_mumbai_raw'] = '+' . preg_replace('/[^0-9]/', '', $settings['phone_mumbai']);
    $settings['working_hours'] = trim($_POST['working_hours'] ?? '');
    $settings['closed_days'] = trim($_POST['closed_days'] ?? '');
    $settings['registered_address'] = trim($_POST['registered_address'] ?? '');
    $settings['corporate_address'] = trim($_POST['corporate_address'] ?? '');

    $settings['social']['linkedin'] = trim($_POST['social_linkedin'] ?? '');
    $settings['social']['twitter'] = trim($_POST['social_twitter'] ?? '');
    $settings['social']['youtube'] = trim($_POST['social_youtube'] ?? '');
    $settings['social']['instagram'] = trim($_POST['social_instagram'] ?? '');

    $settings['seo']['meta_title'] = trim($_POST['meta_title'] ?? '');
    $settings['seo']['meta_desc'] = trim($_POST['meta_desc'] ?? '');
    $settings['seo']['meta_keywords'] = trim($_POST['meta_keywords'] ?? '');

    save_page_seo('home', [
        'page_name' => 'Home Page (index)',
        'meta_title' => $settings['seo']['meta_title'],
        'meta_desc' => $settings['seo']['meta_desc'],
        'meta_keywords' => $settings['seo']['meta_keywords']
    ]);

    // Logo upload
    $newLogo = upload_image('logo_upload');
    if ($newLogo) {
        $settings['logo'] = $newLogo;
    }

    // Contact Page Banner
    $contactSubtitle = trim($_POST['contact_hero_subtitle'] ?? 'contact us');
    $contactTitle = trim($_POST['contact_hero_title'] ?? 'Let’s Start Working Together. Get in Touch');
    save_page_header('contact', [
        'subtitle' => $contactSubtitle,
        'title' => $contactTitle
    ]);

    if (save_data('settings', $settings)) {
        log_activity('UPDATE', 'settings', 'general_settings', 'Updated general settings, contact info & SEO defaults', $oldSettings, $settings);
        set_flash('success', 'General settings have been successfully updated!');
    } else {
        set_flash('danger', 'Failed to save settings. Please check directory permissions.');
    }

    header('Location: settings');
    exit;
}

require_permission('settings', 'view');

$pageTitle = 'General Settings';
$currentMenu = 'settings';
require_once __DIR__ . '/includes/header.php';
?>

<div class="row">
    <div class="col-lg-10 mx-auto">
        <form method="POST" action="settings" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?= csrf_token(); ?>">

            <!-- Company & Contact Info -->
            <div class="admin-card mb-4">
                <div class="admin-card-header">
                    <h3 class="admin-card-title"><i class="fas fa-building text-primary me-2"></i> Company Information &amp; Contact</h3>
                </div>
                <div class="admin-card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Website Name</label>
                            <input type="text" name="site_name" class="form-control" value="<?= htmlspecialchars($settings['site_name'] ?? ''); ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Company Tagline</label>
                            <input type="text" name="site_tagline" class="form-control" value="<?= htmlspecialchars($settings['site_tagline'] ?? ''); ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Primary Email</label>
                            <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($settings['email'] ?? ''); ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Primary Phone (General / Header &amp; Footer)</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light text-dark fw-bold border-end-0 d-flex align-items-center gap-1">
                                    <svg width="18" height="12" viewBox="0 0 900 600" class="rounded-1" aria-hidden="true">
                                        <rect width="900" height="200" fill="#FF9933"/>
                                        <rect y="200" width="900" height="200" fill="#FFFFFF"/>
                                        <rect y="400" width="900" height="200" fill="#128807"/>
                                        <circle cx="450" cy="300" r="70" fill="none" stroke="#000088" stroke-width="14"/>
                                    </svg>
                                    <span class="ms-1">+91</span>
                                </span>
                                <input type="tel" name="phone" class="form-control border-start-0 phone-10digit-input" value="<?= htmlspecialchars($extract10Digits($settings['phone'] ?? '9236454882')); ?>" placeholder="9236454882" maxlength="10" minlength="10" pattern="[0-9]{10}" inputmode="numeric" required>
                            </div>
                            <small class="text-muted fs-12px">General contact number used in site navbar and footer.</small>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Working Hours</label>
                            <input type="text" name="working_hours" class="form-control" value="<?= htmlspecialchars($settings['working_hours'] ?? ''); ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Weekly Closed Days</label>
                            <input type="text" name="closed_days" class="form-control" value="<?= htmlspecialchars($settings['closed_days'] ?? ''); ?>">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Site Logo</label>
                            <?php $hasLogo = !empty($settings['logo']); ?>
                            <div class="d-flex align-items-center gap-3 mb-2 p-2 border rounded bg-light">
                                <img src="<?= $hasLogo ? ('../' . htmlspecialchars($settings['logo'])) : admin_dummy_image_uri('image'); ?>" alt="Site Logo Preview" style="height: 44px; max-width: 140px; object-fit: contain; background: #fff; padding: 4px; border-radius: 6px; border: 1px solid #ddd;">
                                <div>
                                    <div class="fw-semibold fs-13px text-dark" data-img-status><?= $hasLogo ? 'Current Logo:' : 'No Logo Uploaded'; ?></div>
                                    <small class="text-muted fw-medium" data-img-name><?= $hasLogo ? htmlspecialchars(basename($settings['logo'])) : 'Upload a logo below'; ?></small>
                                </div>
                            </div>
                            <input type="file" name="logo_upload" class="form-control" accept="image/*">
                            <small class="text-muted fs-12px">Upload PNG/SVG with transparent background.</small>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Contact Page Banner / Header -->
            <div class="admin-card mb-4">
                <div class="admin-card-header">
                    <h3 class="admin-card-title"><i class="fas fa-heading text-primary me-2"></i> Contact Us Page Banner / Header</h3>
                </div>
                <div class="admin-card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Sub-title / Badge</label>
                            <input type="text" name="contact_hero_subtitle" class="form-control" value="<?= htmlspecialchars($contactHeader['subtitle'] ?? 'contact us'); ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Main Banner Heading</label>
                            <input type="text" name="contact_hero_title" class="form-control" value="<?= htmlspecialchars($contactHeader['title'] ?? 'Let’s Start Working Together. Get in Touch'); ?>" required>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Office Locations & Branch Mobile Numbers -->
            <div class="admin-card mb-4">
                <div class="admin-card-header">
                    <h3 class="admin-card-title"><i class="fas fa-map-marked-alt text-warning me-2"></i> Office Locations &amp; Mobile Numbers (Contact Us Page)</h3>
                </div>
                <div class="admin-card-body">
                    <div class="row g-4">
                        <!-- Lucknow Office -->
                        <div class="col-md-6">
                            <div class="p-3 border rounded bg-light h-100">
                                <h6 class="fw-bold mb-3 text-dark d-flex align-items-center">
                                    <i class="fas fa-building text-primary me-2"></i> Lucknow Office (Corporate)
                                </h6>
                                <div class="mb-3">
                                    <label class="form-label fw-semibold">Corporate Address (Lucknow)</label>
                                    <textarea name="corporate_address" class="form-control" rows="3" placeholder="Enter corporate address in Lucknow"><?= htmlspecialchars($settings['corporate_address'] ?? ''); ?></textarea>
                                </div>
                                <div>
                                    <label class="form-label fw-semibold">Lucknow Office Mobile Number</label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-white text-dark fw-bold border-end-0 d-flex align-items-center gap-1">
                                            <svg width="18" height="12" viewBox="0 0 900 600" class="rounded-1" aria-hidden="true">
                                                <rect width="900" height="200" fill="#FF9933"/>
                                                <rect y="200" width="900" height="200" fill="#FFFFFF"/>
                                                <rect y="400" width="900" height="200" fill="#128807"/>
                                                <circle cx="450" cy="300" r="70" fill="none" stroke="#000088" stroke-width="14"/>
                                            </svg>
                                            <span class="ms-1">+91</span>
                                        </span>
                                        <input type="tel" name="phone_lucknow" class="form-control border-start-0 phone-10digit-input" value="<?= htmlspecialchars($extract10Digits($settings['phone_lucknow'] ?? '9236454882')); ?>" placeholder="9236454882" maxlength="10" minlength="10" pattern="[0-9]{10}" inputmode="numeric" required>
                                    </div>
                                    <small class="text-muted fs-12px">Shown on Contact Us page under Lucknow Office &amp; Contact Phone.</small>
                                </div>
                            </div>
                        </div>

                        <!-- Mumbai Office -->
                        <div class="col-md-6">
                            <div class="p-3 border rounded bg-light h-100">
                                <h6 class="fw-bold mb-3 text-dark d-flex align-items-center">
                                    <i class="fas fa-city text-success me-2"></i> Mumbai Office (Registered)
                                </h6>
                                <div class="mb-3">
                                    <label class="form-label fw-semibold">Registered Address (Mumbai)</label>
                                    <textarea name="registered_address" class="form-control" rows="3" placeholder="Enter registered address in Mumbai"><?= htmlspecialchars($settings['registered_address'] ?? ''); ?></textarea>
                                </div>
                                <div>
                                    <label class="form-label fw-semibold">Mumbai Office Mobile Number</label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-white text-dark fw-bold border-end-0 d-flex align-items-center gap-1">
                                            <svg width="18" height="12" viewBox="0 0 900 600" class="rounded-1" aria-hidden="true">
                                                <rect width="900" height="200" fill="#FF9933"/>
                                                <rect y="200" width="900" height="200" fill="#FFFFFF"/>
                                                <rect y="400" width="900" height="200" fill="#128807"/>
                                                <circle cx="450" cy="300" r="70" fill="none" stroke="#000088" stroke-width="14"/>
                                            </svg>
                                            <span class="ms-1">+91</span>
                                        </span>
                                        <input type="tel" name="phone_mumbai" class="form-control border-start-0 phone-10digit-input" value="<?= htmlspecialchars($extract10Digits($settings['phone_mumbai'] ?? '9236454882')); ?>" placeholder="9236454882" maxlength="10" minlength="10" pattern="[0-9]{10}" inputmode="numeric" required>
                                    </div>
                                    <small class="text-muted fs-12px">Shown on Contact Us page under Mumbai Office &amp; Contact Phone.</small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Social Media Profiles -->
            <div class="admin-card mb-4">
                <div class="admin-card-header">
                    <h3 class="admin-card-title"><i class="fas fa-share-alt text-success me-2"></i> Social Media Links</h3>
                </div>
                <div class="admin-card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label"><i class="fab fa-linkedin text-primary me-1"></i> LinkedIn URL</label>
                            <input type="url" name="social_linkedin" class="form-control" value="<?= htmlspecialchars($settings['social']['linkedin'] ?? ''); ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label"><i class="fab fa-twitter text-info me-1"></i> Twitter / X URL</label>
                            <input type="url" name="social_twitter" class="form-control" value="<?= htmlspecialchars($settings['social']['twitter'] ?? ''); ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label"><i class="fab fa-youtube text-danger me-1"></i> YouTube URL</label>
                            <input type="url" name="social_youtube" class="form-control" value="<?= htmlspecialchars($settings['social']['youtube'] ?? ''); ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label"><i class="fab fa-instagram text-danger me-1"></i> Instagram URL</label>
                            <input type="url" name="social_instagram" class="form-control" value="<?= htmlspecialchars($settings['social']['instagram'] ?? ''); ?>">
                        </div>
                    </div>
                </div>
            </div>

            <!-- Global SEO Settings -->
            <div class="admin-card mb-4">
                <div class="admin-card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <h3 class="admin-card-title mb-0"><i class="fas fa-search text-info me-2"></i> Home / Default SEO &amp; Meta Settings</h3>
                    <a href="seo" class="btn btn-sm btn-outline-admin">
                        <i class="fas fa-layer-group me-1"></i> Manage All Pages SEO
                    </a>
                </div>
                <div class="admin-card-body">
                    <div class="mb-3">
                        <label class="form-label">Default Page Title</label>
                        <input type="text" name="meta_title" class="form-control" value="<?= htmlspecialchars($settings['seo']['meta_title'] ?? ''); ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Default Meta Description</label>
                        <textarea name="meta_desc" class="form-control" rows="2"><?= htmlspecialchars($settings['seo']['meta_desc'] ?? ''); ?></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Default Meta Keywords</label>
                        <textarea name="meta_keywords" class="form-control" rows="2"><?= htmlspecialchars($settings['seo']['meta_keywords'] ?? ''); ?></textarea>
                    </div>
                </div>
            </div>

            <?php if (has_permission('settings', 'edit')): ?>
            <div class="d-flex justify-content-end mb-5">
                <button type="submit" class="btn btn-primary-admin px-4 py-2 fs-15px">
                    <i class="fas fa-save me-2"></i> Save General Settings
                </button>
            </div>
            <?php endif; ?>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.phone-10digit-input').forEach(function (input) {
        input.addEventListener('input', function () {
            var digits = this.value.replace(/\D/g, '');
            if (digits.length === 12 && digits.startsWith('91')) {
                digits = digits.substring(2);
            } else if (digits.length === 11 && digits.startsWith('0')) {
                digits = digits.substring(1);
            }
            this.value = digits.slice(0, 10);
        });
    });
});
</script>

<?php
require_once __DIR__ . '/includes/footer.php';
?>
