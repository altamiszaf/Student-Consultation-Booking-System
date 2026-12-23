<?php
require_once '../config/database.php'; require_once '../includes/auth.php'; require_lecturer();
$uid=(int)current_user()['user_id'];
if(isset($_GET['read'])){ $id=(int)$_GET['read']; $st=$conn->prepare('UPDATE notifications SET is_read=1 WHERE notification_id=? AND user_id=?'); $st->bind_param('ii',$id,$uid); $st->execute(); redirect('notifications.php'); }
$st=$conn->prepare('SELECT * FROM notifications WHERE user_id=? ORDER BY created_at DESC'); $st->bind_param('i',$uid); $st->execute(); $rows=$st->get_result();
$pageTitle='Notifications'; $base='../'; require '../includes/header.php';
?>
<div class="dashboard-layout"><aside><?php require '../includes/sidebar.php'; ?></aside><section class="dashboard-main"><h2 class="fw-bold">Notifications</h2><div class="content-card"><?php if($rows->num_rows): while($n=$rows->fetch_assoc()): ?><div class="notification-row <?= $n['is_read']?'':'unread' ?>"><div><?= e($n['message']) ?><div class="small text-secondary"><?= e($n['created_at']) ?></div></div><?php if(!$n['is_read']): ?><a href="?read=<?= (int)$n['notification_id'] ?>">Mark read</a><?php endif; ?></div><?php endwhile; else: ?><p class="text-secondary mb-0">You have no notifications.</p><?php endif; ?></div></section></div>
<?php require '../includes/footer.php'; ?>
