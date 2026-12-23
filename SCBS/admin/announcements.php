<?php
require_once '../config/database.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';
require_once '../includes/admin_ui.php';
require_admin();

$audiences = [
    'all'      => ['label' => 'Everyone (students & lecturers)', 'roles' => ['Student', 'Lecturer']],
    'students' => ['label' => 'All students',                      'roles' => ['Student']],
    'lecturers'=> ['label' => 'All lecturers',                     'roles' => ['Lecturer']],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $aud = $_POST['audience'] ?? '';
    $msg = trim(preg_replace('/\s+/', ' ', $_POST['message'] ?? ''));

    try {
        if (!isset($audiences[$aud])) throw new RuntimeException('Choose who should receive the announcement.');
        if (mb_strlen($msg) < 5) throw new RuntimeException('Write a message of at least 5 characters.');
        if (mb_strlen($msg) > 300) throw new RuntimeException('The message is too long (maximum 300 characters).');

        $roles = $audiences[$aud]['roles'];
        $in = implode(',', array_fill(0, count($roles), '?'));
        $text = 'Announcement: ' . $msg;
        $params = array_merge([$text], $roles);
        $st = $conn->prepare("INSERT INTO notifications (user_id, message) SELECT user_id, ? FROM users WHERE role IN ($in)");
        $st->bind_param(str_repeat('s', count($params)), ...$params);
        $st->execute();
        set_flash('success', 'Announcement sent to ' . $st->affected_rows . ' user' . ($st->affected_rows === 1 ? '' : 's') . '.');
    } catch (RuntimeException $e) {
        set_flash('warning', $e->getMessage());
    } catch (Throwable $e) {
        error_log($e->getMessage());
        set_flash('warning', 'Unable to send the announcement. Please try again.');
    }
    redirect('announcements.php');
}

$recent = ad_rows($conn, "SELECT message, MIN(created_at) sent_at, COUNT(*) recipients, SUM(is_read) read_count FROM notifications WHERE message LIKE 'Announcement: %' GROUP BY message ORDER BY sent_at DESC LIMIT 10");
$counts = ['Student' => 0, 'Lecturer' => 0];
foreach (ad_rows($conn, "SELECT role, COUNT(*) c FROM users WHERE role IN ('Student','Lecturer') GROUP BY role") as $r) $counts[$r['role']] = (int)$r['c'];

$pageTitle = 'Announcements'; $base = '../'; require '../includes/header.php';
?>

<div class="dashboard-layout">
  <aside><?php require '../includes/sidebar.php'; ?></aside>
  <section class="dashboard-main">

    <div class="ad-head">
      <span class="eyebrow">ADMIN PORTAL</span>
      <h2 class="fw-bold mt-2">Announcements</h2>
      <p class="text-secondary mb-0">Send a notification to every student, every lecturer, or both. It appears under their bell icon.</p>
    </div>

    <div class="content-card p-4 mb-4">
      <form method="post" id="annForm" data-confirm-title="Send this announcement?" data-confirm-text="Everyone in the selected group will receive this notification immediately." data-confirm-tone="primary" data-confirm-ok="Yes, send">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

        <label class="form-label fw-semibold">Send to</label>
        <div class="d-flex flex-wrap gap-2 mb-3">
          <?php foreach ($audiences as $key => $a): ?>
            <label class="ad-pill-radio">
              <input type="radio" name="audience" value="<?= $key ?>" <?= $key === 'all' ? 'checked' : '' ?>>
              <span><?= e($a['label']) ?></span>
            </label>
          <?php endforeach; ?>
        </div>
        <div class="text-secondary small mb-3">Currently <?= $counts['Student'] ?> students and <?= $counts['Lecturer'] ?> lecturers.</div>

        <label class="form-label fw-semibold" for="annMsg">Message</label>
        <textarea class="form-control" id="annMsg" name="message" rows="3" maxlength="300" required placeholder="e.g. The system will be unavailable on Saturday from 2 AM to 4 AM for maintenance."></textarea>
        <div class="text-end text-secondary small mt-1"><span id="annCount">0</span> / 300</div>

        <button class="ad-btn mt-2" type="submit"><i class="bi bi-megaphone-fill"></i> Send announcement</button>
      </form>
    </div>

    <h5 class="fw-bold mb-3">Recent announcements</h5>
    <div class="content-card table-responsive">
      <table class="table align-middle ad-table mb-0">
        <thead><tr><th>Message</th><th>Sent</th><th>Recipients</th><th>Read</th></tr></thead>
        <tbody>
          <?php if ($recent): foreach ($recent as $r): $recip = (int)$r['recipients']; ?>
            <tr>
              <td><?= e(preg_replace('/^Announcement:\s*/', '', $r['message'])) ?></td>
              <td class="nowrap"><?= e(substr($r['sent_at'], 0, 16)) ?></td>
              <td><?= $recip ?></td>
              <td><?= (int)$r['read_count'] ?> <span class="text-secondary">(<?= $recip > 0 ? (int)round($r['read_count'] / $recip * 100) : 0 ?>%)</span></td>
            </tr>
          <?php endforeach; else: ?>
            <tr><td colspan="4" class="ad-empty">No announcements sent yet.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>

  </section>
</div>

<style>
  .ad-pill-radio input { position: absolute; opacity: 0; pointer-events: none; }
  .ad-pill-radio span { display: inline-block; padding: 9px 18px; font-size: 0.86rem; font-weight: 700; color: #5b6b94; background: #f1f4fb; border: 2px solid transparent; border-radius: 999px; cursor: pointer; transition: all 0.15s; }
  .ad-pill-radio input:checked + span { color: #fff; background: #0f1f4b; box-shadow: 0 6px 14px rgba(15, 31, 75, 0.25); }
  .ad-pill-radio input:focus-visible + span { border-color: #d9a826; }
  .ad-pill-radio { position: relative; margin: 0; }
</style>
<script>
  (function () {
    var ta = document.getElementById('annMsg'), c = document.getElementById('annCount');
    function upd() { c.textContent = ta.value.length; }
    ta.addEventListener('input', upd); upd();
  })();
</script>

<?php admin_ui_assets(); ?>
<?php require '../includes/footer.php'; ?>