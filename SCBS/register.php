<?php
require_once 'config/database.php';
require_once 'includes/functions.php';

if (current_user()) {
    redirect(current_user()['role'] === 'Student' ? 'student/dashboard.php' : 'lecturer/dashboard.php');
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
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) $errors[] = 'Enter a valid email address.';
    if ($studentId === '' || strlen($studentId) > 30) $errors[] = 'Enter your student ID.';
    if (!in_array($programme, $allowedProgrammes, true)) $errors[] = 'Select your school and programme.';
    if (strlen($password) < 8) $errors[] = 'Password must contain at least 8 characters.';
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
    .auth-page {
        width: 100vw;
        margin-left: calc(50% - 50vw);
        min-height: calc(100vh - 70px);
        padding: 40px 24px;
        display: flex;
        align-items: center;
        justify-content: center;
        background: linear-gradient(135deg, #1e3a5f 0%, #2f6f8f 55%, #d9a826 100%);
    }

    .auth-card {
        width: 100%;
        max-width: 1080px; /* Lebarkan sedikit kad untuk memuatkan imej yang lebih besar */
        display: grid;
        grid-template-columns: 1fr 1.1fr;
        border-radius: 18px;
        overflow: hidden;
        background: #f8f9fc;
        box-shadow: 0 20px 50px rgba(0, 0, 0, 0.25);
    }

    /* ---------- Left panel ---------- */
    .auth-left {
        position: relative;
        background: #e6e8ee;
        padding: 40px 32px 40px; /* Ditambah ruang padding atas dan bawah */
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: space-between;
        text-align: center;
    }

    .auth-logo {
        position: absolute;
        top: 1px;
        left: 1px;
        width: 150px; /* Logo dibesarkan daripada 52px */
        height: 150px; /* Logo dibesarkan daripada 52px */
        object-fit: contain;
    }

    .auth-left h1 {
        margin-top: 110px; /* Ditinggikan kerana logo semakin besar */
        margin-bottom: 24px;
        font-size: 30px; /* Dibesarkan sedikit untuk nampak lebih ketara */
        font-weight: 800;
        color: #0f1f4b;
    }

    .auth-illustration {
        display: block;
        margin: auto;
        width: 100%;
        max-width: 440px; /* Diubah saiz maksimum daripada 360px */
        height: 360px; /* Diubah saiz daripada 300px untuk nampak lebih besar & padat */
        padding: 24px; /* Lebihan padding dalaman untuk keselesaan visual */
        object-fit: contain;
        background: #ffffff;
        border-radius: 20px; /* Rounded corners yang lebih moden & kemas */
        box-shadow: 0 12px 30px rgba(15, 31, 75, 0.08); /* Shadow yang lebih lembut */
    }

    /* ---------- Right panel ---------- */
    .auth-right { padding: 36px 48px 36px; }

    .step-indicator {
        display: flex;
        flex-direction: column;
        align-items: flex-end;
        gap: 6px;
        font-size: 13.5px;
        color: #1e293b;
        margin-bottom: 18px;
    }

    .step-bars { display: flex; gap: 6px; }
    .step-bars span { width: 84px; height: 5px; border-radius: 4px; background: #d6d9e0; }
    .step-bars span.active { background: #1447C6; }

    .auth-right h2 {
        font-size: 30px;
        font-weight: 800;
        color: #0f1f4b;
        margin-bottom: 4px;
    }

    .auth-sub { font-size: 14.5px; color: #475569; margin-bottom: 18px; }

    .auth-right .form-label {
        font-size: 14px;
        font-weight: 500;
        color: #0f172a;
        margin-bottom: 6px;
    }

    .auth-right .form-control,
    .auth-right .form-select {
        padding: 11px 14px;
        font-size: 14.5px;
        border: 1px solid #d3d7df;
        border-radius: 10px;
        background-color: #f1f2f6;
    }

    .auth-right .form-select { padding-right: 40px; }

    .auth-right .form-control:focus,
    .auth-right .form-select:focus {
        background-color: #fff;
        border-color: #3b82f6;
        box-shadow: 0 0 0 4px rgba(59, 130, 246, 0.18);
    }

    /* Placeholder colour for the select's first (empty) option */
    .auth-right .form-select.is-empty { color: #6c757d; }
    .auth-right .form-select option,
    .auth-right .form-select optgroup { color: #0f172a; }

    .field-hint { font-size: 12.5px; color: #475569; margin-top: 4px; }

    /* icon inside input (tick / eye) */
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
        color: #334155;
        cursor: pointer;
    }

    .valid-tick { color: #16a34a; display: none; pointer-events: none; cursor: default; }
    .input-wrap.is-valid .valid-tick { display: block; }

    .auth-right .btn-primary {
        padding: 12px 24px;
        font-size: 15px;
        font-weight: 600;
        background: #1447C6;
        border-color: #1447C6;
        border-radius: 10px;
        box-shadow: 0 4px 10px rgba(20, 71, 198, 0.3);
    }

    .auth-right .btn-primary:hover { background: #0f3aa3; border-color: #0f3aa3; }

    .auth-login-link { margin-top: 16px; text-align: center; font-size: 14px; color: #1e293b; }

    @media (max-width: 860px) {
        .auth-card { grid-template-columns: 1fr; }
        .auth-left { padding: 32px 24px 32px; gap: 24px; }
        .auth-logo { position: relative; top: 0; left: 0; margin-bottom: 8px; width: 68px; height: 68px; }
        .auth-left h1 { margin-top: 0; margin-bottom: 8px; font-size: 24px; }
        .auth-illustration {
            max-width: 320px;
            height: 260px;
            padding: 16px;
            margin: 0 auto;
        }
        .auth-right { padding: 32px 24px; }
    }
</style>

<div class="auth-page">
    <div class="auth-card">

        <!-- LEFT: branding + illustration -->
        <div class="auth-left">
            <img class="auth-logo" src="uum1.png" alt="UUM Logo">
            <h1>UUM Consultation Portal</h1>
            <img class="auth-illustration" src="consult.png" alt="Consultation illustration">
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

                <div class="mb-3">
                    <label class="form-label" for="full_name">Full name</label>
                    <input class="form-control" id="full_name" name="full_name" maxlength="100"
                           placeholder="e.g., Muhammad Altamis" required value="<?= e($fullName) ?>">
                </div>

                <div class="mb-3">
                    <label class="form-label" for="student_id">Student ID</label>
                    <input class="form-control" id="student_id" name="student_id" maxlength="30"
                           placeholder="e.g., 291234" required value="<?= e($studentId) ?>">
                </div>

                <div class="mb-3">
                    <label class="form-label" for="email">University email</label>
                    <div class="input-wrap" id="emailWrap">
                        <input class="form-control" type="email" id="email" name="email" maxlength="150"
                               placeholder="e.g., username@soc.uum.edu.my" required value="<?= e($email) ?>">
                        <span class="input-icon valid-tick">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                        </span>
                    </div>
                    <div class="field-hint">Use your official student email</div>
                </div>

                <div class="mb-3">
                    <label class="form-label" for="school_programme">School &amp; programme</label>
                    <select class="form-select <?= $programme === '' ? 'is-empty' : '' ?>" id="school_programme" name="school_programme" required>
                        <option value="" disabled <?= $programme === '' ? 'selected' : '' ?>>Select your school and programme</option>
                        <?php foreach ($programmes as $school => $list): ?>
                            <optgroup label="<?= e($school) ?>">
                                <?php foreach ($list as $p):
                                    $val = $school . ' | ' . $p; ?>
                                    <option value="<?= e($val) ?>" <?= $programme === $val ? 'selected' : '' ?>><?= e($p) ?></option>
                                <?php endforeach; ?>
                            </optgroup>
                        <?php endforeach; ?>
                    </select>
                    <div class="field-hint">Choose the programme you are currently enrolled in</div>
                </div>

                <div class="mb-3">
                    <label class="form-label" for="password">Password</label>
                    <div class="input-wrap">
                        <input class="form-control" type="password" id="password" name="password"
                               minlength="8" placeholder="••••••••" required>
                        <button type="button" class="input-icon toggle-pw" data-target="password" aria-label="Show or hide password">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                        </button>
                    </div>
                    <div class="field-hint">At least 8 characters</div>
                </div>

                <div class="mb-3">
                    <label class="form-label" for="confirm_password">Confirm password</label>
                    <div class="input-wrap">
                        <input class="form-control" type="password" id="confirm_password" name="confirm_password"
                               placeholder="••••••••" required>
                        <button type="button" class="input-icon toggle-pw" data-target="confirm_password" aria-label="Show or hide password">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                        </button>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary w-100">Create account</button>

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
    function checkEmail() {
        emailWrap.classList.toggle('is-valid', email.value.trim() !== '' && email.checkValidity());
    }
    email.addEventListener('input', checkEmail);
    checkEmail();

    // Grey text while the select still shows its placeholder
    var programmeSelect = document.getElementById('school_programme');
    function checkProgramme() {
        programmeSelect.classList.toggle('is-empty', programmeSelect.value === '');
    }
    programmeSelect.addEventListener('change', checkProgramme);
    checkProgramme();
</script>

<?php require 'includes/footer.php'; ?>