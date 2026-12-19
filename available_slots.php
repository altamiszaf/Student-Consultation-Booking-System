<?php
require_once '../config/database.php';
require_once '../includes/auth.php';
require_student();

// ---- Penapis (GET) ----
$q    = trim($_GET['q'] ?? '');
$date = $_GET['date'] ?? '';
$type = $_GET['type'] ?? '';

$where  = ["s.availability_status='Available'",
           "(s.consultation_date > CURDATE() OR (s.consultation_date = CURDATE() AND s.end_time > CURTIME()))",
           "NOT EXISTS (SELECT 1 FROM bookings b WHERE b.slot_id=s.slot_id AND b.status IN ('Pending','Approved','Completed'))"];
$params = []; $types = '';

if ($q !== '') { $where[] = "u.full_name LIKE ?"; $params[] = "%$q%"; $types .= 's'; }
if ($date !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) { $where[] = "s.consultation_date = ?"; $params[] = $date; $types .= 's'; }
if (in_array($type, ['Face-to-Face', 'Online'], true)) { $where[] = "s.consultation_type = ?"; $params[] = $type; $types .= 's'; }

$sql = "SELECT s.slot_id, s.consultation_date, s.start_time, s.end_time, s.consultation_type, s.location,
               u.full_name AS lecturer
        FROM consultation_slots s
        JOIN users u ON u.user_id = s.lecturer_id
        WHERE " . implode(' AND ', $where) . "
        ORDER BY s.consultation_date ASC, s.start_time ASC";
$stmt = $conn->prepare($sql);
if ($params) $stmt->bind_param($types, ...$params);
$stmt->execute();
$slots = $stmt->get_result();

$pageTitle = 'Available slots'; $base = '../'; require '../includes/header.php';
?>
<div class="dashboard-layout"><aside><?php require '../includes/sidebar.php'; ?></aside><section class="dashboard-main">
  <div class="mb-4"><span class="eyebrow">STUDENT PORTAL</span><h2 class="fw-bold mt-2">Available consultation slots</h2><p class="text-secondary">Pilih slot yang sesuai dan hantar permohonan tempahan.</p></div>

  <form method="get" class="content-card p-3 mb-4">
    <div class="row g-2 align-items-end">
      <div class="col-md-4"><label class="form-label small">Lecturer</label><input type="text" name="q" class="form-control" placeholder="Cari nama pensyarah" value="<?= e($q) ?>"></div>
      <div class="col-md-3"><label class="form-label small">Date</label><input type="date" name="date" class="form-control" min="<?= date('Y-m-d') ?>" value="<?= e($date) ?>"></div>
      <div class="col-md-3"><label class="form-label small">Type</label>
        <select name="type" class="form-select">
          <option value="">All types</option>
          <?php foreach (['Face-to-Face', 'Online'] as $t): ?><option value="<?= $t ?>" <?= $type === $t ? 'selected' : '' ?>><?= $t ?></option><?php endforeach; ?>
        </select></div>
      <div class="col-md-2 d-flex gap-2"><button class="btn btn-primary flex-fill">Filter</button><a href="available_slots.php" class="btn btn-outline-secondary">Reset</a></div>
    </div>
  </form>

  <div class="content-card table-responsive"><table class="table align-middle"><thead><tr><th>Lecturer</th><th>Date</th><th>Time</th><th>Type</th><th>Location</th><th></th></tr></thead><tbody>
  <?php if ($slots->num_rows): while ($r = $slots->fetch_assoc()): ?>
    <tr>
      <td><?= e($r['lecturer']) ?></td>
      <td><?= e(date('D, d M Y', strtotime($r['consultation_date']))) ?></td>
      <td><?= e(substr($r['start_time'], 0, 5)) ?>–<?= e(substr($r['end_time'], 0, 5)) ?></td>
      <td><?= e($r['consultation_type']) ?></td>
      <td><?= $r['consultation_type'] === 'Online' ? '<span class="text-secondary">Link dihantar selepas diluluskan</span>' : e($r['location']) ?></td>
      <td class="text-end"><a class="btn btn-sm btn-primary" href="book_consultation.php?slot_id=<?= (int)$r['slot_id'] ?>">Book</a></td>
    </tr>
  <?php endwhile; else: ?>
    <tr><td colspan="6" class="text-center text-secondary py-4">Tiada slot tersedia untuk penapis ini.</td></tr>
  <?php endif; ?>
  </tbody></table></div>
</section></div>
<?php require '../includes/footer.php'; ?>