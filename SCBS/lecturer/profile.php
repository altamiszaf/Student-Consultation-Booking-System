<?php
require_once '../config/database.php'; require_once '../includes/auth.php'; require_lecturer();
$uid=(int)current_user()['user_id'];$msg='';
if($_SERVER['REQUEST_METHOD']==='POST'){verify_csrf();$name=trim($_POST['full_name']??'');if($name==='')$msg='Name is required.';else{$st=$conn->prepare('UPDATE users SET full_name=? WHERE user_id=?');$st->bind_param('si',$name,$uid);$st->execute();$_SESSION['user']['full_name']=$name;set_flash('success','Profile updated.');redirect('profile.php');}}
$st=$conn->prepare('SELECT full_name,email,staff_id FROM users WHERE user_id=?');$st->bind_param('i',$uid);$st->execute();$p=$st->get_result()->fetch_assoc();
$pageTitle='My profile';$base='../';require '../includes/header.php';
?>
<div class="dashboard-layout"><aside><?php require '../includes/sidebar.php'; ?></aside><section class="dashboard-main"><h2 class="fw-bold">My profile</h2><div class="content-card col-lg-8"><?php if($msg): ?><div class="alert alert-danger"><?= e($msg) ?></div><?php endif; ?><form method="post"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><label class="form-label">Full name</label><input class="form-control mb-3" name="full_name" value="<?= e($p['full_name']) ?>" required><label class="form-label">Email</label><input class="form-control mb-3" value="<?= e($p['email']) ?>" disabled><label class="form-label">Staff ID</label><input class="form-control mb-3" value="<?= e($p['staff_id']) ?>" disabled><button class="btn btn-primary">Save changes</button></form></div></section></div>
<?php require '../includes/footer.php'; ?>
