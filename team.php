<?php
$currentPage = 'team';

require_once __DIR__ . '/includes/db.php';
$teamMembers = get_data('team');
$pageHeader = get_page_header('team');

$pageTitle = 'Our Team - Varion Advisors Analytics';
$pageDesc = 'Meet the leadership, data scientists, cloud architects, and governance advisors behind Varion Advisors Analytics.';
$pageKeywords = 'Varion Advisors Analytics, Leadership, Executive Team, Data Scientists, Engineers';

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>

<!-- ====== start inner-header ====== -->
    <section class="page-banner">
        <div class="container">
            <div class="content col-lg-8 mx-auto">
                <div class="section-head style-16 text-center">
                    <h6 class="sub-title mx-auto"> <?= htmlspecialchars($pageHeader['subtitle'] ?? 'Our Leadership & Experts'); ?> </h6>
                    <h2> <?= htmlspecialchars($pageHeader['title'] ?? 'Meet The Minds Driving Innovation'); ?> </h2>
                    <?php if (!empty($pageHeader['desc'])): ?>
                        <p class="mt-3 text-muted max-w-700 mx-auto"><?= htmlspecialchars($pageHeader['desc']); ?></p>
                    <?php endif; ?>
                    <div class="icon">
                        <img src="assets/img/ab_shap.svg" alt="">
                    </div>
                </div>
            </div>
        </div>
        <img src="assets/img/ch_circs.png" alt="" class="bg">
    </section>
    <!-- ====== end inner-header ====== -->

    <!--Contents-->
    <main class="team-page">

        <!-- ====== start team section ====== -->
        <section class="team-section">
            <div class="container">

                <div class="row g-4 mb-80">
                    <?php 
                    $activeTeamMembers = array_values(array_filter($teamMembers, function($m) {
                        return !isset($m['is_active']) || (int)$m['is_active'] === 1;
                    }));
                    ?>
                    <?php if (empty($activeTeamMembers)): ?>
                        <div class="col-12 text-center py-5">
                            <div class="p-5 rounded-3 bg-light border">
                                <i class="fal fa-users fa-3x color-orange4 mb-3"></i>
                                <h4 class="mb-2">Our Team is Being Updated</h4>
                                <p class="text-muted mb-0">Please check back soon to meet our leadership and advisory experts.</p>
                            </div>
                        </div>
                    <?php else: ?>
                        <?php foreach ($activeTeamMembers as $idx => $m): 
                            $delay = (0.1 * ($idx + 1)) . 's';
                        ?>
                            <div class="col-lg-3 col-md-6 d-flex flex-column wow fadeInUp" data-wow-delay="<?= $delay; ?>">
                                <div class="team-card">
                                    <div class="team-card-img-wrap">
                                        <img src="<?= htmlspecialchars(!empty($m['photo']) ? $m['photo'] : 'assets/img/team/member-5.jpg'); ?>" alt="<?= htmlspecialchars($m['name'] ?? ''); ?>">
                                    </div>
                                    <div class="team-card-body">
                                        <h4 class="team-member-name"><?= htmlspecialchars($m['name'] ?? ''); ?></h4>
                                        <div class="team-member-title"><?= htmlspecialchars($m['role'] ?? ''); ?></div>
                                        <div class="team-bio-wrapper">
                                            <p class="team-member-bio" data-full-text="<?= htmlspecialchars($m['bio'] ?? ''); ?>">
                                                <?= htmlspecialchars($m['bio'] ?? ''); ?>
                                            </p>
                                            <div class="team-read-more-wrap d-none">
                                                <button type="button" class="btn-read-more-team"
                                                    data-name="<?= htmlspecialchars($m['name'] ?? ''); ?>"
                                                    data-role="<?= htmlspecialchars($m['role'] ?? ''); ?>"
                                                    data-skill="<?= htmlspecialchars($m['skill_tag'] ?? 'Advisory'); ?>"
                                                    data-photo="<?= htmlspecialchars(!empty($m['photo']) ? $m['photo'] : 'assets/img/team/member-5.jpg'); ?>"
                                                    data-bio="<?= htmlspecialchars($m['bio'] ?? ''); ?>"
                                                    data-email="<?= htmlspecialchars(!empty($m['email']) ? $m['email'] : ''); ?>"
                                                    data-linkedin="<?= htmlspecialchars(!empty($m['linkedin']) ? $m['linkedin'] : ''); ?>">
                                                    Read More <i class="fas fa-arrow-right ms-1"></i>
                                                </button>
                                            </div>
                                        </div>
                                        <div class="team-card-footer">
                                            <span class="team-skill-tag"><?= htmlspecialchars($m['skill_tag'] ?? 'Advisory'); ?></span>
                                            <div class="team-social-links">
                                                <a href="<?= htmlspecialchars(!empty($m['linkedin']) ? $m['linkedin'] : '#'); ?>" target="_blank" class="team-social-btn" title="LinkedIn"><i class="fab fa-linkedin-in"></i></a>
                                                <a href="mailto:<?= htmlspecialchars(!empty($m['email']) ? $m['email'] : 'info@varionadvisors.com'); ?>" class="team-social-btn" title="Email"><i class="fal fa-envelope"></i></a>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

            </div>
        </section>
        <!-- ====== end team section ====== -->

    </main>
    <!--End-Contents-->

<?php
require_once __DIR__ . '/includes/footer.php';
?>
