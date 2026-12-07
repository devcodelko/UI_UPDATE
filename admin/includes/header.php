<?php
/**
 * Varion Consulting - Admin Header & Sidebar Component
 */
require_once __DIR__ . '/auth.php';

if (!isset($pageTitle)) {
    $pageTitle = 'Dashboard';
}
if (!isset($currentMenu)) {
    $currentMenu = 'dashboard';
}

$settings = get_data('settings');
$messages = get_data('messages');
$applications = get_data('applications');

$unreadMessagesCount = count($messages);
$applicationsCount = count($applications);

$adminNotifications = filter_notifications_for_role(get_notifications(20));
$unreadNotifCount = 0;
foreach ($adminNotifications as $an) {
    if (empty($an['is_read'])) {
        $unreadNotifCount++;
    }
}
$unresolvedErrorsCount = get_unresolved_error_logs_count();
$adminCsrfToken = csrf_token();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($pageTitle); ?> | Varion Admin Panel</title>
    <link rel="shortcut icon" href="../assets/img/fav.png" type="image/x-icon">

    <!-- Google Fonts & Bootstrap 5 -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <!-- Summernote Lite CSS (Rich WYSIWYG Editor with Colors, Fonts, Alignment, Tables) -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/summernote@0.8.20/dist/summernote-lite.min.css">

    <!-- Admin CSS -->
    <link rel="stylesheet" href="assets/css/admin.css?v=<?= file_exists(__DIR__ . '/../assets/css/admin.css') ? filemtime(__DIR__ . '/../assets/css/admin.css') : time(); ?>">
</head>

<body>

    <!-- Sidebar Navigation -->
    <aside class="admin-sidebar" id="adminSidebar">
        <!-- 1. Fixed Top Header (Logo) -->
        <div class="admin-sidebar-brand">
            <a href="index">
                <img src="../assets/img/logo_varion.png" alt="Varion Admin">
            </a>
            <button class="btn btn-sm text-white d-lg-none" id="closeSidebarBtn">
                <i class="fas fa-times"></i>
            </button>
        </div>

        <!-- 2. Scrollable Middle Menu -->
        <div class="admin-sidebar-body">
<?php
$pageMgmtVisible = has_permission('home', 'view') || has_permission('about', 'view') || has_permission('services', 'view') || has_permission('projects', 'view') || has_permission('team', 'view') || has_permission('blog', 'view') || has_permission('careers', 'view') || has_permission('testimonials', 'view') || has_permission('privacy_policy', 'view');
$submissionsVisible = has_permission('applications', 'view') || has_permission('messages', 'view');
$adminSectionVisible = has_permission('users', 'view') || has_permission('activity_logs', 'view') || has_permission('error_logs', 'view');
?>
            <ul class="admin-nav">
            <li class="admin-nav-header">Main</li>
            <?php if (has_permission('dashboard', 'view')): ?>
            <li class="admin-nav-item">
                <a href="index" class="admin-nav-link <?= ($currentMenu === 'dashboard') ? 'active' : ''; ?>">
                    <i class="fas fa-chart-pie"></i>
                    <span>Dashboard</span>
                </a>
            </li>
            <?php endif; ?>
            <?php if (has_permission('settings', 'view')): ?>
            <li class="admin-nav-item">
                <a href="settings" class="admin-nav-link <?= ($currentMenu === 'settings') ? 'active' : ''; ?>">
                    <i class="fas fa-sliders-h"></i>
                    <span>General Settings</span>
                </a>
            </li>
            <?php endif; ?>
            <?php if (has_permission('seo', 'view')): ?>
            <li class="admin-nav-item">
                <a href="seo" class="admin-nav-link <?= ($currentMenu === 'seo') ? 'active' : ''; ?>">
                    <i class="fas fa-search"></i>
                    <span>SEO &amp; Meta Tags</span>
                </a>
            </li>
            <?php endif; ?>
            <?php if (has_permission('header_menu', 'view')): ?>
            <li class="admin-nav-item">
                <a href="menu-settings" class="admin-nav-link <?= ($currentMenu === 'menu-settings') ? 'active' : ''; ?>">
                    <i class="fas fa-bars"></i>
                    <span>Menu Setting</span>
                </a>
            </li>
            <?php endif; ?>

            <?php if ($pageMgmtVisible): ?>
            <li class="admin-nav-header">Page Management</li>
            <?php if (has_permission('home', 'view')): ?>
            <li class="admin-nav-item">
                <a href="home" class="admin-nav-link <?= ($currentMenu === 'home') ? 'active' : ''; ?>">
                    <i class="fas fa-home"></i>
                    <span>Home Page</span>
                </a>
            </li>
            <?php endif; ?>
            <?php if (has_permission('about', 'view')): ?>
            <li class="admin-nav-item">
                <a href="about" class="admin-nav-link <?= ($currentMenu === 'about') ? 'active' : ''; ?>">
                    <i class="fas fa-info-circle"></i>
                    <span>About Us</span>
                </a>
            </li>
            <?php endif; ?>
            <?php if (has_permission('services', 'view')): ?>
            <li class="admin-nav-item">
                <a href="services" class="admin-nav-link <?= ($currentMenu === 'services') ? 'active' : ''; ?>">
                    <i class="fas fa-cogs"></i>
                    <span>Services</span>
                </a>
            </li>
            <?php endif; ?>
            <?php if (has_permission('projects', 'view')): ?>
            <li class="admin-nav-item">
                <a href="projects" class="admin-nav-link <?= ($currentMenu === 'projects') ? 'active' : ''; ?>">
                    <i class="fas fa-project-diagram"></i>
                    <span>Projects</span>
                </a>
            </li>
            <?php endif; ?>
            <?php if (has_permission('team', 'view')): ?>
            <li class="admin-nav-item">
                <a href="team" class="admin-nav-link <?= ($currentMenu === 'team') ? 'active' : ''; ?>">
                    <i class="fas fa-users"></i>
                    <span>Team Members</span>
                </a>
            </li>
            <?php endif; ?>
            <?php if (has_permission('blog', 'view')): ?>
            <li class="admin-nav-item">
                <a href="blog" class="admin-nav-link <?= ($currentMenu === 'blog') ? 'active' : ''; ?>">
                    <i class="fas fa-newspaper"></i>
                    <span>Blogs &amp; Insights</span>
                </a>
            </li>
            <?php endif; ?>
            <?php if (has_permission('careers', 'view')): ?>
            <li class="admin-nav-item">
                <a href="careers" class="admin-nav-link <?= ($currentMenu === 'careers') ? 'active' : ''; ?>">
                    <i class="fas fa-briefcase"></i>
                    <span>Careers &amp; Jobs</span>
                </a>
            </li>
            <?php endif; ?>
            <?php if (has_permission('testimonials', 'view')): ?>
            <li class="admin-nav-item">
                <a href="testimonials" class="admin-nav-link <?= ($currentMenu === 'testimonials') ? 'active' : ''; ?>">
                    <i class="fas fa-quote-left"></i>
                    <span>Testimonials</span>
                </a>
            </li>
            <?php endif; ?>
            <?php if (has_permission('privacy_policy', 'view')): ?>
            <li class="admin-nav-item">
                <a href="privacy-policy" class="admin-nav-link <?= ($currentMenu === 'privacy-policy') ? 'active' : ''; ?>">
                    <i class="fas fa-user-shield"></i>
                    <span>Privacy Policy</span>
                </a>
            </li>
            <?php endif; ?>
            <?php endif; ?>

            <?php if ($submissionsVisible): ?>
            <li class="admin-nav-header">Submissions &amp; Inquiries</li>
            <?php if (has_permission('applications', 'view')): ?>
            <li class="admin-nav-item">
                <a href="applications" class="admin-nav-link <?= ($currentMenu === 'applications') ? 'active' : ''; ?>">
                    <i class="fas fa-file-alt"></i>
                    <span>Job Applications</span>
                    <?php if ($applicationsCount > 0): ?>
                        <span class="admin-badge"><?= $applicationsCount; ?></span>
                    <?php endif; ?>
                </a>
            </li>
            <?php endif; ?>
            <?php if (has_permission('messages', 'view')): ?>
            <li class="admin-nav-item">
                <a href="messages" class="admin-nav-link <?= ($currentMenu === 'messages') ? 'active' : ''; ?>">
                    <i class="fas fa-envelope"></i>
                    <span>Contact Inquiries</span>
                    <?php if ($unreadMessagesCount > 0): ?>
                        <span class="admin-badge"><?= $unreadMessagesCount; ?></span>
                    <?php endif; ?>
                </a>
            </li>
            <?php endif; ?>
            <?php endif; ?>

            <?php if ($adminSectionVisible): ?>
            <li class="admin-nav-header">Administration</li>
            <?php if (has_permission('users', 'view')): ?>
            <li class="admin-nav-item">
                <a href="users" class="admin-nav-link <?= ($currentMenu === 'users') ? 'active' : ''; ?>">
                    <i class="fas fa-users-cog"></i>
                    <span>User Management</span>
                </a>
            </li>
            <?php endif; ?>
            <?php if (has_permission('activity_logs', 'view')): ?>
            <li class="admin-nav-item">
                <a href="activity-logs" class="admin-nav-link <?= ($currentMenu === 'activity_logs') ? 'active' : ''; ?>">
                    <i class="fas fa-history"></i>
                    <span>Activity Logs</span>
                </a>
            </li>
            <?php endif; ?>
            <?php if (has_permission('error_logs', 'view')): ?>
            <li class="admin-nav-item">
                <a href="error-logs" class="admin-nav-link <?= ($currentMenu === 'error-logs') ? 'active' : ''; ?>">
                    <i class="fas fa-bug"></i>
                    <span>Error Logs</span>
                    <?php if ($unresolvedErrorsCount > 0): ?>
                        <span class="admin-badge bg-danger"><?= $unresolvedErrorsCount; ?></span>
                    <?php endif; ?>
                </a>
            </li>
            <?php endif; ?>
            <?php endif; ?>

            <li class="admin-nav-header">Account</li>
            <li class="admin-nav-item">
                <a href="profile" class="admin-nav-link <?= ($currentMenu === 'profile') ? 'active' : ''; ?>">
                    <i class="fas fa-user-shield"></i>
                    <span>Admin Profile</span>
                </a>
            </li>
            <li class="admin-nav-item">
                <a href="../" target="_blank" class="admin-nav-link text-info">
                    <i class="fas fa-external-link-alt"></i>
                    <span>View Website</span>
                </a>
            </li>
        </ul>
        </div><!-- /.admin-sidebar-body -->

        <!-- 3. Fixed Bottom Footer (Logout Button) -->
        <div class="admin-sidebar-footer">
            <a href="logout" class="admin-sidebar-logout-btn">
                <i class="fas fa-sign-out-alt"></i>
                <span>Logout</span>
            </a>
        </div>
    </aside>

    <!-- Main Container -->
    <div class="admin-main">
        <!-- Topbar -->
        <header class="admin-topbar">
            <div class="d-flex align-items-center admin-topbar-left">
                <button class="btn btn-outline-secondary btn-sm me-2 me-sm-3 flex-shrink-0 d-lg-none" id="toggleSidebarBtn" aria-label="Toggle Menu">
                    <i class="fas fa-bars"></i>
                </button>
                <h1 class="admin-topbar-title"><?= htmlspecialchars($pageTitle); ?></h1>
            </div>

            <div class="admin-user-menu">
                <!-- Notification Bell Dropdown -->
                <div class="dropdown admin-notif-wrapper" id="adminNotifWrapper" data-csrf="<?= htmlspecialchars($adminCsrfToken); ?>" data-latest-id="<?= htmlspecialchars($adminNotifications[0]['id'] ?? ''); ?>">
                    <button class="btn btn-sm btn-outline-admin admin-notif-bell-btn position-relative <?= $unreadNotifCount > 0 ? 'has-unread' : ''; ?>"
                            type="button"
                            id="adminNotificationBell"
                            data-bs-toggle="dropdown"
                            data-bs-auto-close="outside"
                            aria-expanded="false"
                            title="Notifications">
                        <i class="fas fa-bell"></i>
                        <span class="admin-notif-badge <?= $unreadNotifCount > 0 ? '' : 'd-none'; ?>" id="adminNotifBadge">
                            <?= $unreadNotifCount > 99 ? '99+' : $unreadNotifCount; ?>
                        </span>
                    </button>

                    <div class="dropdown-menu dropdown-menu-end admin-notif-dropdown shadow-lg border-0 p-0" aria-labelledby="adminNotificationBell">
                        <div class="admin-notif-header">
                            <div class="d-flex align-items-center gap-2">
                                <span class="fw-bold text-dark fs-14px">Notifications</span>
                                <span class="badge rounded-pill bg-primary bg-opacity-10 text-primary fw-semibold fs-11px <?= $unreadNotifCount > 0 ? '' : 'd-none'; ?>" id="adminNotifHeaderCount">
                                    <?= $unreadNotifCount; ?> new
                                </span>
                            </div>
                            <div class="d-flex align-items-center gap-2">
                                <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none fs-12px fw-semibold text-primary <?= $unreadNotifCount > 0 ? '' : 'd-none'; ?>" id="adminNotifMarkAllBtn" title="Mark all as read">
                                    <i class="fas fa-check-double me-1"></i>Mark all read
                                </button>
                                <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none fs-12px text-muted <?= !empty($adminNotifications) ? '' : 'd-none'; ?>" id="adminNotifClearBtn" title="Clear all notifications">
                                    Clear
                                </button>
                            </div>
                        </div>

                        <div class="admin-notif-list" id="adminNotifList">
                            <?= render_admin_notification_items($adminNotifications, $adminCsrfToken); ?>
                        </div>

                        <div class="admin-notif-footer">
                            <a href="messages" class="admin-notif-footer-link">
                                <i class="fas fa-envelope me-1"></i> Inquiries
                            </a>
                            <span class="text-muted opacity-50">|</span>
                            <a href="applications" class="admin-notif-footer-link">
                                <i class="fas fa-briefcase me-1"></i> Job Applications
                            </a>
                        </div>
                    </div>
                </div>

                <a href="../" target="_blank" class="btn btn-sm btn-outline-admin d-none d-md-inline-flex align-items-center gap-2">
                    <i class="fas fa-globe"></i>
                    <span>Visit Site</span>
                </a>
                <?php
                $topbarUsername = is_array($_SESSION['admin_user'] ?? null) ? ($_SESSION['admin_user']['username'] ?? 'Admin') : ($_SESSION['admin_user'] ?? 'Admin');
                $topbarRoleLabel = get_role_label(current_admin_role());
                $topbarRoleCls = get_role_badge_class(current_admin_role());
                ?>
                <div class="dropdown">
                    <button class="btn btn-sm btn-outline-admin dropdown-toggle d-flex align-items-center gap-2 admin-user-btn" type="button" data-bs-toggle="dropdown">
                        <i class="fas fa-user-circle text-primary fs-5 flex-shrink-0"></i>
                        <span class="admin-user-name"><?= htmlspecialchars($topbarUsername); ?></span>
                        <span class="badge rounded-pill <?= $topbarRoleCls; ?> fs-10px d-none d-sm-inline-flex"><?= htmlspecialchars($topbarRoleLabel); ?></span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0">
                        <li class="px-3 py-2 border-bottom d-sm-none">
                            <div class="fw-bold text-dark fs-13px"><?= htmlspecialchars($topbarUsername); ?></div>
                            <span class="badge rounded-pill <?= $topbarRoleCls; ?> fs-10px mt-1"><?= htmlspecialchars($topbarRoleLabel); ?></span>
                        </li>
                        <li><a class="dropdown-item py-2" href="profile"><i class="fas fa-user-cog me-2 text-muted"></i> Profile &amp; Password</a></li>
                        <?php if (has_permission('settings', 'view')): ?>
                            <li><a class="dropdown-item py-2" href="settings"><i class="fas fa-cog me-2 text-muted"></i> Site Settings</a></li>
                        <?php endif; ?>
                        <?php if (has_permission('users', 'view')): ?>
                            <li><a class="dropdown-item py-2" href="users"><i class="fas fa-users-cog me-2 text-muted"></i> User Management</a></li>
                        <?php endif; ?>
                        <?php if (has_permission('activity_logs', 'view')): ?>
                            <li><a class="dropdown-item py-2" href="activity-logs"><i class="fas fa-history me-2 text-muted"></i> Activity Logs</a></li>
                        <?php endif; ?>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item py-2 text-danger" href="logout"><i class="fas fa-sign-out-alt me-2"></i> Logout</a></li>
                    </ul>
                </div>
            </div>
        </header>

        <!-- Main Content -->
        <main class="admin-content">
            <?php
            $flash = get_flash();
            if ($flash):
            ?>
                <div id="varionFlashData" data-type="<?= htmlspecialchars($flash['type']); ?>" data-message="<?= htmlspecialchars($flash['message']); ?>" style="display:none;"></div>
                <div class="alert alert-<?= htmlspecialchars($flash['type']); ?> alert-dismissible fade show shadow-sm border-0 d-flex align-items-center mb-4" role="alert" style="border-radius: 10px;">
                    <i class="fas fa-<?= $flash['type'] === 'success' ? 'check-circle text-success' : 'exclamation-circle text-danger'; ?> me-3 fs-4"></i>
                    <div class="fw-500 fs-14px"><?= htmlspecialchars($flash['message']); ?></div>
                    <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>
