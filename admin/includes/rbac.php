<?php
/**
 * Varion Consulting - Role-Based Access Control (RBAC) & Granular Permissions
 * Roles: super_admin, hr, seo
 * Permissions per module: view, create, edit, delete
 */

function get_admin_roles() {
    return [
        'super_admin' => 'Super Admin',
        'hr'          => 'HR',
        'seo'         => 'SEO'
    ];
}

function get_role_label($role) {
    $roles = get_admin_roles();
    return $roles[$role] ?? ucwords(str_replace('_', ' ', (string)$role));
}

function get_role_badge_class($role) {
    switch ($role) {
        case 'super_admin':
            return 'bg-primary text-white';
        case 'hr':
            return 'bg-success bg-opacity-10 text-success border border-success border-opacity-25';
        case 'seo':
            return 'bg-info bg-opacity-10 text-info border border-info border-opacity-25';
        default:
            return 'bg-secondary bg-opacity-10 text-secondary border';
    }
}

/**
 * All controllable admin modules and supported actions
 */
function get_admin_modules() {
    return [
        'dashboard'      => ['label' => 'Dashboard Overview', 'group' => 'Main', 'actions' => ['view']],
        'settings'       => ['label' => 'General Settings', 'group' => 'Main', 'actions' => ['view', 'edit']],
        'seo'            => ['label' => 'SEO Settings', 'group' => 'Main', 'actions' => ['view', 'create', 'edit', 'delete']],
        'custom_pages'   => ['label' => 'Dynamic Pages', 'group' => 'Main', 'actions' => ['view', 'create', 'edit', 'delete']],
        'header_menu'    => ['label' => 'Header Menu Management', 'group' => 'Main', 'actions' => ['view', 'create', 'edit', 'delete']],
        'home'           => ['label' => 'Home Page', 'group' => 'Page Management', 'actions' => ['view', 'edit']],
        'about'          => ['label' => 'About Us', 'group' => 'Page Management', 'actions' => ['view', 'edit']],
        'services'       => ['label' => 'Services', 'group' => 'Page Management', 'actions' => ['view', 'create', 'edit', 'delete']],
        'projects'       => ['label' => 'Projects', 'group' => 'Page Management', 'actions' => ['view', 'create', 'edit', 'delete']],
        'team'           => ['label' => 'Team Members', 'group' => 'Page Management', 'actions' => ['view', 'create', 'edit', 'delete']],
        'blog'           => ['label' => 'Blog Management', 'group' => 'Page Management', 'actions' => ['view', 'create', 'edit', 'delete']],
        'careers'        => ['label' => 'Careers & Jobs', 'group' => 'Page Management', 'actions' => ['view', 'create', 'edit', 'delete']],
        'testimonials'   => ['label' => 'Testimonials', 'group' => 'Page Management', 'actions' => ['view', 'create', 'edit', 'delete']],
        'privacy_policy' => ['label' => 'Privacy Policy', 'group' => 'Page Management', 'actions' => ['view', 'edit']],
        'applications'   => ['label' => 'Job Applications', 'group' => 'Submissions & Inquiries', 'actions' => ['view', 'create', 'edit', 'delete']],
        'messages'       => ['label' => 'Contact Inquiries', 'group' => 'Submissions & Inquiries', 'actions' => ['view', 'delete']],
        'users'          => ['label' => 'User Management', 'group' => 'Administration', 'actions' => ['view', 'create', 'edit', 'delete']],
        'activity_logs'  => ['label' => 'Activity Logs', 'group' => 'Administration', 'actions' => ['view', 'delete']],
        'error_logs'     => ['label' => 'Error Logs', 'group' => 'Administration', 'actions' => ['view', 'edit', 'delete']]
    ];
}

/**
 * Default permission matrix for each role
 */
function get_role_default_permissions($role) {
    $modules = get_admin_modules();
    $matrix = [];

    foreach ($modules as $modKey => $meta) {
        if ($role === 'super_admin') {
            $matrix[$modKey] = ['view' => 1, 'create' => 1, 'edit' => 1, 'delete' => 1];
        } else {
            $matrix[$modKey] = ['view' => 0, 'create' => 0, 'edit' => 0, 'delete' => 0];
        }
    }

    if ($role === 'hr') {
        $matrix['dashboard']    = ['view' => 1, 'create' => 0, 'edit' => 0, 'delete' => 0];
        $matrix['careers']      = ['view' => 1, 'create' => 1, 'edit' => 1, 'delete' => 1];
        $matrix['applications'] = ['view' => 1, 'create' => 1, 'edit' => 1, 'delete' => 1];
    } elseif ($role === 'seo') {
        $matrix['dashboard'] = ['view' => 1, 'create' => 0, 'edit' => 0, 'delete' => 0];
        $matrix['seo']       = ['view' => 1, 'create' => 1, 'edit' => 1, 'delete' => 1];
        $matrix['blog']      = ['view' => 1, 'create' => 1, 'edit' => 1, 'delete' => 1];
    }

    return $matrix;
}

/**
 * Normalize submitted permission matrix array cleanly
 */
function normalize_permissions_matrix($rawPerms, $role = 'hr') {
    $modules = get_admin_modules();
    if ($role === 'super_admin') {
        return get_role_default_permissions('super_admin');
    }

    $normalized = [];
    foreach ($modules as $modKey => $meta) {
        $normalized[$modKey] = [
            'view'   => !empty($rawPerms[$modKey]['view']) ? 1 : 0,
            'create' => !empty($rawPerms[$modKey]['create']) ? 1 : 0,
            'edit'   => !empty($rawPerms[$modKey]['edit']) ? 1 : 0,
            'delete' => !empty($rawPerms[$modKey]['delete']) ? 1 : 0,
        ];
    }
    return $normalized;
}

/**
 * Resolve effective permissions for a user row (role defaults if permissions is empty/null, else individual matrix)
 */
function resolve_user_permissions($userRow) {
    $role = $userRow['role'] ?? 'super_admin';
    if ($role === 'super_admin') {
        return get_role_default_permissions('super_admin');
    }

    $raw = $userRow['permissions'] ?? null;
    if (is_string($raw) && $raw !== '') {
        $raw = json_decode($raw, true);
    }

    if (is_array($raw) && !empty($raw)) {
        return normalize_permissions_matrix($raw, $role);
    }

    return get_role_default_permissions($role);
}

/**
 * Initialize live current user context & permissions from DB/JSON
 */
function init_current_admin_rbac() {
    $uid = $_SESSION['admin_user_id'] ?? null;
    $uname = $_SESSION['admin_user'] ?? null;
    if (is_array($uname)) {
        $uname = $uname['username'] ?? null;
    }

    $userRow = null;
    if ($uid) {
        $userRow = get_admin_user_by_id($uid);
    }
    if (!$userRow && $uname) {
        $userRow = get_admin_user_by_username($uname);
    }

    if ($userRow) {
        // Immediately enforce active status on live requests
        if (isset($userRow['is_active']) && (int)$userRow['is_active'] === 0) {
            $_SESSION = [];
            if (session_status() === PHP_SESSION_ACTIVE) {
                @session_destroy();
            }
            @session_start();
            set_flash('danger', 'Your account has been deactivated. Please contact Super Admin.');
            header('Location: login');
            exit;
        }

        $_SESSION['admin_user_id'] = (int)($userRow['id'] ?? 1);
        $_SESSION['admin_user']    = $userRow['username'] ?? 'admin';
        $_SESSION['admin_name']    = !empty($userRow['full_name']) ? $userRow['full_name'] : ($userRow['username'] ?? 'Admin');
        $_SESSION['admin_email']   = $userRow['email'] ?? 'admin@varionadvisors.com';
        $_SESSION['admin_role']    = $userRow['role'] ?? 'super_admin';

        $GLOBALS['CURRENT_ADMIN_USER']  = $userRow;
        $GLOBALS['CURRENT_ADMIN_ROLE']  = $_SESSION['admin_role'];
        $GLOBALS['CURRENT_ADMIN_PERMS'] = resolve_user_permissions($userRow);
    } else {
        // Legacy fallback if session exists without DB record
        $role = $_SESSION['admin_role'] ?? 'super_admin';
        $GLOBALS['CURRENT_ADMIN_USER']  = ['id' => 1, 'username' => $uname ?: 'admin', 'role' => $role, 'is_active' => 1];
        $GLOBALS['CURRENT_ADMIN_ROLE']  = $role;
        $GLOBALS['CURRENT_ADMIN_PERMS'] = get_role_default_permissions($role);
    }
}

function current_admin_role() {
    return $GLOBALS['CURRENT_ADMIN_ROLE'] ?? ($_SESSION['admin_role'] ?? 'super_admin');
}

function is_super_admin() {
    return current_admin_role() === 'super_admin';
}

function has_permission($module, $action = 'view') {
    if (is_super_admin()) {
        return true;
    }
    $perms = $GLOBALS['CURRENT_ADMIN_PERMS'] ?? [];
    return !empty($perms[$module][$action]);
}

function has_any_module_permission($module) {
    foreach (['view', 'create', 'edit', 'delete'] as $act) {
        if (has_permission($module, $act)) {
            return true;
        }
    }
    return false;
}

/**
 * Strict PHP Backend Enforcement Gate (returns HTTP 403 Forbidden if unauthorized)
 */
function require_permission($module, $action = 'view') {
    if (has_permission($module, $action)) {
        return true;
    }

    log_activity(
        'ACCESS_DENIED',
        $module,
        $_REQUEST['id'] ?? null,
        "Unauthorized attempt to '{$action}' on module '{$module}'",
        null,
        ['request_uri' => $_SERVER['REQUEST_URI'] ?? '', 'method' => $_SERVER['REQUEST_METHOD'] ?? 'GET']
    );

    $isAjax = !empty($_REQUEST['ajax'])
        || (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')
        || (isset($_SERVER['HTTP_ACCEPT']) && stripos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false);

    http_response_code(403);

    if ($isAjax) {
        header('Content-Type: application/json');
        echo json_encode([
            'success' => false,
            'message' => "Access denied: You do not have '{$action}' permission for {$module}."
        ]);
        exit;
    }

    $GLOBALS['pageTitle'] = 'Access Denied (403)';
    $GLOBALS['currentMenu'] = '';
    $modules = get_admin_modules();
    $modLabel = $modules[$module]['label'] ?? ucfirst($module);

    require __DIR__ . '/header.php';
    ?>
    <div class="row">
        <div class="col-lg-7 mx-auto my-4">
            <div class="admin-card border-danger border-opacity-25">
                <div class="admin-card-body text-center py-5 px-4">
                    <div class="rounded-circle bg-danger bg-opacity-10 text-danger d-inline-flex align-items-center justify-content-center mb-3" style="width: 72px; height: 72px;">
                        <i class="fas fa-lock fa-2x"></i>
                    </div>
                    <h2 class="h4 fw-bold text-dark mb-2">403 &mdash; Access Denied</h2>
                    <p class="text-muted mb-4">
                        You do not have <strong><?= htmlspecialchars(ucfirst($action)); ?></strong> permission for
                        <strong><?= htmlspecialchars($modLabel); ?></strong>.
                        Please contact a Super Admin if you need access.
                    </p>
                    <a href="index" class="btn btn-primary-admin px-4">
                        <i class="fas fa-arrow-left me-2"></i> Return to Dashboard
                    </a>
                </div>
            </div>
        </div>
    </div>
    <?php
    require __DIR__ . '/footer.php';
    exit;
}
