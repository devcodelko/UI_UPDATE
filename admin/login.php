<?php
/**
 * Varion Consulting - Admin Login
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

require_once dirname(__DIR__) . '/includes/db.php';

// If already logged in, redirect to dashboard
if (!empty($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true) {
    header('Location: index');
    exit;
}

$error = '';
$adminData = get_data('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if (empty($username) || empty($password)) {
        $error = 'Please enter both username and password.';
    } else {
        $matchedUser = get_admin_user_by_username($username);
        if (!$matchedUser && !empty($adminData['username']) && strcasecmp($adminData['username'], $username) === 0) {
            $matchedUser = $adminData;
        }

        if ($matchedUser) {
            $hash = $matchedUser['password_hash'] ?? '';
            $passwordMatches = false;
            if (!empty($hash)) {
                $passwordMatches = password_verify($password, $hash);
            } elseif ((int)($matchedUser['id'] ?? 1) === 1 && ($password === 'admin' || $password === 'admin123')) {
                $passwordMatches = true;
            }

            if ($passwordMatches) {
                if (isset($matchedUser['is_active']) && (int)$matchedUser['is_active'] === 0) {
                    $error = 'Your account has been deactivated. Please contact Super Admin.';
                    log_activity(
                        'LOGIN_FAILED',
                        'auth',
                        $matchedUser['id'] ?? null,
                        'Deactivated user attempted login',
                        null,
                        ['username' => $matchedUser['username'], 'reason' => 'inactive'],
                        $matchedUser
                    );
                } else {
                    if (session_status() === PHP_SESSION_ACTIVE) {
                        @session_regenerate_id(true);
                    }
                    $uid = (int)($matchedUser['id'] ?? 1);
                    $urole = !empty($matchedUser['role']) ? $matchedUser['role'] : 'super_admin';
                    $uname = $matchedUser['username'];
                    $ufull = !empty($matchedUser['full_name']) ? $matchedUser['full_name'] : $uname;

                    $_SESSION['admin_logged_in'] = true;
                    $_SESSION['admin_user_id'] = $uid;
                    $_SESSION['admin_user'] = $uname;
                    $_SESSION['admin_name'] = $ufull;
                    $_SESSION['admin_email'] = $matchedUser['email'] ?? 'admin@varionadvisors.com';
                    $_SESSION['admin_role'] = $urole;

                    touch_admin_last_login($uid);
                    log_activity(
                        'LOGIN',
                        'auth',
                        $uid,
                        "User '{$uname}' logged into Admin Panel",
                        null,
                        ['username' => $uname, 'role' => $urole],
                        ['id' => $uid, 'username' => $uname, 'role' => $urole]
                    );

                    set_flash('success', 'Welcome back, ' . htmlspecialchars($ufull) . '! You have successfully logged in.');
                    header('Location: index');
                    exit;
                }
            } else {
                log_activity(
                    'LOGIN_FAILED',
                    'auth',
                    $matchedUser['id'] ?? null,
                    "Failed login attempt (wrong password) for '{$username}'",
                    null,
                    ['username' => $username],
                    ['id' => $matchedUser['id'] ?? null, 'username' => $username, 'role' => $matchedUser['role'] ?? 'unknown']
                );
                $error = 'Invalid username or password. Please try again.';
            }
        } else {
            log_activity(
                'LOGIN_FAILED',
                'auth',
                null,
                "Failed login attempt for unknown username '{$username}'",
                null,
                ['username' => $username],
                ['id' => null, 'username' => $username, 'role' => 'guest']
            );
            $error = 'Invalid username or password. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin Login | Varion Consulting</title>
    <link rel="shortcut icon" href="../assets/img/fav.png" type="image/x-icon">

    <!-- Google Fonts & Bootstrap 5 -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">

    <style>
        body {
            font-family: 'Plus Jakarta Sans', 'Inter', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            background: linear-gradient(135deg, #0b1a28 0%, #172b3c 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .login-card {
            width: 100%;
            max-width: 440px;
            background: #ffffff;
            border-radius: 16px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.25);
            padding: 40px 36px;
        }
        .login-logo {
            text-align: center;
            margin-bottom: 28px;
        }
        .login-logo img {
            max-width: 190px;
        }
        .btn-login {
            background-color: #f37021;
            border: none;
            color: #ffffff;
            font-weight: 600;
            padding: 12px;
            border-radius: 8px;
            width: 100%;
            transition: all 0.2s;
        }
        .btn-login:hover {
            background-color: #d95e12;
            color: #ffffff;
            transform: translateY(-1px);
        }
        .password-toggle-btn {
            background: #f8fafc;
            border: 1px solid #ced4da;
            border-left: none;
            color: #64748b;
            padding: 0 16px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.2s ease;
            border-top-right-radius: 8px !important;
            border-bottom-right-radius: 8px !important;
        }
        .password-toggle-btn i {
            font-size: 14px;
            color: #64748b;
            transition: all 0.2s ease;
        }
        .password-toggle-btn:hover {
            background: #f1f5f9;
            color: #f37021;
        }
        .password-toggle-btn:hover i {
            color: #f37021 !important;
            transform: scale(1.15);
        }
        .password-toggle-btn:focus {
            box-shadow: none;
            outline: none;
        }
    </style>
</head>

<body>

    <div class="login-card">
        <div class="login-logo">
            <a href="../index.php">
                <img src="../assets/img/logo_varion.png" alt="Varion Consulting">
            </a>
            <h5 class="mt-3 fw-bold text-dark">Admin Control Center</h5>
            <p class="text-muted fs-14px mb-0">Sign in to manage website content &amp; settings</p>
        </div>

        <?php if (!empty($error)): ?>
            <div class="alert alert-danger alert-dismissible fade show fs-14px py-2" role="alert">
                <i class="fas fa-exclamation-triangle me-2"></i> <?= htmlspecialchars($error); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php
        $flash = get_flash();
        if ($flash):
        ?>
            <div class="alert alert-<?= htmlspecialchars($flash['type']); ?> alert-dismissible fade show fs-14px py-2" role="alert">
                <?= htmlspecialchars($flash['message']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <form method="POST" action="login">
            <input type="hidden" name="csrf_token" value="<?= csrf_token(); ?>">
            <div class="mb-3">
                <label class="form-label fw-semibold fs-13px text-dark">Username</label>
                <div class="input-group">
                    <span class="input-group-text bg-light border-end-0"><i class="fas fa-user text-muted"></i></span>
                    <input type="text" name="username" class="form-control border-start-0 ps-0" placeholder="Enter admin username" value="<?= htmlspecialchars($_POST['username'] ?? 'admin'); ?>" required autofocus>
                </div>
            </div>

            <div class="mb-4">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <label class="form-label fw-semibold fs-13px text-dark mb-0">Password</label>
                </div>
                <div class="input-group">
                    <span class="input-group-text bg-light border-end-0"><i class="fas fa-lock text-muted"></i></span>
                    <input type="password" name="password" id="passwordInput" class="form-control border-start-0 border-end-0 ps-0" placeholder="••••••••" required>
                    <button class="password-toggle-btn" type="button" id="togglePasswordBtn" title="Show Password">
                        <i class="fas fa-eye"></i>
                    </button>
                </div>
            </div>

            <button type="submit" class="btn btn-login fs-15px">
                <i class="fas fa-sign-in-alt me-2"></i> Login to Dashboard
            </button>
        </form>

        <div class="text-center mt-4">
            <a href="../" class="text-decoration-none fs-13px text-muted hover-primary">
                <i class="fas fa-arrow-left me-1"></i> Back to Main Website
            </a>
        </div>
    </div>

    <script src="../assets/js/jquery-3.0.0.min.js"></script>
    <script src="../assets/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        $('#togglePasswordBtn').on('click', function(e) {
            e.preventDefault();
            const input = $('#passwordInput');
            const icon = $(this).find('i');
            if (input.attr('type') === 'password') {
                input.attr('type', 'text');
                icon.removeClass('fa-eye').addClass('fa-eye-slash');
                $(this).attr('title', 'Hide Password');
            } else {
                input.attr('type', 'password');
                icon.removeClass('fa-eye-slash').addClass('fa-eye');
                $(this).attr('title', 'Show Password');
            }
        });

        $('form').on('submit', function() {
            if (this.checkValidity && !this.checkValidity()) return;
            if (window.Swal) {
                Swal.fire({
                    title: 'Authenticating...',
                    text: 'Verifying administrative credentials',
                    allowOutsideClick: false,
                    showConfirmButton: false,
                    didOpen: () => {
                        Swal.showLoading();
                    }
                });
            }
        });
    </script>
</body>

</html>
