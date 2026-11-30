<?php
$currentPage = 'careers';

require_once __DIR__ . '/includes/db.php';
$careers = get_data('careers');
$pageHeader = get_page_header('careers');

$pageTitle = 'Careers | Join Varion Advisors - Build the Future with Us';
$pageDesc = 'Join Varion Advisors and shape the future of technology and enterprise consulting. Discover exciting career opportunities in AI, software engineering, and data analytics.';
$pageKeywords = 'Varion Advisors Careers, Tech Jobs Lucknow, Mumbai Tech Jobs, Software Engineer Hiring, Data Scientist Jobs, UX UI Designer, Product Management Careers';

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>

<!-- ====== start inner-header style-5 ====== -->
    <!--  Start header  -->
    <section class="page-banner">
        <div class="container">
            <div class="content col-lg-7 mx-auto">
                <div class="section-head style-16 text-center">
                    <h6 class="sub-title mx-auto"> <?= htmlspecialchars($pageHeader['subtitle'] ?? 'Careers'); ?> </h6>
                    <h2> <?= htmlspecialchars($pageHeader['title'] ?? "We're Looking For Talented People"); ?> </h2>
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
    <!--  End header  -->
    <!-- ====== end inner-header style-5 ====== -->

    <!--Contents-->
    <main class="careers-page style-5 pt-100">

        <!-- ====== start what you can expect / benefits section ====== -->
        <section class="careers-benefits pb-80">
            <div class="container">
                <div class="row gx-5 align-items-center">
                    <div class="col-lg-6 mb-4 mb-lg-0">
                        <div class="benefits-content pe-lg-4">
                            <h2 class="mb-20 fw-bold">What you can expect?</h2>
                            <p class="color-666 fs-14px lh-lg mb-35">
                                Benefits are the rewards that go beyond the paycheck. We offer a selection of benefits
                                that meet our employees’ needs and expectations at different life stages. Examples of
                                benefits at Varion Advisors Analytics are retirement benefits, health care, and accident
                                insurance. This is a great opportunity to work with a leading organization in the
                                technology &amp; consulting industry!
                            </p>
                            <div class="benefits-list row g-3 pt-2">
                                <div class="col-sm-4 col-6">
                                    <div class="benefit-item d-flex align-items-center">
                                        <span class="num-badge me-2">1</span>
                                        <span class="label">Career Development</span>
                                    </div>
                                </div>
                                <div class="col-sm-4 col-6">
                                    <div class="benefit-item d-flex align-items-center">
                                        <span class="num-badge me-2">2</span>
                                        <span class="label">Future Provision</span>
                                    </div>
                                </div>
                                <div class="col-sm-4 col-6">
                                    <div class="benefit-item d-flex align-items-center">
                                        <span class="num-badge me-2">3</span>
                                        <span class="label highlight-green">Flexible Working Hours</span>
                                    </div>
                                </div>
                                <div class="col-sm-4 col-6">
                                    <div class="benefit-item d-flex align-items-center">
                                        <span class="num-badge me-2">4</span>
                                        <span class="label">Health &amp; Fitness</span>
                                    </div>
                                </div>
                                <div class="col-sm-4 col-6">
                                    <div class="benefit-item d-flex align-items-center">
                                        <span class="num-badge me-2">5</span>
                                        <span class="label">Employee Gifts</span>
                                    </div>
                                </div>
                                <div class="col-sm-4 col-6">
                                    <div class="benefit-item d-flex align-items-center">
                                        <span class="num-badge me-2">6</span>
                                        <span class="label">Welcome Aboard</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-6">
                        <div class="benefits-img">
                            <div class="varion-img-effect shadow-sm" style="height: 420px; border-radius: 12px;">
                                <img src="assets/img/vaa_careers.jpg" alt="What you can expect at Varion Advisors">
                                <img src="assets/img/vaa_careers.jpg" alt="What you can expect at Varion Advisors">
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
        <!-- ====== end what you can expect / benefits section ====== -->

        <!-- ====== start careers positions ====== -->
        <section class="careers-positions pb-100">
            <div class="container">
                <div class="section-head text-center mb-60 style-5">
                    <h2 class="mb-20"> Opening <span class="color-orange4"> Positions </span> </h2>
                    <div class="text color-666">Explore exciting career opportunities at Varion Advisors Analytics</div>
                </div>
                <div class="row g-4 align-items-stretch">
                    <?php
                    $activeCareers = array_filter($careers, function($c) {
                        return !isset($c['is_active']) || (int)$c['is_active'] === 1;
                    });
                    ?>
                    <?php if (empty($activeCareers)): ?>
                        <div class="col-12 text-center py-5">
                            <div class="p-5 rounded-3 bg-light border">
                                <i class="fal fa-briefcase fa-3x color-orange4 mb-3"></i>
                                <h4 class="mb-2">No Open Positions Currently</h4>
                                <p class="text-muted mb-0">We don't have any openings available right now. Please check back soon or send your resume to <a href="mailto:careers@varionadvisors.com" class="color-orange4 fw-bold">careers@varionadvisors.com</a>.</p>
                            </div>
                        </div>
                    <?php else: ?>
                        <?php foreach ($activeCareers as $c): ?>
                            <div class="col-lg-4 col-md-6 d-flex flex-column">
                                <a href="career-details?role=<?= urlencode($c['slug']); ?>" class="position-card d-flex flex-column justify-content-between h-100 text-decoration-none">
                                    <div class="card-top-content">
                                        <h5> <?= htmlspecialchars($c['title'] ?? ''); ?> </h5>
                                        <p> <?= htmlspecialchars($c['overview'] ?? ('We are looking for a ' . $c['title'] . ' to join our team')); ?> </p>
                                    </div>
                                    <div class="time mt-auto">
                                        <span class="me-4 d-inline-block"> <i class="fal fa-clock me-1 color-orange4"></i> <?= htmlspecialchars($c['type'] ?? 'Full-time'); ?> </span>
                                        <span class="d-inline-block"> <i class="fal fa-wallet me-1 color-orange4"></i> <?= htmlspecialchars($c['salary'] ?? ($c['experience'] ?? 'Competitive')); ?> </span>
                                    </div>
                                </a>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </section>
        <!-- ====== end careers positions ====== -->

    </main>
    <!--End-Contents-->

<?php
require_once __DIR__ . '/includes/footer.php';
?>
