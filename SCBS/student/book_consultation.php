<?php
require_once '../config/database.php'; require_once '../includes/auth.php'; require_student();
$userId=(int)current_user()['user_id']; $slotId=(int)($_GET['slot_id'] ?? $_POST['slot_id'] ?? 0);
$stmt=$conn->prepare("SELECT s.*,u.full_name lecturer FROM consultation_slots s JOIN users u ON u.user_id=s.lecturer_id WHERE s.slot_id=? AND s.availability_status='Available' AND s.consultation_date>=CURDATE() AND NOT EXISTS (SELECT 1 FROM bookings b WHERE b.slot_id=s.slot_id AND b.status IN ('Pending','Approved','Completed'))");
$stmt->bind_param('i',$slotId); $stmt->execute(); $slot=$stmt->get_result()->fetch_assoc();

// Pelajar yang telah ditolak (Rejected) bagi slot ini tidak boleh menempah slot yang sama semula
$rejected=false;
if ($slotId>0) {
    $rj=$conn->prepare("SELECT 1 FROM bookings WHERE slot_id=? AND student_id=? AND status='Rejected' LIMIT 1");
    $rj->bind_param('ii',$slotId,$userId); $rj->execute();
    $rejected=(bool)$rj->get_result()->fetch_assoc();
}
if ($rejected) $slot=null;
$error='';
if ($_SERVER['REQUEST_METHOD']==='POST') {
    verify_csrf();
    $reason=trim($_POST['booking_reason'] ?? '');
    if ($reason==='') $error='Please explain briefly what you would like to discuss.';
    elseif ($rejected) { /* dijelaskan dalam kad di bawah */ }
    elseif (!$slot) $error='This consultation slot is no longer available. Please select another slot.';
    else {
        try {
            $conn->begin_transaction();
            $lock=$conn->prepare("SELECT slot_id FROM consultation_slots WHERE slot_id=? AND availability_status='Available' AND consultation_date>=CURDATE() FOR UPDATE");
            $lock->bind_param('i',$slotId); $lock->execute();
            if (!$lock->get_result()->fetch_assoc()) throw new RuntimeException('This consultation slot is no longer available. Please select another slot.');
            $ins=$conn->prepare("INSERT INTO bookings (student_id,slot_id,booking_reason,status) SELECT ?,?,?, 'Pending' WHERE NOT EXISTS (SELECT 1 FROM bookings WHERE slot_id=? AND status IN ('Pending','Approved','Completed')) AND NOT EXISTS (SELECT 1 FROM bookings WHERE slot_id=? AND student_id=? AND status='Rejected')");
            $ins->bind_param('iisiii',$userId,$slotId,$reason,$slotId,$slotId,$userId); $ins->execute();
            if ($ins->affected_rows !== 1) throw new RuntimeException('This consultation slot is no longer available. Please select another slot.');
            create_notification($conn,(int)$slot['lecturer_id'],'New consultation request from '.current_user()['full_name'].'.');
            $conn->commit();
            set_flash('success','Your consultation request has been submitted.');
            redirect('my_bookings.php');
        } catch (Throwable $e) {
            $conn->rollback();
            $error=$e instanceof RuntimeException ? $e->getMessage() : 'Unable to submit booking. Please try again.';
            if (!$e instanceof RuntimeException) error_log($e->getMessage());
        }
    }
}

// Ringkasan slot untuk pop-up pengesahan
if ($slot) {
    $isOnline = $slot['consultation_type'] !== 'Face-to-Face';
    $slotDate = date('D, d M Y', strtotime($slot['consultation_date']));
    $slotTime = substr($slot['start_time'], 0, 5) . '–' . substr($slot['end_time'], 0, 5);
    $slotMode = $isOnline ? 'Online' : 'Face-to-face' . (!empty($slot['location']) ? ' · ' . $slot['location'] : '');
}

$pageTitle='Request consultation'; $base='../'; require '../includes/header.php';
?>

<style>
  /* ===== Pop-up pengesahan ===== */
  .cf-overlay {
    position: fixed;
    inset: 0;
    z-index: 2000;
    display: none;
    align-items: center;
    justify-content: center;
    padding: 16px;
    background: rgba(8, 14, 36, 0.6);
    backdrop-filter: blur(4px);
  }
  .cf-overlay.show { display: flex; animation: cfFade 0.2s ease; }

  .cf-box {
    width: 100%;
    max-width: 470px;
    max-height: calc(100vh - 32px);
    overflow-y: auto;
    background: #fff;
    border-radius: 24px;
    border-top: 5px solid #d9a826;
    box-shadow: 0 30px 70px rgba(8, 14, 36, 0.4);
    animation: cfPop 0.26s cubic-bezier(.2,.8,.2,1);
  }
  .cf-head { padding: 28px 28px 8px; text-align: center; }
  .cf-icon {
    width: 66px; height: 66px;
    margin: 0 auto 14px;
    display: flex; align-items: center; justify-content: center;
    font-size: 1.9rem;
    color: #fff;
    background: linear-gradient(145deg, #1a3270, #0f1f4b);
    border-radius: 50%;
    box-shadow: 0 10px 22px rgba(15, 31, 75, 0.35), 0 0 0 6px #fbf1d3;
  }
  .cf-head h5 { margin: 0 0 6px; font-weight: 800; color: #0f1f4b; }
  .cf-head p  { margin: 0; font-size: 0.9rem; color: #64748b; }

  .cf-list { margin: 18px 28px 0; padding: 4px 0; list-style: none; border: 1px solid #e8ecf4; border-radius: 16px; background: #fbfcff; }
  .cf-list li { display: flex; align-items: flex-start; gap: 14px; padding: 12px 16px; }
  .cf-list li + li { border-top: 1px solid #eef1f8; }
  .cf-list .ico {
    flex: 0 0 34px; width: 34px; height: 34px;
    display: flex; align-items: center; justify-content: center;
    font-size: 1rem; color: #2f5bd8; background: #e6edff; border-radius: 10px;
  }
  .cf-list .lbl { display: block; font-size: 0.7rem; font-weight: 700; letter-spacing: 0.08em; text-transform: uppercase; color: #8a93ab; }
  .cf-list .val { display: block; font-size: 0.93rem; font-weight: 600; color: #0f172a; word-break: break-word; }

  .cf-reason {
    margin: 12px 28px 0;
    padding: 12px 16px;
    max-height: 120px;
    overflow-y: auto;
    font-size: 0.88rem;
    color: #334155;
    white-space: pre-wrap;
    word-break: break-word;
    background: #fbf1d3;
    border-left: 4px solid #d9a826;
    border-radius: 4px 12px 12px 4px;
  }
  .cf-reason small { display: block; margin-bottom: 4px; font-size: 0.7rem; font-weight: 700; letter-spacing: 0.08em; text-transform: uppercase; color: #8a6a00; }

  .cf-note { margin: 14px 28px 0; font-size: 0.8rem; color: #64748b; display: flex; gap: 8px; align-items: flex-start; }
  .cf-note i { color: #198754; }

  .cf-actions { display: flex; gap: 10px; padding: 22px 28px 26px; }
  .cf-actions .btn { flex: 1; padding: 12px 0; font-weight: 700; border-radius: 12px; }
  .cf-actions .cf-edit { color: #0f1f4b; background: #fff; border: 1px solid #cbd5e1; }
  .cf-actions .cf-edit:hover { background: #f1f4fb; }
  .cf-actions .cf-ok { color: #fff; background: #0f1f4b; border: 1px solid #0f1f4b; box-shadow: 0 8px 18px rgba(15, 31, 75, 0.3); }
  .cf-actions .cf-ok:hover { background: #1a3270; }
  .cf-actions .cf-ok:disabled { opacity: 0.85; cursor: wait; }

  .cf-spin { display: none; width: 16px; height: 16px; margin-right: 8px; border: 2px solid rgba(255,255,255,0.4); border-top-color: #fff; border-radius: 50%; vertical-align: -3px; animation: cfSpin 0.7s linear infinite; }
  .cf-ok.loading .cf-spin { display: inline-block; }

  .cf-counter { font-size: 0.75rem; color: #8a93ab; text-align: right; margin: -10px 0 14px; }
  .cf-error { display: none; margin: -8px 0 14px; font-size: 0.82rem; font-weight: 600; color: #dc3545; }
  textarea.is-invalid-reason { border-color: #dc3545; background: #fff5f5; }

  @keyframes cfFade { from { opacity: 0; } to { opacity: 1; } }
  @keyframes cfPop  { from { opacity: 0; transform: translateY(16px) scale(0.96); } to { opacity: 1; transform: none; } }
  @keyframes cfSpin { to { transform: rotate(360deg); } }
  @media (prefers-reduced-motion: reduce) { .cf-box, .cf-overlay.show, .cf-spin { animation: none; } }
</style>

<div class="dashboard-layout"><aside><?php require '../includes/sidebar.php'; ?></aside><section class="dashboard-main">
<h2 class="fw-bold">Request consultation</h2>
<?php if($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
<?php if($slot): ?><div class="content-card mb-3"><h5><?= e($slot['lecturer']) ?></h5><p class="mb-1"><?= e($slot['consultation_date']) ?> · <?= e(substr($slot['start_time'],0,5)) ?>–<?= e(substr($slot['end_time'],0,5)) ?></p><p class="mb-0 text-secondary"><?= e($slot['consultation_type']) ?><?= $slot['consultation_type']==='Face-to-Face' ? ' · '.e($slot['location']) : '' ?></p></div>
<div class="content-card"><form method="post" id="bookForm"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="slot_id" value="<?= $slotId ?>"><label class="form-label" for="booking_reason">Reason for consultation</label><textarea class="form-control mb-3" id="booking_reason" name="booking_reason" rows="4" required maxlength="2000" placeholder="Briefly describe what you need help with..."><?= e($_POST['booking_reason'] ?? '') ?></textarea>
<div class="cf-error" id="reasonError">Please explain briefly what you would like to discuss.</div>
<div class="cf-counter"><span id="reasonCount">0</span> / 2000</div>
<button class="btn btn-primary" type="submit">Submit request</button> <a class="btn btn-outline-secondary" href="available_slots.php">Back</a></form></div>
<?php elseif($rejected): ?><div class="content-card text-center py-4"><div style="font-size:2.6rem;color:#dc3545;"><i class="bi bi-x-circle-fill"></i></div><h5 class="fw-bold mt-2">You can't request this slot again</h5><p class="text-secondary mb-3">Your previous request for this slot was rejected by the lecturer. Please choose another available slot.</p><a class="btn btn-primary" href="available_slots.php">Browse other slots</a></div>
<?php else: ?><div class="content-card">This slot is unavailable. <a href="available_slots.php">Browse other slots</a>.</div><?php endif; ?>
</section></div>

<?php if($slot): ?>
<!-- Pop-up pengesahan -->
<div class="cf-overlay" id="cfOverlay" aria-hidden="true">
  <div class="cf-box" role="dialog" aria-modal="true" aria-labelledby="cfTitle" aria-describedby="cfDesc">
    <div class="cf-head">
      <div class="cf-icon"><i class="bi bi-send-check-fill"></i></div>
      <h5 id="cfTitle">Confirm your request</h5>
      <p id="cfDesc">Please review the details below before sending your request to <strong><?= e($slot['lecturer']) ?></strong>.</p>
    </div>

    <ul class="cf-list">
      <li><span class="ico"><i class="bi bi-person-badge-fill"></i></span><span><span class="lbl">Lecturer</span><span class="val"><?= e($slot['lecturer']) ?></span></span></li>
      <li><span class="ico"><i class="bi bi-calendar-event-fill"></i></span><span><span class="lbl">Date</span><span class="val"><?= e($slotDate) ?></span></span></li>
      <li><span class="ico"><i class="bi bi-clock-fill"></i></span><span><span class="lbl">Time</span><span class="val"><?= e($slotTime) ?></span></span></li>
      <li><span class="ico"><i class="bi <?= $isOnline ? 'bi-camera-video-fill' : 'bi-geo-alt-fill' ?>"></i></span><span><span class="lbl">Type</span><span class="val"><?= e($slotMode) ?></span></span></li>
    </ul>

    <div class="cf-reason"><small>Your reason</small><span id="cfReason"></span></div>

    <div class="cf-note"><i class="bi bi-info-circle-fill"></i><span>Your lecturer will be notified. You can follow the status in <strong>My bookings</strong>.</span></div>

    <div class="cf-actions">
      <button type="button" class="btn cf-edit" id="cfEdit">Edit request</button>
      <button type="button" class="btn cf-ok" id="cfOk"><span class="cf-spin"></span><span id="cfOkText">Yes, submit</span></button>
    </div>
  </div>
</div>

<script>
(function () {
  var form    = document.getElementById('bookForm');
  var ta      = document.getElementById('booking_reason');
  var err     = document.getElementById('reasonError');
  var count   = document.getElementById('reasonCount');
  var overlay = document.getElementById('cfOverlay');
  var okBtn   = document.getElementById('cfOk');
  var editBtn = document.getElementById('cfEdit');
  var confirmed = false;

  function updateCount() { count.textContent = ta.value.length; }
  ta.addEventListener('input', function () {
    updateCount();
    if (ta.value.trim() !== '') { err.style.display = 'none'; ta.classList.remove('is-invalid-reason'); }
  });
  updateCount();

  function openModal() {
    document.getElementById('cfReason').textContent = ta.value.trim();
    overlay.classList.add('show');
    overlay.setAttribute('aria-hidden', 'false');
    document.body.style.overflow = 'hidden';
    okBtn.focus();
  }
  function closeModal() {
    overlay.classList.remove('show');
    overlay.setAttribute('aria-hidden', 'true');
    document.body.style.overflow = '';
    ta.focus();
  }

  // Borang hanya dihantar selepas pelajar mengesahkan dalam pop-up
  form.addEventListener('submit', function (e) {
    if (confirmed) return;
    e.preventDefault();
    if (ta.value.trim() === '') {
      err.style.display = 'block';
      ta.classList.add('is-invalid-reason');
      ta.focus();
      return;
    }
    openModal();
  });

  okBtn.addEventListener('click', function () {
    confirmed = true;
    okBtn.disabled = true;
    editBtn.disabled = true;
    okBtn.classList.add('loading');
    document.getElementById('cfOkText').textContent = 'Submitting…';
    form.submit();
  });
  editBtn.addEventListener('click', closeModal);
  overlay.addEventListener('click', function (e) { if (e.target === overlay && !okBtn.disabled) closeModal(); });
  document.addEventListener('keydown', function (e) {
    if (!overlay.classList.contains('show')) return;
    if (e.key === 'Escape' && !okBtn.disabled) { closeModal(); return; }
    if (e.key === 'Tab') {                       // kekalkan fokus dalam pop-up
      var items = [editBtn, okBtn].filter(function (b) { return !b.disabled; });
      if (!items.length) return;
      var i = items.indexOf(document.activeElement);
      if (e.shiftKey && i <= 0) { e.preventDefault(); items[items.length - 1].focus(); }
      else if (!e.shiftKey && i === items.length - 1) { e.preventDefault(); items[0].focus(); }
    }
  });
})();
</script>
<?php endif; ?>

<?php require '../includes/footer.php'; ?>

// M2: Validate slot availability and handle active_slot_id constraint.
