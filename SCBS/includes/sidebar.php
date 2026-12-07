<?php
$role = current_user()['role'] ?? '';
$prefix = $role === 'Student' ? 'student/' : 'lecturer/';
$base = $base ?? '../';

// [file, label, Bootstrap Icons class]
$links = $role === 'Student'
    ? [
        ['dashboard.php',       'Dashboard',       'bi-grid-fill'],
        ['available_slots.php', 'Available slots', 'bi-calendar-check-fill'],
        ['my_bookings.php',     'My bookings',     'bi-journal-bookmark-fill'],
        ['profile.php',         'My profile',      'bi-person-fill'],
      ]
    : [
        ['dashboard.php',              'Dashboard',              'bi-grid-fill'],
        ['manage_slots.php',           'Manage slots',           'bi-calendar-plus-fill'],
        ['booking_requests.php',       'Booking requests',       'bi-inbox-fill'],
        ['upcoming_consultations.php', 'Upcoming consultations', 'bi-calendar-event-fill'],
        ['profile.php',                'My profile',             'bi-person-fill'],
      ];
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

    .dashboard-nav .sb-top {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 4px 4px 18px 8px;
    }
    .dashboard-nav .sb-brand {
        display: flex;
        align-items: center;
        gap: 10px;
        color: #fff;
        font-size: 1.25rem;
        font-weight: 800;
        white-space: nowrap;
    }
    .dashboard-nav .sb-brand img { width: 34px; height: 34px; object-fit: contain; border-radius: 8px; }
    .dashboard-nav .sb-dot { color: #d9a826; }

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

    .dashboard-nav .sb-label {
        padding: 0 12px;
        margin-bottom: 8px;
        font-size: 0.7rem;
        font-weight: 600;
        letter-spacing: 0.08em;
        text-transform: uppercase;
        white-space: nowrap;
        color: rgba(255, 255, 255, 0.45);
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

    /* floating button + backdrop (created by the script, used on phones/tablets) */
    .sb-fab, .sb-backdrop { display: none; }

    /* ---------- Desktop: fixed on the left, can collapse to icons only ---------- */
    @media (min-width: 992px) {
        .dashboard-layout > aside {
            position: fixed;
            top: 0;
            left: 0;
            bottom: 0;
            width: var(--sb-w);
            z-index: 1045;
            transition: width 0.25s ease;
        }
        .dashboard-nav {
            height: 100%;
            border-radius: 0 18px 18px 0;
            overflow-x: hidden;
            overflow-y: auto;
        }

        .dashboard-layout { display: block; max-width: 1296px; margin: 0 auto; }

        body:has(.dashboard-layout) .scbs-navbar { padding-left: var(--sb-w); transition: padding-left 0.25s ease; }
        body:has(.dashboard-layout) .scbs-navbar .navbar-brand { display: none; } /* logo is in the sidebar */
        body:has(.dashboard-layout) main.container {
            width: calc(100% - var(--sb-w));
            max-width: none;
            margin-left: var(--sb-w);
            transition: width 0.25s ease, margin-left 0.25s ease;
        }
        body:has(.dashboard-layout) footer { padding-left: var(--sb-w); transition: padding-left 0.25s ease; }

        /* collapsed = icons only */
        html.sb-collapsed .dashboard-nav { padding: 18px 10px; }
        html.sb-collapsed .sb-top { justify-content: center; padding: 4px 0 18px; }
        html.sb-collapsed .sb-brand,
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

        .sb-fab {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            position: fixed;
            left: 16px;
            bottom: 16px;
            z-index: 1050;
            width: 50px;
            height: 50px;
            border: 0;
            border-radius: 50%;
            background: #06192a;
            color: #fff;
            font-size: 1.5rem;
            box-shadow: 0 6px 18px rgba(6, 25, 42, 0.35);
        }
    }
</style>

<div class="dashboard-nav">
  <div class="sb-top">
    <div class="sb-brand">
      <img src="<?= e($base) ?>assets/" alt="SCBS">
      <span>SCBS<span class="sb-dot">.</span></span>
    </div>
    <button type="button" class="sb-toggle" id="sbToggle" aria-label="Toggle menu" aria-expanded="true">
      <i class="bi bi-list"></i>
    </button>
  </div>

  <div class="sb-label"><?= e($role) ?> menu</div>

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

    // Floating button + backdrop live on <body> so the drawer's transform can't trap them
    var fab = document.createElement('button');
    fab.type = 'button';
    fab.className = 'sb-fab';
    fab.setAttribute('aria-label', 'Open menu');
    fab.innerHTML = '<i class="bi bi-list"></i>';
    var back = document.createElement('div');
    back.className = 'sb-backdrop';
    document.body.appendChild(back);
    document.body.appendChild(fab);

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
    fab.addEventListener('click', function () { root.classList.add('sb-open'); syncAria(); });
    back.addEventListener('click', function () { root.classList.remove('sb-open'); syncAria(); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') { root.classList.remove('sb-open'); syncAria(); } });
    desktop.addEventListener('change', function () { root.classList.remove('sb-open'); syncAria(); });
    syncAria();
})();
</script>