<?php
$currentPage = 'about';

require_once __DIR__ . '/includes/db.php';
$about = get_data('about');
$testimonials = get_data('testimonials');
$services = get_data('services');

$pageTitle = 'About Us | Varion Consulting - Empowering Business Transformation';
$pageDesc = 'Learn about Varion Consulting - empowering business transformation through AI, advanced data analytics, and cloud engineering.';
$pageKeywords = 'About Varion Consulting, Varion Advisors, Management Consulting, Technology Advisory, IT Strategy, Digital Innovation, Enterprise Architecture';

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';

$storyTitle = $about['story']['title'] ?? 'Seamless Data & Intelligence for Better Decisions.';
$storyP1 = $about['story']['p1'] ?? "Transform your business with advanced technology and data analytics from Varion Advisors Analytics (VAA). Make smarter, data-driven decisions through actionable insights, clear business intelligence, and tailored solutions that meet your organization's needs.";
?>

<!--  Start header  -->
    <section class="page-banner">
        <div class="container">
            <div class="content col-lg-7 mx-auto">
                <div class="section-head style-16 text-center">
                    <h6 class="sub-title mx-auto"> <?= htmlspecialchars($about['hero']['subtitle'] ?? 'About Us'); ?> </h6>
                    <h2> <?= htmlspecialchars($about['hero']['title'] ?? 'We are the Varion Advisors!'); ?> </h2>
                    <div class="icon">
                        <img src="assets/img/ab_shap.svg" alt="">
                    </div>
                </div>
            </div>
        </div>
        <img src="assets/img/ch_circs.png" alt="" class="bg">
    </section>
    <!--  End header  -->

    <!--Contents-->
    <main class="">

        <!-- ====== start features ====== -->
        <section class="features style-16">
            <div class="container">
                <div class="row justify-content-between">
                    <div class="col-lg-7 wow fadeInUp slow">
                        <div class="section-head style-17">
                            <h2> <?= htmlspecialchars($storyTitle); ?> </h2>
                        </div>
                        <div class="text color-666 fs-16px mt-15">
                            <?= htmlspecialchars($storyP1); ?>
                        </div>
                        <div class="v-progress-wrapper">
                            <?php 
                            $counters = !empty($about['counters']) ? $about['counters'] : [
                                ['number' => '5257', 'label' => 'Lines of code', 'icon' => 'fal fa-code'],
                                ['number' => '865', 'label' => 'Project Delivered', 'icon' => 'fal fa-rocket'],
                                ['number' => '127', 'label' => 'Satisfied clients', 'icon' => 'fal fa-users'],
                                ['number' => '16', 'label' => 'Awards won', 'icon' => 'fal fa-trophy']
                            ];
                            foreach ($counters as $c): 
                            ?>
                                <div class="v-progress-card">
                                    <div class="v-progress-bar">
                                        <div class="float-txt">
                                            <div class="card-icon">
                                                <i class="<?= htmlspecialchars($c['icon'] ?? 'fal fa-code'); ?>"></i>
                                            </div>
                                            <strong class="num v-counter" data-target="<?= htmlspecialchars($c['number'] ?? '0'); ?>"> <?= htmlspecialchars($c['number'] ?? '0'); ?> </strong>
                                            <span class="txt"> <?= htmlspecialchars($c['label'] ?? ''); ?> </span>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <div class="col-lg-5">
                        <div class="tags" data-tp-throwable-scene="true">
                            <?php
                            $defaultTags = [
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
                            $tagsList = !empty($about['tags']) ? (array)$about['tags'] : $defaultTags;
                            $stickers = [
                                'assets/img/icons/smile-face.png',
                                'assets/img/icons/thr1.png',
                                'assets/img/icons/arrow1.png',
                                'assets/img/icons/traingle.png',
                                'assets/img/icons/orange-circle.png'
                            ];
                            $stkCount = count($stickers);
                            $stkIdx = 0;
                            foreach ($tagsList as $tIdx => $tText):
                                $pillClass = ($tIdx === 0) ? 'bg-black text-white' : (($tIdx % 4 === 1) ? 'light' : '');
                            ?>
                                <div class="item" data-tp-throwable-el="">
                                    <div class="<?= $pillClass; ?>">
                                        <h6> <?= htmlspecialchars($tText); ?> </h6>
                                    </div>
                                </div>
                                <?php if ($tIdx % 2 === 1 && $stkIdx < $stkCount): ?>
                                    <div class="item" data-tp-throwable-el="">
                                        <div class="border-0 bg-transparent">
                                            <img src="<?= $stickers[$stkIdx % $stkCount]; ?>" alt="" class="arrow">
                                        </div>
                                    </div>
                                    <?php $stkIdx++; ?>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
        </section>
        <!-- ====== end features ====== -->

        <!--  Start solutions  -->
        <section class="tc-solutions-st11">
            <div class="container">
                <div class="content-card wow fadeInUp slow">
                    <div class="row align-items-center gx-5">
                        <div class="col-lg-6">
                            <div class="img varion-img-effect">
                                <img src="<?= htmlspecialchars($about['solutions']['image'] ?? 'assets/img/solution-security-data.jpg'); ?>"
                                    alt="Data Bank, Cyber Security &amp; Software Development Solutions">
                            </div>
                        </div>
                        <div class="col-lg-6">
                            <div class="info ps-lg-5 mt-5 mt-lg-0">
                                <ul class="icon-list">
                                    <?php 
                                    $sampleIcons = ['assets/img/icons/sl1.svg', 'assets/img/icons/sl2.svg', 'assets/img/icons/sl3.svg'];
                                    $solutionItems = !empty($about['solutions']['items']) ? $about['solutions']['items'] : [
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
                                    foreach ($solutionItems as $sIdx => $item):
                                    ?>
                                        <li class="item">
                                            <div class="icon">
                                                <img src="<?= $sampleIcons[$sIdx % 3]; ?>" alt="">
                                            </div>
                                            <div class="cont">
                                                <h6><?= htmlspecialchars($item['title'] ?? ''); ?></h6>
                                                <div class="text col-lg-9">
                                                    <?= htmlspecialchars($item['desc'] ?? ''); ?>
                                                </div>
                                            </div>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
        <!--  End solutions  -->

        <!-- ====== start testimonials ====== -->
        <section class="tc-testimonials-st17 about-testi-st17">
            <div class="container">
                <div class="title-wrapper mb-5">
                    <div class="row justify-content-center">
                        <div class="col-lg-12 text-center">
                            <div class="section-head small-title wow fadeInUp" data-wow-delay="0.1s">
                                <span class="sub-badge">
                                    <i class="fal fa-quote-left"></i> Client Testimonials
                                </span>
                                <h2>
                                    Varion Advisors Analytics provides businesses with a
                                    <span class="text-highlight">comprehensive data analytics</span> platform,
                                    utilizing data science to improve processes, achieve goals, and make
                                    <span class="text-highlight">informed decisions</span>.
                                    <span class="head-subtitle">A trusted partner for data-driven enterprise solutions.</span>
                                </h2>
                            </div>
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
                                        <div class="card-head">
                                            <div class="quote-badge">
                                                <i class="fal fa-quote-left"></i>
                                            </div>
                                            <div class="rating-box">
                                                <div class="stars">
                                                    <?php for ($i = 0; $i < (int)($t['rating'] ?? 5); $i++): ?>
                                                        <i class="fas fa-star"></i>
                                                    <?php endfor; ?>
                                                </div>
                                                <span class="date-txt">Verified Client</span>
                                            </div>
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
                                            <h6><?= htmlspecialchars($t['name'] ?? ''); ?></h6>
                                            <small><?= htmlspecialchars($t['role'] ?? ''); ?> <i class="fas fa-check-circle"></i></small>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <div class="arrows ms-lg-auto mt-4 mb-30 wow fadeInRight" data-wow-delay="0.2s">
                    <div class="swiper-button-prev"></div>
                    <div class="swiper-button-next"></div>
                </div>
            </div>
        </section>
        <!-- ====== end testimonials ====== -->

    </main>
    <!--End-Contents-->

<?php
$extraScripts = <<<'SCRIPT'
<script src="assets/js/matter.js"></script>
<script src="assets/js/throwable.js"></script>
<script>
    // Vertical Progress Bars bottom-to-top rising animation
    (function () {
        var wrapper = document.querySelector('.features.style-16 .v-progress-wrapper');
        if (!wrapper) return;

        function triggerAnimation() {
            if (wrapper.classList.contains('is-inview')) return;
            wrapper.classList.add('is-inview');

            var counters = wrapper.querySelectorAll('.v-counter');
            counters.forEach(function (counter) {
                var target = parseInt(counter.getAttribute('data-target') || counter.innerText.trim(), 10);
                if (isNaN(target)) return;
                var duration = 1200;
                var startTime = null;
                function step(timestamp) {
                    if (!startTime) startTime = timestamp;
                    var progress = Math.min((timestamp - startTime) / duration, 1);
                    var easeOutProgress = 1 - Math.pow(1 - progress, 3);
                    var current = Math.floor(easeOutProgress * target);
                    counter.innerText = current;
                    if (progress < 1) {
                        window.requestAnimationFrame(step);
                    } else {
                        counter.innerText = target;
                    }
                }
                window.requestAnimationFrame(step);
            });
        }

        if ('IntersectionObserver' in window) {
            var observer = new IntersectionObserver(function (entries) {
                entries.forEach(function (entry) {
                    if (entry.isIntersecting) {
                        triggerAnimation();
                        observer.unobserve(wrapper);
                    }
                });
            }, { threshold: 0.15 });
            observer.observe(wrapper);
        } else {
            triggerAnimation();
        }

        setTimeout(function () {
            triggerAnimation();
        }, 1200);
    })();
</script>
SCRIPT;

require_once __DIR__ . '/includes/footer.php';
?>
