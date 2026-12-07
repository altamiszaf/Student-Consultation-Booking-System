<?php
require_once 'config/database.php';
require_once 'includes/functions.php';

if (current_user()) redirect(current_user()['role'] === 'Student' ? 'student/dashboard.php' : 'lecturer/dashboard.php');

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
            redirect($user['role'] === 'Student' ? 'student/dashboard.php' : 'lecturer/dashboard.php');
        }
        $error = 'Invalid email or password.';
    }
}
$pageTitle = 'Login'; $base = '';
require 'includes/header.php';
?>

<style>
    .login-hero {
        /* paksa penuh lebar skrin walaupun header.php guna .container */
        width: 100vw;
        margin-left: calc(50% - 50vw);
        min-height: calc(100vh - 70px);
        padding: 48px 64px;
        display: flex;
        align-items: center;
        background-image:
            linear-gradient(rgba(255, 255, 255, 0.78), rgba(255, 255, 255, 0.78)),
            url('dmas.jpg');
        background-size: cover;
        background-position: center;
        background-repeat: no-repeat;
    }

    .login-container {
        width: 100%;
        max-width: 1220px;
        margin: 0 auto;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 56px;
    }

    .login-welcome h2 {
        font-size: 46px;
        font-weight: 800;
        color: #0f172a;
        margin-bottom: 16px;
        line-height: 1.15;
    }

    .login-welcome .text-blue { color: #1447C6; }

    .login-welcome p {
        font-size: 16.5px;
        color: #1e293b;
    }

    .login-card {
        width: 465px;
        padding: 42px 38px;
        border-radius: 12px;
        background-color: #ffffff;
        border: 1px solid #0f172a;
        box-shadow: 0 10px 25px rgba(0, 0, 0, 0.08);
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
    }

    .back-to-index-link {
        display: inline-flex;
        align-items: center;
        font-size: 13px;
        font-weight: 600;
        color: #1447C6;
        text-decoration: none;
        padding: 5px 10px;
        border-radius: 6px;
        background-color: #EFF6FF;
        border: 1px solid #BFDBFE;
        white-space: nowrap;
        transition: background-color 0.15s ease;
    }

    .back-to-index-link:hover { background-color: #DBEAFE; }

    .role-label {
        font-size: 14px;
        margin-bottom: 24px;
        font-weight: 600;
    }

    .role-label span { color: #1447C6; }

    .login-card .form-label {
        font-size: 14px;
        font-weight: 700;
        margin-bottom: 8px;
    }

    .login-card .form-control {
        padding: 13px 16px;
        font-size: 14.5px;
        border: 1px solid #0f172a;
        border-radius: 6px;
    }

    .login-card .btn-primary {
        padding: 13px 24px;
        font-size: 15px;
        font-weight: 600;
        background-color: #1447C6;
        border-color: #1447C6;
        border-radius: 6px;
    }

    .login-card .btn-primary:hover {
        background-color: #0f3aa3;
        border-color: #0f3aa3;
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

    @media (max-width: 1024px) {
        .login-hero { padding: 32px 24px; }
        .login-container { flex-direction: column; align-items: flex-start; gap: 32px; }
        .login-welcome h2 { font-size: 36px; }
        .login-card { width: 100%; max-width: 480px; }
    }
</style>

<main class="login-hero">
    <div class="login-container">
        <div class="login-welcome">
            <h2>Welcome back<br><span class="text-blue">to SCBS</span></h2>
            <p>Sign in to manage your consultations<br>and connect with your lecturers.</p>
        </div>

        <div class="login-card">
            <div class="login-card-header">
                <h3>Sign in to your account</h3>
                <a href="index.php" class="back-to-index-link">&lt; Back</a>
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
</main>

<?php require 'includes/footer.php'; ?>