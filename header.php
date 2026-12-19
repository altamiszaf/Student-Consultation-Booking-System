<?php
require_once __DIR__ . '/functions.php';

$pageTitle = $pageTitle ?? 'SCBS';
$user = current_user();
$base = $base ?? '';
$flash = get_flash();

// Detect current page
$currentPage = basename($_SERVER['PHP_SELF']);

// Notification bell data (Student & Lecturer only; Admin has no notifications page)
$unreadCount = 0;
$notifLink = '';
$showBell = $user && ($user['role'] ?? '') !== 'Admin';
if ($showBell) {
    $notifLink = $base . (($user['role'] === 'Student') ? 'student/' : 'lecturer/') . 'notifications.php';
    if (isset($conn)) {
        $stN = $conn->prepare('SELECT COUNT(*) c FROM notifications WHERE user_id=? AND is_read=0');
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

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <link href="<?= e($base) ?>assets/css/style.css" rel="stylesheet">

    <style>
        /* Sticky footer: footer always sits at the bottom, even on short pages */
        body {
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }
        body > main { flex: 1 0 auto; }
        body > footer { margin-top: auto; }

        /* Full-width pages (login / register): no padding or footer gap around the hero */
        main.container:has(> .login-hero, > .auth-page) {
            display: flex;
            flex-direction: column;
            width: 100%;
            max-width: none;
            margin: 0;
            padding: 0 !important;
        }
        main.container:has(> .login-hero, > .auth-page) > .alert { margin: 16px 24px 0; }
        .login-hero, .auth-page {
            flex: 1 0 auto;
            width: 100% !important;
            margin-left: 0 !important;
            min-height: 0 !important;
        }
        body:has(.login-hero, .auth-page) > footer { margin-top: 0 !important; }

        /* UUM look: gold top line + crest in the header */
        .scbs-navbar { border-top: 4px solid #d9a826; }
        .brand-crest { height: 38px; width: auto; }
        .brand-text { display: flex; flex-direction: column; line-height: 1.1; }
        .brand-sub {
            font-size: 0.6rem;
            font-weight: 600;
            letter-spacing: 0.09em;
            text-transform: uppercase;
            color: #d9a826;
        }

        .nav-bell {
            position: relative;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 38px;
            height: 38px;
            border-radius: 10px;
            color: rgba(255, 255, 255, 0.75);
            font-size: 1.25rem;
            text-decoration: none;
            transition: background 0.15s, color 0.15s;
        }
        .nav-bell:hover,
        .nav-bell.active {
            background: rgba(255, 255, 255, 0.1);
            color: #fff;
        }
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
    </style>
</head>

<body>

<nav class="navbar navbar-expand-lg navbar-dark scbs-navbar">
    <div class="container">

        <!-- Logo -->
        <a class="navbar-brand fw-bold d-flex align-items-center gap-2" href="<?= e($base) ?>index.php">
            <img src="<?= e($base) ?>uum1.png" alt="UUM" class="brand-crest" onerror="this.style.display='none'">
            <span class="brand-text">
                <span>SCBS<span class="brand-dot">.</span></span>
                <small class="brand-sub">Universiti Utara Malaysia</small>
            </span>
        </a>

        <!-- Mobile Navigation Button -->
        <button class="navbar-toggler" type="button"
                data-bs-toggle="collapse"
                data-bs-target="#mainNav"
                aria-controls="mainNav"
                aria-expanded="false"
                aria-label="Toggle navigation">

            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="mainNav">

            <div class="navbar-nav ms-auto align-items-lg-center gap-lg-2">

                <?php if ($user): ?>

                    <!-- Logged In User -->
                    <span class="navbar-text me-lg-2">
                        Hello, <?= e($user['full_name']) ?>
                    </span>

                    <?php if ($showBell): ?>
                        <!-- Notification bell -->
                        <a class="nav-bell <?= ($currentPage === 'notifications.php') ? 'active' : '' ?>"
                           href="<?= e($notifLink) ?>"
                           title="Notifications"
                           aria-label="Notifications">
                            <i class="bi bi-bell"></i>
                            <?php if ($unreadCount > 0): ?>
                                <span class="nav-bell-badge"><?= $unreadCount > 9 ? '9+' : $unreadCount ?></span>
                            <?php endif; ?>
                        </a>
                    <?php endif; ?>

                <?php else: ?>

                    <!-- Guest Navigation -->

                    <a class="nav-link <?= ($currentPage === 'index.php') ? 'active' : '' ?>"
                       href="<?= e($base) ?>index.php">
                        Home
                    </a>

                    <a class="nav-link <?= ($currentPage === 'login.php') ? 'active' : '' ?>"
                       href="<?= e($base) ?>login.php">
                        Login
                    </a>

                    <a class="btn btn-light btn-sm registration-link <?= ($currentPage === 'register.php') ? 'active' : '' ?>"
                       href="<?= e($base) ?>register.php">
                        Student Registration
                    </a>

                <?php endif; ?>

            </div>
        </div>
    </div>
</nav>

<main class="container py-4">

<?php if ($flash): ?>

    <div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show" role="alert">

        <?= e($flash['message']) ?>

        <button type="button"
                class="btn-close"
                data-bs-dismiss="alert">
        </button>

    </div>

<?php endif; ?>
