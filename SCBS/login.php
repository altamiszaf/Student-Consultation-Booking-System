<?php
require_once 'config/database.php';
require_once 'includes/functions.php';

// Pilih halaman utama mengikut peranan
function scbs_home_for(string $role): string {
    return [
        'Student' => 'student/dashboard.php',
        'Admin'   => 'admin/dashboard.php',
    ][$role] ?? 'lecturer/dashboard.php';
}

if (current_user()) redirect(scbs_home_for(current_user()['role']));

$error = '';
$email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';

    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
        $error = 'Enter a valid email address and password.';
    } else {
        $hasActive = $conn->query("SHOW COLUMNS FROM users LIKE 'is_active'")->num_rows > 0;
        $sql = $hasActive
            ? 'SELECT user_id,full_name,email,password,role,is_active FROM users WHERE email=? LIMIT 1'
            : 'SELECT user_id,full_name,email,password,role FROM users WHERE email=? LIMIT 1';

        $stmt = $conn->prepare($sql);
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();

        if ($user && password_verify($password, $user['password'])) {
            if ($hasActive && (int)($user['is_active'] ?? 1) !== 1) {
                $error = 'Your account has been deactivated. Please contact the administrator.';
            } else {
                session_regenerate_id(true);
                unset($user['password'], $user['is_active']);
                $_SESSION['user'] = $user;
                redirect(scbs_home_for($user['role']));
            }
        } else {
            $error = 'Invalid email or password.';
        }
    }
}
$pageTitle = 'Login'; $base = '';
require 'includes/header.php';
?>

<style>
    /* ===== UUM Editorial Look: Navy + Gold ===== */
    body:has(.login-hero) .scbs-navbar > .container,
    body:has(.login-hero) .scbs-navbar > .container-fluid {
        width: 100%;
        max-width: none;
        padding-left: 5vw;
        padding-right: 5vw;
    }
    body:has(.login-hero) .scbs-navbar .navbar-nav { gap: 6px; align-items: center; }
    @media (min-width: 992px) {
        body:has(.login-hero) .scbs-navbar .navbar-collapse { justify-content: flex-end; }
    }

    .login-hero {
        position: relative;
        min-height: calc(100vh - 140px);
        padding: 56px 5vw;
        display: flex;
        align-items: center;
        overflow: hidden;
        background-image:
            radial-gradient(circle at 85% 15%, rgba(242, 207, 102, 0.22), transparent 42%),
            linear-gradient(125deg, rgba(8, 17, 45, 0.93) 0%, rgba(15, 31, 75, 0.86) 55%, rgba(166, 124, 0, 0.65) 100%),
            url('dmas.jpg');
        background-size: cover;
        background-position: center;
        background-repeat: no-repeat;
    }

    .login-hero::after {
        content: "";
        position: absolute;
        inset: 0;
        pointer-events: none;
        background: linear-gradient(180deg, rgba(5, 10, 26, 0.25) 0%, transparent 30%, rgba(5, 10, 26, 0.45) 100%);
    }

    .login-container {
        position: relative;
        z-index: 2;
        width: 100%;
        max-width: none;
        margin: 0;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 64px;
    }

    /* ---------- Left: welcome text ---------- */
    .login-welcome {
        max-width: 600px;
        animation: loginFadeUp 0.65s ease both;
    }

    .login-welcome .uum-crest {
        display: block;
        width: 88px;
        height: 88px;
        object-fit: contain;
        margin-bottom: 20px;
        filter: drop-shadow(0 10px 24px rgba(0, 0, 0, 0.35));
    }

    .login-welcome .uum-eyebrow {
        display: inline-flex;
        align-items: center;
        margin-bottom: 14px;
        font-size: 12.5px;
        font-weight: 700;
        letter-spacing: 0.14em;
        text-transform: uppercase;
        color: #f2cf66;
    }
    .login-welcome .uum-eyebrow::before {
        content: "";
        width: 28px;
        height: 3px;
        margin-right: 10px;
        border-radius: 2px;
        background: #d9a826;
    }

    .login-welcome h2 {
        font-size: clamp(2.35rem, 4.4vw, 3.45rem);
        font-weight: 800;
        color: #ffffff;
        margin-bottom: 16px;
        line-height: 1.1;
        letter-spacing: -0.02em;
    }

    .login-welcome .text-gold { color: #f2cf66; }

    .login-welcome p {
        font-size: 16.5px;
        line-height: 1.65;
        color: rgba(255, 255, 255, 0.88);
        margin-bottom: 24px;
    }

    .login-perks {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
    }
    .login-perk {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 8px 14px;
        border-radius: 999px;
        font-size: 13px;
        font-weight: 600;
        color: #ffffff;
        background: rgba(255, 255, 255, 0.1);
        border: 1px solid rgba(255, 255, 255, 0.2);
        backdrop-filter: blur(6px);
    }
    .login-perk i { color: #f2cf66; }

    /* ---------- Right: sign-in card ---------- */
    .login-card {
        width: 468px;
        flex-shrink: 0;
        padding: 40px 38px;
        border-radius: 18px;
        background: rgba(255, 255, 255, 0.98);
        border: 1px solid rgba(226, 232, 240, 0.95);
        border-top: 5px solid #d9a826;
        box-shadow: 0 28px 64px rgba(4, 10, 28, 0.45);
        animation: loginFadeUp 0.75s ease both;
    }

    .login-card-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        margin-bottom: 6px;
    }

    .login-card h3 {
        font-size: 24px;
        font-weight: 800;
        margin: 0;
        color: #0f1f4b;
        letter-spacing: -0.015em;
    }

    .role-pill {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 5px 12px;
        border-radius: 999px;
        font-size: 12px;
        font-weight: 700;
        color: #8c6500;
        background: #fff6db;
        border: 1px solid #f0dc9c;
        margin-bottom: 22px;
    }

    .login-card .form-label {
        font-size: 13.5px;
        font-weight: 700;
        margin-bottom: 7px;
        color: #0f172a;
    }

    .input-wrap {
        position: relative;
    }

    .input-icon {
        position: absolute;
        left: 14px;
        top: 50%;
        transform: translateY(-50%);
        color: #64748b;
        font-size: 1rem;
        pointer-events: none;
    }

    .login-card .form-control {
        padding: 12.5px 44px 12.5px 42px;
        font-size: 14.5px;
        border: 1px solid #cbd5e1;
        border-radius: 10px;
        background: #f8fafc;
        transition: border-color 0.2s, box-shadow 0.2s, background 0.2s;
    }

    .login-card .form-control:focus {
        background: #ffffff;
        border-color: #0f1f4b;
        box-shadow: 0 0 0 4px rgba(217, 168, 38, 0.25);
    }

    .pw-toggle {
        position: absolute;
        right: 8px;
        top: 50%;
        transform: translateY(-50%);
        width: 34px;
        height: 34px;
        border: 0;
        border-radius: 8px;
        background: transparent;
        color: #64748b;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
    }
    .pw-toggle:hover { background: #eef2f7; color: #0f1f4b; }

    .login-card .btn-primary {
        padding: 13px 24px;
        font-size: 15px;
        font-weight: 700;
        background: linear-gradient(135deg, #0f1f4b 0%, #1b357a 100%);
        border: 0;
        border-radius: 10px;
        box-shadow: 0 10px 22px rgba(15, 31, 75, 0.25);
        transition: transform 0.18s, box-shadow 0.18s, filter 0.18s;
    }

    .login-card .btn-primary:hover {
        transform: translateY(-1px);
        filter: brightness(1.06);
        box-shadow: 0 14px 26px rgba(15, 31, 75, 0.32);
    }

    .login-card .forgot-password {
        margin-top: 16px;
        text-align: center;
    }

    .login-card .forgot-password a {
        font-size: 13.5px;
        color: #64748b;
        text-decoration: none;
        font-weight: 600;
    }
    .login-card .forgot-password a:hover { color: #0f1f4b; text-decoration: underline; }

    .login-divider {
        height: 1px;
        background: #e2e8f0;
        margin: 20px 0 16px;
    }

    .login-card .register-note {
        margin: 0;
        text-align: center;
        font-size: 14px;
        color: #64748b;
    }
    .login-card .register-note a {
        color: #0f1f4b;
        font-weight: 700;
        text-decoration: none;
        border-bottom: 1.5px solid #d9a826;
        padding-bottom: 1px;
    }
    .login-card .register-note a:hover { color: #a67c00; }

    @keyframes loginFadeUp {
        from { opacity: 0; transform: translateY(16px); }
        to { opacity: 1; transform: translateY(0); }
    }

    @media (max-width: 1024px) {
        .login-hero { padding: 36px 5vw; }
        .login-container { flex-direction: column; align-items: flex-start; gap: 32px; }
        .login-welcome .uum-crest { width: 72px; height: 72px; }
        .login-card { width: 100%; max-width: 490px; padding: 32px 26px; }
    }

    /* ===== Dark Mode untuk Login ===== */
    html.zr-dark .login-hero {
        background-image:
            radial-gradient(circle at 85% 15%, rgba(217, 168, 38, 0.14), transparent 42%),
            linear-gradient(125deg, rgba(5, 10, 24, 0.96) 0%, rgba(11, 18, 32, 0.93) 55%, rgba(17, 24, 39, 0.92) 100%),
            url('dmas.jpg');
    }

    html.zr-dark .login-card {
        background: rgba(31, 41, 55, 0.97) !important;
        border-color: #374151 !important;
        border-top-color: #d9a826 !important;
        box-shadow: 0 28px 64px rgba(0, 0, 0, 0.65);
    }

    html.zr-dark .login-card h3 {
        color: #f9fafb;
    }

    html.zr-dark .role-pill {
        color: #f2cf66;
        background: rgba(217, 168, 38, 0.14);
        border-color: rgba(217, 168, 38, 0.35);
    }

    html.zr-dark .login-card .form-label {
        color: #e5e7eb;
    }

    html.zr-dark .input-icon,
    html.zr-dark .pw-toggle {
        color: #9ca3af;
    }

    html.zr-dark .pw-toggle:hover {
        background: #4b5563;
        color: #ffffff;
    }

    html.zr-dark .login-card .form-control {
        background: #374151 !important;
        color: #ffffff !important;
        border-color: #4b5563 !important;
        padding: 12.5px 44px 12.5px 42px;
    }

    html.zr-dark .login-card .form-control:focus {
        background: #1f2937 !important;
        border-color: #d9a826 !important;
        box-shadow: 0 0 0 4px rgba(217, 168, 38, 0.25);
    }

    html.zr-dark .login-card .btn-primary {
        background: linear-gradient(135deg, #d9a826 0%, #b88914 100%);
        color: #0b1220;
        box-shadow: 0 10px 22px rgba(0, 0, 0, 0.35);
    }

    html.zr-dark .login-divider {
        background: #374151;
    }

    html.zr-dark .login-card .forgot-password a,
    html.zr-dark .login-card .register-note {
        color: #9ca3af;
    }

    html.zr-dark .login-card .register-note a {
        color: #f2cf66;
        border-bottom-color: #d9a826;
    }
</style>

<section class="login-hero">
    <div class="login-container">
        <div class="login-welcome">
            <img class="uum-crest" src="uum1.png" alt="Universiti Utara Malaysia" onerror="this.style.display='none'">
            <span class="uum-eyebrow">Universiti Utara Malaysia</span>
            <h2>Welcome back<br><span class="text-gold">to SCBS</span></h2>
            <p>Sign in to manage your consultations, check available slots, and connect seamlessly with your lecturers.</p>
            <div class="login-perks">
                <span class="login-perk"><i class="bi bi-calendar2-check-fill"></i> Instant Slot Booking</span>
                <span class="login-perk"><i class="bi bi-bell-fill"></i> Real-time Updates</span>
                <span class="login-perk"><i class="bi bi-shield-check"></i> Role-based Portal</span>
            </div>
        </div>

        <div class="login-card">
            <div class="login-card-header">
                <h3>Sign in to your account</h3>
            </div>
            <div class="role-pill">
                <i class="bi bi-person-badge-fill"></i>
                <span>Student · Lecturer · Admin</span>
            </div>

            <?php if ($error): ?>
                <div class="alert alert-danger d-flex align-items-center gap-2 py-2 px-3 small">
                    <i class="bi bi-exclamation-circle-fill flex-shrink-0"></i>
                    <span><?= e($error) ?></span>
                </div>
            <?php endif; ?>

            <form method="post" novalidate>
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

                <div class="mb-3">
                    <label class="form-label" for="email">Email address</label>
                    <div class="input-wrap">
                        <i class="bi bi-envelope input-icon"></i>
                        <input class="form-control" type="email" id="email" name="email"
                               placeholder="name@uum.edu.my" required autocomplete="email"
                               value="<?= e($email) ?>">
                    </div>
                </div>

                <div class="mb-4">
                    <label class="form-label" for="password">Password</label>
                    <div class="input-wrap">
                        <i class="bi bi-lock input-icon"></i>
                        <input class="form-control" type="password" id="password" name="password"
                               placeholder="Enter your password" required autocomplete="current-password">
                        <button type="button" class="pw-toggle" id="pwToggle" aria-label="Show password" title="Show password">
                            <i class="bi bi-eye" id="pwIcon"></i>
                        </button>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary w-100">
                    Sign In <i class="bi bi-arrow-right-short ms-1"></i>
                </button>

                <div class="forgot-password">
                    <a href="#" onclick="alert('Please contact your administrator to reset your password.'); return false;">Forgot password?</a>
                </div>
            </form>

            <div class="login-divider"></div>
            <p class="register-note">
                Student without an account? <a href="register.php">Register here</a>
            </p>
        </div>
    </div>
</section>

<script>
(function () {
    var btn = document.getElementById('pwToggle');
    var input = document.getElementById('password');
    var icon = document.getElementById('pwIcon');
    if (!btn || !input || !icon) return;
    btn.addEventListener('click', function () {
        var hidden = input.type === 'password';
        input.type = hidden ? 'text' : 'password';
        icon.className = hidden ? 'bi bi-eye-slash' : 'bi bi-eye';
        btn.setAttribute('aria-label', hidden ? 'Hide password' : 'Show password');
        btn.title = hidden ? 'Hide password' : 'Show password';
    });
})();
</script>

<?php require 'includes/footer.php'; ?>

// M5: Validate required fields and display inline error banner on invalid submission
