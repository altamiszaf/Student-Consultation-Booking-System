<?php
require_once '../config/database.php'; require_once '../includes/auth.php'; require_student();
$userId=(int)current_user()['user_id']; $slotId=(int)($_GET['slot_id'] ?? $_POST['slot_id'] ?? 0);
$stmt=$conn->prepare("SELECT s.*,u.full_name lecturer FROM consultation_slots s JOIN users u ON u.user_id=s.lecturer_id WHERE s.slot_id=? AND s.availability_status='Available' AND s.consultation_date>=CURDATE() AND NOT EXISTS (SELECT 1 FROM bookings b WHERE b.slot_id=s.slot_id AND b.status IN ('Pending','Approved','Completed'))");
$stmt->bind_param('i',$slotId); $stmt->execute(); $slot=$stmt->get_result()->fetch_assoc();
$error='';
if ($_SERVER['REQUEST_METHOD']==='POST') {
    verify_csrf();
    $reason=trim($_POST['booking_reason'] ?? '');
    if ($reason==='') $error='Please explain briefly what you would like to discuss.';
    elseif (!$slot) $error='This consultation slot is no longer available. Please select another slot.';
    else {
        try {
            $conn->begin_transaction();
            $lock=$conn->prepare("SELECT slot_id FROM consultation_slots WHERE slot_id=? AND availability_status='Available' AND consultation_date>=CURDATE() FOR UPDATE");
            $lock->bind_param('i',$slotId); $lock->execute();
            if (!$lock->get_result()->fetch_assoc()) throw new RuntimeException('This consultation slot is no longer available. Please select another slot.');
            $ins=$conn->prepare("INSERT INTO bookings (student_id,slot_id,booking_reason,status) SELECT ?,?,?, 'Pending' WHERE NOT EXISTS (SELECT 1 FROM bookings WHERE slot_id=? AND status IN ('Pending','Approved','Completed'))");
            $ins->bind_param('iisi',$userId,$slotId,$reason,$slotId); $ins->execute();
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
$pageTitle='Request consultation'; $base='../'; require '../includes/header.php';
?>
<div class="dashboard-layout"><aside><?php require '../includes/sidebar.php'; ?></aside><section class="dashboard-main">
<h2 class="fw-bold">Request consultation</h2>
<?php if($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
<?php if($slot): ?><div class="content-card mb-3"><h5><?= e($slot['lecturer']) ?></h5><p class="mb-1"><?= e($slot['consultation_date']) ?> · <?= e(substr($slot['start_time'],0,5)) ?>–<?= e(substr($slot['end_time'],0,5)) ?></p><p class="mb-0 text-secondary"><?= e($slot['consultation_type']) ?><?= $slot['consultation_type']==='Face-to-Face' ? ' · '.e($slot['location']) : '' ?></p></div>
<div class="content-card"><form method="post"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="slot_id" value="<?= $slotId ?>"><label class="form-label">Reason for consultation</label><textarea class="form-control mb-3" name="booking_reason" rows="4" required maxlength="2000" placeholder="Briefly describe what you need help with..."><?= e($_POST['booking_reason'] ?? '') ?></textarea><button class="btn btn-primary">Submit request</button> <a class="btn btn-outline-secondary" href="available_slots.php">Back</a></form></div>
<?php else: ?><div class="content-card">This slot is unavailable. <a href="available_slots.php">Browse other slots</a>.</div><?php endif; ?>
</section></div>
<?php require '../includes/footer.php'; ?>
