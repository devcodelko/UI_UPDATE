<?php
/**
 * Admin Notification Endpoint (Read, Mark All Read, Clear All, Live Fetch)
 */
require_once __DIR__ . '/includes/auth.php';

$action = $_REQUEST['action'] ?? 'fetch';
$isAjax = !empty($_REQUEST['ajax']) || (isset($_SERVER['HTTP_ACCEPT']) && stripos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false);

$allowedRedirects = ['index', 'messages', 'applications', 'careers', 'blog', 'settings'];

if ($action === 'read') {
    verify_csrf();
    if (!is_super_admin() && !has_permission('applications', 'view') && !has_permission('messages', 'view') && !has_permission('seo', 'view')) {
        require_permission('messages', 'view');
    }
    $id = trim($_REQUEST['id'] ?? '');
    mark_notification_read($id);

    $redirect = trim($_REQUEST['redirect'] ?? 'index');
    if (!in_array($redirect, $allowedRedirects, true)) {
        $redirect = 'index';
    }

    if ($isAjax) {
        header('Content-Type: application/json');
        echo json_encode([
            'success' => true,
            'unread_count' => get_unread_notifications_count(),
            'redirect' => $redirect
        ]);
        exit;
    }

    header('Location: ' . $redirect);
    exit;
}

if ($action === 'mark_all_read') {
    verify_csrf();
    if (!is_super_admin() && !has_permission('applications', 'view') && !has_permission('messages', 'view')) {
        require_permission('messages', 'edit');
    }
    mark_all_notifications_read();

    if ($isAjax) {
        $notifications = get_notifications(20);
        header('Content-Type: application/json');
        echo json_encode([
            'success' => true,
            'unread_count' => 0,
            'html' => render_admin_notification_items($notifications, csrf_token())
        ]);
        exit;
    }

    header('Location: ' . ($_SERVER['HTTP_REFERER'] ?? 'index'));
    exit;
}

if ($action === 'clear_all') {
    if (!is_super_admin()) {
        require_permission('messages', 'delete');
    }
    verify_csrf();
    clear_all_notifications();

    if ($isAjax) {
        header('Content-Type: application/json');
        echo json_encode([
            'success' => true,
            'unread_count' => 0,
            'html' => render_admin_notification_items([], csrf_token())
        ]);
        exit;
    }

    header('Location: ' . ($_SERVER['HTTP_REFERER'] ?? 'index'));
    exit;
}

// Default: return live notifications state for polling
$notifications = filter_notifications_for_role(get_notifications(20));
$unreadCount = 0;
foreach ($notifications as $nItem) {
    if (empty($nItem['is_read'])) {
        $unreadCount++;
    }
}
$latest = !empty($notifications) ? $notifications[0] : null;

header('Content-Type: application/json');
echo json_encode([
    'success' => true,
    'unread_count' => $unreadCount,
    'latest_id' => $latest['id'] ?? null,
    'latest_title' => $latest['title'] ?? '',
    'latest_message' => $latest['message'] ?? '',
    'latest_is_read' => !empty($latest['is_read']),
    'html' => render_admin_notification_items($notifications, csrf_token())
]);
exit;
