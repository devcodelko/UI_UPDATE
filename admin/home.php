<?php
require_once __DIR__ . '/includes/auth.php';

$home = get_data('home');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_permission('home', 'edit');
    verify_csrf();
    $oldHome = $home;

    // 1. Hero Banner Section
    $typedWordsInput = trim($_POST['hero_typed_words'] ?? '');
    $typedWords = array_values(array_filter(array_map('trim', explode(',', $typedWordsInput))));
    if (empty($typedWords)) {
        $typedWords = ['Next-Gen', 'Intelligent', 'Modern AI'];
    }

    $home['hero']['typed_words'] = $typedWords;
    $home['hero']['title_word'] = trim($_POST['hero_title_word'] ?? 'IT');
    $home['hero']['bottom_title'] = trim($_POST['hero_bottom_title'] ?? 'AI Solutions');
    $home['hero']['desc'] = trim($_POST['hero_desc'] ?? '');
    $home['hero']['btn_text'] = trim($_POST['hero_btn_text'] ?? 'Get Started');
    $home['hero']['btn_link'] = trim($_POST['hero_btn_link'] ?? 'services.php');

    $newHeroImg = upload_image('hero_big_img');
    if ($newHeroImg) {
        $home['hero']['big_img'] = $newHeroImg;
    }

    // 2. About Showcase Section
    $home['about_intro']['subtitle'] = trim($_POST['about_subtitle'] ?? '');
    $home['about_intro']['title'] = trim($_POST['about_title'] ?? '');
    $home['about_intro']['desc'] = trim($_POST['about_desc'] ?? '');
    $home['about_intro']['card1_tag'] = trim($_POST['card1_tag'] ?? 'Ai Solution');
    $home['about_intro']['card1_title'] = trim($_POST['card1_title'] ?? '');
    $home['about_intro']['card1_desc'] = trim($_POST['card1_desc'] ?? '');
    $home['about_intro']['card2_tag'] = trim($_POST['card2_tag'] ?? 'Ai Solution');
    $home['about_intro']['card2_title'] = trim($_POST['card2_title'] ?? '');
    $home['about_intro']['card2_desc'] = trim($_POST['card2_desc'] ?? '');

    $newAbImg1 = upload_image('about_img1');
    if ($newAbImg1) {
        $home['about_intro']['img1'] = $newAbImg1;
    }
    $newAbImg2 = upload_image('about_img2');
    if ($newAbImg2) {
        $home['about_intro']['img2'] = $newAbImg2;
    }

    // 3. Services Slider Intro
    $home['services_intro']['subtitle'] = trim($_POST['services_subtitle'] ?? '');
    $home['services_intro']['title'] = trim($_POST['services_title'] ?? '');
    $home['services_intro']['desc'] = trim($_POST['services_desc'] ?? '');

    // 4. Why Choose Us Section
    $home['why_choose']['subtitle'] = trim($_POST['why_subtitle'] ?? '');
    $home['why_choose']['title'] = trim($_POST['why_title'] ?? '');
    $home['why_choose']['desc'] = trim($_POST['why_desc'] ?? '');

    $newWhyImg = upload_image('why_img');
    if ($newWhyImg) {
        $home['why_choose']['img'] = $newWhyImg;
    }

    // Checklists (Column 1 & Column 2)
    $col1Lines = explode("\n", $_POST['checklist_col1'] ?? '');
    $home['why_choose']['checklist_col1'] = array_values(array_filter(array_map('trim', $col1Lines)));

    $col2Lines = explode("\n", $_POST['checklist_col2'] ?? '');
    $home['why_choose']['checklist_col2'] = array_values(array_filter(array_map('trim', $col2Lines)));

    // 5. Testimonials & Blogs Section Headings
    $home['testimonials_intro']['subtitle'] = trim($_POST['testi_subtitle'] ?? 'Our Testimonials');
    $home['testimonials_intro']['title'] = trim($_POST['testi_title'] ?? 'What Clients Say?');

    $home['blogs_intro']['subtitle'] = trim($_POST['blogs_subtitle'] ?? 'News And Blogs');
    $home['blogs_intro']['title'] = trim($_POST['blogs_title'] ?? 'Latest News & Trends');

    save_data('home', $home);
    log_activity('UPDATE', 'home', 'home_data', 'Updated Home page sections', $oldHome, $home);
    set_flash('success', 'Home page sections successfully updated and synced with database!');
    header('Location: home');
    exit;
}

require_permission('home', 'view');

$pageTitle = 'Home Page Management';
$currentMenu = 'home';
require_once __DIR__ . '/includes/header.php';

$heroTypedWordsStr = implode(', ', (array)($home['hero']['typed_words'] ?? ['Next-Gen', 'Intelligent', 'Modern AI']));
$col1Str = implode("\n", (array)($home['why_choose']['checklist_col1'] ?? []));
$col2Str = implode("\n", (array)($home['why_choose']['checklist_col2'] ?? []));
?>

<div class="row">
    <div class="col-lg-10 mx-auto">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h2 class="h4 fw-bold mb-1">Home Page Editor</h2>
                <p class="text-muted mb-0">Edit every section, title, image, and checklist displayed on the frontend home page.</p>
            </div>
            <a href="../" target="_blank" class="btn btn-outline-admin">
                <i class="fas fa-external-link-alt me-1"></i> View Live Home Page
            </a>
        </div>

        <form method="POST" action="home" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?= csrf_token(); ?>">

            <!-- Section 1: Hero Banner -->
            <div class="admin-card mb-4">
                <div class="admin-card-header bg-light">
                    <h3 class="admin-card-title text-primary"><i class="fas fa-desktop me-2"></i> Section 1: Hero Banner (Main Screen)</h3>
                </div>
                <div class="admin-card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Animated Rotating Words (Comma separated)</label>
                            <input type="text" name="hero_typed_words" class="form-control" value="<?= htmlspecialchars($heroTypedWordsStr); ?>" placeholder="Next-Gen, Intelligent, Modern AI" required>
                            <div class="form-text">These words dynamically rotate on the animated underlined heading.</div>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">Word beside Rotating Text</label>
                            <input type="text" name="hero_title_word" class="form-control" value="<?= htmlspecialchars($home['hero']['title_word'] ?? 'IT'); ?>" placeholder="IT">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Banner Bottom Title</label>
                            <input type="text" name="hero_bottom_title" class="form-control" value="<?= htmlspecialchars($home['hero']['bottom_title'] ?? 'AI Solutions'); ?>" placeholder="AI Solutions" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Hero Paragraph Description</label>
                            <textarea name="hero_desc" class="form-control" rows="2" required><?= htmlspecialchars($home['hero']['desc'] ?? ''); ?></textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Call To Action Button Text</label>
                            <input type="text" name="hero_btn_text" class="form-control" value="<?= htmlspecialchars($home['hero']['btn_text'] ?? 'Get Started'); ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Call To Action Button URL</label>
                            <input type="text" name="hero_btn_link" class="form-control" value="<?= htmlspecialchars($home['hero']['btn_link'] ?? 'services.php'); ?>">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Banner Big Graphic (Right Side)</label>
                            <div class="d-flex align-items-center gap-3 p-2 border rounded bg-light">
                                <?php $hImg = $home['hero']['big_img'] ?? 'assets/img/thumbs/new-banner-big-img.png'; ?>
                                <img src="../<?= htmlspecialchars($hImg); ?>" alt="Banner Hero" style="height: 60px; object-fit: contain;" class="border rounded bg-white p-1">
                                <div class="flex-grow-1">
                                    <div class="fs-12px text-muted mb-1">Current: <code><?= htmlspecialchars(basename($hImg)); ?></code></div>
                                    <input type="file" name="hero_big_img" class="form-control form-control-sm" accept="image/*">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Section 2: About / Tech Solutions Showcase -->
            <div class="admin-card mb-4">
                <div class="admin-card-header bg-light">
                    <h3 class="admin-card-title text-info"><i class="fas fa-layer-group me-2"></i> Section 2: About Preview &amp; Tech Showcase</h3>
                </div>
                <div class="admin-card-body">
                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label class="form-label">Section Subtitle</label>
                            <input type="text" name="about_subtitle" class="form-control" value="<?= htmlspecialchars($home['about_intro']['subtitle'] ?? 'Unlocking the Power of'); ?>" placeholder="Unlocking the Power of">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Section Main Title</label>
                            <input type="text" name="about_title" class="form-control" value="<?= htmlspecialchars($home['about_intro']['title'] ?? 'Technology for Businesses'); ?>" placeholder="Technology for Businesses">
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold">Section Description Text</label>
                            <textarea name="about_desc" id="aboutDescEditor" class="form-control rich-editor" rows="6" data-height="220" placeholder="Enter Section Description Text..."><?= htmlspecialchars($home['about_intro']['desc'] ?? ''); ?></textarea>
                            <small class="text-muted fs-12px mt-1 d-block">Rich text editor: You can style text, format paragraphs, add bold/italic, lists, and links.</small>
                        </div>
                    </div>

                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label class="form-label">Main Image (Left Top: ab1.jpg)</label>
                            <?php $ab1 = $home['about_intro']['img1'] ?? 'assets/img/ab1.jpg'; ?>
                            <div class="d-flex align-items-center gap-2 p-2 border rounded bg-light mb-2">
                                <img src="../<?= htmlspecialchars($ab1); ?>" alt="ab1" style="width: 50px; height: 50px; object-fit: cover; border-radius: 4px;">
                                <small class="text-muted"><code><?= htmlspecialchars(basename($ab1)); ?></code></small>
                            </div>
                            <input type="file" name="about_img1" class="form-control form-control-sm" accept="image/*">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Secondary Image (Right Bottom: ab2.jpg)</label>
                            <?php $ab2 = $home['about_intro']['img2'] ?? 'assets/img/ab2.jpg'; ?>
                            <div class="d-flex align-items-center gap-2 p-2 border rounded bg-light mb-2">
                                <img src="../<?= htmlspecialchars($ab2); ?>" alt="ab2" style="width: 50px; height: 50px; object-fit: cover; border-radius: 4px;">
                                <small class="text-muted"><code><?= htmlspecialchars(basename($ab2)); ?></code></small>
                            </div>
                            <input type="file" name="about_img2" class="form-control form-control-sm" accept="image/*">
                        </div>
                    </div>

                    <h6 class="fw-bold fs-14px text-dark mb-3">Feature Highlight Mini-Cards:</h6>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <div class="p-3 border rounded bg-light">
                                <span class="badge bg-primary mb-2">Feature Card 1</span>
                                <div class="mb-2">
                                    <label class="form-label fs-12px">Tag</label>
                                    <input type="text" name="card1_tag" class="form-control form-control-sm" value="<?= htmlspecialchars($home['about_intro']['card1_tag'] ?? 'Ai Solution'); ?>">
                                </div>
                                <div class="mb-2">
                                    <label class="form-label fs-12px">Title</label>
                                    <input type="text" name="card1_title" class="form-control form-control-sm" value="<?= htmlspecialchars($home['about_intro']['card1_title'] ?? 'Design Tools'); ?>">
                                </div>
                                <div>
                                    <label class="form-label fs-12px">Description</label>
                                    <input type="text" name="card1_desc" class="form-control form-control-sm" value="<?= htmlspecialchars($home['about_intro']['card1_desc'] ?? 'Creating title for an AI-powered.'); ?>">
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="p-3 border rounded bg-light">
                                <span class="badge bg-primary mb-2">Feature Card 2</span>
                                <div class="mb-2">
                                    <label class="form-label fs-12px">Tag</label>
                                    <input type="text" name="card2_tag" class="form-control form-control-sm" value="<?= htmlspecialchars($home['about_intro']['card2_tag'] ?? 'Ai Solution'); ?>">
                                </div>
                                <div class="mb-2">
                                    <label class="form-label fs-12px">Title</label>
                                    <input type="text" name="card2_title" class="form-control form-control-sm" value="<?= htmlspecialchars($home['about_intro']['card2_title'] ?? 'Consulting'); ?>">
                                </div>
                                <div>
                                    <label class="form-label fs-12px">Description</label>
                                    <input type="text" name="card2_desc" class="form-control form-control-sm" value="<?= htmlspecialchars($home['about_intro']['card2_desc'] ?? 'Creating title for an AI-powered.'); ?>">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Section 3: Services Slider Intro -->
            <div class="admin-card mb-4">
                <div class="admin-card-header bg-light d-flex justify-content-between align-items-center">
                    <h3 class="admin-card-title text-success"><i class="fas fa-cogs me-2"></i> Section 3: Services Carousel Section</h3>
                    <a href="services" class="btn btn-sm btn-outline-admin"><i class="fas fa-cog me-1"></i> Manage Services Cards</a>
                </div>
                <div class="admin-card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Subtitle</label>
                            <input type="text" name="services_subtitle" class="form-control" value="<?= htmlspecialchars($home['services_intro']['subtitle'] ?? 'Transform your business with VAA'); ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Main Heading</label>
                            <input type="text" name="services_title" class="form-control" value="<?= htmlspecialchars($home['services_intro']['title'] ?? 'Results-driven technology services'); ?>">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Description Text</label>
                            <textarea name="services_desc" class="form-control" rows="2"><?= htmlspecialchars($home['services_intro']['desc'] ?? ''); ?></textarea>
                        </div>
                    </div>
                    <div class="alert alert-info py-2 px-3 fs-13px mt-3 mb-0">
                        <i class="fas fa-info-circle me-1"></i> Note: The individual sliding service cards and illustrations are managed dynamically from the <a href="services" class="fw-bold alert-link">Services Module</a>.
                    </div>
                </div>
            </div>

            <!-- Section 4: Why Choose Us -->
            <div class="admin-card mb-4">
                <div class="admin-card-header bg-light">
                    <h3 class="admin-card-title text-warning"><i class="fas fa-check-double me-2"></i> Section 4: Why Choose Us &amp; Tech Capabilities</h3>
                </div>
                <div class="admin-card-body">
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label">Subtitle</label>
                            <input type="text" name="why_subtitle" class="form-control" value="<?= htmlspecialchars($home['why_choose']['subtitle'] ?? 'Experience you can trust'); ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Main Heading</label>
                            <input type="text" name="why_title" class="form-control" value="<?= htmlspecialchars($home['why_choose']['title'] ?? 'VAA provide the best solutions for your business needs!'); ?>">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Overview Description Text</label>
                            <textarea name="why_desc" class="form-control" rows="2"><?= htmlspecialchars($home['why_choose']['desc'] ?? ''); ?></textarea>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Side Illustration Image (05.webp)</label>
                            <?php $wImg = $home['why_choose']['img'] ?? 'assets/img/05.webp'; ?>
                            <div class="d-flex align-items-center gap-3 p-2 border rounded bg-light mb-2">
                                <img src="../<?= htmlspecialchars($wImg); ?>" alt="Why Us" style="height: 55px; border-radius: 4px;">
                                <div>
                                    <div class="fs-12px text-muted">Current: <code><?= htmlspecialchars(basename($wImg)); ?></code></div>
                                    <input type="file" name="why_img" class="form-control form-control-sm mt-1" accept="image/*">
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Checklist Column 1 (One item per line)</label>
                            <textarea name="checklist_col1" class="form-control" rows="5" placeholder="Artificial Intelligence&#10;Machine Learning&#10;Cloud Computing&#10;Data Analytics&#10;Blockchain"><?= htmlspecialchars($col1Str); ?></textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Checklist Column 2 (One item per line)</label>
                            <textarea name="checklist_col2" class="form-control" rows="5" placeholder="App Development&#10;Web Development&#10;Cybersecurity&#10;VR/AR&#10;IoT"><?= htmlspecialchars($col2Str); ?></textarea>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Section 5: Section Titles for Testimonials & Blogs -->
            <div class="admin-card mb-4">
                <div class="admin-card-header bg-light">
                    <h3 class="admin-card-title text-secondary"><i class="fas fa-heading me-2"></i> Section 5: Headings for Testimonials &amp; Blogs</h3>
                </div>
                <div class="admin-card-body">
                    <div class="row g-3">
                        <div class="col-md-6 border-end">
                            <h6 class="fw-bold fs-13px text-uppercase text-muted mb-2">Testimonials Section Header</h6>
                            <div class="mb-2">
                                <label class="form-label fs-12px">Subtitle</label>
                                <input type="text" name="testi_subtitle" class="form-control" value="<?= htmlspecialchars($home['testimonials_intro']['subtitle'] ?? 'Our Testimonials'); ?>">
                            </div>
                            <div>
                                <label class="form-label fs-12px">Heading</label>
                                <input type="text" name="testi_title" class="form-control" value="<?= htmlspecialchars($home['testimonials_intro']['title'] ?? 'What Clients Say?'); ?>">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <h6 class="fw-bold fs-13px text-uppercase text-muted mb-2">Latest Blogs Section Header</h6>
                            <div class="mb-2">
                                <label class="form-label fs-12px">Subtitle</label>
                                <input type="text" name="blogs_subtitle" class="form-control" value="<?= htmlspecialchars($home['blogs_intro']['subtitle'] ?? 'News And Blogs'); ?>">
                            </div>
                            <div>
                                <label class="form-label fs-12px">Heading</label>
                                <input type="text" name="blogs_title" class="form-control" value="<?= htmlspecialchars($home['blogs_intro']['title'] ?? 'Latest News & Trends'); ?>">
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <?php if (has_permission('home', 'edit')): ?>
            <div class="d-flex justify-content-end mb-5">
                <button type="submit" class="btn btn-primary-admin px-4 py-2 fs-15px">
                    <i class="fas fa-save me-2"></i> Save All Home Page Sections
                </button>
            </div>
            <?php endif; ?>
        </form>
    </div>
</div>

<?php
require_once __DIR__ . '/includes/footer.php';
?>
