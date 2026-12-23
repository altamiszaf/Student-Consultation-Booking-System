<?php
require_once '../config/database.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';
require_once '../includes/admin_ui.php';
require_admin();

$me = current_user();
$meId = (int)$me['user_id'];

// Adakah lajur is_active wujud? (lihat admin_upgrade.sql)
$hasActive = $conn->query("SHOW COLUMNS FROM users LIKE 'is_active'")->num_rows > 0;

/* ===================== TINDAKAN (POST) ===================== */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    $target = (int)($_POST['user_id'] ?? 0);
    $back = 'users.php' . ad_qs($_POST, ['q', 'role', 'status', 'page']);

    try {
        if ($action === 'create_lecturer') {
            $name = trim($_POST['full_name'] ?? '');
            $email = strtolower(trim($_POST['email'] ?? ''));
            $staff = trim($_POST['staff_id'] ?? '');
            $pass = $_POST['password'] ?? '';

            if ($name === '' || mb_strlen($name) > 100) throw new RuntimeException('Enter the lecturer\'s name (maximum 100 characters).');
            if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) throw new RuntimeException('Enter a valid email address.');
            if ($staff === '' || strlen($staff) > 30) throw new RuntimeException('Enter the staff ID (maximum 30 characters).');
            if ($pass !== '' && mb_strlen($pass) < 8) throw new RuntimeException('Password must be at least 8 characters, or leave it blank to generate one.');

            $generated = false;
            if ($pass === '') { $pass = ad_temp_password(); $generated = true; }
            $hash = password_hash($pass, PASSWORD_DEFAULT);

            $st = $conn->prepare("INSERT INTO users (full_name,email,password,role,staff_id,`School & Programme`) VALUES (?,?,?,'Lecturer',?,'0')");
            $st->bind_param('ssss', $name, $email, $hash, $staff);
            try {
                $st->execute();
            } catch (mysqli_sql_exception $e) {
                if ((int)$e->getCode() === 1062) throw new RuntimeException('That email address or staff ID is already registered.');
                throw $e;
            }
            set_flash('success', 'Lecturer account created for ' . $name . '.' . ($generated ? ' Temporary password: ' . $pass . ' (share it securely and ask them to change it).' : ''));

        } elseif ($action === 'reset_password') {
            $u = ad_row($conn, 'SELECT full_name FROM users WHERE user_id=?', 'i', [$target]);
            if (!$u) throw new RuntimeException('User not found.');
            $pass = ad_temp_password();
            $hash = password_hash($pass, PASSWORD_DEFAULT);
            $st = $conn->prepare('UPDATE users SET password=? WHERE user_id=?');
            $st->bind_param('si', $hash, $target); $st->execute();
            set_flash('success', 'Password reset for ' . $u['full_name'] . '. Temporary password: ' . $pass . ' (share it securely and ask them to change it).');

        } elseif ($action === 'set_active' && $hasActive) {
            if ($target === $meId) throw new RuntimeException('You cannot deactivate your own account.');
            $to = ((int)($_POST['to'] ?? 1)) === 1 ? 1 : 0;
            $u = ad_row($conn, 'SELECT full_name, role FROM users WHERE user_id=?', 'i', [$target]);
            if (!$u) throw new RuntimeException('User not found.');
            if ($to === 0 && $u['role'] === 'Admin') {
                $admins = (int)ad_row($conn, "SELECT COUNT(*) c FROM users WHERE role='Admin' AND is_active=1")['c'];
                if ($admins <= 1) throw new RuntimeException('At least one active administrator is required.');
            }
            $st = $conn->prepare('UPDATE users SET is_active=? WHERE user_id=?');
            $st->bind_param('ii', $to, $target); $st->execute();
            set_flash('success', $u['full_name'] . ($to ? ' has been activated.' : ' has been deactivated and can no longer log in.'));

        } elseif ($action === 'delete_user') {
            if ($target === $meId) throw new RuntimeException('You cannot delete your own account.');
            $u = ad_row($conn, 'SELECT full_name, role FROM users WHERE user_id=?', 'i', [$target]);
            if (!$u) throw new RuntimeException('User not found.');
            if ($u['role'] === 'Admin') {
                $admins = (int)ad_row($conn, "SELECT COUNT(*) c FROM users WHERE role='Admin'")['c'];
                if ($admins <= 1) throw new RuntimeException('The last administrator cannot be deleted.');
            }
            try {
                $st = $conn->prepare('DELETE FROM users WHERE user_id=?');
                $st->bind_param('i', $target); $st->execute();
            } catch (mysqli_sql_exception $e) {
                if ((int)$e->getCode() === 1451) throw new RuntimeException($u['full_name'] . ' has bookings or consultation slots and cannot be deleted.' . ($hasActive ? ' Deactivate the account instead.' : ''));
                throw $e;
            }
            set_flash('success', $u['full_name'] . ' has been deleted.');
        }
    } catch (RuntimeException $e) {
        set_flash('warning', $e->getMessage());
    } catch (Throwable $e) {
        error_log($e->getMessage());
        set_flash('warning', 'Something went wrong. Please try again.');
    }
    redirect($back);
}

/* ===================== SENARAI (GET) ===================== */
$q = trim($_GET['q'] ?? '');
$role = in_array($_GET['role'] ?? '', ['Student', 'Lecturer', 'Admin'], true) ? $_GET['role'] : '';
$status = $hasActive && in_array($_GET['status'] ?? '', ['active', 'inactive'], true) ? $_GET['status'] : '';
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 15;

$where = ['1=1']; $types = ''; $params = [];
if ($q !== '') {
    $where[] = '(full_name LIKE ? OR email LIKE ? OR student_id LIKE ? OR staff_id LIKE ?)';
    $like = '%' . $q . '%';
    $types .= 'ssss'; array_push($params, $like, $like, $like, $like);
}
if ($role !== '') { $where[] = 'role=?'; $types .= 's'; $params[] = $role; }
if ($status !== '') { $where[] = 'is_active=?'; $types .= 'i'; $params[] = $status === 'active' ? 1 : 0; }
$whereSql = implode(' AND ', $where);

$total = (int)ad_row($conn, "SELECT COUNT(*) c FROM users WHERE $whereSql", $types, $params)['c'];
$pages = max(1, (int)ceil($total / $perPage));
$page = min($page, $pages);
$offset = ($page - 1) * $perPage;

$cols = 'user_id, full_name, email, role, student_id, staff_id, created_at, `School & Programme` AS prog' . ($hasActive ? ', is_active' : '');
$users = ad_rows($conn, "SELECT $cols FROM users WHERE $whereSql ORDER BY FIELD(role,'Admin','Lecturer','Student'), full_name LIMIT $perPage OFFSET $offset", $types, $params);

$counts = ['Student' => 0, 'Lecturer' => 0, 'Admin' => 0];
foreach (ad_rows($conn, 'SELECT role, COUNT(*) c FROM users GROUP BY role') as $r) $counts[$r['role']] = (int)$r['c'];

$baseQs = ['q' => $q, 'role' => $role, 'status' => $status];
$hiddenCtx = '<input type="hidden" name="q" value="' . e($q) . '"><input type="hidden" name="role" value="' . e($role) . '"><input type="hidden" name="status" value="' . e($status) . '"><input type="hidden" name="page" value="' . $page . '">';

$pageTitle = 'Manage users'; $base = '../'; require '../includes/header.php';
?>

<div class="dashboard-layout">
  <aside><?php require '../includes/sidebar.php'; ?></aside>
  <section class="dashboard-main">

    <div class="ad-head">
      <span class="eyebrow">ADMIN PORTAL</span>
      <h2 class="fw-bold mt-2">Manage users</h2>
      <p class="text-secondary mb-0">View accounts, add lecturers, reset passwords and control access.</p>
    </div>

    <div class="row g-3 mb-4">
      <div class="col-6 col-xl-3"><div class="stat-card d-flex justify-content-between align-items-center"><div><div class="text-secondary small">Students</div><div class="stat-number"><?= $counts['Student'] ?></div></div><div class="stat-icon stat-completed"><i class="bi bi-mortarboard-fill"></i></div></div></div>
      <div class="col-6 col-xl-3"><div class="stat-card d-flex justify-content-between align-items-center"><div><div class="text-secondary small">Lecturers</div><div class="stat-number"><?= $counts['Lecturer'] ?></div></div><div class="stat-icon stat-approved"><i class="bi bi-person-workspace"></i></div></div></div>
      <div class="col-6 col-xl-3"><div class="stat-card d-flex justify-content-between align-items-center"><div><div class="text-secondary small">Admins</div><div class="stat-number"><?= $counts['Admin'] ?></div></div><div class="stat-icon stat-pending"><i class="bi bi-shield-lock-fill"></i></div></div></div>
      <div class="col-6 col-xl-3"><div class="stat-card d-flex justify-content-between align-items-center"><div><div class="text-secondary small">Total users</div><div class="stat-number"><?= array_sum($counts) ?></div></div><div class="stat-icon stat-rejected"><i class="bi bi-people-fill"></i></div></div></div>
    </div>

    <!-- Tambah pensyarah -->
    <details class="content-card mb-4 p-0">
      <summary class="d-flex align-items-center justify-content-between px-4 py-3" style="cursor:pointer; list-style:none;">
        <span class="fw-bold"><i class="bi bi-person-plus-fill me-2"></i>Add a lecturer account</span>
        <span class="text-secondary small">Click to expand</span>
      </summary>
      <form method="post" class="px-4 pb-4 pt-2" data-confirm-title="Create lecturer account?" data-confirm-text="A new lecturer account will be created with the details you entered." data-confirm-tone="primary" data-confirm-ok="Yes, create">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="action" value="create_lecturer">
        <?= $hiddenCtx ?>
        <div class="row g-3">
          <div class="col-md-6"><label class="form-label fw-semibold">Full name</label><input class="form-control" name="full_name" maxlength="100" required placeholder="e.g. Dr. Siti Aminah"></div>
          <div class="col-md-6"><label class="form-label fw-semibold">Email</label><input class="form-control" type="email" name="email" maxlength="150" required placeholder="lecturer@scbs.com"></div>
          <div class="col-md-6"><label class="form-label fw-semibold">Staff ID</label><input class="form-control" name="staff_id" maxlength="30" required placeholder="e.g. STAFF011"></div>
          <div class="col-md-6"><label class="form-label fw-semibold">Password <span class="text-secondary fw-normal">(optional)</span></label><input class="form-control" type="text" name="password" minlength="8" autocomplete="new-password" placeholder="Leave blank to generate one"></div>
        </div>
        <button class="ad-btn mt-3" type="submit"><i class="bi bi-plus-lg"></i> Create lecturer</button>
      </form>
    </details>

    <!-- Tapis -->
    <form class="ad-bar" method="get">
      <div class="grow"><label>Search</label><input class="form-control" type="search" name="q" value="<?= e($q) ?>" placeholder="Name, email, student ID or staff ID"></div>
      <div><label>Role</label>
        <select class="form-select" name="role">
          <option value="">All roles</option>
          <?php foreach (['Student', 'Lecturer', 'Admin'] as $r): ?><option value="<?= $r ?>" <?= $role === $r ? 'selected' : '' ?>><?= $r ?></option><?php endforeach; ?>
        </select>
      </div>
      <?php if ($hasActive): ?>
      <div><label>Status</label>
        <select class="form-select" name="status">
          <option value="">Any</option>
          <option value="active" <?= $status === 'active' ? 'selected' : '' ?>>Active</option>
          <option value="inactive" <?= $status === 'inactive' ? 'selected' : '' ?>>Deactivated</option>
        </select>
      </div>
      <?php endif; ?>
      <button class="ad-btn" type="submit"><i class="bi bi-funnel-fill"></i> Filter</button>
      <a class="ad-btn light" href="users.php">Reset</a>
    </form>

    <!-- Jadual -->
    <div class="content-card table-responsive">
      <table class="table align-middle ad-table mb-0">
        <thead><tr><th>User</th><th>Email</th><th>Role</th><th>School / programme</th><th>Joined</th><?php if ($hasActive): ?><th>Status</th><?php endif; ?><th>Actions</th></tr></thead>
        <tbody>
          <?php if ($users): foreach ($users as $u):
              $uid = (int)$u['user_id'];
              $isMe = $uid === $meId;
              $idText = $u['role'] === 'Student' ? $u['student_id'] : $u['staff_id'];
              $school = ($u['prog'] === '0' || $u['prog'] === '' || $u['prog'] === null) ? '' : explode(' | ', $u['prog'])[0];
              $active = $hasActive ? (int)$u['is_active'] === 1 : true; ?>
            <tr>
              <td><strong><?= e($u['full_name']) ?></strong><?php if ($isMe): ?> <span class="ad-pill warn">You</span><?php endif; ?><?php if ($idText): ?><span class="sub"><?= e($idText) ?></span><?php endif; ?></td>
              <td><?= e($u['email']) ?></td>
              <td><span class="ad-pill <?= e($u['role']) ?>"><?= e($u['role']) ?></span></td>
              <td><?= $school !== '' ? e(mb_strimwidth($school, 0, 34, '…')) : '<span class="text-secondary">—</span>' ?></td>
              <td class="nowrap"><?= e(substr($u['created_at'], 0, 10)) ?></td>
              <?php if ($hasActive): ?><td><span class="ad-pill <?= $active ? 'on' : 'off' ?>"><?= $active ? 'Active' : 'Deactivated' ?></span></td><?php endif; ?>
              <td>
                <div class="ad-actions">
                  <form method="post" data-confirm-title="Reset password?" data-confirm-text="A new temporary password will be generated. The old password will stop working." data-confirm-detail="<?= e($u['full_name']) ?>" data-confirm-tone="warning" data-confirm-ok="Yes, reset">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="reset_password"><input type="hidden" name="user_id" value="<?= $uid ?>"><?= $hiddenCtx ?>
                    <button class="ad-mini" type="submit"><i class="bi bi-key-fill"></i> Reset password</button>
                  </form>
                  <?php if ($hasActive && !$isMe): ?>
                  <form method="post" data-confirm-title="<?= $active ? 'Deactivate account?' : 'Activate account?' ?>" data-confirm-text="<?= $active ? 'This user will no longer be able to log in. Their records are kept.' : 'This user will be able to log in again.' ?>" data-confirm-detail="<?= e($u['full_name']) ?>" data-confirm-tone="<?= $active ? 'warning' : 'success' ?>" data-confirm-ok="<?= $active ? 'Yes, deactivate' : 'Yes, activate' ?>">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="set_active"><input type="hidden" name="user_id" value="<?= $uid ?>"><input type="hidden" name="to" value="<?= $active ? 0 : 1 ?>"><?= $hiddenCtx ?>
                    <button class="ad-mini <?= $active ? '' : 'ok' ?>" type="submit"><?= $active ? 'Deactivate' : 'Activate' ?></button>
                  </form>
                  <?php endif; ?>
                  <?php if (!$isMe): ?>
                  <form method="post" data-confirm-title="Delete this user?" data-confirm-text="This permanently removes the account. Users with bookings or slots cannot be deleted." data-confirm-detail="<?= e($u['full_name']) ?>" data-confirm-tone="danger" data-confirm-ok="Yes, delete">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="delete_user"><input type="hidden" name="user_id" value="<?= $uid ?>"><?= $hiddenCtx ?>
                    <button class="ad-mini danger" type="submit"><i class="bi bi-trash3-fill"></i></button>
                  </form>
                  <?php endif; ?>
                </div>
              </td>
            </tr>
          <?php endforeach; else: ?>
            <tr><td colspan="<?= $hasActive ? 7 : 6 ?>" class="ad-empty">No users match your filters.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>

      <div class="ad-pager">
        <span>Showing <?= $total ? $offset + 1 : 0 ?>–<?= min($offset + $perPage, $total) ?> of <?= $total ?></span>
        <span>
          <?php for ($p = max(1, $page - 2); $p <= min($pages, $page + 2); $p++):
              $link = 'users.php' . ad_qs($baseQs + ['page' => $p], ['q', 'role', 'status', 'page']); ?>
            <?php if ($p === $page): ?><span class="cur"><?= $p ?></span><?php else: ?><a href="<?= e($link) ?>"><?= $p ?></a><?php endif; ?>
          <?php endfor; ?>
        </span>
      </div>
    </div>

  </section>
</div>

<?php admin_ui_assets(); ?>
<?php require '../includes/footer.php'; ?>