<?php
/**
 * Varion Consulting / Varion Advisors
 * Navigation Bar & Offcanvas Mobile Drawer Component
 */
if (!isset($currentPage)) {
    $currentPage = 'home';
}
if (!isset($settings)) {
    require_once __DIR__ . '/db.php';
    $settings = get_data('settings');
}
$siteLogo = $settings['logo'] ?? 'assets/img/logo_varion.png';
$sitePhone = $settings['phone'] ?? '+91 92364 54882';
$sitePhoneRaw = $settings['phone_raw'] ?? '+919236454882';
$siteEmail = $settings['email'] ?? 'info@varionadvisors.com';
?>
    <!-- ====== start navbar ====== -->
    <nav class="navbar navbar-expand-lg style-17 position-absolute w-100">
        <div class="container container-custom">
            <a class="navbar-brand" href="./">
                <img src="<?= htmlspecialchars($siteLogo); ?>" alt="Varion Consulting">
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse"
                data-bs-target="#navbarSupportedContent" aria-controls="navbarSupportedContent" aria-expanded="false"
                aria-label="Toggle navigation">
                <span class="toggler-bar"></span>
                <span class="toggler-bar"></span>
                <span class="toggler-bar"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarSupportedContent">
                <div class="offcanvas-nav-header d-lg-none">
                    <a href="./" class="offcanvas-logo">
                        <img src="<?= htmlspecialchars($siteLogo); ?>" alt="Varion Consulting">
                    </a>
                    <button type="button" class="offcanvas-close-btn" aria-label="Close">
                        <i class="fal fa-times"></i>
                    </button>
                </div>
                <?php if (false): ?>
                <!-- Dynamic Header Menu (commented out - using static menu below)
                <ul class="navbar-nav m-auto mb-2 mb-lg-0">
                    <?php
                    $dynamicHeaderMenu = function_exists('get_header_menu_items') ? get_header_menu_items(true) : [];
                    foreach ($dynamicHeaderMenu as $menuItem):
                        $mType = $menuItem['link_type'] ?? 'custom';
                        $mPageKey = $menuItem['page_key'] ?? '';
                        $mUrl = $menuItem['url'] ?? './';
                        $mLabel = $menuItem['label'] ?? '';
                        $isMenuCurrent = false;
                        if ($mType === 'system') {
                            if ($mPageKey === 'home') {
                                $isMenuCurrent = ($currentPage === 'home');
                            } elseif ($mPageKey === 'blog') {
                                $isMenuCurrent = ($currentPage === 'blog' || $currentPage === 'blog-details');
                            } elseif ($mPageKey === 'careers') {
                                $isMenuCurrent = ($currentPage === 'careers' || $currentPage === 'career-details');
                            } else {
                                $isMenuCurrent = ($currentPage === $mPageKey);
                            }
                        } elseif ($mType === 'page') {
                            $isMenuCurrent = ($currentPage === 'custom-' . $mUrl);
                        }
                        $targetAttr = !empty($menuItem['open_new_tab']) ? ' target="_blank" rel="noopener noreferrer"' : '';
                    ?>
                    <li class="nav-item">
                        <a class="nav-link <?= $isMenuCurrent ? 'active' : ''; ?>" href="<?= htmlspecialchars($mUrl); ?>"<?= $targetAttr; ?>><?= htmlspecialchars($mLabel); ?></a>
                    </li>
                    <?php endforeach; ?>
                </ul>
                -->
                <?php endif; ?>
                <ul class="navbar-nav m-auto mb-2 mb-lg-0">
                    <li class="nav-item">
                        <a class="nav-link <?= ($currentPage === 'home') ? 'active' : ''; ?>" href="./">Home</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= ($currentPage === 'about') ? 'active' : ''; ?>" href="about">About</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= ($currentPage === 'services') ? 'active' : ''; ?>" href="services">Service</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= ($currentPage === 'projects') ? 'active' : ''; ?>" href="project">Projects</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= ($currentPage === 'team') ? 'active' : ''; ?>" href="team">Team</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= ($currentPage === 'blog' || $currentPage === 'blog-details') ? 'active' : ''; ?>" href="blog">Blog</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= ($currentPage === 'careers' || $currentPage === 'career-details') ? 'active' : ''; ?>" href="careers">Careers</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= ($currentPage === 'contact') ? 'active' : ''; ?>" href="contact">Contact Us</a>
                    </li>
                </ul>
                <div class="nav-side">
                    <?php
                        $activeSiteLang = 'en';
                        if (!empty($_COOKIE['googtrans']) && strpos($_COOKIE['googtrans'], '/hi') !== false) {
                            $activeSiteLang = 'hi';
                        }
                    ?>
                    <div class="lang-toggle-container notranslate">
                        <button type="button" class="lang-btn <?= ($activeSiteLang === 'en') ? 'active' : ''; ?>" data-lang="en" onclick="toggleLanguage('en', true)">English</button>
                        <button type="button" class="lang-btn <?= ($activeSiteLang === 'hi') ? 'active' : ''; ?>" data-lang="hi" onclick="toggleLanguage('hi', true)">हिन्दी</button>
                    </div>
                </div>
                <div class="offcanvas-footer-contact d-lg-none mt-2">
                    <div class="mb-1"><i class="fal fa-phone-alt me-1 color-orange4"></i> <a href="tel:<?= htmlspecialchars($sitePhoneRaw); ?>"><?= htmlspecialchars($sitePhone); ?></a></div>
                    <div><i class="fal fa-envelope me-1 color-orange4"></i> <a href="mailto:<?= htmlspecialchars($siteEmail); ?>"><?= htmlspecialchars($siteEmail); ?></a></div>
                </div>
            </div>
        </div>
    </nav>
    <!-- ====== end navbar ====== -->
