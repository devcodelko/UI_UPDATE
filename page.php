<?php
/**
 * Dynamic Public Page Renderer (Custom Pages created from Admin SEO Manager)
 */
require_once __DIR__ . '/includes/db.php';

$requestedSlug = normalize_page_slug($_GET['slug'] ?? '');
$customPage = $requestedSlug !== '' ? get_custom_page_by_slug($requestedSlug) : null;

if (!$customPage || ($customPage['status'] ?? 'draft') !== 'published') {
    http_response_code(404);
    $currentPage = '404';
    $pageTitle = 'Page Not Found | Varion Consulting';
    $pageDesc = 'The requested page could not be found.';
    $pageKeywords = '';

    require_once __DIR__ . '/includes/header.php';
    require_once __DIR__ . '/includes/navbar.php';
    ?>
    <section class="page-banner">
        <div class="container">
            <div class="content col-lg-8 mx-auto text-center">
                <div class="section-head style-16 text-center">
                    <h6 class="sub-title mx-auto">404 Error</h6>
                    <h2>Page Not Found</h2>
                    <div class="icon">
                        <img src="assets/img/ab_shap.svg" alt="">
                    </div>
                </div>
            </div>
        </div>
        <img src="assets/img/ch_circs.png" alt="" class="bg">
    </section>

    <main class="pt-60 pb-100">
        <div class="container">
            <div class="text-center mx-auto py-4" style="max-width: 560px;">
                <p class="text-muted fs-15px mb-4">
                    The page you are looking for is either unavailable or has been moved.
                </p>
                <a href="./" class="btn rounded-pill px-4 py-2 fw-semibold text-white" style="background: #f97316; border: 1px solid #f97316;">
                    <i class="fal fa-home me-2"></i> Return to Home
                </a>
            </div>
        </div>
    </main>
    <?php
    require_once __DIR__ . '/includes/footer.php';
    exit;
}

$currentPage = 'custom-' . $customPage['slug'];
$pageTitle = !empty($customPage['meta_title']) ? $customPage['meta_title'] : ($customPage['title'] . ' | Varion Consulting');
$pageDesc = !empty($customPage['meta_desc']) ? $customPage['meta_desc'] : '';
$pageKeywords = !empty($customPage['meta_keywords']) ? $customPage['meta_keywords'] : '';
$safeContent = sanitize_custom_page_html($customPage['content'] ?? '');

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>

    <!-- ====== start dynamic page banner ====== -->
    <section class="page-banner">
        <div class="container">
            <div class="content col-lg-8 mx-auto text-center">
                <div class="section-head style-16 text-center">
                    <h6 class="sub-title mx-auto">Varion Consulting</h6>
                    <h2><?= htmlspecialchars($customPage['title'] ?? ''); ?></h2>
                    <div class="icon">
                        <img src="assets/img/ab_shap.svg" alt="">
                    </div>
                </div>
            </div>
        </div>
        <img src="assets/img/ch_circs.png" alt="" class="bg">
    </section>
    <!-- ====== end dynamic page banner ====== -->

    <!-- ====== Dynamic Page Content ====== -->
    <main class="privacy-policy-page pt-60 pb-100">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-10 col-xl-9">
                    <div class="privacy-content typography-block">
                        <?= $safeContent !== '' ? $safeContent : '<p class="text-muted">Content coming soon.</p>'; ?>
                    </div>
                </div>
            </div>
        </div>
    </main>

<?php
require_once __DIR__ . '/includes/footer.php';
?>
