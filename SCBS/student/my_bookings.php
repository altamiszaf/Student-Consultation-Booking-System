<?php
require_once '../config/database.php';
require_once '../includes/auth.php';
require_student();
if (session_status() === PHP_SESSION_NONE) session_start();

$userId = (int)current_user()['user_id'];

// ---- CSRF ----
if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
$csrf = $_SESSION['csrf'];

// ---- Batal tempahan (POST) ----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'cancel') {
    $bookingId = (int)($_POST['booking_id'] ?? 0);
    if (!hash_equals($csrf, $_POST['csrf'] ?? '')) {
        $_SESSION['flash'] = ['danger', 'Sesi tidak sah. Sila cuba lagi.'];
    } else {
        $conn->begin_transaction();
        try {
            $stmt = $conn->prepare("SELECT b.status, s.lecturer_id, s.consultation_date, s.start_time, u.full_name AS student_name
                                    FROM bookings b JOIN consultation_slots s ON s.slot_id=b.slot_id JOIN users u ON u.user_id=b.student_id
                                    WHERE b.booking_id=? AND b.student_id=? FOR UPDATE");
            $stmt->bind_param('ii', $bookingId, $userId); $stmt->execute();
            $b = $stmt->get_result()->fetch_assoc();

            if (!$b) throw new Exception('Tempahan tidak dijumpai.');
            if (!in_array($b['status'], ['Pending', 'Approved'], true)) throw new Exception('Tempahan ini tidak boleh dibatalkan.');
            if (strtotime($b['consultation_date'] . ' ' . $b['start_time']) <= time()) throw new Exception('Sesi sudah bermula atau tamat.');

            $stmt = $conn->prepare("UPDATE bookings SET status='Cancelled' WHERE booking_id=? AND student_id=?");
            $stmt->bind_param('ii', $bookingId, $userId); $stmt->execute();

            $msg = $b['student_name'] . ' membatalkan tempahan konsultasi pada ' . date('d M Y', strtotime($b['consultation_date'])) . ' ' . substr($b['start_time'], 0, 5) . '.';
            $lecId = (int)$b['lecturer_id'];
            $stmt = $conn->prepare("INSERT INTO notifications (user_id, message) VALUES (?, ?)");
            $stmt->bind_param('is', $lecId, $msg); $stmt->execute();

            $conn->commit();
            $_SESSION['flash'] = ['success', 'Tempahan berjaya dibatalkan.'];
        } catch (Throwable $ex) {
            $conn->rollback();
            $_SESSION['flash'] = ['danger', $ex->getMessage()];
        }
    }
    header('Location: my_bookings.php' . (!empty($_GET['status']) ? '?status=' . urlencode($_GET['status']) : '')); exit;
}

// ---- Senarai ----
$allStatus = ['Pending', 'Approved', 'Rejected', 'Completed', 'Cancelled'];
$filter = in_array($_GET['status'] ?? '', $allStatus, true) ? $_GET['status'] : '';

$sql = "SELECT b.booking_id, b.status, b.booking_reason, b.created_at,
               s.consultation_date, s.start_time, s.end_time, s.consultation_type, s.location, s.meeting_link,
               u.full_name AS lecturer
        FROM bookings b
        JOIN consultation_slots s ON s.slot_id=b.slot_id
        JOIN users u ON u.user_id=s.lecturer_id
        WHERE b.student_id=?" . ($filter ? " AND b.status=?" : "") . "
        ORDER BY s.consultation_date DESC, s.start_time DESC";
$stmt = $conn->prepare($sql);
if ($filter) $stmt->bind_param('is', $userId, $filter); else $stmt->bind_param('i', $userId);
$stmt->execute();
$bookings = $stmt->get_result();

$flash = $_SESSION['flash'] ?? null; unset($_SESSION['flash']);
$pageTitle = 'My bookings'; $base = '../'; require '../includes/header.php';
?>
<div class="dashboard-layout"><aside><?php require '../includes/sidebar.php'; ?></aside><section class="dashboard-main">
  <div class="mb-4"><span class="eyebrow">STUDENT PORTAL</span><h2 class="fw-bold mt-2">My bookings</h2><p class="text-secondary">Check the status and manage your consultation booking.</p></div>

  <?php if ($flash): ?><div class="alert alert-<?= e($flash[0]) ?>"><?= e($flash[1]) ?></div><?php endif; ?>

  <div class="mb-3 d-flex flex-wrap gap-2">
    <a href="my_bookings.php" class="btn btn-sm <?= $filter === '' ? 'btn-primary' : 'btn-outline-primary' ?>">All</a>
    <?php foreach ($allStatus as $s): ?><a href="?status=<?= $s ?>" class="btn btn-sm <?= $filter === $s ? 'btn-primary' : 'btn-outline-primary' ?>"><?= $s ?></a><?php endforeach; ?>
  </div>

  <div class="content-card table-responsive"><table class="table align-middle"><thead><tr><th>Lecturer</th><th>Date</th><th>Time</th><th>Type</th><th>Status</th><th class="text-end">Action</th></tr></thead><tbody>
  <?php if ($bookings->num_rows): while ($r = $bookings->fetch_assoc()):
      $future = strtotime($r['consultation_date'] . ' ' . $r['start_time']) > time();
      $canCancel = $future && in_array($r['status'], ['Pending', 'Approved'], true); ?>
    <tr>
      <td><?= e($r['lecturer']) ?></td>
      <td><?= e($r['consultation_date']) ?></td>
      <td><?= e(substr($r['start_time'], 0, 5)) ?>–<?= e(substr($r['end_time'], 0, 5)) ?></td>
      <td><?= e($r['consultation_type']) ?></td>
      <td><?= status_badge($r['status']) ?></td>
      <td class="text-end">
        <a class="btn btn-sm btn-outline-primary" href="booking_details.php?id=<?= (int)$r['booking_id'] ?>">Details</a>
        <?php if ($canCancel): ?>
        <form method="post" class="d-inline" onsubmit="return confirm('Batalkan tempahan ini?');">
          <input type="hidden" name="csrf" value="<?= e($csrf) ?>"><input type="hidden" name="action" value="cancel"><input type="hidden" name="booking_id" value="<?= (int)$r['booking_id'] ?>">
          <button class="btn btn-sm btn-outline-danger">Cancel</button>
        </form>
        <?php endif; ?>
      </td>
    </tr>
  <?php endwhile; else: ?>
    <tr><td colspan="6" class="text-center text-secondary py-4">Tiada tempahan. <a href="available_slots.php">Cari slot konsultasi</a>.</td></tr>
  <?php endif; ?>
  </tbody></table></div>
</section></div>
<?php require '../includes/footer.php'; ?>