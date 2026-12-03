<?php
$currentPage = 'career-details';

require_once __DIR__ . '/includes/db.php';
$careers = get_data('careers');

$activeCareers = array_values(array_filter($careers, function($c) {
    return !isset($c['is_active']) || (int)$c['is_active'] === 1;
}));

$roleKey = $_GET['role'] ?? ($_GET['id'] ?? null);
$currentJob = null;

if (!empty($roleKey)) {
    $currentJob = get_item('careers', $roleKey);
    if ($currentJob && isset($currentJob['is_active']) && (int)$currentJob['is_active'] === 0) {
        $currentJob = null;
    }
}

// Fallback to first active job if not found or specified
if (!$currentJob && !empty($activeCareers)) {
    $currentJob = $activeCareers[0];
} elseif (!$currentJob && !empty($careers)) {
    $currentJob = $careers[0];
}

$seoMeta = get_page_seo('career-details', [
    '{title}' => $currentJob['title'] ?? 'Product Designer',
    '{overview}' => !empty($currentJob['overview']) ? $currentJob['overview'] : 'Explore exciting career opportunities at Varion Advisors Analytics.',
    '{department}' => $currentJob['department'] ?? '',
    '{location}' => $currentJob['location'] ?? '',
    '{tag}' => $currentJob['tag'] ?? ''
]);
$pageTitle = $seoMeta['meta_title'];
$pageDesc = $seoMeta['meta_desc'];
$pageKeywords = $seoMeta['meta_keywords'];

// Handle Application Form Submission
$appSuccess = false;
$appError = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $rawPhone = trim($_POST['phone'] ?? '');
    $appliedRole = trim($_POST['role'] ?? ($currentJob['title'] ?? 'General Application'));
    $coverNote = trim($_POST['cover_note'] ?? '');

    // Extract digits and sanitize Indian mobile number
    $cleanPhone = preg_replace('/[^0-9]/', '', $rawPhone);
    if (strlen($cleanPhone) === 12 && substr($cleanPhone, 0, 2) === '91') {
        $cleanPhone = substr($cleanPhone, 2);
    } elseif (strlen($cleanPhone) === 11 && substr($cleanPhone, 0, 1) === '0') {
        $cleanPhone = substr($cleanPhone, 1);
    }
    $phone = !empty($cleanPhone) ? ('+91 ' . $cleanPhone) : '';

    if (empty($name)) {
        $appError = 'Please enter your Full Name.';
    } elseif (!preg_match("/^[a-zA-Z\s\.\'\-]{2,60}$/", $name)) {
        $appError = 'Please enter a valid Full Name (letters, spaces, and dots/hyphens only, 2 to 60 characters).';
    } elseif (empty($email)) {
        $appError = 'Please enter your Email Address.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || !preg_match('/^[a-zA-Z0-9._%+\-]+@[a-zA-Z0-9.\-]+\.[a-zA-Z]{2,}$/', $email)) {
        $appError = 'Please enter a valid email address (e.g. name@domain.com).';
    } elseif (empty($rawPhone) || empty($cleanPhone)) {
        $appError = 'Please enter your 10-digit Mobile Number.';
    } elseif (!preg_match('/^[6-9][0-9]{9}$/', $cleanPhone) || strlen($cleanPhone) !== 10) {
        $appError = 'Please enter a valid 10-digit Indian Mobile Number (starting with 6, 7, 8, or 9).';
    } elseif (empty($appliedRole)) {
        $appError = 'Please select the position you are applying for.';
    } elseif (!isset($_FILES['resume']) || $_FILES['resume']['error'] === UPLOAD_ERR_NO_FILE || empty($_FILES['resume']['name'])) {
        $appError = 'Please upload your CV / Resume (PDF, DOC, or DOCX format, max 5MB).';
    } elseif ($_FILES['resume']['error'] !== UPLOAD_ERR_OK) {
        $appError = 'Error uploading resume. Please ensure the file is under 5MB and try again.';
    } else {
        $fileSize = $_FILES['resume']['size'];
        $fileName = $_FILES['resume']['name'];
        $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
        $allowedExts = ['pdf', 'doc', 'docx'];

        if (!in_array($ext, $allowedExts)) {
            $appError = 'Invalid resume file format. Allowed formats: PDF, DOC, or DOCX.';
        } elseif ($fileSize > 5 * 1024 * 1024) {
            $appError = 'Resume file exceeds the maximum 5MB size limit. Please upload a smaller file.';
        } else {
            $uploaded = upload_image('resume', RESUME_DIR, $allowedExts);
            if ($uploaded) {
                $resumePath = $uploaded;
                $applicationRecord = [
                    'name' => $name,
                    'email' => $email,
                    'phone' => $phone,
                    'role' => $appliedRole,
                    'cover_note' => $coverNote,
                    'resume_path' => $resumePath,
                    'date' => date('Y-m-d H:i')
                ];
                $savedApp = save_item('applications', $applicationRecord);
                add_notification(
                    'job',
                    'New Job Application',
                    $name . ' applied for ' . $appliedRole,
                    'applications',
                    ['ref_id' => $savedApp['id'] ?? null, 'sender_name' => $name, 'sender_email' => $email, 'role' => $appliedRole]
                );
                $appSuccess = true;
                $name = $email = $phone = $coverNote = '';
            } else {
                $appError = 'Failed to upload your resume. Please verify the file format and try again.';
            }
        }
    }
}

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>

<!-- ====== start header (same page-banner as about.html) ====== -->
    <section class="page-banner">
        <div class="container">
            <div class="content col-lg-8 mx-auto">
                <div class="section-head style-16 text-center">
                    <h6 class="sub-title mx-auto"> Careers &amp; Opportunities </h6>
                    <h2 id="role-header-title"> <?= htmlspecialchars($currentJob['title'] ?? 'Product Designer'); ?> </h2>
                    <div class="icon">
                        <img src="assets/img/ab_shap.svg" alt="">
                    </div>
                </div>
            </div>
        </div>
        <img src="assets/img/ch_circs.png" alt="" class="bg">
    </section>
    <!-- ====== end header ====== -->

    <!--Contents-->
    <main class="career-details-page">

        <!-- ====== start career details section ====== -->
        <section class="career-details-section">
            <div class="container">
                <div class="row g-4">
                    <!-- Left Column: Role Details -->
                    <div class="col-lg-8">
                        <div class="career-main-card">
                            <!-- Badges Row -->
                            <div class="d-flex align-items-center gap-2 flex-wrap mb-3">
                                <span class="career-tag-badge" id="role-tag-badge"><?= htmlspecialchars($currentJob['tag'] ?? ($currentJob['department'] ?? 'Design / Creative')); ?></span>
                                <span class="career-meta-badge"><i class="fal fa-clock me-1 color-orange4"></i> <?= htmlspecialchars($currentJob['type'] ?? 'Full Time'); ?></span>
                                <span class="career-meta-badge"><i class="fal fa-map-marker-alt me-1 color-orange4"></i> <?= htmlspecialchars($currentJob['location'] ?? 'Lucknow & Mumbai'); ?></span>
                                <span class="career-meta-badge"><i class="fal fa-briefcase me-1 color-orange4"></i> <?= htmlspecialchars($currentJob['experience'] ?? '2 - 5 Years Exp'); ?></span>
                            </div>

                            <!-- Title & Company -->
                            <h1 class="fs-32px fw-800 text-dark mb-2" id="role-main-title"><?= htmlspecialchars($currentJob['full_title'] ?? $currentJob['title']); ?></h1>
                            <p class="fs-14px color-666 mb-0">
                                Posted by <strong class="text-dark">Varion Advisors Analytics</strong> &bull; <?= htmlspecialchars($currentJob['department'] ?? 'Technology & Digital Innovation Division'); ?>
                            </p>

                            <!-- Quick Specs Grid -->
                            <div class="career-quick-specs">
                                <div class="career-spec-item">
                                    <span class="label">Vacancy</span>
                                    <span class="val" id="spec-vacancy"><?= htmlspecialchars($currentJob['vacancy'] ?? '02 Openings'); ?></span>
                                </div>
                                <div class="career-spec-item">
                                    <span class="label">Experience</span>
                                    <span class="val" id="spec-experience"><?= htmlspecialchars($currentJob['experience'] ?? '2 - 5 Years'); ?></span>
                                </div>
                                <div class="career-spec-item">
                                    <span class="label">Employment</span>
                                    <span class="val">Full Time (Desk / Hybrid)</span>
                                </div>
                                <div class="career-spec-item">
                                    <span class="label">Offered CTC</span>
                                    <span class="val color-orange4" id="spec-salary"><?= htmlspecialchars($currentJob['salary'] ?? 'Competitive'); ?></span>
                                </div>
                            </div>

                            <!-- Role Overview -->
                            <h5 class="fw-bold text-dark mb-3">Role Overview</h5>
                            <p class="fs-15px color-666 lh-6 mb-4" id="role-overview-text">
                                <?= nl2br(htmlspecialchars($currentJob['overview'] ?? '')); ?>
                            </p>

                            <!-- Key Responsibilities -->
                            <?php if (!empty($currentJob['responsibilities'])): ?>
                                <h5 class="fw-bold text-dark mb-3">Key Responsibilities</h5>
                                <div class="responsibilities-list mb-4" id="responsibilities-container">
                                    <?php foreach ($currentJob['responsibilities'] as $resp): ?>
                                        <div class="d-flex align-items-start mb-3">
                                            <span class="me-3 mt-1 text-success fs-16px"><i class="fas fa-check-circle color-orange4"></i></span>
                                            <p class="fs-15px color-666 lh-5 mb-0"><?= htmlspecialchars($resp); ?></p>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>

                            <!-- Requirements / Qualifications -->
                            <?php if (!empty($currentJob['requirements'])): ?>
                                <h5 class="fw-bold text-dark mb-3">Requirements &amp; Qualifications</h5>
                                <div class="requirements-list mb-4" id="requirements-container">
                                    <?php foreach ($currentJob['requirements'] as $req): ?>
                                        <div class="d-flex align-items-start mb-3">
                                            <span class="me-3 mt-1 text-primary fs-16px"><i class="fas fa-check-circle color-orange4"></i></span>
                                            <p class="fs-15px color-666 lh-5 mb-0"><?= htmlspecialchars($req); ?></p>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Right Column: Role Summary Box -->
                    <div class="col-lg-4">
                        <div class="career-sidebar">
                            <h5 class="fw-bold text-dark mb-4">Job Summary</h5>

                            <div class="career-summary-item">
                                <div class="icon"><i class="fal fa-briefcase"></i></div>
                                <div class="info">
                                    <small>Role Title</small>
                                    <strong id="side-title"><?= htmlspecialchars($currentJob['title'] ?? ''); ?></strong>
                                </div>
                            </div>

                            <div class="career-summary-item">
                                <div class="icon"><i class="fal fa-layer-group"></i></div>
                                <div class="info">
                                    <small>Department</small>
                                    <strong id="side-department"><?= htmlspecialchars($currentJob['department'] ?? ''); ?></strong>
                                </div>
                            </div>

                            <div class="career-summary-item">
                                <div class="icon"><i class="fal fa-map-marker-alt"></i></div>
                                <div class="info">
                                    <small>Location</small>
                                    <strong>Lucknow &amp; Mumbai (Hybrid)</strong>
                                </div>
                            </div>

                            <div class="career-summary-item">
                                <div class="icon"><i class="fal fa-clock"></i></div>
                                <div class="info">
                                    <small>Employment Type</small>
                                    <strong>Full Time</strong>
                                </div>
                            </div>

                            <div class="career-summary-item">
                                <div class="icon"><i class="fal fa-user-check"></i></div>
                                <div class="info">
                                    <small>Experience Required</small>
                                    <strong id="side-experience"><?= htmlspecialchars($currentJob['experience'] ?? ''); ?></strong>
                                </div>
                            </div>

                            <div class="career-summary-item">
                                <div class="icon"><i class="fal fa-wallet"></i></div>
                                <div class="info">
                                    <small>Annual Compensation</small>
                                    <strong class="color-orange4" id="side-salary"><?= htmlspecialchars($currentJob['salary'] ?? ''); ?></strong>
                                </div>
                            </div>

                            <div class="mt-4 pt-2">
                                <a href="#apply-form"
                                    class="btn bg-orange4 text-white rounded-pill py-3 w-100 fw-bold fs-15px text-center shadow-sm d-block">
                                    Apply For This Role <i class="fal fa-arrow-down ms-2"></i>
                                </a>
                            </div>

                            <!-- Help box -->
                            <div class="mt-4 p-3 bg-light rounded-3 text-center border">
                                <small class="text-muted d-block mb-1">Have questions about this role?</small>
                                <a href="mailto:info@varionadvisors.com"
                                    class="fs-13px fw-bold color-orange4 text-decoration-none">
                                    <i class="fal fa-envelope me-1"></i> info@varionadvisors.com
                                </a>
                            </div>
                        </div>
                    </div>
                </div>


                <!-- ====== start career application form ====== -->
                <div class="career-apply-section mt-80" id="apply-form">
                    <style>
                        .career-form-card .form-control.is-invalid,
                        .career-form-card .form-select.is-invalid {
                            border-color: #dc2626 !important;
                            background-color: #fffaf0 !important;
                            box-shadow: 0 0 0 3px rgba(220, 38, 38, 0.15) !important;
                        }
                        .career-form-card .form-control.is-valid,
                        .career-form-card .form-select.is-valid {
                            border-color: #16a34a !important;
                            background-color: #f0fdf4 !important;
                        }
                        .career-form-card .file-upload-box.is-invalid {
                            border-color: #dc2626 !important;
                            background-color: #fef2f2 !important;
                            box-shadow: 0 0 0 3px rgba(220, 38, 38, 0.15) !important;
                        }
                        .career-form-card .file-upload-box.is-valid {
                            border-color: #16a34a !important;
                            background-color: #f0fdf4 !important;
                        }
                        .career-form-card .phone-input-group .input-group-text {
                            background: #f1f5f9;
                            border: 1.5px solid #cbd5e1;
                            border-right: 0;
                            border-radius: 10px 0 0 10px;
                            padding: 12px 14px;
                            font-size: 14.5px;
                            color: #1e293b;
                            transition: all 0.2s ease;
                        }
                        .career-form-card .phone-input-group .form-control {
                            border-radius: 0 10px 10px 0;
                            border-left: 0;
                        }
                        .career-form-card .phone-input-group:focus-within .input-group-text {
                            border-color: #ea580c;
                            background: #ffffff;
                        }
                        .career-form-card .phone-input-group:has(.is-invalid) .input-group-text {
                            border-color: #dc2626 !important;
                            background-color: #fffaf0 !important;
                        }
                        .career-form-card .phone-input-group:has(.is-valid) .input-group-text {
                            border-color: #16a34a !important;
                            background-color: #f0fdf4 !important;
                        }
                        .career-form-card .invalid-feedback {
                            display: none;
                            font-size: 13px;
                            font-weight: 500;
                            color: #dc2626;
                            margin-top: 6px;
                        }
                        .career-form-card .is-invalid ~ .invalid-feedback,
                        .career-form-card .invalid-feedback.d-block {
                            display: block;
                        }
                    </style>
                    <div class="career-form-card p-4 p-md-5">
                        <div class="section-head style-16 text-center mb-40">
                            <h2> Submit Your <span class="color-orange4">Application</span> </h2>
                            <p class="text-muted mt-2 fs-14px">Fill in your information below to apply directly for this
                                position. Our talent acquisition team will review your profile and reach out within 48
                                hours.</p>
                        </div>

                        <?php if ($appSuccess): ?>
                            <div class="alert alert-success d-flex align-items-center mb-4" role="alert">
                                <i class="fas fa-check-circle fs-3 me-3 text-success"></i>
                                <div>
                                    <h6 class="alert-heading fw-bold mb-1">Application Submitted Successfully!</h6>
                                    <span>Thank you! Your application has been received. Our talent acquisition team will review your profile and contact you within 48 hours.</span>
                                </div>
                            </div>
                        <?php endif; ?>

                        <?php if (!empty($appError)): ?>
                            <div class="alert alert-danger mb-4 d-flex align-items-center" role="alert">
                                <i class="fas fa-exclamation-triangle fs-4 me-3 text-danger"></i>
                                <div><?= htmlspecialchars($appError); ?></div>
                            </div>
                        <?php endif; ?>

                        <form method="POST" action="career-details?role=<?= urlencode($currentJob['slug'] ?? 'product-designer'); ?>#apply-form" enctype="multipart/form-data" class="form needs-validation" id="career-application-form" novalidate>
                            <input type="hidden" name="csrf_token" value="<?= csrf_token(); ?>">
                            <div class="row g-4">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label class="form-label" for="app_name">Full Name *</label>
                                        <input type="text" name="name" id="app_name" class="form-control" placeholder="e.g. Rahul Sharma" required minlength="2" maxlength="60" value="<?= htmlspecialchars($_POST['name'] ?? ''); ?>">
                                        <div class="invalid-feedback" id="name-error"><i class="fas fa-info-circle me-1"></i> Please enter your real full name (letters only, at least 2 characters).</div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label class="form-label" for="app_email">Email Address *</label>
                                        <input type="email" name="email" id="app_email" class="form-control" placeholder="name@domain.com" required maxlength="100" value="<?= htmlspecialchars($_POST['email'] ?? ''); ?>">
                                        <div class="invalid-feedback" id="email-error"><i class="fas fa-info-circle me-1"></i> Please enter a valid email address (e.g. name@domain.com).</div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label class="form-label" for="app_phone">Mobile Number *</label>
                                        <div class="input-group has-validation phone-input-group">
                                            <span class="input-group-text d-flex align-items-center gap-1">
                                                <svg width="18" height="12" viewBox="0 0 900 600" class="rounded-1 shadow-xs" aria-hidden="true">
                                                    <rect width="900" height="200" fill="#FF9933"/>
                                                    <rect y="200" width="900" height="200" fill="#FFFFFF"/>
                                                    <rect y="400" width="900" height="200" fill="#128807"/>
                                                    <circle cx="450" cy="300" r="70" fill="none" stroke="#000088" stroke-width="14"/>
                                                </svg>
                                                <span class="fw-bold fs-14px ms-1">+91</span>
                                            </span>
                                            <input type="tel" name="phone" id="app_phone" class="form-control" placeholder="9876543210" required maxlength="10" minlength="10" pattern="[6-9][0-9]{9}" inputmode="numeric" value="<?= htmlspecialchars($cleanPhone ?? ''); ?>">
                                            <div class="invalid-feedback" id="phone-error"><i class="fas fa-info-circle me-1"></i> Please enter a valid 10-digit Indian mobile number (starting with 6, 7, 8, or 9).</div>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label class="form-label" for="apply-role-select">Applying For Role *</label>
                                        <select name="role" class="form-select" id="apply-role-select" required>
                                            <?php foreach (($activeCareers ?? $careers) as $c): ?>
                                                <option value="<?= htmlspecialchars($c['title']); ?>" <?= (($currentJob['title'] ?? '') === $c['title']) ? 'selected' : ''; ?>>
                                                    <?= htmlspecialchars($c['title']); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                        <div class="invalid-feedback"><i class="fas fa-info-circle me-1"></i> Please select a role.</div>
                                    </div>
                                </div>
                                <div class="col-12">
                                    <div class="form-group">
                                        <label class="form-label">Upload CV / Resume (PDF / DOC) *</label>
                                        <div class="file-upload-box" id="file_upload_box">
                                            <div class="upload-info">
                                                <i class="fas fa-cloud-upload-alt upload-icon" id="upload_icon"></i>
                                                <span id="upload_text" class="upload-text">Select your CV / Resume (PDF, DOC, DOCX - Max 5MB)</span>
                                            </div>
                                            <span class="browse-btn">Browse</span>
                                            <input type="file" name="resume" id="app_resume" class="upload_input" accept=".pdf,.doc,.docx" required>
                                        </div>
                                        <div class="invalid-feedback" id="resume-error"><i class="fas fa-info-circle me-1"></i> Please upload your CV/Resume in PDF, DOC, or DOCX format (Max 5MB).</div>
                                    </div>
                                </div>
                                <div class="col-12">
                                    <div class="form-group">
                                        <label class="form-label" for="app_cover_note">Cover Note / Key Achievements (Optional)</label>
                                        <textarea name="cover_note" id="app_cover_note" rows="4" maxlength="2000" class="form-control" placeholder="Briefly describe your experience and why you are a great fit for Varion Advisors..."><?= htmlspecialchars($_POST['cover_note'] ?? ''); ?></textarea>
                                    </div>
                                </div>
                                <div class="col-12 text-center mt-3">
                                    <button type="submit" class="btn-submit-app mx-auto" id="btn_submit_app" style="max-width: 320px;">
                                        <span>Submit Application</span> <i class="fal fa-paper-plane ms-2"></i>
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
                <!-- ====== end career application form ====== -->

            </div>
        </section>
        <!-- ====== end career details section ====== -->

    </main>
    <!--End-Contents-->

<?php
$extraScripts = <<<'SCRIPT'
<script>
    (function () {
        'use strict';

        const form = document.getElementById('career-application-form');
        if (!form) return;

        const nameInput = document.getElementById('app_name');
        const emailInput = document.getElementById('app_email');
        const phoneInput = document.getElementById('app_phone');
        const resumeInput = document.getElementById('app_resume');
        const fileBox = document.getElementById('file_upload_box');
        const uploadText = document.getElementById('upload_text');
        const uploadIcon = document.getElementById('upload_icon');
        const resumeError = document.getElementById('resume-error');

        // Regex patterns
        const nameRegex = /^[A-Za-z\s\.\'\-]{2,60}$/;
        const emailRegex = /^[a-zA-Z0-9._%+\-]+@[a-zA-Z0-9.\-]+\.[a-zA-Z]{2,}$/;
        const allowedExtensions = ['pdf', 'doc', 'docx'];
        const maxFileSize = 5 * 1024 * 1024; // 5MB

        // Restrict phone input to valid characters
        phoneInput.addEventListener('input', function () {
            this.value = this.value.replace(/[^0-9+\s\-]/g, '');
            validatePhone(false);
        });

        // Validation helpers
        function validateName(showFeedback = true) {
            const val = nameInput.value.trim();
            // Check letters only, min 2 chars, max 60 chars, no gibberish repetitive single chars
            const isValid = nameRegex.test(val) && !/^(.)\1{4,}$/.test(val);
            if (showFeedback) {
                if (isValid) {
                    nameInput.classList.remove('is-invalid');
                    nameInput.classList.add('is-valid');
                } else {
                    nameInput.classList.remove('is-valid');
                    nameInput.classList.add('is-invalid');
                }
            }
            return isValid;
        }

        function validateEmail(showFeedback = true) {
            const val = emailInput.value.trim();
            const isValid = emailRegex.test(val);
            if (showFeedback) {
                if (isValid) {
                    emailInput.classList.remove('is-invalid');
                    emailInput.classList.add('is-valid');
                } else {
                    emailInput.classList.remove('is-valid');
                    emailInput.classList.add('is-invalid');
                }
            }
            return isValid;
        }

        function validatePhone(showFeedback = true) {
            const val = phoneInput.value.trim();
            // Strictly 10-digit Indian mobile number
            const isValid = /^[6-9]\d{9}$/.test(val);
            if (showFeedback) {
                if (isValid) {
                    phoneInput.classList.remove('is-invalid');
                    phoneInput.classList.add('is-valid');
                } else {
                    phoneInput.classList.remove('is-valid');
                    phoneInput.classList.add('is-invalid');
                }
            }
            return isValid;
        }

        function validateResume(showFeedback = true) {
            const files = resumeInput.files;
            let isValid = false;
            let errorMsg = 'Please upload your CV / Resume (PDF, DOC, or DOCX format, max 5MB).';

            if (!files || files.length === 0) {
                isValid = false;
                errorMsg = 'Please upload your CV / Resume.';
            } else {
                const file = files[0];
                const ext = file.name.split('.').pop().toLowerCase();

                if (!allowedExtensions.includes(ext)) {
                    isValid = false;
                    errorMsg = 'Invalid file format. Only PDF, DOC, and DOCX are allowed.';
                } else if (file.size > maxFileSize) {
                    isValid = false;
                    errorMsg = 'File is too large (' + (file.size / (1024 * 1024)).toFixed(1) + 'MB). Maximum allowed is 5MB.';
                } else {
                    isValid = true;
                }
            }

            if (showFeedback) {
                if (isValid) {
                    fileBox.classList.remove('is-invalid');
                    fileBox.classList.add('is-valid');
                    resumeError.style.display = 'none';
                    uploadIcon.className = 'fas fa-check-circle upload-icon text-success';
                    uploadText.innerHTML = '<strong class="text-dark">' + files[0].name + '</strong> <span class="text-muted fs-12px">(' + (files[0].size / 1024).toFixed(0) + ' KB)</span>';
                } else {
                    fileBox.classList.remove('is-valid');
                    fileBox.classList.add('is-invalid');
                    resumeError.innerHTML = '<i class="fas fa-info-circle me-1"></i> ' + errorMsg;
                    resumeError.style.display = 'block';
                    uploadIcon.className = 'fas fa-cloud-upload-alt upload-icon text-danger';
                }
            }
            return isValid;
        }

        // Live event listeners
        nameInput.addEventListener('blur', () => validateName(true));
        nameInput.addEventListener('input', () => {
            if (nameInput.classList.contains('is-invalid')) validateName(true);
        });

        emailInput.addEventListener('blur', () => validateEmail(true));
        emailInput.addEventListener('input', () => {
            if (emailInput.classList.contains('is-invalid')) validateEmail(true);
        });

        phoneInput.addEventListener('input', function() {
            let v = this.value.replace(/\D/g, '');
            if (v.length === 12 && v.startsWith('91')) {
                v = v.substring(2);
            } else if (v.length === 11 && v.startsWith('0')) {
                v = v.substring(1);
            }
            this.value = v.slice(0, 10);
            if (phoneInput.classList.contains('is-invalid')) validatePhone(true);
        });
        phoneInput.addEventListener('blur', () => validatePhone(true));

        resumeInput.addEventListener('change', () => validateResume(true));

        // Form submission interceptor
        form.addEventListener('submit', function (e) {
            const isNameValid = validateName(true);
            const isEmailValid = validateEmail(true);
            const isPhoneValid = validatePhone(true);
            const isResumeValid = validateResume(true);

            if (!isNameValid || !isEmailValid || !isPhoneValid || !isResumeValid) {
                e.preventDefault();
                e.stopPropagation();

                // Find first invalid element and scroll smoothly to it
                const firstInvalid = form.querySelector('.is-invalid, .file-upload-box.is-invalid');
                if (firstInvalid) {
                    firstInvalid.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    if (typeof firstInvalid.focus === 'function') {
                        firstInvalid.focus();
                    }
                }
                return false;
            }
        });
    })();
</script>
SCRIPT;

require_once __DIR__ . '/includes/footer.php';
?>
