<?php
/**
 * Varion Consulting / Varion Advisors
 * Global Footer & Scripts Component
 */
if (!isset($settings)) {
    require_once __DIR__ . '/db.php';
    $settings = get_data('settings');
}
$siteLogo = $settings['logo'] ?? 'assets/img/logo_varion.png';
$sitePhone = $settings['phone'] ?? '+91 92364 54882';
$sitePhoneRaw = $settings['phone_raw'] ?? '+919236454882';
$siteEmail = $settings['email'] ?? 'info@varionadvisors.com';
$regAddress = $settings['registered_address'] ?? "2101, Farukh Umer Bhai Marg,\nMumbai – 440001";
$corpAddress = $settings['corporate_address'] ?? "7th Floor, Summit Building, Vibhuti Khand, Gomti Nagar, Lucknow- 226010";
$workingHours = $settings['working_hours'] ?? "Mon - Sat: 09:30 AM - 06:00 PM";
$closedDays = $settings['closed_days'] ?? "Sat(2nd & 4th) & Sun: Closed";
$social = $settings['social'] ?? [];
?>
    <!-- ====== start footer ====== -->
    <footer class="tc-footer-st17 position-relative">
        <div class="container position-relative">
            <!-- Background World Map Watermark matching reference design -->
            <div class="foot-watermark-map d-none d-lg-block" style="position: absolute; top: 10px; right: 8%; width: 520px; opacity: 0.08; pointer-events: none; z-index: 0;">
                <img src="assets/img/careers/map.png" alt="" class="w-100">
            </div>

            <div class="row gx-4 gy-5 justify-content-between position-relative" style="z-index: 1;">
                <!-- Column 1: Brand & Overview -->
                <div class="col-lg-4 col-md-6">
                    <div class="foot-info pe-lg-4">
                        <a href="./" class="foot-logo d-inline-block mb-3">
                            <img src="<?= htmlspecialchars($siteLogo); ?>" alt="Varion Advisors Analytics" class="logo" style="max-width: 185px;">
                        </a>
                        <p class="fs-14px color-666 lh-6 mb-3">
                            Transform your daily business outputs to the next level through sharp insightful technology and data analytics support provided by Varion Advisors Analytics (VAA).
                        </p>
                        <p class="fs-14px color-666 lh-6 mb-0">
                            Make critical business decisions optimally with rational interpretations of data which lay the foundation of solution-oriented business intelligence inputs.
                        </p>
                    </div>
                </div>

                <!-- Column 2: Registered & Corporate Address -->
                <div class="col-lg-3 col-md-6">
                    <div class="foot-address-group">
                        <h6 class="foot-title fs-16px fw-bold text-dark mb-3">Registered Address</h6>
                        <div class="d-flex align-items-start mb-4">
                            <span class="icon me-2 text-muted fs-18px mt-1"><i class="fal fa-map-marker-alt"></i></span>
                            <span class="fs-14px color-666 lh-5">
                                <?= nl2br(htmlspecialchars($regAddress)); ?>
                            </span>
                        </div>

                        <h6 class="foot-title fs-16px fw-bold text-dark mb-3">Corporate Address</h6>
                        <div class="d-flex align-items-start">
                            <span class="icon me-2 text-muted fs-18px mt-1"><i class="fal fa-building"></i></span>
                            <span class="fs-14px color-666 lh-5">
                                <?= nl2br(htmlspecialchars($corpAddress)); ?>
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Column 3: Contact US -->
                <div class="col-lg-3 col-md-6">
                    <div class="foot-contact-group">
                        <h6 class="foot-title fs-16px fw-bold text-dark mb-3">Contact US</h6>
                        <div class="d-flex align-items-center mb-3">
                            <span class="icon me-2 text-muted fs-17px"><i class="fal fa-envelope"></i></span>
                            <a href="mailto:<?= htmlspecialchars($siteEmail); ?>" class="fs-14px color-666 text-hover-primary"><?= htmlspecialchars($siteEmail); ?></a>
                        </div>
                        <div class="d-flex align-items-center mb-3">
                            <span class="icon me-2 text-muted fs-17px"><i class="fal fa-phone-alt"></i></span>
                            <a href="tel:<?= htmlspecialchars($sitePhoneRaw); ?>" class="fs-14px color-666 text-hover-primary"><?= htmlspecialchars($sitePhone); ?></a>
                        </div>
                        <div class="d-flex align-items-start">
                            <span class="icon me-2 text-muted fs-17px mt-1"><i class="fal fa-clock"></i></span>
                            <div class="fs-14px color-666 lh-5">
                                <div><?= htmlspecialchars($workingHours); ?></div>
                                <div class="color-999 fs-13px mt-1"><?= htmlspecialchars($closedDays); ?></div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Column 4: Quick Links -->
                <div class="col-lg-2 col-md-6">
                    <div class="links-group">
                        <h6 class="foot-title fs-16px fw-bold text-dark mb-3">Quick Links</h6>
                        <ul class="list-unstyled mb-0">
                            <li class="mb-2"><a href="about" class="fs-14px color-666 text-hover-primary">About</a></li>
                            <li class="mb-2"><a href="services" class="fs-14px color-666 text-hover-primary">Service</a></li>
                            <li class="mb-2"><a href="blog" class="fs-14px color-666 text-hover-primary">Blog</a></li>
                            <li class="mb-2"><a href="careers" class="fs-14px color-666 text-hover-primary">Careers</a></li>
                            <li class="mb-2"><a href="privacy-policy" class="fs-14px color-666 text-hover-primary">Privacy Policy</a></li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>

        <!-- Bottom Copyright & Social Icons -->
        <div class="foot mt-50">
            <div class="container">
                <div class="row align-items-center">
                    <div class="col-lg-6 col-md-7 text-center text-md-start">
                        <small class="fs-14px color-666">
                            All Rights Reserved by Varion Advisors Analytics (VAA)
                        </small>
                    </div>
                    <div class="col-lg-6 col-md-5 text-center text-md-end mt-3 mt-md-0">
                        <div class="foot-social-links">
                            <?php if (!empty($social['linkedin'])): ?>
                                <a href="<?= htmlspecialchars($social['linkedin']); ?>" target="_blank" class="social-circle-link" title="LinkedIn" aria-label="LinkedIn"><i class="fab fa-linkedin-in"></i></a>
                            <?php endif; ?>
                            <?php if (!empty($social['twitter'])): ?>
                                <a href="<?= htmlspecialchars($social['twitter']); ?>" target="_blank" class="social-circle-link" title="Twitter" aria-label="Twitter"><i class="fab fa-twitter"></i></a>
                            <?php endif; ?>
                            <?php if (!empty($social['youtube'])): ?>
                                <a href="<?= htmlspecialchars($social['youtube']); ?>" target="_blank" class="social-circle-link" title="YouTube" aria-label="YouTube"><i class="fab fa-youtube"></i></a>
                            <?php endif; ?>
                            <?php if (!empty($social['instagram'])): ?>
                                <a href="<?= htmlspecialchars($social['instagram']); ?>" target="_blank" class="social-circle-link" title="Instagram" aria-label="Instagram"><i class="fab fa-instagram"></i></a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </footer>
    <!-- ====== end footer ====== -->

    <!-- ====== start to top button ====== -->
    <a href="#" class="to_top bg-gray rounded-circle icon-40 d-inline-flex align-items-center justify-content-center">
        <i class="fal fa-chevron-up fs-6 text-dark"></i>
    </a>
    <!-- ====== end to top button ====== -->

    <!-- ====== Testimonial Full Review Modal ====== -->
    <div class="modal fade" id="testimonialModal" tabindex="-1" aria-labelledby="testimonialModalLabel" aria-hidden="true" style="z-index: 10500;">
        <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 20px; overflow: hidden;">
                <div class="modal-header border-bottom-0 pb-0 pt-4 px-4 px-md-5 d-flex align-items-center justify-content-between">
                    <div class="d-flex align-items-center gap-2 flex-wrap">
                        <span class="badge px-3 py-2 rounded-pill fw-semibold" style="background: rgba(242, 101, 34, 0.12); color: #f26522; font-size: 13px;">
                            <i class="fas fa-certificate me-1"></i> Verified Client Review
                        </span>
                        <div class="modal-testi-stars fs-13px d-flex gap-1 ms-2" id="modalTestiStars">
                            <i class="fas fa-star text-warning"></i>
                            <i class="fas fa-star text-warning"></i>
                            <i class="fas fa-star text-warning"></i>
                            <i class="fas fa-star text-warning"></i>
                            <i class="fas fa-star text-warning"></i>
                        </div>
                    </div>
                    <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body px-4 px-md-5 py-4">
                    <div class="position-relative p-4 rounded-4 mb-4" style="background: #f8fafc; border: 1px solid #e2e8f0;">
                        <i class="fas fa-quote-left position-absolute text-muted opacity-25" style="font-size: 42px; top: 15px; left: 15px; pointer-events: none;"></i>
                        <div class="position-relative" style="z-index: 1;">
                            <p class="modal-testi-quote fs-16px color-333 lh-lg mb-0 fst-italic" id="modalTestiQuote" style="white-space: pre-line;">
                                <!-- Full quote injected by JS -->
                            </p>
                        </div>
                    </div>

                    <div class="d-flex align-items-center gap-3 pt-2">
                        <div class="avatar rounded-circle overflow-hidden flex-shrink-0" style="width: 56px; height: 56px; border: 2px solid #f26522;">
                            <img id="modalTestiAvatar" src="assets/img/testi/1.jpg" alt="" class="w-100 h-100" style="object-fit: cover;">
                        </div>
                        <div>
                            <h5 class="fw-bold text-dark mb-1" id="modalTestiName">Client Name</h5>
                            <p class="text-muted fs-14px mb-0" id="modalTestiRole">Client Designation</p>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-top-0 pt-0 pb-4 px-4 px-md-5">
                    <button type="button" class="btn px-4 py-2 rounded-pill fw-semibold text-white shadow-sm" style="background: #f26522; font-size: 14px;" data-bs-dismiss="modal">
                        Close
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- ====== Team Member Full Biography Modal ====== -->
    <div class="modal fade" id="teamMemberModal" tabindex="-1" aria-labelledby="teamMemberModalLabel" aria-hidden="true" style="z-index: 10500;">
        <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 20px; overflow: hidden;">
                <div class="modal-header border-bottom-0 pb-0 pt-4 px-4 px-md-5 d-flex align-items-center justify-content-between">
                    <div class="d-flex align-items-center gap-2 flex-wrap">
                        <span class="badge px-3 py-2 rounded-pill fw-semibold" style="background: rgba(37, 99, 235, 0.12); color: #2563eb; font-size: 13px;">
                            <i class="fas fa-user-tie me-1"></i> Team Profile
                        </span>
                    </div>
                    <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body px-4 px-md-5 py-4">
                    <!-- Member Header Profile -->
                    <div class="d-flex align-items-center gap-3 p-3 rounded-4 mb-4" style="background: #f8fafc; border: 1px solid #e2e8f0;">
                        <div class="avatar rounded-circle overflow-hidden flex-shrink-0" style="width: 72px; height: 72px; border: 3px solid #2563eb; background: #fff;">
                            <img id="modalTeamPhoto" src="assets/img/team/member-5.jpg" alt="" class="w-100 h-100" style="object-fit: cover;">
                        </div>
                        <div class="flex-grow-1">
                            <h4 class="fw-bold text-dark mb-1" id="modalTeamName">Member Name</h4>
                            <div class="fw-semibold text-primary fs-14px mb-1" id="modalTeamRole">Designation / Role</div>
                            <div class="d-flex align-items-center gap-2 flex-wrap mt-2">
                                <span class="badge bg-white text-secondary border px-2 py-1 fs-12px" id="modalTeamSkill">Skill / Domain</span>
                                <div class="d-inline-flex align-items-center gap-2 ms-auto" id="modalTeamLinks">
                                    <a href="#" id="modalTeamLinkedin" target="_blank" class="btn btn-sm btn-outline-primary rounded-circle d-flex align-items-center justify-content-center" style="width: 32px; height: 32px;" title="LinkedIn"><i class="fab fa-linkedin-in"></i></a>
                                    <a href="#" id="modalTeamEmail" class="btn btn-sm btn-outline-secondary rounded-circle d-flex align-items-center justify-content-center" style="width: 32px; height: 32px;" title="Email"><i class="fal fa-envelope"></i></a>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Bio Section -->
                    <div class="position-relative">
                        <h6 class="fw-bold text-dark mb-2"><i class="fas fa-file-alt text-muted me-2"></i> About &amp; Professional Background</h6>
                        <div class="p-4 rounded-4" style="background: #ffffff; border: 1px solid #e2e8f0;">
                            <p class="modal-team-bio fs-15px color-333 lh-lg mb-0" id="modalTeamBio" style="white-space: pre-line;">
                                <!-- Full bio injected by JS -->
                            </p>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-top-0 pt-0 pb-4 px-4 px-md-5">
                    <button type="button" class="btn px-4 py-2 rounded-pill fw-semibold text-white shadow-sm" style="background: #f26522; font-size: 14px;" data-bs-dismiss="modal">
                        Close
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- ====== core scripts ====== -->
    <script src="assets/js/jquery-3.0.0.min.js"></script>
    <script src="assets/js/jquery-migrate-3.0.0.min.js"></script>
    <script src="assets/js/bootstrap.bundle.min.js"></script>
    <script src="assets/js/wow.min.js"></script>
    <script src="assets/js/swiper.min.js"></script>
    <script src="assets/js/jquery.waypoints.min.js"></script>
    <script src="assets/js/jquery.counterup.js"></script>
    <script src="assets/js/scrollIt.min.js"></script>
    <script src="assets/js/gsap.min.js"></script>
    <script src="assets/js/gsap-plugin.js"></script>
    <script src="assets/js/typed.min.js"></script>
    <script src="assets/js/lenis.min.js"></script>
    <script src="assets/js/main.js?v=<?= file_exists(__DIR__ . '/../assets/js/main.js') ? filemtime(__DIR__ . '/../assets/js/main.js') : time(); ?>"></script>

    <?php if (isset($extraScripts)) echo $extraScripts; ?>

    <!-- ====== Google Translate Engine for Multilingual Support (English / Hindi) ====== -->
    <div id="google_translate_element" class="notranslate" style="position: absolute; left: -9999px; top: -9999px; width: 1px; height: 1px; overflow: hidden; opacity: 0; pointer-events: none;"></div>
    <script type="text/javascript">
        function googleTranslateElementInit() {
            if (window.google && window.google.translate) {
                new window.google.translate.TranslateElement({
                    pageLanguage: 'en',
                    includedLanguages: 'en,hi',
                    autoDisplay: false
                }, 'google_translate_element');
            }
        }
    </script>
    <script type="text/javascript" src="https://translate.google.com/translate_a/element.js?cb=googleTranslateElementInit"></script>
</body>

</html>
