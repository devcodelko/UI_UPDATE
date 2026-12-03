<?php
/**
 * Varion Consulting / Varion Advisors
 * Global Header Component
 */
require_once __DIR__ . '/db.php';
$settings = get_data('settings');
$headerSeo = get_page_seo($currentPage ?? 'home');

if (!isset($pageTitle) || trim((string)$pageTitle) === '') {
    $pageTitle = !empty($headerSeo['meta_title'])
        ? $headerSeo['meta_title']
        : ($settings['seo']['meta_title'] ?? 'Varion Consulting | Clarity • Alignment • Transformation | AI & Digital Solutions');
}
if (!isset($pageDesc) || trim((string)$pageDesc) === '') {
    $pageDesc = !empty($headerSeo['meta_desc'])
        ? $headerSeo['meta_desc']
        : ($settings['seo']['meta_desc'] ?? 'Varion Consulting drives enterprise growth through cutting-edge AI, machine learning, cloud infrastructure, cybersecurity, and strategic digital transformation solutions.');
}
if (!isset($pageKeywords) || trim((string)$pageKeywords) === '') {
    $pageKeywords = !empty($headerSeo['meta_keywords'])
        ? $headerSeo['meta_keywords']
        : ($settings['seo']['meta_keywords'] ?? 'Varion Consulting, Varion Advisors, Artificial Intelligence, Machine Learning, Cloud Computing, Cyber Security, Software Development, Data Analytics, Digital Transformation, IT Consulting India');
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <!-- Metas -->
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1" />
    <meta name="keywords" content="<?= htmlspecialchars($pageKeywords); ?>" />
    <meta name="description" content="<?= htmlspecialchars($pageDesc); ?>" />
    <meta name="author" content="Varion Advisors Analytics" />

    <!-- Title  -->
    <title><?= htmlspecialchars($pageTitle); ?></title>

    <!-- Favicon -->
    <link rel="shortcut icon" href="<?= htmlspecialchars($settings['favicon'] ?? 'assets/img/fav.png'); ?>" title="Favicon" sizes="16x16" />

    <!-- ====== bootstrap icons ====== -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-icons/1.10.5/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <!-- ====== bootstrap 5 ====== -->
    <link rel="stylesheet" href="assets/css/bootstrap.min.css">

    <!-- ====== font family ====== -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@100;200;300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Rajdhani:wght@500;600;700&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="assets/css/all.min.css" />
    <link rel="stylesheet" href="assets/css/animate.css" />
    <link rel="stylesheet" href="assets/css/swiper.min.css" />

    <!-- ====== global style ====== -->
    <link rel="stylesheet" href="assets/css/style.css?v=<?= file_exists(__DIR__ . '/../assets/css/style.css') ? filemtime(__DIR__ . '/../assets/css/style.css') : time(); ?>" />

    <!-- ====== Google Translate Top Banner Permanent Suppression ====== -->
    <style>
        html, body {
            top: 0px !important;
            position: static !important;
            margin-top: 0px !important;
        }
        iframe.goog-te-banner-frame,
        iframe.goog-te-banner-frame.skiptranslate,
        iframe[class*="goog-te-banner"],
        iframe[class*="VIpgJd"],
        iframe[id*=":1.container"],
        iframe[id*=":2.container"],
        iframe[id*=":3.container"],
        iframe[id*="goog-te"],
        .goog-te-banner-frame,
        .goog-te-banner,
        .skiptranslate iframe,
        .VIpgJd-ZVi9od-aZ2wEe-wOHMyf,
        .VIpgJd-ZVi9od-ORHb-OEVmcd {
            display: none !important;
            visibility: hidden !important;
            height: 0px !important;
            width: 0px !important;
            max-height: 0px !important;
            opacity: 0 !important;
            pointer-events: none !important;
            border: none !important;
            position: absolute !important;
            top: -9999px !important;
            left: -9999px !important;
            z-index: -99999 !important;
        }
        #goog-gt-tt,
        div[id^="goog-gt-"],
        .goog-te-balloon-frame,
        .goog-tooltip,
        .goog-tooltip:hover,
        .VIpgJd-yAWNEb-hvhgNd,
        .VIpgJd-yAWNEb-L7lbkb {
            display: none !important;
            visibility: hidden !important;
            opacity: 0 !important;
            pointer-events: none !important;
        }
        .goog-text-highlight,
        font.goog-text-highlight,
        .VIpgJd-yAWNEb-VIpgJd-fmcmS-sn54Q,
        [class*="VIpgJd-yAWNEb-VIpgJd-fmcmS"],
        font[class*="VIpgJd"],
        font[style*="vertical-align"] {
            background-color: transparent !important;
            background: transparent !important;
            box-shadow: none !important;
            -webkit-box-shadow: none !important;
            border: none !important;
            outline: none !important;
        }
        #google_translate_element {
            position: absolute !important;
            left: -9999px !important;
            top: -9999px !important;
            width: 1px !important;
            height: 1px !important;
            overflow: hidden !important;
            opacity: 0 !important;
            pointer-events: none !important;
        }
    </style>

    <?php if (isset($extraHead)) echo $extraHead; ?>
</head>

<body>
