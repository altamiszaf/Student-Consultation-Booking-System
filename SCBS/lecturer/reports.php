<?php
require_once '../config/database.php';
require_once '../includes/auth.php';
require_lecturer();
$uid = (int)current_user()['user_id'];

/* ---------- Tempoh laporan (mingguan / bulanan) ---------- */
$type = (($_GET['type'] ?? 'weekly') === 'monthly') ? 'monthly' : 'weekly';
try {
    $ref = new DateTime(trim($_GET['ref'] ?? 'today'));
} catch (Throwable $e) {
    $ref = new DateTime('today');
}
$ref->setTime(0, 0);

if ($type === 'weekly') {
    $start = (clone $ref)->modify('monday this week');
    $end = (clone $start)->modify('+6 days');
    $prevRef = (clone $start)->modify('-7 days');
    $nextRef = (clone $start)->modify('+7 days');
    $periodLabel = $start->format('d M Y') . ' – ' . $end->format('d M Y');
    $reportTitle = 'Weekly Consultation Report';
    $refInput = $start->format('Y-m-d');
} else {
    $start = (clone $ref)->modify('first day of this month');
    $end = (clone $ref)->modify('last day of this month');
    $prevRef = (clone $start)->modify('first day of previous month');
    $nextRef = (clone $start)->modify('first day of next month');
    $periodLabel = $start->format('F Y');
    $reportTitle = 'Monthly Consultation Report';
    $refInput = $start->format('Y-m');
}
$from = $start->format('Y-m-d');
$to = $end->format('Y-m-d');

/* ---------- Maklumat pensyarah ---------- */
$st = $conn->prepare('SELECT full_name, email, staff_id FROM users WHERE user_id=?');
$st->bind_param('i', $uid); $st->execute();
$lecturer = $st->get_result()->fetch_assoc() ?: ['full_name' => '', 'email' => '', 'staff_id' => ''];

/* ---------- Jumlah mengikut status ---------- */
$counts = ['Pending' => 0, 'Approved' => 0, 'Completed' => 0, 'Rejected' => 0, 'Cancelled' => 0];
$st = $conn->prepare("SELECT b.status, COUNT(*) total FROM bookings b JOIN consultation_slots s ON s.slot_id=b.slot_id WHERE s.lecturer_id=? AND s.consultation_date BETWEEN ? AND ? GROUP BY b.status");
$st->bind_param('iss', $uid, $from, $to); $st->execute();
foreach ($st->get_result() as $r) $counts[$r['status']] = (int)$r['total'];
$totalRequests = array_sum($counts);
$completed = $counts['Completed'];

/* ---------- Konsultasi yang selesai: jenis + jam ---------- */
$byType = ['Face-to-Face' => 0, 'Online' => 0];
$totalSecs = 0;
$st = $conn->prepare("SELECT s.consultation_type t, COUNT(*) c, COALESCE(SUM(TIME_TO_SEC(TIMEDIFF(s.end_time, s.start_time))),0) secs FROM bookings b JOIN consultation_slots s ON s.slot_id=b.slot_id WHERE s.lecturer_id=? AND b.status='Completed' AND s.consultation_date BETWEEN ? AND ? GROUP BY s.consultation_type");
$st->bind_param('iss', $uid, $from, $to); $st->execute();
foreach ($st->get_result() as $r) {
    $byType[$r['t']] = (int)$r['c'];
    $totalSecs += (int)$r['secs'];
}

$st = $conn->prepare("SELECT COUNT(DISTINCT b.student_id) c FROM bookings b JOIN consultation_slots s ON s.slot_id=b.slot_id WHERE s.lecturer_id=? AND b.status='Completed' AND s.consultation_date BETWEEN ? AND ?");
$st->bind_param('iss', $uid, $from, $to); $st->execute();
$uniqueStudents = (int)($st->get_result()->fetch_assoc()['c'] ?? 0);

/* ---------- Carta harian (konsultasi selesai) ---------- */
$daily = [];
$period = new DatePeriod($start, new DateInterval('P1D'), (clone $end)->modify('+1 day'));
foreach ($period as $d) $daily[$d->format('Y-m-d')] = 0;
$st = $conn->prepare("SELECT s.consultation_date d, COUNT(*) c FROM bookings b JOIN consultation_slots s ON s.slot_id=b.slot_id WHERE s.lecturer_id=? AND b.status='Completed' AND s.consultation_date BETWEEN ? AND ? GROUP BY s.consultation_date");
$st->bind_param('iss', $uid, $from, $to); $st->execute();
foreach ($st->get_result() as $r) $daily[$r['d']] = (int)$r['c'];
$maxDay = max(1, max($daily));

/* ---------- Senarai penuh ---------- */
$st = $conn->prepare("SELECT b.status, b.booking_reason, s.consultation_date, s.start_time, s.end_time, s.consultation_type, u.full_name student, u.student_id FROM bookings b JOIN consultation_slots s ON s.slot_id=b.slot_id JOIN users u ON u.user_id=b.student_id WHERE s.lecturer_id=? AND s.consultation_date BETWEEN ? AND ? ORDER BY s.consultation_date, s.start_time");
$st->bind_param('iss', $uid, $from, $to); $st->execute();
$rows = $st->get_result()->fetch_all(MYSQLI_ASSOC);

/* ---------- Pembantu ---------- */
function rp_duration(int $secs): string {
    $h = intdiv($secs, 3600);
    $m = intdiv($secs % 3600, 60);
    if ($h === 0 && $m === 0) return '0 min';
    return ($h ? $h . ' h ' : '') . ($m ? $m . ' min' : '');
}
function rp_pct(int $part, int $whole): int {
    return $whole > 0 ? (int)round($part / $whole * 100) : 0;
}
$completionRate = rp_pct($completed, $totalRequests);
$statusColors = ['Pending' => '#d98e04', 'Approved' => '#198754', 'Completed' => '#2f5bd8', 'Rejected' => '#dc3545', 'Cancelled' => '#6b7280'];
$compact = count($daily) > 10;

$pageTitle = 'Reports'; $base = '../'; require '../includes/header.php';
?>

<style>
  /* ===== Reports ===== */
  .rp { --navy: #0f1f4b; --gold: #d9a826; --line: #e8ecf4; }

  .rp-pagehead { margin-bottom: 22px; }

  /* kawalan tapis */
  .rp-controls {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 14px 18px;
    padding: 16px 20px;
    margin-bottom: 22px;
    background: #fff;
    border: 1px solid var(--line);
    border-radius: 18px;
    box-shadow: 0 8px 24px rgba(15, 31, 75, 0.05);
  }
  .rp-seg { display: inline-flex; padding: 4px; background: #f1f4fb; border-radius: 12px; }
  .rp-seg a {
    padding: 8px 18px;
    font-size: 0.85rem;
    font-weight: 600;
    color: #5b6b94;
    text-decoration: none;
    border-radius: 9px;
    transition: background 0.15s, color 0.15s;
  }
  .rp-seg a.active { background: var(--navy); color: #fff; box-shadow: 0 4px 10px rgba(15, 31, 75, 0.25); }
  .rp-seg a:not(.active):hover { color: var(--navy); }

  .rp-period { display: inline-flex; align-items: center; gap: 8px; }
  .rp-nav {
    width: 38px; height: 38px;
    display: inline-flex; align-items: center; justify-content: center;
    color: var(--navy);
    background: #f1f4fb;
    border-radius: 10px;
    text-decoration: none;
    transition: background 0.15s;
  }
  .rp-nav:hover { background: #dfe8ff; color: var(--navy); }
  .rp-period-label { min-width: 190px; text-align: center; font-weight: 700; color: var(--navy); }
  .rp-controls input[type="date"],
  .rp-controls input[type="month"] {
    padding: 8px 12px;
    font-size: 0.85rem;
    color: #0f172a;
    border: 1px solid #cbd5e1;
    border-radius: 10px;
    background: #f8fafc;
  }
  .rp-print {
    margin-left: auto;
    display: inline-flex; align-items: center; gap: 8px;
    padding: 10px 20px;
    font-size: 0.88rem; font-weight: 700;
    color: #fff;
    background: var(--navy);
    border: 0;
    border-radius: 12px;
    box-shadow: 0 8px 18px rgba(15, 31, 75, 0.25);
    cursor: pointer;
    transition: transform 0.15s, background 0.15s;
  }
  .rp-print:hover { background: #1a3270; transform: translateY(-1px); }

  /* helaian laporan */
  .rp-sheet {
    padding: 38px 40px 34px;
    background: #fff;
    border: 1px solid var(--line);
    border-top: 5px solid var(--gold);
    border-radius: 20px;
    box-shadow: 0 18px 44px rgba(15, 31, 75, 0.08);
  }

  .rp-head { display: flex; align-items: center; justify-content: space-between; gap: 24px; flex-wrap: wrap; padding-bottom: 22px; border-bottom: 1px solid var(--line); }
  .rp-brand { display: flex; align-items: center; gap: 16px; }
  .rp-brand img { width: 62px; height: 62px; object-fit: contain; }
  .rp-brand .org { font-size: 0.7rem; font-weight: 700; letter-spacing: 0.16em; text-transform: uppercase; color: #a67c00; }
  .rp-brand h2 { margin: 2px 0 0; font-size: 1.6rem; font-weight: 800; color: var(--navy); line-height: 1.15; }
  .rp-brand .sys { font-size: 0.82rem; color: #64748b; }

  .rp-meta { display: grid; grid-template-columns: auto auto; gap: 4px 18px; font-size: 0.84rem; }
  .rp-meta dt { font-weight: 600; color: #8a93ab; margin: 0; }
  .rp-meta dd { margin: 0; font-weight: 600; color: #0f172a; }

  .rp-sec-title {
    display: flex; align-items: center; gap: 10px;
    margin: 30px 0 14px;
    font-size: 0.74rem; font-weight: 800; letter-spacing: 0.14em; text-transform: uppercase;
    color: var(--navy);
  }
  .rp-sec-title::before { content: ""; width: 4px; height: 15px; border-radius: 2px; background: var(--gold); }

  /* kad ringkasan */
  .rp-stats { display: grid; grid-template-columns: 1.35fr repeat(3, 1fr); gap: 14px; margin-top: 26px; }
  .rp-stat { padding: 20px 22px; border: 1px solid var(--line); border-radius: 16px; background: #fbfcff; }
  .rp-stat .lbl { font-size: 0.78rem; font-weight: 600; color: #64748b; }
  .rp-stat .val { margin-top: 6px; font-size: 2.4rem; font-weight: 800; line-height: 1; color: var(--navy); }
  .rp-stat .sub { margin-top: 8px; font-size: 0.76rem; color: #8a93ab; }
  .rp-stat.hero { background: linear-gradient(150deg, #1a3270 0%, #0f1f4b 100%); border-color: var(--navy); }
  .rp-stat.hero .lbl, .rp-stat.hero .sub { color: rgba(255, 255, 255, 0.75); }
  .rp-stat.hero .val { font-size: 3.4rem; color: #fff; }
  .rp-stat.hero .val small { font-size: 1rem; font-weight: 600; color: #f2cf66; }

  .rp-cols { display: grid; grid-template-columns: 1.2fr 1fr; gap: 28px; }

  /* bar status */
  .rp-bar-row { display: grid; grid-template-columns: 92px 1fr 70px; align-items: center; gap: 12px; margin-bottom: 11px; font-size: 0.84rem; }
  .rp-bar-row .name { font-weight: 600; color: #334155; }
  .rp-bar-track { height: 10px; background: #eef1f8; border-radius: 999px; overflow: hidden; }
  .rp-bar-fill { height: 100%; border-radius: 999px; }
  .rp-bar-row .num { text-align: right; font-weight: 700; color: #0f172a; }
  .rp-bar-row .num small { font-weight: 500; color: #8a93ab; }

  .rp-type { display: flex; gap: 12px; }
  .rp-type div { flex: 1; padding: 14px 16px; border: 1px solid var(--line); border-radius: 14px; }
  .rp-type b { display: block; font-size: 1.7rem; color: var(--navy); line-height: 1.1; }
  .rp-type span { font-size: 0.78rem; font-weight: 600; color: #64748b; }
  .rp-mini { margin-top: 12px; display: flex; justify-content: space-between; padding: 12px 16px; background: #fbf1d3; border-radius: 12px; font-size: 0.84rem; font-weight: 600; color: #6b5200; }

  /* carta harian */
  .rp-chart { display: flex; align-items: flex-end; gap: 6px; height: 170px; padding: 14px 6px 0; border-bottom: 1px solid #d5dbe8; }
  .rp-col { flex: 1; min-width: 0; display: flex; flex-direction: column; justify-content: flex-end; align-items: center; height: 100%; }
  .rp-col .v { font-size: 0.74rem; font-weight: 700; color: var(--navy); margin-bottom: 4px; min-height: 14px; }
  .rp-col .b { width: 100%; max-width: 46px; background: #c8d3ee; border-radius: 6px 6px 0 0; }
  .rp-col.peak .b { background: var(--navy); }
  .rp-col.zero .b { background: #eef1f8; }
  .rp-labels { display: flex; gap: 6px; padding: 8px 6px 0; }
  .rp-labels span { flex: 1; min-width: 0; text-align: center; font-size: 0.72rem; font-weight: 600; color: #64748b; line-height: 1.25; }
  .rp-labels span em { display: block; font-style: normal; font-weight: 500; color: #94a3b8; }
  .rp-chart.compact .rp-col .v { font-size: 0.62rem; }
  .rp-labels.compact span { font-size: 0.6rem; }
  .rp-labels.compact span em { display: none; }

  /* jadual */
  .rp-table { width: 100%; border-collapse: collapse; font-size: 0.82rem; }
  .rp-table th {
    padding: 10px 10px;
    text-align: left;
    font-size: 0.68rem; font-weight: 800; letter-spacing: 0.1em; text-transform: uppercase;
    color: #fff; background: var(--navy);
  }
  .rp-table th:first-child { border-radius: 10px 0 0 10px; }
  .rp-table th:last-child { border-radius: 0 10px 10px 0; }
  .rp-table td { padding: 10px; vertical-align: top; border-bottom: 1px solid var(--line); color: #1e293b; }
  .rp-table tr:nth-child(even) td { background: #fafbfe; }
  .rp-table .sid { display: block; font-size: 0.72rem; color: #8a93ab; }
  .rp-table .empty { padding: 30px 10px; text-align: center; color: #94a3b8; }
  .rp-badge { display: inline-block; padding: 3px 10px; font-size: 0.7rem; font-weight: 700; color: #fff; border-radius: 6px; white-space: nowrap; }

  /* tandatangan */
  .rp-sign { display: grid; grid-template-columns: 1fr 1fr; gap: 60px; margin-top: 56px; }
  .rp-sign div { padding-top: 8px; border-top: 1px solid #94a3b8; font-size: 0.8rem; color: #475569; }
  .rp-sign b { display: block; margin-top: 2px; color: #0f172a; }
  .rp-foot { margin-top: 26px; font-size: 0.72rem; text-align: center; color: #94a3b8; }

  @media (max-width: 991.98px) {
    .rp-stats { grid-template-columns: 1fr 1fr; }
    .rp-stat.hero { grid-column: 1 / -1; }
    .rp-cols { grid-template-columns: 1fr; }
    .rp-sheet { padding: 26px 20px; }
    .rp-print { margin-left: 0; }
  }

  /* ===== Cetak (A4) ===== */
  @page { size: A4; margin: 12mm; }
  @media print {
    html, body { background: #fff !important; }
    .scbs-navbar, body > footer, .dashboard-layout > aside,
    .sb-backdrop, .sb-nav-toggle, .rp-controls, .rp-pagehead, .alert { display: none !important; }
    body:has(.dashboard-layout) main.container { width: 100% !important; max-width: none !important; margin: 0 !important; padding: 0 !important; }
    .dashboard-layout { display: block !important; }
    .dashboard-main { padding: 0 !important; margin: 0 !important; }
    .rp-sheet { padding: 0; border: 0; border-radius: 0; box-shadow: none; }

    /* Cetak: hanya bahagian Consultation details */
    .rp-head, .rp-stats, .rp-cols, .rp-chart, .rp-labels, .rp-sign, .rp-foot,
    .rp-sheet > .rp-sec-title:not(.rp-keep) { display: none !important; }
    .rp-sheet > .rp-sec-title.rp-keep { margin-top: 0; }
    .rp-sheet, .rp-sheet * { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    .rp-stat, .rp-chart, .rp-sign, .rp-type, .rp-bar-row { break-inside: avoid; }
    .rp-table thead { display: table-header-group; }
    .rp-table tr { break-inside: avoid; }
    .rp-sec-title { break-after: avoid; }
  }
</style>

<div class="dashboard-layout rp">
  <aside><?php require '../includes/sidebar.php'; ?></aside>
  <section class="dashboard-main">

    <div class="rp-pagehead">
      <span class="eyebrow">LECTURER PORTAL</span>
      <h2 class="fw-bold mt-2">Consultation reports</h2>
      <p class="text-secondary mb-0">Weekly and monthly summary of your consultations, ready to print.</p>
    </div>

    <!-- Kawalan -->
    <form class="rp-controls" method="get" id="rpForm">
      <input type="hidden" name="type" value="<?= e($type) ?>">

      <div class="rp-seg" role="tablist">
        <a class="<?= $type === 'weekly' ? 'active' : '' ?>" href="?type=weekly&ref=<?= e($ref->format('Y-m-d')) ?>">Weekly</a>
        <a class="<?= $type === 'monthly' ? 'active' : '' ?>" href="?type=monthly&ref=<?= e($ref->format('Y-m-d')) ?>">Monthly</a>
      </div>

      <div class="rp-period">
        <a class="rp-nav" href="?type=<?= e($type) ?>&ref=<?= e($prevRef->format('Y-m-d')) ?>" title="Previous"><i class="bi bi-chevron-left"></i></a>
        <span class="rp-period-label"><?= e($periodLabel) ?></span>
        <a class="rp-nav" href="?type=<?= e($type) ?>&ref=<?= e($nextRef->format('Y-m-d')) ?>" title="Next"><i class="bi bi-chevron-right"></i></a>
      </div>

      <?php if ($type === 'weekly'): ?>
        <input type="date" name="ref" value="<?= e($refInput) ?>" onchange="document.getElementById('rpForm').submit()" aria-label="Pick a date in the week">
      <?php else: ?>
        <input type="month" name="ref" value="<?= e($refInput) ?>" onchange="document.getElementById('rpForm').submit()" aria-label="Pick a month">
      <?php endif; ?>

      <button type="button" class="rp-print" onclick="window.print()">
        <i class="bi bi-printer-fill"></i> Print / Save as PDF
      </button>
    </form>

    <!-- Helaian laporan -->
    <article class="rp-sheet">

      <header class="rp-head">
        <div class="rp-brand">
          <img src="../uum1.png" alt="UUM" onerror="this.style.display='none'">
          <div>
            <div class="org">Universiti Utara Malaysia</div>
            <h2><?= e($reportTitle) ?></h2>
            <div class="sys">Student Consultation Booking System (SCBS)</div>
          </div>
        </div>
        <dl class="rp-meta">
          <dt>Lecturer</dt><dd><?= e($lecturer['full_name']) ?></dd>
          <?php if (!empty($lecturer['staff_id'])): ?><dt>Staff ID</dt><dd><?= e($lecturer['staff_id']) ?></dd><?php endif; ?>
          <dt>Period</dt><dd><?= e($periodLabel) ?></dd>
          <dt>Generated</dt><dd><?= e(date('d M Y, H:i')) ?></dd>
        </dl>
      </header>

      <!-- Ringkasan -->
      <div class="rp-stats">
        <div class="rp-stat hero">
          <div class="lbl">Consultations completed</div>
          <div class="val"><?= $completed ?> <small>of <?= $totalRequests ?> requests</small></div>
          <div class="sub">Completion rate: <?= $completionRate ?>%</div>
        </div>
        <div class="rp-stat">
          <div class="lbl">Total requests</div>
          <div class="val"><?= $totalRequests ?></div>
          <div class="sub">All statuses in this period</div>
        </div>
        <div class="rp-stat">
          <div class="lbl">Students met</div>
          <div class="val"><?= $uniqueStudents ?></div>
          <div class="sub">Unique students (completed)</div>
        </div>
        <div class="rp-stat">
          <div class="lbl">Consultation time</div>
          <div class="val" style="font-size:1.7rem;"><?= e(rp_duration($totalSecs)) ?></div>
          <div class="sub">Total of completed sessions</div>
        </div>
      </div>

      <!-- Status + jenis -->
      <div class="rp-cols">
        <div>
          <div class="rp-sec-title">Requests by status</div>
          <?php foreach ($counts as $status => $n): ?>
            <div class="rp-bar-row">
              <span class="name"><?= e($status) ?></span>
              <div class="rp-bar-track"><div class="rp-bar-fill" style="width: <?= rp_pct($n, $totalRequests) ?>%; background: <?= $statusColors[$status] ?>;"></div></div>
              <span class="num"><?= $n ?> <small>(<?= rp_pct($n, $totalRequests) ?>%)</small></span>
            </div>
          <?php endforeach; ?>
        </div>

        <div>
          <div class="rp-sec-title">Completed by type</div>
          <div class="rp-type">
            <div><b><?= $byType['Face-to-Face'] ?></b><span>Face-to-face</span></div>
            <div><b><?= $byType['Online'] ?></b><span>Online</span></div>
          </div>
          <div class="rp-mini">
            <span>Upcoming (approved)</span><span><?= $counts['Approved'] ?></span>
          </div>
        </div>
      </div>

      <!-- Carta -->
      <div class="rp-sec-title">Completed consultations per day</div>
      <div class="rp-chart <?= $compact ? 'compact' : '' ?>">
        <?php foreach ($daily as $date => $n):
            $h = $n > 0 ? max(8, (int)round($n / $maxDay * 100)) : 3;
            $cls = $n === 0 ? 'zero' : ($n === $maxDay ? 'peak' : ''); ?>
          <div class="rp-col <?= $cls ?>" title="<?= e(date('D, d M Y', strtotime($date))) ?>: <?= $n ?>">
            <span class="v"><?= $n > 0 ? $n : '' ?></span>
            <div class="b" style="height: <?= $h ?>%;"></div>
          </div>
        <?php endforeach; ?>
      </div>
      <div class="rp-labels <?= $compact ? 'compact' : '' ?>">
        <?php foreach ($daily as $date => $n): $t = strtotime($date); ?>
          <span><?= $compact ? date('j', $t) : date('D', $t) ?><em><?= date('d M', $t) ?></em></span>
        <?php endforeach; ?>
      </div>

      <!-- Senarai -->
      <div class="rp-sec-title rp-keep">Consultation details</div>
      <table class="rp-table">
        <thead>
          <tr><th style="width:34px;">#</th><th>Date</th><th>Time</th><th>Student</th><th>Type</th><th>Reason</th><th>Status</th></tr>
        </thead>
        <tbody>
          <?php if ($rows): foreach ($rows as $i => $r): ?>
            <tr>
              <td><?= $i + 1 ?></td>
              <td style="white-space:nowrap;"><?= e(date('d M Y', strtotime($r['consultation_date']))) ?></td>
              <td style="white-space:nowrap;"><?= e(substr($r['start_time'], 0, 5)) ?>–<?= e(substr($r['end_time'], 0, 5)) ?></td>
              <td><?= e($r['student']) ?><?php if (!empty($r['student_id'])): ?><span class="sid"><?= e($r['student_id']) ?></span><?php endif; ?></td>
              <td><?= e($r['consultation_type']) ?></td>
              <td><?= e(mb_strimwidth($r['booking_reason'], 0, 70, '…')) ?></td>
              <td><span class="rp-badge" style="background: <?= $statusColors[$r['status']] ?? '#6b7280' ?>;"><?= e($r['status']) ?></span></td>
            </tr>
          <?php endforeach; else: ?>
            <tr><td colspan="7" class="empty">No consultations were scheduled in this period.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>

      <!-- Tandatangan -->
      <div class="rp-sign">
        <div>Prepared by<b><?= e($lecturer['full_name']) ?></b></div>
        <div>Verified by<b>&nbsp;</b></div>
      </div>

      <p class="rp-foot">Generated by SCBS on <?= e(date('d M Y, H:i')) ?> &middot; Universiti Utara Malaysia</p>
    </article>

  </section>
</div>

<?php require '../includes/footer.php'; ?>