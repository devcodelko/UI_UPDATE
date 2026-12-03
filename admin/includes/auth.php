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
require_once __DIR__ . '/rbac.php';

// Check if admin is logged in
if (empty($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: login');
    exit;
}

init_current_admin_rbac();
$adminUser = $_SESSION['admin_user'] ?? 'Admin';

/**
 * Filter notifications according to current user's module permissions
 */
function filter_notifications_for_role($notifications) {
    if (!is_array($notifications) || is_super_admin()) {
        return is_array($notifications) ? $notifications : [];
    }
    return array_values(array_filter($notifications, function ($n) {
        $type = $n['type'] ?? 'contact';
        if ($type === 'job') {
            return has_permission('applications', 'view');
        }
        if ($type === 'newsletter') {
            return has_permission('messages', 'view') || has_permission('seo', 'view');
        }
        return has_permission('messages', 'view');
    }));
}

/**
 * Render HTML items for the Admin Topbar Notification Dropdown
 */
function render_admin_notification_items($notifications, $csrfToken) {
    $notifications = filter_notifications_for_role($notifications);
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

/**
 * Render an Active / Inactive switch cell link for admin list tables.
 */
function render_admin_status_toggle($pageUrl, $itemId, $isActive, $canEdit, $locked = false, $actionName = 'toggle', $activeLabel = 'Active', $inactiveLabel = 'Inactive') {
    $stateClass = $isActive ? 'is-active' : 'is-inactive';
    $label = $isActive ? $activeLabel : $inactiveLabel;
    if (!$canEdit || $locked) {
        return '<span class="admin-status-pill is-readonly ' . $stateClass . '">'
            . '<span class="admin-status-dot"></span>'
            . '<span class="admin-status-label">' . htmlspecialchars($label) . '</span>'
            . '</span>';
    }
    $sep = (strpos($pageUrl, '?') !== false) ? '&' : '?';
    $href = $pageUrl . $sep . 'action=' . urlencode($actionName) . '&id=' . urlencode((string)$itemId) . '&csrf=' . urlencode(csrf_token());
    $title = $isActive ? "{$activeLabel} — Click to Turn Off" : "{$inactiveLabel} — Click to Turn On";
    return '<a href="' . htmlspecialchars($href) . '" class="admin-status-toggle ' . $stateClass . '" title="' . htmlspecialchars($title) . '" aria-label="' . htmlspecialchars($label) . '" role="switch" aria-checked="' . ($isActive ? 'true' : 'false') . '" data-active-label="' . htmlspecialchars($activeLabel) . '" data-inactive-label="' . htmlspecialchars($inactiveLabel) . '">'
        . '<span class="admin-status-track"><span class="admin-status-thumb"></span></span>'
        . '</a>';
}

/**
 * Render an icon-only View button that opens the shared Admin Quick View Modal.
 */
function render_admin_view_btn($payload) {
    $json = json_encode($payload, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    return '<button type="button" class="btn btn-sm btn-outline-info admin-quick-view-btn" data-view="' . htmlspecialchars((string)$json, ENT_QUOTES, 'UTF-8') . '" title="View Details" aria-label="View Details">'
        . '<i class="fas fa-eye"></i>'
        . '</button>';
}

/**
 * Detect whether the current request is an AJAX/fetch JSON request.
 */
function is_admin_ajax_request() {
    $xrw = strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '');
    $acc = strtolower($_SERVER['HTTP_ACCEPT'] ?? '');
    return $xrw === 'xmlhttprequest' || strpos($acc, 'application/json') !== false;
}

/**
 * Handle Active/Inactive toggle request (AJAX JSON + standard redirect fallback).
 */
function handle_admin_toggle_request($collection, $module, $id, $redirectUrl, $labelField = 'title', $entityLabel = 'Item') {
    require_permission($module, 'edit');
    verify_csrf();
    $res = toggle_item_active($collection, $id);
    if (!$res) {
        if (is_admin_ajax_request()) {
            header('Content-Type: application/json; charset=utf-8');
            http_response_code(404);
            echo json_encode(['ok' => false, 'error' => "{$entityLabel} not found."]);
            exit;
        }
        set_flash('danger', "{$entityLabel} not found.");
        header('Location: ' . $redirectUrl);
        exit;
    }

    $nameVal = $res['item'][$labelField] ?? ($res['item']['title'] ?? ($res['item']['name'] ?? "#{$id}"));
    $isNowActive = (int)$res['new'] === 1;
    $msg = $isNowActive
        ? "{$entityLabel} activated (Visible on Frontend)"
        : "{$entityLabel} deactivated (Hidden from Frontend)";

    log_activity(
        'STATUS_CHANGE',
        $module,
        $id,
        ($isNowActive ? 'Activated' : 'Deactivated') . ' ' . strtolower($entityLabel) . " '{$nameVal}'",
        ['is_active' => $res['old']],
        ['is_active' => $res['new']]
    );

    if (is_admin_ajax_request()) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'ok'        => true,
            'is_active' => $res['new'],
            'label'     => $isNowActive ? 'Active' : 'Inactive',
            'message'   => $msg
        ]);
        exit;
    }

    set_flash('success', $msg);
    header('Location: ' . $redirectUrl);
    exit;
}
