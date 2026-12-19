<?php
require_once '../config/database.php';
require_once '../includes/auth.php';
require_once '../config/mail.php';
require_once '../lib/PHPMailer/src/Exception.php';
require_once '../lib/PHPMailer/src/PHPMailer.php';
require_once '../lib/PHPMailer/src/SMTP.php';require_student();

use PHPMailer\PHPMailer\PHPMailer;

$me = current_user();
$studentId = (int)$me['user_id'];
$errors = [];
$old = ['lecturer_id' => 0, 'subject' => '', 'message' => ''];

// Senarai pensyarah
$lecturers = $conn->query("SELECT user_id, full_name, email FROM users WHERE role='Lecturer' ORDER BY full_name")->fetch_all(MYSQLI_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $old['lecturer_id'] = (int)($_POST['lecturer_id'] ?? 0);
    $old['subject']     = trim(preg_replace('/[\r\n]+/', ' ', $_POST['subject'] ?? ''));
    $old['message']     = trim($_POST['message'] ?? '');

    // Semak pensyarah wujud
    $st = $conn->prepare("SELECT user_id, full_name, email FROM users WHERE user_id=? AND role='Lecturer'");
    $st->bind_param('i', $old['lecturer_id']); $st->execute();
    $lect = $st->get_result()->fetch_assoc();

    if (!$lect) $errors[] = 'Please choose a valid lecturer.';
    if (mb_strlen($old['subject']) < 3 || mb_strlen($old['subject']) > 150) $errors[] = 'Subject must be between 3 and 150 characters.';
    if (mb_strlen($old['message']) < 10 || mb_strlen($old['message']) > 3000) $errors[] = 'Message must be between 10 and 3000 characters.';

    if (!$errors) {
        // Maklumat pelajar
        $st = $conn->prepare('SELECT full_name, email, student_id FROM users WHERE user_id=?');
        $st->bind_param('i', $studentId); $st->execute();
        $stu = $st->get_result()->fetch_assoc();

        // Hantar email
        $sent = false;
        try {
            $mail = new PHPMailer(true);
            $mail->isSMTP();
            $mail->Host       = MAIL_HOST;
            $mail->SMTPAuth   = true;
            $mail->Username   = MAIL_USERNAME;
            $mail->Password   = MAIL_PASSWORD;
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port       = MAIL_PORT;
            $mail->CharSet    = 'UTF-8';

            $mail->setFrom(MAIL_USERNAME, MAIL_FROM_NAME);
            $mail->addAddress($lect['email'], $lect['full_name']);
            $mail->addReplyTo($stu['email'], $stu['full_name']);

            $mail->Subject = '[SCBS] ' . $old['subject'];
            $mail->isHTML(true);
            $mail->Body    = '<p><strong>From:</strong> ' . e($stu['full_name']) . ' (' . e($stu['student_id'] ?? '') . ')<br>'
                           . '<strong>Email:</strong> ' . e($stu['email']) . '</p><hr>'
                           . '<p>' . nl2br(e($old['message'])) . '</p><hr>'
                           . '<small>Sent via Student Consultation Booking System (SCBS). Reply to this email to respond to the student.</small>';
            $mail->AltBody = "From: {$stu['full_name']} ({$stu['email']})\n\n{$old['message']}";

            $mail->send();
            $sent = true;
        } catch (Throwable $ex) {
            error_log('SCBS mail error: ' . $ex->getMessage());
        }

        // Simpan rekod
        $status = $sent ? 'Sent' : 'Failed';
        $ins = $conn->prepare('INSERT INTO email_messages (student_id, lecturer_id, subject, message, send_status) VALUES (?,?,?,?,?)');
        $ins->bind_param('iisss', $studentId, $lect['user_id'], $old['subject'], $old['message'], $status);
        $ins->execute();

        // Notifikasi dalam sistem untuk pensyarah
        create_notification($conn, (int)$lect['user_id'], 'New email from ' . $stu['full_name'] . ': ' . $old['subject']);

        if ($sent) {
            set_flash('success', 'Your email has been sent to ' . $lect['full_name'] . '.');
        } else {
            set_flash('warning', 'The email could not be delivered, but your message was saved and the lecturer has been notified in the system.');
        }
        redirect('send_email.php');
    }
}

// Mesej terkini pelajar
$st = $conn->prepare("SELECT m.subject, m.send_status, m.created_at, u.full_name lecturer FROM email_messages m JOIN users u ON u.user_id=m.lecturer_id WHERE m.student_id=? ORDER BY m.created_at DESC LIMIT 5");
$st->bind_param('i', $studentId); $st->execute(); $history = $st->get_result();

$pageTitle = 'Email lecturer'; $base = '../'; require '../includes/header.php';
?>

<div class="dashboard-layout">
  <aside><?php require '../includes/sidebar.php'; ?></aside>
  <section class="dashboard-main">
    <div class="mb-4">
      <span class="eyebrow">STUDENT PORTAL</span>
      <h2 class="fw-bold mt-2">Email a lecturer</h2>
      <p class="text-secondary">Send a message to your lecturer. They can reply directly to your email.</p>
    </div>

    <?php if ($errors): ?>
      <div class="alert alert-danger">
        <ul class="mb-0">
          <?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?>
        </ul>
      </div>
    <?php endif; ?>

    <div class="content-card p-4 mb-4">
      <form method="post" novalidate>
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

        <div class="mb-3">
          <label for="lecturer_id" class="form-label fw-semibold">To</label>
          <select name="lecturer_id" id="lecturer_id" class="form-select" required>
            <option value="">Select a lecturer…</option>
            <?php foreach ($lecturers as $l): ?>
              <option value="<?= (int)$l['user_id'] ?>" <?= $old['lecturer_id'] === (int)$l['user_id'] ? 'selected' : '' ?>>
                <?= e($l['full_name']) ?> (<?= e($l['email']) ?>)
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="mb-3">
          <label for="subject" class="form-label fw-semibold">Subject</label>
          <input type="text" name="subject" id="subject" class="form-control" maxlength="150"
                 value="<?= e($old['subject']) ?>" placeholder="e.g. Question about my FYP proposal" required>
        </div>

        <div class="mb-3">
          <label for="message" class="form-label fw-semibold">Message</label>
          <textarea name="message" id="message" class="form-control" rows="7" maxlength="3000"
                    placeholder="Write your message here…" required><?= e($old['message']) ?></textarea>
          <div class="form-text text-end"><span id="msgCount">0</span> / 3000</div>
        </div>

        <button type="submit" class="btn btn-primary" id="sendBtn">
          <i class="bi bi-send me-1"></i> Send email
        </button>
      </form>
    </div>

    <h5 class="fw-bold mb-3">Recent messages</h5>
    <div class="content-card table-responsive">
      <table class="table align-middle mb-0">
        <thead><tr><th>Lecturer</th><th>Subject</th><th>Date</th><th>Delivery</th></tr></thead>
        <tbody>
          <?php if ($history->num_rows): while ($h = $history->fetch_assoc()): ?>
            <tr>
              <td><?= e($h['lecturer']) ?></td>
              <td><?= e(mb_strimwidth($h['subject'], 0, 50, '…')) ?></td>
              <td class="text-nowrap"><?= e(substr($h['created_at'], 0, 16)) ?></td>
              <td>
                <?php if ($h['send_status'] === 'Sent'): ?>
                  <span class="badge text-bg-success">Sent</span>
                <?php else: ?>
                  <span class="badge text-bg-warning">Saved only</span>
                <?php endif; ?>
              </td>
            </tr>
          <?php endwhile; else: ?>
            <tr><td colspan="4" class="text-center text-secondary py-4">You haven't sent any messages yet.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </section>
</div>

<script>
(function () {
  var ta = document.getElementById('message'), cnt = document.getElementById('msgCount');
  function upd() { cnt.textContent = ta.value.length; }
  ta.addEventListener('input', upd); upd();
  document.querySelector('form').addEventListener('submit', function () {
    var b = document.getElementById('sendBtn'); b.disabled = true; b.textContent = 'Sending…';
  });
})();
</script>

<?php require '../includes/footer.php'; ?>