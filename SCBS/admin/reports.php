<?php
require_once '../config/database.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';
require_once '../includes/admin_ui.php';
require_admin();

/* ---------- Tempoh laporan (mingguan / bulanan) ---------- */
$type = (($_GET['type'] ?? 'monthly') === 'weekly') ? 'weekly' : 'monthly';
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
    $reportTitle = 'Weekly System Report';
    $refInput = $start->format('Y-m-d');
} else {
    $start = (clone $ref)->modify('first day of this month');
    $end = (clone $ref)->modify('last day of this month');
    $prevRef = (clone $start)->modify('first day of previous month');
    $nextRef = (clone $start)->modify('first day of next month');
    $periodLabel = $start->format('F Y');
    $reportTitle = 'Monthly System Report';
    $refInput = $start->format('Y-m');
}
$from = $start->format('Y-m-d');
$to = $end->format('Y-m-d');

$lecturers = ad_rows($conn, "SELECT user_id, full_name FROM users WHERE role='Lecturer' ORDER BY full_name");
$fLect = (int)($_GET['lecturer'] ?? 0);
$lectName = 'All lecturers';
foreach ($lecturers as $l) if ((int)$l['user_id'] === $fLect) $lectName = $l['full_name'];
if ($lectName === 'All lecturers') $fLect = 0;

/* ---------- Syarat kongsi ---------- */
$join = "FROM bookings b JOIN consultation_slots s ON s.slot_id=b.slot_id JOIN users st ON st.user_id=b.student_id JOIN users lc ON lc.user_id=s.lecturer_id";
$cond = "s.consultation_date BETWEEN ? AND ?";
$types = 'ss'; $params = [$from, $to];
if ($fLect > 0) { $cond .= ' AND s.lecturer_id=?'; $types .= 'i'; $params[] = $fLect; }

/* ---------- Senarai penuh (juga untuk CSV) ---------- */
$rows = ad_rows($conn,
    "SELECT b.status, b.booking_reason, s.consultation_date, s.start_time, s.end_time, s.consultation_type,
            st.full_name student, st.student_id sid, lc.full_name lecturer
     $join WHERE $cond ORDER BY s.consultation_date, s.start_time LIMIT 1000", $types, $params);

/* ---------- Eksport CSV ---------- */
if (($_GET['export'] ?? '') === 'csv') {
    $fname = 'scbs_' . $type . '_report_' . $from . '_to_' . $to . '.csv';
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $fname . '"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF"); // BOM supaya Excel membaca UTF-8 dengan betul
    fputcsv($out, ['Date', 'Start', 'End', 'Lecturer', 'Student', 'Student ID', 'Type', 'Reason', 'Status']);
    foreach ($rows as $r) {
        fputcsv($out, [$r['consultation_date'], substr($r['start_time'], 0, 5), substr($r['end_time'], 0, 5), $r['lecturer'], $r['student'], $r['sid'], $r['consultation_type'], $r['booking_reason'], $r['status']]);
    }
    fclose($out);
    exit;
}

/* ---------- Ringkasan ---------- */
$counts = ['Pending' => 0, 'Approved' => 0, 'Completed' => 0, 'Rejected' => 0, 'Cancelled' => 0];
foreach (ad_rows($conn, "SELECT b.status, COUNT(*) c $join WHERE $cond GROUP BY b.status", $types, $params) as $r) $counts[$r['status']] = (int)$r['c'];
$totalRequests = array_sum($counts);
$completed = $counts['Completed'];
$completionRate = $totalRequests > 0 ? (int)round($completed / $totalRequests * 100) : 0;

$byType = ['Face-to-Face' => 0, 'Online' => 0];
$totalSecs = 0;
foreach (ad_rows($conn, "SELECT s.consultation_type t, COUNT(*) c, COALESCE(SUM(TIME_TO_SEC(TIMEDIFF(s.end_time, s.start_time))),0) secs $join WHERE $cond AND b.status='Completed' GROUP BY s.consultation_type", $types, $params) as $r) {
    $byType[$r['t']] = (int)$r['c'];
    $totalSecs += (int)$r['secs'];
}

$misc = ad_row($conn, "SELECT COUNT(DISTINCT CASE WHEN b.status='Completed' THEN b.student_id END) students, COUNT(DISTINCT s.lecturer_id) lecturers $join WHERE $cond", $types, $params);
$studentsServed = (int)($misc['students'] ?? 0);
$activeLecturers = (int)($misc['lecturers'] ?? 0);

/* ---------- Mengikut pensyarah ---------- */
$byLecturer = ad_rows($conn,
    "SELECT lc.full_name, COUNT(*) total,
            SUM(b.status='Completed') completed, SUM(b.status='Approved') approved,
            SUM(b.status='Rejected') rejected, SUM(b.status='Pending') pending,
            COALESCE(SUM(CASE WHEN b.status='Completed' THEN TIME_TO_SEC(TIMEDIFF(s.end_time, s.start_time)) END),0) secs
     $join WHERE $cond GROUP BY lc.user_id, lc.full_name ORDER BY completed DESC, total DESC", $types, $params);

/* ---------- Mengikut sekolah pelajar ---------- */
$bySchool = ad_rows($conn,
    "SELECT CASE WHEN st.`School & Programme` IN ('','0') OR st.`School & Programme` IS NULL THEN 'Not specified'
                 ELSE SUBSTRING_INDEX(st.`School & Programme`, ' | ', 1) END AS school,
            COUNT(*) total, SUM(b.status='Completed') completed
     $join WHERE $cond GROUP BY school ORDER BY total DESC", $types, $params);

/* ---------- Carta harian ---------- */
$daily = [];
foreach (new DatePeriod($start, new DateInterval('P1D'), (clone $end)->modify('+1 day')) as $d) $daily[$d->format('Y-m-d')] = 0;
foreach (ad_rows($conn, "SELECT s.consultation_date d, COUNT(*) c $join WHERE $cond AND b.status='Completed' GROUP BY s.consultation_date", $types, $params) as $r) $daily[$r['d']] = (int)$r['c'];
$maxDay = max(1, max($daily));
$compact = count($daily) > 10;

function rp_duration(int $secs): string {
    $h = intdiv($secs, 3600); $m = intdiv($secs % 3600, 60);
    if ($h === 0 && $m === 0) return '0 min';
    return ($h ? $h . ' h ' : '') . ($m ? $m . ' min' : '');
}
function rp_pct(int $part, int $whole): int { return $whole > 0 ? (int)round($part / $whole * 100) : 0; }
$statusColors = ['Pending' => '#d98e04', 'Approved' => '#198754', 'Completed' => '#2f5bd8', 'Rejected' => '#dc3545', 'Cancelled' => '#6b7280'];

$q = ['type' => $type, 'lecturer' => $fLect ?: ''];
$pageTitle = 'System reports'; $base = '../'; require '../includes/header.php';
?>

<style>
  .rp { --navy: #0f1f4b; --gold: #d9a826; --line: #e8ecf4; }
  .rp-seg { display: inline-flex; padding: 4px; background: #f1f4fb; border-radius: 12px; }
  .rp-seg a { padding: 8px 18px; font-size: 0.85rem; font-weight: 600; color: #5b6b94; text-decoration: none; border-radius: 9px; }
  .rp-seg a.active { background: var(--navy); color: #fff; box-shadow: 0 4px 10px rgba(15, 31, 75, 0.25); }
  .rp-period { display: inline-flex; align-items: center; gap: 8px; }
  .rp-nav { width: 38px; height: 38px; display: inline-flex; align-items: center; justify-content: center; color: var(--navy); background: #f1f4fb; border-radius: 10px; text-decoration: none; }
  .rp-nav:hover { background: #dfe8ff; color: var(--navy); }
  .rp-period-label { min-width: 170px; text-align: center; font-weight: 700; color: var(--navy); }

  .rp-sheet { padding: 38px 40px 34px; background: #fff; border: 1px solid var(--line); border-top: 5px solid var(--gold); border-radius: 20px; box-shadow: 0 18px 44px rgba(15, 31, 75, 0.08); }
  .rp-head { display: flex; align-items: center; justify-content: space-between; gap: 24px; flex-wrap: wrap; padding-bottom: 22px; border-bottom: 1px solid var(--line); }
  .rp-brand { display: flex; align-items: center; gap: 16px; }
  .rp-brand img { width: 62px; height: 62px; object-fit: contain; }
  .rp-brand .org { font-size: 0.7rem; font-weight: 700; letter-spacing: 0.16em; text-transform: uppercase; color: #a67c00; }
  .rp-brand h2 { margin: 2px 0 0; font-size: 1.6rem; font-weight: 800; color: var(--navy); line-height: 1.15; }
  .rp-brand .sys { font-size: 0.82rem; color: #64748b; }
  .rp-meta { display: grid; grid-template-columns: auto auto; gap: 4px 18px; margin: 0; font-size: 0.84rem; }
  .rp-meta dt { font-weight: 600; color: #8a93ab; margin: 0; }
  .rp-meta dd { margin: 0; font-weight: 600; color: #0f172a; }

  .rp-sec-title { display: flex; align-items: center; gap: 10px; margin: 30px 0 14px; font-size: 0.74rem; font-weight: 800; letter-spacing: 0.14em; text-transform: uppercase; color: var(--navy); }
  .rp-sec-title::before { content: ""; width: 4px; height: 15px; border-radius: 2px; background: var(--gold); }

  .rp-stats { display: grid; grid-template-columns: 1.35fr repeat(4, 1fr); gap: 14px; margin-top: 26px; }
  .rp-stat { padding: 20px 22px; border: 1px solid var(--line); border-radius: 16px; background: #fbfcff; }
  .rp-stat .lbl { font-size: 0.78rem; font-weight: 600; color: #64748b; }
  .rp-stat .val { margin-top: 6px; font-size: 2.1rem; font-weight: 800; line-height: 1; color: var(--navy); }
  .rp-stat .sub { margin-top: 8px; font-size: 0.74rem; color: #8a93ab; }
  .rp-stat.hero { background: linear-gradient(150deg, #1a3270 0%, #0f1f4b 100%); border-color: var(--navy); }
  .rp-stat.hero .lbl, .rp-stat.hero .sub { color: rgba(255, 255, 255, 0.75); }
  .rp-stat.hero .val { font-size: 3.2rem; color: #fff; }
  .rp-stat.hero .val small { font-size: 0.95rem; font-weight: 600; color: #f2cf66; }

  .rp-cols { display: grid; grid-template-columns: 1.2fr 1fr; gap: 28px; }
  .rp-bar-row { display: grid; grid-template-columns: 92px 1fr 76px; align-items: center; gap: 12px; margin-bottom: 11px; font-size: 0.84rem; }
  .rp-bar-row .name { font-weight: 600; color: #334155; }
  .rp-bar-track { height: 10px; background: #eef1f8; border-radius: 999px; overflow: hidden; }
  .rp-bar-fill { height: 100%; border-radius: 999px; }
  .rp-bar-row .num { text-align: right; font-weight: 700; color: #0f172a; }
  .rp-bar-row .num small { font-weight: 500; color: #8a93ab; }
  .rp-type { display: flex; gap: 12px; }
  .rp-type div { flex: 1; padding: 14px 16px; border: 1px solid var(--line); border-radius: 14px; }
  .rp-type b { display: block; font-size: 1.7rem; line-height: 1.1; color: var(--navy); }
  .rp-type span { font-size: 0.78rem; font-weight: 600; color: #64748b; }

  .rp-chart { display: flex; align-items: flex-end; gap: 6px; height: 170px; padding: 14px 6px 0; border-bottom: 1px solid #d5dbe8; }
  .rp-col { flex: 1; min-width: 0; display: flex; flex-direction: column; justify-content: flex-end; align-items: center; height: 100%; }
  .rp-col .v { min-height: 14px; margin-bottom: 4px; font-size: 0.74rem; font-weight: 700; color: var(--navy); }
  .rp-col .b { width: 100%; max-width: 46px; background: #c8d3ee; border-radius: 6px 6px 0 0; }
  .rp-col.peak .b { background: var(--navy); }
  .rp-col.zero .b { background: #eef1f8; }
  .rp-labels { display: flex; gap: 6px; padding: 8px 6px 0; }
  .rp-labels span { flex: 1; min-width: 0; text-align: center; font-size: 0.72rem; font-weight: 600; line-height: 1.25; color: #64748b; }
  .rp-labels span em { display: block; font-style: normal; font-weight: 500; color: #94a3b8; }
  .rp-chart.compact .rp-col .v { font-size: 0.62rem; }
  .rp-labels.compact span { font-size: 0.6rem; }
  .rp-labels.compact span em { display: none; }

  .rp-table { width: 100%; border-collapse: collapse; font-size: 0.82rem; }
  .rp-table th { padding: 10px; text-align: left; font-size: 0.68rem; font-weight: 800; letter-spacing: 0.1em; text-transform: uppercase; color: #fff; background: var(--navy); }
  .rp-table th:first-child { border-radius: 10px 0 0 10px; }
  .rp-table th:last-child { border-radius: 0 10px 10px 0; }
  .rp-table td { padding: 10px; vertical-align: top; color: #1e293b; border-bottom: 1px solid var(--line); }
  .rp-table tr:nth-child(even) td { background: #fafbfe; }
  .rp-table .num { text-align: right; white-space: nowrap; }
  .rp-table th.num { text-align: right; }
  .rp-table .sid { display: block; font-size: 0.72rem; color: #8a93ab; }
  .rp-table .empty { padding: 28px 10px; text-align: center; color: #94a3b8; }
  .rp-badge { display: inline-block; padding: 3px 10px; font-size: 0.7rem; font-weight: 700; color: #fff; border-radius: 6px; white-space: nowrap; }
  .rp-note { margin-top: 10px; font-size: 0.76rem; color: #94a3b8; }
  .rp-sign { display: grid; grid-template-columns: 1fr 1fr; gap: 60px; margin-top: 56px; }
  .rp-sign div { padding-top: 8px; border-top: 1px solid #94a3b8; font-size: 0.8rem; color: #475569; }
  .rp-sign b { display: block; margin-top: 2px; color: #0f172a; }
  .rp-foot { margin: 26px 0 0; font-size: 0.72rem; text-align: center; color: #94a3b8; }

  @media (max-width: 1199.98px) { .rp-stats { grid-template-columns: 1fr 1fr; } .rp-stat.hero { grid-column: 1 / -1; } }
  @media (max-width: 991.98px) { .rp-cols { grid-template-columns: 1fr; } .rp-sheet { padding: 26px 20px; } }

  @page { size: A4; margin: 12mm; }
  @media print {
    html, body { background: #fff !important; }
    .scbs-navbar, body > footer, .dashboard-layout > aside, .sb-backdrop, .sb-nav-toggle, .ad-bar, .ad-head, .alert, .am-overlay { display: none !important; }
    body:has(.dashboard-layout) main.container { width: 100% !important; max-width: none !important; margin: 0 !important; padding: 0 !important; }
    .dashboard-layout { display: block !important; }
    .dashboard-main { padding: 0 !important; margin: 0 !important; }
    .rp-sheet { padding: 0; border: 0; border-radius: 0; box-shadow: none; }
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

    <div class="ad-head">
      <span class="eyebrow">ADMIN PORTAL</span>
      <h2 class="fw-bold mt-2">System reports</h2>
      <p class="text-secondary mb-0">Weekly and monthly summary of all consultations, ready to print or export.</p>
    </div>

    <form class="ad-bar" method="get" id="rpForm">
      <input type="hidden" name="type" value="<?= e($type) ?>">
      <div class="rp-seg">
        <a class="<?= $type === 'weekly' ? 'active' : '' ?>" href="reports.php<?= e(ad_qs(['type' => 'weekly', 'ref' => $ref->format('Y-m-d'), 'lecturer' => $fLect ?: ''], ['type', 'ref', 'lecturer'])) ?>">Weekly</a>
        <a class="<?= $type === 'monthly' ? 'active' : '' ?>" href="reports.php<?= e(ad_qs(['type' => 'monthly', 'ref' => $ref->format('Y-m-d'), 'lecturer' => $fLect ?: ''], ['type', 'ref', 'lecturer'])) ?>">Monthly</a>
      </div>
      <div class="rp-period">
        <a class="rp-nav" title="Previous" href="reports.php<?= e(ad_qs($q + ['ref' => $prevRef->format('Y-m-d')], ['type', 'ref', 'lecturer'])) ?>"><i class="bi bi-chevron-left"></i></a>
        <span class="rp-period-label"><?= e($periodLabel) ?></span>
        <a class="rp-nav" title="Next" href="reports.php<?= e(ad_qs($q + ['ref' => $nextRef->format('Y-m-d')], ['type', 'ref', 'lecturer'])) ?>"><i class="bi bi-chevron-right"></i></a>
      </div>
      <div>
        <label><?= $type === 'weekly' ? 'Pick a date' : 'Pick a month' ?></label>
        <input class="form-control" type="<?= $type === 'weekly' ? 'date' : 'month' ?>" name="ref" value="<?= e($refInput) ?>" onchange="document.getElementById('rpForm').submit()">
      </div>
      <div>
        <label>Lecturer</label>
        <select class="form-select" name="lecturer" onchange="document.getElementById('rpForm').submit()">
          <option value="">All lecturers</option>
          <?php foreach ($lecturers as $l): ?><option value="<?= (int)$l['user_id'] ?>" <?= $fLect === (int)$l['user_id'] ? 'selected' : '' ?>><?= e($l['full_name']) ?></option><?php endforeach; ?>
        </select>
      </div>
      <div class="ms-auto d-flex gap-2">
        <a class="ad-btn light" href="reports.php<?= e(ad_qs($q + ['ref' => $ref->format('Y-m-d'), 'export' => 'csv'], ['type', 'ref', 'lecturer', 'export'])) ?>"><i class="bi bi-filetype-csv"></i> Export CSV</a>
        <button type="button" class="ad-btn" onclick="window.print()"><i class="bi bi-printer-fill"></i> Print / Save as PDF</button>
      </div>
    </form>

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
          <dt>Period</dt><dd><?= e($periodLabel) ?></dd>
          <dt>Scope</dt><dd><?= e($lectName) ?></dd>
          <dt>Prepared by</dt><dd><?= e(current_user()['full_name']) ?></dd>
          <dt>Generated</dt><dd><?= e(date('d M Y, H:i')) ?></dd>
        </dl>
      </header>

      <div class="rp-stats">
        <div class="rp-stat hero">
          <div class="lbl">Consultations completed</div>
          <div class="val"><?= $completed ?> <small>of <?= $totalRequests ?> requests</small></div>
          <div class="sub">Completion rate: <?= $completionRate ?>%</div>
        </div>
        <div class="rp-stat"><div class="lbl">Total requests</div><div class="val"><?= $totalRequests ?></div><div class="sub">All statuses</div></div>
        <div class="rp-stat"><div class="lbl">Students served</div><div class="val"><?= $studentsServed ?></div><div class="sub">Unique, completed</div></div>
        <div class="rp-stat"><div class="lbl">Active lecturers</div><div class="val"><?= $activeLecturers ?></div><div class="sub">With requests</div></div>
        <div class="rp-stat"><div class="lbl">Consultation time</div><div class="val" style="font-size:1.5rem;"><?= e(rp_duration($totalSecs)) ?></div><div class="sub">Completed sessions</div></div>
      </div>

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
        </div>
      </div>

      <div class="rp-sec-title">Completed consultations per day</div>
      <div class="rp-chart <?= $compact ? 'compact' : '' ?>">
        <?php foreach ($daily as $date => $n):
            $h = $n > 0 ? max(8, (int)round($n / $maxDay * 100)) : 3;
            $cls = $n === 0 ? 'zero' : ($n === $maxDay ? 'peak' : ''); ?>
          <div class="rp-col <?= $cls ?>" title="<?= e(date('D, d M Y', strtotime($date))) ?>: <?= $n ?>">
            <span class="v"><?= $n > 0 ? $n : '' ?></span><div class="b" style="height: <?= $h ?>%;"></div>
          </div>
        <?php endforeach; ?>
      </div>
      <div class="rp-labels <?= $compact ? 'compact' : '' ?>">
        <?php foreach ($daily as $date => $n): $t = strtotime($date); ?>
          <span><?= $compact ? date('j', $t) : date('D', $t) ?><em><?= date('d M', $t) ?></em></span>
        <?php endforeach; ?>
      </div>

      <div class="rp-sec-title">By lecturer</div>
      <table class="rp-table">
        <thead><tr><th>Lecturer</th><th class="num">Requests</th><th class="num">Completed</th><th class="num">Approved</th><th class="num">Pending</th><th class="num">Rejected</th><th class="num">Completion</th><th class="num">Time</th></tr></thead>
        <tbody>
          <?php if ($byLecturer): foreach ($byLecturer as $r): ?>
            <tr>
              <td><?= e($r['full_name']) ?></td>
              <td class="num"><?= (int)$r['total'] ?></td>
              <td class="num"><strong><?= (int)$r['completed'] ?></strong></td>
              <td class="num"><?= (int)$r['approved'] ?></td>
              <td class="num"><?= (int)$r['pending'] ?></td>
              <td class="num"><?= (int)$r['rejected'] ?></td>
              <td class="num"><?= rp_pct((int)$r['completed'], (int)$r['total']) ?>%</td>
              <td class="num"><?= e(rp_duration((int)$r['secs'])) ?></td>
            </tr>
          <?php endforeach; else: ?>
            <tr><td colspan="8" class="empty">No consultations in this period.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>

      <div class="rp-sec-title">By student school</div>
      <table class="rp-table">
        <thead><tr><th>School</th><th class="num">Requests</th><th class="num">Completed</th><th class="num">Share</th></tr></thead>
        <tbody>
          <?php if ($bySchool): foreach ($bySchool as $r): ?>
            <tr>
              <td><?= e($r['school']) ?></td>
              <td class="num"><?= (int)$r['total'] ?></td>
              <td class="num"><?= (int)$r['completed'] ?></td>
              <td class="num"><?= rp_pct((int)$r['total'], $totalRequests) ?>%</td>
            </tr>
          <?php endforeach; else: ?>
            <tr><td colspan="4" class="empty">No data for this period.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>

      <div class="rp-sec-title">Consultation details</div>
      <table class="rp-table">
        <thead><tr><th style="width:34px;">#</th><th>Date</th><th>Time</th><th>Lecturer</th><th>Student</th><th>Type</th><th>Status</th></tr></thead>
        <tbody>
          <?php if ($rows): foreach ($rows as $i => $r): ?>
            <tr>
              <td><?= $i + 1 ?></td>
              <td style="white-space:nowrap;"><?= e(date('d M Y', strtotime($r['consultation_date']))) ?></td>
              <td style="white-space:nowrap;"><?= e(substr($r['start_time'], 0, 5)) ?>–<?= e(substr($r['end_time'], 0, 5)) ?></td>
              <td><?= e($r['lecturer']) ?></td>
              <td><?= e($r['student']) ?><?php if (!empty($r['sid'])): ?><span class="sid"><?= e($r['sid']) ?></span><?php endif; ?></td>
              <td><?= e($r['consultation_type']) ?></td>
              <td><span class="rp-badge" style="background: <?= $statusColors[$r['status']] ?? '#6b7280' ?>;"><?= e($r['status']) ?></span></td>
            </tr>
          <?php endforeach; else: ?>
            <tr><td colspan="7" class="empty">No consultations were scheduled in this period.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
      <?php if (count($rows) >= 1000): ?><p class="rp-note">Only the first 1,000 consultations are listed.</p><?php endif; ?>

      <div class="rp-sign">
        <div>Prepared by<b><?= e(current_user()['full_name']) ?></b></div>
        <div>Verified by<b>&nbsp;</b></div>
      </div>
      <p class="rp-foot">Generated by SCBS on <?= e(date('d M Y, H:i')) ?> &middot; Universiti Utara Malaysia</p>
    </article>

  </section>
</div>

<?php admin_ui_assets(); ?>
<?php require '../includes/footer.php'; ?>