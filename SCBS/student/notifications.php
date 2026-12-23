<?php
require_once '../config/database.php';
require_once '../includes/auth.php';
require_student();
if (session_status() === PHP_SESSION_NONE) session_start();

$userId = (int)current_user()['user_id'];
if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
$csrf = $_SESSION['csrf'];

// ---- Tindakan (POST) ----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && hash_equals($csrf, $_POST['csrf'] ?? '')) {
    $action = $_POST['action'] ?? '';
    $nid = (int)($_POST['notification_id'] ?? 0);
    if ($action === 'read') {
        $stmt = $conn->prepare("UPDATE notifications SET is_read=1 WHERE notification_id=? AND user_id=?");
        $stmt->bind_param('ii', $nid, $userId); $stmt->execute();
    } elseif ($action === 'read_all') {
        $stmt = $conn->prepare("UPDATE notifications SET is_read=1 WHERE user_id=? AND is_read=0");
        $stmt->bind_param('i', $userId); $stmt->execute();
    } elseif ($action === 'delete') {
        $stmt = $conn->prepare("DELETE FROM notifications WHERE notification_id=? AND user_id=?");
        $stmt->bind_param('ii', $nid, $userId); $stmt->execute();
    } elseif ($action === 'delete_all') {
        $stmt = $conn->prepare("DELETE FROM notifications WHERE user_id=?");
        $stmt->bind_param('i', $userId); $stmt->execute();
    }
    header('Location: notifications.php' . (!empty($_GET['page']) ? '?page=' . (int)$_GET['page'] : '')); exit;
}

// ---- Pagination ----
$perPage = 10;
$page = max(1, (int)($_GET['page'] ?? 1));
$stmt = $conn->prepare("SELECT COUNT(*) total, SUM(is_read=0) unread FROM notifications WHERE user_id=?");
$stmt->bind_param('i', $userId); $stmt->execute();
$c = $stmt->get_result()->fetch_assoc();
$total = (int)$c['total']; $unread = (int)$c['unread'];
$pages = max(1, (int)ceil($total / $perPage));
$page = min($page, $pages);
$offset = ($page - 1) * $perPage;

$stmt = $conn->prepare("SELECT notification_id, message, is_read, created_at FROM notifications WHERE user_id=? ORDER BY created_at DESC, notification_id DESC LIMIT ? OFFSET ?");
$stmt->bind_param('iii', $userId, $perPage, $offset); $stmt->execute();
$items = $stmt->get_result();

$pageTitle = 'Notifications'; $base = '../'; require '../includes/header.php';
?>
<div class="dashboard-layout"><aside><?php require '../includes/sidebar.php'; ?></aside><section class="dashboard-main">
  <div class="d-flex justify-content-between align-items-start mb-4 flex-wrap gap-2">
    <div><span class="eyebrow">STUDENT PORTAL</span><h2 class="fw-bold mt-2">Notifications</h2>
      <p class="text-secondary mb-0"><?= $unread ?> belum dibaca daripada <?= $total ?> notifikasi.</p></div>
    <?php if ($total): ?>
    <div class="d-flex gap-2">
      <?php if ($unread): ?><form method="post"><input type="hidden" name="csrf" value="<?= e($csrf) ?>"><input type="hidden" name="action" value="read_all"><button class="btn btn-outline-primary btn-sm">Mark all as read</button></form><?php endif; ?>
      <form method="post" onsubmit="return confirm('Padam semua notifikasi?');"><input type="hidden" name="csrf" value="<?= e($csrf) ?>"><input type="hidden" name="action" value="delete_all"><button class="btn btn-outline-danger btn-sm">Clear all</button></form>
    </div>
    <?php endif; ?>
  </div>

  <div class="content-card">
  <?php if ($items->num_rows): while ($n = $items->fetch_assoc()): ?>
    <div class="d-flex justify-content-between align-items-start gap-3 p-3 border-bottom <?= $n['is_read'] ? '' : 'bg-light' ?>">
      <div>
        <?php if (!$n['is_read']): ?><span class="badge bg-primary me-2">New</span><?php endif; ?>
        <span><?= e($n['message']) ?></span>
        <div class="small text-secondary mt-1"><?= e(date('d M Y, H:i', strtotime($n['created_at']))) ?></div>
      </div>
      <div class="d-flex gap-1 flex-shrink-0">
        <?php if (!$n['is_read']): ?>
        <form method="post"><input type="hidden" name="csrf" value="<?= e($csrf) ?>"><input type="hidden" name="action" value="read"><input type="hidden" name="notification_id" value="<?= (int)$n['notification_id'] ?>"><button class="btn btn-sm btn-outline-primary">Mark read</button></form>
        <?php endif; ?>
        <form method="post"><input type="hidden" name="csrf" value="<?= e($csrf) ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="notification_id" value="<?= (int)$n['notification_id'] ?>"><button class="btn btn-sm btn-outline-danger">Delete</button></form>
      </div>
    </div>
  <?php endwhile; else: ?>
    <div class="text-center text-secondary py-5">Tiada notifikasi.</div>
  <?php endif; ?>
  </div>

  <?php if ($pages > 1): ?>
  <nav class="mt-3"><ul class="pagination">
    <?php for ($i = 1; $i <= $pages; $i++): ?><li class="page-item <?= $i === $page ? 'active' : '' ?>"><a class="page-link" href="?page=<?= $i ?>"><?= $i ?></a></li><?php endfor; ?>
  </ul></nav>
  <?php endif; ?>
</section></div>
<?php require '../includes/footer.php'; ?>