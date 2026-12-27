<?php
require_once '../config/database.php';
require_once '../includes/auth.php';
require_once '../config/mail.php';
require_once '../lib/PHPMailer/src/Exception.php';
require_once '../lib/PHPMailer/src/PHPMailer.php';
require_once '../lib/PHPMailer/src/SMTP.php';
require_student();

use PHPMailer\PHPMailer\PHPMailer;

/**
 * Templat emel rasmi (HTML jadual + gaya sebaris supaya serasi dengan Gmail & Outlook). hi
 * $d: lecturer, student, sid, email, programme, subject, message, date, logo_src
 */
function scbs_email_html(array $d): string {
    $h = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
    $navy = '#0f1f4b'; $gold = '#d9a826';

    $logo = $d['logo_src'] !== ''
        ? '<img src="' . $h($d['logo_src']) . '" width="52" height="52" alt="UUM" style="display:block;border:0;outline:none;">'
        : '<div style="width:52px;height:52px;line-height:52px;text-align:center;font:bold 16px Georgia,serif;color:' . $gold . ';border:2px solid ' . $gold . ';border-radius:50%;">UUM</div>';

    $rows = [
        ['Name', $h($d['student'])],
        ['Student ID', $h($d['sid'] !== '' ? $d['sid'] : '-')],
    ];
    if ($d['programme'] !== '') $rows[] = ['Programme', $h($d['programme'])];
    $rows[] = ['Email', '<a href="mailto:' . $h($d['email']) . '" style="color:' . $navy . ';text-decoration:underline;">' . $h($d['email']) . '</a>'];
    $rows[] = ['Sent on', $h($d['date'])];

    $info = '';
    foreach ($rows as $i => $r) {
        $border = $i < count($rows) - 1 ? 'border-bottom:1px solid #e6e9f2;' : '';
        $info .= '<tr><td width="110" style="padding:10px 16px;' . $border . 'font:600 12px Arial,Helvetica,sans-serif;letter-spacing:0.06em;text-transform:uppercase;color:#7a849d;vertical-align:top;">' . $r[0] . '</td>'
               . '<td style="padding:10px 16px;' . $border . 'font:14px Arial,Helvetica,sans-serif;color:#1b2540;vertical-align:top;">' . $r[1] . '</td></tr>';
    }

    $replyHref = 'mailto:' . $h($d['email']) . '?subject=' . rawurlencode('Re: ' . $d['subject']);
    $preheader = $h($d['student'] . ' sent you a message: ' . $d['subject']);

    return '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>' . $h($d['subject']) . '</title></head>'
    . '<body style="margin:0;padding:0;background:#eef1f7;">'
    . '<div style="display:none;max-height:0;overflow:hidden;opacity:0;color:#eef1f7;">' . $preheader . '</div>'
    . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background:#eef1f7;"><tr><td align="center" style="padding:28px 12px;">'
    . '<table role="presentation" width="620" cellpadding="0" cellspacing="0" border="0" style="width:100%;max-width:620px;background:#ffffff;border-radius:10px;overflow:hidden;box-shadow:0 2px 10px rgba(15,31,75,0.10);">'

    // Kepala
    . '<tr><td style="background:' . $navy . ';padding:24px 28px;border-bottom:4px solid ' . $gold . ';">'
    . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"><tr>'
    . '<td width="64" valign="middle">' . $logo . '</td>'
    . '<td valign="middle" style="padding-left:6px;">'
    . '<div style="font:bold 11px Arial,Helvetica,sans-serif;letter-spacing:0.18em;text-transform:uppercase;color:#f2cf66;">Universiti Utara Malaysia</div>'
    . '<div style="margin-top:4px;font:normal 22px Georgia,\'Times New Roman\',serif;color:#ffffff;">Student Consultation Booking System</div>'
    . '</td></tr></table></td></tr>'

    // Tajuk
    . '<tr><td style="padding:30px 32px 6px 32px;">'
    . '<div style="font:bold 11px Arial,Helvetica,sans-serif;letter-spacing:0.16em;text-transform:uppercase;color:#a67c00;">New message from a student</div>'
    . '<div style="margin-top:8px;font:normal 24px/1.3 Georgia,\'Times New Roman\',serif;color:' . $navy . ';">' . $h($d['subject']) . '</div>'
    . '</td></tr>'

    // Salam
    . '<tr><td style="padding:14px 32px 0 32px;font:15px/1.65 Arial,Helvetica,sans-serif;color:#2a3550;">'
    . 'Dear ' . $h($d['lecturer']) . ',<br><br>You have received a message from a student through the Student Consultation Booking System (SCBS). The details are provided below.'
    . '</td></tr>'

    // Maklumat pelajar
    . '<tr><td style="padding:22px 32px 0 32px;">'
    . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background:#f7f8fc;border:1px solid #e6e9f2;border-radius:8px;">' . $info . '</table>'
    . '</td></tr>'

    // Mesej
    . '<tr><td style="padding:24px 32px 0 32px;">'
    . '<div style="font:bold 11px Arial,Helvetica,sans-serif;letter-spacing:0.16em;text-transform:uppercase;color:' . $navy . ';padding-bottom:10px;">Message</div>'
    . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"><tr>'
    . '<td width="4" style="background:' . $gold . ';border-radius:2px;"></td>'
    . '<td style="padding:6px 0 6px 18px;font:15px/1.75 Arial,Helvetica,sans-serif;color:#1b2540;">' . nl2br($h($d['message'])) . '</td>'
    . '</tr></table></td></tr>'

    // Butang balas
    . '<tr><td align="left" style="padding:30px 32px 6px 32px;">'
    . '<table role="presentation" cellpadding="0" cellspacing="0" border="0"><tr>'
    . '<td align="center" style="background:' . $navy . ';border-radius:6px;"><a href="' . $replyHref . '" style="display:inline-block;padding:13px 28px;font:bold 14px Arial,Helvetica,sans-serif;color:#ffffff;text-decoration:none;">Reply to student</a></td>'
    . '</tr></table>'
    . '<div style="margin-top:12px;font:13px/1.6 Arial,Helvetica,sans-serif;color:#6b7691;">You may also reply directly to this email. Your response will be sent to the student.</div>'
    . '</td></tr>'

    // Tandatangan sistem
    . '<tr><td style="padding:26px 32px 30px 32px;font:14px/1.6 Arial,Helvetica,sans-serif;color:#2a3550;">'
    . 'Yours faithfully,<br><strong style="color:' . $navy . ';">SCBS Administration</strong><br><span style="color:#6b7691;">Universiti Utara Malaysia</span>'
    . '</td></tr>'

    // Kaki
    . '<tr><td style="background:#f7f8fc;border-top:1px solid #e6e9f2;padding:20px 32px;font:12px/1.7 Arial,Helvetica,sans-serif;color:#7a849d;">'
    . 'Universiti Utara Malaysia, 06010 UUM Sintok, Kedah Darul Aman, Malaysia<br>'
    . 'This message was delivered through SCBS on behalf of the student named above. If you received it in error, please disregard it.'
    . '</td></tr>'

    . '</table></td></tr></table></body></html>';
}

/** Versi teks biasa untuk klien emel yang tidak menyokong HTML. */
function scbs_email_text(array $d): string {
    return "NEW MESSAGE FROM A STUDENT\n"
         . "Student Consultation Booking System - Universiti Utara Malaysia\n"
         . str_repeat('-', 56) . "\n\n"
         . "Dear {$d['lecturer']},\n\n"
         . "You have received a message from a student through SCBS.\n\n"
         . "Name       : {$d['student']}\n"
         . "Student ID : " . ($d['sid'] !== '' ? $d['sid'] : '-') . "\n"
         . ($d['programme'] !== '' ? "Programme  : {$d['programme']}\n" : '')
         . "Email      : {$d['email']}\n"
         . "Sent on    : {$d['date']}\n"
         . "Subject    : {$d['subject']}\n\n"
         . "MESSAGE\n" . str_repeat('-', 56) . "\n{$d['message']}\n" . str_repeat('-', 56) . "\n\n"
         . "You may reply directly to this email. Your response will be sent to the student.\n\n"
         . "Yours faithfully,\nSCBS Administration\nUniversiti Utara Malaysia\n";
}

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
        $st = $conn->prepare('SELECT full_name, email, student_id, `School & Programme` AS programme FROM users WHERE user_id=?');
        $st->bind_param('i', $studentId); $st->execute();
        $stu = $st->get_result()->fetch_assoc();

        // Hantar email
        $sent = false;
        $mailError = '';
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
            $mail->Timeout    = 15;     // jangan tunggu terlalu lama jika sambungan disekat

            $mail->setFrom(MAIL_USERNAME, MAIL_FROM_NAME);
            $mail->addAddress($lect['email'], $lect['full_name']);
            $mail->addReplyTo($stu['email'], $stu['full_name']);

            $logoPath = __DIR__ . '/../uum1.png';
            $hasLogo = is_file($logoPath);
            if ($hasLogo) $mail->addEmbeddedImage($logoPath, 'uumlogo', 'uum-logo.png');

            $prog = trim((string)($stu['programme'] ?? ''));
            $emailData = [
                'lecturer'  => $lect['full_name'],
                'student'   => $stu['full_name'],
                'sid'       => (string)($stu['student_id'] ?? ''),
                'email'     => $stu['email'],
                'programme' => ($prog === '0') ? '' : str_replace(' | ', ' - ', $prog),
                'subject'   => $old['subject'],
                'message'   => $old['message'],
                'date'      => date('d F Y, H:i'),
                'logo_src'  => $hasLogo ? 'cid:uumlogo' : '',
            ];

            $mail->Subject = '[SCBS] ' . $old['subject'] . ' - ' . $stu['full_name'];
            $mail->isHTML(true);
            $mail->Body    = scbs_email_html($emailData);
            $mail->AltBody = scbs_email_text($emailData);

            $mail->send();
            $sent = true;
        } catch (Throwable $ex) {
            // Simpan punca sebenar supaya mudah dibetulkan
            $mailError = trim(($mail->ErrorInfo ?? '') !== '' ? $mail->ErrorInfo : $ex->getMessage());
            error_log('SCBS mail error: ' . $mailError);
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
            // TUKAR baris di bawah kepada mesej biasa (tanpa $mailError) apabila sistem sudah berfungsi
            set_flash('warning', 'The email could not be delivered, but your message was saved and the lecturer has been notified in the system. Reason: ' . $mailError);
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

// M4: Log outbound email status (Sent/Failed) and insert notification alert
