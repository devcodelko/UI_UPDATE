<?php
/**
 * Varion Consulting - Admin Auth Guard
 */
if (!ob_get_level()) {
    ob_start();
}

if (session_status() === PHP_SESSION_NONE) {
    @ini_set('session.cookie_httponly', 1);
    @ini_set('session.use_only_cookies', 1);
    if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
        @ini_set('session.cookie_secure', 1);
    }
    @session_start();
}

require_once dirname(dirname(__DIR__)) . '/includes/db.php';

// Check if admin is logged in
if (empty($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: login');
    exit;
}

$adminUser = $_SESSION['admin_user'] ?? 'Admin';

/**
 * Render HTML items for the Admin Topbar Notification Dropdown
 */
function render_admin_notification_items($notifications, $csrfToken) {
    if (empty($notifications)) {
        return '<div class="admin-notif-empty text-center py-4 px-3">'
            . '<div class="admin-notif-empty-icon mb-2"><i class="far fa-bell-slash"></i></div>'
            . '<div class="fw-semibold text-dark fs-13px">All caught up!</div>'
            . '<div class="text-muted fs-12px">Contact inquiries, newsletter signups &amp; job applications will appear here.</div>'
            . '</div>';
    }

    $typeMeta = [
        'contact' => ['icon' => 'fas fa-envelope', 'cls' => 'notif-type-contact', 'badge' => 'Contact'],
        'newsletter' => ['icon' => 'fas fa-paper-plane', 'cls' => 'notif-type-newsletter', 'badge' => 'Newsletter'],
        'job' => ['icon' => 'fas fa-briefcase', 'cls' => 'notif-type-job', 'badge' => 'Job App']
    ];

    $html = '';
    foreach ($notifications as $n) {
        $type = $n['type'] ?? 'contact';
        $meta = $typeMeta[$type] ?? $typeMeta['contact'];
        $isUnread = empty($n['is_read']);
        $id = $n['id'] ?? '';
        $link = $n['link'] ?? 'index';
        $url = 'notifications?action=read&id=' . urlencode($id) . '&redirect=' . urlencode($link) . '&csrf_token=' . urlencode($csrfToken);
        $timeLabel = function_exists('format_notification_time') ? format_notification_time($n) : ($n['created_at'] ?? '');

        $html .= '<a href="' . htmlspecialchars($url) . '" class="admin-notif-item ' . ($isUnread ? 'is-unread' : '') . '" data-notif-id="' . htmlspecialchars($id) . '">'
            . '<div class="admin-notif-icon ' . $meta['cls'] . '">'
            . '<i class="' . $meta['icon'] . '"></i>'
            . '</div>'
            . '<div class="admin-notif-content">'
            . '<div class="d-flex align-items-center justify-content-between gap-2 mb-1">'
            . '<span class="admin-notif-item-title">' . htmlspecialchars($n['title'] ?? 'Notification') . '</span>'
            . '<span class="admin-notif-time">' . htmlspecialchars($timeLabel) . '</span>'
            . '</div>'
            . '<div class="admin-notif-item-desc">' . htmlspecialchars($n['message'] ?? '') . '</div>'
            . '</div>'
            . ($isUnread ? '<span class="admin-notif-dot" title="Unread"></span>' : '')
            . '</a>';
    }
    return $html;
}

/**
 * Shared SVG dummy image placeholder URI for Admin create/empty image previews
 */
function admin_dummy_image_uri($variant = 'image') {
    if ($variant === 'avatar') {
        return "data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='120' height='120' viewBox='0 0 120 120'%3E%3Crect width='120' height='120' rx='12' fill='%23f1f5f9'/%3E%3Ccircle cx='60' cy='46' r='18' fill='%23cbd5e1'/%3E%3Cpath d='M28 98c0-18 14-30 32-30s32 12 32 30' fill='%23cbd5e1'/%3E%3C/svg%3E";
    }
    return "data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='120' height='120' viewBox='0 0 120 120'%3E%3Crect width='120' height='120' rx='12' fill='%23f1f5f9'/%3E%3Cpath d='M28 84l22-26 17 19 13-15 16 22H28z' fill='%23cbd5e1'/%3E%3Ccircle cx='44' cy='44' r='8' fill='%23cbd5e1'/%3E%3C/svg%3E";
}
