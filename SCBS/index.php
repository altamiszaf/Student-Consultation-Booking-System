<?php
require_once 'includes/functions.php';

$pageTitle = 'Home';
$base = '';

// Jika sudah log masuk, butang utama membawa ke dashboard mengikut peranan
$user = current_user();
$homeMap = ['Student' => 'student/dashboard.php', 'Admin' => 'admin/dashboard.php'];
$home = $user ? ($homeMap[$user['role']] ?? 'lecturer/dashboard.php') : null;
$go = $user ? $home : 'login.php';

require 'includes/header.php';
?>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Fraunces:ital,opsz,wght@0,9..144,300..600;1,9..144,300..600&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<script>
    // Pasang tema lebih awal supaya tiada "kelipan" putih semasa halaman dimuatkan
    (function () {
        var root = document.documentElement;
        root.classList.add('zr-js');
        var saved = null;
        try { saved = localStorage.getItem('scbs-theme'); } catch (e) {}
        var dark = saved ? saved === 'dark' : window.matchMedia('(prefers-color-scheme: dark)').matches;
        if (dark) root.classList.add('zr-dark');
    })();
</script>

<style>
    /* ===================================================
       SCBS - portal rasmi UUM (gaya editorial / kempen)
       Navy UUM + emas UUM | Fraunces + Plus Jakarta Sans
       =================================================== */

    /* halaman ini guna header & footer sendiri */
    body:has(.zr) .scbs-navbar,
    body:has(.zr) > footer { display: none !important; }
    main.container:has(> .zr) { width: 100%; max-width: none; margin: 0; padding: 0 !important; }
    main.container:has(> .zr) > .alert { margin: 0; border-radius: 0; }
    html:has(.zr) { scroll-behavior: smooth; scroll-padding-top: 96px; }

    .zr {
        --navy: #0f1f4b;
        --navy-deep: #0a1230;
        --gold: #d9a826;
        --gold-soft: #f2cf66;

        --bg: #ffffff;
        --surface: #f6f5f1;
        --card: #ffffff;
        --text: #0b1220;
        --muted: #556079;
        --line: #e3e1da;

        --font-display: 'Fraunces', Georgia, 'Times New Roman', serif;
        --font-body: 'Plus Jakarta Sans', 'Segoe UI', Arial, sans-serif;

        font-family: var(--font-body);
        font-size: 16px;
        line-height: 1.6;
        color: var(--text);
        background: var(--bg);
        overflow-x: clip;
        -webkit-font-smoothing: antialiased;
    }
    html.zr-dark, html.zr-dark body { background: #0a1124; }
    html.zr-dark .zr {
        --bg: #0a1124;
        --surface: #0e1630;
        --card: #131c36;
        --text: #eef0f6;
        --muted: #9ea7bc;
        --line: #24304f;
    }
    .zr * { box-sizing: border-box; }
    .zr a { text-decoration: none; }
    .zr h1, .zr h2, .zr h3, .zr h4 { margin: 0; color: inherit; font-family: var(--font-display); }
    .zr p { margin: 0; }
    .zr :focus-visible { outline: 2px solid var(--gold); outline-offset: 3px; }
    .zr section[id] { scroll-margin-top: 96px; }

    /* ---------- butang ---------- */
    .zr-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 10px;
        padding: 15px 28px;
        font-family: var(--font-body);
        font-size: 15px;
        font-weight: 600;
        letter-spacing: 0.01em;
        border: 1.5px solid transparent;
        border-radius: 999px;
        cursor: pointer;
        transition: background 0.25s ease, color 0.25s ease, border-color 0.25s ease, transform 0.25s ease, box-shadow 0.25s ease;
    }
    .zr-btn span { transition: transform 0.25s ease; }
    .zr-btn:hover span { transform: translateX(4px); }
    .zr-btn.solid { background: var(--gold); color: #0b1220; border-color: var(--gold); }
    .zr-btn.solid:hover { background: #fff; border-color: #fff; color: var(--navy); }
    .zr-btn.ghost { background: transparent; color: #fff; border-color: rgba(255,255,255,0.55); }
    .zr-btn.ghost:hover { background: #fff; border-color: #fff; color: var(--navy); }
    .zr-btn.navy { background: var(--navy); color: #fff; border-color: var(--navy); }
    .zr-btn.navy:hover { background: var(--gold); border-color: var(--gold); color: #0b1220; }
    .zr-btn.wide { width: 100%; }
    .zr-actions { display: flex; flex-wrap: wrap; gap: 12px; }

    /* ---------- bar utiliti ---------- */
    .zr-util {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
        padding: 9px 5vw;
        font-size: 12.5px;
        color: rgba(255,255,255,0.82);
        background: #070d24;
        border-bottom: 1px solid rgba(217,168,38,0.35);
    }
    .zr-util b { font-weight: 600; color: #fff; }
    .zr-util .dot { display: inline-block; width: 6px; height: 6px; margin-right: 8px; border-radius: 50%; background: #3ecf8e; box-shadow: 0 0 0 3px rgba(62,207,142,0.25); }
    .zr-util .gold { color: var(--gold-soft); }

    /* ---------- header ---------- */
    .zr-header {
        position: sticky;
        top: 0;
        z-index: 60;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 24px;
        height: 80px;
        margin-bottom: -80px;                 /* hero bermula di bawah header */
        padding: 0 5vw;
        color: #fff;
        background: linear-gradient(180deg, rgba(7,13,36,0.72) 0%, rgba(7,13,36,0) 100%);
        transition: background 0.3s ease, box-shadow 0.3s ease, height 0.3s ease;
    }
    .zr-header.is-solid {
        height: 68px;
        background: rgba(10, 18, 48, 0.94);
        backdrop-filter: blur(14px);
        box-shadow: 0 10px 30px -14px rgba(0,0,0,0.6);
    }
    .zr-brand { display: flex; align-items: center; gap: 12px; color: #fff; }
    .zr-brand img { width: 42px; height: 42px; object-fit: contain; }
    .zr-brand b { display: block; font-family: var(--font-display); font-size: 24px; font-weight: 500; line-height: 1; letter-spacing: -0.01em; }
    .zr-brand b i { color: var(--gold); font-style: normal; }
    .zr-brand small { display: block; margin-top: 3px; font-size: 9.5px; font-weight: 700; letter-spacing: 0.2em; text-transform: uppercase; color: var(--gold-soft); }

    .zr-nav { display: flex; align-items: center; gap: 30px; }
    .zr-nav a.link {
        position: relative;
        padding: 6px 0;
        font-size: 12.5px;
        font-weight: 600;
        letter-spacing: 0.14em;
        text-transform: uppercase;
        color: rgba(255,255,255,0.88);
        transition: color 0.2s ease;
    }
    .zr-nav a.link::after { content: ""; position: absolute; left: 0; right: 0; bottom: 0; height: 1.5px; background: var(--gold); transform: scaleX(0); transform-origin: left; transition: transform 0.3s ease; }
    .zr-nav a.link:hover { color: #fff; }
    .zr-nav a.link:hover::after { transform: scaleX(1); }

    .zr-header-actions { display: flex; align-items: center; gap: 12px; }
    .zr-header-actions .zr-btn { padding: 10px 22px; font-size: 13.5px; }
    .zr-signin { font-size: 13.5px; font-weight: 600; color: #fff; padding: 8px 6px; }
    .zr-signin:hover { color: var(--gold-soft); }

    .zr-iconbtn {
        display: inline-grid;
        place-items: center;
        width: 42px;
        height: 42px;
        padding: 0;
        font-size: 18px;
        color: #fff;
        background: rgba(255,255,255,0.12);
        border: 1px solid rgba(255,255,255,0.28);
        border-radius: 50%;
        cursor: pointer;
        transition: background 0.25s ease, color 0.25s ease, transform 0.25s ease;
    }
    .zr-iconbtn:hover { background: var(--gold); border-color: var(--gold); color: #0b1220; transform: rotate(-10deg); }
    .zr-iconbtn .sun { display: none; }
    html.zr-dark .zr-iconbtn .sun { display: block; }
    html.zr-dark .zr-iconbtn .moon { display: none; }
    .zr-burger { display: none; }

    /* ---------- hero ---------- */
    .zr-hero {
        position: relative;
        display: flex;
        align-items: center;
        min-height: clamp(680px, calc(100vh - 38px), 940px);
        padding: 150px 5vw 170px;
        overflow: hidden;
        isolation: isolate;
        color: #fff;
        background: var(--navy-deep);
    }
    .zr-hero-bg {
        position: absolute;
        inset: -14px;
        background: #0b1220 url('dmas.jpg') center 35% / cover no-repeat;
        filter: blur(1.2px) saturate(1.1) contrast(1.05);
    }
    .zr-hero::before {
        content: "";
        position: absolute;
        inset: 0;
        z-index: 2;
        pointer-events: none;
        opacity: 0.16;
        mix-blend-mode: overlay;
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='220' height='220'%3E%3Cfilter id='n'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='.9' numOctaves='3' stitchTiles='stitch'/%3E%3CfeColorMatrix type='saturate' values='0'/%3E%3C/filter%3E%3Crect width='100%25' height='100%25' filter='url(%23n)'/%3E%3C/svg%3E");
    }
    .zr-hero::after {
        content: "";
        position: absolute;
        inset: 0;
        z-index: 1;
        background:
            radial-gradient(120% 90% at 88% 8%, rgba(217,168,38,0.26), transparent 55%),
            linear-gradient(115deg, rgba(8,15,40,0.92) 0%, rgba(15,31,75,0.72) 48%, rgba(15,31,75,0.35) 100%),
            linear-gradient(180deg, rgba(0,0,0,0.2) 0%, rgba(0,0,0,0) 40%, rgba(5,8,20,0.8) 100%);
    }
    .zr-hero-grid {
        position: relative;
        z-index: 3;
        width: 100%;
        display: grid;
        grid-template-columns: 1.25fr 0.75fr;
        align-items: center;
        gap: clamp(32px, 5vw, 80px);
    }

    .zr-kicker {
        display: inline-flex;
        align-items: center;
        gap: 12px;
        margin-bottom: 26px;
        padding: 8px 16px 8px 12px;
        font-size: 13px;
        font-weight: 500;
        color: #fff;
        background: rgba(255,255,255,0.1);
        border: 1px solid rgba(255,255,255,0.24);
        border-radius: 999px;
        backdrop-filter: blur(8px);
    }
    .zr-kicker::before { content: ""; width: 8px; height: 8px; border-radius: 50%; background: var(--gold); box-shadow: 0 0 0 4px rgba(217,168,38,0.28); }

    .zr-hero-title {
        max-width: 13ch;
        font-size: clamp(3rem, 7.4vw, 7rem);
        font-weight: 350;
        font-variation-settings: "opsz" 144;
        line-height: 0.98;
        letter-spacing: -0.028em;
        color: #fff;
        text-wrap: balance;
    }
    .zr-hero-title em { font-style: italic; font-weight: 400; color: var(--gold); }
    .zr-hero-sub { max-width: 520px; margin: 28px 0 34px; font-size: clamp(1.02rem, 1.3vw, 1.2rem); line-height: 1.65; color: rgba(255,255,255,0.9); text-wrap: pretty; }
    .zr-chips { display: flex; flex-wrap: wrap; gap: 10px; margin-top: 38px; }
    .zr-chips span { display: inline-flex; align-items: center; gap: 8px; padding: 9px 16px; font-size: 13px; font-weight: 500; color: #fff; background: rgba(255,255,255,0.08); border: 1px solid rgba(255,255,255,0.2); border-radius: 999px; }
    .zr-chips i { color: var(--gold-soft); }

    /* kad akses portal */
    .zr-access {
        position: relative;
        padding: 34px 32px 30px;
        color: var(--text);
        background: rgba(255,255,255,0.96);
        border-top: 4px solid var(--gold);
        border-radius: 22px;
        box-shadow: 0 40px 80px -24px rgba(0,0,0,0.65);
    }
    html.zr-dark .zr-access { background: rgba(14,22,48,0.94); box-shadow: 0 40px 80px -24px rgba(0,0,0,0.85), inset 0 0 0 1px #24304f; border-top-color: var(--gold); }
    .zr-access-eyebrow { font-size: 11.5px; font-weight: 700; letter-spacing: 0.16em; text-transform: uppercase; color: #a67c00; }
    html.zr-dark .zr-access-eyebrow { color: var(--gold-soft); }
    .zr-access h2 { margin: 6px 0 4px; font-size: 30px; font-weight: 450; letter-spacing: -0.015em; color: var(--navy); }
    html.zr-dark .zr-access h2 { color: #fff; }
    .zr-access .sub { margin-bottom: 22px; font-size: 14px; color: var(--muted); }
    .zr-access label { display: block; margin: 0 0 6px; font-size: 12.5px; font-weight: 600; color: var(--text); }
    .zr-field { position: relative; margin-bottom: 16px; }
    .zr-field > i:first-child { position: absolute; left: 16px; top: 50%; transform: translateY(-50%); font-size: 16px; color: #8a93ab; }
    .zr-field input {
        width: 100%;
        padding: 14px 44px 14px 44px;
        font-family: var(--font-body);
        font-size: 15px;
        color: var(--text);
        background: #f6f7fb;
        border: 1px solid #d6dbe8;
        border-radius: 12px;
        transition: border-color 0.2s ease, box-shadow 0.2s ease, background 0.2s ease;
    }
    html.zr-dark .zr-field input { background: #0a1124; border-color: #2b3757; }
    .zr-field input::placeholder { color: #9aa3b8; }
    .zr-field input:focus { outline: none; background: #fff; border-color: var(--navy); box-shadow: 0 0 0 4px rgba(217,168,38,0.3); }
    html.zr-dark .zr-field input:focus { background: #0a1124; border-color: var(--gold); }
    .zr-eye { position: absolute; right: 8px; top: 50%; transform: translateY(-50%); display: grid; place-items: center; width: 36px; height: 36px; font-size: 17px; color: #6b7691; background: none; border: 0; border-radius: 8px; cursor: pointer; }
    .zr-eye:hover { color: var(--navy); }
    html.zr-dark .zr-eye:hover { color: var(--gold-soft); }
    .zr-access .zr-btn { margin-top: 6px; }
    .zr-access .alt { margin-top: 18px; font-size: 14px; text-align: center; color: var(--muted); }
    .zr-access .alt a { font-weight: 700; color: var(--navy); border-bottom: 1.5px solid var(--gold); }
    html.zr-dark .zr-access .alt a { color: #fff; }
    .zr-welcome { display: flex; align-items: center; gap: 14px; margin: 18px 0 22px; padding: 16px; background: #f6f7fb; border-radius: 16px; }
    html.zr-dark .zr-welcome { background: #0a1124; }
    .zr-welcome .av { flex: none; display: grid; place-items: center; width: 50px; height: 50px; font-family: var(--font-display); font-size: 20px; font-style: italic; color: var(--gold); background: var(--navy); border-radius: 50%; }
    .zr-welcome b { display: block; font-size: 16px; color: var(--navy); }
    html.zr-dark .zr-welcome b { color: #fff; }
    .zr-welcome small { font-size: 13px; color: var(--muted); }

    /* ---------- akses pantas ---------- */
    .zr-quick { position: relative; z-index: 5; margin-top: -84px; padding: 0 5vw; }
    .zr-quick-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 16px; }
    .zr-qcard {
        display: flex;
        flex-direction: column;
        gap: 6px;
        padding: 26px 24px 24px;
        color: var(--text);
        background: var(--card);
        border: 1px solid var(--line);
        border-radius: 20px;
        box-shadow: 0 24px 50px -26px rgba(15,31,75,0.35);
        transition: transform 0.35s cubic-bezier(.2,.7,.2,1), box-shadow 0.35s ease, border-color 0.35s ease;
    }
    .zr-qcard:hover { transform: translateY(-8px); border-color: var(--gold); box-shadow: 0 32px 60px -24px rgba(15,31,75,0.5); color: var(--text); }
    .zr-qico { display: grid; place-items: center; width: 52px; height: 52px; margin-bottom: 12px; font-size: 23px; color: var(--navy); background: #fbf1d3; border-radius: 16px; transition: background 0.3s ease, color 0.3s ease; }
    .zr-qcard:hover .zr-qico { background: var(--navy); color: var(--gold-soft); }
    html.zr-dark .zr-qico { color: var(--gold-soft); background: rgba(217,168,38,0.14); }
    .zr-qcard h3 { font-size: 21px; font-weight: 450; letter-spacing: -0.01em; }
    .zr-qcard p { font-size: 14.5px; line-height: 1.55; color: var(--muted); }
    .zr-qcard .go { margin-top: auto; padding-top: 14px; font-size: 13px; font-weight: 700; color: var(--navy); }
    html.zr-dark .zr-qcard .go { color: var(--gold-soft); }
    .zr-qcard .go span { display: inline-block; transition: transform 0.25s ease; }
    .zr-qcard:hover .go span { transform: translateX(5px); }

    /* ---------- tajuk seksyen ---------- */
    .zr-section { padding: clamp(80px, 10vw, 140px) 5vw 0; }
    .zr-label { display: inline-flex; align-items: center; gap: 12px; margin-bottom: 20px; font-size: 12.5px; font-weight: 700; letter-spacing: 0.16em; text-transform: uppercase; color: var(--muted); }
    .zr-label::before { content: ""; width: 30px; height: 2px; background: var(--gold); }
    .zr-title { max-width: 18ch; font-size: clamp(2.3rem, 5vw, 4.5rem); font-weight: 350; font-variation-settings: "opsz" 144; line-height: 1.04; letter-spacing: -0.022em; color: var(--text); text-wrap: balance; }
    .zr-title b { font-style: italic; font-weight: 400; color: var(--navy); }
    html.zr-dark .zr-title b { color: var(--gold); }
    .zr-lead { max-width: 560px; margin-top: 22px; font-size: 1.1rem; line-height: 1.7; color: var(--muted); }

    /* ---------- tile kempen ---------- */
    .zr-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 16px; margin-top: clamp(40px, 5vw, 64px); }
    .zr-tile {
        position: relative;
        display: flex;
        flex-direction: column;
        justify-content: flex-end;
        aspect-ratio: 4 / 5;
        padding: 34px 32px;
        overflow: hidden;
        color: #fff;
        border-radius: 22px;
        transition: transform 0.5s cubic-bezier(.2,.7,.2,1), box-shadow 0.5s ease;
    }
    .zr-tile:hover { transform: translateY(-8px); box-shadow: 0 30px 56px -26px rgba(15,31,75,0.55); color: #fff; }
    .zr-tile-media { position: absolute; inset: 0; transition: transform 1.1s cubic-bezier(.2,.7,.2,1); }
    .zr-tile:hover .zr-tile-media { transform: scale(1.05); }
    .zr-tile.t1 { background: var(--navy); }
    .zr-tile.t1 .zr-tile-media { background: radial-gradient(circle at 85% 8%, rgba(217,168,38,0.35), transparent 45%), linear-gradient(165deg, #20399a 0%, var(--navy-deep) 78%); }
    .zr-tile.t2 { color: #0b1220; background: #f6e3a6; }
    .zr-tile.t2:hover { color: #0b1220; }
    .zr-tile.t2 .zr-tile-media { background: linear-gradient(165deg, #fff8e0 0%, #f2cf66 100%); }
    .zr-tile.t3 { background: #060b18; }
    .zr-tile.t3 .zr-tile-media { background: radial-gradient(circle at 15% 8%, rgba(47,91,216,0.5), transparent 52%), linear-gradient(165deg, #16213f 0%, #050a1c 78%); }
    .zr-art { position: absolute; left: 50%; top: 8%; width: 76%; max-width: 460px; height: auto; transform: translateX(-50%); }
    .zr-tile > *:not(.zr-tile-media) { position: relative; z-index: 2; }
    .zr-tag { align-self: flex-start; margin-bottom: 14px; padding: 5px 12px; font-size: 11px; font-weight: 700; letter-spacing: 0.16em; text-transform: uppercase; color: #0b1220; background: var(--gold-soft); border-radius: 999px; }
    .zr-tile h3 { margin-bottom: 10px; font-size: clamp(1.7rem, 2.3vw, 2.2rem); font-weight: 400; line-height: 1.1; letter-spacing: -0.015em; }
    .zr-tile p { max-width: 330px; margin-bottom: 20px; font-size: 15px; line-height: 1.6; opacity: 0.88; }
    .zr-link { display: inline-flex; align-items: center; gap: 8px; align-self: flex-start; padding-bottom: 4px; font-size: 14px; font-weight: 700; color: inherit; border-bottom: 1.5px solid var(--gold); transition: gap 0.25s ease; }
    .zr-tile:hover .zr-link { gap: 14px; }

    /* ---------- marquee ---------- */
    .zr-marquee { margin-top: clamp(80px, 10vw, 140px); overflow: hidden; padding: 22px 0; color: #fff; background: var(--navy); }
    .zr-marquee-track { display: flex; width: max-content; animation: zrMarquee 44s linear infinite; }
    .zr-marquee span { display: inline-flex; align-items: center; padding: 0 26px; font-family: var(--font-display); font-size: 24px; font-style: italic; font-weight: 350; white-space: nowrap; }
    .zr-marquee span i { display: inline-block; width: 7px; height: 7px; margin-left: 52px; border-radius: 50%; background: var(--gold); }
    @keyframes zrMarquee { to { transform: translateX(-50%); } }

    /* ---------- peranan ---------- */
    .zr-roles { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-top: clamp(40px, 5vw, 64px); }
    .zr-role { display: flex; flex-direction: column; padding: clamp(30px, 4vw, 52px); background: var(--card); border: 1px solid var(--line); border-radius: 24px; }
    .zr-role.dark { color: #fff; background: linear-gradient(155deg, #1a3270 0%, var(--navy-deep) 100%); border-color: rgba(217,168,38,0.4); }
    .zr-role-tag { align-self: flex-start; margin-bottom: 22px; padding: 6px 14px; font-size: 12px; font-weight: 700; letter-spacing: 0.12em; text-transform: uppercase; color: var(--navy); background: #fbf1d3; border-radius: 999px; }
    .zr-role.dark .zr-role-tag { color: #0b1220; background: var(--gold); }
    html.zr-dark .zr-role-tag { color: var(--gold-soft); background: rgba(217,168,38,0.14); }
    html.zr-dark .zr-role.dark .zr-role-tag { color: #0b1220; background: var(--gold); }
    .zr-role h3 { margin-bottom: 24px; font-size: clamp(1.7rem, 2.6vw, 2.4rem); font-weight: 400; line-height: 1.12; letter-spacing: -0.015em; text-wrap: balance; }
    .zr-role ul { display: flex; flex-direction: column; gap: 14px; margin: 0 0 32px; padding: 0; list-style: none; }
    .zr-role li { display: flex; gap: 12px; font-size: 15.5px; line-height: 1.55; color: var(--muted); }
    .zr-role.dark li { color: rgba(255,255,255,0.86); }
    .zr-role li::before { content: ""; flex: none; width: 20px; height: 20px; margin-top: 2px; border-radius: 50%; background: var(--gold) url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 20 20'%3E%3Cpath d='M6 10.5l2.5 2.5L14 7.5' fill='none' stroke='%230b1220' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'/%3E%3C/svg%3E") center / 100% no-repeat; }
    .zr-role .zr-link { margin-top: auto; color: var(--navy); }
    .zr-role.dark .zr-link { color: #fff; }
    html.zr-dark .zr-role .zr-link { color: #fff; }

    /* ---------- panduan ---------- */
    .zr-guide-wrap { margin-top: clamp(80px, 10vw, 140px); padding: clamp(72px, 9vw, 120px) 5vw; background: var(--surface); }
    .zr-guide { display: grid; grid-template-columns: 0.85fr 1.15fr; gap: clamp(32px, 6vw, 96px); align-items: start; }
    .zr-guide-side { position: sticky; top: 110px; }
    .zr-notes { border-top: 1px solid var(--line); }
    .zr-note { display: grid; grid-template-columns: 76px 1fr; gap: 12px; padding: 28px 0; border-bottom: 1px solid var(--line); }
    .zr-note-n { font-family: var(--font-display); font-size: 40px; font-style: italic; font-weight: 300; line-height: 1; color: var(--gold); }
    .zr-note h4 { margin-bottom: 6px; font-size: 21px; font-weight: 450; letter-spacing: -0.01em; color: var(--text); }
    .zr-note p { max-width: 520px; font-size: 15.5px; color: var(--muted); }

    /* ---------- langkah ---------- */
    .zr-steps { display: grid; grid-template-columns: repeat(3, 1fr); gap: 0 48px; margin-top: clamp(40px, 5vw, 72px); }
    .zr-step { position: relative; padding-top: 28px; border-top: 1px solid var(--line); }
    .zr-step::before { content: ""; position: absolute; top: -1px; left: 0; width: 100%; height: 2px; background: var(--gold); transform: scaleX(0); transform-origin: left; transition: transform 1.2s cubic-bezier(.2,.7,.2,1) 0.3s; }
    .zr-step.in::before, html:not(.zr-js) .zr-step::before { transform: scaleX(1); }
    .zr-step-n { display: block; margin-bottom: 26px; font-family: var(--font-display); font-size: clamp(3.5rem, 6vw, 5.5rem); font-style: italic; font-weight: 300; line-height: 0.9; letter-spacing: -0.03em; color: var(--gold); }
    .zr-step h4 { margin-bottom: 10px; font-size: 1.55rem; font-weight: 450; letter-spacing: -0.01em; color: var(--text); }
    .zr-step p { max-width: 320px; font-size: 16px; color: var(--muted); }

    /* ---------- FAQ ---------- */
    .zr-faq { display: grid; grid-template-columns: 0.8fr 1.2fr; gap: clamp(32px, 6vw, 96px); align-items: start; }
    .zr-faq-intro p { max-width: 360px; margin-top: 24px; color: var(--muted); }
    .zr-faq-intro a { font-weight: 700; color: var(--navy); border-bottom: 1.5px solid var(--gold); }
    html.zr-dark .zr-faq-intro a { color: #fff; }
    .zr-faq-list { border-top: 1px solid var(--line); }
    .zr-faq details { border-bottom: 1px solid var(--line); }
    .zr-faq summary { display: flex; align-items: center; justify-content: space-between; gap: 24px; padding: 24px 0; font-family: var(--font-display); font-size: clamp(1.15rem, 1.7vw, 1.4rem); font-weight: 400; color: var(--text); list-style: none; cursor: pointer; }
    .zr-faq summary::-webkit-details-marker { display: none; }
    .zr-faq summary::after { content: "+"; display: grid; place-items: center; flex: none; width: 36px; height: 36px; font-family: var(--font-body); font-size: 20px; border: 1.5px solid var(--line); border-radius: 50%; transition: transform 0.3s ease, background 0.3s ease, border-color 0.3s ease, color 0.3s ease; }
    .zr-faq details[open] summary::after { transform: rotate(45deg); background: var(--gold); border-color: var(--gold); color: #0b1220; }
    .zr-faq details p { max-width: 560px; padding: 0 0 24px; color: var(--muted); }

    /* ---------- CTA ---------- */
    .zr-cta {
        position: relative;
        display: flex;
        align-items: center;
        justify-content: center;
        min-height: clamp(440px, 68vh, 640px);
        margin: clamp(80px, 10vw, 140px) 5vw 0;
        padding: 80px 5vw;
        overflow: hidden;
        isolation: isolate;
        text-align: center;
        color: #fff;
        border-radius: 28px;
        background: #0b1220 url('dmas.jpg') center 30% / cover no-repeat;
    }
    .zr-cta::before { content: ""; position: absolute; inset: 0; background: radial-gradient(90% 80% at 15% 15%, rgba(47,91,216,0.35), transparent 55%), linear-gradient(135deg, rgba(8,15,40,0.9) 0%, rgba(15,31,75,0.74) 55%, rgba(166,124,0,0.5) 100%); }
    .zr-cta::after { content: ""; position: absolute; inset: 0; z-index: 1; pointer-events: none; opacity: 0.16; mix-blend-mode: overlay; background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='220' height='220'%3E%3Cfilter id='n'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='.9' numOctaves='3' stitchTiles='stitch'/%3E%3CfeColorMatrix type='saturate' values='0'/%3E%3C/filter%3E%3Crect width='100%25' height='100%25' filter='url(%23n)'/%3E%3C/svg%3E"); }
    .zr-cta-inner { position: relative; z-index: 2; display: flex; flex-direction: column; align-items: center; }
    .zr-cta h2 { margin-bottom: 18px; font-size: clamp(2.4rem, 6vw, 5.4rem); font-weight: 350; font-variation-settings: "opsz" 144; line-height: 1.02; letter-spacing: -0.025em; text-wrap: balance; }
    .zr-cta h2 b { font-style: italic; font-weight: 400; color: var(--gold); }
    .zr-cta p { max-width: 520px; margin-bottom: 34px; font-size: 1.1rem; color: rgba(255,255,255,0.88); }
    .zr-cta .zr-actions { justify-content: center; }

    /* ---------- footer ---------- */
    .zr-footer { margin-top: clamp(80px, 10vw, 140px); color: rgba(255,255,255,0.78); background: linear-gradient(180deg, #0a1230 0%, #060b1d 100%); border-top: 4px solid var(--gold); }
    .zr-footer-grid { display: grid; grid-template-columns: 1.5fr 1fr 1fr 1.1fr; gap: clamp(28px, 5vw, 72px); padding: 72px 5vw 56px; }
    .zr-footer .brand { display: flex; align-items: center; gap: 14px; margin-bottom: 20px; color: #fff; }
    .zr-footer .brand img { width: 56px; height: 56px; object-fit: contain; }
    .zr-footer .brand b { display: block; font-family: var(--font-display); font-size: 28px; font-weight: 500; line-height: 1; }
    .zr-footer .brand b i { color: var(--gold); font-style: normal; }
    .zr-footer .brand small { display: block; margin-top: 5px; font-size: 10px; font-weight: 700; letter-spacing: 0.2em; text-transform: uppercase; color: var(--gold-soft); }
    .zr-footer p { max-width: 320px; font-size: 14.5px; line-height: 1.7; }
    .zr-footer h5 { margin: 0 0 18px; font-family: var(--font-body); font-size: 12px; font-weight: 700; letter-spacing: 0.18em; text-transform: uppercase; color: var(--gold-soft); }
    .zr-footer ul { display: flex; flex-direction: column; gap: 11px; margin: 0; padding: 0; list-style: none; }
    .zr-footer li a { font-size: 14.5px; color: rgba(255,255,255,0.78); transition: color 0.2s ease, padding-left 0.2s ease; }
    .zr-footer li a:hover { color: #fff; padding-left: 4px; }
    .zr-footer .motto { font-family: var(--font-display); font-size: 30px; font-style: italic; font-weight: 350; line-height: 1.2; color: #fff; }
    .zr-footer .motto i { color: var(--gold); font-style: normal; padding: 0 4px; }
    .zr-footer-bar { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 10px 24px; padding: 22px 5vw; font-size: 13px; color: rgba(255,255,255,0.6); border-top: 1px solid rgba(255,255,255,0.12); }

    /* ---------- animasi ---------- */
    .zr-js .zr-in { opacity: 0; transform: translateY(24px); animation: zrUp 1s cubic-bezier(.2,.7,.2,1) forwards; }
    .zr-js .zr-in.s1 { animation-delay: 0.1s; }
    .zr-js .zr-in.s2 { animation-delay: 0.25s; }
    .zr-js .zr-in.s3 { animation-delay: 0.45s; }
    .zr-js .zr-in.s4 { animation-delay: 0.6s; }
    @keyframes zrUp { to { opacity: 1; transform: none; } }
    .zr-js .reveal { opacity: 0; transform: translateY(28px); transition: opacity 0.9s ease, transform 0.9s cubic-bezier(.2,.7,.2,1); }
    .zr-js .reveal.in { opacity: 1; transform: none; }
    .zr-js .reveal.d1 { transition-delay: 0.12s; }
    .zr-js .reveal.d2 { transition-delay: 0.24s; }
    .zr-js .reveal.d3 { transition-delay: 0.36s; }

    /* ---------- responsif ---------- */
    @media (max-width: 1199.98px) {
        .zr-quick-grid { grid-template-columns: repeat(2, 1fr); }
        .zr-footer-grid { grid-template-columns: 1fr 1fr; }
    }
    @media (max-width: 991.98px) {
        .zr-burger { display: inline-grid; }
        .zr-nav {
            position: absolute;
            top: 100%;
            left: 0;
            right: 0;
            flex-direction: column;
            align-items: flex-start;
            gap: 4px;
            padding: 14px 5vw 24px;
            background: rgba(10,18,48,0.97);
            backdrop-filter: blur(14px);
            border-top: 1px solid rgba(255,255,255,0.1);
            display: none;
        }
        .zr-nav.open { display: flex; }
        .zr-nav a.link { width: 100%; padding: 14px 0; font-size: 13.5px; border-bottom: 1px solid rgba(255,255,255,0.08); }
        .zr-nav a.link::after { display: none; }
        .zr-header-actions .desk { display: none; }
        .zr-nav .mob { display: flex; gap: 10px; flex-wrap: wrap; width: 100%; padding-top: 16px; }
        .zr-hero { padding-top: 130px; }
        .zr-hero-grid { grid-template-columns: 1fr; }
        .zr-access { max-width: 480px; }
        .zr-grid, .zr-roles, .zr-guide, .zr-faq, .zr-steps { grid-template-columns: 1fr; }
        .zr-guide-side { position: static; }
        .zr-steps { gap: 44px; }
        .zr-tile { aspect-ratio: 5 / 4; }
        .zr-art { width: 50%; top: 7%; }
        .zr-util .right { display: none; }
    }
    @media (min-width: 992px) { .zr-nav .mob { display: none; } }
    @media (max-width: 575.98px) {
        .zr-hero { padding: 120px 5vw 150px; }
        .zr-quick-grid { grid-template-columns: 1fr; }
        .zr-footer-grid { grid-template-columns: 1fr; padding-top: 56px; }
        .zr-tile { aspect-ratio: 1 / 1.3; padding: 28px 22px; border-radius: 18px; }
        .zr-art { width: 78%; top: 8%; }
        .zr-note { grid-template-columns: 56px 1fr; }
        .zr-note-n { font-size: 32px; }
        .zr-cta { margin-left: 4vw; margin-right: 4vw; border-radius: 20px; }
        .zr-marquee span { font-size: 19px; }
        .zr-access { padding: 28px 22px 24px; }
        .zr-brand small { display: none; }
    }
    @media (prefers-reduced-motion: reduce) {
        html:has(.zr) { scroll-behavior: auto; }
        .zr-marquee-track { animation: none; }
        .zr-js .zr-in, .zr-js .reveal { opacity: 1; transform: none; animation: none; transition: none; }
        .zr-step::before { transform: scaleX(1); transition: none; }
        .zr *, .zr *::before, .zr *::after { transition: none !important; }
    }
</style>

<div class="zr">

    <!-- BAR UTILITI -->
    <div class="zr-util">
        <span><span class="dot"></span><b>Universiti Utara Malaysia</b> &nbsp;&middot;&nbsp; Official Student Consultation Portal</span>
        <span class="right"><span class="gold"><?= e(date('l, d F Y')) ?></span></span>
    </div>

    <!-- HEADER -->
    <header class="zr-header" id="zrHeader">
        <a class="zr-brand" href="index.php" aria-label="SCBS home">
            <img src="uum1.png" alt="" onerror="this.style.display='none'">
            <span><b>SCBS<i>.</i></b><small>Universiti Utara Malaysia</small></span>
        </a>

        <nav class="zr-nav" id="zrNav" aria-label="Main">
            <a class="link" href="#features">Features</a>
            <a class="link" href="#how">How it works</a>
            <a class="link" href="#roles">Students &amp; Lecturers</a>
            <a class="link" href="#guidelines">Guidelines</a>
            <a class="link" href="#faq">FAQ</a>
            <div class="mob">
                <?php if ($user): ?>
                    <a class="zr-btn solid" href="<?= e($home) ?>">Dashboard</a>
                <?php else: ?>
                    <a class="zr-btn solid" href="login.php">Login</a>
                    <a class="zr-btn ghost" href="register.php">Register</a>
                <?php endif; ?>
            </div>
        </nav>

        <div class="zr-header-actions">
            <?php if ($user): ?>
                <a class="zr-signin desk" href="logout.php">Logout</a>
                <a class="zr-btn solid desk" href="<?= e($home) ?>">Dashboard</a>
            <?php else: ?>
                <a class="zr-signin desk" href="login.php">Login</a>
                <a class="zr-btn solid desk" href="register.php">Register</a>
            <?php endif; ?>
            <button type="button" class="zr-iconbtn" id="zrTheme" aria-label="Switch to dark mode" aria-pressed="false">
                <svg class="moon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20.5 14.5A8.5 8.5 0 1 1 9.5 3.5a7 7 0 0 0 11 11z"/></svg>
                <svg class="sun" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="4.5"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg>
            </button>
            <button type="button" class="zr-iconbtn zr-burger" id="zrBurger" aria-label="Open menu" aria-expanded="false" aria-controls="zrNav"><i class="bi bi-list"></i></button>
        </div>
    </header>

    <!-- HERO -->
    <section class="zr-hero" id="top">
        <div class="zr-hero-bg"></div>

        <div class="zr-hero-grid">
            <div>
                <span class="zr-kicker zr-in s1">Universiti Utara Malaysia &middot; Consultation Portal</span>
                <h1 class="zr-hero-title zr-in s2">Make every consultation <em>count.</em></h1>
                <p class="zr-hero-sub zr-in s3">A simple and organised way for students to book consultation sessions with lecturers &mdash; with clear status updates every step of the way.</p>
                <div class="zr-chips zr-in s4">
                    <span><i class="bi bi-camera-video-fill"></i> Online or face-to-face</span>
                    <span><i class="bi bi-bell-fill"></i> Instant notifications</span>
                    <span><i class="bi bi-printer-fill"></i> Printable reports</span>
                </div>
            </div>

            <!-- Akses portal -->
            <aside class="zr-access zr-in s3" aria-label="Portal access">
                <?php if ($user): ?>
                    <span class="zr-access-eyebrow">Welcome back</span>
                    <h2>You are signed in</h2>
                    <div class="zr-welcome">
                        <span class="av"><?= e(mb_strtoupper(mb_substr($user['full_name'], 0, 1))) ?></span>
                        <div><b><?= e($user['full_name']) ?></b><small><?= e($user['role']) ?></small></div>
                    </div>
                    <a class="zr-btn solid wide" href="<?= e($home) ?>">Go to dashboard <span aria-hidden="true">&rarr;</span></a>
                    <p class="alt"><a href="logout.php">Logout</a></p>
                <?php else: ?>
                    <span class="zr-access-eyebrow">Portal access</span>
                    <h2>Sign in</h2>
                    <p class="sub">For students and lecturers of UUM.</p>
                    <form method="post" action="login.php">
                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                        <label for="zrEmail">Email address</label>
                        <div class="zr-field">
                            <i class="bi bi-envelope"></i>
                            <input id="zrEmail" type="email" name="email" placeholder="Enter your email address" autocomplete="email" required>
                        </div>
                        <label for="zrPass">Password</label>
                        <div class="zr-field">
                            <i class="bi bi-lock"></i>
                            <input id="zrPass" type="password" name="password" placeholder="Enter your password" autocomplete="current-password" required>
                            <button type="button" class="zr-eye" id="zrEye" aria-label="Show password"><i class="bi bi-eye"></i></button>
                        </div>
                        <button type="submit" class="zr-btn solid wide">Sign in <span aria-hidden="true">&rarr;</span></button>
                    </form>
                    <p class="alt">New student? <a href="register.php">Create an account</a></p>
                <?php endif; ?>
            </aside>
        </div>
    </section>

    <!-- AKSES PANTAS -->
    <section class="zr-quick" aria-label="Quick access">
        <div class="zr-quick-grid">
            <a class="zr-qcard reveal" href="<?= e($go) ?>">
                <span class="zr-qico"><i class="bi bi-calendar2-check-fill"></i></span>
                <h3>Book a consultation</h3>
                <p>Browse open slots and send your request in a few taps.</p>
                <span class="go">Open <span aria-hidden="true">&rarr;</span></span>
            </a>
            <a class="zr-qcard reveal d1" href="<?= e($go) ?>">
                <span class="zr-qico"><i class="bi bi-journal-check"></i></span>
                <h3>Track your requests</h3>
                <p>Pending, approved, rejected or completed &mdash; always up to date.</p>
                <span class="go">Open <span aria-hidden="true">&rarr;</span></span>
            </a>
            <a class="zr-qcard reveal d2" href="<?= e($go) ?>">
                <span class="zr-qico"><i class="bi bi-envelope-paper-fill"></i></span>
                <h3>Email your lecturer</h3>
                <p>Have a quick question? Send a message from the portal.</p>
                <span class="go">Open <span aria-hidden="true">&rarr;</span></span>
            </a>
            <a class="zr-qcard reveal d3" href="<?= e($go) ?>">
                <span class="zr-qico"><i class="bi bi-file-earmark-bar-graph-fill"></i></span>
                <h3>Consultation reports</h3>
                <p>Lecturers can print weekly and monthly summaries.</p>
                <span class="go">Open <span aria-hidden="true">&rarr;</span></span>
            </a>
        </div>
    </section>

    <!-- FEATURES -->
    <section class="zr-section" id="features">
        <span class="zr-label reveal">The experience</span>
        <h2 class="zr-title reveal d1">Everything you need to <b>meet your lecturer.</b></h2>
        <p class="zr-lead reveal d2">From finding a slot to completing the session, SCBS keeps every step simple and organised.</p>

        <div class="zr-grid">
            <a class="zr-tile t1 reveal" href="<?= e($go) ?>">
                <div class="zr-tile-media">
                <svg class="zr-art" viewBox="0 0 400 300" role="img" aria-label="Calendar with a selected consultation time slot" xmlns="http://www.w3.org/2000/svg" font-family="'Plus Jakarta Sans', Arial, sans-serif">
                <rect x="40" y="34" width="320" height="240" rx="16" fill="#000" opacity="0.25"/>
                <rect x="40" y="20" width="320" height="240" rx="16" fill="#fff"/>
                <path d="M40 72V36a16 16 0 0 1 16-16h288a16 16 0 0 1 16 16v36z" fill="#d9a826"/>
                <text x="62" y="52" font-size="13" font-weight="700" fill="#0b1220" letter-spacing="3">BOOK A SLOT</text>
                <circle cx="326" cy="46" r="4" fill="#0b1220"/><circle cx="340" cy="46" r="4" fill="#0b1220" opacity="0.45"/>
                <rect x="66" y="96" width="30" height="30" rx="8" fill="#eef1f8"/><rect x="106" y="96" width="30" height="30" rx="8" fill="#fbf1d3"/><rect x="146" y="96" width="30" height="30" rx="8" fill="#eef1f8"/><rect x="186" y="96" width="30" height="30" rx="8" fill="#eef1f8"/><rect x="226" y="96" width="30" height="30" rx="8" fill="#eef1f8"/><rect x="266" y="96" width="30" height="30" rx="8" fill="#eef1f8"/><rect x="306" y="96" width="30" height="30" rx="8" fill="#eef1f8"/><rect x="66" y="134" width="30" height="30" rx="8" fill="#eef1f8"/><rect x="106" y="134" width="30" height="30" rx="8" fill="#eef1f8"/><rect x="146" y="134" width="30" height="30" rx="8" fill="#eef1f8"/><rect x="186" y="134" width="30" height="30" rx="8" fill="#eef1f8"/><rect x="226" y="134" width="30" height="30" rx="8" fill="#0f1f4b"/><rect x="266" y="134" width="30" height="30" rx="8" fill="#fbf1d3"/><rect x="306" y="134" width="30" height="30" rx="8" fill="#eef1f8"/><rect x="66" y="172" width="30" height="30" rx="8" fill="#eef1f8"/><rect x="106" y="172" width="30" height="30" rx="8" fill="#eef1f8"/><rect x="146" y="172" width="30" height="30" rx="8" fill="#fbf1d3"/><rect x="186" y="172" width="30" height="30" rx="8" fill="#eef1f8"/><rect x="226" y="172" width="30" height="30" rx="8" fill="#eef1f8"/><rect x="266" y="172" width="30" height="30" rx="8" fill="#eef1f8"/><rect x="306" y="172" width="30" height="30" rx="8" fill="#eef1f8"/>
                <path d="M235 149l5 5 9-10" fill="none" stroke="#d9a826" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>
                <rect x="66" y="212" width="84" height="30" rx="15" fill="#fff" stroke="#cfd6e6" stroke-width="2"/><text x="108" y="232" text-anchor="middle" font-size="12" font-weight="600" fill="#0f1f4b" letter-spacing="1">09:00</text><rect x="160" y="212" width="84" height="30" rx="15" fill="#0f1f4b"/><text x="202" y="232" text-anchor="middle" font-size="12" font-weight="700" fill="#fff" letter-spacing="1">10:00</text><rect x="254" y="212" width="84" height="30" rx="15" fill="#fff" stroke="#cfd6e6" stroke-width="2"/><text x="296" y="232" text-anchor="middle" font-size="12" font-weight="600" fill="#0f1f4b" letter-spacing="1">11:00</text>
                <path d="M248 162v26l7-7 6 14 6-3-6-14h10z" fill="#fff" stroke="#0b1220" stroke-width="2" stroke-linejoin="round"/>
                <rect x="236" y="252" width="124" height="36" rx="18" fill="#0b1220" stroke="#d9a826" stroke-width="2"/>
                <text x="298" y="275" text-anchor="middle" font-size="12" font-weight="700" fill="#fff" letter-spacing="2">REQUEST</text>
            </svg>
                </div>
                <span class="zr-tag">01 &middot; Book</span>
                <h3>Easy booking</h3>
                <p>Browse lecturer availability and request a suitable time slot.</p>
                <span class="zr-link">Discover <span aria-hidden="true">&rarr;</span></span>
            </a>

            <a class="zr-tile t2 reveal d1" href="<?= e($go) ?>">
                <div class="zr-tile-media">
                <svg class="zr-art" viewBox="0 0 400 300" role="img" aria-label="Consultation requests with pending, approved, completed and rejected status" xmlns="http://www.w3.org/2000/svg" font-family="'Plus Jakarta Sans', Arial, sans-serif">
                <rect x="30" y="20" width="340" height="58" rx="14" fill="#0f1f4b" opacity="0.06"/>
                <rect x="30" y="14" width="340" height="58" rx="14" fill="#fff" stroke="#e6e3da"/>
                <circle cx="60" cy="43" r="11" fill="#d98e04"/>
                <rect x="84" y="31" width="120" height="8" rx="4" fill="#0b1220" opacity="0.85"/>
                <rect x="84" y="47" width="80" height="6" rx="3" fill="#c9ccd6"/>
                <rect x="262" y="30" width="92" height="26" rx="13" fill="#fff4db"/>
                <text x="308" y="47" text-anchor="middle" font-size="11" font-weight="700" fill="#b37400" letter-spacing="1">PENDING</text>
                <rect x="30" y="90" width="340" height="58" rx="14" fill="#0f1f4b" opacity="0.06"/>
                <rect x="30" y="84" width="340" height="58" rx="14" fill="#fff" stroke="#e6e3da"/>
                <circle cx="60" cy="113" r="11" fill="#198754"/>
                <rect x="84" y="101" width="120" height="8" rx="4" fill="#0b1220" opacity="0.85"/>
                <rect x="84" y="117" width="80" height="6" rx="3" fill="#c9ccd6"/>
                <rect x="262" y="100" width="92" height="26" rx="13" fill="#e3f6ec"/>
                <text x="308" y="117" text-anchor="middle" font-size="11" font-weight="700" fill="#146c43" letter-spacing="1">APPROVED</text>
                <rect x="30" y="160" width="340" height="58" rx="14" fill="#0f1f4b" opacity="0.06"/>
                <rect x="30" y="154" width="340" height="58" rx="14" fill="#fff" stroke="#e6e3da"/>
                <circle cx="60" cy="183" r="11" fill="#2f5bd8"/>
                <rect x="84" y="171" width="120" height="8" rx="4" fill="#0b1220" opacity="0.85"/>
                <rect x="84" y="187" width="80" height="6" rx="3" fill="#c9ccd6"/>
                <rect x="262" y="170" width="92" height="26" rx="13" fill="#e6edff"/>
                <text x="308" y="187" text-anchor="middle" font-size="11" font-weight="700" fill="#2f5bd8" letter-spacing="1">COMPLETED</text>
                <rect x="30" y="230" width="340" height="58" rx="14" fill="#0f1f4b" opacity="0.06"/>
                <rect x="30" y="224" width="340" height="58" rx="14" fill="#fff" stroke="#e6e3da"/>
                <circle cx="60" cy="253" r="11" fill="#dc3545"/>
                <rect x="84" y="241" width="120" height="8" rx="4" fill="#0b1220" opacity="0.85"/>
                <rect x="84" y="257" width="80" height="6" rx="3" fill="#c9ccd6"/>
                <rect x="262" y="240" width="92" height="26" rx="13" fill="#fde8ea"/>
                <text x="308" y="257" text-anchor="middle" font-size="11" font-weight="700" fill="#c42b3a" letter-spacing="1">REJECTED</text>
            </svg>
                </div>
                <span class="zr-tag" style="background:#0f1f4b;color:#fff;">02 &middot; Track</span>
                <h3>Clear updates</h3>
                <p>Track pending, approved, rejected, and completed consultations.</p>
                <span class="zr-link">Discover <span aria-hidden="true">&rarr;</span></span>
            </a>

            <a class="zr-tile t3 reveal d2" href="<?= $user ? e($home) : 'register.php' ?>">
                <div class="zr-tile-media">
                <svg class="zr-art" viewBox="0 0 400 250" role="img" aria-label="An online video consultation beside a face-to-face consultation" xmlns="http://www.w3.org/2000/svg" font-family="'Plus Jakarta Sans', Arial, sans-serif">
                <line x1="220" y1="36" x2="220" y2="226" stroke="#d9a826" stroke-width="2" stroke-dasharray="4 7"/>
                <!-- online -->
                <g fill="none" stroke="#d9a826" stroke-width="3" stroke-linecap="round">
                    <path d="M92 36a34 34 0 0 1 48 0"/><path d="M102 46a20 20 0 0 1 28 0"/>
                </g>
                <circle cx="116" cy="56" r="3.5" fill="#d9a826"/>
                <rect x="28" y="70" width="176" height="116" rx="10" fill="#16213f" stroke="#fff" stroke-width="3"/>
                <rect x="40" y="82" width="72" height="92" rx="6" fill="#1f2d57"/>
                <rect x="120" y="82" width="72" height="92" rx="6" fill="#1f2d57"/>
                <circle cx="76" cy="114" r="14" fill="#d9a826"/><path d="M52 174a24 24 0 0 1 48 0z" fill="#d9a826"/>
                <circle cx="156" cy="114" r="14" fill="#fff"/><path d="M132 174a24 24 0 0 1 48 0z" fill="#fff"/>
                <path d="M12 190h208l-14 16H26z" fill="#fff"/>
                <text x="116" y="236" text-anchor="middle" font-size="12" font-weight="600" fill="#fff" letter-spacing="4">ONLINE</text>
                <!-- face to face -->
                <circle cx="262" cy="110" r="16" fill="#fff"/><path d="M236 176a26 26 0 0 1 52 0z" fill="#fff"/>
                <circle cx="338" cy="110" r="16" fill="#d9a826"/><path d="M312 176a26 26 0 0 1 52 0z" fill="#d9a826"/>
                <rect x="240" y="158" width="120" height="10" rx="5" fill="#fff"/>
                <path d="M254 168v34M346 168v34" stroke="#fff" stroke-width="4" stroke-linecap="round"/>
                <text x="300" y="236" text-anchor="middle" font-size="12" font-weight="600" fill="#fff" letter-spacing="4">IN PERSON</text>
            </svg>
                </div>
                <span class="zr-tag">03 &middot; Meet</span>
                <h3>Online or in person</h3>
                <p>Choose an online meeting or a face-to-face consultation.</p>
                <span class="zr-link">Discover <span aria-hidden="true">&rarr;</span></span>
            </a>
        </div>
    </section>

    <!-- MARQUEE -->
    <div class="zr-marquee" aria-hidden="true">
        <div class="zr-marquee-track">
            <?php for ($i = 0; $i < 4; $i++): ?>
                <span>Book a slot<i></i></span>
                <span>Track your requests<i></i></span>
                <span>Online or face-to-face<i></i></span>
                <span>Ilmu &middot; Budi &middot; Bakti<i></i></span>
            <?php endfor; ?>
        </div>
    </div>

    <!-- PELAJAR & PENSYARAH -->
    <section class="zr-section" id="roles">
        <span class="zr-label reveal">Built for both sides</span>
        <h2 class="zr-title reveal d1">One portal for <b>students and lecturers.</b></h2>

        <div class="zr-roles">
            <div class="zr-role reveal">
                <span class="zr-role-tag">For students</span>
                <h3>Find a time that works, without the back-and-forth.</h3>
                <ul>
                    <li>Browse open slots by lecturer, date and type.</li>
                    <li>Add a short reason, review it, then confirm before sending.</li>
                    <li>Follow each request from pending to completed.</li>
                    <li>Email your lecturer directly from the portal.</li>
                </ul>
                <a class="zr-link" href="<?= $user ? e($home) : 'register.php' ?>"><?= $user ? 'Open dashboard' : 'Register as student' ?> <span aria-hidden="true">&rarr;</span></a>
            </div>
            <div class="zr-role dark reveal d1">
                <span class="zr-role-tag">For lecturers</span>
                <h3>Open your hours once. Manage every request with ease.</h3>
                <ul>
                    <li>Create consultation slots that fit your timetable.</li>
                    <li>Approve, reject or complete requests with a confirmation step.</li>
                    <li>Get notified whenever a student sends a request.</li>
                    <li>Print weekly and monthly consultation reports.</li>
                </ul>
                <a class="zr-link" href="<?= $user ? e($home) : 'login.php' ?>"><?= $user ? 'Open dashboard' : 'Login as lecturer' ?> <span aria-hidden="true">&rarr;</span></a>
            </div>
        </div>
    </section>

    <!-- PANDUAN -->
    <div class="zr-guide-wrap" id="guidelines">
        <div class="zr-guide">
            <div class="zr-guide-side">
                <span class="zr-label reveal">Before you book</span>
                <h2 class="zr-title reveal d1">Good to <b>know.</b></h2>
                <p class="zr-lead reveal d2">A few simple points to help every consultation run smoothly.</p>
            </div>
            <div class="zr-notes reveal d1">
                <div class="zr-note">
                    <span class="zr-note-n">01</span>
                    <div><h4>Register with your UUM email</h4><p>Student accounts use an official <strong>@scbs.uum.edu.my</strong> email address. Lecturer accounts are set up by the administrator.</p></div>
                </div>
                <div class="zr-note">
                    <span class="zr-note-n">02</span>
                    <div><h4>Online meeting links</h4><p>For online consultations, the meeting link is shared with you once your lecturer approves the request.</p></div>
                </div>
                <div class="zr-note">
                    <span class="zr-note-n">03</span>
                    <div><h4>Rejected requests</h4><p>If a lecturer rejects your request, you cannot request that same slot again, but you can choose any other available slot.</p></div>
                </div>
                <div class="zr-note">
                    <span class="zr-note-n">04</span>
                    <div><h4>Stay updated</h4><p>Watch the bell icon for notifications and follow every request under <strong>My bookings</strong>.</p></div>
                </div>
            </div>
        </div>
    </div>

    <!-- LANGKAH -->
    <section class="zr-section" id="how" style="padding-top:0;">
        <span class="zr-label reveal">How it works</span>
        <h2 class="zr-title reveal d1">Three steps. <b>One consultation.</b></h2>

        <div class="zr-steps">
            <div class="zr-step reveal">
                <span class="zr-step-n">01</span>
                <h4>Browse slots</h4>
                <p>See the times your lecturers have opened for consultation.</p>
            </div>
            <div class="zr-step reveal d1">
                <span class="zr-step-n">02</span>
                <h4>Send a request</h4>
                <p>Tell your lecturer what you would like to discuss and submit.</p>
            </div>
            <div class="zr-step reveal d2">
                <span class="zr-step-n">03</span>
                <h4>Meet and complete</h4>
                <p>Attend online or face-to-face, then track it until it is completed.</p>
            </div>
        </div>
    </section>

    <!-- FAQ -->
    <section class="zr-section zr-faq" id="faq">
        <div class="zr-faq-intro">
            <span class="zr-label reveal">Questions</span>
            <h2 class="zr-title reveal d1">Frequently <b>asked.</b></h2>
            <p class="reveal d2">Still unsure? <a href="<?= e($go) ?>"><?= $user ? 'Open your dashboard' : 'Log in' ?></a> and explore &mdash; it only takes a minute.</p>
        </div>
        <div class="zr-faq-list reveal d1">
            <details>
                <summary>Who can register?</summary>
                <p>Students with an official @scbs.uum.edu.my email can create an account. Lecturers and administrators use accounts provided by the faculty.</p>
            </details>
            <details>
                <summary>Can I meet online or face-to-face?</summary>
                <p>Yes. Each lecturer sets the type for every slot, so you can pick the one that suits you. Online sessions share the meeting link once approved.</p>
            </details>
            <details>
                <summary>How will I know if my request is approved?</summary>
                <p>You will receive a notification as soon as your lecturer approves or rejects the request, and every request shows its status under My bookings.</p>
            </details>
            <details>
                <summary>What if my request is rejected?</summary>
                <p>You cannot request the same slot again, but you are free to choose any other available slot with the same lecturer or a different one.</p>
            </details>
        </div>
    </section>

    <!-- CTA -->
    <section class="zr-cta">
        <div class="zr-cta-inner reveal">
            <h2>Your next consultation <b>starts here.</b></h2>
            <p>Join SCBS and make every meeting with your lecturer count.</p>
            <div class="zr-actions">
                <?php if ($user): ?>
                    <a class="zr-btn solid" href="<?= e($home) ?>">Go to dashboard <span aria-hidden="true">&rarr;</span></a>
                <?php else: ?>
                    <a class="zr-btn solid" href="register.php">Register as student <span aria-hidden="true">&rarr;</span></a>
                    <a class="zr-btn ghost" href="login.php">Login</a>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- FOOTER -->
    <footer class="zr-footer">
        <div class="zr-footer-grid">
            <div>
                <div class="brand">
                    <img src="uum1.png" alt="" onerror="this.style.display='none'">
                    <span><b>SCBS<i>.</i></b><small>Student Consultation Booking System</small></span>
                </div>
                <p>Universiti Utara Malaysia<br>06010 UUM Sintok, Kedah Darul Aman, Malaysia</p>
            </div>
            <div>
                <h5>Portal</h5>
                <ul>
                    <li><a href="index.php">Home</a></li>
                    <?php if ($user): ?>
                        <li><a href="<?= e($home) ?>">Dashboard</a></li>
                        <li><a href="logout.php">Logout</a></li>
                    <?php else: ?>
                        <li><a href="login.php">Login</a></li>
                        <li><a href="register.php">Student registration</a></li>
                    <?php endif; ?>
                </ul>
            </div>
            <div>
                <h5>Explore</h5>
                <ul>
                    <li><a href="#features">Features</a></li>
                    <li><a href="#how">How it works</a></li>
                    <li><a href="#guidelines">Guidelines</a></li>
                    <li><a href="#faq">FAQ</a></li>
                </ul>
            </div>
            <div>
                <h5>Our motto</h5>
                <div class="motto">Ilmu<i>&middot;</i>Budi<i>&middot;</i>Bakti</div>
            </div>
        </div>
        <div class="zr-footer-bar">
            <span>&copy; <?= e(date('Y')) ?> Universiti Utara Malaysia &middot; Student Consultation Booking System</span>
            <span>STIWK2014 Software Engineering Project</span>
        </div>
    </footer>
</div>

<script>
    (function () {
        var root = document.documentElement;

        // Mod gelap / cerah
        var theme = document.getElementById('zrTheme');
        function syncTheme() {
            var dark = root.classList.contains('zr-dark');
            theme.setAttribute('aria-pressed', dark ? 'true' : 'false');
            theme.setAttribute('aria-label', dark ? 'Switch to light mode' : 'Switch to dark mode');
        }
        theme.addEventListener('click', function () {
            var dark = root.classList.toggle('zr-dark');
            try { localStorage.setItem('scbs-theme', dark ? 'dark' : 'light'); } catch (e) {}
            syncTheme();
        });
        syncTheme();

        // Header menjadi pepejal apabila di-scroll
        var header = document.getElementById('zrHeader');
        function onScroll() { header.classList.toggle('is-solid', window.scrollY > 40); }
        window.addEventListener('scroll', onScroll, { passive: true });
        onScroll();

        // Menu mudah alih
        var burger = document.getElementById('zrBurger');
        var nav = document.getElementById('zrNav');
        function setMenu(open) {
            nav.classList.toggle('open', open);
            burger.setAttribute('aria-expanded', open ? 'true' : 'false');
            burger.innerHTML = '<i class="bi ' + (open ? 'bi-x-lg' : 'bi-list') + '"></i>';
            if (open) header.classList.add('is-solid'); else onScroll();
        }
        burger.addEventListener('click', function () { setMenu(!nav.classList.contains('open')); });
        nav.addEventListener('click', function (e) { if (e.target.closest('a')) setMenu(false); });
        document.addEventListener('keydown', function (e) { if (e.key === 'Escape') setMenu(false); });

        // Papar / sembunyi kata laluan
        var eye = document.getElementById('zrEye');
        if (eye) {
            var pass = document.getElementById('zrPass');
            eye.addEventListener('click', function () {
                var show = pass.type === 'password';
                pass.type = show ? 'text' : 'password';
                eye.innerHTML = '<i class="bi ' + (show ? 'bi-eye-slash' : 'bi-eye') + '"></i>';
                eye.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
            });
        }

        // Muncul secara perlahan apabila di-scroll
        var items = document.querySelectorAll('.zr .reveal');
        if (!('IntersectionObserver' in window)) {
            items.forEach(function (el) { el.classList.add('in'); });
            return;
        }
        var io = new IntersectionObserver(function (entries) {
            entries.forEach(function (en) {
                if (en.isIntersecting) { en.target.classList.add('in'); io.unobserve(en.target); }
            });
        }, { threshold: 0.12, rootMargin: '0px 0px -40px 0px' });
        items.forEach(function (el) { io.observe(el); });
    })();
</script>

<?php require 'includes/footer.php'; ?>