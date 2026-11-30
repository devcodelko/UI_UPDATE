<?php
$currentPage = 'projects';

require_once __DIR__ . '/includes/db.php';
$projects = get_data('projects');
$projectPage = get_data('projects_page');

// Fallback defaults if not set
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

$projectHeader = get_page_header('projects');
$heroSubtitle = !empty($projectHeader['subtitle']) ? $projectHeader['subtitle'] : ($projectPage['hero']['subtitle'] ?? 'Project Portfolio');
$heroTitle = !empty($projectHeader['title']) ? $projectHeader['title'] : ($projectPage['hero']['title'] ?? 'Results-Driven Projects & Case Studies');
$reviewQuote = $projectPage['review']['quote'] ?? '“The team at @Varion Advisors is incredibly dedicated, knowledgeable, and helpful. The delivered platforms were robust, modern, and high performing.”';
$authorTitle = $projectPage['review']['author_title'] ?? 'Enterprise Partner';
$authorRole = $projectPage['review']['author_role'] ?? 'Technology Lead';
$showShare = !empty($projectPage['review']['show_share']);
$screenshots = !empty($projectPage['screenshots']) ? $projectPage['screenshots'] : [];

$pageTitle = 'Varion Consulting | Projects';
$pageDesc = 'Explore Varion Advisors Analytics showcase projects, enterprise platforms, and digital solutions.';
$pageKeywords = 'Varion Advisors Analytics, Projects, Web Applications, Mobile Applications, Portfolio, CRM Solutions';

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>

<!--  Start header  -->
    <section class="tc-innerHeader-st2">
        <div class="container">
            <div class="content col-lg-7 mx-auto">
                <div class="section-head style-16 text-center">
                    <h6 class="sub-title mx-auto"><?= htmlspecialchars($heroSubtitle); ?></h6>
                    <h2><?= htmlspecialchars($heroTitle); ?></h2>
                </div>
            </div>
        </div>
        <img src="assets/img/ch_circs.png" alt="" class="bg">
    </section>
    <!--  End header  -->

    <!--Contents-->
    <main class="single-project pt-50 style-5">

        <!-- ====== start stacking projects section ====== -->
        <section class="stack-projects-section">
            <div class="container">

                <!-- Stacking Cards Container -->
                <div class="stack-cards-wrapper">
                    <?php foreach ($projects as $idx => $p): 
                        $color = $p['color'] ?? '#0284c7';
                        $gradient = $p['gradient'] ?? 'linear-gradient(135deg, #38bdf8 0%, #2563eb 100%)';
                        $badgeClass = $p['badge_class'] ?? 'badge-live';
                        $status = $p['status'] ?? 'Live';
                        $checklist = $p['checklist'] ?? [];
                        $actions = $p['actions'] ?? [];
                        $screens = $p['screenshots'] ?? [];
                    ?>
                        <!-- Stacking Card: <?= htmlspecialchars($p['title']); ?> -->
                        <div class="stack-card-item" style="--card-index: <?= $idx; ?>;">
                            <div class="row g-0 align-items-stretch">
                                <!-- Left Column: Content & Checklist -->
                                <div class="col-lg-6 d-flex flex-column justify-content-between p-lg-5 p-4">
                                    <div>
                                        <div class="stack-card-tag" style="color: <?= htmlspecialchars($color); ?>;"><?= htmlspecialchars($p['category'] ?? ''); ?></div>
                                        <h3 class="stack-card-title"><?= htmlspecialchars($p['title'] ?? ''); ?></h3>
                                        <div class="stack-card-accent-line" style="background: <?= htmlspecialchars($color); ?>;"></div>
                                        <p class="stack-card-desc"><?= htmlspecialchars($p['desc'] ?? ($p['description'] ?? '')); ?></p>

                                        <?php if (!empty($checklist)): ?>
                                            <ul class="stack-card-checklist">
                                                <?php foreach ($checklist as $chk): ?>
                                                    <li>
                                                        <span class="check-box" style="background: <?= htmlspecialchars($color); ?>1a; color: <?= htmlspecialchars($color); ?>;">
                                                            <i class="fas fa-check"></i>
                                                        </span>
                                                        <span><?= htmlspecialchars($chk); ?></span>
                                                    </li>
                                                <?php endforeach; ?>
                                            </ul>
                                        <?php endif; ?>
                                    </div>

                                    <?php if (!empty($actions)): ?>
                                        <div class="stack-card-actions">
                                            <?php foreach ($actions as $act): 
                                                $icon = 'fas fa-arrow-up-right-from-square';
                                                if (stripos($act['label'], 'play') !== false) $icon = 'fab fa-google-play';
                                                elseif (stripos($act['label'], 'portal') !== false) $icon = 'fas fa-laptop-code';
                                            ?>
                                                <a href="<?= htmlspecialchars($act['url']); ?>" target="_blank" class="stack-action-pill">
                                                    <i class="<?= $icon; ?>"></i>
                                                    <span><?= htmlspecialchars($act['label']); ?></span>
                                                </a>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>
                                </div>

                                <!-- Right Column: Vibrant Gradient Box with Inset Preview -->
                                <div class="col-lg-6 p-lg-4 p-3 d-flex align-items-center">
                                    <div class="stack-gradient-box w-100" style="background: <?= htmlspecialchars($gradient); ?>;">
                                        <div class="stack-preview-card">
                                            <div class="d-flex justify-content-between align-items-center mb-2">
                                                <span class="preview-tag" style="color: <?= htmlspecialchars($color); ?>;"><?= htmlspecialchars($p['category'] ?? ''); ?></span>
                                                <span class="status-badge <?= htmlspecialchars($badgeClass); ?>">
                                                    <i class="fas fa-circle me-1" style="font-size: 6px;"></i> <?= htmlspecialchars($status); ?>
                                                </span>
                                            </div>
                                            <h4 class="preview-title"><?= htmlspecialchars($p['title'] ?? ''); ?></h4>
                                            <div class="preview-accent-line" style="background: <?= htmlspecialchars($color); ?>;"></div>
                                            <p class="preview-desc"><?= htmlspecialchars($p['desc'] ?? ($p['description'] ?? '')); ?></p>

                                            <?php if (!empty($screens)): ?>
                                                <div class="preview-screens-heading">
                                                    <span>SCREEN PREVIEWS</span>
                                                </div>
                                                <div class="preview-screens-row">
                                                    <?php if (isset($screens[0])): ?>
                                                        <div class="preview-screen-frame">
                                                            <img src="<?= htmlspecialchars($screens[0]); ?>" alt="<?= htmlspecialchars($p['title']); ?> Logo" class="preview-logo-img">
                                                        </div>
                                                    <?php endif; ?>
                                                    <?php if (isset($screens[1])): ?>
                                                        <div class="preview-screen-frame device-mockup">
                                                            <img src="<?= htmlspecialchars($screens[1]); ?>" alt="<?= htmlspecialchars($p['title']); ?> Screen" class="preview-screen-img">
                                                        </div>
                                                    <?php endif; ?>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

            </div>
        </section>
        <!-- ====== end stacking projects section ====== -->

        <!-- ====== start about / testimonial ====== -->
        <section class="about-app style-5">
            <div class="container">
                <div class="content text-center">
                    <div class="img-content pt-70 pb-100">
                        <div class="row justify-content-center">
                            <div class="col-lg-7">
                                <div class="info mt-30">
                                    <h5 class="lh-4 fs-20px fw-500">
                                        <?= str_ireplace('@Varion Advisors', '<a href="about" class="color-blue5">@Varion Advisors</a>', htmlspecialchars($reviewQuote)); ?>
                                    </h5>
                                    <div class="mt-40 color-666 fs-13px text-uppercase">
                                        - <strong class="color-000"><?= htmlspecialchars($authorTitle); ?></strong>, <?= htmlspecialchars($authorRole); ?> -
                                    </div>
                                    <?php if ($showShare): ?>
                                        <div class="share mt-60">
                                            <span class="color-999 fs-12px text-uppercase d-block mb-3">Share This Project Portfolio</span>
                                            <a href="https://twitter.com/intent/tweet?url=<?= urlencode('https://varionadvisors.com/project'); ?>" target="_blank" class="social-icon me-2">
                                                <i class="fab fa-twitter"></i>
                                            </a>
                                            <a href="https://www.facebook.com/sharer/sharer.php?u=<?= urlencode('https://varionadvisors.com/project'); ?>" target="_blank" class="social-icon me-2">
                                                <i class="fab fa-facebook-f"></i>
                                            </a>
                                            <a href="https://pinterest.com/pin/create/button/?url=<?= urlencode('https://varionadvisors.com/project'); ?>" target="_blank" class="social-icon me-2">
                                                <i class="fab fa-pinterest"></i>
                                            </a>
                                            <a href="https://www.linkedin.com/sharing/share-offsite/?url=<?= urlencode('https://varionadvisors.com/project'); ?>" target="_blank" class="social-icon">
                                                <i class="fab fa-linkedin-in"></i>
                                            </a>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
        <!-- ====== end about / testimonial ====== -->

        <!-- ====== start screenshots 3D showcase ====== -->
        <?php if (!empty($screenshots)): ?>
            <div class="screenshots style-4">
                <div class="screenshots-slider style-4">
                    <div class="swiper-container">
                        <div class="swiper-wrapper">
                            <?php foreach ($screenshots as $sc): ?>
                                <div class="swiper-slide">
                                    <div class="img">
                                        <img src="<?= htmlspecialchars($sc); ?>" alt="Varion Enterprise Application Showcase">
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
                <img src="assets/img/screenshots/hand.png" alt="Device Frame" class="mob-hand">
            </div>
        <?php endif; ?>
        <!-- ====== end screenshots 3D showcase ====== -->

    </main>
    <!--End-Contents-->

<?php
require_once __DIR__ . '/includes/footer.php';
?>
