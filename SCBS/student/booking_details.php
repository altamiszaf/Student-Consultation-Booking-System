<?php
require_once '../config/database.php'; require_once '../includes/auth.php'; require_student();
$id=(int)($_GET['id'] ?? 0); $uid=(int)current_user()['user_id'];
$stmt=$conn->prepare("SELECT b.*,s.*,u.full_name lecturer FROM bookings b JOIN consultation_slots s ON s.slot_id=b.slot_id JOIN users u ON u.user_id=s.lecturer_id WHERE b.booking_id=? AND b.student_id=?");
$stmt->bind_param('ii',$id,$uid); $stmt->execute(); $b=$stmt->get_result()->fetch_assoc();
if(!$b){ http_response_code(404); exit('Booking not found.'); }
$pageTitle='Booking details'; $base='../'; require '../includes/header.php';
?>
<div class="dashboard-layout"><aside><?php require '../includes/sidebar.php'; ?></aside><section class="dashboard-main"><h2 class="fw-bold">Booking details</h2><div class="content-card"><p><strong>Lecturer:</strong> <?= e($b['lecturer']) ?></p><p><strong>Date:</strong> <?= e($b['consultation_date']) ?></p><p><strong>Time:</strong> <?= e(substr($b['start_time'],0,5)) ?>–<?= e(substr($b['end_time'],0,5)) ?></p><p><strong>Type:</strong> <?= e($b['consultation_type']) ?></p><p><strong>Status:</strong> <?= status_badge($b['status']) ?></p><p><strong>Reason:</strong><br><?= nl2br(e($b['booking_reason'])) ?></p><?php if($b['consultation_type']==='Online' && $b['status']==='Approved'): ?><a class="btn btn-primary" target="_blank" rel="noopener" href="<?= e($b['meeting_link']) ?>">Open meeting</a><?php elseif($b['consultation_type']==='Face-to-Face'): ?><p><strong>Location:</strong> <?= e($b['location']) ?></p><?php endif; ?><a class="btn btn-outline-secondary" href="my_bookings.php">Back</a></div></section></div>
<?php require '../includes/footer.php'; ?>
