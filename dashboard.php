<?php
require_once '../config/database.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';

// Semakan akses Admin (dalam fail ini supaya tidak perlu fail tambahan)
if (!function_exists('require_admin')) {
    function require_admin(): void {
        $u = current_user();
        if (!$u) {
            header('Location: ../login.php');
            exit;
        }
        if (($u['role'] ?? '') !== 'Admin') {
            http_response_code(403);
            exit('You do not have permission to access this page.');
        }
    }
}
require_admin();

function scalar(mysqli $conn, string $sql): int {
    $row = $conn->query($sql)->fetch_assoc();
    return (int)array_values($row)[0];
}

$stats = [
    ['label' => 'Students',  'value' => scalar($conn, "SELECT COUNT(*) FROM users WHERE role='Student'"),  'icon' => 'bi-mortarboard-fill', 'class' => 'stat-completed'],
    ['label' => 'Lecturers', 'value' => scalar($conn, "SELECT COUNT(*) FROM users WHERE role='Lecturer'"), 'icon' => 'bi-person-workspace',  'class' => 'stat-approved'],
    ['label' => 'Slots',     'value' => scalar($conn, "SELECT COUNT(*) FROM consultation_slots"),         'icon' => 'bi-calendar-event',     'class' => 'stat-pending'],
    ['label' => 'Bookings',  'value' => scalar($conn, "SELECT COUNT(*) FROM bookings"),                   'icon' => 'bi-journal-check',      'class' => 'stat-rejected'],
];

// Bookings by status
$byStatus = ['Pending' => 0, 'Approved' => 0, 'Completed' => 0, 'Rejected' => 0, 'Cancelled' => 0];
foreach ($conn->query("SELECT status, COUNT(*) total FROM bookings GROUP BY status") as $r) {
    $byStatus[$r['status']] = (int)$r['total'];
}

// Latest users
$users = $conn->query("SELECT full_name, email, role, created_at FROM users ORDER BY created_at DESC LIMIT 10");

$pageTitle = 'Admin dashboard'; $base = '../'; require '../includes/header.php';
?>

<style>
  /* Kad statistik yang lebih besar */
  .dashboard-main .stat-card {
    padding: 30px 28px;
    min-height: 170px;
    border-radius: 22px;
    transition: transform 0.2s ease, box-shadow 0.2s ease;
  }
  .dashboard-main .stat-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 16px 32px rgba(17, 34, 80, 0.10);
  }
  .dashboard-main .stat-label { font-size: 1.05rem; font-weight: 500; }
  .dashboard-main .stat-number {
    font-size: 3.2rem;
    line-height: 1.1;
    margin-top: 10px;
  }
  .stat-icon {
    width: 72px;
    height: 72px;
    border-radius: 20px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 2.1rem;
    flex-shrink: 0;
  }
  .stat-pending   { background: #fff4db; color: #d98e04; }
  .stat-approved  { background: #e3f6ec; color: #198754; }
  .stat-completed { background: #e6edff; color: #2f5bd8; }
  .stat-rejected  { background: #fde8ea; color: #dc3545; }
  .status-chip { display: inline-flex; align-items: center; gap: 8px; margin: 0 14px 8px 0; }
</style>

<div class="dashboard-layout">
  <aside><?php require '../includes/sidebar.php'; ?></aside>
  <section class="dashboard-main">
    <div class="mb-4">
      <span class="eyebrow">ADMIN PORTAL</span>
      <h2 class="fw-bold mt-2">Admin dashboard</h2>
      <p class="text-secondary">Overview of users, slots and bookings in SCBS.</p>
    </div>

    <div class="row g-4 mb-4">
      <?php foreach ($stats as $s): ?>
        <div class="col-6 col-xl-3">
          <div class="stat-card d-flex justify-content-between align-items-center">
            <div>
              <div class="text-secondary stat-label"><?= e($s['label']) ?></div>
              <div class="stat-number"><?= (int)$s['value'] ?></div>
            </div>
            <div class="stat-icon <?= e($s['class']) ?>">
              <i class="bi <?= e($s['icon']) ?>"></i>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>

    <h5 class="fw-bold mb-3">Bookings by status</h5>
    <div class="content-card p-3 mb-4">
      <?php foreach ($byStatus as $status => $total): ?>
        <span class="status-chip"><?= status_badge($status) ?> <strong><?= $total ?></strong></span>
      <?php endforeach; ?>
    </div>

    <h5 class="fw-bold mb-3">Latest users</h5>
    <div class="content-card table-responsive">
      <table class="table align-middle mb-0">
        <thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Joined</th></tr></thead>
        <tbody>
          <?php while ($u = $users->fetch_assoc()): ?>
            <tr>
              <td><?= e($u['full_name']) ?></td>
              <td><?= e($u['email']) ?></td>
              <td>
                <?php
                  $badge = ['Admin' => 'text-bg-dark', 'Lecturer' => 'text-bg-info', 'Student' => 'text-bg-primary'][$u['role']] ?? 'text-bg-secondary';
                ?>
                <span class="badge <?= $badge ?>"><?= e($u['role']) ?></span>
              </td>
              <td class="text-nowrap"><?= e(substr($u['created_at'], 0, 10)) ?></td>
            </tr>
          <?php endwhile; ?>
        </tbody>
      </table>
    </div>
  </section>
</div>

<?php require '../includes/footer.php'; ?>