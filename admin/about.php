<?php
require_once __DIR__ . '/includes/auth.php';

$about = get_data('about');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_permission('about', 'edit');
    verify_csrf();
    $oldAbout = $about;

    // 1. Banner
    $about['hero']['subtitle'] = trim($_POST['hero_subtitle'] ?? 'About Us');
    $about['hero']['title'] = trim($_POST['hero_title'] ?? '');
    save_page_header('about', [
        'subtitle' => $about['hero']['subtitle'],
        'title' => $about['hero']['title']
    ]);

    // 2. Story
    $about['story']['title'] = trim($_POST['story_title'] ?? '');
    $about['story']['p1'] = trim($_POST['story_p1'] ?? '');

    // 3. 4 Progress Counters
    $counters = [];
    if (isset($_POST['counter_number']) && is_array($_POST['counter_number'])) {
        foreach ($_POST['counter_number'] as $idx => $num) {
            $counters[] = [
                'number' => trim($num),
                'label' => trim($_POST['counter_label'][$idx] ?? ''),
                'icon' => trim($_POST['counter_icon'][$idx] ?? 'fal fa-code')
            ];
        }
    }
    if (!empty($counters)) {
        $about['counters'] = $counters;
    }

    // 4. Interactive Floating Keyword Tags
    $tagsRaw = trim($_POST['tags_input'] ?? '');
    if ($tagsRaw !== '') {
        $tagsLines = array_values(array_filter(array_map('trim', explode("\n", str_replace("\r", "", $tagsRaw)))));
        $about['tags'] = $tagsLines;
    }

    // 5. Solutions Showcase Section
    $newSolImg = upload_image('solution_image');
    if ($newSolImg) {
        $about['solutions']['image'] = $newSolImg;
    } elseif (empty($about['solutions']['image'])) {
        $about['solutions']['image'] = 'assets/img/solution-security-data.jpg';
    }

    $solItems = [];
    for ($i = 1; $i <= 3; $i++) {
        $st = trim($_POST["solution_title_{$i}"] ?? '');
        $sd = trim($_POST["solution_desc_{$i}"] ?? '');
        if (!empty($st)) {
            $solItems[] = ['title' => $st, 'desc' => $sd];
        }
    }
    if (!empty($solItems)) {
        $about['solutions']['items'] = $solItems;
    }

    // Ensure removed fields stay clean
    unset($about['hero']['desc']);
    unset($about['story']['badge']);
    unset($about['story']['p2']);
    unset($about['mission_vision']);
    unset($about['pillars']);

    save_data('about', $about);
    log_activity('UPDATE', 'about', 'about_data', 'Updated About Us page sections', $oldAbout, $about);
    set_flash('success', 'About Us page content successfully updated!');
    header('Location: about');
    exit;
}

require_permission('about', 'view');

$pageTitle = 'About Us Page Management';
$currentMenu = 'about';
require_once __DIR__ . '/includes/header.php';

$countersData = !empty($about['counters']) ? $about['counters'] : [
    ['number' => '5257', 'label' => 'Lines of code', 'icon' => 'fal fa-code'],
    ['number' => '865', 'label' => 'Project Delivered', 'icon' => 'fal fa-rocket'],
    ['number' => '127', 'label' => 'Satisfied clients', 'icon' => 'fal fa-users'],
    ['number' => '16', 'label' => 'Awards won', 'icon' => 'fal fa-trophy']
];

$tagsData = !empty($about['tags']) ? (array)$about['tags'] : [
    'Data Source',
    'Streamlined process',
    'Data Consolidation',
    'Realtime recommendation',
    'Enterprise-wide visibility',
    'Automation',
    'Improved performance',
    'Increased revenue',
    'AI Generated',
    'Ai Referral'
];
$tagsStr = implode("\n", $tagsData);

$solImage = $about['solutions']['image'] ?? 'assets/img/solution-security-data.jpg';
$solItems = !empty($about['solutions']['items']) ? $about['solutions']['items'] : [
    [
        'title' => 'Data Bank and Management',
        'desc' => 'To conserve data with a paramount level of integrity and protection, our framework provides a robust platform by administering a consolidated storage solution for vastly contrasting and varied data. A place where information can be stored and retrieved.'
    ],
    [
        'title' => 'Cyber Security & IT Risk Assessment',
        'desc' => 'With the growing importance of big data analytics and the profound usage of data intelligence by various businesses to leverage decision-making processes, it is of utmost relevance that data protection be carried out under an established cyber security ecosystem.'
    ],
    [
        'title' => 'Software Development',
        'desc' => 'At Varion Advisors Analytics (VAA), we strive to engineer cutting-edge enterprise platforms, data analytics solutions, and human-centric digital experiences that scale reliably.'
    ]
];
?>

<div class="row">
    <div class="col-lg-10 mx-auto">
        <form method="POST" action="about" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?= csrf_token(); ?>">

            <!-- Section 1: Banner / Header Section -->
            <div class="admin-card mb-4">
                <div class="admin-card-header">
                    <h3 class="admin-card-title"><i class="fas fa-heading text-primary me-2"></i> 1. Banner / Header Section</h3>
                </div>
                <div class="admin-card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Sub-title / Tag</label>
                            <input type="text" name="hero_subtitle" class="form-control" value="<?= htmlspecialchars($about['hero']['subtitle'] ?? 'About Us'); ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Main Banner Heading</label>
                            <input type="text" name="hero_title" class="form-control" value="<?= htmlspecialchars($about['hero']['title'] ?? ''); ?>" required>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Section 2: Company Story & Background Section -->
            <div class="admin-card mb-4">
                <div class="admin-card-header">
                    <h3 class="admin-card-title"><i class="fas fa-book-open text-warning me-2"></i> 2. Company Story &amp; Background</h3>
                </div>
                <div class="admin-card-body">
                    <div class="mb-3">
                        <label class="form-label fw-bold">Story Heading</label>
                        <input type="text" name="story_title" class="form-control" value="<?= htmlspecialchars($about['story']['title'] ?? ''); ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">Story Paragraph 1</label>
                        <textarea name="story_p1" class="form-control" rows="4" required><?= htmlspecialchars($about['story']['p1'] ?? ''); ?></textarea>
                    </div>
                </div>
            </div>

            <!-- Section 3: 4 Progress Counters -->
            <div class="admin-card mb-4">
                <div class="admin-card-header">
                    <h3 class="admin-card-title"><i class="fas fa-chart-line text-success me-2"></i> 3. Progress Counters &amp; Statistics (4 Cards)</h3>
                </div>
                <div class="admin-card-body">
                    <div class="row g-3">
                        <?php foreach ($countersData as $idx => $cnt): ?>
                            <div class="col-md-6 col-lg-3">
                                <div class="p-3 border rounded-3 bg-light h-100">
                                    <div class="d-flex align-items-center gap-2 mb-2">
                                        <i class="<?= htmlspecialchars($cnt['icon'] ?? 'fal fa-code'); ?> text-primary fs-5"></i>
                                        <span class="fw-bold fs-14px">Counter <?= $idx + 1; ?></span>
                                    </div>
                                    <div class="mb-2">
                                        <label class="form-label small mb-1">Target Number</label>
                                        <input type="text" name="counter_number[]" class="form-control form-control-sm" value="<?= htmlspecialchars($cnt['number'] ?? ''); ?>" required>
                                    </div>
                                    <div class="mb-2">
                                        <label class="form-label small mb-1">Metric Label</label>
                                        <input type="text" name="counter_label[]" class="form-control form-control-sm" value="<?= htmlspecialchars($cnt['label'] ?? ''); ?>" required>
                                    </div>
                                    <div>
                                        <label class="form-label small mb-1">FontAwesome Icon Class</label>
                                        <input type="text" name="counter_icon[]" class="form-control form-control-sm" value="<?= htmlspecialchars($cnt['icon'] ?? 'fal fa-code'); ?>" placeholder="e.g. fal fa-rocket">
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <!-- Section 4: Interactive Floating Keyword Tags -->
            <div class="admin-card mb-4">
                <div class="admin-card-header">
                    <h3 class="admin-card-title"><i class="fas fa-tags text-info me-2"></i> 4. Interactive Floating Keyword Tags (Physics Pills)</h3>
                </div>
                <div class="admin-card-body">
                    <label class="form-label fw-bold">Tags List (One keyword tag per line)</label>
                    <textarea name="tags_input" class="form-control font-monospace" rows="6" placeholder="Enter one tag per line..."><?= htmlspecialchars($tagsStr); ?></textarea>
                    <div class="form-text">These pill tags float interactively with physics simulation beside the story section on the About page.</div>
                </div>
            </div>

            <!-- Section 5: Solutions Showcase Section -->
            <div class="admin-card mb-4">
                <div class="admin-card-header">
                    <h3 class="admin-card-title"><i class="fas fa-cubes text-secondary me-2"></i> 5. Solutions Showcase Section</h3>
                </div>
                <div class="admin-card-body">
                    <!-- Left Image Upload -->
                    <div class="mb-4">
                        <label class="form-label fw-bold">Showcase Graphic Image (Left Side)</label>
                        <div class="d-flex align-items-center gap-3 p-2 border rounded-3 bg-light mb-2">
                            <img src="../<?= htmlspecialchars($solImage); ?>" alt="Showcase Image" style="height: 60px; object-fit: contain; border-radius: 6px; background: #fff;" class="border p-1">
                            <div>
                                <div class="fs-13px text-muted">Current: <code><?= htmlspecialchars(basename($solImage)); ?></code></div>
                                <input type="file" name="solution_image" class="form-control form-control-sm mt-1" accept="image/*">
                            </div>
                        </div>
                    </div>

                    <hr class="my-4">

                    <h5 class="fw-bold mb-3 fs-15px text-dark"><i class="fas fa-list-check me-2 text-primary"></i> 3 Solution Feature Items (Right Side)</h5>
                    <div class="row g-3">
                        <?php for ($i = 1; $i <= 3; $i++): 
                            $it = $solItems[$i - 1] ?? ['title' => '', 'desc' => ''];
                        ?>
                            <div class="col-12">
                                <div class="p-3 border rounded-3 bg-light">
                                    <div class="fw-bold text-dark mb-2">Feature Item <?= $i; ?></div>
                                    <div class="mb-2">
                                        <label class="form-label small mb-1">Item Title</label>
                                        <input type="text" name="solution_title_<?= $i; ?>" class="form-control" value="<?= htmlspecialchars($it['title'] ?? ''); ?>" required>
                                    </div>
                                    <div>
                                        <label class="form-label small mb-1">Item Description</label>
                                        <textarea name="solution_desc_<?= $i; ?>" class="form-control" rows="3" required><?= htmlspecialchars($it['desc'] ?? ''); ?></textarea>
                                    </div>
                                </div>
                            </div>
                        <?php endfor; ?>
                    </div>
                </div>
            </div>

            <?php if (has_permission('about', 'edit')): ?>
            <div class="d-flex justify-content-end mb-5">
                <button type="submit" class="btn btn-primary-admin px-4 py-2 fs-15px">
                    <i class="fas fa-save me-2"></i> Save About Us Page
                </button>
            </div>
            <?php endif; ?>
        </form>
    </div>
</div>

<?php
require_once __DIR__ . '/includes/footer.php';
?>
