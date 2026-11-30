<?php
$currentPage = 'home';

require_once __DIR__ . '/includes/db.php';
$home = get_data('home');
$services = get_data('services');
$testimonials = get_data('testimonials');
$blogs = get_data('blogs');

$pageTitle = 'Varion Consulting | Clarity • Alignment • Transformation | AI & Digital Solutions';
$pageDesc = 'Varion Consulting drives enterprise growth through cutting-edge AI, machine learning, cloud infrastructure, cybersecurity, and strategic digital transformation solutions.';
$pageKeywords = 'Varion Consulting, Varion Advisors, Artificial Intelligence, Machine Learning, Cloud Computing, Cyber Security, Software Development, Data Analytics, Digital Transformation, IT Consulting India';

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';

// Hero Section Variables
$heroTypedWords = !empty($home['hero']['typed_words']) ? (array)$home['hero']['typed_words'] : ['Next-Gen', 'Intelligent', 'Modern AI'];
$heroTitleWord = $home['hero']['title_word'] ?? 'IT';
$heroBottomTitle = $home['hero']['bottom_title'] ?? 'AI Solutions';

// Hindi translations map for hero animated heading
$heroWordsHiMap = [
    'Next-Gen' => 'नेक्स्ट-जेन',
    'Intelligent' => 'इंटेलिजेंट',
    'Modern AI' => 'आधुनिक एआई',
    'AI' => 'एआई',
    'Cloud' => 'क्लाउड',
    'Enterprise' => 'एंटरप्राइज'
];
$heroTypedWordsHi = [];
foreach ($heroTypedWords as $w) {
    $heroTypedWordsHi[] = $heroWordsHiMap[$w] ?? $w;
}
$heroTitleWordHi = (strtoupper(trim($heroTitleWord)) === 'IT') ? 'आईटी' : $heroTitleWord;

$isHindiCookie = (!empty($_COOKIE['googtrans']) && strpos($_COOKIE['googtrans'], '/hi') !== false);
$initTypedWord = $isHindiCookie ? ($heroTypedWordsHi[0] ?? 'नेक्स्ट-जेन') : ($heroTypedWords[0] ?? 'Next-Gen');
$initTitleWord = $isHindiCookie ? $heroTitleWordHi : $heroTitleWord;
$heroDesc = $home['hero']['desc'] ?? 'We deliver advanced AI-powered IT solutions that help businesses automate processes, analyze data, and make smarter decisions.';
$heroBtnText = $home['hero']['btn_text'] ?? 'Get Started';
$heroBtnLink = $home['hero']['btn_link'] ?? 'services.php';
$heroBigImg = $home['hero']['big_img'] ?? 'assets/img/thumbs/new-banner-big-img.png';

// About Showcase Section Variables
$aboutSub = $home['about_intro']['subtitle'] ?? 'Unlocking the Power of';
$aboutTitle = $home['about_intro']['title'] ?? 'Technology for Businesses';
$aboutDesc = $home['about_intro']['desc'] ?? 'VAA innovative solutions unleash the potential of technology to drive your business forward, empowering you to achieve your goals with ease.';
$aboutImg1 = $home['about_intro']['img1'] ?? 'assets/img/ab1.jpg';
$aboutImg2 = $home['about_intro']['img2'] ?? 'assets/img/ab2.jpg';
$card1Tag = $home['about_intro']['card1_tag'] ?? 'Ai Solution';
$card1Title = $home['about_intro']['card1_title'] ?? 'Design Tools';
$card1Desc = $home['about_intro']['card1_desc'] ?? 'Creating title for an AI-powered.';
$card2Tag = $home['about_intro']['card2_tag'] ?? 'Ai Solution';
$card2Title = $home['about_intro']['card2_title'] ?? 'Consulting';
$card2Desc = $home['about_intro']['card2_desc'] ?? 'Creating title for an AI-powered.';

// Services Intro Variables
$servicesSub = $home['services_intro']['subtitle'] ?? 'Transform your business with VAA';
$servicesTitle = $home['services_intro']['title'] ?? 'Results-driven technology services';
$servicesDesc = $home['services_intro']['desc'] ?? 'VAA cutting-edge technology services are designed to help your business achieve its goals by delivering innovative solutions that are tailored to your unique needs and drive measurable results.';

$serviceSliderImages = [
    'assets/img/services/service-ai.png',
    'assets/img/services/service-ml.png',
    'assets/img/services/service-cloud.png',
    'assets/img/services/service-blockchain.png',
    'assets/img/services/service-web.png',
    'assets/img/services/service-marketing.png'
];

// Why Choose Us Variables
$whySub = $home['why_choose']['subtitle'] ?? 'Experience you can trust';
$whyTitle = $home['why_choose']['title'] ?? 'VAA provide the best solutions for your business needs!';
$whyDesc = $home['why_choose']['desc'] ?? "VAA team of experts leverages the latest technologies to design and implement custom solutions tailored to each client's unique needs. We offer a range of services that empower businesses to stay ahead of the competition and drive success.";
$whyImg = $home['why_choose']['img'] ?? 'assets/img/05.webp';
$whyCol1 = !empty($home['why_choose']['checklist_col1']) ? (array)$home['why_choose']['checklist_col1'] : [
    'Artificial Intelligence', 'Machine Learning', 'Cloud Computing', 'Data Analytics', 'Blockchain'
];
$whyCol2 = !empty($home['why_choose']['checklist_col2']) ? (array)$home['why_choose']['checklist_col2'] : [
    'App Development', 'Web Development', 'Cybersecurity', 'VR/AR', 'IoT'
];

// Testimonials & Blogs Intro
$testiSub = $home['testimonials_intro']['subtitle'] ?? 'Our Testimonials';
$testiTitle = $home['testimonials_intro']['title'] ?? 'What Clients Say?';

$blogSub = $home['blogs_intro']['subtitle'] ?? 'News And Blogs';
$blogTitle = $home['blogs_intro']['title'] ?? 'Latest News & Trends';
?>

<!-- ====== start header ====== -->
    <section class="new-banner-one position-relative z-1 overflow-hidden">
        <img src="assets/img/header_bg.png" alt="" class="bg">
        <div class="container position-unset">

            <div class="pointer-event-none">
                <div class=" z-1 pointer-event-none">

                    <div
                        class="position-absolute tw-end-0 bottom-0 z-n1 tw-me--14-px tw-mb--40-px banner-big-img-wrap d-sm-flex d-none pointer-event-none">
                        <img src="<?= htmlspecialchars($heroBigImg); ?>" alt="Banner Big Image"
                            class="banner-big-img" data-speed=".9">
                    </div>

                    <div class="max-w-950-px pointer-event-auto">
                        <h2 class="display-1 fw-bold tw-leading-11 splitTextStyleOne">
                            <span class="typed-text-wrapper text-start text-brand-secondary notranslate">
                                <span class="typed-text underline-8-px text-decoration-underline fw-medium"
                                    data-strings='<?= json_encode($heroTypedWords, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>'
                                    data-strings-hi='<?= json_encode($heroTypedWordsHi, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>'><?= htmlspecialchars($initTypedWord); ?></span>
                            </span>
                            <span class="stroke-black hero-it-word notranslate" data-word-en="<?= htmlspecialchars($heroTitleWord); ?>" data-word-hi="<?= htmlspecialchars($heroTitleWordHi); ?>"> <?= htmlspecialchars($initTitleWord); ?></span>
                            <br>
                            <span class="banner-bottom-title stroke-black text-to-right md-text-to-left-none"><?= htmlspecialchars($heroBottomTitle); ?></span>
                        </h2>

                        <div class="tw-pt-15 tw-mt-5 border-right-style">
                            <p class="tw-text-lg max-w-500-px"><?= htmlspecialchars($heroDesc); ?></p>
                        </div>
                        <a href="<?= htmlspecialchars($heroBtnLink); ?>" class="butn bg-orange4 text-white rounded-pill mt-50">
                            <span> <?= htmlspecialchars($heroBtnText); ?> </span>
                        </a>
                    </div>

                </div>
            </div>
        </div>
    </section>
    <!-- ====== end header ====== -->

    <!--Contents-->
    <main>

        <!-- ====== start about ====== -->
        <section class="tc-about-st17">
            <div class="container">
                <div class="row align-items-end">
                    <div class="col-lg-6">
                        <div class="main-img wow fadeInLeft" data-wow-delay="0.2s">
                            <div
                                class="image-double-animation clip-animation overflow-hidden position-relative d-block w-100 h-100">
                                <img src="<?= htmlspecialchars($aboutImg1); ?>" alt="About" data-animate="true"
                                    class="image-double-animation__element w-100 h-100 object-fit-cover clip-animation-img">
                                <img src="<?= htmlspecialchars($aboutImg1); ?>" alt="About"
                                    class="image-double-animation__element w-100 h-100 object-fit-cover clip-animation-img">
                            </div>
                        </div>
                        <div class="ab-cards">
                            <div class="row g-4 align-items-stretch">
                                <div class="col-lg-6 d-flex flex-column">
                                    <div class="item wow fadeInUp h-100 mt-0" data-wow-delay="0.1s">
                                        <div class="tag"> <span class="circle"></span> <span class="txt"> <?= htmlspecialchars($card1Tag); ?>
                                            </span> </div>
                                        <div class="cont mt-30">
                                            <h6 class="fsz-24 text-uppercase"> <?= htmlspecialchars($card1Title); ?> </h6>
                                            <p class="fsz-14 color-666 mt-2"> <?= htmlspecialchars($card1Desc); ?> </p>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-lg-6 d-flex flex-column">
                                    <div class="item wow fadeInUp h-100 mt-0" data-wow-delay="0.2s">
                                        <div class="tag"> <span class="circle"></span> <span class="txt"> <?= htmlspecialchars($card2Tag); ?>
                                            </span> </div>
                                        <div class="cont mt-30">
                                            <h6 class="fsz-24 text-uppercase"> <?= htmlspecialchars($card2Title); ?> </h6>
                                            <p class="fsz-14 color-666 mt-2"> <?= htmlspecialchars($card2Desc); ?> </p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-6">
                        <div class="info col-lg-10 wow fadeInRight" data-wow-delay="0.2s">
                            <div class="section-head style-16">
                                <h6 class="sub-title"> <?= htmlspecialchars($aboutSub); ?></h6>
                                <h2><?= htmlspecialchars($aboutTitle); ?></h2>
                            </div>
                            <div class="text fs-16px color-666">
                                <?php if (strip_tags($aboutDesc) !== $aboutDesc): ?>
                                    <?= $aboutDesc; ?>
                                <?php else: ?>
                                    <?= nl2br(htmlspecialchars($aboutDesc)); ?>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="sub-img wow fadeInUp" data-wow-delay="0.3s">
                            <div
                                class="image-double-animation clip-animation overflow-hidden position-relative d-block w-100 h-100">
                                <img src="<?= htmlspecialchars($aboutImg2); ?>" alt="About" data-animate="true"
                                    class="image-double-animation__element w-100 h-100 object-fit-cover clip-animation-img">
                                <img src="<?= htmlspecialchars($aboutImg2); ?>" alt="About"
                                    class="image-double-animation__element w-100 h-100 object-fit-cover clip-animation-img">
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <img src="assets/img/about_bg.png" alt="" class="dots">
        </section>
        <!-- ====== end about ====== -->

        <!-- ====== start projects / services slider ====== -->
        <section class="projects style-7 section-padding">
            <div class="container">
                <div class="section-head style-16 mb-30 text-center wow fadeInUp" data-wow-delay="0.1s">
                    <h6 class="sub-title m-auto"> <?= htmlspecialchars($servicesSub); ?> </h6>
                    <h2> <?= htmlspecialchars($servicesTitle); ?> </h2>
                    <div class="text fs-16px color-666 max-w-600-px mx-auto"><?= htmlspecialchars($servicesDesc); ?></div>
                </div>
                <div class="services_slider position-relative wow fadeInUp" data-wow-delay="0.2s">
                    <div class="swiper-container">
                        <div class="swiper-wrapper">
                            <?php foreach ($services as $idx => $serv): 
                                $sImg = !empty($serv['image']) ? $serv['image'] : ($serviceSliderImages[$idx % count($serviceSliderImages)]);
                            ?>
                                <div class="swiper-slide">
                                    <div class="service-box project-card style-7 text-center px-4 py-5 style-2 service-slider-card">
                                        <div class="service-card-bg image-double-animation">
                                            <img src="<?= htmlspecialchars($sImg); ?>" alt="<?= htmlspecialchars($serv['title'] ?? ''); ?>"
                                                class="image-double-animation__element w-100 h-100 object-fit-cover">
                                            <img src="<?= htmlspecialchars($sImg); ?>" alt="<?= htmlspecialchars($serv['title'] ?? ''); ?>"
                                                class="image-double-animation__element w-100 h-100 object-fit-cover">
                                        </div>
                                        <div class="service-card-overlay"></div>
                                        <div class="info">
                                            <h4 class="service-card-title"><?= htmlspecialchars($serv['title'] ?? ''); ?></h4>
                                            <p class="service-card-desc op-7 px-3">
                                                <?= htmlspecialchars(mb_strimwidth($serv['short_desc'] ?? ($serv['full_desc'] ?? ''), 0, 180, '...')); ?>
                                            </p>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <div class="swiper-pagination pagination_circle"></div>
                </div>
            </div>
        </section>
        <!-- ====== end projects / services slider ====== -->

        <!-- ====== start choose ====== -->
        <section class="tc-choose-st17 section-padding">
            <div class="container">
                <div class="row custom-row">
                    <div class="col-lg-6 custom-col">
                        <div class="img-style-02 wow fadeInLeft" data-wow-delay="0.2s">
                            <div class="image-double-animation clip-animation overflow-hidden position-relative d-block w-100 h-100"
                                style="min-height: 480px; border-radius: 20px;">
                                <img src="<?= htmlspecialchars($whyImg); ?>" alt="Choose Us" data-animate="true"
                                    class="image-double-animation__element w-100 h-100 object-fit-cover clip-animation-img">
                                <img src="<?= htmlspecialchars($whyImg); ?>" alt="Choose Us"
                                    class="image-double-animation__element w-100 h-100 object-fit-cover clip-animation-img">
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-6 custom-col">
                        <div class="info wow fadeInRight" data-wow-delay="0.2s">
                            <div class="section-head style-16 mb-30">
                                <h6 class="sub-title"> <?= htmlspecialchars($whySub); ?></h6>
                                <h2> <?= htmlspecialchars($whyTitle); ?> </h2>
                            </div>
                            <div class="text">
                                <?= htmlspecialchars($whyDesc); ?>
                            </div>

                            <div class="row pt-20">
                                <div class="col-md-6">
                                    <ul class="check-list">
                                        <?php foreach ($whyCol1 as $item): ?>
                                            <li>
                                                <span class="icon me-3"> <i class="fal fa-check"></i> </span>
                                                <span class="text"> <?= htmlspecialchars($item); ?> </span>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                </div>
                                <div class="col-md-6">
                                    <ul class="check-list">
                                        <?php foreach ($whyCol2 as $item): ?>
                                            <li>
                                                <span class="icon me-3"> <i class="fal fa-check"></i> </span>
                                                <span class="text"> <?= htmlspecialchars($item); ?> </span>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                </div>
                            </div>

                        </div>
                    </div>
                </div>
            </div>
        </section>
        <!-- ====== end choose ====== -->

        <!-- ====== start testimonials ====== -->
        <section class="tc-testimonials-st17">
            <div class="container">
                <div class="title-wrapper mb-5">
                    <div class="row">
                        <div class="col-lg-6">
                            <div class="section-head style-16 wow fadeInLeft" data-wow-delay="0.1s">
                                <h6 class="sub-title"> <?= htmlspecialchars($testiSub); ?> </h6>
                                <h2> <?= htmlspecialchars($testiTitle); ?> </h2>
                            </div>
                        </div>
                        <div class="arrows ms-lg-auto mt-5 mt-lg-0 mb-30 wow fadeInRight" data-wow-delay="0.2s">
                            <div class="swiper-button-prev"></div>
                            <div class="swiper-button-next"></div>
                        </div>
                    </div>
                </div>
                <div class="testi-slider wow fadeInUp" data-wow-delay="0.2s">
                    <div class="swiper-wrapper">
                        <?php foreach ($testimonials as $t): 
                            $content = trim($t['content'] ?? '');
                            $isLong = mb_strlen($content) > 180 || substr_count($content, "\n") >= 4;
                        ?>
                            <div class="swiper-slide">
                                <div class="testi-card">
                                    <div class="card-content-top">
                                        <div class="date fs-16px color-666">
                                            <img src="assets/img/icons/comma.svg" alt="" class="comma me-2">
                                            <span class="txt"> Verified Client </span>
                                        </div>
                                        <div class="main-txt" data-full-text="<?= htmlspecialchars($content); ?>">
                                            "<?= htmlspecialchars($content); ?>"
                                        </div>
                                        <div class="read-more-wrap">
                                            <button type="button" class="btn-read-more-testi <?= $isLong ? '' : 'd-none'; ?>"
                                                    data-name="<?= htmlspecialchars($t['name'] ?? ''); ?>"
                                                    data-role="<?= htmlspecialchars($t['role'] ?? ''); ?>"
                                                    data-avatar="<?= htmlspecialchars($t['avatar'] ?? 'assets/img/testi/1.jpg'); ?>"
                                                    data-rating="<?= (int)($t['rating'] ?? 5); ?>"
                                                    data-content="<?= htmlspecialchars($content); ?>">
                                                Read More <i class="fal fa-arrow-right ms-1"></i>
                                            </button>
                                        </div>
                                    </div>
                                    <div class="user-wrapper">
                                        <div class="avatar">
                                            <img src="<?= htmlspecialchars($t['avatar'] ?? 'assets/img/testi/1.jpg'); ?>" alt="<?= htmlspecialchars($t['name'] ?? ''); ?>">
                                        </div>
                                        <div class="cont">
                                            <h6> <?= htmlspecialchars($t['name'] ?? ''); ?> </h6>
                                            <small> <?= htmlspecialchars($t['role'] ?? ''); ?> </small>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </section>
        <!-- ====== end testimonials ====== -->

        <!-- ====== start blog ====== -->
        <section class="tc-blog-st17">
            <div class="container">
                <div class="section-head style-16 mb-4 text-center wow fadeInUp" data-wow-delay="0.1s">
                    <h6 class="sub-title mx-auto"> <?= htmlspecialchars($blogSub); ?> </h6>
                    <h2> <?= htmlspecialchars($blogTitle); ?> </h2>
                </div>
                <div class="posts">
                    <div class="row g-4 d-flex align-items-stretch">
                        <?php foreach (array_slice($blogs, 0, 3) as $bIdx => $b): ?>
                            <div class="col-lg-4 col-md-6 d-flex">
                                <a href="blog-details?slug=<?= urlencode($b['slug']); ?>" class="post-card wow fadeInUp w-100 d-flex flex-column text-decoration-none" data-wow-delay="<?= 0.1 * ($bIdx + 1); ?>s">
                                    <div class="img">
                                        <div class="image-double-animation clip-animation overflow-hidden position-relative d-block w-100 h-100">
                                            <img src="<?= htmlspecialchars($b['image'] ?? 'assets/img/blog/1.jpg'); ?>" alt="<?= htmlspecialchars($b['title'] ?? ''); ?>" data-animate="true"
                                                class="image-double-animation__element w-100 h-100 clip-animation-img">
                                            <img src="<?= htmlspecialchars($b['image'] ?? 'assets/img/blog/1.jpg'); ?>" alt="<?= htmlspecialchars($b['title'] ?? ''); ?>"
                                                class="image-double-animation__element w-100 h-100 clip-animation-img">
                                        </div>
                                    </div>
                                    <div class="info">
                                        <div class="date-wrapper">
                                            <span class="tag"> <?= htmlspecialchars($b['category'] ?? 'Insights'); ?> </span>
                                            <span class="date"> <?= htmlspecialchars($b['date'] ?? date('M d, Y')); ?> </span>
                                        </div>
                                        <h5 class="title"> <?= htmlspecialchars($b['title'] ?? ''); ?> </h5>
                                    </div>
                                    <div class="tags">
                                        <?php foreach (array_slice($b['tags'] ?? ['Insight'], 0, 2) as $tag): ?>
                                            <span class="tag"> <?= htmlspecialchars($tag); ?> </span>
                                        <?php endforeach; ?>
                                    </div>
                                </a>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <div class="text-center">
                    <a href="blog" class="butn bg-orange4 text-white rounded-pill mt-50"> <span> View more posts </span>
                    </a>
                </div>
            </div>
        </section>
        <!-- ====== end blog ====== -->

    </main>
    <!--End-Contents-->

<?php
require_once __DIR__ . '/includes/footer.php';
?>
