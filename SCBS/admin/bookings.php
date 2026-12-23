<?php
require_once '../config/database.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';
require_once '../includes/admin_ui.php';
require_admin();

/* ===================== TINDAKAN (POST) ===================== */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $id = (int)($_POST['booking_id'] ?? 0);
    $do = $_POST['do'] ?? '';
    $back = 'bookings.php' . ad_qs($_POST, ['status', 'lecturer', 'from', 'to', 'q', 'attention', 'page']);

    $newStatus = ['complete' => 'Completed', 'cancel' => 'Cancelled'][$do] ?? '';
    if ($newStatus !== '') {
        $conn->begin_transaction();
        try {
            $st = $conn->prepare("SELECT b.status, b.student_id, s.lecturer_id, s.consultation_date, s.start_time, u.full_name student FROM bookings b JOIN consultation_slots s ON s.slot_id=b.slot_id JOIN users u ON u.user_id=b.student_id WHERE b.booking_id=? FOR UPDATE");
            $st->bind_param('i', $id); $st->execute();
            $b = $st->get_result()->fetch_assoc();
            if (!$b) throw new RuntimeException('Booking not found.');

            $allowed = ($do === 'complete' && $b['status'] === 'Approved')
                    || ($do === 'cancel' && in_array($b['status'], ['Pending', 'Approved'], true));
            if (!$allowed) throw new RuntimeException('This status change is not allowed for a ' . $b['status'] . ' booking.');

            $up = $conn->prepare('UPDATE bookings SET status=? WHERE booking_id=?');
            $up->bind_param('si', $newStatus, $id); $up->execute();

            $when = date('d M Y', strtotime($b['consultation_date'])) . ', ' . substr($b['start_time'], 0, 5);
            if ($do === 'cancel') {
                create_notification($conn, (int)$b['student_id'], 'Your consultation booking on ' . $when . ' was cancelled by the administrator.');
                create_notification($conn, (int)$b['lecturer_id'], 'The consultation with ' . $b['student'] . ' on ' . $when . ' was cancelled by the administrator.');
            } else {
                create_notification($conn, (int)$b['student_id'], 'Your consultation booking on ' . $when . ' has been marked as Completed.');
            }
            $conn->commit();
            set_flash('success', 'Booking updated to ' . $newStatus . '.');
        } catch (Throwable $e) {
            $conn->rollback();
            set_flash('warning', $e instanceof RuntimeException ? $e->getMessage() : 'Unable to update the booking. Please try again.');
            if (!$e instanceof RuntimeException) error_log($e->getMessage());
        }
    }
    redirect($back);
}

/* ===================== PENAPIS (GET) ===================== */
$statuses = ['Pending', 'Approved', 'Completed', 'Rejected', 'Cancelled'];
$fStatus = in_array($_GET['status'] ?? '', $statuses, true) ? $_GET['status'] : '';
$fLect = (int)($_GET['lecturer'] ?? 0);
$fFrom = preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['from'] ?? '') ? $_GET['from'] : '';
$fTo = preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['to'] ?? '') ? $_GET['to'] : '';
$fQ = trim($_GET['q'] ?? '');
$fAttention = ($_GET['attention'] ?? '') === '1';
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 15;

$overdueSql = "(b.status='Approved' AND TIMESTAMP(s.consultation_date, s.end_time) < NOW())";

$where = ['1=1']; $types = ''; $params = [];
if ($fStatus !== '') { $where[] = 'b.status=?'; $types .= 's'; $params[] = $fStatus; }
if ($fLect > 0) { $where[] = 's.lecturer_id=?'; $types .= 'i'; $params[] = $fLect; }
if ($fFrom !== '') { $where[] = 's.consultation_date>=?'; $types .= 's'; $params[] = $fFrom; }
if ($fTo !== '') { $where[] = 's.consultation_date<=?'; $types .= 's'; $params[] = $fTo; }
if ($fQ !== '') {
    $where[] = '(st.full_name LIKE ? OR st.student_id LIKE ? OR b.booking_reason LIKE ?)';
    $like = '%' . $fQ . '%';
    $types .= 'sss'; array_push($params, $like, $like, $like);
}
if ($fAttention) $where[] = $overdueSql;
$whereSql = implode(' AND ', $where);

$from = "FROM bookings b JOIN consultation_slots s ON s.slot_id=b.slot_id JOIN users st ON st.user_id=b.student_id JOIN users lc ON lc.user_id=s.lecturer_id";

$total = (int)ad_row($conn, "SELECT COUNT(*) c $from WHERE $whereSql", $types, $params)['c'];
$pages = max(1, (int)ceil($total / $perPage));
$page = min($page, $pages);
$offset = ($page - 1) * $perPage;

$rows = ad_rows($conn,
    "SELECT b.booking_id, b.status, b.booking_reason, s.consultation_date, s.start_time, s.end_time, s.consultation_type,
            st.full_name student, st.student_id sid, lc.full_name lecturer, $overdueSql AS overdue
     $from WHERE $whereSql
     ORDER BY s.consultation_date DESC, s.start_time DESC LIMIT $perPage OFFSET $offset", $types, $params);

// Ringkasan keseluruhan
$counts = array_fill_keys($statuses, 0);
foreach (ad_rows($conn, 'SELECT status, COUNT(*) c FROM bookings GROUP BY status') as $r) $counts[$r['status']] = (int)$r['c'];
$attention = (int)ad_row($conn, "SELECT COUNT(*) c FROM bookings b JOIN consultation_slots s ON s.slot_id=b.slot_id WHERE $overdueSql")['c'];

$lecturers = ad_rows($conn, "SELECT user_id, full_name FROM users WHERE role='Lecturer' ORDER BY full_name");

$ctx = ['status' => $fStatus, 'lecturer' => $fLect ?: '', 'from' => $fFrom, 'to' => $fTo, 'q' => $fQ, 'attention' => $fAttention ? '1' : '', 'page' => $page];
$ctxKeys = array_keys($ctx);
$hiddenCtx = '';
foreach ($ctx as $k => $v) $hiddenCtx .= '<input type="hidden" name="' . e($k) . '" value="' . e((string)$v) . '">';

$pageTitle = 'All bookings'; $base = '../'; require '../includes/header.php';
?>

<div class="dashboard-layout">
  <aside><?php require '../includes/sidebar.php'; ?></aside>
  <section class="dashboard-main">

    <div class="ad-head">
      <span class="eyebrow">ADMIN PORTAL</span>
      <h2 class="fw-bold mt-2">All bookings</h2>
      <p class="text-secondary mb-0">Every consultation request across all lecturers, in one place.</p>
    </div>

    <?php if ($attention > 0 && !$fAttention): ?>
      <div class="alert alert-warning d-flex align-items-center justify-content-between flex-wrap gap-2">
        <span><i class="bi bi-exclamation-triangle-fill me-2"></i><strong><?= $attention ?></strong> approved consultation<?= $attention === 1 ? '' : 's' ?> already passed but <?= $attention === 1 ? 'is' : 'are' ?> not marked as completed.</span>
        <a class="ad-btn light" href="bookings.php?attention=1">Review now</a>
      </div>
    <?php endif; ?>

    <div class="row g-3 mb-4">
      <?php
        $cards = [['Pending', 'stat-pending', 'bi-hourglass-split'], ['Approved', 'stat-approved', 'bi-check-circle'], ['Completed', 'stat-completed', 'bi-journal-check'], ['Rejected', 'stat-rejected', 'bi-x-circle']];
        foreach ($cards as [$s, $cls, $ico]): ?>
        <div class="col-6 col-xl-3">
          <a href="bookings.php?status=<?= e($s) ?>" class="text-decoration-none">
            <div class="stat-card d-flex justify-content-between align-items-center">
              <div><div class="text-secondary small"><?= e($s) ?></div><div class="stat-number"><?= $counts[$s] ?></div></div>
              <div class="stat-icon <?= $cls ?>"><i class="bi <?= $ico ?>"></i></div>
            </div>
          </a>
        </div>
      <?php endforeach; ?>
    </div>

    <form class="ad-bar" method="get">
      <div class="grow"><label>Search</label><input class="form-control" type="search" name="q" value="<?= e($fQ) ?>" placeholder="Student name, ID or reason"></div>
      <div><label>Status</label>
        <select class="form-select" name="status"><option value="">All</option>
          <?php foreach ($statuses as $s): ?><option value="<?= $s ?>" <?= $fStatus === $s ? 'selected' : '' ?>><?= $s ?></option><?php endforeach; ?>
        </select>
      </div>
      <div><label>Lecturer</label>
        <select class="form-select" name="lecturer"><option value="">All lecturers</option>
          <?php foreach ($lecturers as $l): ?><option value="<?= (int)$l['user_id'] ?>" <?= $fLect === (int)$l['user_id'] ? 'selected' : '' ?>><?= e($l['full_name']) ?></option><?php endforeach; ?>
        </select>
      </div>
      <div><label>From</label><input class="form-control" type="date" name="from" value="<?= e($fFrom) ?>"></div>
      <div><label>To</label><input class="form-control" type="date" name="to" value="<?= e($fTo) ?>"></div>
      <div class="form-check mb-2"><input class="form-check-input" type="checkbox" name="attention" value="1" id="attn" <?= $fAttention ? 'checked' : '' ?>><label class="form-check-label text-nowrap" for="attn" style="text-transform:none;letter-spacing:0;font-size:0.84rem;">Needs attention</label></div>
      <button class="ad-btn" type="submit"><i class="bi bi-funnel-fill"></i> Filter</button>
      <a class="ad-btn light" href="bookings.php">Reset</a>
    </form>

    <div class="content-card table-responsive">
      <table class="table align-middle ad-table mb-0">
        <thead><tr><th>Student</th><th>Lecturer</th><th>Schedule</th><th>Type</th><th>Reason</th><th>Status</th><th>Actions</th></tr></thead>
        <tbody>
          <?php if ($rows): foreach ($rows as $b):
              $detail = $b['student'] . ' · ' . date('d M Y', strtotime($b['consultation_date'])) . ' ' . substr($b['start_time'], 0, 5); ?>
            <tr>
              <td><strong><?= e($b['student']) ?></strong><?php if ($b['sid']): ?><span class="sub"><?= e($b['sid']) ?></span><?php endif; ?></td>
              <td><?= e($b['lecturer']) ?></td>
              <td class="nowrap"><?= e(date('d M Y', strtotime($b['consultation_date']))) ?><span class="sub"><?= e(substr($b['start_time'], 0, 5)) ?>–<?= e(substr($b['end_time'], 0, 5)) ?></span></td>
              <td><?= e($b['consultation_type']) ?></td>
              <td><?= e(mb_strimwidth($b['booking_reason'], 0, 46, '…')) ?></td>
              <td><?= status_badge($b['status']) ?><?php if ((int)$b['overdue'] === 1): ?><span class="sub"><span class="ad-pill warn">Not marked completed</span></span><?php endif; ?></td>
              <td>
                <?php if (in_array($b['status'], ['Pending', 'Approved'], true)): ?>
                <div class="ad-actions">
                  <?php if ($b['status'] === 'Approved'): ?>
                  <form method="post" data-confirm-title="Mark as completed?" data-confirm-text="This consultation will be marked as completed and the student will be notified." data-confirm-detail="<?= e($detail) ?>" data-confirm-tone="success" data-confirm-ok="Yes, complete">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="booking_id" value="<?= (int)$b['booking_id'] ?>"><input type="hidden" name="do" value="complete"><?= $hiddenCtx ?>
                    <button class="ad-mini ok" type="submit"><i class="bi bi-check2-circle"></i> Complete</button>
                  </form>
                  <?php endif; ?>
                  <form method="post" data-confirm-title="Cancel this booking?" data-confirm-text="The booking will be cancelled and both the student and the lecturer will be notified." data-confirm-detail="<?= e($detail) ?>" data-confirm-tone="danger" data-confirm-ok="Yes, cancel">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="booking_id" value="<?= (int)$b['booking_id'] ?>"><input type="hidden" name="do" value="cancel"><?= $hiddenCtx ?>
                    <button class="ad-mini danger" type="submit"><i class="bi bi-x-circle"></i> Cancel</button>
                  </form>
                </div>
                <?php else: ?><span class="text-secondary">—</span><?php endif; ?>
              </td>
            </tr>
          <?php endforeach; else: ?>
            <tr><td colspan="7" class="ad-empty">No bookings match your filters.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>

      <div class="ad-pager">
        <span>Showing <?= $total ? $offset + 1 : 0 ?>–<?= min($offset + $perPage, $total) ?> of <?= $total ?></span>
        <span>
          <?php for ($p = max(1, $page - 2); $p <= min($pages, $page + 2); $p++):
              $link = 'bookings.php' . ad_qs(array_merge($ctx, ['page' => $p]), $ctxKeys); ?>
            <?php if ($p === $page): ?><span class="cur"><?= $p ?></span><?php else: ?><a href="<?= e($link) ?>"><?= $p ?></a><?php endif; ?>
          <?php endfor; ?>
        </span>
      </div>
    </div>

  </section>
</div>

<?php admin_ui_assets(); ?>
<?php require '../includes/footer.php'; ?>