<?php
require_once '../config/database.php';
require_once '../includes/auth.php';
require_student();
$userId = (int)current_user()['user_id'];

$stmt = $conn->prepare("SELECT status, COUNT(*) total FROM bookings WHERE student_id=? GROUP BY status");
$stmt->bind_param('i', $userId); $stmt->execute();
$counts = ['Pending'=>0,'Approved'=>0,'Rejected'=>0,'Completed'=>0,'Cancelled'=>0];
foreach ($stmt->get_result() as $r) $counts[$r['status']] = (int)$r['total'];

$stmt = $conn->prepare("SELECT b.booking_id,b.status,s.consultation_date,s.start_time,s.end_time,s.consultation_type,u.full_name lecturer FROM bookings b JOIN consultation_slots s ON s.slot_id=b.slot_id JOIN users u ON u.user_id=s.lecturer_id WHERE b.student_id=? ORDER BY s.consultation_date DESC,s.start_time DESC LIMIT 5");
$stmt->bind_param('i', $userId); $stmt->execute(); $recent = $stmt->get_result();

$statMeta = [
  'Pending'   => ['icon' => 'bi-hourglass-split', 'class' => 'stat-pending'],
  'Approved'  => ['icon' => 'bi-check-circle',    'class' => 'stat-approved'],
  'Completed' => ['icon' => 'bi-journal-check',   'class' => 'stat-completed'],
  'Rejected'  => ['icon' => 'bi-x-circle',        'class' => 'stat-rejected'],
];

$pageTitle = 'Student dashboard'; $base = '../'; require '../includes/header.php';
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
</style>

<div class="dashboard-layout">
  <aside><?php require '../includes/sidebar.php'; ?></aside>
  <section class="dashboard-main">
    <div class="mb-4">
      <span class="eyebrow">STUDENT PORTAL</span>
      <h2 class="fw-bold mt-2">Your dashboard</h2>
      <p class="text-secondary">Manage your consultation sessions in one place.</p>
    </div>

    <div class="row g-4 mb-4">
      <?php foreach ($statMeta as $s => $meta): ?>
        <div class="col-6 col-xl-3">
          <div class="stat-card d-flex justify-content-between align-items-center">
            <div>
              <div class="text-secondary stat-label"><?= e($s) ?> bookings</div>
              <div class="stat-number"><?= $counts[$s] ?></div>
            </div>
            <div class="stat-icon <?= $meta['class'] ?>">
              <i class="bi <?= $meta['icon'] ?>"></i>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>

    <div class="d-flex justify-content-between align-items-center mb-3">
      <h5 class="fw-bold mb-0">Recent bookings</h5>
      <a href="my_bookings.php">View all</a>
    </div>

    <div class="content-card table-responsive">
      <table class="table align-middle">
        <thead>
          <tr><th>Lecturer</th><th>Date</th><th>Time</th><th>Type</th><th>Status</th></tr>
        </thead>
        <tbody>
          <?php if ($recent->num_rows): while ($r = $recent->fetch_assoc()): ?>
            <tr>
              <td><?= e($r['lecturer']) ?></td>
              <td><?= e($r['consultation_date']) ?></td>
              <td><?= e(substr($r['start_time'],0,5)) ?>–<?= e(substr($r['end_time'],0,5)) ?></td>
              <td><?= e($r['consultation_type']) ?></td>
              <td><?= status_badge($r['status']) ?></td>
            </tr>
          <?php endwhile; else: ?>
            <tr>
              <td colspan="5" class="text-center text-secondary py-4">
                No bookings yet. <a href="available_slots.php">Find a consultation slot</a>.
              </td>
            </tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>

    <a class="btn btn-primary mt-3" href="available_slots.php">Browse available slots</a>
  </section>
</div>
<?php require '../includes/footer.php'; ?>