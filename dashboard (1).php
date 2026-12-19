<?php
require_once '../config/database.php';
require_once '../includes/auth.php';
require_lecturer();
$uid = (int)current_user()['user_id'];

$st = $conn->prepare("SELECT b.status, COUNT(*) total FROM bookings b JOIN consultation_slots s ON s.slot_id=b.slot_id WHERE s.lecturer_id=? GROUP BY b.status");
$st->bind_param('i', $uid); $st->execute();
$counts = ['Pending'=>0,'Approved'=>0,'Rejected'=>0,'Completed'=>0];
foreach ($st->get_result() as $r) $counts[$r['status']] = (int)$r['total'];

$st = $conn->prepare("SELECT b.booking_id,b.status,b.booking_reason,s.consultation_date,s.start_time,s.end_time,u.full_name student FROM bookings b JOIN consultation_slots s ON s.slot_id=b.slot_id JOIN users u ON u.user_id=b.student_id WHERE s.lecturer_id=? ORDER BY b.created_at DESC LIMIT 8");
$st->bind_param('i', $uid); $st->execute(); $rows = $st->get_result();

$statMeta = [
  'Pending'   => ['icon' => 'bi-hourglass-split', 'class' => 'stat-pending'],
  'Approved'  => ['icon' => 'bi-check-circle',    'class' => 'stat-approved'],
  'Completed' => ['icon' => 'bi-journal-check',   'class' => 'stat-completed'],
  'Rejected'  => ['icon' => 'bi-x-circle',        'class' => 'stat-rejected'],
];

$pageTitle = 'Lecturer dashboard'; $base = '../'; require '../includes/header.php';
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
    <span class="eyebrow">LECTURER PORTAL</span>
    <h2 class="fw-bold mt-2">Lecturer dashboard</h2>
    <p class="text-secondary">Manage your consultation availability and student requests.</p>

    <div class="row g-4 mb-4">
      <?php foreach ($statMeta as $s => $meta): ?>
        <div class="col-6 col-xl-3">
          <div class="stat-card d-flex justify-content-between align-items-center">
            <div>
              <div class="text-secondary stat-label"><?= e($s) ?> requests</div>
              <div class="stat-number"><?= $counts[$s] ?></div>
            </div>
            <div class="stat-icon <?= $meta['class'] ?>">
              <i class="bi <?= $meta['icon'] ?>"></i>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>

    <div class="d-flex justify-content-between mb-3">
      <h5 class="fw-bold">Recent requests</h5>
      <a href="booking_requests.php">Manage requests</a>
    </div>

    <div class="content-card table-responsive">
      <table class="table align-middle">
        <thead>
          <tr><th>Student</th><th>Date</th><th>Reason</th><th>Status</th><th></th></tr>
        </thead>
        <tbody>
          <?php if ($rows->num_rows): while ($r = $rows->fetch_assoc()): ?>
            <tr>
              <td><?= e($r['student']) ?></td>
              <td><?= e($r['consultation_date']) ?></td>
              <td><?= e(mb_strimwidth($r['booking_reason'], 0, 55, '…')) ?></td>
              <td><?= status_badge($r['status']) ?></td>
              <td><a href="consultation_details.php?id=<?= (int)$r['booking_id'] ?>">View</a></td>
            </tr>
          <?php endwhile; else: ?>
            <tr><td colspan="5" class="text-center text-secondary">No consultation requests yet.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>

    <a class="btn btn-primary mt-3" href="create_slot.php">Create consultation slot</a>
  </section>
</div>
<?php require '../includes/footer.php'; ?>