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
        $stmt = $conn->prepare('SELECT user_id,full_name,email,password,role FROM users WHERE email=? LIMIT 1');
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();

        if ($user && password_verify($password, $user['password'])) {
            session_regenerate_id(true);
            unset($user['password']);
            $_SESSION['user'] = $user;
            redirect(scbs_home_for($user['role']));
        }
        $error = 'Invalid email or password.';
    }
}
$pageTitle = 'Login'; $base = '';
require 'includes/header.php';
?>

<style>
    /* ===== UUM look: navy + gold ===== */

    /* header di halaman login: ikut jarak tepi yang sama (5vw) dengan homepage
       supaya logo & butang tak terperuk ke tengah */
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
        /* penuh lebar & tinggi kawasan antara header dan footer (lihat header.php) */
        padding: 48px 5vw;
        display: flex;
        align-items: center;
        background-image:
            linear-gradient(135deg, rgba(15, 31, 75, 0.90) 0%, rgba(30, 58, 95, 0.84) 58%, rgba(166, 124, 0, 0.70) 100%),
            url('dmas.jpg');
        background-size: cover;
        background-position: center;
        background-repeat: no-repeat;
    }

    /* lebar penuh: teks bermula sebaris dengan logo, kad berakhir sebaris dengan butang header */
    .login-container {
        width: 100%;
        max-width: none;
        margin: 0;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 56px;
    }

    /* ---------- Left: welcome text ---------- */
    .login-welcome .uum-crest {
        display: block;
        width: 92px;
        height: 92px;
        object-fit: contain;
        margin-bottom: 18px;
    }

    .login-welcome .uum-eyebrow {
        display: inline-flex;
        align-items: center;
        margin-bottom: 14px;
        font-size: 12.5px;
        font-weight: 700;
        letter-spacing: 0.12em;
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
        font-size: 46px;
        font-weight: 800;
        color: #ffffff;
        margin-bottom: 16px;
        line-height: 1.15;
    }

    .login-welcome .text-gold { color: #f2cf66; }

    .login-welcome p {
        font-size: 16.5px;
        color: rgba(255, 255, 255, 0.9);
    }

    /* ---------- Right: sign-in card ---------- */
    .login-card {
        width: 465px;
        flex-shrink: 0;
        padding: 42px 38px;
        border-radius: 12px;
        background-color: #ffffff;
        border: 1px solid #e2e8f0;
        border-top: 5px solid #d9a826;
        box-shadow: 0 18px 40px rgba(0, 0, 0, 0.28);
    }

    .login-card-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        margin-bottom: 8px;
    }

    .login-card h3 {
        font-size: 23px;
        font-weight: 700;
        margin: 0;
        color: #0f1f4b;
    }

    .role-label {
        font-size: 14px;
        margin-bottom: 24px;
        font-weight: 600;
    }

    .role-label span { color: #a67c00; }

    .login-card .form-label {
        font-size: 14px;
        font-weight: 700;
        margin-bottom: 8px;
        color: #0f172a;
    }

    .login-card .form-control {
        padding: 13px 16px;
        font-size: 14.5px;
        border: 1px solid #94a3b8;
        border-radius: 6px;
    }

    .login-card .form-control:focus {
        border-color: #0f1f4b;
        box-shadow: 0 0 0 4px rgba(217, 168, 38, 0.28);
    }

    .login-card .btn-primary {
        padding: 13px 24px;
        font-size: 15px;
        font-weight: 600;
        background-color: #0f1f4b;
        border-color: #0f1f4b;
        border-radius: 6px;
    }

    .login-card .btn-primary:hover {
        background-color: #1a3270;
        border-color: #1a3270;
    }

    .login-card .forgot-password {
        margin-top: 18px;
        text-align: center;
    }

    .login-card .forgot-password a {
        font-size: 13.5px;
        color: #64748b;
        text-decoration: none;
    }
    .login-card .forgot-password a:hover { color: #0f1f4b; }

    .login-card a { color: #0f1f4b; font-weight: 600; }

    @media (max-width: 1024px) {
        .login-hero { padding: 32px 5vw; }
        .login-container { flex-direction: column; align-items: flex-start; gap: 32px; }
        .login-welcome h2 { font-size: 36px; }
        .login-welcome .uum-crest { width: 72px; height: 72px; }
        .login-card { width: 100%; max-width: 480px; }
    }
</style>

<section class="login-hero">
    <div class="login-container">
        <div class="login-welcome">
            <img class="uum-crest" src="uum1.png" alt="Universiti Utara Malaysia" onerror="this.style.display='none'">
            <span class="uum-eyebrow">Universiti Utara Malaysia</span>
            <h2>Welcome back<br><span class="text-gold">to SCBS</span></h2>
            <p>Sign in to manage your consultations<br>and connect with your lecturers.</p>
        </div>

        <div class="login-card">
            <div class="login-card-header">
                <h3>Sign in to your account</h3>
            </div>
            <p class="role-label">Role: <span>Student / Lecturer</span></p>

            <?php if ($error): ?>
                <div class="alert alert-danger"><?= e($error) ?></div>
            <?php endif; ?>

            <form method="post">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

                <div class="mb-3">
                    <label class="form-label" for="email">Email address</label>
                    <input class="form-control" type="email" id="email" name="email"
                           placeholder="Enter your email address" required value="<?= e($email) ?>">
                </div>

                <div class="mb-3">
                    <label class="form-label" for="password">Password</label>
                    <input class="form-control" type="password" id="password" name="password"
                           placeholder="Enter your password" required>
                </div>

                <button type="submit" class="btn btn-primary w-100">Sign In</button>

                <div class="forgot-password">
                    <a href="#" onclick="alert('Please contact your administrator to reset your password.'); return false;">Forgot password?</a>
                </div>
            </form>

            <p class="mt-3 mb-0 text-center text-secondary">
                Student without an account? <a href="register.php">Register here</a>
            </p>
        </div>
    </div>
</section>

<?php require 'includes/footer.php'; ?>