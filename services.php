<?php
$currentPage = 'services';

require_once __DIR__ . '/includes/db.php';
$services = filter_active_items(get_data('services'));
$pageHeader = get_page_header('services');

$seoMeta = get_page_seo('services');
$pageTitle = $seoMeta['meta_title'];
$pageDesc = $seoMeta['meta_desc'];
$pageKeywords = $seoMeta['meta_keywords'];

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';

// Fallback images array for services
$serviceImages = [
    'assets/img/services/service-cloud.png',
    'assets/img/services/service-blockchain.png',
    'assets/img/services/service-web.png',
    'assets/img/services/service-ml.png',
    'assets/img/services/service-ai.png',
    'assets/img/services/service-marketing.png'
];
?>

<!--  Start header  -->
    <section class="tc-innerHeader-st2">
        <div class="container">
            <div class="content col-lg-7 mx-auto">
                <div class="section-head style-16 text-center">
                    <h6 class="sub-title mx-auto"> <?= htmlspecialchars($pageHeader['subtitle'] ?? 'Our Core Services'); ?> </h6>
                    <h2> <?= htmlspecialchars($pageHeader['title'] ?? 'Results-Driven Technology Services'); ?> </h2>
                    <?php if (!empty($pageHeader['desc'])): ?>
                        <p class="mt-3 text-muted max-w-700 mx-auto"><?= htmlspecialchars($pageHeader['desc']); ?></p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <img src="assets/img/ch_circs.png" alt="" class="bg">
    </section>
    <!--  End header  -->

    <!--Contents-->
    <main class="">
        <section class="services-section bg-white">
            <div class="container">
                <div class="services-zigzag-list">
                    <?php if (empty($services)): ?>
                        <div class="text-center py-5 mx-auto" style="max-width: 540px;">
                            <div class="d-inline-flex align-items-center justify-content-center rounded-circle mb-3" style="width: 72px; height: 72px; background: rgba(249, 115, 22, 0.1);">
                                <i class="fal fa-cogs fa-2x color-orange4"></i>
                            </div>
                            <h3 class="fw-bold text-dark mb-0 fs-22px">No Services Currently Published</h3>
                        </div>
                    <?php else: ?>
                        <?php foreach ($services as $idx => $s): 
                            $isEven = ($idx % 2 === 0);
                            $imgSrc = !empty($s['image']) ? $s['image'] : ($serviceImages[$idx % count($serviceImages)]);
                        ?>
                            <div class="service-zigzag-item wow fadeInUp" data-wow-delay="0.1s">
                                <div class="row align-items-center g-5">
                                    <div class="col-lg-6 <?= !$isEven ? 'order-lg-2' : ''; ?>">
                                        <div class="service-zigzag-img varion-img-effect">
                                            <img src="<?= htmlspecialchars($imgSrc); ?>" alt="<?= htmlspecialchars($s['title'] ?? ''); ?>" data-animate="true"
                                                class="image-double-animation__element w-100 h-100 object-fit-cover clip-animation-img">
                                            <img src="<?= htmlspecialchars($imgSrc); ?>" alt="<?= htmlspecialchars($s['title'] ?? ''); ?>"
                                                class="image-double-animation__element w-100 h-100 object-fit-cover clip-animation-img">
                                        </div>
                                    </div>
                                    <div class="col-lg-6 <?= !$isEven ? 'order-lg-1' : ''; ?>">
                                        <div class="service-zigzag-content">
                                            <h3 class="service-zigzag-title"><?= htmlspecialchars($s['title'] ?? ''); ?></h3>
                                            <p class="service-zigzag-desc">
                                                <?= htmlspecialchars($s['short_desc'] ?? ($s['full_desc'] ?? '')); ?>
                                            </p>
                                            <?php if (!empty($s['features'])): ?>
                                                <ul class="list-unstyled mt-3 mb-0">
                                                    <?php foreach ($s['features'] as $f): ?>
                                                        <li class="d-flex align-items-center mb-2 fs-14px color-666">
                                                            <i class="fas fa-check-circle color-orange4 me-2"></i>
                                                            <span><?= htmlspecialchars($f); ?></span>
                                                        </li>
                                                    <?php endforeach; ?>
                                                </ul>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </section>

    </main>
    <!--End-Contents-->

<?php
require_once __DIR__ . '/includes/footer.php';
?>
