<?php
require_once __DIR__ . '/functions.php';

$pageTitle = $pageTitle ?? 'SCBS';
$user = current_user();
$base = $base ?? '';
$flash = get_flash();

$currentPage = basename($_SERVER['PHP_SELF']);

$unreadCount = 0;
$notifLink = '';
$showBell = $user && ($user['role'] ?? '') !== 'Admin';

if ($showBell) {
    $notifLink = $base .
        (($user['role'] === 'Student') ? 'student/' : 'lecturer/') .
        'notifications.php';

    if (isset($conn)) {
        $stN = $conn->prepare(
            'SELECT COUNT(*) c FROM notifications WHERE user_id=? AND is_read=0'
        );
        $nid = (int)$user['user_id'];
        $stN->bind_param('i', $nid);
        $stN->execute();
        $unreadCount = (int)$stN->get_result()->fetch_assoc()['c'];
    }
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($pageTitle) ?> | SCBS</title>
<link rel="icon" type="image/png" href="<?= e($base) ?>assets/img/SCBS.png?v=2">

<!-- Load saved theme before displaying page -->
<script>
(function () {
    let theme = 'light';
    try {
        theme = localStorage.getItem('scbs-theme') || 'light';
    } catch (e) {}
    const root = document.documentElement;
    root.classList.toggle('zr-dark', theme === 'dark');
    root.setAttribute('data-bs-theme', theme);
})();
</script>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
<link href="<?= e($base) ?>assets/css/style.css" rel="stylesheet">

<style>
/* Sticky footer */
body {
    min-height: 100vh;
    display: flex;
    flex-direction: column;
}
body > main { flex: 1 0 auto; }
body > footer { margin-top: auto; }

/* Full width login and register */
main.container:has(> .login-hero, > .auth-page) {
    display: flex;
    flex-direction: column;
    width: 100%;
    max-width: none;
    margin: 0;
    padding: 0 !important;
}
main.container:has(> .login-hero, > .auth-page) > .alert {
    margin: 16px 24px 0;
}
.login-hero, .auth-page {
    flex: 1 0 auto;
    width: 100% !important;
    margin-left: 0 !important;
    min-height: 0 !important;
}
body:has(.login-hero, .auth-page) > footer {
    margin-top: 0 !important;
}

/* UUM branding */
.scbs-navbar {
    background-color: #0f1f4b;
    border-top: 4px solid #d9a826;
}
.brand-crest { height: 38px; width: auto; }
.brand-text { display: flex; flex-direction: column; line-height: 1.1; }
.brand-sub {
    font-size: 0.6rem;
    font-weight: 600;
    letter-spacing: 0.09em;
    text-transform: uppercase;
    color: #d9a826;
}

/* Navigation actions */
.scbs-nav-actions {
    display: inline-flex;
    align-items: center;
    gap: 14px;
}
.scbs-link-login {
    font-size: 14.5px;
    font-weight: 700;
    color: #ffffff;
    text-decoration: none;
    padding: 8px 4px;
    transition: color 0.2s ease;
}
.scbs-link-login:hover,
.scbs-link-login.active { color: #f2cf66; }

/* Register button */
.scbs-btn-gold {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 9px 22px;
    border-radius: 999px;
    background: #d9a826;
    border: 1.5px solid #d9a826;
    color: #0b1220;
    font-size: 14px;
    font-weight: 700;
    text-decoration: none;
    white-space: nowrap;
    transition: background 0.2s ease, border-color 0.2s ease, transform 0.2s ease;
}
.scbs-btn-gold:hover,
.scbs-btn-gold.active {
    background: #f2cf66;
    border-color: #f2cf66;
    color: #0b1220;
    transform: translateY(-1px);
}

/* Theme toggle */
.scbs-btn-theme {
    display: inline-grid;
    place-items: center;
    width: 40px;
    height: 40px;
    flex-shrink: 0;
    border-radius: 50%;
    background: rgba(255,255,255,0.14);
    border: 1px solid rgba(255,255,255,0.32);
    color: #ffffff;
    font-size: 16.5px;
    cursor: pointer;
    transition: background 0.2s ease, border-color 0.2s ease, color 0.2s ease;
}
.scbs-btn-theme:hover {
    background: #d9a826;
    border-color: #d9a826;
    color: #0b1220;
}

/* Notification */
.nav-bell {
    position: relative;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 38px;
    height: 38px;
    border-radius: 10px;
    color: rgba(255,255,255,0.75);
    font-size: 1.25rem;
    text-decoration: none;
    transition: background 0.15s, color 0.15s;
}
.nav-bell:hover,
.nav-bell.active { background: rgba(255,255,255,0.1); color: #fff; }
.nav-bell-badge {
    position: absolute;
    top: 2px;
    right: 2px;
    min-width: 17px;
    height: 17px;
    padding: 0 4px;
    border-radius: 999px;
    background: #dc3545;
    color: #fff;
    font-size: 0.65rem;
    font-weight: 700;
    line-height: 17px;
    text-align: center;
}

/* =================================
   DARK MODE (Global)
================================= */
html.zr-dark,
html.zr-dark body {
    background-color: #111827 !important;
    color: #f9fafb !important;
    color-scheme: dark;
}
html.zr-dark .scbs-navbar {
    background-color: #0b1220 !important;
    border-bottom: 1px solid #1f2937;
}
html.zr-dark main {
    background-color: #111827;
    color: #f9fafb;
}
html.zr-dark .card,
html.zr-dark .modal-content,
html.zr-dark .dropdown-menu {
    background-color: #1f2937 !important;
    color: #f9fafb !important;
    border-color: #374151 !important;
}
html.zr-dark .card-body,
html.zr-dark .card-header,
html.zr-dark .card-footer {
    color: #f9fafb !important;
    border-color: #374151 !important;
}
html.zr-dark h1, html.zr-dark h2, html.zr-dark h3,
html.zr-dark h4, html.zr-dark h5, html.zr-dark h6,
html.zr-dark p, html.zr-dark label,
html.zr-dark .form-label, html.zr-dark .navbar-text {
    color: #f9fafb;
}
html.zr-dark .text-muted { color: #9ca3af !important; }
html.zr-dark .table {
    --bs-table-bg: #1f2937;
    --bs-table-color: #f9fafb;
    --bs-table-border-color: #374151;
}
html.zr-dark .form-control,
html.zr-dark .form-select {
    background-color: #374151 !important;
    color: #ffffff !important;
    border-color: #4b5563 !important;
}
html.zr-dark .form-control::placeholder { color: #9ca3af !important; }
html.zr-dark .list-group-item {
    background-color: #1f2937 !important;
    color: #f9fafb !important;
    border-color: #374151 !important;
}
html.zr-dark .modal-header,
html.zr-dark .modal-footer { border-color: #374151; }
html.zr-dark .dropdown-item { color: #f9fafb; }
html.zr-dark .dropdown-item:hover { background-color: #374151; }
html.zr-dark a:not(.btn):not(.navbar-brand):not(.scbs-btn-gold):not(.scbs-link-login) {
    color: #93c5fd;
}

/* Dark Mode sokongan untuk Register (.auth-page) jika digunakan */
html.zr-dark .auth-page .card,
html.zr-dark .auth-page .auth-card,
html.zr-dark .auth-page .register-card {
    background: rgba(31, 41, 55, 0.97) !important;
    border-color: #374151 !important;
    border-top-color: #d9a826 !important;
    color: #f9fafb !important;
}

/* Smooth transition */
body, .card, .modal-content, .form-control, .form-select, .scbs-navbar {
    transition: background-color 0.25s ease, color 0.25s ease, border-color 0.25s ease;
}
</style>
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark scbs-navbar">
<div class="container">
    <a class="navbar-brand fw-bold d-flex align-items-center gap-2" href="<?= e($base) ?>index.php">
        <img src="<?= e($base) ?>uum1.png" alt="UUM" class="brand-crest" onerror="this.style.display='none'">
        <span class="brand-text">
            <span>SCBS<span class="brand-dot">.</span></span>
            <small class="brand-sub">Universiti Utara Malaysia</small>
        </span>
    </a>

    <button class="navbar-toggler" type="button" data-bs-toggle="collapse"
            data-bs-target="#mainNav" aria-controls="mainNav" aria-expanded="false"
            aria-label="Toggle navigation">
        <span class="navbar-toggler-icon"></span>
    </button>

    <div class="collapse navbar-collapse" id="mainNav">
        <div class="navbar-nav ms-auto align-items-lg-center gap-lg-2">
            <?php if ($user): ?>
                <span class="navbar-text me-lg-2">Hello, <?= e($user['full_name']) ?></span>
                <?php if ($showBell): ?>
                    <a class="nav-bell <?= ($currentPage === 'notifications.php') ? 'active' : '' ?>"
                       href="<?= e($notifLink) ?>" title="Notifications" aria-label="Notifications">
                        <i class="bi bi-bell"></i>
                        <?php if ($unreadCount > 0): ?>
                            <span class="nav-bell-badge"><?= $unreadCount > 9 ? '9+' : $unreadCount ?></span>
                        <?php endif; ?>
                    </a>
                <?php endif; ?>
                <button type="button" class="scbs-btn-theme" id="themeToggle" aria-label="Toggle theme" title="Toggle theme">
                    <i class="bi bi-moon-stars"></i>
                </button>
            <?php else: ?>
                <div class="scbs-nav-actions">
                    <a class="scbs-link-login <?= ($currentPage === 'index.php') ? 'active' : '' ?>" href="<?= e($base) ?>index.php">Home</a>
                    <a class="scbs-link-login <?= ($currentPage === 'login.php') ? 'active' : '' ?>" href="<?= e($base) ?>login.php">Login</a>
                    <a class="scbs-btn-gold <?= ($currentPage === 'register.php') ? 'active' : '' ?>" href="<?= e($base) ?>register.php">Register</a>
                    <button type="button" class="scbs-btn-theme" id="themeToggle" aria-label="Toggle theme" title="Toggle theme">
                        <i class="bi bi-moon-stars"></i>
                    </button>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
</nav>

<main class="container py-4">
<?php if ($flash): ?>
    <div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show" role="alert">
        <?= e($flash['message']) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<script>
(function () {
    const root = document.documentElement;

    function applyTheme(theme) {
        const isDark = theme === 'dark';
        root.classList.toggle('zr-dark', isDark);
        root.setAttribute('data-bs-theme', theme);

        const btn = document.getElementById('themeToggle');
        if (btn) {
            const icon = btn.querySelector('i');
            if (icon) {
                icon.className = isDark ? 'bi bi-brightness-high' : 'bi bi-moon-stars';
            }
            btn.title = isDark ? 'Light Mode' : 'Dark Mode';
            btn.setAttribute('aria-label', isDark ? 'Switch to Light Mode' : 'Switch to Dark Mode');
        }
    }

    let savedTheme = 'light';
    try {
        savedTheme = localStorage.getItem('scbs-theme') || 'light';
    } catch (e) {}
    applyTheme(savedTheme);

    document.addEventListener('click', function (event) {
        const btn = event.target.closest('#themeToggle');
        if (!btn) return;
        const currentTheme = root.classList.contains('zr-dark') ? 'dark' : 'light';
        const newTheme = currentTheme === 'dark' ? 'light' : 'dark';
        applyTheme(newTheme);
        try {
            localStorage.setItem('scbs-theme', newTheme);
        } catch (e) {}
    });
})();
</script>