<?php
require_once __DIR__ . '/includes/auth.php';

$action = $_GET['action'] ?? 'list';
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($action === 'create') {
    require_permission('users', 'create');
} elseif ($action === 'edit' || $action === 'toggle') {
    require_permission('users', 'edit');
} elseif ($action === 'delete') {
    require_permission('users', 'delete');
} else {
    require_permission('users', 'view');
}

$roles = get_admin_roles();
$modules = get_admin_modules();

// Handle POST Actions (Create, Update, Reset Password)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $postAction = $_POST['post_action'] ?? 'save_user';

    // 1. Reset Password Modal Handler
    if ($postAction === 'reset_password') {
        require_permission('users', 'edit');
        $targetId = (int)($_POST['user_id'] ?? 0);
        $newPass = trim($_POST['new_password'] ?? '');
        $confirmPass = trim($_POST['confirm_password'] ?? '');
        $targetUser = get_admin_user_by_id($targetId);

        if ($targetUser && !is_super_admin() && (($targetUser['role'] ?? '') === 'super_admin' || $targetId === (int)($_SESSION['admin_user_id'] ?? 0))) {
            log_activity('ACCESS_DENIED', 'users', $targetId, 'Non-Super Admin attempted unauthorized password reset on protected account');
            http_response_code(403);
            die('Access denied: Only Super Admin can reset passwords for Super Admin accounts or own elevated account.');
        }

        if (!$targetUser) {
            set_flash('danger', 'Target user not found.');
        } elseif (strlen($newPass) < 5) {
            set_flash('danger', 'New password must be at least 5 characters long.');
        } elseif ($newPass !== $confirmPass) {
            set_flash('danger', 'Passwords do not match.');
        } else {
            $oldSnapshot = ['username' => $targetUser['username'], 'role' => $targetUser['role']];
            $targetUser['password_hash'] = password_hash($newPass, PASSWORD_DEFAULT);
            save_admin_user($targetUser);
            log_activity(
                'PASSWORD_RESET',
                'users',
                $targetId,
                "Reset password for user '{$targetUser['username']}'",
                $oldSnapshot,
                ['username' => $targetUser['username'], 'password_reset' => true]
            );
            set_flash('success', "Password has been reset for '{$targetUser['username']}'.");
        }
        header('Location: users');
        exit;
    }

    // 2. Create / Update User & Individual Permissions
    $editId = !empty($_POST['id']) ? (int)$_POST['id'] : 0;
    if ($editId > 0) {
        require_permission('users', 'edit');
    } else {
        require_permission('users', 'create');
    }

    $fullName = trim($_POST['full_name'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $role = trim($_POST['role'] ?? 'hr');
    if (!isset($roles[$role])) {
        $role = 'hr';
    }
    $isActive = isset($_POST['is_active']) ? 1 : 0;
    $password = trim($_POST['password'] ?? '');
    $postedPerms = $_POST['perms'] ?? [];

    $oldUser = $editId > 0 ? get_admin_user_by_id($editId) : null;

    if (empty($username) || empty($email)) {
        set_flash('danger', 'Username and Email are required.');
        header('Location: users' . ($editId > 0 ? "?action=edit&id={$editId}" : '?action=create'));
        exit;
    }

    if (!preg_match('/^[A-Za-z0-9_.-]{3,50}$/', $username)) {
        set_flash('danger', 'Username must be 3-50 characters using letters, numbers, dots, underscores, or hyphens.');
        header('Location: users' . ($editId > 0 ? "?action=edit&id={$editId}" : '?action=create'));
        exit;
    }

    // Check duplicate username
    $existingByUsername = get_admin_user_by_username($username);
    if ($existingByUsername && (int)($existingByUsername['id'] ?? 0) !== $editId) {
        set_flash('danger', "Username '{$username}' already exists.");
        header('Location: users' . ($editId > 0 ? "?action=edit&id={$editId}" : '?action=create'));
        exit;
    }

    // Guard against privilege escalation, primary super_admin (#1) changes, self-lockout, or losing last active Super Admin
    $currentUid = (int)($_SESSION['admin_user_id'] ?? 0);
    if (!is_super_admin() && ($role === 'super_admin' || ($oldUser && ($oldUser['role'] ?? '') === 'super_admin') || ($editId > 0 && $editId === $currentUid))) {
        log_activity('ACCESS_DENIED', 'users', $editId ?: null, 'Non-Super Admin attempted privilege escalation or protected Super Admin modification');
        http_response_code(403);
        die('Access denied: Privilege escalation and modifying Super Admin accounts are strictly prohibited.');
    }

    if ($editId === 1) {
        $role = 'super_admin';
        $isActive = 1;
    } elseif ($editId === $currentUid && $isActive === 0) {
        set_flash('danger', 'You cannot deactivate your own currently logged-in account.');
        header("Location: users?action=edit&id={$editId}");
        exit;
    } elseif ($editId === $currentUid && is_super_admin() && $role !== 'super_admin') {
        set_flash('danger', 'Super Admin cannot demote their own currently active role.');
        header("Location: users?action=edit&id={$editId}");
        exit;
    } elseif ($oldUser && ($oldUser['role'] ?? '') === 'super_admin' && (!isset($oldUser['is_active']) || (int)$oldUser['is_active'] === 1)) {
        if (($role !== 'super_admin' || $isActive === 0) && count_active_super_admins($editId) === 0) {
            set_flash('danger', 'Cannot deactivate or demote the last active Super Admin.');
            header("Location: users?action=edit&id={$editId}");
            exit;
        }
    }

    if ($editId === 0 && strlen($password) < 5) {
        set_flash('danger', 'Initial password must be at least 5 characters long.');
        header('Location: users?action=create');
        exit;
    }

    if ($editId > 0 && $password !== '' && strlen($password) < 5) {
        set_flash('danger', 'New password must be at least 5 characters long.');
        header("Location: users?action=edit&id={$editId}");
        exit;
    }

    $normalizedPerms = normalize_permissions_matrix($postedPerms, $role);

    $payload = [
        'id' => $editId > 0 ? $editId : null,
        'full_name' => $fullName !== '' ? $fullName : $username,
        'username' => $username,
        'email' => $email,
        'role' => $role,
        'is_active' => $isActive,
        'permissions' => $normalizedPerms
    ];

    if ($password !== '') {
        $payload['password_hash'] = password_hash($password, PASSWORD_DEFAULT);
    } elseif ($oldUser) {
        $payload['password_hash'] = $oldUser['password_hash'] ?? '';
    }

    $saved = save_admin_user($payload);
    $savedId = $saved['id'] ?? $editId;

    if ($editId > 0) {
        log_activity(
            'UPDATE',
            'users',
            $savedId,
            "Updated user '{$username}' (" . get_role_label($role) . ")",
            $oldUser,
            $saved
        );
        set_flash('success', "User '{$username}' updated successfully!");
    } else {
        log_activity(
            'CREATE',
            'users',
            $savedId,
            "Created new user '{$username}' (" . get_role_label($role) . ")",
            null,
            $saved
        );
        set_flash('success', "New user '{$username}' created successfully!");
    }

    header('Location: users');
    exit;
}

// Handle Toggle Active Status
if ($action === 'toggle' && $id > 0) {
    verify_csrf();
    $targetUser = get_admin_user_by_id($id);
    $currentUid = (int)($_SESSION['admin_user_id'] ?? 0);

    $errMsg = '';
    $okMsg = '';
    $updatedStatus = null;

    if (!$targetUser) {
        $errMsg = 'User not found.';
    } elseif (!is_super_admin() && (($targetUser['role'] ?? '') === 'super_admin' || $id === $currentUid)) {
        log_activity('ACCESS_DENIED', 'users', $id, 'Non-Super Admin attempted unauthorized status toggle');
        if (is_admin_ajax_request()) {
            header('Content-Type: application/json; charset=utf-8');
            http_response_code(403);
            echo json_encode(['ok' => false, 'error' => 'Access denied: Cannot modify Super Admin or own status.']);
            exit;
        }
        http_response_code(403);
        die('Access denied: Cannot modify Super Admin or own status.');
    } elseif ($id === 1 || $id === $currentUid) {
        $errMsg = 'Primary Super Admin and your currently active account cannot be deactivated.';
    } elseif (($targetUser['role'] ?? '') === 'super_admin' && (!isset($targetUser['is_active']) || (int)$targetUser['is_active'] === 1) && count_active_super_admins($id) === 0) {
        $errMsg = 'Cannot deactivate the last active Super Admin.';
    } else {
        $oldStatus = !empty($targetUser['is_active']) ? 1 : 0;
        $newStatus = $oldStatus === 1 ? 0 : 1;
        $targetUser['is_active'] = $newStatus;
        save_admin_user($targetUser);
        $statusLabel = $newStatus === 1 ? 'Activated' : 'Deactivated';
        log_activity(
            'STATUS_CHANGE',
            'users',
            $id,
            "{$statusLabel} user '{$targetUser['username']}'",
            ['is_active' => $oldStatus],
            ['is_active' => $newStatus]
        );
        $okMsg = "User '{$targetUser['username']}' has been {$statusLabel}.";
        $updatedStatus = $newStatus;
    }

    if (is_admin_ajax_request()) {
        header('Content-Type: application/json; charset=utf-8');
        if ($errMsg !== '') {
            http_response_code(400);
            echo json_encode(['ok' => false, 'error' => $errMsg]);
        } else {
            echo json_encode([
                'ok'        => true,
                'is_active' => $updatedStatus,
                'label'     => $updatedStatus === 1 ? 'Active' : 'Inactive',
                'message'   => $okMsg
            ]);
        }
        exit;
    }

    set_flash($errMsg !== '' ? 'danger' : 'success', $errMsg !== '' ? $errMsg : $okMsg);
    header('Location: users');
    exit;
}

// Handle Delete User
if ($action === 'delete' && $id > 0) {
    verify_csrf();
    $targetUser = get_admin_user_by_id($id);
    $currentUid = (int)($_SESSION['admin_user_id'] ?? 0);

    if (!$targetUser) {
        set_flash('danger', 'User not found.');
    } elseif (!is_super_admin() && (($targetUser['role'] ?? '') === 'super_admin' || $id === $currentUid)) {
        log_activity('ACCESS_DENIED', 'users', $id, 'Non-Super Admin attempted unauthorized user deletion');
        http_response_code(403);
        die('Access denied: Cannot delete Super Admin or own account.');
    } elseif ($id === 1 || $id === $currentUid) {
        set_flash('danger', 'Cannot delete the primary Super Admin or your own currently logged-in account.');
    } elseif (($targetUser['role'] ?? '') === 'super_admin' && (!isset($targetUser['is_active']) || (int)$targetUser['is_active'] === 1) && count_active_super_admins($id) === 0) {
        set_flash('danger', 'Cannot delete the last active Super Admin.');
    } else {
        delete_admin_user($id);
        log_activity(
            'DELETE',
            'users',
            $id,
            "Deleted user '{$targetUser['username']}'",
            $targetUser,
            null
        );
        set_flash('success', "User '{$targetUser['username']}' has been deleted.");
    }
    header('Location: users');
    exit;
}

$editUser = ($action === 'edit' && $id > 0) ? get_admin_user_by_id($id) : null;
$allUsers = get_all_admin_users();

// Prepare role default templates for JS role switching
$roleDefaultTemplates = [
    'super_admin' => get_role_default_permissions('super_admin'),
    'hr'          => get_role_default_permissions('hr'),
    'seo'         => get_role_default_permissions('seo')
];

$pageTitle = 'User & Permission Management';
$currentMenu = 'users';
require_once __DIR__ . '/includes/header.php';
?>

<?php if ($action === 'create' || ($action === 'edit' && $editUser)):
    $formRole = $editUser['role'] ?? 'hr';
    $formPerms = $editUser ? resolve_user_permissions($editUser) : get_role_default_permissions($formRole);
    $isPrimarySuper = ($editUser && (int)($editUser['id'] ?? 0) === 1);
?>
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
        <div>
            <h2 class="h4 fw-bold mb-1 text-dark">
                <?= $editUser ? ('Edit User: ' . htmlspecialchars($editUser['username'])) : 'Create New Admin User'; ?>
            </h2>
            <p class="text-muted mb-0 fs-14px">Assign role and fine-grained module permissions (View, Create, Edit, Delete).</p>
        </div>
        <a href="users" class="btn btn-outline-admin">
            <i class="fas fa-arrow-left me-1"></i> Back to Users
        </a>
    </div>

    <form method="POST" action="users" autocomplete="off">
        <input type="hidden" name="csrf_token" value="<?= csrf_token(); ?>">
        <input type="hidden" name="post_action" value="save_user">
        <?php if ($editUser): ?>
            <input type="hidden" name="id" value="<?= (int)$editUser['id']; ?>">
        <?php endif; ?>

        <div class="row g-4">
            <!-- Left: User Account Details -->
            <div class="col-lg-5">
                <div class="admin-card h-100 mb-0">
                    <div class="admin-card-header">
                        <h3 class="admin-card-title"><i class="fas fa-user-cog text-primary me-2"></i> Account Details</h3>
                    </div>
                    <div class="admin-card-body">
                        <div class="mb-3">
                            <label class="form-label">Full Name <span class="text-danger">*</span></label>
                            <input type="text" name="full_name" class="form-control" value="<?= htmlspecialchars($editUser['full_name'] ?? ''); ?>" placeholder="e.g. Priya Sharma" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Username <span class="text-danger">*</span></label>
                            <input type="text" name="username" class="form-control" value="<?= htmlspecialchars($editUser['username'] ?? ''); ?>" placeholder="e.g. priya_hr" pattern="[A-Za-z0-9_.\-]{3,50}" required>
                            <small class="text-muted fs-12px">3-50 characters, letters/numbers/underscore/dot.</small>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Email Address <span class="text-danger">*</span></label>
                            <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($editUser['email'] ?? ''); ?>" placeholder="user@varionadvisors.com" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Assigned Role <span class="text-danger">*</span></label>
                            <?php if ($isPrimarySuper): ?>
                                <input type="hidden" name="role" value="super_admin">
                                <input type="text" class="form-control bg-light" value="Super Admin (Primary Protected)" disabled>
                            <?php else: ?>
                                <select name="role" id="userRoleSelect" class="form-select" required>
                                    <?php foreach ($roles as $rk => $rl): ?>
                                        <option value="<?= htmlspecialchars($rk); ?>" <?= $formRole === $rk ? 'selected' : ''; ?>>
                                            <?= htmlspecialchars($rl); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <div class="d-flex justify-content-between align-items-center mt-2">
                                    <small class="text-muted fs-12px">Changing role auto-loads default permissions.</small>
                                    <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none fs-12px" id="applyRoleDefaultsBtn">
                                        Reset to Role Defaults
                                    </button>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">
                                <?= $editUser ? 'New Password (Leave blank to keep current)' : 'Initial Password'; ?>
                                <?php if (!$editUser): ?><span class="text-danger">*</span><?php endif; ?>
                            </label>
                            <input type="password" name="password" class="form-control" placeholder="<?= $editUser ? 'Optional: min 5 characters' : 'Minimum 5 characters'; ?>" autocomplete="new-password" <?= $editUser ? '' : 'required minlength="5"'; ?>>
                        </div>

                        <div class="form-check form-switch mt-3 p-3 bg-light rounded border">
                            <input class="form-check-input ms-0 me-2" type="checkbox" id="userActiveSwitch" name="is_active" value="1" <?= (!isset($editUser['is_active']) || (int)$editUser['is_active'] === 1) ? 'checked' : ''; ?> <?= $isPrimarySuper ? 'disabled' : ''; ?>>
                            <?php if ($isPrimarySuper): ?>
                                <input type="hidden" name="is_active" value="1">
                            <?php endif; ?>
                            <label class="form-check-label fw-semibold" for="userActiveSwitch">
                                Active Account (Can Login)
                            </label>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right: Granular Permission Matrix -->
            <div class="col-lg-7">
                <div class="admin-card mb-0">
                    <div class="admin-card-header d-flex justify-content-between align-items-center">
                        <h3 class="admin-card-title mb-0"><i class="fas fa-shield-alt text-warning me-2"></i> Module Permissions</h3>
                        <?php if (!$isPrimarySuper): ?>
                            <div class="d-flex gap-2">
                                <button type="button" class="btn btn-sm btn-outline-secondary" id="selectAllPermsBtn">Select All</button>
                                <button type="button" class="btn btn-sm btn-outline-secondary" id="clearAllPermsBtn">Clear All</button>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="table-responsive">
                        <table class="table admin-table align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Module</th>
                                    <th class="text-center" style="width: 75px;">View</th>
                                    <th class="text-center" style="width: 75px;">Create</th>
                                    <th class="text-center" style="width: 75px;">Edit</th>
                                    <th class="text-center" style="width: 75px;">Delete</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($modules as $modKey => $modMeta):
                                    $supported = $modMeta['actions'];
                                    $mp = $formPerms[$modKey] ?? ['view' => 0, 'create' => 0, 'edit' => 0, 'delete' => 0];
                                ?>
                                    <tr>
                                        <td>
                                            <div class="fw-semibold text-dark fs-13px"><?= htmlspecialchars($modMeta['label']); ?></div>
                                            <small class="text-muted fs-11px"><?= htmlspecialchars($modMeta['group']); ?></small>
                                        </td>
                                        <?php foreach (['view', 'create', 'edit', 'delete'] as $act):
                                            $isSupported = in_array($act, $supported, true);
                                            $checked = !empty($mp[$act]);
                                        ?>
                                            <td class="text-center">
                                                <?php if ($isSupported): ?>
                                                    <input type="checkbox"
                                                           class="form-check-input perm-checkbox"
                                                           data-module="<?= htmlspecialchars($modKey); ?>"
                                                           data-action="<?= htmlspecialchars($act); ?>"
                                                           name="perms[<?= htmlspecialchars($modKey); ?>][<?= htmlspecialchars($act); ?>]"
                                                           value="1"
                                                           <?= $checked ? 'checked' : ''; ?>
                                                           <?= ($formRole === 'super_admin' || $isPrimarySuper) ? 'disabled' : ''; ?>>
                                                    <?php if (($formRole === 'super_admin' || $isPrimarySuper) && $checked): ?>
                                                        <input type="hidden" name="perms[<?= htmlspecialchars($modKey); ?>][<?= htmlspecialchars($act); ?>]" value="1">
                                                    <?php endif; ?>
                                                <?php else: ?>
                                                    <span class="text-muted">&mdash;</span>
                                                <?php endif; ?>
                                            </td>
                                        <?php endforeach; ?>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="d-flex justify-content-end mt-4 mb-5 gap-2">
            <a href="users" class="btn btn-outline-secondary px-4">Cancel</a>
            <button type="submit" class="btn btn-primary-admin px-4">
                <i class="fas fa-save me-2"></i> <?= $editUser ? 'Update User & Permissions' : 'Create User'; ?>
            </button>
        </div>
    </form>

    <script>
    document.addEventListener('DOMContentLoaded', function () {
        var roleDefaults = <?= json_encode($roleDefaultTemplates); ?>;
        var roleSelect = document.getElementById('userRoleSelect');
        var applyBtn = document.getElementById('applyRoleDefaultsBtn');
        var selectAllBtn = document.getElementById('selectAllPermsBtn');
        var clearAllBtn = document.getElementById('clearAllPermsBtn');
        var checkboxes = document.querySelectorAll('.perm-checkbox');

        function applyTemplate(roleName) {
            var tpl = roleDefaults[roleName] || {};
            checkboxes.forEach(function (cb) {
                var m = cb.getAttribute('data-module');
                var a = cb.getAttribute('data-action');
                cb.checked = !!(tpl[m] && tpl[m][a]);
            });
        }

        if (roleSelect) {
            roleSelect.addEventListener('change', function () {
                applyTemplate(this.value);
            });
        }
        if (applyBtn && roleSelect) {
            applyBtn.addEventListener('click', function () {
                applyTemplate(roleSelect.value);
            });
        }
        if (selectAllBtn) {
            selectAllBtn.addEventListener('click', function () {
                checkboxes.forEach(function (cb) { cb.checked = true; });
            });
        }
        if (clearAllBtn) {
            clearAllBtn.addEventListener('click', function () {
                checkboxes.forEach(function (cb) { cb.checked = false; });
            });
        }
    });
    </script>

<?php else:
    $totalUsers = count($allUsers);
    $activeUsers = count(array_filter($allUsers, function ($u) { return !isset($u['is_active']) || (int)$u['is_active'] === 1; }));
    $currentUid = (int)($_SESSION['admin_user_id'] ?? 1);
?>
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
        <div>
            <h2 class="h4 fw-bold mb-1 text-dark">User &amp; Role Management</h2>
            <p class="text-muted mb-0 fs-14px">Manage Super Admin, HR, and SEO accounts along with granular module permissions.</p>
        </div>
        <?php if (has_permission('users', 'create')): ?>
            <a href="users?action=create" class="btn btn-primary-admin">
                <i class="fas fa-user-plus me-1"></i> Create New User
            </a>
        <?php endif; ?>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="stat-box">
                <div>
                    <div class="stat-value"><?= $totalUsers; ?></div>
                    <div class="stat-label">Total Admin Users</div>
                </div>
                <div class="stat-icon primary"><i class="fas fa-users-cog"></i></div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="stat-box">
                <div>
                    <div class="stat-value text-success"><?= $activeUsers; ?></div>
                    <div class="stat-label">Active Accounts</div>
                </div>
                <div class="stat-icon success"><i class="fas fa-user-check"></i></div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="stat-box">
                <div>
                    <div class="stat-value text-warning">3</div>
                    <div class="stat-label">Configured Roles (Super Admin / HR / SEO)</div>
                </div>
                <div class="stat-icon accent"><i class="fas fa-user-tag"></i></div>
            </div>
        </div>
    </div>

    <div class="admin-card">
        <div class="table-responsive">
            <table class="table admin-table align-middle mb-0">
                <thead>
                    <tr>
                        <th>User</th>
                        <th>Role</th>
                        <th>Permissions Summary</th>
                        <th>Status</th>
                        <th>Last Login</th>
                        <th class="text-end" style="width: 180px;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($allUsers as $u):
                        $uid = (int)($u['id'] ?? 0);
                        $uRole = $u['role'] ?? 'super_admin';
                        $isActive = !isset($u['is_active']) || (int)$u['is_active'] === 1;
                        $effPerms = resolve_user_permissions($u);
                        $enabledModules = [];
                        foreach ($modules as $mk => $mm) {
                            if (!empty($effPerms[$mk]['view']) || !empty($effPerms[$mk]['create']) || !empty($effPerms[$mk]['edit']) || !empty($effPerms[$mk]['delete'])) {
                                $enabledModules[] = $mm['label'];
                            }
                        }
                        $isProtected = ($uid === 1 || $uid === $currentUid);
                    ?>
                        <tr>
                            <td>
                                <div class="fw-bold text-dark fs-14px">
                                    <?= htmlspecialchars(!empty($u['full_name']) ? $u['full_name'] : $u['username']); ?>
                                    <?php if ($uid === $currentUid): ?>
                                        <span class="badge bg-light text-primary border ms-1 fs-11px">You</span>
                                    <?php endif; ?>
                                </div>
                                <div class="text-muted fs-12px">@<?= htmlspecialchars($u['username']); ?></div>
                                <div class="text-muted fs-11px text-truncate" style="max-width: 200px;" title="<?= htmlspecialchars($u['email']); ?>"><?= htmlspecialchars($u['email']); ?></div>
                            </td>
                            <td>
                                <span class="badge px-3 py-1 rounded-pill fw-semibold fs-12px <?= get_role_badge_class($uRole); ?>">
                                    <?= htmlspecialchars(get_role_label($uRole)); ?>
                                </span>
                            </td>
                            <td>
                                <?php if ($uRole === 'super_admin'): ?>
                                    <span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25 fs-11px">
                                        Full System Access
                                    </span>
                                <?php else: ?>
                                    <span class="text-dark fs-12px fw-medium">
                                        <?= count($enabledModules); ?> modules enabled
                                    </span>
                                    <div class="text-muted fs-11px text-truncate" style="max-width: 190px;">
                                        <?= htmlspecialchars(implode(', ', array_slice($enabledModules, 0, 3))) . (count($enabledModules) > 3 ? '...' : ''); ?>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?= render_admin_status_toggle('users', $uid, $isActive, has_permission('users', 'edit'), $isProtected); ?>
                            </td>
                            <td class="fs-12px text-muted text-nowrap">
                                <?= !empty($u['last_login_at']) ? date('d M Y, h:i A', strtotime($u['last_login_at'])) : 'Never'; ?>
                            </td>
                            <td class="text-end">
                                <div class="d-inline-flex gap-1">
                                    <button type="button" class="btn btn-sm btn-outline-info" title="View User Details" data-bs-toggle="modal" data-bs-target="#userDetailModal<?= $uid; ?>">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                    <?php if (has_permission('users', 'edit')): ?>
                                        <a href="users?action=edit&id=<?= $uid; ?>" class="btn btn-sm btn-outline-admin" title="Edit User &amp; Permissions">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <button type="button" class="btn btn-sm btn-outline-secondary reset-pw-btn" title="Reset Password"
                                                data-bs-toggle="modal" data-bs-target="#resetPwModal"
                                                data-uid="<?= $uid; ?>" data-uname="<?= htmlspecialchars($u['username']); ?>">
                                            <i class="fas fa-key"></i>
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- User Details Modals -->
    <?php foreach ($allUsers as $u):
        $uid = (int)($u['id'] ?? 0);
        $uRole = $u['role'] ?? 'super_admin';
        $effPerms = resolve_user_permissions($u);
    ?>
        <div class="modal fade" id="userDetailModal<?= $uid; ?>" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-lg modal-dialog-scrollable">
                <div class="modal-content border-0 shadow-lg">
                    <div class="modal-header bg-light">
                        <h5 class="modal-title fw-bold">
                            <i class="fas fa-user-circle text-primary me-2"></i>
                            <?= htmlspecialchars(!empty($u['full_name']) ? $u['full_name'] : $u['username']); ?>
                            <span class="badge ms-2 <?= get_role_badge_class($uRole); ?>"><?= htmlspecialchars(get_role_label($uRole)); ?></span>
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row g-3 mb-3 fs-13px p-3 bg-light rounded border">
                            <div class="col-md-4"><strong>ID:</strong> #<?= $uid; ?></div>
                            <div class="col-md-4"><strong>Username:</strong> @<?= htmlspecialchars($u['username']); ?></div>
                            <div class="col-md-4"><strong>Status:</strong> <?= (!isset($u['is_active']) || (int)$u['is_active'] === 1) ? '<span class="text-success fw-bold">Active</span>' : '<span class="text-danger fw-bold">Inactive</span>'; ?></div>
                            <div class="col-md-6"><strong>Email:</strong> <?= htmlspecialchars($u['email']); ?></div>
                            <div class="col-md-6"><strong>Last Login:</strong> <?= !empty($u['last_login_at']) ? htmlspecialchars($u['last_login_at']) : 'Never'; ?></div>
                        </div>
                        <h6 class="fw-bold mb-2">Effective Module Permissions</h6>
                        <div class="table-responsive">
                            <table class="table table-sm table-bordered mb-0 fs-12px">
                                <thead class="table-light">
                                    <tr>
                                        <th>Module</th>
                                        <th class="text-center">View</th>
                                        <th class="text-center">Create</th>
                                        <th class="text-center">Edit</th>
                                        <th class="text-center">Delete</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($modules as $mk => $mm):
                                        $mp = $effPerms[$mk] ?? [];
                                    ?>
                                        <tr>
                                            <td class="fw-medium"><?= htmlspecialchars($mm['label']); ?></td>
                                            <?php foreach (['view', 'create', 'edit', 'delete'] as $act): ?>
                                                <td class="text-center">
                                                    <?php if (!in_array($act, $mm['actions'], true)): ?>
                                                        <span class="text-muted">&mdash;</span>
                                                    <?php elseif (!empty($mp[$act])): ?>
                                                        <i class="fas fa-check text-success"></i>
                                                    <?php else: ?>
                                                        <i class="fas fa-times text-danger opacity-50"></i>
                                                    <?php endif; ?>
                                                </td>
                                            <?php endforeach; ?>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <div class="modal-footer bg-light">
                        <?php if (has_permission('users', 'edit')): ?>
                            <a href="users?action=edit&id=<?= $uid; ?>" class="btn btn-sm btn-primary-admin">Edit Permissions</a>
                        <?php endif; ?>
                        <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Close</button>
                    </div>
                </div>
            </div>
        </div>
    <?php endforeach; ?>

    <!-- Reset Password Modal -->
    <div class="modal fade" id="resetPwModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content border-0 shadow-lg">
                <form method="POST" action="users" autocomplete="off">
                    <input type="hidden" name="csrf_token" value="<?= csrf_token(); ?>">
                    <input type="hidden" name="post_action" value="reset_password">
                    <input type="hidden" name="user_id" id="resetPwUid" value="">
                    <div class="modal-header bg-light">
                        <h5 class="modal-title fw-bold"><i class="fas fa-key text-warning me-2"></i> Reset Password: <span id="resetPwUname"></span></h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">New Password <span class="text-danger">*</span></label>
                            <input type="password" name="new_password" class="form-control" minlength="5" required autocomplete="new-password">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Confirm New Password <span class="text-danger">*</span></label>
                            <input type="password" name="confirm_password" class="form-control" minlength="5" required autocomplete="new-password">
                        </div>
                    </div>
                    <div class="modal-footer bg-light">
                        <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-sm btn-primary-admin">Update Password</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('.reset-pw-btn').forEach(function (btn) {
            btn.addEventListener('click', function () {
                document.getElementById('resetPwUid').value = this.getAttribute('data-uid');
                document.getElementById('resetPwUname').textContent = '@' + this.getAttribute('data-uname');
            });
        });
    });
    </script>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
