<?php
require_once __DIR__ . '/includes/auth.php';

$currentUid = (int)($_SESSION['admin_user_id'] ?? 0);
$admin = $currentUid > 0 ? get_admin_user_by_id($currentUid) : null;
if (!$admin && !empty($_SESSION['admin_user']) && is_string($_SESSION['admin_user'])) {
    $admin = get_admin_user_by_username($_SESSION['admin_user']);
}
if (!$admin) {
    header('Location: logout');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $newUsername = trim($_POST['username'] ?? '');
    $newEmail = trim($_POST['email'] ?? '');
    $currentPass = trim($_POST['current_password'] ?? '');
    $newPass = trim($_POST['new_password'] ?? '');
    $confirmPass = trim($_POST['confirm_password'] ?? '');

    $error = '';

    if (empty($newUsername) || empty($newEmail)) {
        $error = 'Username and Email cannot be empty.';
    } elseif (!preg_match('/^[A-Za-z0-9_.\-]{3,50}$/', $newUsername)) {
        $error = 'Username must be 3-50 characters using letters, numbers, dots, underscores, or hyphens.';
    } else {
        $existingByUsername = get_admin_user_by_username($newUsername);
        if ($existingByUsername && (int)($existingByUsername['id'] ?? 0) !== (int)($admin['id'] ?? 0)) {
            $error = 'That username is already taken by another user.';
        }
    }

    // If changing password
    if (empty($error) && !empty($newPass)) {
        $hash = $admin['password_hash'] ?? '';
        $currentValid = false;
        if (!empty($hash)) {
            $currentValid = password_verify($currentPass, $hash);
        } elseif ((int)($admin['id'] ?? 1) === 1 && ($currentPass === 'admin' || $currentPass === 'admin123')) {
            $currentValid = true;
        }

        if (!$currentValid) {
            $error = 'Current password is incorrect.';
        } elseif (strlen($newPass) < 5) {
            $error = 'New password must be at least 5 characters long.';
        } elseif ($newPass !== $confirmPass) {
            $error = 'New password and confirm password do not match.';
        } else {
            $admin['password_hash'] = password_hash($newPass, PASSWORD_DEFAULT);
        }
    }

    if (empty($error)) {
        $oldAdmin = $admin;
        $admin['username'] = $newUsername;
        $admin['email'] = $newEmail;
        $admin['updated_at'] = date('c');

        if ((int)($admin['id'] ?? 1) === 1 && function_exists('save_admin_user')) {
            save_admin_user($admin);
            save_data('admin', $admin);
        } else {
            save_admin_user($admin);
        }

        $_SESSION['admin_user'] = $newUsername;
        $_SESSION['admin_email'] = $newEmail;

        log_activity(
            'UPDATE',
            'profile',
            $admin['id'] ?? $currentUid,
            "User '{$newUsername}' updated own profile" . (!empty($newPass) ? ' & password' : ''),
            $oldAdmin,
            $admin
        );

        set_flash('success', 'Admin profile and credentials updated successfully!');
        header('Location: profile');
        exit;
    } else {
        set_flash('danger', $error);
        header('Location: profile');
        exit;
    }
}

$pageTitle = 'Admin Profile';
$currentMenu = 'profile';
require_once __DIR__ . '/includes/header.php';
?>

<div class="row">
    <div class="col-lg-8 mx-auto">
        <div class="admin-card">
            <div class="admin-card-header">
                <h3 class="admin-card-title"><i class="fas fa-user-shield text-primary me-2"></i> Admin Account Details</h3>
            </div>
            <div class="admin-card-body">
                <form method="POST" action="profile" autocomplete="off">
                    <input type="hidden" name="csrf_token" value="<?= csrf_token(); ?>">

                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label class="form-label">Username</label>
                            <input type="text" name="username" class="form-control" value="<?= htmlspecialchars($admin['username'] ?? 'admin'); ?>" autocomplete="off" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Email Address</label>
                            <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($admin['email'] ?? 'admin@varionadvisors.com'); ?>" autocomplete="off" required>
                        </div>
                    </div>

                    <hr class="my-4">

                    <h5 class="fs-15px fw-bold text-dark mb-3"><i class="fas fa-key text-warning me-2"></i> Change Password (Leave blank to keep current)</h5>

                    <div class="mb-3">
                        <label class="form-label">Current Password</label>
                        <div class="input-group">
                            <input type="password" name="current_password" id="profileCurrentPass" class="form-control" placeholder="Enter current password if changing" autocomplete="new-password" readonly onfocus="this.removeAttribute('readonly');">
                            <button class="btn btn-outline-secondary toggle-profile-pass" type="button" data-target="#profileCurrentPass" title="Show / Hide Password">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                    </div>

                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label class="form-label">New Password</label>
                            <div class="input-group">
                                <input type="password" name="new_password" id="profileNewPass" class="form-control" placeholder="Enter new password" autocomplete="new-password" readonly onfocus="this.removeAttribute('readonly');">
                                <button class="btn btn-outline-secondary toggle-profile-pass" type="button" data-target="#profileNewPass" title="Show / Hide Password">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Confirm New Password</label>
                            <div class="input-group">
                                <input type="password" name="confirm_password" id="profileConfirmPass" class="form-control" placeholder="Re-type new password" autocomplete="new-password" readonly onfocus="this.removeAttribute('readonly');">
                                <button class="btn btn-outline-secondary toggle-profile-pass" type="button" data-target="#profileConfirmPass" title="Show / Hide Password">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </div>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary-admin px-4">
                        <i class="fas fa-save me-2"></i> Update Profile &amp; Password
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.toggle-profile-pass').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var input = document.querySelector(this.getAttribute('data-target'));
            var icon = this.querySelector('i');
            if (!input) return;
            if (input.type === 'password') {
                input.type = 'text';
                if (icon) { icon.classList.remove('fa-eye'); icon.classList.add('fa-eye-slash'); }
            } else {
                input.type = 'password';
                if (icon) { icon.classList.remove('fa-eye-slash'); icon.classList.add('fa-eye'); }
            }
        });
    });
});
</script>

<?php
require_once __DIR__ . '/includes/footer.php';
?>
