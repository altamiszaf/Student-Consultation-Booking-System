<?php
require_once '../config/database.php';
require_once '../includes/auth.php';
require_lecturer();

$uid = (int)current_user()['user_id'];

/* ---------- DELETE SLOT ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $id = (int)($_POST['slot_id'] ?? 0);
    $ok = false;

    try {
        $conn->begin_transaction();

        // Lock the slot and confirm it belongs to this lecturer
        $st = $conn->prepare("SELECT slot_id FROM consultation_slots WHERE slot_id=? AND lecturer_id=? FOR UPDATE");
        $st->bind_param('ii', $id, $uid);
        $st->execute();
        $owned = $st->get_result()->num_rows === 1;

        if ($owned) {
            // Block deletion if any active booking exists
            $st = $conn->prepare("SELECT COUNT(*) AS c FROM bookings WHERE slot_id=? AND status IN ('Pending','Approved','Completed')");
            $st->bind_param('i', $id);
            $st->execute();
            $active = (int)$st->get_result()->fetch_assoc()['c'];

            if ($active === 0) {
                // Remove leftover Rejected/Cancelled bookings first (FK constraint)
                $st = $conn->prepare("DELETE FROM bookings WHERE slot_id=?");
                $st->bind_param('i', $id);
                $st->execute();

                // Then delete the slot
                $st = $conn->prepare("DELETE FROM consultation_slots WHERE slot_id=? AND lecturer_id=?");
                $st->bind_param('ii', $id, $uid);
                $st->execute();
                $ok = $st->affected_rows > 0;
            }
        }

        $ok ? $conn->commit() : $conn->rollback();
    } catch (mysqli_sql_exception $e) {
        $conn->rollback();
        $ok = false;
    }

    set_flash(
        $ok ? 'success' : 'warning',
        $ok ? 'Slot deleted.' : 'This slot cannot be deleted because it has an active booking.'
    );
    redirect('manage_slots.php');
}

/* ---------- LIST SLOTS ---------- */
$st = $conn->prepare("SELECT s.*,
        (SELECT COUNT(*) FROM bookings b
          WHERE b.slot_id=s.slot_id AND b.status IN ('Pending','Approved','Completed')) AS active_count
    FROM consultation_slots s
    WHERE lecturer_id=?
    ORDER BY consultation_date DESC, start_time DESC");
$st->bind_param('i', $uid);
$st->execute();
$rows = $st->get_result();

$pageTitle = 'Manage slots';
$base = '../';
require '../includes/header.php';
?>
<div class="dashboard-layout">
  <aside><?php require '../includes/sidebar.php'; ?></aside>
  <section class="dashboard-main">
    <div class="d-flex justify-content-between align-items-center mb-3">
      <div>
        <h2 class="fw-bold">Manage consultation slots</h2>
        <p class="text-secondary">Create and maintain your availability.</p>
      </div>
      <a class="btn btn-primary" href="create_slot.php">+ Create slot</a>
    </div>

    <div class="content-card table-responsive">
      <table class="table align-middle">
        <thead>
          <tr>
            <th>Date</th>
            <th>Time</th>
            <th>Type</th>
            <th>Bookings</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
        <?php if ($rows->num_rows): while ($s = $rows->fetch_assoc()): ?>
          <tr>
            <td><?= e($s['consultation_date']) ?></td>
            <td><?= e(substr($s['start_time'], 0, 5)) ?>–<?= e(substr($s['end_time'], 0, 5)) ?></td>
            <td><?= e($s['consultation_type']) ?></td>
            <td><?= (int)$s['active_count'] ? 'Booked' : 'Available' ?></td>
            <td>
              <a class="btn btn-sm btn-outline-primary" href="edit_slot.php?id=<?= (int)$s['slot_id'] ?>">Edit</a>
              <form class="d-inline" method="post" onsubmit="return confirm('Delete this slot?')">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="slot_id" value="<?= (int)$s['slot_id'] ?>">
                <button class="btn btn-sm btn-outline-danger">Delete</button>
              </form>
            </td>
          </tr>
        <?php endwhile; else: ?>
          <tr><td colspan="5" class="text-center text-secondary">No slots created yet.</td></tr>
        <?php endif; ?>
        </tbody>
      </table>
    </div>
  </section>
</div>
<?php require '../includes/footer.php'; ?>