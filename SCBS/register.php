<?php
require_once 'config/database.php';
require_once 'includes/functions.php';

// Pilih halaman utama mengikut peranan
if (!function_exists('scbs_home_for')) {
    function scbs_home_for(string $role): string {
        return [
            'Student' => 'student/dashboard.php',
            'Admin'   => 'admin/dashboard.php',
        ][$role] ?? 'lecturer/dashboard.php';
    }
}

if (current_user()) {
    redirect(scbs_home_for(current_user()['role']));
}

// ---------- School => Programmes ----------
$programmes = [
    'Computing, IT & Quantitative Sciences' => [
        'Bachelor of Computer Science with Honours',
        'Bachelor of Science with Honours (Information Technology)',
        'Bachelor of Science in Multimedia with Honours',
        'Bachelor of Science with Honours (Business Mathematics)',
        'Bachelor of Science in Decision Mathematics and Data Analytics with Honours (previously Decision Science)',
        'Bachelor of Science with Honours (Industrial Statistics)',
        'Bachelor of Education with Honours (Information Technology)',
    ],
    'Accounting, Finance & Business' => [
        'Bachelor of Accounting with Honours',
        'Bachelor in Accounting (Information System) with Honours',
        'Bachelor of Business Administration with Honours',
        'Bachelor of Business Administration (Golf Management) with Honours',
        'Bachelor in Logistics and Transportation Management with Honours (previously BBA Logistics and Transportation)',
        'Bachelor of Entrepreneurship with Honours',
        'Bachelor of Human Resource Management with Honours',
        'Bachelor of Marketing with Honours',
        'Bachelor of Operations Management with Honours',
        'Bachelor of Technology Management with Honours',
        'Bachelor of Finance with Honours',
        'Bachelor of Banking with Honours',
        'Bachelor of Islamic Finance and Banking with Honours',
        'Bachelor of Risk Management and Insurance with Honours',
        'Bachelor of Science Economics with Honours',
        'Bachelor of Science Agribusiness Management with Honours',
    ],
    'Law, Government & International Studies' => [
        'Bachelor of Law with Honours',
        'Bachelor of Philosophy, Law and Business with Honours',
        'Bachelor of Public Management with Honours',
        'Bachelor of Development Management with Honours',
        'Bachelor of International Affairs Management with Honours',
        'Bachelor of International Business Management with Honours',
    ],
    'Communication, Arts, Social Sciences & Education' => [
        'Bachelor of Communication with Honours',
        'Bachelor of Media Technology with Honours',
        'Bachelor of Creative Industry Management with Honours',
        'Bachelor of Arts in Linguistics and Information Technology with Honours',
        'Bachelor of Applied Linguistics and Business Administration with Honours',
        'Bachelor of Arts in Contemporary Literature and Creative Industry Management with Honours',
        'Bachelor of Applied History with Honours',
        'Bachelor of Counselling with Honours',
        'Bachelor of Social Work Management with Honours',
        'Bachelor of Hospitality Management with Honours',
        'Bachelor of Tourism Management with Honours',
        'Bachelor of Event Management with Honours',
        'Bachelor of Education with Honours (Accounting)',
        'Bachelor of Education with Honours (Business Management)',
        'Bachelor of Education with Honours (Guidance and Counselling)',
        'Bachelor of Education with Honours (Moral Education)',
    ],
    'Foundation & Executive / Diploma Pathways' => [
        'Foundation Programme in Management',
        'Executive Diploma in Business Management',
    ],
];

// Whitelist of valid values: "School | Programme"
$allowedProgrammes = [];
foreach ($programmes as $school => $list) {
    foreach ($list as $p) {
        $allowedProgrammes[] = $school . ' | ' . $p;
    }
}

$errors = [];
$fullName = $email = $studentId = $programme = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $fullName = trim($_POST['full_name'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $studentId = trim($_POST['student_id'] ?? '');
    $programme = trim($_POST['school_programme'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    if ($fullName === '' || mb_strlen($fullName) > 100) $errors[] = 'Enter your name (maximum 100 characters).';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) {
        $errors[] = 'Enter a valid email address.';
    } elseif (!preg_match('/^[^@\s]+@scbs\.uum\.edu\.my$/', $email)) {
        $errors[] = 'Only official UUM student emails ending with @scbs.uum.edu.my can be used to register.';
    }
    if ($studentId === '' || strlen($studentId) > 30) $errors[] = 'Enter your student ID.';
    if (!in_array($programme, $allowedProgrammes, true)) $errors[] = 'Select your school and programme.';
    if (mb_strlen($password) !== 8) $errors[] = 'Password must be exactly 8 characters.';
    if ($password !== $confirm) $errors[] = 'Password confirmation does not match.';

    if (!$errors) {
        try {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("INSERT INTO users (full_name,email,password,role,student_id,`School & Programme`) VALUES (?,?,?,'Student',?,?)");
            $stmt->bind_param('sssss', $fullName, $email, $hash, $studentId, $programme);
            $stmt->execute();
            set_flash('success', 'Registration successful. You can now log in.');
            redirect('login.php');
        } catch (mysqli_sql_exception $e) {
            if ($e->getCode() === 1062) $errors[] = 'That email address or student ID is already registered.';
            else { error_log($e->getMessage()); $errors[] = 'Registration could not be completed. Please try again.'; }
        }
    }
}
$pageTitle = 'Student registration'; $base = '';
require 'includes/header.php';
?>

<style>
    /* ===== UUM look: navy + gold ===== */
    body:has(.auth-page) .scbs-navbar > .container,
    body:has(.auth-page) .scbs-navbar > .container-fluid {
        width: 100%;
        max-width: none;
        padding-left: 5vw;
        padding-right: 5vw;
    }
    body:has(.auth-page) .scbs-navbar .navbar-nav { gap: 6px; align-items: center; }
    @media (min-width: 992px) {
        body:has(.auth-page) .scbs-navbar .navbar-collapse { justify-content: flex-end; }
    }

    .auth-page {
        --navy: #0f1f4b;
        --navy-2: #1a3270;
        --gold: #d9a826;
        --gold-dark: #a67c00;
        padding: 48px 5vw;
        display: flex;
        align-items: center;
        justify-content: center;
        background-image:
            linear-gradient(135deg, rgba(15, 31, 75, 0.90) 0%, rgba(30, 58, 95, 0.84) 58%, rgba(166, 124, 0, 0.70) 100%),
            url('dmas.jpg');
        background-size: cover;
        background-position: center;
        background-repeat: no-repeat;
    }

    .auth-card {
        width: 100%;
        max-width: none;
        display: grid;
        grid-template-columns: 1fr 1.12fr;
        border-radius: 20px;
        border-top: 5px solid var(--gold);
        background: #ffffff;
        box-shadow: 0 28px 60px rgba(0, 0, 0, 0.35);
    }

    /* ---------- Left panel ---------- */
    .auth-left {
        border-radius: 15px 0 0 15px;
        position: relative;
        padding: 40px 34px;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        text-align: center;
        color: #ffffff;
        background:
            radial-gradient(circle at 88% 6%, rgba(217, 168, 38, 0.30), transparent 46%),
            linear-gradient(165deg, var(--navy) 0%, var(--navy-2) 100%);
    }

    .auth-logo {
        width: 96px;
        height: 96px;
        object-fit: contain;
        margin-bottom: 14px;
        filter: drop-shadow(0 6px 14px rgba(0, 0, 0, 0.35));
    }

    .auth-eyebrow {
        display: inline-flex;
        align-items: center;
        gap: 10px;
        margin-bottom: 8px;
        font-size: 12px;
        font-weight: 700;
        letter-spacing: 0.14em;
        text-transform: uppercase;
        color: #f2cf66;
    }
    .auth-eyebrow::before,
    .auth-eyebrow::after {
        content: "";
        width: 22px;
        height: 2px;
        border-radius: 2px;
        background: var(--gold);
    }

    .auth-left h1 {
        margin: 0 0 10px;
        font-size: 29px;
        font-weight: 800;
        line-height: 1.2;
        color: #ffffff;
    }

    .auth-tagline {
        max-width: 330px;
        margin: 0 0 24px;
        font-size: 14.5px;
        color: rgba(255, 255, 255, 0.82);
    }

    .auth-illustration {
        display: block;
        width: 100%;
        max-width: 380px;
        height: 270px;
        padding: 0;
        object-fit: contain;
        background: transparent;
        border-radius: 0;
        box-shadow: none;
        filter: drop-shadow(0 0 1.5px rgba(255, 255, 255, 0.95)) drop-shadow(0 10px 18px rgba(0, 0, 0, 0.25));
    }

    .auth-points {
        list-style: none;
        display: flex;
        flex-wrap: wrap;
        justify-content: center;
        gap: 8px;
        margin: 22px 0 0;
        padding: 0;
    }
    .auth-points li {
        padding: 6px 12px;
        font-size: 12.5px;
        font-weight: 600;
        border-radius: 999px;
        color: #f6e3a6;
        background: rgba(255, 255, 255, 0.09);
        border: 1px solid rgba(242, 207, 102, 0.35);
    }

    /* ---------- Right panel ---------- */
    .auth-right { padding: 34px 46px 32px; background: #ffffff; border-radius: 0 15px 15px 0; }

    .step-indicator {
        display: flex;
        flex-direction: column;
        align-items: flex-end;
        gap: 6px;
        font-size: 13px;
        font-weight: 500;
        color: #475569;
        margin-bottom: 14px;
    }
    .step-bars { display: flex; gap: 6px; }
    .step-bars span { width: 84px; height: 5px; border-radius: 4px; background: #e2e8f0; }
    .step-bars span.active { background: var(--gold); }

    .auth-right h2 { font-size: 28px; font-weight: 800; color: var(--navy); margin-bottom: 4px; }
    .auth-sub { font-size: 14.5px; color: #64748b; margin-bottom: 22px; }
    .auth-right .form-label { font-size: 13.5px; font-weight: 600; color: #0f172a; margin-bottom: 6px; }

    .auth-right .form-control,
    .auth-right .form-select {
        padding: 11px 14px;
        font-size: 14.5px;
        color: #0f172a;
        border: 1px solid #cbd5e1;
        border-radius: 10px;
        background-color: #f8fafc;
        transition: border-color 0.15s, box-shadow 0.15s, background-color 0.15s;
    }
    .auth-right .form-select { padding-right: 40px; }
    .auth-right .form-control::placeholder { color: #94a3b8; }
    .auth-right .form-control:hover,
    .auth-right .form-select:hover { border-color: #94a3b8; }
    .auth-right .form-control:focus,
    .auth-right .form-select:focus {
        background-color: #ffffff;
        border-color: var(--navy);
        box-shadow: 0 0 0 4px rgba(217, 168, 38, 0.28);
    }

    /* ---------- School & programme dropdown ---------- */
    .sp { position: relative; }
    .sp-trigger {
        width: 100%;
        min-height: 52px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding: 8px 14px;
        text-align: left;
        color: #0f172a;
        background: #f8fafc;
        border: 1px solid #cbd5e1;
        border-radius: 10px;
        cursor: pointer;
        transition: border-color 0.15s, box-shadow 0.15s, background-color 0.15s;
    }
    .sp-trigger:hover { border-color: #94a3b8; }
    .sp.open .sp-trigger,
    .sp-trigger:focus-visible {
        outline: none;
        background: #ffffff;
        border-color: var(--navy);
        box-shadow: 0 0 0 4px rgba(217, 168, 38, 0.28);
    }
    .sp-trigger.is-invalid { border-color: #dc3545; background: #fff5f5; }

    .sp-value { display: flex; flex-direction: column; min-width: 0; line-height: 1.25; }
    .sp-value .sp-main {
        font-size: 14.5px;
        font-weight: 600;
        color: #0f172a;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .sp-value .sp-sub {
        margin-top: 2px;
        font-size: 12px;
        font-weight: 600;
        color: var(--gold-dark);
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .sp-value .sp-placeholder { font-size: 14.5px; color: #94a3b8; }
    .sp-chevron { flex: 0 0 auto; color: #64748b; transition: transform 0.2s ease; }
    .sp.open .sp-chevron { transform: rotate(180deg); color: var(--navy); }

    .sp-panel {
        position: absolute;
        left: 0;
        right: 0;
        top: calc(100% + 6px);
        z-index: 40;
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        box-shadow: 0 20px 44px rgba(15, 31, 75, 0.26);
        overflow: hidden;
    }
    .sp-panel.up { top: auto; bottom: calc(100% + 6px); }

    .sp-search {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 10px 14px;
        color: #64748b;
        background: #f8fafc;
        border-bottom: 1px solid #e8edf3;
    }
    .sp-search input {
        flex: 1;
        min-width: 0;
        border: 0;
        outline: none;
        background: transparent;
        font-size: 14px;
        color: #0f172a;
    }
    .sp-search input::placeholder { color: #94a3b8; }

    .sp-list { max-height: 300px; overflow-y: auto; padding: 4px 8px 8px; scrollbar-width: thin; }
    .sp-group-title {
        position: sticky;
        top: 0;
        z-index: 1;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        margin: 0 -8px;
        padding: 12px 18px 8px;
        font-size: 11.5px;
        font-weight: 800;
        letter-spacing: 0.07em;
        text-transform: uppercase;
        color: var(--navy);
        background: #ffffff;
    }
    .sp-group-name { display: inline-flex; align-items: center; gap: 8px; }
    .sp-group-name::before {
        content: "";
        width: 4px;
        height: 14px;
        border-radius: 2px;
        background: var(--gold);
    }
    .sp-count {
        flex: 0 0 auto;
        padding: 1px 8px;
        font-size: 11px;
        font-weight: 700;
        letter-spacing: 0;
        color: var(--gold-dark);
        background: #fbf1d3;
        border-radius: 999px;
    }

    .sp-option {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        margin-left: 10px;
        padding: 9px 12px;
        font-size: 13.5px;
        line-height: 1.35;
        color: #1e293b;
        border-radius: 8px;
        cursor: pointer;
    }
    .sp-option:hover,
    .sp-option.active { background: #f1f5fb; }
    .sp-option[aria-selected="true"] { background: #fbf1d3; color: var(--navy); font-weight: 700; }
    .sp-check { display: none; flex: 0 0 auto; color: var(--gold-dark); }
    .sp-option[aria-selected="true"] .sp-check { display: block; }
    .sp-empty { padding: 22px 12px; text-align: center; font-size: 13.5px; color: #94a3b8; }

    .field-hint { font-size: 12px; color: #64748b; margin-top: 5px; }

    .input-wrap { position: relative; }
    .input-wrap .form-control { padding-right: 44px; }
    .input-icon {
        position: absolute;
        right: 12px;
        top: 50%;
        transform: translateY(-50%);
        background: none;
        border: 0;
        padding: 4px;
        line-height: 0;
        color: #64748b;
        cursor: pointer;
    }
    .input-icon.toggle-pw:hover { color: var(--navy); }
    .field-error { font-size: 12px; font-weight: 600; color: #dc3545; margin-top: 5px; }
    .input-wrap.is-invalid .form-control { border-color: #dc3545; background-color: #fff5f5; }
    .input-wrap.is-invalid .form-control:focus { box-shadow: 0 0 0 4px rgba(220, 53, 69, 0.18); }
    .valid-tick { color: #16a34a; display: none; pointer-events: none; cursor: default; }
    .input-wrap.is-valid .valid-tick { display: block; }

    .auth-right .btn-primary {
        padding: 13px 24px;
        font-size: 15px;
        font-weight: 700;
        letter-spacing: 0.01em;
        background: var(--navy);
        border-color: var(--navy);
        border-radius: 10px;
        box-shadow: 0 6px 16px rgba(15, 31, 75, 0.28);
        transition: background 0.15s, transform 0.15s, box-shadow 0.15s;
    }
    .auth-right .btn-primary:hover {
        background: var(--navy-2);
        border-color: var(--navy-2);
        transform: translateY(-1px);
        box-shadow: 0 10px 22px rgba(15, 31, 75, 0.32);
    }

    .auth-login-link { margin-top: 16px; text-align: center; font-size: 14px; color: #475569; }
    .auth-login-link a { color: var(--navy); font-weight: 700; }
    .auth-right .alert { font-size: 13.5px; border-radius: 10px; }

    @media (max-width: 860px) {
        .auth-page { padding: 24px 5vw; }
        .auth-card { grid-template-columns: 1fr; }
        .auth-left { padding: 28px 22px; border-radius: 15px 15px 0 0; }
        .auth-logo { width: 68px; height: 68px; margin-bottom: 8px; }
        .auth-left h1 { font-size: 23px; }
        .auth-tagline { margin-bottom: 0; }
        .auth-illustration,
        .auth-points { display: none; }
        .auth-right { padding: 28px 22px; border-radius: 0 0 15px 15px; }
    }

    /* ===== Dark Mode (html.zr-dark) ===== */
    html.zr-dark .auth-page {
        background-image:
            linear-gradient(135deg, rgba(5, 10, 24, 0.95) 0%, rgba(11, 18, 32, 0.92) 58%, rgba(17, 24, 39, 0.90) 100%),
            url('dmas.jpg');
    }
    html.zr-dark .auth-card {
        background: #1f2937;
        border-top-color: var(--gold);
        box-shadow: 0 28px 60px rgba(0, 0, 0, 0.65);
    }
    html.zr-dark .auth-left {
        background:
            radial-gradient(circle at 88% 6%, rgba(217, 168, 38, 0.18), transparent 46%),
            linear-gradient(165deg, #0b1220 0%, #111827 100%);
    }
    html.zr-dark .auth-right { background: #1f2937; color: #f9fafb; }
    html.zr-dark .step-indicator { color: #9ca3af; }
    html.zr-dark .step-bars span { background: #374151; }
    html.zr-dark .step-bars span.active { background: var(--gold); }
    html.zr-dark .auth-right h2 { color: #f9fafb; }
    html.zr-dark .auth-sub,
    html.zr-dark .field-hint,
    html.zr-dark .auth-login-link { color: #9ca3af; }
    html.zr-dark .auth-right .form-label { color: #e5e7eb; }
    html.zr-dark .auth-right .form-control,
    html.zr-dark .auth-right .form-select {
        background-color: #374151 !important;
        color: #ffffff !important;
        border-color: #4b5563 !important;
    }
    html.zr-dark .auth-right .form-control:focus,
    html.zr-dark .auth-right .form-select:focus {
        background-color: #111827 !important;
        border-color: var(--gold);
        box-shadow: 0 0 0 4px rgba(217, 168, 38, 0.25);
    }
    html.zr-dark .input-icon.toggle-pw:hover { color: #f2cf66; }

    html.zr-dark .sp-trigger { background: #374151; border-color: #4b5563; color: #f9fafb; }
    html.zr-dark .sp-trigger:hover { border-color: #6b7280; }
    html.zr-dark .sp.open .sp-trigger,
    html.zr-dark .sp-trigger:focus-visible {
        background: #111827;
        border-color: var(--gold);
        box-shadow: 0 0 0 4px rgba(217, 168, 38, 0.25);
    }
    html.zr-dark .sp-trigger.is-invalid { border-color: #f87171; background: rgba(220, 53, 69, 0.16); }
    html.zr-dark .sp-value .sp-main { color: #f9fafb; }
    html.zr-dark .sp-value .sp-sub { color: #f2cf66; }
    html.zr-dark .sp-value .sp-placeholder,
    html.zr-dark .sp-chevron { color: #9ca3af; }
    html.zr-dark .sp.open .sp-chevron { color: #f2cf66; }
    html.zr-dark .sp-panel { background: #1f2937; border-color: #374151; box-shadow: 0 20px 44px rgba(0, 0, 0, 0.65); }
    html.zr-dark .sp-search { background: #111827; border-bottom-color: #374151; color: #9ca3af; }
    html.zr-dark .sp-search input { color: #f9fafb; }
    html.zr-dark .sp-group-title { background: #1f2937; color: #f2cf66; }
    html.zr-dark .sp-count { color: #f2cf66; background: rgba(217, 168, 38, 0.18); }
    html.zr-dark .sp-option { color: #e5e7eb; }
    html.zr-dark .sp-option:hover,
    html.zr-dark .sp-option.active { background: #374151; }
    html.zr-dark .sp-option[aria-selected="true"] { background: rgba(217, 168, 38, 0.22); color: #f2cf66; }
    html.zr-dark .sp-check,
    html.zr-dark .auth-login-link a { color: #f2cf66; }
    html.zr-dark .input-wrap.is-invalid .form-control { border-color: #f87171; background-color: rgba(220, 53, 69, 0.16) !important; }
    html.zr-dark .auth-right .btn-primary {
        background: linear-gradient(135deg, #d9a826 0%, #b88914 100%);
        border-color: var(--gold);
        color: #0b1220;
        box-shadow: 0 6px 16px rgba(0, 0, 0, 0.35);
    }
    html.zr-dark .auth-right .btn-primary:hover {
        background: linear-gradient(135deg, #f2cf66 0%, #d9a826 100%);
        border-color: #f2cf66;
        color: #0b1220;
    }
</style>

<div class="auth-page">
    <div class="auth-card">
        <!-- LEFT: branding + illustration -->
        <div class="auth-left">
            <img class="auth-logo" src="uum1.png" alt="UUM Logo" onerror="this.style.display='none'">
            <span class="auth-eyebrow">Universiti Utara Malaysia</span>
            <h1>UUM Consultation Portal</h1>
            <p class="auth-tagline">Book consultation sessions with your lecturers quickly and easily.</p>
            <img class="auth-illustration" src="consult.png" alt="Consultation illustration">
            <ul class="auth-points">
                <li>Browse available slots</li>
                <li>Track your bookings</li>
                <li>Online or face-to-face</li>
            </ul>
        </div>

        <!-- RIGHT: form -->
        <div class="auth-right">
            <div class="step-indicator">
                <span>Step 1 of 2: Create Account</span>
                <div class="step-bars"><span class="active"></span><span></span></div>
            </div>

            <h2>Create student account</h2>
            <p class="auth-sub">Register to request lecturer consultations.</p>

            <?php foreach ($errors as $error): ?>
                <div class="alert alert-danger py-2"><?= e($error) ?></div>
            <?php endforeach; ?>

            <form method="post" novalidate>
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

                <div class="row g-3">
                    <div class="col-md-7">
                        <label class="form-label" for="full_name">Full name</label>
                        <input class="form-control" id="full_name" name="full_name" maxlength="100"
                               placeholder="e.g., Muhammad Altamis" required value="<?= e($fullName) ?>">
                    </div>

                    <div class="col-md-5">
                        <label class="form-label" for="student_id">Student ID</label>
                        <input class="form-control" id="student_id" name="student_id" maxlength="30"
                               placeholder="e.g., 291234" required value="<?= e($studentId) ?>">
                    </div>

                    <div class="col-12">
                        <label class="form-label" for="email">University email</label>
                        <div class="input-wrap" id="emailWrap">
                            <input class="form-control" type="email" id="email" name="email" maxlength="150"
                                   placeholder="e.g., username@scbs.uum.edu.my" required
                                   pattern="[^@\s]+@scbs\.uum\.edu\.my" title="Use your official student email ending with @scbs.uum.edu.my"
                                   value="<?= e($email) ?>">
                            <span class="input-icon valid-tick">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                            </span>
                        </div>
                        <div class="field-hint" id="emailHint">Use your official student email (@scbs.uum.edu.my)</div>
                        <div class="field-error" id="emailError" hidden>Only @scbs.uum.edu.my email addresses are accepted.</div>
                    </div>

                    <div class="col-12">
                        <label class="form-label" id="spLabel">School &amp; programme</label>
                        <input type="hidden" name="school_programme" id="school_programme" value="<?= e($programme) ?>">

                        <div class="sp" id="spBox">
                            <button type="button" class="sp-trigger" id="spTrigger" aria-haspopup="listbox" aria-expanded="false" aria-labelledby="spLabel spValue">
                                <span class="sp-value" id="spValue"></span>
                                <svg class="sp-chevron" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"/></svg>
                            </button>

                            <div class="sp-panel" id="spPanel" hidden>
                                <div class="sp-search">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="7"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                                    <input type="text" id="spSearch" placeholder="Search school or programme..." autocomplete="off" aria-label="Search school or programme">
                                </div>

                                <div class="sp-list" id="spList" role="listbox">
                                    <?php foreach ($programmes as $school => $list): ?>
                                        <div class="sp-group">
                                            <div class="sp-group-title">
                                                <span class="sp-group-name"><?= e($school) ?></span>
                                                <span class="sp-count"><?= count($list) ?></span>
                                            </div>
                                            <?php foreach ($list as $p):
                                                $val = $school . ' | ' . $p; ?>
                                                <div class="sp-option" role="option"
                                                     data-value="<?= e($val) ?>"
                                                     data-school="<?= e($school) ?>"
                                                     data-name="<?= e($p) ?>"
                                                     aria-selected="<?= $programme === $val ? 'true' : 'false' ?>">
                                                    <span class="sp-name"><?= e($p) ?></span>
                                                    <svg class="sp-check" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endforeach; ?>
                                    <div class="sp-empty" id="spEmpty" hidden>No programme found</div>
                                </div>
                            </div>
                        </div>
                        <div class="field-hint">Choose the programme you are currently enrolled in</div>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label" for="password">Password</label>
                        <div class="input-wrap">
                            <input class="form-control" type="password" id="password" name="password"
                                   minlength="8" maxlength="8" placeholder="••••••••" required>
                            <button type="button" class="input-icon toggle-pw" data-target="password" aria-label="Show or hide password">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                            </button>
                        </div>
                        <div class="field-hint">Exactly 8 characters</div>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label" for="confirm_password">Confirm password</label>
                        <div class="input-wrap">
                            <input class="form-control" type="password" id="confirm_password" name="confirm_password"
                                   maxlength="8" placeholder="••••••••" required>
                            <button type="button" class="input-icon toggle-pw" data-target="confirm_password" aria-label="Show or hide password">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                            </button>
                        </div>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary w-100 mt-4">Create account</button>

                <p class="auth-login-link mb-0">Already registered? <a href="login.php">Login</a></p>
            </form>
        </div>
    </div>
</div>

<script>
    // Show / hide password
    document.querySelectorAll('.toggle-pw').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var input = document.getElementById(btn.dataset.target);
            input.type = input.type === 'password' ? 'text' : 'password';
        });
    });

    // Green tick when the email looks valid
    var email = document.getElementById('email');
    var emailWrap = document.getElementById('emailWrap');
    var emailError = document.getElementById('emailError');
    var emailHint = document.getElementById('emailHint');
    var emailPattern = /^[^@\s]+@scbs\.uum\.edu\.my$/i;

    function checkEmail() {
        var v = email.value.trim();
        var ok = emailPattern.test(v) && email.checkValidity();
        var bad = v !== '' && !ok;
        emailWrap.classList.toggle('is-valid', ok);
        emailWrap.classList.toggle('is-invalid', bad);
        emailError.hidden = !bad;
        emailHint.hidden = bad;
    }
    email.addEventListener('input', checkEmail);
    email.addEventListener('blur', checkEmail);
    checkEmail();

    document.querySelector('.auth-right form').addEventListener('submit', function (e) {
        var v = email.value.trim();
        if (v !== '' && !emailPattern.test(v)) {
            e.preventDefault();
            checkEmail();
            email.focus();
        }
    });

    // ---------- School & programme dropdown ----------
    (function () {
        var box = document.getElementById('spBox');
        var trigger = document.getElementById('spTrigger');
        var panel = document.getElementById('spPanel');
        var search = document.getElementById('spSearch');
        var list = document.getElementById('spList');
        var empty = document.getElementById('spEmpty');
        var valueEl = document.getElementById('spValue');
        var hidden = document.getElementById('school_programme');
        var options = Array.prototype.slice.call(list.querySelectorAll('.sp-option'));
        var groups = Array.prototype.slice.call(list.querySelectorAll('.sp-group'));
        var active = null;

        function renderValue() {
            valueEl.textContent = '';
            var cur = options.filter(function (o) { return o.dataset.value === hidden.value; })[0];
            if (cur) {
                var main = document.createElement('span');
                main.className = 'sp-main';
                main.textContent = cur.dataset.name;
                var sub = document.createElement('span');
                sub.className = 'sp-sub';
                sub.textContent = cur.dataset.school;
                valueEl.appendChild(main);
                valueEl.appendChild(sub);
            } else {
                var ph = document.createElement('span');
                ph.className = 'sp-placeholder';
                ph.textContent = 'Select your school and programme';
                valueEl.appendChild(ph);
            }
            options.forEach(function (o) {
                o.setAttribute('aria-selected', o.dataset.value === hidden.value ? 'true' : 'false');
            });
        }

        function visible() { return options.filter(function (o) { return !o.hidden; }); }

        function setActive(opt) {
            if (active) active.classList.remove('active');
            active = opt;
            if (active) {
                active.classList.add('active');
                active.scrollIntoView({ block: 'nearest' });
            }
        }

        function filter(q) {
            q = q.trim().toLowerCase();
            options.forEach(function (o) {
                var hit = q === '' || o.dataset.name.toLowerCase().indexOf(q) > -1 || o.dataset.school.toLowerCase().indexOf(q) > -1;
                o.hidden = !hit;
            });
            groups.forEach(function (g) {
                g.hidden = !g.querySelector('.sp-option:not([hidden])');
            });
            empty.hidden = visible().length > 0;
        }

        function openPanel() {
            box.classList.add('open');
            panel.hidden = false;
            trigger.setAttribute('aria-expanded', 'true');
            search.value = '';
            filter('');
            search.focus();
            var cur = options.filter(function (o) { return o.dataset.value === hidden.value; })[0] || visible()[0];
            setActive(cur || null);
        }

        function closePanel() {
            box.classList.remove('open');
            panel.hidden = true;
            trigger.setAttribute('aria-expanded', 'false');
        }

        trigger.addEventListener('click', function () {
            if (panel.hidden) openPanel();
            else closePanel();
        });

        search.addEventListener('input', function () {
            filter(search.value);
            setActive(visible()[0] || null);
        });

        options.forEach(function (opt) {
            opt.addEventListener('click', function () {
                hidden.value = opt.dataset.value;
                trigger.classList.remove('is-invalid');
                renderValue();
                closePanel();
                trigger.focus();
            });
        });

        document.addEventListener('click', function (e) {
            if (!box.contains(e.target)) closePanel();
        });

        document.addEventListener('keydown', function (e) {
            if (panel.hidden) return;
            var vis = visible();
            var idx = vis.indexOf(active);
            if (e.key === 'Escape') { closePanel(); trigger.focus(); }
            else if (e.key === 'ArrowDown') { e.preventDefault(); setActive(vis[(idx + 1) % vis.length] || null); }
            else if (e.key === 'ArrowUp') { e.preventDefault(); setActive(vis[(idx - 1 + vis.length) % vis.length] || null); }
            else if (e.key === 'Enter' && active) { e.preventDefault(); active.click(); }
        });

        renderValue();
    })();
</script>

<?php require 'includes/footer.php'; ?>

// M6: Restrict student registration/login to @scbs.uum.edu.my domain and highlight invalid input
