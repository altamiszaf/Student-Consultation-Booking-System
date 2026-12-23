<?php
// includes/admin_ui.php - bahagian kongsi untuk semua halaman Admin
// (semakan akses, pembantu pertanyaan, gaya, dan pop-up pengesahan)

// Semakan akses Admin (hanya dibina jika belum wujud dalam auth.php)
if (!function_exists('require_admin')) {
    function require_admin(): void {
        $u = current_user();
        if (!$u) {
            header('Location: ../login.php');
            exit;
        }
        if (($u['role'] ?? '') !== 'Admin') {
            http_response_code(403);
            exit('You do not have permission to access this page.');
        }
    }
}

/** Jalankan SELECT dengan parameter dinamik dan pulangkan semua baris. */
function ad_rows(mysqli $conn, string $sql, string $types = '', array $params = []): array {
    $st = $conn->prepare($sql);
    if ($types !== '') $st->bind_param($types, ...$params);
    $st->execute();
    return $st->get_result()->fetch_all(MYSQLI_ASSOC);
}

/** Jalankan SELECT dan pulangkan satu baris. */
function ad_row(mysqli $conn, string $sql, string $types = '', array $params = []): array {
    $rows = ad_rows($conn, $sql, $types, $params);
    return $rows[0] ?? [];
}

/** Kata laluan sementara yang mudah dibaca (tanpa huruf mengelirukan). */
function ad_temp_password(int $len = 10): string {
    $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghjkmnpqrstuvwxyz23456789';
    $out = '';
    for ($i = 0; $i < $len; $i++) $out .= $chars[random_int(0, strlen($chars) - 1)];
    return $out;
}

/** Bina query string daripada kekunci yang dibenarkan sahaja. */
function ad_qs(array $src, array $allowed): string {
    $keep = [];
    foreach ($allowed as $k) {
        if (isset($src[$k]) && $src[$k] !== '') $keep[$k] = $src[$k];
    }
    return $keep ? '?' . http_build_query($keep) : '';
}

/** Cetak gaya + pop-up pengesahan + skrip. Panggil sekali dalam setiap halaman admin. */
function admin_ui_assets(): void { ?>
<style>
  /* ===== Gaya kongsi halaman Admin ===== */
  .ad-head { margin-bottom: 22px; }
  .ad-bar {
    display: flex; flex-wrap: wrap; align-items: flex-end; gap: 12px 14px;
    padding: 16px 18px; margin-bottom: 20px;
    background: #fff; border: 1px solid #e8ecf4; border-radius: 18px;
    box-shadow: 0 8px 24px rgba(15, 31, 75, 0.05);
  }
  .ad-bar label { display: block; margin-bottom: 4px; font-size: 0.72rem; font-weight: 700; letter-spacing: 0.06em; text-transform: uppercase; color: #8a93ab; }
  .ad-bar .form-control, .ad-bar .form-select { min-width: 150px; font-size: 0.88rem; border-radius: 10px; }
  .ad-bar .grow { flex: 1 1 220px; }
  .ad-btn {
    display: inline-flex; align-items: center; gap: 8px; padding: 9px 18px;
    font-size: 0.86rem; font-weight: 700; color: #fff; background: #0f1f4b;
    border: 0; border-radius: 10px; cursor: pointer; text-decoration: none;
    transition: background 0.15s, transform 0.15s;
  }
  .ad-btn:hover { background: #1a3270; color: #fff; transform: translateY(-1px); }
  .ad-btn.light { color: #0f1f4b; background: #f1f4fb; }
  .ad-btn.light:hover { background: #dfe8ff; color: #0f1f4b; }

  .ad-table { width: 100%; font-size: 0.86rem; }
  .ad-table th { font-size: 0.68rem; font-weight: 800; letter-spacing: 0.08em; text-transform: uppercase; color: #6b7691; white-space: nowrap; }
  .ad-table td { vertical-align: middle; }
  .ad-table .sub { display: block; font-size: 0.74rem; color: #8a93ab; }
  .ad-table .nowrap { white-space: nowrap; }
  .ad-pill { display: inline-block; padding: 3px 10px; font-size: 0.7rem; font-weight: 700; border-radius: 999px; }
  .ad-pill.Admin { color: #fff; background: #0f1f4b; }
  .ad-pill.Lecturer { color: #0b5d75; background: #d9f1f8; }
  .ad-pill.Student { color: #2f5bd8; background: #e6edff; }
  .ad-pill.on  { color: #146c43; background: #e3f6ec; }
  .ad-pill.off { color: #b02a37; background: #fde8ea; }
  .ad-pill.warn { color: #8a5a00; background: #fff4db; }

  .ad-actions { display: flex; flex-wrap: wrap; gap: 6px; }
  .ad-actions form { margin: 0; }
  .ad-mini {
    padding: 5px 11px; font-size: 0.74rem; font-weight: 700; color: #0f1f4b; background: #f1f4fb;
    border: 1px solid #dfe5f3; border-radius: 8px; cursor: pointer; white-space: nowrap;
    transition: background 0.15s, color 0.15s, border-color 0.15s;
  }
  .ad-mini:hover { background: #dfe8ff; }
  .ad-mini.danger { color: #b02a37; background: #fff; border-color: #f1c0c6; }
  .ad-mini.danger:hover { color: #fff; background: #dc3545; border-color: #dc3545; }
  .ad-mini.ok { color: #146c43; background: #fff; border-color: #bfe3cf; }
  .ad-mini.ok:hover { color: #fff; background: #198754; border-color: #198754; }

  .ad-pager { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 10px; padding: 14px 4px 0; font-size: 0.84rem; color: #6b7691; }
  .ad-pager a, .ad-pager span.cur {
    display: inline-block; min-width: 34px; padding: 6px 10px; margin-left: 4px; text-align: center;
    font-weight: 700; color: #0f1f4b; background: #f1f4fb; border-radius: 8px; text-decoration: none;
  }
  .ad-pager span.cur { color: #fff; background: #0f1f4b; }
  .ad-empty { padding: 36px 10px; text-align: center; color: #94a3b8; }

  .stat-icon { width: 52px; height: 52px; border-radius: 14px; display: flex; align-items: center; justify-content: center; font-size: 1.5rem; flex-shrink: 0; }
  .dashboard-main a > .stat-card .stat-number { color: #0f1f4b; }
  .dashboard-main a > .stat-card { transition: transform 0.2s ease, box-shadow 0.2s ease; }
  .dashboard-main a:hover > .stat-card { transform: translateY(-3px); box-shadow: 0 14px 28px rgba(17, 34, 80, 0.10); }
  .stat-pending   { background: #fff4db; color: #d98e04; }
  .stat-approved  { background: #e3f6ec; color: #198754; }
  .stat-completed { background: #e6edff; color: #2f5bd8; }
  .stat-rejected  { background: #fde8ea; color: #dc3545; }

  /* ===== Pop-up pengesahan ===== */
  .am-overlay { position: fixed; inset: 0; z-index: 2000; display: none; align-items: center; justify-content: center; padding: 16px; background: rgba(8, 14, 36, 0.58); backdrop-filter: blur(4px); }
  .am-overlay.show { display: flex; animation: amFade 0.18s ease; }
  .am-box { width: 100%; max-width: 430px; padding: 30px 28px 24px; text-align: center; background: #fff; border-radius: 22px; box-shadow: 0 28px 64px rgba(8, 14, 36, 0.4); animation: amPop 0.22s ease; }
  .am-icon { display: flex; align-items: center; justify-content: center; width: 66px; height: 66px; margin: 0 auto 16px; font-size: 1.9rem; border-radius: 50%; }
  .am-icon.danger  { background: #fde8ea; color: #dc3545; }
  .am-icon.success { background: #e3f6ec; color: #198754; }
  .am-icon.primary { background: #e6edff; color: #2f5bd8; }
  .am-icon.warning { background: #fff4db; color: #d98e04; }
  .am-box h5 { margin-bottom: 8px; font-weight: 800; color: #0f1f4b; }
  .am-box p { margin: 0; color: #5b6580; font-size: 0.92rem; }
  .am-detail { margin: 14px 0 0; padding: 10px 14px; font-size: 0.86rem; font-weight: 600; color: #3b4668; background: #f5f7fc; border-radius: 12px; word-break: break-word; }
  .am-actions { display: flex; gap: 10px; margin-top: 22px; }
  .am-actions .btn { flex: 1; padding: 10px 0; font-weight: 700; border-radius: 12px; }
  @keyframes amFade { from { opacity: 0; } to { opacity: 1; } }
  @keyframes amPop  { from { opacity: 0; transform: translateY(12px) scale(0.96); } to { opacity: 1; transform: none; } }
</style>

<div class="am-overlay" id="amOverlay" aria-hidden="true">
  <div class="am-box" role="dialog" aria-modal="true" aria-labelledby="amTitle">
    <div class="am-icon primary" id="amIcon"><i class="bi bi-question-circle-fill" id="amIconI"></i></div>
    <h5 id="amTitle"></h5>
    <p id="amText"></p>
    <div class="am-detail" id="amDetail" hidden></div>
    <div class="am-actions">
      <button type="button" class="btn btn-light border" id="amCancel">Cancel</button>
      <button type="button" class="btn" id="amOk">Confirm</button>
    </div>
  </div>
</div>

<script>
(function () {
  // Mana-mana <form data-confirm-title="..."> akan meminta pengesahan dahulu
  var overlay = document.getElementById('amOverlay');
  var okBtn = document.getElementById('amOk');
  var pending = null;
  var tones = {
    danger:  { icon: 'bi-exclamation-triangle-fill', btn: 'btn-danger' },
    success: { icon: 'bi-check-circle-fill',         btn: 'btn-success' },
    primary: { icon: 'bi-question-circle-fill',      btn: 'btn-primary' },
    warning: { icon: 'bi-exclamation-circle-fill',   btn: 'btn-warning' }
  };

  function open(form) {
    var tone = tones[form.dataset.confirmTone] ? form.dataset.confirmTone : 'primary';
    pending = form;
    document.getElementById('amTitle').textContent = form.dataset.confirmTitle || 'Are you sure?';
    document.getElementById('amText').textContent = form.dataset.confirmText || '';
    var d = document.getElementById('amDetail');
    d.hidden = !form.dataset.confirmDetail;
    d.textContent = form.dataset.confirmDetail || '';
    document.getElementById('amIcon').className = 'am-icon ' + tone;
    document.getElementById('amIconI').className = 'bi ' + tones[tone].icon;
    okBtn.className = 'btn ' + tones[tone].btn;
    okBtn.textContent = form.dataset.confirmOk || 'Confirm';
    okBtn.disabled = false;
    overlay.classList.add('show');
    overlay.setAttribute('aria-hidden', 'false');
    okBtn.focus();
  }
  function close() {
    overlay.classList.remove('show');
    overlay.setAttribute('aria-hidden', 'true');
    pending = null;
  }

  document.addEventListener('submit', function (e) {
    var f = e.target;
    if (!f.dataset || !f.dataset.confirmTitle || f.dataset.confirmed === '1') return;
    e.preventDefault();
    open(f);
  });
  okBtn.addEventListener('click', function () {
    if (!pending) return;
    okBtn.disabled = true;
    pending.dataset.confirmed = '1';
    pending.submit();
  });
  document.getElementById('amCancel').addEventListener('click', close);
  overlay.addEventListener('click', function (e) { if (e.target === overlay) close(); });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') close(); });
})();
</script>
<?php }