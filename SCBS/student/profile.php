<?php
require_once '../config/database.php';
require_once '../includes/auth.php';
require_student();
if (session_status() === PHP_SESSION_NONE) session_start();

$userId = (int)current_user()['user_id'];
if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
$csrf = $_SESSION['csrf'];
$errors = []; $success = '';

function load_user(mysqli $conn, int $id): array {
    $stmt = $conn->prepare("SELECT user_id, full_name, email, student_id, created_at FROM users WHERE user_id=?");
    $stmt->bind_param('i', $id); $stmt->execute();
    return $stmt->get_result()->fetch_assoc();
}
$profile = load_user($conn, $userId);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($csrf, $_POST['csrf'] ?? '')) {
        $errors[] = 'Sesi tidak sah. Sila cuba lagi.';
    } elseif (($_POST['action'] ?? '') === 'profile') {
        $name  = trim($_POST['full_name'] ?? '');
        $email = strtolower(trim($_POST['email'] ?? ''));

        if ($name === '' || mb_strlen($name) > 100) $errors[] = 'Nama penuh diperlukan (maksimum 100 aksara).';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) $errors[] = 'Alamat e-mel tidak sah.';

        if (!$errors) {
            $stmt = $conn->prepare("SELECT 1 FROM users WHERE email=? AND user_id<>?");
            $stmt->bind_param('si', $email, $userId); $stmt->execute();
            if ($stmt->get_result()->num_rows) $errors[] = 'E-mel ini sudah digunakan oleh akaun lain.';
        }
        if (!$errors) {
            $stmt = $conn->prepare("UPDATE users SET full_name=?, email=? WHERE user_id=?");
            $stmt->bind_param('ssi', $name, $email, $userId); $stmt->execute();
            // Kemas kini session jika auth.php menyimpan nama/e-mel di sana
            if (isset($_SESSION['user']) && is_array($_SESSION['user'])) { $_SESSION['user']['full_name'] = $name; $_SESSION['user']['email'] = $email; }
            $success = 'Profil berjaya dikemas kini.';
        }
    } elseif (($_POST['action'] ?? '') === 'password') {
        $current = $_POST['current_password'] ?? '';
        $new     = $_POST['new_password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';

        $stmt = $conn->prepare("SELECT password FROM users WHERE user_id=?");
        $stmt->bind_param('i', $userId); $stmt->execute();
        $hash = $stmt->get_result()->fetch_assoc()['password'] ?? '';

        if (!password_verify($current, $hash)) $errors[] = 'Kata laluan semasa tidak betul.';
        if (strlen($new) < 8) $errors[] = 'Kata laluan baharu mesti sekurang-kurangnya 8 aksara.';
        if ($new !== $confirm) $errors[] = 'Pengesahan kata laluan tidak sepadan.';
        if (!$errors && password_verify($new, $hash)) $errors[] = 'Kata laluan baharu mesti berbeza daripada yang lama.';

        if (!$errors) {
            $newHash = password_hash($new, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("UPDATE users SET password=? WHERE user_id=?");
            $stmt->bind_param('si', $newHash, $userId); $stmt->execute();
            session_regenerate_id(true);
            $success = 'Kata laluan berjaya ditukar.';
        }
    }
    $profile = load_user($conn, $userId);
}

$pageTitle = 'My profile'; $base = '../'; require '../includes/header.php';
?>
<div class="dashboard-layout"><aside><?php require '../includes/sidebar.php'; ?></aside><section class="dashboard-main">
  <div class="mb-4"><span class="eyebrow">STUDENT PORTAL</span><h2 class="fw-bold mt-2">My profile</h2><p class="text-secondary">Urus maklumat akaun dan keselamatan anda.</p></div>

  <?php if ($success): ?><div class="alert alert-success"><?= e($success) ?></div><?php endif; ?>
  <?php if ($errors): ?><div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div><?php endif; ?>

  <div class="row g-4">
    <div class="col-lg-6">
      <form method="post" class="content-card p-4">
        <h5 class="fw-bold mb-3">Personal information</h5>
        <input type="hidden" name="csrf" value="<?= e($csrf) ?>"><input type="hidden" name="action" value="profile">
        <div class="mb-3"><label class="form-label">Student ID</label><input type="text" class="form-control" value="<?= e($profile['student_id']) ?>" disabled></div>
        <div class="mb-3"><label class="form-label">Full name</label><input type="text" name="full_name" class="form-control" maxlength="100" required value="<?= e($profile['full_name']) ?>"></div>
        <div class="mb-3"><label class="form-label">Email</label><input type="email" name="email" class="form-control" maxlength="150" required value="<?= e($profile['email']) ?>"></div>
        <div class="small text-secondary mb-3">Ahli sejak <?= e(date('d M Y', strtotime($profile['created_at']))) ?></div>
        <button class="btn btn-primary">Save changes</button>
      </form>
    </div>
    <div class="col-lg-6">
      <form method="post" class="content-card p-4" autocomplete="off">
        <h5 class="fw-bold mb-3">Change password</h5>
        <input type="hidden" name="csrf" value="<?= e($csrf) ?>"><input type="hidden" name="action" value="password">
        <div class="mb-3"><label class="form-label">Current password</label><input type="password" name="current_password" class="form-control" required autocomplete="current-password"></div>
        <div class="mb-3"><label class="form-label">New password</label><input type="password" name="new_password" class="form-control" minlength="8" required autocomplete="new-password"><div class="form-text">Minimum 8 aksara.</div></div>
        <div class="mb-3"><label class="form-label">Confirm new password</label><input type="password" name="confirm_password" class="form-control" minlength="8" required autocomplete="new-password"></div>
        <button class="btn btn-primary">Update password</button>
      </form>
    </div>
  </div>
</section></div>
<?php require '../includes/footer.php'; ?>