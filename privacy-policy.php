<?php
$currentPage = 'privacy-policy';

require_once __DIR__ . '/includes/db.php';
$policy = get_data('privacy_policy');

$pageTitle = !empty($policy['meta_title']) ? $policy['meta_title'] : (($policy['title'] ?? 'Privacy Policy') . ' | Varion Advisors Analytics');
$pageDesc = !empty($policy['meta_description']) ? $policy['meta_description'] : 'Read the official Privacy Policy of Varion Advisors Analytics Pvt Ltd. Learn how we collect, use, and protect your information.';
$pageKeywords = 'Privacy Policy, Varion Advisors Analytics, Data Privacy, User Terms, Data Security, IT Consulting Privacy';

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>

    <!-- ====== start inner-header style-5 ====== -->
    <section class="page-banner">
        <div class="container">
            <div class="content col-lg-8 mx-auto text-center">
                <div class="section-head style-16 text-center">
                    <h6 class="sub-title mx-auto"> <?= htmlspecialchars($policy['subtitle'] ?? 'Legal & Compliance'); ?> </h6>
                    <h2> <?= htmlspecialchars($policy['title'] ?? 'Privacy Policy'); ?> </h2>
                    <div class="icon">
                        <img src="assets/img/ab_shap.svg" alt="">
                    </div>
                </div>
                <div class="d-inline-flex align-items-center bg-white px-4 py-2 rounded-pill shadow-sm border mt-3">
                    <i class="fal fa-history color-orange4 me-2"></i>
                    <span class="fs-14px color-666">Last updated: <strong class="text-dark"><?= htmlspecialchars($policy['last_updated'] ?? 'Jan 1, 2023'); ?></strong></span>
                </div>
            </div>
        </div>
        <img src="assets/img/ch_circs.png" alt="" class="bg">
    </section>
    <!-- ====== end inner-header style-5 ====== -->

    <!-- ====== Main Privacy Policy Content ====== -->
    <main class="privacy-policy-page pt-60 pb-100">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-10 col-xl-9">
                    <div class="privacy-content typography-block">
                        <?= !empty($policy['content']) ? $policy['content'] : '<p class="text-muted">Privacy policy details will be updated soon.</p>'; ?>
                    </div>
                </div>
            </div>
        </div>
    </main>

<?php
require_once __DIR__ . '/includes/footer.php';
?>
