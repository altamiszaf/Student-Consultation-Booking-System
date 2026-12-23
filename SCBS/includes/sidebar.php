<?php
$role = current_user()['role'] ?? '';
$prefixMap = ['Student' => 'student/', 'Lecturer' => 'lecturer/', 'Admin' => 'admin/'];
$prefix = $prefixMap[$role] ?? 'lecturer/';
$base = $base ?? '../';

// [file, label, Bootstrap Icons class]
if ($role === 'Student') {
    $links = [
        ['dashboard.php',       'Dashboard',       'bi-grid-fill'],
        ['available_slots.php', 'Available slots', 'bi-calendar-check-fill'],
        ['my_bookings.php',     'My bookings',     'bi-journal-bookmark-fill'],
        ['send_email.php',      'Email lecturer',  'bi-envelope-fill'],
        ['profile.php',         'My profile',      'bi-person-fill'],
    ];
} elseif ($role === 'Admin') {
    $links = [
        ['dashboard.php',     'Dashboard',     'bi-grid-fill'],
        ['users.php',         'Manage users',  'bi-people-fill'],
        ['bookings.php',      'All bookings',  'bi-journal-check'],
        ['announcements.php', 'Announcements', 'bi-megaphone-fill'],
        ['reports.php',       'System reports','bi-bar-chart-line-fill'],
    ];
} else {
    $links = [
        ['dashboard.php',              'Dashboard',              'bi-grid-fill'],
        ['manage_slots.php',           'Manage slots',           'bi-calendar-plus-fill'],
        ['booking_requests.php',       'Booking requests',       'bi-inbox-fill'],
        ['upcoming_consultations.php', 'Upcoming consultations', 'bi-calendar-event-fill'],
        ['reports.php',                'Reports',                'bi-file-earmark-bar-graph-fill'],
        ['profile.php',                'My profile',             'bi-person-fill'],
    ];
}
?>
<script>
    /* Restore the saved open/closed state before the page paints */
    try { if (localStorage.getItem('scbs_sidebar') === 'collapsed') document.documentElement.classList.add('sb-collapsed'); } catch (e) {}
</script>

<style>
    /* ===== Collapsible dark sidebar ===== */
    :root { --sb-w: 240px; }
    html.sb-collapsed { --sb-w: 76px; }

    .dashboard-nav {
        display: flex;
        flex-direction: column;
        background: #06192a;
        border: 0;
        border-radius: 18px;
        padding: 18px 14px;
        box-shadow: 0 10px 30px rgba(6, 25, 42, 0.25);
    }

    /* Top row: toggle sits in the same column as the menu icons, label beside it */
    .dashboard-nav .sb-top {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 0 0 16px 6px;
        margin-bottom: 14px;
        border-bottom: 1px solid rgba(255, 255, 255, 0.08);
    }

    .dashboard-nav .sb-toggle {
        flex: 0 0 auto;
        width: 38px;
        height: 38px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border: 0;
        border-radius: 10px;
        background: rgba(255, 255, 255, 0.1);
        color: #fff;
        font-size: 1.35rem;
        cursor: pointer;
        transition: background 0.15s;
    }
    .dashboard-nav .sb-toggle:hover { background: rgba(255, 255, 255, 0.2); }
    .dashboard-nav .sb-toggle:focus-visible { outline: 2px solid rgba(255, 255, 255, 0.6); outline-offset: 2px; }

    .dashboard-nav .sb-label {
        min-width: 0;
        font-size: 0.72rem;
        font-weight: 600;
        letter-spacing: 0.08em;
        text-transform: uppercase;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        color: rgba(255, 255, 255, 0.55);
    }

    .dashboard-nav .sb-links { display: flex; flex-direction: column; gap: 6px; }

    .dashboard-nav .dashboard-link {
        display: flex;
        align-items: center;
        gap: 14px;
        padding: 11px 14px;
        border-radius: 8px;
        background: transparent;
        color: rgba(255, 255, 255, 0.88);
        font-size: 0.9rem;
        font-weight: 500;
        white-space: nowrap;
        text-decoration: none;
        transition: background 0.15s, color 0.15s;
    }
    .dashboard-nav .dashboard-link i { font-size: 1.15rem; width: 22px; text-align: center; flex: 0 0 22px; }
    .dashboard-nav .dashboard-link:hover { background: rgba(255, 255, 255, 0.08); color: #fff; }
    .dashboard-nav .dashboard-link.active { background: #5f7886; color: #fff; }

    .dashboard-nav .sb-logout {
        margin-top: auto;            /* pushes Logout to the bottom */
        background: #3d5565;
        color: #fff;
    }
    .dashboard-nav .sb-logout:hover { background: #4b6578; }

    /* hamburger in the header + backdrop (created by the script, used on phones/tablets) */
    .sb-nav-toggle, .sb-backdrop { display: none; }

    /* ---------- Desktop: fixed on the left, can collapse to icons only ---------- */
    @media (min-width: 992px) {
        .dashboard-layout > aside {
            position: fixed;
            top: var(--nav-h, 72px);   /* starts right below the header */
            left: 0;
            bottom: 0;
            width: var(--sb-w);
            z-index: 1045;
            transition: width 0.25s ease;
        }
        .dashboard-nav {
            height: 100%;
            border-radius: 0 0 18px 0;
            overflow-x: hidden;
            overflow-y: auto;
        }

        .dashboard-layout { display: block; max-width: 1296px; margin: 0 auto; }

        body:has(.dashboard-layout) .scbs-navbar { position: sticky; top: 0; z-index: 1046; }
        body:has(.dashboard-layout) main.container {
            width: calc(100% - var(--sb-w));
            max-width: none;
            margin-left: var(--sb-w);
            transition: width 0.25s ease, margin-left 0.25s ease;
        }
        body:has(.dashboard-layout) footer { padding-left: var(--sb-w); transition: padding-left 0.25s ease; }

        /* collapsed = icons only */
        html.sb-collapsed .dashboard-nav { padding: 18px 10px; }
        html.sb-collapsed .sb-top { justify-content: center; padding: 0 0 16px; gap: 0; }
        html.sb-collapsed .sb-label,
        html.sb-collapsed .dashboard-link span { display: none; }
        html.sb-collapsed .dashboard-link { justify-content: center; padding: 11px 0; gap: 0; }
    }

    /* ---------- Phones / tablets: slide-in drawer ---------- */
    @media (max-width: 991.98px) {
        .dashboard-layout > aside {
            position: fixed;
            top: 0;
            left: 0;
            bottom: 0;
            width: 260px;
            max-width: 85vw;
            z-index: 1060;
            transform: translateX(-100%);
            transition: transform 0.25s ease;
        }
        html.sb-open .dashboard-layout > aside { transform: none; }
        .dashboard-nav { height: 100%; border-radius: 0 18px 18px 0; overflow-y: auto; }

        .sb-backdrop {
            display: block;
            position: fixed;
            inset: 0;
            z-index: 1055;
            background: rgba(6, 25, 42, 0.45);
            opacity: 0;
            pointer-events: none;
            transition: opacity 0.25s ease;
        }
        html.sb-open .sb-backdrop { opacity: 1; pointer-events: auto; }

        /* Header on phones/tablets: one hamburger (left) + name & bell (right), no second collapsing menu */
        body:has(.dashboard-layout) .scbs-navbar .container { flex-wrap: nowrap; align-items: center; }
        body:has(.dashboard-layout) .scbs-navbar .navbar-toggler { display: none; }
        body:has(.dashboard-layout) .scbs-navbar .navbar-collapse {
            display: flex !important;
            flex: 1 1 auto;
            width: auto;
            min-width: 0;
            justify-content: flex-end;
        }
        body:has(.dashboard-layout) .scbs-navbar .navbar-nav {
            flex-direction: row;
            align-items: center;
            gap: 8px;
            min-width: 0;
        }
        body:has(.dashboard-layout) .scbs-navbar .navbar-text {
            min-width: 0;
            max-width: 45vw;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            padding: 0;
        }
        body:has(.dashboard-layout) .scbs-navbar .navbar-brand { margin-right: 8px; }

        .sb-nav-toggle {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex: 0 0 auto;
            width: 40px;
            height: 40px;
            margin-right: 12px;
            border: 0;
            border-radius: 10px;
            background: rgba(255, 255, 255, 0.12);
            color: #fff;
            font-size: 1.5rem;
            cursor: pointer;
        }
        .sb-nav-toggle:hover { background: rgba(255, 255, 255, 0.2); }
    }

    @media (max-width: 575.98px) {
        body:has(.dashboard-layout) .scbs-navbar .navbar-text { display: none; }
    }
</style>

<div class="dashboard-nav">
  <div class="sb-top">
    <button type="button" class="sb-toggle" id="sbToggle" aria-label="Toggle menu" aria-expanded="true">
      <i class="bi bi-list"></i>
    </button>
    <span class="sb-label"><?= e($role) ?> menu</span>
  </div>

  <div class="sb-links">
    <?php foreach ($links as [$file, $label, $icon]): ?>
      <a class="dashboard-link <?= basename($_SERVER['PHP_SELF']) === $file ? 'active' : '' ?>"
         href="<?= e($base . $prefix . $file) ?>" title="<?= e($label) ?>">
        <i class="bi <?= e($icon) ?>"></i><span><?= e($label) ?></span>
      </a>
    <?php endforeach; ?>
  </div>

  <a class="dashboard-link sb-logout" href="<?= e($base) ?>logout.php" title="Logout">
    <i class="bi bi-box-arrow-left"></i><span>Logout</span>
  </a>
</div>

<script>
(function () {
    var root = document.documentElement;
    var desktop = window.matchMedia('(min-width: 992px)');
    var btn = document.getElementById('sbToggle');

    // Keep the sidebar exactly below the header
    var navbar = document.querySelector('.scbs-navbar');
    function setNavHeight() {
        if (navbar) root.style.setProperty('--nav-h', navbar.offsetHeight + 'px');
    }
    setNavHeight();
    window.addEventListener('resize', setNavHeight);
    window.addEventListener('load', setNavHeight);

    // Hamburger goes into the header (phones/tablets); backdrop lives on <body> so the drawer's transform can't trap it
    var navToggle = document.createElement('button');
    navToggle.type = 'button';
    navToggle.className = 'sb-nav-toggle';
    navToggle.setAttribute('aria-label', 'Open menu');
    navToggle.innerHTML = '<i class="bi bi-list"></i>';
    var navContainer = document.querySelector('.scbs-navbar .container');
    if (navContainer) navContainer.insertBefore(navToggle, navContainer.firstChild);
    else document.body.appendChild(navToggle);
    var back = document.createElement('div');
    back.className = 'sb-backdrop';
    document.body.appendChild(back);

    function syncAria() {
        btn.setAttribute('aria-expanded', desktop.matches ? String(!root.classList.contains('sb-collapsed')) : String(root.classList.contains('sb-open')));
    }

    btn.addEventListener('click', function () {
        if (desktop.matches) {
            var collapsed = root.classList.toggle('sb-collapsed');
            try { localStorage.setItem('scbs_sidebar', collapsed ? 'collapsed' : 'open'); } catch (e) {}
        } else {
            root.classList.toggle('sb-open');
        }
        syncAria();
    });
    navToggle.addEventListener('click', function () { root.classList.add('sb-open'); syncAria(); });
    back.addEventListener('click', function () { root.classList.remove('sb-open'); syncAria(); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') { root.classList.remove('sb-open'); syncAria(); } });
    desktop.addEventListener('change', function () { root.classList.remove('sb-open'); syncAria(); });
    syncAria();
})();
</script>
