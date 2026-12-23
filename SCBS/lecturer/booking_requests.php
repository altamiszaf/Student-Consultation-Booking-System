<?php
require_once '../config/database.php';
require_once '../includes/auth.php';
require_lecturer();
$uid = (int)current_user()['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $id = (int)($_POST['booking_id'] ?? 0);
    $action = $_POST['action'] ?? '';
    $newStatus = ['approve' => 'Approved', 'reject' => 'Rejected', 'complete' => 'Completed'][$action] ?? '';

    if ($newStatus !== '') {
        $conn->begin_transaction();
        try {
            $st = $conn->prepare("SELECT b.status,b.student_id,s.lecturer_id FROM bookings b JOIN consultation_slots s ON s.slot_id=b.slot_id WHERE b.booking_id=? FOR UPDATE");
            $st->bind_param('i', $id); $st->execute();
            $b = $st->get_result()->fetch_assoc();

            $allowed = $b && (int)$b['lecturer_id'] === $uid
                && ((($action === 'approve' || $action === 'reject') && $b['status'] === 'Pending')
                    || ($action === 'complete' && $b['status'] === 'Approved'));
            if (!$allowed) throw new RuntimeException('This status change is not allowed.');

            $up = $conn->prepare('UPDATE bookings SET status=? WHERE booking_id=?');
            $up->bind_param('si', $newStatus, $id); $up->execute();
            create_notification($conn, (int)$b['student_id'], 'Your consultation booking has been ' . $newStatus . '.');

            $conn->commit();
            set_flash('success', 'Booking status updated to ' . $newStatus . '.');
        } catch (Throwable $e) {
            $conn->rollback();
            set_flash('warning', $e->getMessage());
        }
    }
    redirect('booking_requests.php');
}

$st = $conn->prepare("SELECT b.*,s.consultation_date,s.start_time,s.end_time,s.consultation_type,u.full_name student FROM bookings b JOIN consultation_slots s ON s.slot_id=b.slot_id JOIN users u ON u.user_id=b.student_id WHERE s.lecturer_id=? ORDER BY FIELD(b.status,'Pending','Approved','Completed','Rejected','Cancelled'),s.consultation_date,s.start_time");
$st->bind_param('i', $uid); $st->execute(); $rows = $st->get_result();

$pageTitle = 'Booking requests'; $base = '../'; require '../includes/header.php';
?>

<style>
  /* Kemaskan lajur Schedule & Action */
  .action-cell   { white-space: nowrap; }
  .action-cell .btn { min-width: 76px; }
  .schedule-cell { white-space: nowrap; }

  .confirm-overlay {
    position: fixed;
    inset: 0;
    z-index: 2000;
    display: none;
    align-items: center;
    justify-content: center;
    padding: 16px;
    background: rgba(15, 25, 55, 0.55);
    backdrop-filter: blur(3px);
  }
  .confirm-overlay.show { display: flex; animation: cfFade 0.18s ease; }
  .confirm-box {
    width: 100%;
    max-width: 420px;
    background: #fff;
    border-radius: 20px;
    padding: 28px 26px 22px;
    text-align: center;
    box-shadow: 0 25px 60px rgba(10, 20, 50, 0.35);
    animation: cfPop 0.22s ease;
  }
  .confirm-icon {
    width: 64px;
    height: 64px;
    margin: 0 auto 16px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.9rem;
  }
  .confirm-icon.approve  { background: #e3f6ec; color: #198754; }
  .confirm-icon.reject   { background: #fde8ea; color: #dc3545; }
  .confirm-icon.complete { background: #e6edff; color: #2f5bd8; }
  .confirm-box h5 { font-weight: 700; color: #121c3a; margin-bottom: 8px; }
  .confirm-box p  { color: #5b6580; margin-bottom: 4px; }
  .confirm-detail {
    margin: 14px 0 20px;
    padding: 10px 14px;
    border-radius: 12px;
    background: #f5f7fc;
    font-size: 0.88rem;
    color: #3b4668;
  }
  .confirm-actions { display: flex; gap: 10px; }
  .confirm-actions .btn { flex: 1; padding: 10px 0; font-weight: 600; border-radius: 12px; }
  @keyframes cfFade { from { opacity: 0; } to { opacity: 1; } }
  @keyframes cfPop  { from { opacity: 0; transform: translateY(12px) scale(0.96); } to { opacity: 1; transform: none; } }
</style>

<div class="dashboard-layout">
  <aside><?php require '../includes/sidebar.php'; ?></aside>
  <section class="dashboard-main">
    <h2 class="fw-bold">Booking requests</h2>
    <p class="text-secondary">Approve, reject, or complete student consultations.</p>

    <div class="content-card table-responsive">
      <table class="table align-middle">
        <thead>
          <tr><th>Student</th><th>Schedule</th><th>Reason</th><th>Status</th><th>Action</th></tr>
        </thead>
        <tbody>
          <?php if ($rows->num_rows): while ($b = $rows->fetch_assoc()): ?>
            <tr>
              <td><?= e($b['student']) ?></td>
              <td class="schedule-cell">
                <?= e($b['consultation_date']) ?><br>
                <small><?= e(substr($b['start_time'],0,5)) ?>–<?= e(substr($b['end_time'],0,5)) ?></small>
              </td>
              <td><?= e(mb_strimwidth($b['booking_reason'], 0, 65, '…')) ?></td>
              <td><?= status_badge($b['status']) ?></td>
              <td class="action-cell">
                <?php if ($b['status'] === 'Pending' || $b['status'] === 'Approved'): ?>
                  <div class="d-flex gap-2 flex-nowrap">
                    <?php
                      $dataAttrs = 'data-id="' . (int)$b['booking_id'] . '"'
                                 . ' data-student="' . e($b['student']) . '"'
                                 . ' data-date="' . e($b['consultation_date']) . ' ' . e(substr($b['start_time'],0,5)) . '–' . e(substr($b['end_time'],0,5)) . '"';
                    ?>
                    <?php if ($b['status'] === 'Pending'): ?>
                      <button type="button" class="btn btn-sm btn-success js-confirm" data-action="approve" <?= $dataAttrs ?>>Approve</button>
                      <button type="button" class="btn btn-sm btn-outline-danger js-confirm" data-action="reject" <?= $dataAttrs ?>>Reject</button>
                    <?php else: ?>
                      <button type="button" class="btn btn-sm btn-primary js-confirm" data-action="complete" <?= $dataAttrs ?>>Complete</button>
                    <?php endif; ?>
                  </div>
                <?php else: ?>—<?php endif; ?>
              </td>
            </tr>
          <?php endwhile; else: ?>
            <tr><td colspan="5" class="text-center text-secondary">No booking requests.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </section>
</div>

<!-- Hidden form that is submitted after the lecturer confirms -->
<form method="post" id="actionForm" class="d-none">
  <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
  <input type="hidden" name="booking_id" id="fBookingId">
  <input type="hidden" name="action" id="fAction">
</form>

<!-- Confirmation pop-up -->
<div class="confirm-overlay" id="confirmOverlay" aria-hidden="true">
  <div class="confirm-box" role="dialog" aria-modal="true" aria-labelledby="cfTitle">
    <div class="confirm-icon" id="cfIcon"><i class="bi" id="cfIconI"></i></div>
    <h5 id="cfTitle"></h5>
    <p id="cfText"></p>
    <div class="confirm-detail" id="cfDetail"></div>
    <div class="confirm-actions">
      <button type="button" class="btn btn-light border" id="cfCancel">Cancel</button>
      <button type="button" class="btn" id="cfOk">Confirm</button>
    </div>
  </div>
</div>

<script>
(function () {
  var overlay = document.getElementById('confirmOverlay');
  var form    = document.getElementById('actionForm');
  var cfg = {
    approve:  { title: 'Approve this booking?',  text: 'The student will be notified that the consultation is approved.', icon: 'bi-check-circle', btn: 'btn-success', label: 'Yes, approve' },
    reject:   { title: 'Reject this booking?',   text: 'The student will be notified that the request was rejected.',     icon: 'bi-x-circle',     btn: 'btn-danger',  label: 'Yes, reject' },
    complete: { title: 'Mark as completed?',     text: 'This consultation will be marked as completed.',                  icon: 'bi-journal-check', btn: 'btn-primary', label: 'Yes, complete' }
  };
  var pending = null;

  function openModal(btn) {
    var a = btn.dataset.action, c = cfg[a];
    pending = { id: btn.dataset.id, action: a };

    document.getElementById('cfTitle').textContent  = c.title;
    document.getElementById('cfText').textContent   = c.text;
    document.getElementById('cfDetail').textContent = btn.dataset.student + ' · ' + btn.dataset.date;

    document.getElementById('cfIcon').className  = 'confirm-icon ' + a;
    document.getElementById('cfIconI').className = 'bi ' + c.icon;

    var ok = document.getElementById('cfOk');
    ok.className = 'btn ' + c.btn;
    ok.textContent = c.label;

    overlay.classList.add('show');
    overlay.setAttribute('aria-hidden', 'false');
  }

  function closeModal() {
    overlay.classList.remove('show');
    overlay.setAttribute('aria-hidden', 'true');
    pending = null;
  }

  document.querySelectorAll('.js-confirm').forEach(function (btn) {
    btn.addEventListener('click', function () { openModal(btn); });
  });

  document.getElementById('cfCancel').addEventListener('click', closeModal);
  overlay.addEventListener('click', function (e) { if (e.target === overlay) closeModal(); });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') closeModal(); });

  document.getElementById('cfOk').addEventListener('click', function () {
    if (!pending) return;
    document.getElementById('fBookingId').value = pending.id;
    document.getElementById('fAction').value    = pending.action;
    this.disabled = true;
    form.submit();
  });
})();
</script>

<?php require '../includes/footer.php'; ?>