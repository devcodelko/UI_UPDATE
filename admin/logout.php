<?php
/**
 * Varion Consulting - Admin Logout
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once dirname(__DIR__) . '/includes/db.php';

if (!empty($_SESSION['admin_logged_in'])) {
    log_activity(
        'LOGOUT',
        'auth',
        $_SESSION['admin_user_id'] ?? null,
        "User '" . ($_SESSION['admin_user'] ?? 'admin') . "' logged out of Admin Panel",
        null,
        ['username' => $_SESSION['admin_user'] ?? 'admin', 'role' => $_SESSION['admin_role'] ?? 'super_admin']
    );
}

$_SESSION = [];
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}
session_destroy();

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

set_flash('info', 'You have been safely logged out.');
header('Location: login');
exit;
