@php
    $profilLengkap = $pesertaSaya && !empty($pesertaSaya->detail_anggota);
    $totalIkan = $ikansSaya->count();
    $totalDiundi = $ikansSaya->whereNotNull('nomor_tank')->count();
    $totalBelumDiundi = $totalIkan - $totalDiundi;
    $progressUndian = $totalIkan > 0 ? round(($totalDiundi / $totalIkan) * 100) : 0;
    $teamChampionCount = $teamChampionCount ?? 0;
    try { $teamChampionCount = $ikansSaya->where('is_team_champion', true)->count(); } catch (\Throwable $e) { $teamChampionCount = 0; }

    $mvpCount = 0;
    try { $mvpCount = $ikansSaya->where('is_mvp', true)->count(); } catch (\Throwable $e) { $mvpCount = 0; }

    $maxTeamChampion = $maxTeamChampion ?? 35;
    $maxMvp = $maxMvp ?? 15;
    $initial = strtoupper(mb_substr(trim($user->name), 0, 1));
    $undianOpen = $undianOpen ?? true; // ★ Dari controller, default true
    $teamChampionOpen = $teamChampionOpen ?? false;
    $mvpOpen = $mvpOpen ?? false;
    $mvpFeatureEnabled = $mvpFeatureEnabled ?? true;
    $teamChampionFeatureEnabled = $teamChampionFeatureEnabled ?? true;
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <!-- FAVICON -->
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon/favicon.ico') }}">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon/favicon-32x32.png') }}">
    <link rel="icon" type="image/png" sizes="16x16" href="{{ asset('favicon/favicon-16x16.png') }}">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('favicon/apple-touch-icon.png') }}">
    <link rel="manifest" href="{{ asset('favicon/site.webmanifest') }}">
    <meta name="theme-color" content="#0B1220">
    <title>My Contest — LCI Suite</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800;900&family=Fraunces:opsz,wght@9..144,300;9..144,400;9..144,500;9..144,600;9..144,700&family=JetBrains+Mono:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <style>
        /* ============================================================
           LCI SUITE — PREMIUM AQUATIC DASHBOARD
           Deep Ocean × Electric Cyan × Gold Accent
           ============================================================ */

        *, *::before, *::after { margin: 0; padding: 0; box-sizing: border-box; }

        :root {
            /* Deep Ocean */
            --ocean-950: #04070F;
            --ocean-900: #0B1220;
            --ocean-850: #0E1729;
            --ocean-800: #111E36;
            --ocean-700: #182947;
            --ocean-600: #1F3358;

            /* Royal Blue */
            --royal-700: #1D4ED8;
            --royal-600: #2563EB;
            --royal-500: #3B82F6;
            --royal-400: #60A5FA;

            /* Electric Cyan / Aqua */
            --cyan-500: #06B6D4;
            --cyan-400: #22D3EE;
            --cyan-300: #67E8F9;
            --cyan-200: #A5F3FC;

            /* Gold */
            --gold-700: #B45309;
            --gold-600: #D97706;
            --gold-500: #F59E0B;
            --gold-400: #FBBF24;
            --gold-300: #FCD34D;

            /* Glass surfaces */
            --glass-1: rgba(255,255,255,0.03);
            --glass-2: rgba(255,255,255,0.05);
            --glass-3: rgba(255,255,255,0.08);
            --glass-strong: rgba(255,255,255,0.12);

            /* Borders */
            --bd-1: rgba(255,255,255,0.06);
            --bd-2: rgba(255,255,255,0.10);
            --bd-3: rgba(255,255,255,0.16);
            --bd-cyan: rgba(34,211,238,0.25);
            --bd-gold: rgba(245,158,11,0.30);

            /* Text */
            --text-hi: #F8FAFC;
            --text: #E2E8F0;
            --text-mid: #94A3B8;
            --text-low: #64748B;
            --text-faint: #475569;

            /* Status */
            --success: #10B981;
            --success-glow: rgba(16,185,129,0.35);
            --danger: #EF4444;
            --warning: #F59E0B;

            /* Legacy aliases (BACKWARD COMPAT untuk JS inline style yang sudah ada) */
            --blue-50: rgba(34,211,238,0.08);
            --blue-100: rgba(34,211,238,0.12);
            --blue-200: rgba(34,211,238,0.20);
            --blue-300: var(--cyan-300);
            --blue-400: var(--cyan-400);
            --blue-500: var(--royal-500);
            --blue-600: var(--royal-600);
            --blue-700: var(--royal-700);
            --blue-800: #1E40AF;
            --white: #FFFFFF;
            --gray-50: var(--ocean-850);
            --gray-100: rgba(255,255,255,0.05);
            --gray-200: rgba(255,255,255,0.08);
            --gray-300: rgba(255,255,255,0.14);
            --gray-400: var(--text-mid);
            --gray-500: var(--text-low);
            --gray-600: var(--text-faint);
            --gray-700: #334155;
            --gray-800: var(--text-hi);
            --gray-900: var(--text-hi);
            --red-500: var(--danger);
            --green-500: var(--success);
            --green-600: #059669;
            --dark-bg: var(--ocean-900);
            --dark-surface: var(--ocean-800);

            /* Shadows */
            --shadow-glow-cyan: 0 0 0 1px var(--bd-cyan), 0 20px 50px -20px rgba(34,211,238,0.35);
            --shadow-glow-gold: 0 0 0 1px var(--bd-gold), 0 20px 50px -20px rgba(245,158,11,0.35);
            --shadow-card: 0 1px 0 rgba(255,255,255,0.04) inset, 0 30px 60px -30px rgba(0,0,0,0.6), 0 18px 36px -24px rgba(6,182,212,0.10);
            --shadow-press: 0 1px 0 rgba(255,255,255,0.04) inset, 0 8px 20px -12px rgba(0,0,0,0.7);
        }

        html, body { height: 100%; }
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background: var(--ocean-900);
            color: var(--text);
            min-height: 100vh;
            overflow-x: hidden;
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
            letter-spacing: -0.01em;
        }

        /* ====================================================
           ATMOSPHERIC BACKGROUND — Static & Lightweight
           ==================================================== */
        .ocean-bg {
            position: fixed; inset: 0; z-index: 0; overflow: hidden; pointer-events: none;
            background:
                radial-gradient(ellipse 70% 50% at 50% 0%, rgba(37,99,235,0.14) 0%, transparent 55%),
                radial-gradient(ellipse 50% 50% at 100% 100%, rgba(6,182,212,0.08) 0%, transparent 60%),
                radial-gradient(ellipse 40% 40% at 0% 70%, rgba(29,78,216,0.08) 0%, transparent 60%),
                linear-gradient(180deg, var(--ocean-950) 0%, var(--ocean-900) 45%, var(--ocean-850) 100%);
        }

        /* Floating bubbles — ringan (6 bubble saja, GPU-accelerated) */
        .bubbles { position: fixed; inset: 0; z-index: 1; pointer-events: none; overflow: hidden; }
        .bubbles span {
            position: absolute;
            display: block;
            border-radius: 50%;
            background: radial-gradient(circle at 30% 30%, rgba(255,255,255,0.55), rgba(34,211,238,0.20) 60%, transparent 70%);
            box-shadow: 0 0 8px rgba(34,211,238,0.20);
            bottom: -20px;
            will-change: transform, opacity;
            animation: bubbleRise linear infinite;
            opacity: 0;
        }
        .bubbles span:nth-child(1) { left: 10%; width: 8px;  height: 8px;  animation-duration: 22s; animation-delay: 0s;  }
        .bubbles span:nth-child(2) { left: 25%; width: 5px;  height: 5px;  animation-duration: 28s; animation-delay: 6s;  }
        .bubbles span:nth-child(3) { left: 42%; width: 10px; height: 10px; animation-duration: 24s; animation-delay: 3s;  }
        .bubbles span:nth-child(4) { left: 60%; width: 6px;  height: 6px;  animation-duration: 26s; animation-delay: 9s;  }
        .bubbles span:nth-child(5) { left: 75%; width: 9px;  height: 9px;  animation-duration: 21s; animation-delay: 2s;  }
        .bubbles span:nth-child(6) { left: 90%; width: 5px;  height: 5px;  animation-duration: 27s; animation-delay: 11s; }
        @keyframes bubbleRise {
            0%   { transform: translate3d(0, 0, 0) scale(0.9); opacity: 0; }
            10%  { opacity: 0.55; }
            90%  { opacity: 0.25; }
            100% { transform: translate3d(15px, -110vh, 0) scale(0.85); opacity: 0; }
        }

        /* ====================================================
           APP SHELL
           ==================================================== */
        .app-shell { position: relative; z-index: 10; min-height: 100vh; display: flex; flex-direction: column; 
        }
        /* ====================================================
        USER SIDEBAR LAYOUT
        ==================================================== */
        .user-shell{
            position:relative;
            min-height:100vh;
            display:grid;
            grid-template-columns:240px 1fr;
        }

        .user-sidebar{
            position:sticky;
            top:0;
            height:100vh;
            background:rgba(11,18,32,.92);
            backdrop-filter:blur(18px);
            -webkit-backdrop-filter:blur(18px);
            border-right:1px solid var(--bd-1);
            display:flex;
            flex-direction:column;
            z-index:140;
        }

        .user-sidebar-brand{
            padding:18px;
            border-bottom:1px solid var(--bd-1);
            display:flex;
            align-items:center;
            gap:12px;
        }

        .user-sidebar-brand .brand-mark{
            width:40px;
            height:40px;
            border-radius:12px;
        }

        .user-sidebar-brand h1{
            font-family:'Fraunces',serif;
            font-size:16px;
            font-weight:600;
            color:var(--text-hi);
            line-height:1.05;
        }

        .user-sidebar-brand p{
            font-size:9px;
            color:var(--cyan-300);
            text-transform:uppercase;
            letter-spacing:.12em;
            font-weight:800;
            margin-top:3px;
        }

        .user-sidebar-nav{
            flex:1;
            overflow-y:auto;
            padding:14px 12px;
            display:flex;
            flex-direction:column;
            gap:5px;
        }

        .user-sidebar-item{
            display:flex;
            align-items:center;
            gap:11px;
            padding:11px 12px;
            border-radius:12px;
            border:1px solid transparent;
            color:var(--text-mid);
            background:transparent;
            font-family:inherit;
            font-size:13px;
            font-weight:700;
            cursor:pointer;
            text-align:left;
            transition:all .2s;
        }

        .user-sidebar-item i{
            width:18px;
            text-align:center;
            color:var(--text-low);
        }

        .user-sidebar-item:hover{
            background:var(--glass-2);
            color:var(--text-hi);
        }

        .user-sidebar-item.active{
            background:linear-gradient(135deg, rgba(34,211,238,.18), rgba(37,99,235,.12));
            border-color:var(--bd-cyan);
            color:var(--text-hi);
        }

        .user-sidebar-item.active i{
            color:var(--cyan-300);
        }

        .user-sidebar-foot{
            padding:14px;
            border-top:1px solid var(--bd-1);
        }

        .user-main{
            min-width:0;
            display:flex;
            flex-direction:column;
            width:100%;
            max-width:1500px;
            margin:0 auto;
            padding:28px 32px;
        }

        .user-page-section{
            display:none;
            animation:cardEntry .35s cubic-bezier(.16,1,.3,1) both;
        }

        .user-page-section.active{
            display:block;
        }

        .user-mobile-toggle{
            display:none;
            width:38px;
            height:38px;
            border-radius:11px;
            background:var(--glass-2);
            border:1px solid var(--bd-2);
            color:var(--text-hi);
            cursor:pointer;
        }

        .user-mobile-topbar{
            display:none;
            align-items:center;
            justify-content:space-between;
            gap:12px;
            margin-bottom:18px;
            padding:12px 14px;
            border:1px solid var(--bd-1);
            border-radius:16px;
            background:rgba(11,18,32,.92);
            backdrop-filter:blur(18px);
            -webkit-backdrop-filter:blur(18px);
            box-shadow:0 12px 30px -22px rgba(0,0,0,.85);
        }

        .user-mobile-topbar-title{
            min-width:0;
        }

        .user-mobile-topbar-title h2{
            font-size:15px;
            font-weight:900;
            color:var(--text-hi);
            line-height:1.1;
        }

        .user-mobile-topbar-title p{
            font-size:10px;
            color:var(--cyan-300);
            font-weight:800;
            text-transform:uppercase;
            letter-spacing:.12em;
            margin-top:3px;
        }

        @media(max-width:900px){
            .user-main{
                padding:86px 16px 18px;
            }

            .user-mobile-topbar{
                display:flex;
                position:fixed;
                top:0;
                left:0;
                right:0;
                z-index:160;
                height:72px;
                margin:0;
                padding:14px 18px;
                border-radius:0 0 18px 18px;
                border-top:0;
                border-left:0;
                border-right:0;
                background:rgba(11,18,32,.96);
                backdrop-filter:blur(18px);
                -webkit-backdrop-filter:blur(18px);
                box-shadow:0 14px 34px -22px rgba(0,0,0,.9);
            }

            .user-mobile-toggle{
                margin-left:4px;
            }

            .user-mobile-topbar .avatar{
                margin-right:4px;
            }

            .user-sidebar{
                width:260px;
                max-width:82vw;
                padding-top:72px;
            }
        }
        .user-sidebar-overlay{
            position:fixed;
            inset:0;
            background:rgba(2,6,14,.62);
            backdrop-filter:blur(4px);
            -webkit-backdrop-filter:blur(4px);
            z-index:130;
            opacity:0;
            pointer-events:none;
            transition:opacity .25s ease;
        }

        body.user-sidebar-open .user-sidebar-overlay{
            opacity:1;
            pointer-events:all;
        }

        @media(max-width:900px){
            .user-shell{
                display:block;
            }

            .user-main{
                padding:92px 16px 18px;
                max-width:none;
            }

            .user-sidebar{
                position:fixed;
                left:0;
                top:0;
                transform:translateX(-102%);
                transition:transform .25s;
            }

            body.user-sidebar-open .user-sidebar{
                transform:translateX(0);
            }

            .user-mobile-toggle{
                display:grid;
                place-items:center;
            }
        }
        /* ====================================================
           TOP NAVIGATION
           ==================================================== */
        .topnav {
            display: flex; align-items: center; justify-content: space-between;
            padding: 18px 32px;
            background: rgba(11,18,32,0.72);
            backdrop-filter: blur(14px);
            -webkit-backdrop-filter: blur(14px);
            border-bottom: 1px solid var(--bd-1);
            position: sticky; top: 0; z-index: 100;
            animation: navIn 0.5s cubic-bezier(0.16,1,0.3,1) both;
        }
        
        @keyframes navIn { from { opacity: 0; transform: translateY(-8px); } to { opacity: 1; transform: translateY(0); } 
        }

        .brand { display: flex; align-items: center; gap: 14px; min-width: 0; }
        .brand-mark {
            width: 44px; height: 44px; border-radius: 14px;
            display: grid; place-items: center;
            background:
                radial-gradient(circle at 30% 30%, rgba(34,211,238,0.5), transparent 60%),
                linear-gradient(135deg, var(--royal-600) 0%, var(--cyan-500) 100%);
            box-shadow: 0 6px 18px -6px rgba(6,182,212,0.55), inset 0 1px 0 rgba(255,255,255,0.25);
            flex-shrink: 0;
        }
        .brand-mark svg { width: 24px; height: 24px; color: white; }

        .brand-text h1 {
            font-family: 'Fraunces', serif;
            font-weight: 600; font-size: 19px; letter-spacing: -0.02em;
            color: var(--text-hi); line-height: 1.05;
        }
        .brand-text h1 em { font-style: italic; font-weight: 400; color: var(--cyan-400); }
        .brand-text p { font-size: 11px; color: var(--text-mid); margin-top: 2px; letter-spacing: 0.04em; text-transform: uppercase; font-weight: 600; }

        .nav-center { display: flex; align-items: center; gap: 10px; }
        .nav-pill {
            display: inline-flex; align-items: center; gap: 8px;
            padding: 7px 14px;
            border: 1px solid var(--bd-2);
            border-radius: 999px;
            background: var(--glass-2);
            font-size: 11.5px; font-weight: 600;
            color: var(--text);
            letter-spacing: 0.02em;
        }
        .nav-pill .live-dot {
            width: 7px; height: 7px; border-radius: 50%;
            background: var(--success);
            box-shadow: 0 0 8px var(--success-glow);
            animation: livePulse 2.4s ease-in-out infinite;
        }
        @keyframes livePulse { 0%, 100% { opacity: 1; } 50% { opacity: 0.55; } }

        .nav-user { display: flex; align-items: center; gap: 14px; }
        .user-card { display: flex; align-items: center; gap: 12px; padding: 6px 10px 6px 6px; border: 1px solid var(--bd-2); border-radius: 999px; background: var(--glass-2); }
        .avatar {
            width: 36px; height: 36px; border-radius: 50%;
            display: grid; place-items: center;
            background: linear-gradient(135deg, var(--gold-500), var(--gold-700));
            color: white; font-weight: 800; font-size: 14px;
            box-shadow: inset 0 1px 0 rgba(255,255,255,0.3), 0 4px 10px -2px rgba(245,158,11,0.4);
            letter-spacing: 0;
        }
        .user-info { text-align: left; line-height: 1.1; padding-right: 4px; }
        .user-info h4 { font-size: 13px; font-weight: 700; color: var(--text-hi); }
        .user-info span { font-size: 10.5px; color: var(--text-mid); letter-spacing: 0.04em; text-transform: uppercase; font-weight: 600; }

        .btn-logout {
            display: inline-flex; align-items: center; gap: 7px;
            padding: 9px 14px;
            background: var(--glass-2);
            border: 1px solid var(--bd-2);
            color: var(--text-mid);
            border-radius: 12px;
            font-size: 12px; font-weight: 700; letter-spacing: 0.02em;
            cursor: pointer;
            transition: all 0.2s;
            text-decoration: none;
            font-family: inherit;
        }
        .btn-logout:hover { background: rgba(239,68,68,0.12); color: #fca5a5; border-color: rgba(239,68,68,0.35); 
        }
        .nav-actions{display:flex;align-items:center;gap:7px;flex-shrink:0;}

        /* ====================================================
           MAIN CONTENT
           ==================================================== */
        .main-wrap { flex: 1; padding: 32px; max-width: 1480px; margin: 0 auto; width: 100%; }

        /* HERO */
        .hero {
            display: grid;
            grid-template-columns: 1.2fr 2fr;
            gap: 24px;
            margin-bottom: 28px;
            animation: heroIn 0.8s cubic-bezier(0.16,1,0.3,1) both;
        }
        @keyframes heroIn { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }

        .hero-welcome {
            position: relative;
            padding: 28px 28px;
            border-radius: 24px;
            background: linear-gradient(135deg, rgba(37,99,235,0.20) 0%, rgba(6,182,212,0.12) 100%);
            border: 1px solid var(--bd-cyan);
            overflow: hidden;
        }
        .hero-welcome::before {
            content: ''; position: absolute; right: -40px; top: -40px;
            width: 180px; height: 180px;
            background: radial-gradient(circle, rgba(34,211,238,0.28) 0%, transparent 70%);
        }
        .hero-welcome::after {
            content: ''; position: absolute; right: 18px; bottom: -10px;
            width: 110px; height: 110px;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%2367E8F9' stroke-width='0.5' opacity='0.35'%3E%3Cpath d='M16.5 8c-1.4 0-2.7.3-3.9.9-1.7-2.4-4.4-3.9-7.6-3.9-.6 0-1.1.1-1.6.2.4 1 .6 2.1.6 3.3 0 1.1-.2 2.2-.6 3.1-.4 1.1-.6 2.2-.6 3.4 0 1.2.2 2.3.6 3.4.9-.6 1.9-.9 3-.9 3.2 0 5.9-1.5 7.6-3.9 1.2.6 2.5.9 3.9.9 4.1 0 7.5-3.4 7.5-7.5S20.6 8 16.5 8zm-.5 9c-.6 0-1-.4-1-1s.4-1 1-1 1 .4 1 1-.4 1-1 1z'/%3E%3C/svg%3E");
            background-size: contain;
            background-repeat: no-repeat;
            pointer-events: none;
        }
        .hero-eyebrow {
            display: inline-flex; align-items: center; gap: 8px;
            font-size: 10.5px; font-weight: 700; letter-spacing: 0.15em; text-transform: uppercase;
            color: var(--cyan-300);
            padding: 5px 12px;
            background: rgba(34,211,238,0.10);
            border: 1px solid rgba(34,211,238,0.25);
            border-radius: 999px;
            position: relative; z-index: 1;
        }
        .hero-h2 {
            font-family: 'Fraunces', serif;
            font-weight: 500;
            font-size: 38px; line-height: 1.05;
            color: var(--text-hi);
            margin-top: 14px;
            letter-spacing: -0.025em;
            position: relative; z-index: 1;
        }
        .hero-h2 em { font-style: italic; color: var(--cyan-300); font-weight: 400; }
        .hero-sub {
            margin-top: 10px;
            font-size: 13.5px; line-height: 1.6;
            color: var(--text-mid); max-width: 95%;
            position: relative; z-index: 1;
        }

        /* Stats row */
        .stat-row { display: grid; grid-template-columns: repeat(4, 1fr); gap: 14px; }
        .stat-card {
            position: relative;
            padding: 18px 18px;
            border-radius: 20px;
            background: var(--glass-2);
            border: 1px solid var(--bd-2);
            overflow: hidden;
            transition: transform 0.25s ease, border-color 0.25s ease, background 0.25s ease;
        }
        .stat-card::before {
            content: ''; position: absolute; left: 0; top: 0; bottom: 0; width: 3px;
            background: linear-gradient(180deg, var(--cyan-400), var(--royal-500));
            opacity: 0.8;
        }
        .stat-card:hover { transform: translateY(-3px); border-color: var(--bd-3); background: var(--glass-3); }
        .stat-card.is-gold::before { background: linear-gradient(180deg, var(--gold-400), var(--gold-600)); }
        .stat-card.is-success::before { background: linear-gradient(180deg, #34D399, var(--success)); }
        .stat-icon {
            width: 34px; height: 34px; border-radius: 10px;
            display: grid; place-items: center;
            background: rgba(34,211,238,0.10);
            color: var(--cyan-400);
            font-size: 14px;
            margin-bottom: 14px;
            border: 1px solid rgba(34,211,238,0.20);
        }
        .stat-card.is-gold .stat-icon { background: rgba(245,158,11,0.10); color: var(--gold-400); border-color: rgba(245,158,11,0.25); }
        .stat-card.is-success .stat-icon { background: rgba(16,185,129,0.10); color: #34D399; border-color: rgba(16,185,129,0.25); }

        .stat-label { font-size: 10.5px; font-weight: 700; color: var(--text-mid); letter-spacing: 0.12em; text-transform: uppercase; }
        .stat-value {
            font-family: 'Fraunces', serif;
            font-weight: 500;
            font-size: 34px; line-height: 1;
            color: var(--text-hi);
            margin-top: 8px;
            letter-spacing: -0.02em;
            display: flex; align-items: baseline; gap: 6px;
        }
        .stat-value .stat-sub { font-family: 'Plus Jakarta Sans', sans-serif; font-size: 13px; color: var(--text-low); font-weight: 600; }
        .stat-meta { font-size: 11px; color: var(--text-low); margin-top: 8px; font-weight: 500; }
        .stat-meta i { color: var(--cyan-400); font-size: 9px; margin-right: 4px; }

        /* WORKFLOW STEPPER */
        .stepper {
            display: flex; align-items: center; gap: 0;
            padding: 12px 20px;
            background: rgba(11,18,32,0.55);
            border: 1px solid var(--bd-1);
            border-radius: 18px;
            margin-bottom: 28px;
            overflow-x: auto;
            backdrop-filter: blur(12px);
            animation: heroIn 0.9s 0.1s cubic-bezier(0.16,1,0.3,1) both;
        }
        .stepper-item {
            display: flex; align-items: center; gap: 10px;
            flex: 1; min-width: 140px;
            position: relative;
        }
        .step-num {
            width: 28px; height: 28px; border-radius: 50%;
            display: grid; place-items: center;
            font-size: 12px; font-weight: 800;
            background: var(--glass-3);
            color: var(--text-mid);
            border: 1px solid var(--bd-2);
            flex-shrink: 0;
            transition: all 0.3s;
        }
        .stepper-item.is-done .step-num {
            background: linear-gradient(135deg, var(--success), #059669);
            color: white; border-color: transparent;
            box-shadow: 0 0 0 4px rgba(16,185,129,0.10);
        }
        .stepper-item.is-active .step-num {
            background: linear-gradient(135deg, var(--cyan-500), var(--royal-600));
            color: white; border-color: transparent;
            box-shadow: 0 0 0 4px rgba(34,211,238,0.15), 0 0 20px rgba(34,211,238,0.3);
        }
        .step-label { font-size: 12.5px; font-weight: 700; color: var(--text-mid); white-space: nowrap; }
        .stepper-item.is-done .step-label, .stepper-item.is-active .step-label { color: var(--text-hi); }
        .step-arrow { flex: 1; height: 1px; background: var(--bd-2); margin: 0 12px; min-width: 16px; position: relative; }
        .step-arrow::after { content: '>'; position: absolute; right: -2px; top: -7px; color: var(--text-faint); font-family: serif; font-size: 12px; }

        /* DASHBOARD GRID */
        .dash-grid { display: grid; grid-template-columns: minmax(0, 5fr) minmax(0, 7fr); gap: 24px; }
        .col-stack { display: flex; flex-direction: column; gap: 24px; min-width: 0; }

        /* ====================================================
           PREMIUM GLASS CARD BASE
           ==================================================== */
        .glass-card {
            background: linear-gradient(180deg, rgba(255,255,255,0.04) 0%, rgba(255,255,255,0.02) 100%);
            border: 1px solid var(--bd-1);
            border-radius: 24px;
            position: relative;
            overflow: hidden;
            box-shadow: var(--shadow-card);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            animation: cardEntry 0.6s 0.15s cubic-bezier(0.16,1,0.3,1) both;
        }
        .glass-card::before {
            content: ''; position: absolute; inset: 0;
            border-radius: inherit;
            background: linear-gradient(180deg, rgba(255,255,255,0.05) 0%, transparent 30%);
            pointer-events: none;
        }
        @keyframes cardEntry { from { opacity: 0; transform: translateY(16px); } to { opacity: 1; transform: translateY(0); } }
        @keyframes textFadeIn { from { opacity: 0; transform: translateY(6px); } to { opacity: 1; transform: translateY(0); } }

        .card-header {
            padding: 22px 26px 0; display: flex; justify-content: space-between; align-items: flex-start; gap: 16px;
            position: relative;
        }
        .card-title { font-family: 'Plus Jakarta Sans', sans-serif; font-size: 16px; font-weight: 800; color: var(--text-hi); letter-spacing: -0.01em; display: flex; align-items: center; gap: 10px; }
        .card-title .title-icon {
            width: 32px; height: 32px; border-radius: 10px;
            display: grid; place-items: center;
            background: rgba(34,211,238,0.10);
            border: 1px solid rgba(34,211,238,0.20);
            color: var(--cyan-400); font-size: 14px;
        }
        .card-subtitle { font-size: 11.5px; color: var(--text-mid); margin-top: 6px; font-weight: 500; max-width: 90%; line-height: 1.5; }
        .card-body { padding: 22px 26px 26px; position: relative; }

        /* ====================================================
           FORM
           ==================================================== */
        .form-group { display: flex; flex-direction: column; margin-bottom: 16px; animation: textFadeIn 0.6s 0.4s both; }
        .form-label {
            font-size: 10.5px; font-weight: 700; color: var(--text-mid); margin-bottom: 7px;
            letter-spacing: 0.12em; text-transform: uppercase;
        }
        .input-wrapper { position: relative; }
        .input-wrapper i.input-icon {
            position: absolute; left: 14px; top: 50%; transform: translateY(-50%);
            font-size: 13px; color: var(--text-low); pointer-events: none; z-index: 1;
            transition: color 0.3s;
        }
        .form-input, .form-select {
            width: 100%;
            padding: 12px 14px 12px 38px;
            border: 1px solid var(--bd-2);
            border-radius: 12px;
            background: var(--glass-2);
            font-family: inherit; font-size: 13.5px;
            color: var(--text-hi);
            outline: none;
            transition: all 0.25s ease;
            appearance: none;
        }
        .form-select {
            cursor: pointer;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' fill='%2394a3b8' viewBox='0 0 16 16'%3E%3Cpath d='M7.247 11.14 2.451 5.658C1.885 5.013 2.345 4 3.204 4h9.592a1 1 0 0 1 .753 1.659l-4.796 5.48a1 1 0 0 1-1.506 0z'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 14px center;
        }
        /* FIX: Native <option> di browser tidak meng-inherit warna dari <select>.
           Style eksplisit ini wajib agar list dropdown TERBACA di tema gelap. */
        .form-select option,
        .fish-filter option {
            background-color: #111E36;
            color: #F8FAFC;
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-size: 13px;
            font-weight: 500;
            padding: 10px 12px;
        }
        .form-select option:disabled,
        .fish-filter option:disabled {
            color: #64748B;
        }
        .form-select option:checked,
        .form-select option:hover,
        .fish-filter option:checked,
        .fish-filter option:hover {
            background-color: #1F3358;
            color: #67E8F9;
        }
        .form-input::placeholder { color: var(--text-faint); }
        .form-input:focus, .form-select:focus {
            border-color: var(--cyan-400);
            background: var(--glass-3);
            box-shadow: 0 0 0 4px rgba(34,211,238,0.08);
        }
        .form-input:focus + .input-icon, .input-wrapper:focus-within i.input-icon { color: var(--cyan-400); }
        .form-input:read-only {
            background: rgba(255,255,255,0.02);
            color: var(--text-mid);
            cursor: not-allowed;
        }

        /* ====================================================
        CUSTOM COMBOBOX (Kota / Team dropdown)
        Tampilan konsisten dengan .form-select
        ==================================================== */
        .combo-wrapper { position: relative; }
        .combo-wrapper .form-input {
            padding-right: 40px; /* ruang untuk chevron */
            cursor: text;
        }
        .combo-chevron {
            position: absolute;
            right: 8px; top: 50%; transform: translateY(-50%);
            width: 28px; height: 28px;
            border-radius: 8px;
            border: none;
            background: transparent;
            color: var(--text-mid);
            cursor: pointer;
            display: grid; place-items: center;
            transition: transform 0.25s ease, background 0.2s, color 0.2s;
            z-index: 2;
            font-size: 11px;
            font-family: inherit;
        }
        .combo-chevron:hover { background: var(--glass-3); color: var(--cyan-300); }
        .combo-wrapper.open .combo-chevron { transform: translateY(-50%) rotate(180deg); color: var(--cyan-400); }

        .combo-panel {
            position: absolute;
            top: calc(100% + 6px);
            left: 0; right: 0;
            background: #111E36;
            border: 1px solid var(--bd-3);
            border-radius: 12px;
            max-height: 240px;
            overflow-y: auto;
            z-index: 50;
            box-shadow: 0 18px 38px -10px rgba(0,0,0,0.6), 0 0 0 1px rgba(255,255,255,0.02) inset;
            padding: 5px;
            opacity: 0;
            transform: translateY(-4px);
            pointer-events: none;
            transition: opacity 0.18s ease, transform 0.18s ease;
        }
        .combo-wrapper.open .combo-panel {
            opacity: 1;
            transform: translateY(0);
            pointer-events: all;
        }
        .combo-panel::-webkit-scrollbar { width: 6px; }
        .combo-panel::-webkit-scrollbar-track { background: transparent; }
        .combo-panel::-webkit-scrollbar-thumb { background: var(--glass-strong); border-radius: 10px; }

        .combo-option {
            padding: 10px 12px;
            border-radius: 8px;
            color: #F8FAFC;
            font-size: 13px;
            font-weight: 500;
            cursor: pointer;
            transition: background 0.15s, color 0.15s;
            display: flex; align-items: center; gap: 8px;
            user-select: none;
        }
        .combo-option i.opt-icon { color: var(--text-low); font-size: 11px; }
        .combo-option:hover,
        .combo-option.is-active {
            background: #1F3358;
            color: #67E8F9;
        }
        .combo-option:hover i.opt-icon,
        .combo-option.is-active i.opt-icon { color: var(--cyan-400); }

        .combo-option.empty {
            color: var(--text-low);
            cursor: default;
            font-style: italic;
            text-align: center;
            padding: 14px 12px;
            font-size: 12px;
        }
        .combo-option.empty:hover { background: transparent; color: var(--text-low); }

        .toggle-group {
            display: flex;
            background: var(--glass-2);
            border-radius: 14px;
            padding: 4px;
            border: 1px solid var(--bd-2);
        }
        .toggle-option { flex: 1; text-align: center; }
        .toggle-option input { display: none; }
        .toggle-option label {
            display: block;
            padding: 10px 8px;
            border-radius: 11px;
            font-size: 12.5px; font-weight: 700;
            color: var(--text-mid);
            cursor: pointer;
            transition: all 0.3s ease;
            letter-spacing: 0.01em;
        }
        .toggle-option input:checked + label {
            background: linear-gradient(135deg, var(--royal-600) 0%, var(--cyan-500) 100%);
            color: white;
            box-shadow: 0 4px 14px -4px rgba(6,182,212,0.5), inset 0 1px 0 rgba(255,255,255,0.2);
        }

        /* BUTTONS */
        .submit-btn {
            width: 100%;
            padding: 13px 18px;
            border: none;
            border-radius: 14px;
            background: linear-gradient(135deg, var(--royal-600) 0%, var(--cyan-500) 100%);
            color: white;
            font-family: inherit;
            font-size: 13.5px; font-weight: 800;
            letter-spacing: 0.04em;
            cursor: pointer;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
            box-shadow: 0 6px 16px -6px rgba(6,182,212,0.5), inset 0 1px 0 rgba(255,255,255,0.18);
            margin-top: 8px;
        }
        .submit-btn:hover { transform: translateY(-2px); box-shadow: 0 10px 24px -8px rgba(6,182,212,0.6), inset 0 1px 0 rgba(255,255,255,0.18); }
        .submit-btn:active { transform: translateY(0); }
        .submit-btn:disabled { opacity: 0.55; cursor: not-allowed; transform: none !important; }

        .btn-green {
            background: linear-gradient(135deg, var(--success) 0%, #059669 100%);
            box-shadow: 0 8px 20px -8px rgba(16,185,129,0.5), inset 0 1px 0 rgba(255,255,255,0.18);
        }
        .btn-green:hover { box-shadow: 0 14px 30px -10px rgba(16,185,129,0.6), inset 0 1px 0 rgba(255,255,255,0.18); }

        .input-error-msg { font-size: 11.5px; color: #fca5a5; margin-top: 6px; font-weight: 600; display: none; }

        /* ====================================================
           LOTTERY MACHINE — LUXURY DIGITAL DRAW
           ==================================================== */
        .machine-card { background: linear-gradient(180deg, #050B17 0%, #0A1426 100%); border: 1px solid var(--bd-2); }
        .machine-card::before {
            background:
                radial-gradient(ellipse at 50% 0%, rgba(34,211,238,0.18) 0%, transparent 60%),
                linear-gradient(180deg, rgba(255,255,255,0.04) 0%, transparent 30%);
        }
        .machine-card .card-header { border-bottom: 1px solid var(--bd-1); padding-bottom: 18px; }
        .machine-card .card-title .title-icon { background: rgba(34,211,238,0.15); border-color: rgba(34,211,238,0.30); color: var(--cyan-300); }

        .status-badge {
            font-size: 10px; font-weight: 700; letter-spacing: 0.14em;
            background: var(--glass-3);
            color: var(--text-mid);
            padding: 6px 12px;
            border-radius: 999px;
            white-space: nowrap;
            border: 1px solid var(--bd-2);
            display: inline-flex; align-items: center; gap: 6px;
        }
        .status-badge.success {
            background: rgba(16,185,129,0.12);
            color: #6EE7B7;
            border-color: rgba(16,185,129,0.30);
        }
        .status-badge::before {
            content: ''; width: 6px; height: 6px; border-radius: 50%;
            background: currentColor;
            box-shadow: 0 0 8px currentColor;
        }

        .machine-body { padding: 28px 26px; display: flex; flex-direction: column; align-items: center; }

        .lcd-screen {
            width: 100%;
            background:
                radial-gradient(ellipse at 50% 0%, rgba(34,211,238,0.12) 0%, transparent 60%),
                linear-gradient(180deg, #030712 0%, #0A1426 100%);
            border-radius: 20px;
            padding: 32px 28px;
            margin-bottom: 22px;
            border: 1px solid rgba(34,211,238,0.18);
            position: relative;
            overflow: hidden;
            text-align: center;
            box-shadow:
                inset 0 1px 0 rgba(255,255,255,0.06),
                inset 0 0 40px rgba(34,211,238,0.04),
                0 16px 32px -16px rgba(0,0,0,0.5);
        }
        .lcd-screen::before {
            content: '';
            position: absolute; inset: 0;
            background: repeating-linear-gradient(0deg, rgba(34,211,238,0.03) 0px, rgba(34,211,238,0.03) 1px, transparent 1px, transparent 4px);
            pointer-events: none;
            opacity: 0.5;
        }
        .lcd-label {
            font-family: 'JetBrains Mono', monospace;
            font-size: 10.5px; color: var(--cyan-300); font-weight: 600;
            letter-spacing: 0.4em;
            text-transform: uppercase;
            margin-bottom: 12px;
            opacity: 0.9;
            position: relative; z-index: 2;
        }
        .number-display {
            font-family: 'JetBrains Mono', monospace;
            font-size: 96px; font-weight: 800;
            color: var(--cyan-300);
            line-height: 1;
            text-shadow:
                0 0 20px rgba(34,211,238,0.6),
                0 0 40px rgba(34,211,238,0.3),
                0 0 80px rgba(34,211,238,0.15);
            transition: all 0.1s;
            font-variant-numeric: tabular-nums;
            letter-spacing: -0.04em;
            position: relative; z-index: 2;
        }
        .number-display.rolling {
            color: var(--cyan-400);
            animation: glitch 0.08s infinite;
        }
        .number-display.final {
            color: var(--gold-400);
            text-shadow:
                0 0 30px rgba(251,191,36,0.8),
                0 0 60px rgba(251,191,36,0.4),
                0 0 100px rgba(251,191,36,0.2);
            transform: scale(1.08);
            animation: finalPulse 0.6s ease-out;
        }
        @keyframes glitch { 0% { opacity: 0.85; filter: blur(0.3px); } 50% { opacity: 1; filter: blur(0); } 100% { opacity: 0.85; filter: blur(0.3px); } }
        @keyframes finalPulse { 0% { transform: scale(0.85); opacity: 0.5; } 60% { transform: scale(1.15); } 100% { transform: scale(1.08); opacity: 1; } }

        .lcd-info-text { font-family: 'JetBrains Mono', monospace; font-size: 11px; color: var(--text-low); margin-top: 12px; letter-spacing: 0.08em; position: relative; z-index: 2; }

        #resetBanner {
            display: none;
            width: 100%;
            background: linear-gradient(135deg, rgba(245,158,11,0.10), rgba(245,158,11,0.05));
            border: 1px solid rgba(245,158,11,0.25);
            border-radius: 14px;
            padding: 14px 16px;
            margin-bottom: 18px;
            align-items: center; gap: 12px;
        }
        #resetBannerText { font-size: 12px; color: var(--gold-300); line-height: 1.55; flex: 1; }
        #resetBanner .fa-triangle-exclamation { color: var(--gold-400); font-size: 18px; flex-shrink: 0; }

        /* ====================================================
           FISH LIST — PREMIUM CARDS
           ==================================================== */
        .fish-toolbar {
            display: flex; gap: 10px; align-items: center;
            padding: 0 26px 16px;
            flex-wrap: wrap;
        }
        .fish-search {
            flex: 1; min-width: 180px;
            position: relative;
        }
        .fish-search input {
            width: 100%;
            padding: 10px 14px 10px 36px;
            background: var(--glass-2);
            border: 1px solid var(--bd-2);
            border-radius: 12px;
            color: var(--text-hi);
            font-family: inherit;
            font-size: 12.5px;
            outline: none;
            transition: all 0.2s;
        }
        .fish-search input:focus { border-color: var(--cyan-400); background: var(--glass-3); }
        .fish-search input::placeholder { color: var(--text-faint); }
        .fish-search i { position: absolute; left: 12px; top: 50%; transform: translateY(-50%); color: var(--text-low); font-size: 12px; }

        .fish-filter {
            padding: 9px 14px 9px 14px;
            background: var(--glass-2);
            border: 1px solid var(--bd-2);
            border-radius: 12px;
            color: var(--text);
            font-family: inherit;
            font-size: 12px; font-weight: 600;
            cursor: pointer;
            appearance: none;
            padding-right: 30px;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='10' height='10' fill='%2394a3b8' viewBox='0 0 16 16'%3E%3Cpath d='M7.247 11.14 2.451 5.658C1.885 5.013 2.345 4 3.204 4h9.592a1 1 0 0 1 .753 1.659l-4.796 5.48a1 1 0 0 1-1.506 0z'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 12px center;
            outline: none;
        }
        .fish-filter:hover { border-color: var(--bd-3); background-color: var(--glass-3); }

        .ikan-list-wrapper {
            width: 100%;
            max-height: 480px;
            overflow-y: auto;
            padding: 4px 26px 26px;
            scroll-behavior: smooth;
        }
        .ikan-list-wrapper::-webkit-scrollbar { width: 6px; }
        .ikan-list-wrapper::-webkit-scrollbar-track { background: transparent; }
        .ikan-list-wrapper::-webkit-scrollbar-thumb { background: var(--glass-strong); border-radius: 10px; }
        .ikan-list-wrapper::-webkit-scrollbar-thumb:hover { background: var(--cyan-500); }

        .ikan-list {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
        }

        .ikan-item {
            position: relative;
            background: linear-gradient(135deg, rgba(255,255,255,0.04) 0%, rgba(255,255,255,0.015) 100%);
            border: 1px solid var(--bd-2);
            border-radius: 16px;
            padding: 14px 16px;
            display: flex; justify-content: space-between; align-items: center; gap: 10px;
            transition: all 0.3s cubic-bezier(0.16,1,0.3,1);
            overflow: hidden;
            min-height: 70px;
        }
        .ikan-item::before {
            content: ''; position: absolute; left: 0; top: 0; bottom: 0; width: 2px;
            background: linear-gradient(180deg, var(--cyan-400), var(--royal-500));
            opacity: 0;
            transition: opacity 0.3s;
        }
        .ikan-item:hover {
            background: linear-gradient(135deg, rgba(34,211,238,0.06) 0%, rgba(255,255,255,0.02) 100%);
            border-color: rgba(34,211,238,0.20);
            transform: translateY(-2px);
            box-shadow: 0 10px 25px -10px rgba(6,182,212,0.20);
        }
        .ikan-item:hover::before { opacity: 1; }

        .ikan-item-info { flex: 1; min-width: 0; }
        .ikan-item-info h4 {
            font-size: 13px; font-weight: 700; color: var(--text-hi);
            letter-spacing: -0.005em;
            display: flex; align-items: center; gap: 6px; flex-wrap: wrap;
        }
        .ikan-item-info h4 .fa-fish {
            color: var(--cyan-400) !important;
            text-shadow: 0 0 8px rgba(34,211,238,0.4);
        }
        .ikan-item-info p {
            font-size: 10.5px;
            color: var(--text-mid);
            margin-top: 4px;
            font-weight: 600;
            letter-spacing: 0.08em;
            text-transform: uppercase;
        }

        .ikan-item-right { display: flex; align-items: center; gap: 8px; flex-shrink: 0; }
        .tank-num {
            font-family: 'JetBrains Mono', monospace;
            font-size: 18px; font-weight: 800;
            min-width: 36px; text-align: right;
            letter-spacing: -0.02em;
        }
        .tank-num.empty { color: var(--text-faint); }
        .tank-num.filled {
            color: var(--cyan-300);
            text-shadow: 0 0 12px rgba(34,211,238,0.5);
        }

        .btn-acak-kecil {
            background: linear-gradient(135deg, var(--royal-600) 0%, var(--cyan-500) 100%);
            color: white;
            border: none;
            padding: 7px 12px;
            border-radius: 10px;
            font-size: 10.5px; font-weight: 800;
            letter-spacing: 0.05em;
            cursor: pointer;
            transition: all 0.2s;
            display: inline-flex; align-items: center; gap: 5px;
            font-family: inherit;
            box-shadow: 0 4px 12px -4px rgba(6,182,212,0.5), inset 0 1px 0 rgba(255,255,255,0.18);
        }
        .btn-acak-kecil:hover { transform: translateY(-1px) scale(1.03); box-shadow: 0 8px 18px -6px rgba(6,182,212,0.65), inset 0 1px 0 rgba(255,255,255,0.18); }
        .btn-acak-kecil:disabled { background: var(--glass-strong); color: var(--text-low); cursor: not-allowed; transform: none; box-shadow: none; }

        /* Green success checkmark */
        .ikan-item-right > span > .fa-circle-check {
            color: var(--success) !important;
            font-size: 18px !important;
            filter: drop-shadow(0 0 8px var(--success-glow));
        }

        .ikan-empty-state {
            text-align: center;
            color: var(--text-low);
            font-size: 13px;
            padding: 40px 20px;
            width: 100%;
            grid-column: 1 / -1;
        }
        .ikan-empty-state .empty-icon {
            width: 64px; height: 64px;
            margin: 0 auto 14px;
            border-radius: 50%;
            background: var(--glass-2);
            border: 1px solid var(--bd-2);
            display: grid; place-items: center;
            color: var(--cyan-400);
            font-size: 24px;
        }

        /* ====================================================
           MVP CARD — GOLD ACCENT
           ==================================================== */
        .mvp-card {
            border: 1px solid rgba(245,158,11,0.25) !important;
            background: linear-gradient(180deg, rgba(245,158,11,0.06) 0%, rgba(245,158,11,0.02) 100%);
        }
        .mvp-card::before {
            background: linear-gradient(180deg, rgba(251,191,36,0.10) 0%, transparent 30%);
        }
        .mvp-card .card-title { color: var(--gold-300); }
        .mvp-card .card-title .title-icon {
            background: rgba(245,158,11,0.15);
            border-color: rgba(245,158,11,0.30);
            color: var(--gold-400);
            box-shadow: 0 0 20px -8px rgba(245,158,11,0.5);
        }

        .mvp-badge {
            font-family: 'JetBrains Mono', monospace;
            font-size: 11px; font-weight: 700;
            background: rgba(245,158,11,0.12);
            color: var(--gold-300);
            padding: 6px 12px;
            border-radius: 999px;
            letter-spacing: 0.08em;
            border: 1px solid rgba(245,158,11,0.30);
        }

        .mvp-progress-bar {
            height: 6px;
            background: var(--glass-2);
            border-radius: 999px;
            overflow: hidden;
            margin: 4px 0 14px;
            border: 1px solid var(--bd-1);
        }
        .mvp-progress-fill {
            height: 100%;
            background: linear-gradient(90deg, var(--gold-500), var(--gold-300));
            border-radius: 999px;
            box-shadow: 0 0 10px rgba(245,158,11,0.5);
            transition: width 0.5s cubic-bezier(0.16,1,0.3,1);
            width: 0%;
        }

        .btn-mvp-star {
            background: var(--glass-2);
            border: 1px solid var(--bd-2);
            color: var(--text-low);
            width: 32px; height: 32px;
            border-radius: 10px;
            cursor: pointer;
            transition: all 0.25s cubic-bezier(0.16,1,0.3,1);
            display: grid; place-items: center;
            font-size: 13px;
        }
        .btn-mvp-star:hover {
            border-color: var(--gold-500);
            color: var(--gold-400);
            background: rgba(245,158,11,0.10);
            transform: scale(1.08);
        }
        .btn-mvp-star.active {
            background: linear-gradient(135deg, var(--gold-500), var(--gold-600));
            border-color: var(--gold-400);
            color: white;
            box-shadow: 0 0 18px -4px rgba(245,158,11,0.7), inset 0 1px 0 rgba(255,255,255,0.25);
        }
        .btn-mvp-star:disabled { opacity: 0.35; cursor: not-allowed; transform: none; }

        .mvp-list-item {
            display: flex; justify-content: space-between; align-items: center;
            padding: 10px 14px;
            background: rgba(245,158,11,0.06);
            border: 1px solid rgba(245,158,11,0.18);
            border-radius: 12px;
            margin-bottom: 7px;
            font-size: 12.5px;
            color: var(--gold-300);
            font-weight: 600;
            transition: all 0.2s;
        }
        .mvp-list-item:hover { background: rgba(245,158,11,0.10); border-color: rgba(245,158,11,0.30); }
        .mvp-list-item .mvp-remove {
            background: rgba(239,68,68,0.10);
            border: 1px solid rgba(239,68,68,0.25);
            color: #fca5a5;
            cursor: pointer;
            font-size: 11px;
            padding: 5px 8px;
            border-radius: 8px;
            transition: all 0.2s;
        }
        .mvp-list-item .mvp-remove:hover { background: rgba(239,68,68,0.20); color: #ef4444; }
        .mvp-list-item.locked { opacity: 0.85; }
        .mvp-list-item.locked::after {
            content: '\f023'; font-family: 'Font Awesome 6 Free'; font-weight: 900;
            margin-left: 8px; color: var(--gold-500);
        }
        .mvp-locked-state{
            min-height:170px;
            display:flex;
            flex-direction:column;
            align-items:center;
            justify-content:center;
            text-align:center;
            color:var(--text-mid);
            gap:8px;
            padding:26px 16px;
        }

        .mvp-locked-state .lock-icon{
            width:56px;
            height:56px;
            border-radius:50%;
            display:flex;
            align-items:center;
            justify-content:center;
            background:rgba(255,255,255,.06);
            border:1px solid rgba(255,255,255,.10);
            color:var(--text-mid);
            font-size:22px;
            margin-bottom:8px;
        }

        .mvp-locked-state strong{
            color:var(--text-hi);
            font-size:14px;
            font-weight:900;
        }

        .mvp-locked-state span{
            color:var(--text-mid);
            font-size:12px;
            font-weight:600;
        }

        .btn-submit-mvp {
            width: 100%;
            padding: 13px;
            border: none;
            border-radius: 14px;
            background: linear-gradient(135deg, var(--gold-500), var(--gold-700));
            color: white;
            font-family: inherit;
            font-size: 13px; font-weight: 800;
            letter-spacing: 0.06em;
            cursor: pointer;
            margin-top: 12px;
            display: flex; align-items: center; justify-content: center; gap: 9px;
            transition: all 0.25s;
            box-shadow: 0 8px 22px -8px rgba(245,158,11,0.55), inset 0 1px 0 rgba(255,255,255,0.18);
        }
        .btn-submit-mvp:hover { transform: translateY(-2px); box-shadow: 0 14px 30px -10px rgba(245,158,11,0.65), inset 0 1px 0 rgba(255,255,255,0.18); }
        .btn-submit-mvp:disabled { background: var(--glass-strong); color: var(--text-low); cursor: not-allowed; transform: none; box-shadow: none; }

        /* ★ MVP GELOMBANG — grup gelombang & pemilih ikan cepat */
        .mvp-batch-group { border: 1px solid rgba(245,158,11,.25); border-radius: 14px; padding: 12px 14px; margin-bottom: 10px; background: rgba(245,158,11,.04); }
        .mvp-batch-group.is-locked { opacity: .92; }
        .mvp-batch-head { display: flex; align-items: center; justify-content: space-between; gap: 10px; margin-bottom: 8px; flex-wrap: wrap; }
        .mvp-batch-title { font-size: 11px; font-weight: 900; letter-spacing: .08em; text-transform: uppercase; color: var(--gold-300); display: flex; align-items: center; gap: 7px; }
        .mvp-batch-sub { font-size: 10px; color: var(--text-mid); font-weight: 700; }
        .mvp-picker { border: 1px dashed rgba(245,158,11,.35); border-radius: 14px; padding: 12px 14px; margin-top: 10px; background: rgba(255,255,255,.02); }
        .mvp-picker-head { display: flex; align-items: center; justify-content: space-between; gap: 10px; margin-bottom: 10px; flex-wrap: wrap; }
        .mvp-picker-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; max-height: 230px; overflow-y: auto; padding-right: 4px; }
        .mvp-picker-item { display: flex; justify-content: space-between; align-items: center; gap: 8px; background: linear-gradient(135deg, rgba(255,255,255,.04), rgba(255,255,255,.015)); border: 1px solid var(--bd-2); border-radius: 12px; padding: 9px 12px; min-height: 52px; transition: border-color .2s, background .2s; }
        .mvp-picker-item:hover { border-color: rgba(34,211,238,.25); background: rgba(34,211,238,.05); }
        /* ★ Filter di dalam pemilih cepat MVP / Team Champion */
        .picker-filter {
            display: flex; align-items: center; gap: 8px; flex-wrap: wrap;
            border-top: 1px dashed rgba(245,158,11,.25);
            padding: 10px 0 0;
            margin-bottom: 10px;
        }
        .picker-filter .fish-search { flex: 1; min-width: 150px; }
        .picker-filter .fish-search input { padding: 8px 12px 8px 32px; font-size: 11.5px; }
        .picker-filter .fish-search i { left: 10px; font-size: 11px; }
        .picker-filter .fish-filter { font-size: 11px; padding: 7px 26px 7px 10px; background-position: right 10px center; }
        .mvp-quota-note { display: none; align-items: flex-start; gap: 10px; margin-top: 10px; padding: 11px 13px; border-radius: 12px; background: rgba(245,158,11,.07); border: 1px solid rgba(245,158,11,.28); color: var(--gold-300); font-size: 11.5px; font-weight: 700; line-height: 1.55; }
        .mvp-picker-empty { text-align: center; color: var(--text-low); font-size: 12px; padding: 18px 10px; grid-column: 1 / -1; }

        /* ====================================================
           MODALS
           ==================================================== */
        .modal-overlay {
            position: fixed; inset: 0;
            background: rgba(2,6,14,0.88);
            z-index: 9999;
            display: flex; align-items: center; justify-content: center;
            opacity: 0; pointer-events: none;
            transition: opacity 0.2s ease;
            padding: 16px;
            contain: layout style paint;
        }
        .modal-overlay.show { opacity: 1; pointer-events: all; }
        /* Saat modal aktif, hentikan animasi bubble — hemat GPU */
        body:has(.modal-overlay.show) .bubbles span { animation-play-state: paused; }

        .modal-card {
            background: linear-gradient(180deg, var(--ocean-800) 0%, var(--ocean-900) 100%);
            border: 1px solid var(--bd-2);
            border-radius: 24px;
            padding: 36px 32px;
            text-align: center;
            max-width: 440px; width: 100%;
            box-shadow: 0 20px 40px -12px rgba(0,0,0,0.6), inset 0 1px 0 rgba(255,255,255,0.06);
            transform: translateY(12px);
            opacity: 0;
            transition: transform 0.25s ease, opacity 0.25s ease;
            position: relative;
            overflow: hidden;
        }
        .modal-overlay.show .modal-card { transform: translateY(0); opacity: 1; }

        .modal-icon {
            width: 72px; height: 72px;
            border-radius: 22px;
            display: grid; place-items: center;
            margin: 0 auto 20px;
            position: relative; z-index: 1;
        }
        .modal-icon i { font-size: 28px; color: white; }
        .modal-icon.blue {
            background: linear-gradient(135deg, var(--royal-600), var(--cyan-500));
            box-shadow: 0 12px 30px -8px rgba(6,182,212,0.55), inset 0 1px 0 rgba(255,255,255,0.25);
        }
        .modal-icon.green {
            background: linear-gradient(135deg, var(--success), #059669);
            box-shadow: 0 12px 30px -8px rgba(16,185,129,0.55), inset 0 1px 0 rgba(255,255,255,0.25);
        }
        .modal-title {
            font-family: 'Fraunces', serif;
            font-weight: 500;
            font-size: 24px;
            color: var(--text-hi);
            margin-bottom: 10px;
            letter-spacing: -0.02em;
            position: relative; z-index: 1;
        }
        .modal-desc { font-size: 13.5px; color: var(--text-mid); margin-bottom: 24px; line-height: 1.6; position: relative; z-index: 1; }
        .modal-form { text-align: left; margin-bottom: 22px; position: relative; z-index: 1; }
        .modal-actions { display: flex; gap: 10px; justify-content: center; position: relative; z-index: 1; }
        .modal-close-btn {
            padding: 12px 24px;
            border: 1px solid var(--bd-2);
            border-radius: 14px;
            background: var(--glass-2);
            color: var(--text);
            font-family: inherit;
            font-size: 13px; font-weight: 700;
            cursor: pointer;
            transition: all 0.2s;
        }
        .modal-close-btn:hover { background: var(--glass-3); border-color: var(--bd-3); }

        /* Admin badge */
        .badge-admin {
            font-size: 9px; font-weight: 700;
            background: rgba(245,158,11,0.10);
            color: var(--gold-300);
            padding: 3px 8px;
            border-radius: 6px;
            margin-left: 4px;
            vertical-align: middle;
            display: inline-flex; align-items: center; gap: 3px;
            border: 1px solid rgba(245,158,11,0.25);
            letter-spacing: 0.04em;
        }

        /* Custom checkbox area inside MVP confirm */
        #modalConfirmMvp .agree-box {
            background: rgba(245,158,11,0.06);
            border: 1px solid rgba(245,158,11,0.20);
            border-radius: 12px;
            padding: 14px;
            margin-bottom: 22px;
            display: flex; align-items: center; gap: 12px;
        }
        #modalConfirmMvp .agree-box label {
            font-size: 12.5px; font-weight: 600;
            color: var(--gold-300);
            cursor: pointer;
            line-height: 1.5;
        }
        #modalConfirmMvp .agree-box input[type=checkbox] {
            width: 20px; height: 20px;
            accent-color: var(--gold-500);
            cursor: pointer;
            flex-shrink: 0;
        }

        #mvpLockedState,
        #mvpEmptyList,
        #teamChampionLockedState,
        #teamChampionEmptyList {
            text-align: center;
            padding: 28px 16px;
            color: var(--text-mid);
            font-size: 13px;
            font-weight: 500;
            line-height: 1.55;
        }

        #mvpLockedState,
        #teamChampionLockedState {
            min-height: 170px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
        }

        #mvpLockedState .lock-icon,
        #mvpEmptyList .unlock-icon,
        #teamChampionLockedState .lock-icon,
        #teamChampionEmptyList .unlock-icon {
            width: 56px;
            height: 56px;
            border-radius: 50%;
            display: grid;
            place-items: center;
            margin: 0 auto 12px;
            background: var(--glass-2);
            border: 1px solid var(--bd-2);
            font-size: 22px;
        }

        #mvpLockedState .lock-icon,
        #teamChampionLockedState .lock-icon {
            color: var(--text-low);
        }

        #mvpEmptyList .unlock-icon,
        #teamChampionEmptyList .unlock-icon {
            color: var(--gold-400);
            background: rgba(245,158,11,0.10);
            border-color: rgba(245,158,11,0.25);
            box-shadow: 0 0 24px -8px rgba(245,158,11,0.5);
        }

        #mvpEmptyList,
        #teamChampionEmptyList {
            color: var(--gold-300);
        }

        #mvpEmptyList strong,
        #teamChampionEmptyList strong {
            color: var(--gold-300);
            font-size: 13px;
            font-weight: 900;
        }

        #mvpEmptyList span,
        #teamChampionEmptyList span {
            display: inline-block;
            margin-top: 2px;
            color: var(--text-hi);
            font-size: 12px;
            font-weight: 600;
        }

        #mvpEmptyList .fa-star,
        #teamChampionEmptyList .fa-star,
        #teamChampionEmptyList .fa-lock-open {
            color: var(--gold-400) !important;
        }

        #teamChampionListContainer {
            max-height: 240px;
            overflow-y: auto;
            margin-bottom: 8px;
            padding-right: 4px;
        }

        #mvpSubmittedBadge,
        #teamChampionSubmittedBadge {
            display: none;
            margin-top: 14px;
            padding: 13px 16px;
            border-radius: 14px;
            background: rgba(16,185,129,0.12);
            border: 1px solid rgba(16,185,129,0.35);
            color: #6ee7b7;
            font-size: 13px;
            font-weight: 800;
            text-align: center;
        }

        #mvpSubmittedBadge i,
        #teamChampionSubmittedBadge i {
            margin-right: 6px;
        }

        #mvpSubmittedBadge i { margin-right: 6px; }

        /* Aquatic separator (decorative wave) */
        .wave-divider {
            height: 1px; width: 100%;
            background: linear-gradient(90deg, transparent, var(--bd-2) 20%, var(--bd-2) 80%, transparent);
            margin: 4px 0;
        }

        /* ====================================================
           RESPONSIVE
           ==================================================== */
        @media (max-width: 1180px) {
            .hero { grid-template-columns: 1fr; }
            .stat-row { grid-template-columns: repeat(4, 1fr); }
        }
        @media (max-width: 1024px) {
            .dash-grid { grid-template-columns: 1fr; }
            .ikan-list { grid-template-columns: 1fr; }
        }

        /* === TABLET / MOBILE — Navbar profile vertical stack di kanan === */
        @media (max-width: 768px) {
            .topnav {
                padding: 12px 16px;
                gap: 10px;
                align-items: flex-start;
                flex-wrap: wrap;
            }
            .brand { gap: 10px; flex: 1; min-width: 0; }
            .brand-mark { width: 40px; height: 40px; border-radius: 12px; }
            .brand-mark svg { width: 22px; height: 22px; }
            .brand-text h1 { font-size: 16px; }
            .brand-text p { font-size: 9.5px; letter-spacing: 0.05em; }

            /* Profile + Logout = vertical stack di kanan (TIDAK turun ke bawah) */
            .nav-user {
                flex-direction: column;
                align-items: flex-end;
                gap: 7px;
                flex-shrink: 0;
            }
            .nav-actions{width:100%;justify-content:center;}
            .user-card {
                padding: 5px 12px 5px 5px;
                gap: 9px;
                min-width: 0;
                max-width: 200px;
            }
            .avatar {
                width: 30px; height: 30px;
                font-size: 12px;
                border-radius: 50%;
            }
            /* Nama & keterangan TETAP TAMPIL di mobile */
            .user-info { display: block; text-align: left; line-height: 1.15; min-width: 0; }
            .user-info h4 {
                font-size: 11.5px;
                white-space: nowrap;
                overflow: hidden;
                text-overflow: ellipsis;
                max-width: 110px;
            }
            .user-info span { font-size: 9px; letter-spacing: 0.05em; }
            .btn-logout {
                padding: 6px 12px;
                font-size: 10.5px;
                width: 100%;
                justify-content: center;
            }

            /* Pills "Kontes Aktif" + "Sistem Online" turun ke bawah, full-width row */
            .nav-center {
                order: 3;
                flex-basis: 100%;
                justify-content: flex-start;
                gap: 8px;
                margin-top: 2px;
            }
            .nav-pill { padding: 5px 10px; font-size: 10.5px; }

            /* Padding & sizing umum */
            .main-wrap { padding: 18px 16px; }
            .stat-row { grid-template-columns: 1fr 1fr; gap: 10px; }
            .hero-welcome { padding: 22px 22px; }
            .hero-h2 { font-size: 26px; }
            .hero-sub { font-size: 12.5px; }
            .number-display { font-size: 64px; }
            .card-header { padding: 20px 20px 0; }
            .card-body { padding: 18px 20px 22px; }
            .ikan-list-wrapper { padding: 4px 20px 22px; }
            .fish-toolbar { padding: 0 20px 14px; flex-direction: column; align-items: stretch; }
            .fish-search { width: 100%; }
            .fish-filter { width: 100%; }
            .stepper { padding: 10px 14px; gap: 0; }
            .step-label { font-size: 10.5px; }
            .step-arrow { min-width: 8px; margin: 0 6px; }
            .step-num { width: 26px; height: 26px; font-size: 11px; }

            /* MATIKAN animasi background berat di mobile - hemat baterai & GPU */
            .bubbles { display: none; }
        }

        @media (max-width: 480px) {
            .topnav { padding: 10px 14px; }
            .brand-text h1 { font-size: 15px; }
            .brand-text p { display: none; }
            .stat-row { grid-template-columns: 1fr; }
            .modal-card { padding: 26px 20px; }
            .number-display { font-size: 52px; }
            .machine-body { padding: 20px 16px; }
            .lcd-screen { padding: 20px 14px; }
            .main-wrap { padding: 14px 12px; }
            .hero-h2 { font-size: 22px; }
            .user-info h4 { max-width: 90px; font-size: 11px; }
            .user-info span { font-size: 8.5px; }
            .nav-center { display: none; } /* di layar sangat sempit, sembunyikan status pill */
            /* Compact stepper di layar sempit */
            .step-label { display: none; }
            .stepper-item { flex: 0 1 auto; }
            .step-arrow { flex: 1; }
        }

                /* ====================================================
           UNDIAN LOCK OVERLAY — GEMBOK VISUAL
           ==================================================== */
        .undian-lock-overlay {
            position: absolute;
            inset: 0;
            z-index: 50;
            background: rgba(4, 7, 15, 0.90);
            backdrop-filter: blur(8px);
            -webkit-backdrop-filter: blur(8px);
            border-radius: inherit;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 16px;
            opacity: 0;
            pointer-events: none;
            transition: opacity 0.4s ease;
            padding: 32px 20px;
        }
        .undian-lock-overlay.show {
            opacity: 1;
            pointer-events: all;
        }
        .undian-lock-overlay .lock-visual {
            width: 84px;
            height: 84px;
            border-radius: 50%;
            background: linear-gradient(135deg, rgba(239, 68, 68, 0.18), rgba(239, 68, 68, 0.06));
            border: 2px solid rgba(239, 68, 68, 0.45);
            display: grid;
            place-items: center;
            animation: lockPulse 2.5s ease-in-out infinite;
            box-shadow: 0 0 35px rgba(239, 68, 68, 0.25);
        }
        .undian-lock-overlay .lock-visual i {
            font-size: 34px;
            color: #FCA5A5;
            filter: drop-shadow(0 0 12px rgba(239, 68, 68, 0.5));
        }
        .undian-lock-overlay .lock-title {
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-size: 15px;
            font-weight: 800;
            color: #FCA5A5;
            letter-spacing: 0.02em;
            text-align: center;
        }
        .undian-lock-overlay .lock-desc {
            font-size: 12px;
            color: var(--text-mid);
            text-align: center;
            max-width: 300px;
            line-height: 1.6;
        }
        .undian-lock-overlay .lock-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 8px 18px;
            border-radius: 999px;
            background: rgba(239, 68, 68, 0.12);
            border: 1px solid rgba(239, 68, 68, 0.30);
            font-size: 11px;
            font-weight: 700;
            color: #FCA5A5;
            letter-spacing: 0.08em;
            text-transform: uppercase;
        }
        .undian-lock-overlay .lock-badge i {
            font-size: 10px;
        }
        @keyframes lockPulse {
            0%, 100% { transform: scale(1); box-shadow: 0 0 35px rgba(239, 68, 68, 0.25); }
            50% { transform: scale(1.06); box-shadow: 0 0 55px rgba(239, 68, 68, 0.40); }
        }
        @media (max-width: 768px) {
            .undian-lock-overlay .lock-visual { width: 68px; height: 68px; }
            .undian-lock-overlay .lock-visual i { font-size: 28px; }
            .undian-lock-overlay .lock-title { font-size: 14px; }
            .undian-lock-overlay .lock-desc { font-size: 11px; max-width: 240px; }
        }

        /* Reduced motion + Low-end device fallback */
        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after { animation-duration: 0.01ms !important; transition-duration: 0.1s !important; }
            .bubbles { display: none; }
        }
        /* ====================================================
        PAGE VISIBILITY — USER DASHBOARD FIX
        Ringkasan TIDAK menampilkan Hasil Juara.
        Hasil Juara hanya muncul saat menu sidebar diklik.
        ==================================================== */

        .user-page-section,
        .js-page-profile,
        .js-page-ikan,
        .js-page-mvp,
        .js-page-team-champion,
        .js-page-nominasi,
        .js-page-results{
            display:none !important;
        }

        /* Ringkasan: hanya hero, statistik, profil, daftar ikan, undian, MVP/TC */
        body.user-page-overview .js-page-overview,
        body.user-page-overview .js-page-profile,
        body.user-page-overview .js-page-ikan,
        body.user-page-overview .js-page-mvp,
        body.user-page-overview .js-page-team-champion{
            display:block !important;
        }

        /* Menu Profil */
        body.user-page-profile .js-page-profile{
            display:block !important;
        }

        /* Menu Daftar Ikan */
        body.user-page-ikan .js-page-ikan{
            display:block !important;
        }

        /* Menu MVP & Team Champion */
        body.user-page-mvp .js-page-mvp,
        body.user-page-mvp .js-page-team-champion{
            display:block !important;
        }

        /* Menu Hasil Juara */
        body.user-page-results .js-page-results{
            display:block !important;
        }

        /* Menu Nominasi */
        body.user-page-nominasi .js-page-nominasi{
            display:block !important;
        }

        /* Layout utama tetap modern, full width, tidak kosong kanan-kiri */
        .dash-grid{
            display:flex !important;
            flex-direction:column !important;
            gap:24px !important;
        }

        .col-stack{
            display:contents !important;
        }

        .js-page-profile,
        .js-page-ikan,
        .js-page-mvp,
        .js-page-team-champion,
        .js-page-results{
            width:100%;
        }

        /* Jarak hero Selamat Datang dengan statistik */
        .js-page-overview > .hero-welcome{
            margin-bottom:20px;
        }

        /* Statistik tetap rapi responsive */
        .stat-row{
            grid-template-columns:repeat(4,minmax(0,1fr));
        }

        @media(max-width:1100px){
            .stat-row{
                grid-template-columns:repeat(2,minmax(0,1fr));
            }
        }

        @media(max-width:520px){
            .stat-row{
                grid-template-columns:repeat(2,minmax(0,1fr));
                gap:10px;
            }

            .stat-card{
                padding:16px 14px;
                border-radius:18px;
            }

            .stat-value{
                font-size:30px;
            }

            .hero-welcome{
                padding:26px 22px;
                border-radius:22px;
            }

            .hero-h2{
                font-size:28px;
                line-height:1.12;
            }

            .hero-sub{
                font-size:12.5px;
                max-width:100%;
            }
        }

        @media(max-width:768px){
            .result-summary-grid{
                grid-template-columns:1fr !important;
            }
        }
        #teamChampionLockedState strong {
            display: block;
            color: var(--text-hi);
            font-size: 14px;
            font-weight: 900;
            margin-bottom: 8px;
        }

        #teamChampionLockedState span {
            display: block;
            color: var(--text-mid);
            font-size: 12px;
            font-weight: 500;
        }
        /* ====================================================
        HASIL JUARA — FILTER & HORIZONTAL TEAM PREVIEW
        ==================================================== */
        .result-section-head{
            display:flex;
            justify-content:space-between;
            align-items:flex-end;
            gap:14px;
            margin:22px 0 10px;
        }

        .result-section-head h3{
            font-size:14px;
            font-weight:900;
            color:var(--text-hi);
            margin:0;
        }

        .result-section-head p{
            margin:5px 0 0;
            font-size:11px;
            color:var(--text-mid);
            line-height:1.5;
        }

        .hasil-ranking-wrap,
        .hasil-team-wrap{
            min-width:0;
        }

        .result-group-picker{
            display:flex;
            gap:8px;
            overflow-x:auto;
            padding:2px 1px 10px;
            margin-bottom:10px;
            scrollbar-width:thin;
            scrollbar-color:var(--bd-3) transparent;
        }

        .result-group-picker::-webkit-scrollbar{
            height:6px;
        }

        .result-group-picker::-webkit-scrollbar-thumb{
            background:var(--bd-3);
            border-radius:999px;
        }

        .result-group-chip{
            appearance:none;
            border:1px solid var(--bd-2);
            background:var(--glass-2);
            color:var(--text-mid);
            border-radius:999px;
            padding:8px 12px;
            white-space:nowrap;
            font-family:inherit;
            font-size:11px;
            font-weight:800;
            cursor:pointer;
            transition:all .2s ease;
        }

        .result-group-chip:hover{
            border-color:var(--bd-cyan);
            color:var(--cyan-200);
            background:rgba(34,211,238,.08);
        }

        .result-group-chip.active{
            color:var(--text-hi);
            border-color:var(--bd-cyan);
            background:linear-gradient(135deg,rgba(34,211,238,.18),rgba(37,99,235,.14));
            box-shadow:0 8px 20px -14px rgba(34,211,238,.65);
        }

        .result-preview-info{
            display:flex;
            justify-content:space-between;
            gap:12px;
            align-items:center;
            margin-bottom:10px;
            padding:10px 12px;
            border:1px solid var(--bd-1);
            border-radius:12px;
            background:rgba(255,255,255,.025);
        }

        .result-preview-info strong{
            color:var(--cyan-200);
            font-size:12px;
        }

        .result-preview-info span{
            color:var(--text-low);
            font-size:10px;
            font-weight:800;
            white-space:nowrap;
        }

        .result-preview-grid{
            display:grid;
            grid-template-columns:repeat(auto-fill,minmax(270px,1fr));
            gap:10px;
        }

        .result-preview-card{
            padding:14px;
            border:1px solid var(--bd-2);
            border-radius:16px;
            background:var(--glass-2);
            min-width:0;
        }

        .result-preview-top{
            display:flex;
            align-items:flex-start;
            justify-content:space-between;
            gap:12px;
        }

        .result-preview-name{
            min-width:0;
        }

        .result-preview-name strong{
            display:block;
            color:var(--text-hi);
            font-size:13px;
            font-weight:900;
            overflow:hidden;
            text-overflow:ellipsis;
            white-space:nowrap;
        }

        .result-preview-name span{
            display:block;
            margin-top:4px;
            color:var(--text-mid);
            font-size:11px;
            font-weight:700;
            overflow:hidden;
            text-overflow:ellipsis;
            white-space:nowrap;
        }

        .result-preview-rank{
            flex-shrink:0;
            text-align:right;
        }

        .result-preview-rank small{
            display:block;
            color:var(--text-low);
            font-size:9px;
            font-weight:900;
            text-transform:uppercase;
            letter-spacing:.08em;
        }

        .result-preview-rank b{
            display:block;
            margin-top:2px;
            color:var(--gold-300);
            font-family:'JetBrains Mono',monospace;
            font-size:22px;
            line-height:1;
        }

        .result-preview-rank span{
            display:block;
            margin-top:4px;
            color:var(--cyan-300);
            font-size:10px;
            font-weight:800;
        }

        .ranking-detail{
            margin-top:12px;
            border-top:1px dashed var(--bd-1);
            padding-top:9px;
        }

        .ranking-detail summary{
            color:var(--text-mid);
            cursor:pointer;
            font-size:10px;
            font-weight:800;
            list-style:none;
        }

        .ranking-detail summary::-webkit-details-marker{
            display:none;
        }

        .ranking-detail summary::before{
            content:'›';
            display:inline-block;
            margin-right:6px;
            color:var(--cyan-300);
            font-size:15px;
            line-height:8px;
            transition:transform .2s ease;
        }

        .ranking-detail[open] summary::before{
            transform:rotate(90deg);
        }

        .team-result-scroller{
            display:flex;
            gap:12px;
            overflow-x:auto;
            padding:2px 2px 10px;
            scroll-snap-type:x proximity;
            overscroll-behavior-x:contain;
            scrollbar-width:thin;
            scrollbar-color:var(--bd-3) transparent;
        }

        .team-result-scroller::-webkit-scrollbar{
            height:7px;
        }

        .team-result-scroller::-webkit-scrollbar-thumb{
            background:var(--bd-3);
            border-radius:999px;
        }

        .team-result-card{
            flex:0 0 360px;
            max-width:360px;
            scroll-snap-align:start;
            border:1px solid var(--bd-2);
            border-radius:17px;
            background:var(--glass-2);
            overflow:hidden;
        }

        .team-result-card.is-team-champion{
            border-color:rgba(34,211,238,.28);
        }

        .team-result-head{
            display:flex;
            align-items:flex-start;
            justify-content:space-between;
            gap:12px;
            padding:14px;
            border-bottom:1px solid var(--bd-1);
            background:linear-gradient(135deg,rgba(255,255,255,.04),rgba(255,255,255,.01));
        }

        .team-result-head h4{
            margin:0;
            color:var(--text-hi);
            font-size:13px;
            font-weight:900;
            overflow-wrap:anywhere;
        }

        .team-result-head p{
            margin:4px 0 0;
            color:var(--text-mid);
            font-size:10px;
            font-weight:700;
        }

        .team-result-position{
            min-width:48px;
            flex-shrink:0;
            text-align:center;
            padding:7px 6px;
            border-radius:10px;
            border:1px solid var(--bd-gold);
            background:rgba(245,158,11,.08);
        }

        .team-result-position small{
            display:block;
            color:var(--text-low);
            font-size:8px;
            font-weight:900;
            text-transform:uppercase;
        }

        .team-result-position b{
            display:block;
            color:var(--gold-300);
            font-family:'JetBrains Mono',monospace;
            font-size:18px;
            line-height:1.1;
        }

        .team-result-card.is-team-champion .team-result-position{
            border-color:var(--bd-cyan);
            background:rgba(34,211,238,.08);
        }

        .team-result-card.is-team-champion .team-result-position b{
            color:var(--cyan-300);
        }

        .team-result-summary{
            display:grid;
            grid-template-columns:1fr 1fr;
            gap:8px;
            padding:12px 14px;
        }

        .team-result-metric{
            padding:9px 10px;
            border:1px solid var(--bd-1);
            border-radius:10px;
            background:rgba(255,255,255,.025);
        }

        .team-result-metric span{
            display:block;
            color:var(--text-low);
            font-size:9px;
            font-weight:900;
            text-transform:uppercase;
            letter-spacing:.06em;
        }

        .team-result-metric b{
            display:block;
            margin-top:3px;
            color:var(--gold-300);
            font-family:'JetBrains Mono',monospace;
            font-size:15px;
        }

        .team-result-metric.is-cyan b{
            color:var(--cyan-300);
        }

        .team-fish-list{
            max-height:235px;
            overflow-y:auto;
            padding:0 14px 10px;
            scrollbar-width:thin;
            scrollbar-color:var(--bd-3) transparent;
        }

        .team-fish-row{
            display:flex;
            align-items:center;
            justify-content:space-between;
            gap:10px;
            padding:10px 0;
            border-bottom:1px dashed var(--bd-1);
        }

        .team-fish-row:last-child{
            border-bottom:0;
        }

        .team-fish-main{
            min-width:0;
        }

        .team-fish-main strong{
            display:block;
            color:var(--text);
            font-size:11px;
            font-weight:800;
            overflow:hidden;
            text-overflow:ellipsis;
            white-space:nowrap;
        }

        .team-fish-main span{
            display:block;
            margin-top:3px;
            color:var(--text-low);
            font-size:10px;
            font-weight:700;
        }

        .team-fish-score{
            flex-shrink:0;
            text-align:right;
        }

        .team-fish-score b{
            display:block;
            color:var(--gold-300);
            font-family:'JetBrains Mono',monospace;
            font-size:12px;
        }

        .team-fish-score span{
            display:block;
            margin-top:2px;
            color:var(--text-low);
            font-size:9px;
            font-weight:800;
        }

        /* ====================================================
        MVP PER TEAM — SELECTOR + TABLE RESPONSIVE
        ==================================================== */
        .mvp-team-summary{
            display:flex;
            align-items:center;
            justify-content:space-between;
            gap:12px;
            margin-bottom:10px;
            padding:11px 13px;
            border:1px solid var(--bd-1);
            border-radius:13px;
            background:rgba(255,255,255,.025);
        }

        .mvp-team-summary strong{
            display:block;
            color:var(--cyan-200);
            font-size:13px;
            font-weight:900;
            overflow-wrap:anywhere;
        }

        .mvp-team-summary span{
            display:block;
            margin-top:3px;
            color:var(--text-low);
            font-size:10px;
            font-weight:800;
        }

        .mvp-team-summary-badge{
            flex-shrink:0;
            min-width:54px;
            padding:7px 8px;
            border:1px solid var(--bd-gold);
            border-radius:10px;
            background:rgba(245,158,11,.08);
            color:var(--gold-300);
            font-family:'JetBrains Mono', monospace;
            font-size:15px;
            font-weight:900;
            text-align:center;
        }

        .mvp-team-table-wrap{
            width:100%;
            overflow-x:auto;
            border:1px solid var(--bd-2);
            border-radius:15px;
            background:var(--glass-2);
            scrollbar-width:thin;
            scrollbar-color:var(--bd-3) transparent;
        }

        .mvp-team-table-wrap::-webkit-scrollbar{
            height:7px;
        }

        .mvp-team-table-wrap::-webkit-scrollbar-thumb{
            background:var(--bd-3);
            border-radius:999px;
        }

        .mvp-team-table{
            width:100%;
            min-width:620px;
            border-collapse:collapse;
        }

        .mvp-team-table th{
            padding:11px 13px;
            border-bottom:1px solid var(--bd-2);
            background:rgba(255,255,255,.04);
            color:var(--text-mid);
            font-size:10px;
            font-weight:900;
            text-align:left;
            text-transform:uppercase;
            letter-spacing:.06em;
            white-space:nowrap;
        }

        .mvp-team-table td{
            padding:11px 13px;
            border-bottom:1px solid var(--bd-1);
            color:var(--text);
            font-size:12px;
            font-weight:700;
            vertical-align:middle;
        }

        .mvp-team-table tbody tr:last-child td{
            border-bottom:0;
        }

        .mvp-team-table tbody tr:hover{
            background:rgba(34,211,238,.035);
        }

        .mvp-team-table .mvp-no{
            width:48px;
            text-align:center;
            color:var(--text-low);
            font-family:'JetBrains Mono', monospace;
        }

        .mvp-team-table .mvp-kategori{
            color:var(--cyan-300);
            white-space:nowrap;
        }

        .mvp-team-table .mvp-juara{
            color:var(--gold-300);
            text-align:center;
            font-family:'JetBrains Mono', monospace;
            font-size:15px;
            font-weight:900;
        }

        .mvp-team-table .mvp-rank-point{
            color:var(--cyan-300);
            text-align:right;
            font-family:'JetBrains Mono', monospace;
            font-weight:900;
            white-space:nowrap;
        }

        @media(max-width:640px){
            .mvp-team-summary{
                align-items:flex-start;
            }

            .mvp-team-table{
                min-width:560px;
            }
        }

        /* ====================================================
        TEAM CHAMPION — GRID TABLE RESPONSIVE
        ==================================================== */
        .team-champion-grid{
            display:grid;
            grid-template-columns:repeat(auto-fit,minmax(360px,1fr));
            gap:12px;
            align-items:start;
        }

        .team-champion-card{
            min-width:0;
            border:1px solid rgba(34,211,238,.24);
            border-radius:17px;
            overflow:hidden;
            background:var(--glass-2);
            box-shadow:inset 0 1px 0 rgba(255,255,255,.04);
        }

        .team-champion-card-head{
            display:flex;
            align-items:flex-start;
            justify-content:space-between;
            gap:12px;
            padding:14px;
            border-bottom:1px solid var(--bd-1);
            background:linear-gradient(
                135deg,
                rgba(34,211,238,.08),
                rgba(37,99,235,.04)
            );
        }

        .team-champion-card-head h4{
            margin:0;
            color:var(--text-hi);
            font-size:14px;
            font-weight:900;
            overflow-wrap:anywhere;
        }

        .team-champion-card-head p{
            margin:4px 0 0;
            color:var(--text-mid);
            font-size:10px;
            font-weight:800;
        }

        .team-champion-position{
            flex-shrink:0;
            min-width:62px;
            padding:7px 8px;
            border:1px solid var(--bd-cyan);
            border-radius:11px;
            background:rgba(34,211,238,.08);
            text-align:center;
        }

        .team-champion-position small{
            display:block;
            color:var(--text-low);
            font-size:8px;
            font-weight:900;
            letter-spacing:.08em;
            text-transform:uppercase;
        }

        .team-champion-position b{
            display:block;
            margin-top:2px;
            color:var(--cyan-300);
            font-family:'JetBrains Mono', monospace;
            font-size:21px;
            font-weight:900;
            line-height:1;
        }

        .team-champion-metrics{
            display:grid;
            grid-template-columns:1fr 1fr;
            gap:8px;
            padding:12px 14px;
        }

        .team-champion-metric{
            padding:9px 10px;
            border:1px solid var(--bd-1);
            border-radius:11px;
            background:rgba(255,255,255,.025);
        }

        .team-champion-metric span{
            display:block;
            color:var(--text-low);
            font-size:9px;
            font-weight:900;
            text-transform:uppercase;
            letter-spacing:.06em;
        }

        .team-champion-metric b{
            display:block;
            margin-top:4px;
            color:var(--gold-300);
            font-family:'JetBrains Mono', monospace;
            font-size:15px;
            font-weight:900;
        }

        .team-champion-metric.is-cyan b{
            color:var(--cyan-300);
        }

        .team-champion-table-wrap{
            max-height:325px;
            overflow:auto;
            margin:0 14px 14px;
            border:1px solid var(--bd-1);
            border-radius:12px;
            background:rgba(0,0,0,.10);
            scrollbar-width:thin;
            scrollbar-color:var(--bd-3) transparent;
        }

        .team-champion-table-wrap::-webkit-scrollbar{
            width:7px;
            height:7px;
        }

        .team-champion-table-wrap::-webkit-scrollbar-thumb{
            background:var(--bd-3);
            border-radius:999px;
        }

        .team-champion-table{
            width:100%;
            min-width:430px;
            border-collapse:collapse;
        }

        .team-champion-table th{
            position:sticky;
            top:0;
            z-index:2;
            padding:10px 11px;
            border-bottom:1px solid var(--bd-2);
            background:var(--ocean-800);
            color:var(--text-low);
            font-size:9px;
            font-weight:900;
            text-align:left;
            text-transform:uppercase;
            letter-spacing:.06em;
            white-space:nowrap;
        }

        .team-champion-table td{
            padding:10px 11px;
            border-bottom:1px dashed var(--bd-1);
            color:var(--text-mid);
            font-size:11px;
            font-weight:700;
        }

        .team-champion-table tbody tr:last-child td{
            border-bottom:0;
        }

        .team-champion-table tbody tr:hover{
            background:rgba(34,211,238,.035);
        }

        .team-champion-table .tc-tank{
            color:var(--text);
            font-family:'JetBrains Mono', monospace;
            font-weight:900;
            white-space:nowrap;
        }

        .team-champion-table .tc-category{
            color:var(--cyan-300);
            white-space:nowrap;
        }

        .team-champion-table .tc-point{
            color:var(--gold-300);
            text-align:right;
            font-family:'JetBrains Mono', monospace;
            font-weight:900;
            white-space:nowrap;
        }

        @media(max-width:760px){
            .team-champion-grid{
                grid-template-columns:1fr;
            }
        }

        @media(max-width:640px){
            .team-champion-table-wrap{
                max-height:290px;
            }

            .team-champion-table{
                min-width:400px;
            }

            .team-champion-card-head{
                padding:13px;
            }
        }

        @media(max-width:640px){
            .result-section-head{
                margin-top:18px;
            }

            .result-section-head p{
                font-size:10px;
            }

            .result-preview-grid{
                grid-template-columns:1fr;
            }

            .team-result-card{
                flex-basis:calc(100vw - 64px);
                max-width:calc(100vw - 64px);
            }

            .team-fish-row{
                align-items:flex-start;
            }

            .team-fish-main strong{
                white-space:normal;
            }
        }

        /* ===== SHEET HASIL NOMINASI ===== */
        .nominasi-sheet-wrap{ display:grid; grid-template-columns:repeat(auto-fill, minmax(150px,1fr)); gap:12px; }
        .nom-col{ border:1px solid var(--bd-2); border-radius:14px; overflow:hidden; background:var(--glass-2); display:flex; flex-direction:column; }
        .nom-col-head{ padding:10px 12px; background:linear-gradient(135deg, rgba(34,211,238,.14), rgba(37,99,235,.08)); border-bottom:1px solid var(--bd-cyan); text-align:center; }
        .nom-col-head .kat{ font-size:12px; font-weight:900; color:var(--cyan-200); text-transform:uppercase; letter-spacing:.04em; line-height:1.25; }
        .nom-col-head .cnt{ font-size:10px; color:var(--cyan-300); font-weight:700; margin-top:3px; }
        .nom-tank-cell{ padding:9px 12px; border-bottom:1px solid var(--bd-1); font-family:'JetBrains Mono',monospace; font-size:15px; font-weight:800; color:var(--text-hi); text-align:center; }
        .nom-tank-cell:last-child{ border-bottom:none; }
        .nom-tank-cell:nth-child(even){ background:rgba(255,255,255,.02); }
        .nom-empty-cell{ padding:14px; text-align:center; color:var(--text-low); font-size:12px; }
        .nom-rejected-grid{ display:grid; grid-template-columns:repeat(auto-fill, minmax(150px,1fr)); gap:10px; }
        .nom-rej-cell{ border:1px solid rgba(239,68,68,.28); background:rgba(239,68,68,.06); border-radius:12px; padding:11px 12px; }
        .nom-rej-tank{ font-family:'JetBrains Mono',monospace; font-size:16px; font-weight:900; color:#FCA5A5; }
        .nom-rej-kat{ font-size:10px; color:var(--text-mid); font-weight:700; margin-top:2px; text-transform:uppercase; }
        .nom-rej-note{ font-size:10px; color:#FCA5A5; margin-top:6px; line-height:1.5; }
        @media(max-width:520px){
            .nominasi-sheet-wrap{ grid-template-columns:repeat(auto-fill, minmax(110px,1fr)); gap:8px; }
            .nom-rejected-grid{ grid-template-columns:1fr 1fr; }
        }
        /* ★ MODUL 3: sembunyikan UI MVP / Team Champion saat fitur dinonaktifkan */
        body.mvp-feature-off #mvpCard { display:none !important; }
        body.mvp-feature-off .btn-mvp-star { display:none !important; }
        body.tc-feature-off #teamChampionCard { display:none !important; }
        body.tc-feature-off .btn-team-champion { display:none !important; }
        /* Menu gabungan hilang HANYA bila kedua fitur nonaktif */
        body.mvp-feature-off.tc-feature-off [data-user-page="mvp"] { display:none !important; }

        /* ===== KLIK IKAN UNTUK UPLOAD FOTO ===== */
        .ikan-item-info { cursor: pointer; }
        .ikan-item-info:hover h4 { color: var(--cyan-300); }
        .foto-badge {
            display: inline-flex; align-items: center; gap: 4px;
            font-size: 9px; font-weight: 800;
            color: #6EE7B7;
            background: rgba(16,185,129,0.12);
            border: 1px solid rgba(16,185,129,0.30);
            padding: 2px 7px; border-radius: 999px;
            letter-spacing: 0.04em; vertical-align: middle; margin-left: 4px;
        }
        .foto-badge i { font-size: 8px; }

        /* Modal foto — kompak & tidak kebesaran */
        #fotoIkanModal .modal-card {
            max-width: 360px !important;
            padding: 22px 22px 20px;
            max-height: 88vh;
            overflow-y: auto;
            scrollbar-width: thin;
            scrollbar-color: var(--glass-strong) transparent;
        }
        #fotoIkanModal .modal-card::-webkit-scrollbar { width: 8px; }
        #fotoIkanModal .modal-card::-webkit-scrollbar-track { background: transparent; }
        #fotoIkanModal .modal-card::-webkit-scrollbar-thumb { background: var(--glass-strong); border-radius: 999px; }
        #fotoIkanModal .modal-card::-webkit-scrollbar-thumb:hover { background: var(--cyan-500); }
        #fotoIkanModal .modal-icon { width: 52px; height: 52px; border-radius: 16px; margin-bottom: 12px; }
        #fotoIkanModal .modal-icon i { font-size: 20px; }
        #fotoIkanModal .modal-title { font-size: 19px; margin-bottom: 6px; }
        #fotoIkanModal .modal-desc { font-size: 12px; margin-bottom: 14px; }
        #fotoIkanPreviewWrap { margin-bottom: 14px; }
        #fotoIkanPreview { max-height: 230px; object-fit: cover; }
        #fotoIkanEmpty { padding: 20px 14px; }

        @media (max-width: 480px) {
            #fotoIkanModal .modal-card { max-width: 320px !important; padding: 18px 16px 16px; max-height: 86vh; }
            #fotoIkanModal .modal-title { font-size: 17px; }
            #fotoIkanPreview { max-height: 190px; }
        }
        .result-bonus-badges{ display:flex; flex-wrap:wrap; gap:6px; margin-top:6px; }
        .result-bonus-badge{ display:inline-flex; align-items:center; gap:5px; background:rgba(16,185,129,.12); border:1px solid rgba(16,185,129,.3); color:#059669; font-size:10px; font-weight:800; padding:3px 9px; border-radius:999px; }
    </style>
</head>
<body class="user-page-overview @if(!$mvpFeatureEnabled) mvp-feature-off @endif @if(!$teamChampionFeatureEnabled) tc-feature-off @endif">

    <!-- ATMOSPHERIC BACKGROUND -->
    <div class="ocean-bg"></div>
    <div class="bubbles" aria-hidden="true">
        <span></span><span></span><span></span><span></span><span></span><span></span>
    </div>

        <div class="user-sidebar-overlay" onclick="closeUserSidebar()"></div>

        <div class="user-shell">
            <aside class="user-sidebar">
                <div class="user-sidebar-brand">
                    <div class="brand-mark">
                        <i class="fas fa-fish" style="color:white;"></i>
                    </div>
                    <div>
                        <h1>LCI Suite</h1>
                        <p>My Contest</p>
                    </div>
                </div>

                <nav class="user-sidebar-nav">
                    <button type="button" class="user-sidebar-item active" data-user-page="overview" onclick="showUserPage('overview')">
                        <i class="fas fa-chart-line"></i> Ringkasan
                    </button>
                    <button type="button" class="user-sidebar-item" data-user-page="profile" onclick="showUserPage('profile')">
                        <i class="fas fa-id-card"></i> Profil Peserta
                    </button>
                    <button type="button" class="user-sidebar-item" data-user-page="ikan" onclick="showUserPage('ikan')">
                        <i class="fas fa-fish"></i> Daftar Ikan
                    </button>
                    <button type="button" class="user-sidebar-item" data-user-page="mvp" onclick="showUserPage('mvp')">
                        <i class="fas fa-star"></i> MVP & Team Champion
                    </button>

                    <button type="button" class="user-sidebar-item" data-user-page="nominasi" onclick="showUserPage('nominasi')">
                        <i class="fas fa-clipboard-list"></i> Nominasi
                    </button>

                    <button type="button" class="user-sidebar-item" data-user-page="results" onclick="showUserPage('results')">
                        <i class="fas fa-trophy"></i> Hasil Juara
                    </button>
                </nav>

                <div class="user-sidebar-foot">
                    <div class="user-card" style="border-radius:14px;margin-bottom:10px;">
                        <div class="avatar">{{ $initial }}</div>
                        <div class="user-info">
                            <h4>{{ $user->name }}</h4>
                            <span>Peserta</span>
                        </div>
                    </div>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="btn-logout" style="width:100%;justify-content:center;">
                            <i class="fas fa-right-from-bracket"></i> Logout
                        </button>
                    </form>
                </div>
            </aside>

            <header class="user-mobile-topbar">
                <button type="button" class="user-mobile-toggle" onclick="toggleUserSidebar()">
                    <i class="fas fa-bars"></i>
                </button>

                <div class="user-mobile-topbar-title">
                    <h2 id="userPageTitleMobile">Ringkasan</h2>
                    <p>My Contest</p>
                </div>

                <div class="avatar" style="width:34px;height:34px;font-size:12px;">
                    {{ $initial }}
                </div>
            </header>

            <main class="user-main">

            <!-- ==================== HERO + STATS ==================== -->
            <section class="user-page-section active js-page-overview" data-user-page-section="overview">    
                <div class="hero-welcome">
                    <span class="hero-eyebrow"><i class="fas fa-sparkles" style="font-size:9px;"></i> Dashboard Peserta</span>
                    <h2 class="hero-h2">Selamat datang, <em>{{ explode(' ', trim($user->name))[0] }}</em></h2>
                    <p class="hero-sub">Pantau status ikan kontes Anda, lakukan undian nomor tank, dan daftarkan ikan louhan terbaik Anda ke kompetisi <strong style="color:var(--gold-300);">Louhan Club Indonesia</strong>.</p>
                </div>

                <div class="stat-row">
                    <div class="stat-card {{ $profilLengkap ? 'is-success' : '' }}">
                        <div class="stat-icon"><i class="fas fa-user-check"></i></div>
                        <div class="stat-label">Profil</div>
                        <div class="stat-value">
                            {{ $profilLengkap ? 'Lengkap' : '—' }}
                        </div>
                        <div class="stat-meta">
                            <i class="fas {{ $profilLengkap ? 'fa-circle-check' : 'fa-circle-exclamation' }}"></i>
                            {{ $profilLengkap ? 'Terverifikasi' : 'Lengkapi data Anda' }}
                        </div>
                    </div>

                    <div class="stat-card">
                        <div class="stat-icon"><i class="fas fa-fish"></i></div>
                        <div class="stat-label">Total Ikan</div>
                        <div class="stat-value">{{ $totalIkan }}<span class="stat-sub">ekor</span></div>
                        <div class="stat-meta"><i class="fas fa-arrow-trend-up"></i>Terdaftar di kontes</div>
                    </div>

                    <div class="stat-card is-success">
                        <div class="stat-icon"><i class="fas fa-dice"></i></div>
                        <div class="stat-label">Sudah Diundi</div>
                        <div class="stat-value">{{ $totalDiundi }}<span class="stat-sub">/ {{ $totalIkan }}</span></div>
                        <div class="stat-meta"><i class="fas fa-bolt"></i>{{ $progressUndian }}% selesai</div>
                    </div>

                    <div class="stat-card is-gold">
                        <div class="stat-icon"><i class="fas fa-star"></i></div>
                        <div class="stat-label">MVP Terdaftar</div>
                        <div class="stat-value">{{ $mvpCount }}<span class="stat-sub">ikan</span></div>
                        <div class="stat-meta" id="heroMvpStatus"><i class="fas fa-crown"></i>Gelombang terkirim {{ $mvpSubmitCount ?? 0 }} • Akses {{ 1 + ($mvpExtraQuota ?? 0) }} gelombang</div>
                    </div>
                </div>

            <!-- ==================== WORKFLOW STEPPER ==================== -->
            <section class="stepper" aria-label="Alur pendaftaran">
                <div class="stepper-item {{ $profilLengkap ? 'is-done' : 'is-active' }}">
                    <div class="step-num">{!! $profilLengkap ? '<i class="fas fa-check" style="font-size:10px;"></i>' : '1' !!}</div>
                    <div class="step-label">Profil</div>
                </div>
                <div class="step-arrow"></div>
                <div class="stepper-item {{ $profilLengkap && $totalIkan > 0 ? 'is-done' : ($profilLengkap ? 'is-active' : '') }}">
                    <div class="step-num">{!! $profilLengkap && $totalIkan > 0 ? '<i class="fas fa-check" style="font-size:10px;"></i>' : '2' !!}</div>
                    <div class="step-label">Daftar Ikan</div>
                </div>
                <div class="step-arrow"></div>
                <div class="stepper-item {{ $totalIkan > 0 && $totalDiundi === $totalIkan ? 'is-done' : ($totalIkan > 0 ? 'is-active' : '') }}">
                    <div class="step-num">{!! $totalIkan > 0 && $totalDiundi === $totalIkan ? '<i class="fas fa-check" style="font-size:10px;"></i>' : '3' !!}</div>
                    <div class="step-label">Undian Tank</div>
                </div>
                <div class="step-arrow"></div>
                <div class="stepper-item {{ $mvpCount > 0 ? 'is-active' : '' }}">
                    <div class="step-num">4</div>
                    <div class="step-label">Pilih MVP</div>
                </div>
            </section>
            </section>

            <!-- ==================== DASHBOARD GRID ==================== -->
            <div class="dash-grid">

                <!-- ========== KOLOM KIRI: PROFIL + MVP ========== -->
                <div class="col-stack">

                    <!-- CARD: PROFIL PESERTA -->
                    @php
                        $profilLocked = \DB::table('settings')->where('key', 'profil_locked')->value('value') === '1';
                    @endphp
                    <div class="glass-card js-page-profile" style="position:relative;">
                        <div class="undian-lock-overlay {{ $profilLocked ? 'show' : '' }}" id="lockProfil">
                            <div class="lock-visual"><i class="fas fa-lock"></i></div>
                            <div class="lock-title">Profil Peserta Dikunci</div>
                            <div class="lock-desc">Pengisian & perubahan profil peserta saat ini dikunci oleh panitia. Silakan tunggu hingga dibuka kembali.</div>
                            <div class="lock-badge"><i class="fas fa-hourglass-half"></i> Menunggu Panitia Membuka</div>
                        </div>
                        <div class="card-header">
                            <div>
                                <h2 class="card-title">
                                    <span class="title-icon"><i class="fas fa-user-circle"></i></span>
                                    Profil Peserta
                                </h2>
                                <p class="card-subtitle">Lengkapi data diri Anda terlebih dahulu untuk mengakses fitur kontes.</p>
                            </div>
                            @if($profilLengkap)
                                <span class="status-badge success" style="margin-top: 4px;">Terverifikasi</span>
                            @endif
                        </div>
                        <div class="card-body">
                            <form id="formIkan">
                                @csrf
                                <div class="form-group">
                                    <label class="form-label">Nama Peserta</label>
                                    <div class="input-wrapper">
                                        <input type="text" name="nama_peserta" id="namaPeserta" class="form-input" value="{{ $user->name }}">
                                        <i class="fas fa-user input-icon" style="font-size:12px;"></i>
                                    </div>
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Jenis Keanggotaan</label>
                                    <div class="toggle-group">
                                        <div class="toggle-option">
                                            <input type="radio" name="jenis_keanggotaan" id="perorangan" value="perorangan" {{ !$pesertaSaya || $pesertaSaya->jenis_keanggotaan == 'perorangan' ? 'checked' : '' }}>
                                            <label for="perorangan"><i class="fas fa-user" style="margin-right:5px"></i>Perorangan</label>
                                        </div>
                                        <div class="toggle-option">
                                            <input type="radio" name="jenis_keanggotaan" id="team" value="team" {{ $pesertaSaya && $pesertaSaya->jenis_keanggotaan == 'team' ? 'checked' : '' }}>
                                            <label for="team"><i class="fas fa-users" style="margin-right:5px"></i>Team / Club</label>
                                        </div>
                                    </div>
                                </div>
                                    <div class="form-group">
                                        <label class="form-label" id="labelDetail">{{ $pesertaSaya && $pesertaSaya->jenis_keanggotaan == 'team' ? 'Nama Team / Club' : 'Kota Asal' }}</label>
                                        <div class="input-wrapper combo-wrapper" id="detailCombobox">
                                            <input type="text" name="detail_anggota" id="inputDetail" class="form-input"
                                                placeholder="Contoh: Jakarta"
                                                value="{{ $pesertaSaya->detail_anggota ?? '' }}"
                                                autocomplete="off"
                                                required>
                                            <i class="fas {{ $pesertaSaya && $pesertaSaya->jenis_keanggotaan == 'team' ? 'fa-shield-halved' : 'fa-city' }} input-icon" id="iconDetail"></i>
                                            <button type="button" class="combo-chevron" id="comboChevron" aria-label="Lihat daftar">
                                                <i class="fas fa-chevron-down"></i>
                                            </button>
                                            <div class="combo-panel" id="comboPanel" role="listbox"></div>
                                        </div>
                                        <div class="input-error-msg" id="errDetail"></div>
                                    </div>

                                <!-- FORM TAMBAH IKAN (GABUNG) -->
                                <div id="inlineFormIkan" style="margin-top: 24px; padding-top: 20px; border-top: 1px solid var(--bd-2);">
                                    <h3 style="font-size:15px; font-weight:800; color:var(--text-hi); margin-bottom:16px; display:flex; align-items:center; gap:10px;">
                                        <span style="width:30px; height:30px; border-radius:10px; display:grid; place-items:center; background:rgba(34,211,238,0.10); border:1px solid rgba(34,211,238,0.20); color:var(--cyan-400); font-size:13px;"><i class="fas fa-fish"></i></span>
                                        Masukkan Data Ikan
                                    </h3>
                                    <div class="form-group" style="margin-bottom:14px;">
                                        <label class="form-label">Kategori</label>
                                        <div class="input-wrapper">
                                            <select name="kategori" id="ikanKategoriSelect" class="form-select" required style="padding-left:14px;">
                                                <option value="" disabled selected>Pilih Kategori Ikan</option>
                                                @foreach(\App\Helpers\Taxonomy::categoryNames() as $namaKat)<option value="{{ $namaKat }}">{{ $namaKat }}</option>@endforeach
                                            </select>
                                        </div>
                                    </div>
                                    <div class="form-group" id="ikanKelasWrap" style="margin-bottom:0;">
                                        <label class="form-label">Kelas</label>
                                        <div class="input-wrapper">
                                            <select name="kelas" id="ikanKelasSelect" class="form-select" style="padding-left:14px;">
                                                <option value="" disabled selected>Pilih Kelas</option>
                                                @foreach(\App\Helpers\Taxonomy::classNames() as $namaKelas)<option value="{{ $namaKelas }}">Kelas {{ $namaKelas }}</option>@endforeach
                                            </select>
                                        </div>
                                    </div>
                                    <div style="display:flex; gap:10px; margin-top:18px;">
                                        <button type="button" class="modal-close-btn" style="flex:1; padding:12px 14px;" onclick="resetIkanFields()">Reset</button>
                                        <button type="submit" class="submit-btn" style="flex:1; margin-top:0; font-size:13px;"><i class="fas fa-save" style="margin-right:8px;"></i>SIMPAN</button>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>

                    <section class="user-page-section js-page-results" data-user-page-section="results">
                        <div class="glass-card" id="hasilJuaraCard">
                            <div class="card-header">
                                <div>
                                    <h2 class="card-title">
                                        <span class="title-icon"><i class="fas fa-trophy"></i></span>
                                        Hasil Juara
                                    </h2>
                                    <p class="card-subtitle">
                                        Hasil juara akan tampil setelah panitia membuka akses hasil untuk akun Anda.
                                    </p>
                                </div>
                                <span class="status-badge" id="hasilJuaraStatusBadge">MENUNGGU</span>
                            </div>

                            <div class="card-body">
                                <div id="hasilJuaraLockedState" style="text-align:center;padding:34px 18px;color:var(--text-mid);">
                                    <div style="width:64px;height:64px;border-radius:50%;display:grid;place-items:center;margin:0 auto 14px;background:var(--glass-2);border:1px solid var(--bd-2);color:var(--gold-400);font-size:24px;">
                                        <i class="fas fa-lock"></i>
                                    </div>
                                    <strong style="display:block;color:var(--text-hi);margin-bottom:6px;">Hasil Juara Belum Dibuka</strong>
                                    <span style="font-size:13px;line-height:1.6;">
                                        Panitia belum membuka akses hasil juara untuk akun Anda.
                                    </span>
                                </div>

                                <div id="hasilJuaraUnlockedState" style="display:none;">
                                    <div style="display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px;margin-bottom:18px;" class="result-summary-grid">
                                        <div class="stat-card">
                                            <div class="stat-label">Ikan Final</div>
                                            <div class="stat-value" id="hasilTotalIkan">0</div>
                                            <div class="stat-meta">Ikan terkunci & dinilai</div>
                                        </div>
                                        <div class="stat-card is-gold">
                                            <div class="stat-label">MVP Final</div>
                                            <div class="stat-value" id="hasilTotalMvp">0</div>
                                            <div class="stat-meta">Data MVP semua team</div>
                                        </div>
                                        <div class="stat-card is-success">
                                            <div class="stat-label">Status</div>
                                            <div class="stat-value" style="font-size:26px;">Dibuka</div>
                                            <div class="stat-meta">Akses aktif</div>
                                        </div>
                                    </div>

                                    {{-- ═══ PIAGAM HASIL JUARA (khusus milik user, ikut gate akses) ═══ --}}
                                    <div id="hasilPiagamWrap" style="display:none;">
                                        <div class="result-section-head">
                                            <div>
                                                <h3>
                                                    <i class="fas fa-award" style="color:var(--gold-400);margin-right:6px;"></i>
                                                    Piagam Hasil Juara
                                                </h3>
                                                <p>Piagam yang dikirim panitia khusus untuk Anda. Klik untuk melihat atau mengunduh.</p>
                                            </div>
                                        </div>
                                        <div id="hasilPiagamList"></div>
                                    </div>

                                    <div class="result-section-head">
                                        <div>
                                            <h3>
                                                <i class="fas fa-medal" style="color:var(--gold-400);margin-right:6px;"></i>
                                                Ranking Ikan Anda
                                            </h3>
                                            <p>Pilih kategori dan kelas untuk melihat preview hasil juara yang sudah final.</p>
                                        </div>
                                    </div>
                                    <div id="hasilJuaraList" class="hasil-ranking-wrap"></div>

                                    <div class="result-section-head">
                                        <div>
                                            <h3>
                                                <i class="fas fa-star" style="color:var(--gold-400);margin-right:6px;"></i>
                                                Hasil MVP — Semua Team
                                            </h3>
                                            <p>Pilih Team/Kota untuk melihat tabel MVP masing-masing team.</p>
                                        </div>
                                    </div>
                                    <div id="hasilMvpList" class="hasil-team-wrap"></div>

                                    <div class="result-section-head">
                                        <div>
                                            <h3>
                                                <i class="fas fa-people-group" style="color:var(--cyan-300);margin-right:6px;"></i>
                                                Hasil Team Champion — Semua Team
                                            </h3>
                                            <p>Setiap Team ditampilkan dalam tabel ringkas yang mengisi horizontal lalu turun ke bawah.</p>
                                        </div>
                                    </div>
                                    <div id="hasilTeamChampionList" class="hasil-team-wrap"></div>
                                </div>
                            </div>
                        </div>
                    </section>

                    <section class="user-page-section js-page-nominasi" data-user-page-section="nominasi">
                        <div class="glass-card" id="nominasiCard">
                            <div class="card-header">
                                <div>
                                    <h2 class="card-title">
                                        <span class="title-icon"><i class="fas fa-clipboard-list"></i></span>
                                        Hasil Nominasi
                                    </h2>
                                    <p class="card-subtitle">Tank yang lolos nominasi (per kategori &amp; kelas) beserta tank yang ditolak.</p>
                                </div>
                                <span class="status-badge" id="nominasiStatusBadge">MENUNGGU</span>
                            </div>
                            <div class="card-body">
                                <div id="nominasiLockedState" style="text-align:center;padding:34px 18px;color:var(--text-mid);">
                                    <div style="width:64px;height:64px;border-radius:50%;display:grid;place-items:center;margin:0 auto 14px;background:var(--glass-2);border:1px solid var(--bd-2);color:var(--gold-400);font-size:24px;">
                                        <i class="fas fa-lock"></i>
                                    </div>
                                    <strong style="display:block;color:var(--text-hi);margin-bottom:6px;">Hasil Nominasi Belum Dibuka</strong>
                                    <span style="font-size:13px;line-height:1.6;">Panitia belum mengirimkan hasil nominasi. Silakan cek kembali nanti.</span>
                                </div>
                                <div id="nominasiLoadingState" style="display:none;text-align:center;padding:30px;color:var(--text-mid);">
                                    <i class="fas fa-spinner fa-spin" style="font-size:22px;"></i>
                                    <div style="margin-top:10px;font-size:13px;">Memuat hasil nominasi...</div>
                                </div>
                                <div id="nominasiContent" style="display:none;">
                                    <div style="display:flex;justify-content:flex-end;margin-bottom:14px;">
                                        <button type="button" class="modal-close-btn" onclick="loadUserNominasi()" style="padding:8px 14px;font-size:12px;"><i class="fas fa-rotate-right" style="margin-right:6px;"></i>Muat Ulang</button>
                                    </div>
                                    <h3 style="font-size:14px;font-weight:900;color:var(--text-hi);margin-bottom:10px;"><i class="fas fa-check-double" style="color:#6EE7B7;margin-right:6px;"></i>Lolos Nominasi</h3>
                                    <div class="nominasi-sheet-wrap" id="nominasiSheetWrap"></div>
                                    <div id="nominasiRejectedWrap" style="margin-top:22px;"></div>
                                </div>
                            </div>
                        </div>
                    </section>

                    <section class="user-page-section js-page-mvp" data-user-page-section="mvp">

                        <!-- ★ Filter dipindah ke DALAM pemilih cepat masing-masing menu (MVP & Team Champion) -->

                        <!-- CARD: MVP REGISTRATION -->
                        <div class="glass-card mvp-card" id="mvpCard">
                            <div class="card-header">
                                <div>
                                    <h2 class="card-title">
                                        <span class="title-icon"><i class="fas fa-star"></i></span>
                                        Pendaftaran MVP
                                    </h2>
                                    <p class="card-subtitle" id="mvpLimitText">
                                        Pilih maksimal {{ $maxMvp }} ikan per gelombang MVP. Pilihan MVP tidak harus dari Team Champion. @if(($mvpSubmitCount ?? 0) > 0)Gelombang terkirim: {{ $mvpSubmitCount }} dari {{ 1 + ($mvpExtraQuota ?? 0) }} akses.@endif
                                    </p>
                                </div>
                                <div class="mvp-badge" id="mvpCountBadge">{{ $mvpBaruCount ?? 0 }}/{{ $maxMvp }} MVP Baru</div>
                            </div>

                            <div class="card-body" id="mvpCardBody" style="padding-top:12px;">
                                <div class="mvp-progress-bar" aria-hidden="true">
                                    <div class="mvp-progress-fill" id="mvpProgressFill" style="width: {{ min(100, (($mvpBaruCount ?? 0) / max(1, $maxMvp)) * 100) }}%"></div>
                                </div>

                                <div id="mvpLockedState" class="mvp-locked-state">
                                    <div class="lock-icon"><i class="fas fa-lock"></i></div>
                                    <strong>Pendaftaran MVP Belum Dibuka</strong>
                                    <span>Tunggu panitia membuka periode pendaftaran MVP.</span>
                                </div>

                                <div id="mvpUnlockedState" style="display:none;">
                                    <!-- ★ Gelombang terkirim + pilihan baru dirender oleh JS di sini -->
                                    <div id="mvpListContainer" style="margin-bottom:8px;"></div>

                                    <div id="mvpEmptyList">
                                        <div class="unlock-icon"><i class="fas fa-lock-open"></i></div>
                                        <strong style="color:var(--gold-300);">Pendaftaran MVP DIBUKA!</strong><br>
                                        <span style="font-size:12px;">Klik <i class="fas fa-star" style="color:var(--gold-400);"></i> pada ikan di daftar cepat di bawah atau di Daftar Ikan Saya.</span>
                                    </div>

                                    <!-- ★ PEMILIH CEPAT: ikon & aksi identik dengan Daftar Ikan Saya -->
                                    <div class="mvp-picker" id="mvpFastPicker" style="display:none;">
                                        <div class="mvp-picker-head">
                                            <span style="font-size:11px;font-weight:900;letter-spacing:.08em;text-transform:uppercase;color:var(--gold-300);"><i class="fas fa-list" style="margin-right:6px;"></i>Pilih Ikan MVP Langsung</span>
                                            <span class="mvp-batch-sub">Klik ikon bintang untuk memilih / membatalkan</span>
                                        </div>

                                        <!-- ★ FILTER MVP: satu kolom dengan pemilih cepat -->
                                        <div class="picker-filter">
                                            <div class="fish-search">
                                                <i class="fas fa-magnifying-glass"></i>
                                                <input type="text" id="mvpFilterSearch" placeholder="Cari nama, kategori, kelas, tank...">
                                            </div>
                                            <select class="fish-filter" id="mvpFilterKategori" aria-label="Filter kategori MVP">
                                                <option value="">Semua Kategori</option>
                                                @foreach(\App\Helpers\Taxonomy::categoryNames() as $namaKat)<option value="{{ $namaKat }}">{{ $namaKat }}</option>@endforeach
                                            </select>
                                            <select class="fish-filter" id="mvpFilterKelas" aria-label="Filter kelas MVP">
                                                <option value="">Semua Kelas</option>
                                                @foreach(\App\Helpers\Taxonomy::classNames() as $namaKelas)<option value="{{ $namaKelas }}">Kelas {{ $namaKelas }}</option>@endforeach
                                            </select>
                                            <select class="fish-filter" id="mvpFilterTank" aria-label="Filter tank MVP">
                                                <option value="">Semua Tank</option>
                                            </select>
                                        </div>
                                        <div id="mvpFilterInfo" style="display:none; padding:0 2px 8px; font-size:11px; font-weight:700; color:var(--cyan-300);"></div>

                                        <div class="mvp-picker-grid" id="mvpPickerGrid"></div>
                                    </div>

                                    <button class="btn-submit-mvp" id="btnSubmitMvp" onclick="confirmSubmitMvp()" style="display:none;">
                                        <i class="fas fa-paper-plane"></i> KIRIM IKAN MVP
                                    </button>

                                    <div id="mvpSubmittedBadge">
                                        <i class="fas fa-circle-check"></i> Data MVP telah dikirim & terkunci permanen
                                    </div>

                                    <div id="mvpQuotaNote" class="mvp-quota-note">
                                        <i class="fas fa-lock" style="margin-top:2px;"></i>
                                        <span>Semua gelombang MVP sudah terkirim. Minta panitia memberi akses gelombang tambahan jika ingin mengirim pilihan MVP baru.</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- CARD: TEAM CHAMPION -->
                        <div class="glass-card mvp-card" id="teamChampionCard" style="margin-top:20px;">
                            <div class="card-header">
                                <div>
                                    <h2 class="card-title">
                                        <span class="title-icon"><i class="fas fa-people-group"></i></span>
                                        Team Champion
                                    </h2>
                                    <p class="card-subtitle">
                                        Pilih maksimal {{ $maxTeamChampion }} ikan untuk Team Champion. Pilihan ini terpisah dari MVP.
                                    </p>
                                </div>
                                <div class="mvp-badge" id="teamChampionCountBadge">
                                    {{ $teamChampionCount }}/{{ $maxTeamChampion }} TC
                                </div>
                            </div>

                            <div class="card-body">
                                <div class="mvp-progress-bar">
                                    <div class="mvp-progress-fill" id="teamChampionProgressFill" style="width: {{ min(100, ($teamChampionCount / max(1, $maxTeamChampion)) * 100) }}%"></div>
                                </div>

                                <div id="teamChampionLockedState">
                                    <div class="lock-icon"><i class="fas fa-lock"></i></div>
                                    <strong>Pendaftaran Team Champion Belum Dibuka</strong>
                                    <span>Tunggu panitia membuka periode pendaftaran Team Champion.</span>
                                </div>

                                <div id="teamChampionUnlockedState" style="display:none;">
                                    <div id="teamChampionListContainer"></div>

                                    <!-- ★ PEMILIH CEPAT Team Champion: ikon & aksi identik dengan Daftar Ikan Saya -->
                                    <div class="mvp-picker" id="tcFastPicker" style="display:none;">
                                        <div class="mvp-picker-head">
                                            <span style="font-size:11px;font-weight:900;letter-spacing:.08em;text-transform:uppercase;color:var(--gold-300);"><i class="fas fa-list" style="margin-right:6px;"></i>Pilih Ikan Team Champion Langsung</span>
                                            <span class="mvp-batch-sub">Klik ikon tim untuk memilih / membatalkan</span>
                                        </div>

                                        <!-- ★ FILTER TEAM CHAMPION: satu kolom dengan pemilih cepat -->
                                        <div class="picker-filter">
                                            <div class="fish-search">
                                                <i class="fas fa-magnifying-glass"></i>
                                                <input type="text" id="tcFilterSearch" placeholder="Cari nama, kategori, kelas, tank...">
                                            </div>
                                            <select class="fish-filter" id="tcFilterKategori" aria-label="Filter kategori Team Champion">
                                                <option value="">Semua Kategori</option>
                                                @foreach(\App\Helpers\Taxonomy::categoryNames() as $namaKat)<option value="{{ $namaKat }}">{{ $namaKat }}</option>@endforeach
                                            </select>
                                            <select class="fish-filter" id="tcFilterKelas" aria-label="Filter kelas Team Champion">
                                                <option value="">Semua Kelas</option>
                                                @foreach(\App\Helpers\Taxonomy::classNames() as $namaKelas)<option value="{{ $namaKelas }}">Kelas {{ $namaKelas }}</option>@endforeach
                                            </select>
                                            <select class="fish-filter" id="tcFilterTank" aria-label="Filter tank Team Champion">
                                                <option value="">Semua Tank</option>
                                            </select>
                                        </div>
                                        <div id="tcFilterInfo" style="display:none; padding:0 2px 8px; font-size:11px; font-weight:700; color:var(--cyan-300);"></div>

                                        <div class="mvp-picker-grid" id="tcPickerGrid"></div>
                                    </div>

                                    <div id="teamChampionEmptyList">
                                        <div class="unlock-icon"><i class="fas fa-lock-open"></i></div>
                                        <strong>Pendaftaran Team Champion DIBUKA!</strong><br>
                                        <span>Klik ikon Team Champion pada ikan Anda di daftar ikan.</span>
                                    </div>

                                    <button type="button" class="btn-submit-mvp" id="btnSubmitTeamChampion" onclick="confirmSubmitTeamChampion()" style="display:none;">
                                        <i class="fas fa-paper-plane"></i>
                                        KIRIM TEAM CHAMPION
                                    </button>

                                    <div id="teamChampionSubmittedBadge">
                                        <i class="fas fa-circle-check"></i> Data Team Champion telah dikirim & terkunci permanen
                                    </div>
                                </div>
                            </div>
                        </div>

                    </section>
                <!-- ========== END KOLOM KIRI ========== -->

                <!-- ========== KOLOM KANAN: MESIN + DAFTAR IKAN ========== -->
                <div class="col-stack">

                    <!-- CARD: MESIN UNDIAN -->
                    <div class="glass-card machine-card js-page-ikan" id="cardMesinUndian">
                        <div class="undian-lock-overlay {{ !$undianOpen ? 'show' : '' }}" id="lockMesinUndian">
                            <div class="lock-visual"><i class="fas fa-lock"></i></div>
                            <div class="lock-title">Mesin Undian Dikunci</div>
                            <div class="lock-desc">Pengundian nomor tank saat ini belum dibuka oleh panitia. Anda tetap bisa mendaftarkan ikan, namun belum bisa melakukan undian.</div>
                            <div class="lock-badge"><i class="fas fa-hourglass-half"></i> Menunggu Panitia Membuka</div>
                        </div>
                        <div class="card-header">
                            <h2 class="card-title">
                                <span class="title-icon"><i class="fas fa-dice"></i></span>
                                Mesin Undian Tank
                            </h2>
                            <span class="status-badge"><span style="font-family:'JetBrains Mono',monospace;">DIGITAL DRAW</span></span>
                        </div>
                        <div class="machine-body">
                            <div class="lcd-screen">
                                <div class="lcd-label">Nomor Aquarium</div>
                                <div class="number-display" id="numberDisplay">--</div>
                                <div class="lcd-info-text" id="lcdInfo">Klik ACAK pada daftar ikan</div>
                            </div>

                            <div id="resetBanner">
                                <i class="fas fa-triangle-exclamation"></i>
                                <span id="resetBannerText"></span>
                            </div>

                            <div style="display:flex; gap:14px; width:100%; padding: 4px 4px 0;">
                                <div style="flex:1; text-align:center; padding:14px 10px; background:var(--glass-2); border:1px solid var(--bd-2); border-radius:14px;">
                                    <div style="font-family:'JetBrains Mono',monospace; font-size:22px; font-weight:800; color:var(--cyan-300); text-shadow:0 0 12px rgba(34,211,238,0.4);">{{ $totalDiundi }}</div>
                                    <div style="font-size:10px; font-weight:700; color:var(--text-mid); letter-spacing:0.14em; text-transform:uppercase; margin-top:4px;">Diundi</div>
                                </div>
                                <div style="flex:1; text-align:center; padding:14px 10px; background:var(--glass-2); border:1px solid var(--bd-2); border-radius:14px;">
                                    <div style="font-family:'JetBrains Mono',monospace; font-size:22px; font-weight:800; color:var(--gold-300); text-shadow:0 0 12px rgba(245,158,11,0.4);">{{ $totalBelumDiundi }}</div>
                                    <div style="font-size:10px; font-weight:700; color:var(--text-mid); letter-spacing:0.14em; text-transform:uppercase; margin-top:4px;">Tersisa</div>
                                </div>
                                <div style="flex:1; text-align:center; padding:14px 10px; background:var(--glass-2); border:1px solid var(--bd-2); border-radius:14px;">
                                    <div style="font-family:'JetBrains Mono',monospace; font-size:22px; font-weight:800; color:#6EE7B7; text-shadow:0 0 12px rgba(16,185,129,0.4);">{{ $progressUndian }}<span style="font-size:14px;">%</span></div>
                                    <div style="font-size:10px; font-weight:700; color:var(--text-mid); letter-spacing:0.14em; text-transform:uppercase; margin-top:4px;">Selesai</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- CARD: DAFTAR IKAN -->
                    <div class="glass-card machine-card js-page-ikan" id="cardDaftarIkan">
                        <div class="card-header">
                            <h2 class="card-title">
                                <span class="title-icon"><i class="fas fa-list"></i></span>
                                Daftar Ikan Saya
                            </h2>
                            <div class="status-badge {{ $totalIkan > 0 ? 'success' : '' }}">
                                {{ $totalIkan > 0 ? $totalDiundi . '/' . $totalIkan . ' DIUNDI' : 'MENUNGGU IKAN' }}
                            </div>
                        </div>

                        <div class="fish-toolbar" style="padding-top:18px;">
                            <div class="fish-search">
                                <i class="fas fa-magnifying-glass"></i>
                                <input type="text" id="fishSearchInput" placeholder="Cari kategori atau kelas ikan...">
                            </div>
                            <select class="fish-filter" id="fishFilterKategori" aria-label="Filter kategori">
                                <option value="">Semua Kategori</option>
                                @foreach(\App\Helpers\Taxonomy::categoryNames() as $namaKat)<option value="{{ $namaKat }}">{{ $namaKat }}</option>@endforeach
                            </select>

                            <select class="fish-filter" id="fishFilterKelas" aria-label="Filter kelas">
                                <option value="">Semua Kelas</option>
                                @foreach(\App\Helpers\Taxonomy::classNames() as $namaKelas)<option value="{{ $namaKelas }}">Kelas {{ $namaKelas }}</option>@endforeach
                                <option value="__no_kelas">Tanpa Kelas</option>
                            </select>

                            <select class="fish-filter" id="fishFilterStatus" aria-label="Filter status">
                                <option value="">Semua Status</option>
                                <option value="diundi">Sudah Diundi</option>
                                <option value="belum">Belum Diundi</option>
                            </select>
                            <button type="button" class="fish-filter" onclick="openImportIkan()" style="cursor:pointer;background:linear-gradient(135deg,#16A34A,#15803D);color:#fff;border:none;font-weight:800;white-space:nowrap;display:inline-flex;align-items:center;gap:6px;">
                                <i class="fas fa-file-excel"></i> Import Excel
                            </button>
                        </div>

                        <div style="padding:0 26px 10px;font-size:11px;color:var(--text-mid);">
                            <i class="fas fa-camera" style="color:var(--cyan-400);margin-right:5px;"></i>
                            Ketuk nama ikan untuk melihat foto yang diunggah juri.
                        </div>

                        <div class="ikan-list-wrapper" id="ikanListWrapper">
                            @if($ikansSaya->count() > 0)
                                <div class="ikan-list" id="ikanListContainer">
                                    @foreach($ikansSaya as $index => $ikan)
                                        <div class="ikan-item" id="ikan-item-{{ $ikan->id }}">
                                            <div class="ikan-item-info">
                                                <h4><i class="fas fa-fish" style="color:var(--blue-400); margin-right:6px;"></i>{{ $ikan->nama_peserta ?? $user->name }}@if($ikan->dibuat_oleh === 'admin')<span class="badge-admin"><i class="fas fa-shield-halved"></i> Admin</span>@endif{!! ($ikan->fotos_count ?? 0) > 0 ? '<span class="foto-badge" title="Foto sudah dikirim"><i class="fas fa-camera"></i> FOTO</span>' : '' !!}</h4>
                                                @php
                                                    $katKelasText = $ikan->kategori;
                                                    if ($ikan->kelas && !in_array($ikan->kategori, ['Bonsai', 'Jumbo'])) {
                                                        $katKelasText = $ikan->kategori . ' - Kelas ' . $ikan->kelas;
                                                    }
                                                @endphp
                                                <p>{{ $katKelasText }}</p>
                                            </div>
                                            <div class="ikan-item-right">
                                                <div class="tank-num {{ $ikan->nomor_tank ? 'filled' : 'empty' }}" id="tank-num-{{ $ikan->id }}">
                                                    {{ $ikan->nomor_tank ?? '--' }}
                                                </div>
                                                @if(!$ikan->nomor_tank)
                                                    <button class="btn-acak-kecil" onclick="mulaiAcak({{ $ikan->id }}, this)" style="{{ $undianOpen ? '' : 'display:none;' }}">
                                                        <i class="fas fa-shuffle"></i> ACAK
                                                    </button>
                                                @else
                                                    <span style="color:var(--green-500); font-size:14px;"><i class="fas fa-circle-check"></i></span>
                                                @endif
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            @else
                                <div class="ikan-empty-state">
                                    <div class="empty-icon"><i class="fas fa-fish"></i></div>
                                    <strong style="color:var(--text); display:block; margin-bottom:4px;">Belum ada ikan terdaftar</strong>
                                    Isi form <em style="color:var(--cyan-300); font-style:normal; font-weight:700;">"Masukkan Data Ikan"</em> di kolom kiri untuk menambahkan ikan kontes Anda.
                                </div>
                            @endif
                        </div>
                    </div>

                </div>
                <!-- ========== END KOLOM KANAN ========== -->

            </div>
        </main>
    </div>

    <!-- ==================== MODAL: SUKSES ==================== -->
    <div class="modal-overlay" id="successModal">
        <div class="modal-card">
            <div class="modal-icon green"><i class="fas fa-check"></i></div>
            <h2 class="modal-title" id="successModalTitle">Berhasil Disimpan!</h2>
            <p class="modal-desc" id="successModalDesc">Profil Anda sudah diperbarui. Sekarang silakan masukkan data ikan yang akan dilombakan.</p>
            <button class="modal-close-btn" onclick="document.getElementById('successModal').classList.remove('show')">Mengerti</button>
        </div>
    </div>

    <!-- ==================== MODAL: KONFIRMASI MVP ==================== -->
    <div class="modal-overlay" id="modalConfirmMvp">
        <div class="modal-card">
            <div class="modal-icon" style="background:linear-gradient(135deg,var(--gold-500),var(--gold-700)); box-shadow:0 12px 30px -8px rgba(245,158,11,.55), inset 0 1px 0 rgba(255,255,255,0.25);">
                <i class="fas fa-paper-plane"></i>
            </div>
            <h2 class="modal-title">Kirim Data MVP?</h2>
            <p class="modal-desc">Pastikan pilihan Anda sudah benar. Ikan yang terdaftar sebagai MVP <b style="color:var(--gold-300);">TIDAK DAPAT DIUBAH ATAU DIHAPUS</b> setelah dikirim.</p>
            <div class="agree-box">
                <input type="checkbox" id="mvpAgree">
                <label for="mvpAgree">Saya mengerti dan menyetujui bahwa data tidak dapat diubah setelah dikirim.</label>
            </div>
            <div class="modal-actions">
                <button class="modal-close-btn" onclick="document.getElementById('modalConfirmMvp').classList.remove('show')">Batal</button>
                <button class="btn-submit-mvp" id="btnConfirmSubmitMvp" onclick="submitMvpIkan()" disabled style="width:auto; margin-top:0; padding: 13px 24px;">
                    <i class="fas fa-paper-plane"></i> Ya, Kirim MVP
                </button>
            </div>
        </div>
    </div>

<!-- ==================== MODAL: FOTO IKAN (MULTI) ==================== -->
    <div class="modal-overlay" id="fotoIkanModal">
        <div class="modal-card" style="max-width:460px;">
            <div class="modal-icon blue"><i class="fas fa-camera"></i></div>
            <h2 class="modal-title">Foto Ikan</h2>
            <p class="modal-desc" id="fotoIkanDesc">Foto ikan Anda (diunggah oleh juri).</p>

            <div id="fotoIkanLoading" style="display:none;padding:34px 16px;text-align:center;color:var(--text-mid);">
                <i class="fas fa-spinner fa-spin" style="font-size:26px;color:var(--cyan-400);"></i>
                <div style="margin-top:10px;font-size:12px;">Memuat foto ikan...</div>
            </div>

            <div id="fotoIkanStatus" style="display:none;margin-bottom:12px;padding:10px 12px;border-radius:12px;font-size:12px;font-weight:700;text-align:left;"></div>

            <div id="fotoIkanGallery" style="display:none;margin-bottom:14px;text-align:left;"></div>

            <!-- Kamera live -->
            <div id="fotoIkanCamera" style="display:none;margin-bottom:14px;">
                <video id="fotoIkanVideo" autoplay playsinline muted style="width:100%;border-radius:16px;border:1px solid var(--bd-2);background:#000;display:block;"></video>
                <div style="display:flex;gap:10px;margin-top:10px;">
                    <button type="button" class="submit-btn" style="flex:1;margin-top:0;" onclick="fotoIkanCapture()"><i class="fas fa-camera" style="margin-right:6px;"></i> Jepret</button>
                    <button type="button" class="modal-close-btn" style="flex:1;" onclick="fotoIkanCancelCamera()">Batal</button>
                </div>
            </div>

            <!-- Antrian foto terpilih sebelum simpan (bisa lebih dari satu) -->
            <div id="fotoIkanPreviewWrap" style="margin-bottom:14px;display:none;"></div>

            <div id="fotoIkanQuota" style="display:none;font-size:11px;color:var(--text-mid);margin-bottom:12px;text-align:left;"></div>

            <div id="fotoIkanFullNote" style="display:none;margin-bottom:14px;padding:12px 14px;border-radius:12px;background:rgba(245,158,11,.08);border:1px solid var(--bd-gold);color:var(--gold-300);font-size:12px;line-height:1.55;text-align:left;">
                <i class="fas fa-circle-check" style="margin-right:6px;"></i> Total foto sudah mencapai batas 3MB. Tidak bisa menambah foto lagi.
            </div>

            <input type="file" id="fotoIkanInputFile" accept="image/jpeg,image/png" style="display:none;">
            <input type="file" id="fotoIkanInputCamera" accept="image/*" capture="environment" style="display:none;">

            <div id="fotoIkanUploadActions" style="display:none;gap:10px;margin-bottom:14px;">
                <button type="button" class="submit-btn" style="flex:1;margin-top:0;" onclick="fotoIkanStartCamera()">
                    <i class="fas fa-camera" style="margin-right:6px;"></i> Ambil Foto
                </button>
                <button type="button" class="modal-close-btn" style="flex:1;" onclick="document.getElementById('fotoIkanInputFile').click()">
                    <i class="fas fa-image" style="margin-right:6px;"></i> Pilih File
                </button>
            </div>

            <div id="fotoIkanFileName" style="display:none;font-size:12px;color:var(--cyan-300);font-weight:700;margin-bottom:14px;text-align:left;"></div>

            <div class="modal-actions">
                <button class="modal-close-btn" onclick="closeFotoIkanModal()">Tutup</button>
                <button class="submit-btn" id="btnUploadFotoIkan" style="width:auto;margin-top:0;padding:12px 22px;display:none;" onclick="kirimFotoIkan()">
                    <i class="fas fa-cloud-arrow-up" style="margin-right:6px;"></i> Simpan Foto
                </button>
            </div>
        </div>
    </div>

    <!-- ==================== MODAL: KONFIRMASI TEAM CHAMPION ==================== -->
    <div class="modal-overlay" id="modalConfirmTeamChampion">
        <div class="modal-card">
            <div class="modal-icon" style="background:linear-gradient(135deg,var(--gold-500),var(--gold-700)); box-shadow:0 12px 30px -8px rgba(245,158,11,.55), inset 0 1px 0 rgba(255,255,255,0.25);">
                <i class="fas fa-paper-plane"></i>
            </div>

            <h2 class="modal-title">Kirim Team Champion?</h2>

            <p class="modal-desc" id="teamChampionConfirmDesc">
                Pastikan pilihan Team Champion Anda sudah benar.
            </p>

            <div class="agree-box">
                <input type="checkbox" id="teamChampionAgree">
                <label for="teamChampionAgree">
                    Saya mengerti dan menyetujui bahwa data Team Champion tidak dapat diubah setelah dikirim.
                </label>
            </div>

            <div class="modal-actions">
                <button class="modal-close-btn" onclick="document.getElementById('modalConfirmTeamChampion').classList.remove('show')">
                    Batal
                </button>

                <button class="btn-submit-mvp" id="btnConfirmSubmitTeamChampion" onclick="submitTeamChampion()" disabled style="width:auto; margin-top:0;">
                    <i class="fas fa-paper-plane"></i> Ya, Kirim
                </button>
            </div>
        </div>
    </div>

    <script>
        /* ============================================================
           BUSINESS LOGIC — TIDAK DIUBAH dari versi asli.
           Hanya ditambah enhancement untuk:
           - Update progress bar MVP visual
           - Search/filter ikan (pure frontend, tidak ubah backend)
           ============================================================ */

        // --- LOGIC PROFIL ---
        const radioPerorangan = document.getElementById('perorangan');
        const radioTeam = document.getElementById('team');
        const labelDetail = document.getElementById('labelDetail');
        const inputDetail = document.getElementById('inputDetail');
        const iconDetail = document.getElementById('iconDetail');

        function updateToggleUI() {
            if (radioTeam.checked) {
                labelDetail.textContent = 'Nama Team / Club';
                inputDetail.placeholder = 'Contoh: Louhan Fanatic Jakarta';
                iconDetail.classList.replace('fa-city', 'fa-shield-halved');
            } else {
                labelDetail.textContent = 'Kota Asal';
                inputDetail.placeholder = 'Contoh: Jakarta';
                iconDetail.classList.replace('fa-shield-halved', 'fa-city');
            }
            // ★ Re-render panel kalau lagi terbuka (combobox tahu sumber data dari getCurrentList())
            if (typeof renderComboPanel === 'function' && comboWrapper && comboWrapper.classList.contains('open')) {
                renderComboPanel(inputDetail.value);
            }
        }
        radioPerorangan.addEventListener('change', updateToggleUI);
        radioTeam.addEventListener('change', updateToggleUI);

                /* ============================================================
        CUSTOM COMBOBOX — Dropdown bergaya untuk Kota/Team
        Data hanya dari user ini sendiri (dikirim dari controller).
        ============================================================ */
        var DAFTAR_KOTA = @json($daftarKota);
        var DAFTAR_TEAM = @json($daftarTeam);

        var comboWrapper = document.getElementById('detailCombobox');
        var comboPanel   = document.getElementById('comboPanel');
        var comboChevron = document.getElementById('comboChevron');

        function getCurrentList() {
            return radioTeam.checked ? DAFTAR_TEAM : DAFTAR_KOTA;
        }

        function escapeHtml(str) {
            return String(str)
                .replace(/&/g, '&amp;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;');
        }

        function esc(str) {
            return escapeHtml(str);
        }

        function renderComboPanel(filter) {
            var list = getCurrentList() || [];
            var q = (filter || '').toLowerCase().trim();
            var filtered = q
                ? list.filter(function(item){ return String(item).toLowerCase().indexOf(q) !== -1; })
                : list;

            var iconClass = radioTeam.checked ? 'fa-shield-halved' : 'fa-city';

            if (filtered.length === 0) {
                var msg = list.length === 0
                    ? 'Belum ada riwayat — ketik untuk tambah baru'
                    : 'Tidak ada hasil — ketik untuk tambah baru';
                comboPanel.innerHTML = '<div class="combo-option empty">' + msg + '</div>';
                return;
            }

            comboPanel.innerHTML = filtered.map(function(item){
                var safe = escapeHtml(item);
                return '<div class="combo-option" data-value="' + safe + '">'
                    + '<i class="fas ' + iconClass + ' opt-icon"></i>'
                    + '<span>' + safe + '</span>'
                    + '</div>';
            }).join('');
        }

        function openCombo() {
            renderComboPanel(inputDetail.value);
            comboWrapper.classList.add('open');
        }
        function closeCombo() {
            comboWrapper.classList.remove('open');
        }

        // Buka saat input fokus / klik
        inputDetail.addEventListener('focus', openCombo);
        inputDetail.addEventListener('click', openCombo);

        // Filter saat user mengetik
        inputDetail.addEventListener('input', function() {
            if (!comboWrapper.classList.contains('open')) comboWrapper.classList.add('open');
            renderComboPanel(this.value);
        });

        // Tombol chevron — toggle
        comboChevron.addEventListener('click', function(e) {
            e.stopPropagation();
            e.preventDefault();
            if (comboWrapper.classList.contains('open')) {
                closeCombo();
            } else {
                inputDetail.focus();
                openCombo();
            }
        });

        // Pilih option
        comboPanel.addEventListener('mousedown', function(e) {
            // mousedown supaya tidak kehilangan fokus duluan
            var opt = e.target.closest('.combo-option');
            if (!opt || opt.classList.contains('empty')) return;
            e.preventDefault();
            inputDetail.value = opt.getAttribute('data-value') || '';
            closeCombo();
        });

        // Tutup saat klik di luar
        document.addEventListener('click', function(e) {
            if (!comboWrapper.contains(e.target)) closeCombo();
        });

        // Tutup saat tekan Escape
        inputDetail.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') { closeCombo(); inputDetail.blur(); }
        });

        function lockProfilForm() {
            document.querySelectorAll('input[name="jenis_keanggotaan"]').forEach(function(r) { r.disabled = true; });
            var tg = document.querySelector('.toggle-group');
            if (tg) { tg.style.opacity = '0.55'; tg.style.pointerEvents = 'none'; }
            var inp = document.getElementById('inputDetail');
            inp.readOnly = true;
            var btn = document.getElementById('submitBtn');
            if (btn) btn.style.display = 'none';
        }

        window.updateSidebarToggleIcon = function(){
            var btnIcon = document.querySelector('.user-mobile-toggle i');

            if(!btnIcon){
                return;
            }

            btnIcon.className = document.body.classList.contains('user-sidebar-open')
                ? 'fas fa-xmark'
                : 'fas fa-bars';
        };

        window.openUserSidebar = function(){
            document.body.classList.add('user-sidebar-open');
            window.updateSidebarToggleIcon();
        };

        window.closeUserSidebar = function(){
            document.body.classList.remove('user-sidebar-open');
            window.updateSidebarToggleIcon();
        };

        window.toggleUserSidebar = function(){
            document.body.classList.toggle('user-sidebar-open');
            window.updateSidebarToggleIcon();
        };

        window.showUserPage = function(page){
            var allowedPages = [
                'overview',
                'profile',
                'ikan',
                'mvp',
                'nominasi',
                'results'
            ];

            if(allowedPages.indexOf(page) === -1){
                page = 'overview';
            }

            document.body.classList.remove(
                'user-page-overview',
                'user-page-profile',
                'user-page-ikan',
                'user-page-mvp',
                'user-page-nominasi',
                'user-page-results'
            );

            document.body.classList.add('user-page-' + page);

            document
                .querySelectorAll('[data-user-page-section]')
                .forEach(function(section){
                    section.classList.toggle(
                        'active',
                        section.getAttribute('data-user-page-section') === page
                    );
                });

            document
                .querySelectorAll('.user-sidebar-item')
                .forEach(function(item){
                    item.classList.toggle(
                        'active',
                        item.dataset.userPage === page
                    );
                });

            var titleMap = {
                overview: 'Ringkasan',
                profile: 'Profil Peserta',
                ikan: 'Daftar Ikan',
                mvp: 'MVP & Team Champion',
                nominasi: 'Nominasi',
                results: 'Hasil Juara'
            };

            var titleEl = document.getElementById('userPageTitleMobile');

            if(titleEl){
                titleEl.textContent = titleMap[page] || 'Ringkasan';
            }

            if(page === 'nominasi' && typeof loadUserNominasi === 'function'){
                loadUserNominasi();
            }

            if(page === 'results' && typeof loadPublicResultsIntoDashboard === 'function'){
                loadPublicResultsIntoDashboard();
            }

            window.closeUserSidebar();
        };

        function loadUserNominasi(){
            var badge = document.getElementById('nominasiStatusBadge');
            var locked = document.getElementById('nominasiLockedState');
            var loading = document.getElementById('nominasiLoadingState');
            var content = document.getElementById('nominasiContent');
            if(!content) return;

            locked.style.display = 'none';
            content.style.display = 'none';
            loading.style.display = 'block';

            apiFetch('/api/user/nominasi-results')
            .then(function(r){ return r.json(); })
            .then(function(d){
                loading.style.display = 'none';

                if(!d || !d.published){
                    locked.style.display = 'block';
                    content.style.display = 'none';
                    if(badge){ badge.textContent = 'MENUNGGU'; badge.className = 'status-badge'; }
                    return;
                }

                if(badge){ badge.textContent = 'DIBUKA'; badge.className = 'status-badge success'; }
                locked.style.display = 'none';
                content.style.display = 'block';

                var wrap = document.getElementById('nominasiSheetWrap');
                var groups = d.groups || [];
                if(groups.length === 0){
                    wrap.innerHTML = '<div class="nom-empty-cell" style="border:1px solid var(--bd-2);border-radius:12px;grid-column:1/-1;">Belum ada tank yang lolos nominasi.</div>';
                } else {
                    var html = '';
                    groups.forEach(function(g){
                        html += '<div class="nom-col">';
                        html += '<div class="nom-col-head"><div class="kat">'+escapeHtml(g.label||'-')+'</div><div class="cnt">'+(g.tanks||[]).length+' tank</div></div>';
                        html += '<div class="nom-col-body">';
                        (g.tanks||[]).forEach(function(t){
                            html += '<div class="nom-tank-cell">'+escapeHtml(String(t.nomor_tank != null ? t.nomor_tank : '—'))+'</div>';
                        });
                        html += '</div></div>';
                    });
                    wrap.innerHTML = html;
                }

                // Bagian "Tank Ditolak" disembunyikan sesuai permintaan
                var rejWrap = document.getElementById('nominasiRejectedWrap');
                if(rejWrap){ rejWrap.innerHTML = ''; }
            })
            .catch(function(){
                loading.style.display = 'none';
                locked.style.display = 'block';
                if(badge){ badge.textContent = 'GAGAL'; badge.className = 'status-badge'; }
            });
        }

        // ★ HELPER: Reset HANYA field ikan (profil TETAP terisi untuk tambah ikan berikutnya)
        function resetIkanFields() {
            // Profil TIDAK direset — biarkan nama_peserta, jenis_keanggotaan, dan detail_anggota tetap terisi
            // agar user bisa langsung tambah ikan berikutnya tanpa isi ulang profil.

            // Reset HANYA field Ikan
            if (ikanKategoriSelect) ikanKategoriSelect.value = '';
            if (ikanKelasSelectEl) ikanKelasSelectEl.value = '';
            resetIkanFormState();
        }

        const formIkan = document.getElementById('formIkan');
        formIkan.addEventListener('submit', function(e) {
            e.preventDefault();

            // ★ VALIDASI PROFIL
            var namaPeserta = document.getElementById('namaPeserta').value.trim();
            var jenisKeanggotaan = document.querySelector('input[name="jenis_keanggotaan"]:checked');
            var detailAnggota = document.getElementById('inputDetail').value.trim();

            if(!namaPeserta){ alert('Isi Nama Peserta terlebih dahulu.'); return; }
            if(!detailAnggota){ alert(document.getElementById('labelDetail').textContent + ' wajib diisi.'); return; }

            // ★ VALIDASI IKAN
            var selectedKategori = ikanKategoriSelect ? ikanKategoriSelect.value : '';
            if(!selectedKategori){ alert('Pilih kategori ikan terlebih dahulu.'); return; }
            var selectedKelas = ikanKelasSelectEl ? ikanKelasSelectEl.value : '';
            if(noKelasKategori.indexOf(selectedKategori) === -1 && !selectedKelas){ alert('Pilih kelas ikan terlebih dahulu.'); return; }

            const btnSubmit = formIkan.querySelector('.submit-btn');
            btnSubmit.disabled = true;
            btnSubmit.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Menyimpan...';

            // ★ STEP 1: SIMPAN PROFIL DULU
            const profilFormData = new FormData();
            profilFormData.append('_token', document.querySelector('meta[name="csrf-token"]').getAttribute('content'));
            profilFormData.append('nama_peserta', namaPeserta);
            profilFormData.append('jenis_keanggotaan', jenisKeanggotaan ? jenisKeanggotaan.value : 'perorangan');
            profilFormData.append('detail_anggota', detailAnggota);

            apiFetch('{{ route("store.registrasi") }}', { method: 'POST', body: profilFormData })
            .then(res => { if (!res.ok) return res.json().then(data => { throw data; }); return res.json(); })
            .then(profilRes => {
                if (!profilRes.success) throw new Error('Profil gagal disimpan');

                // ★ STEP 2: SIMPAN IKAN
                const ikanFormData = new FormData();
                ikanFormData.append('_token', document.querySelector('meta[name="csrf-token"]').getAttribute('content'));
                ikanFormData.append('kategori', selectedKategori);
                if (noKelasKategori.indexOf(selectedKategori) === -1) {
                    ikanFormData.append('kelas', selectedKelas);
                }

                return apiFetch('{{ route("store.ikan") }}', { method: 'POST', body: ikanFormData })
                .then(res => { if (!res.ok) return res.json().then(data => { throw data; }); return res.json(); });
            })
            .then(data => {
                if (data.success) {
                    // Reset HANYA field ikan, profil tetap terisi untuk tambah ikan berikutnya
                    resetIkanFields();

                    let listContainer = document.getElementById('ikanListContainer');
                    let emptyState = document.querySelector('.ikan-empty-state');
                    if (emptyState) emptyState.remove();
                    if (!listContainer) {
                        listContainer = document.createElement('div');
                        listContainer.className = 'ikan-list';
                        listContainer.id = 'ikanListContainer';
                        document.getElementById('ikanListWrapper').appendChild(listContainer);
                    }
                    const newEl = document.createElement('div');
                    newEl.className = 'ikan-item';
                    newEl.id = `ikan-item-${data.ikan.id}`;
                    newEl.innerHTML = `<div class="ikan-item-info"><h4><i class="fas fa-fish" style="color:var(--blue-400); margin-right:6px;"></i>${data.ikan.nama_peserta || namaPeserta}</h4>${kategoriKelasLineHtml(data.ikan.kategori, data.ikan.kelas)}</div><div class="ikan-item-right"><div class="tank-num empty" id="tank-num-${data.ikan.id}">--</div><button class="btn-acak-kecil" onclick="mulaiAcak(${data.ikan.id}, this)" style="${isUndianOpen ? '' : 'display:none;'}"><i class="fas fa-shuffle"></i> ACAK</button></div>`;
                    listContainer.prepend(newEl);
                    currentIkans[data.ikan.id] = { kategori: data.ikan.kelas ? 'Kelas ' + data.ikan.kelas : '', nomor_tank: '--', is_mvp: false };

                    // Tampilkan modal sukses
                    document.getElementById('successModalTitle').textContent = 'Berhasil Disimpan!';
                    document.getElementById('successModalDesc').innerHTML = 'Profil dan data ikan <strong>' + formatKategoriKelas(data.ikan.kategori, data.ikan.kelas) + '</strong> berhasil disimpan.';
                    document.getElementById('successModal').classList.add('show');
                }
            })
            .catch(err => {
                if (err.errors) { 
                    let msg = ''; 
                    Object.values(err.errors).forEach(function(e) { msg += e[0] + '\n'; }); 
                    alert(msg); 
                } else { 
                    alert(err.message || 'Gagal menyimpan data.'); 
                }
            })
            .finally(() => { 
                btnSubmit.disabled = false; 
                btnSubmit.innerHTML = '<i class="fas fa-save" style="margin-right:8px;"></i>SIMPAN'; 
            });
        });

        // --- HELPER: API FETCH MENGGUNAKAN XMLHttpRequest ---
        function apiFetch(url, options = {}) {
            return new Promise(function(resolve, reject) {
                var xhr = new XMLHttpRequest();
                xhr.open(options.method || 'GET', url, true);
                xhr.setRequestHeader('Accept', 'application/json');
                xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
                if (options.method && options.method.toUpperCase() !== 'GET') {
                    var csrfToken = document.querySelector('meta[name="csrf-token"]');
                    if (csrfToken) xhr.setRequestHeader('X-CSRF-TOKEN', csrfToken.getAttribute('content'));
                }
                xhr.withCredentials = true;
                xhr.onload = function() {
                    resolve({
                        ok: xhr.status >= 200 && xhr.status < 300,
                        status: xhr.status,
                        statusText: xhr.statusText,
                        json: function() { return JSON.parse(xhr.responseText); }
                    });
                };
                xhr.onerror = function() { reject(new Error('Network error')); };
                xhr.send(options.body || null);
            });
        }

        // --- REAL-TIME POLLING ---
        let currentIkans = {};
        let isMvpOpen = @json($mvpOpen);
        let currentMvpSubmitted = false;

        // ★ MVP GELOMBANG — status gelombang per peserta (disinkronkan dari server)
        let mvpSubmitCount = {{ (int) ($mvpSubmitCount ?? 0) }};
        let mvpExtraQuota = {{ (int) ($mvpExtraQuota ?? 0) }};

        var isTeamChampionOpen = @json($teamChampionOpen);
        let isTeamChampionSubmitted = false;
        let maxTeamChampion = {{ $maxTeamChampion ?? 35 }};

        let isUndianOpen = {{ $undianOpen ? 'true' : 'false' }};
        let maxMvp = {{ $maxMvp ?? 15 }};

        function getCsrf(){
            var meta = document.querySelector('meta[name="csrf-token"]');
            return meta ? meta.getAttribute('content') : '';
        }

        function userPopupSuccess(title, desc){
            var modalTitle = document.getElementById('successModalTitle');
            var modalDesc = document.getElementById('successModalDesc');
            var modal = document.getElementById('successModal');

            if (modalTitle) modalTitle.textContent = title || 'Berhasil';
            if (modalDesc) modalDesc.innerHTML = desc || '';

            if (modal) {
                modal.classList.add('show');
                return;
            }

            console.log((title || 'Berhasil') + ': ' + (desc || ''));
        }

        function userPopupError(title, desc){
            var modalTitle = document.getElementById('successModalTitle');
            var modalDesc = document.getElementById('successModalDesc');
            var modal = document.getElementById('successModal');

            if (modalTitle) modalTitle.textContent = title || 'Gagal';
            if (modalDesc) {
                modalDesc.innerHTML =
                    '<span style="color:#fca5a5;font-weight:800;">' +
                    escapeHtml(desc || 'Terjadi kesalahan.') +
                    '</span>';
            }

            if (modal) {
                modal.classList.add('show');
                return;
            }

            console.error((title || 'Gagal') + ': ' + (desc || 'Terjadi kesalahan.'));
        }

        function userPopupConfirm(title, desc, yesText, callback){
            var oldModal = document.getElementById('userConfirmModal');
            if (oldModal) oldModal.remove();

            var modal = document.createElement('div');
            modal.id = 'userConfirmModal';
            modal.className = 'modal-overlay show';
            modal.innerHTML =
                '<div class="success-modal" style="max-width:420px;">' +
                    '<div class="success-icon" style="background:linear-gradient(135deg,var(--gold-500),var(--gold-700));">' +
                        '<i class="fas fa-paper-plane"></i>' +
                    '</div>' +
                    '<h3>' + escapeHtml(title || 'Konfirmasi') + '</h3>' +
                    '<p style="line-height:1.65;">' + escapeHtml(desc || '') + '</p>' +
                    '<div style="display:flex;gap:10px;margin-top:18px;">' +
                        '<button type="button" id="btnCancelUserConfirm" class="btn-logout" style="flex:1;justify-content:center;">Batal</button>' +
                        '<button type="button" id="btnOkUserConfirm" class="submit-btn" style="flex:1;margin-top:0;">' + escapeHtml(yesText || 'Ya') + '</button>' +
                    '</div>' +
                '</div>';

            document.body.appendChild(modal);

            document.getElementById('btnCancelUserConfirm').onclick = function(){
                modal.remove();
            };

            document.getElementById('btnOkUserConfirm').onclick = function(){
                modal.remove();
                if (typeof callback === 'function') callback();
            };

            modal.addEventListener('click', function(e){
                if (e.target === modal) modal.remove();
            });
        }

        // ★ FUNGSI: Update visual lock pada card Mesin Undian & Daftar Ikan
        function updateUndianLockUI(isOpen) {
            var lockMesin = document.getElementById('lockMesinUndian');

            if (lockMesin) {
                if (isOpen) { lockMesin.classList.remove('show'); }
                else { lockMesin.classList.add('show'); }
            }

            // ★ Sembunyikan/tampilkan tombol ACAK di daftar ikan
            document.querySelectorAll('.btn-acak-kecil').forEach(function(btn) {
                if (!isOpen) {
                    btn.style.display = 'none';
                } else {
                    btn.style.display = 'inline-flex';
                    btn.disabled = false;
                }
            });
        }
        let pollingInterval = null;
        let auth401Count = 0;
        const MAX_401_RETRY = 5;

        document.querySelectorAll('.ikan-item').forEach(el => {
            const id = el.id.replace('ikan-item-', '');
            const pEl = el.querySelector('.ikan-item-info p');
            const tankEl = el.querySelector('.tank-num');
            if (id && tankEl) {
                currentIkans[id] = {
                    id: parseInt(id, 10),
                    nama_peserta: el.querySelector('.ikan-item-info h4') ? el.querySelector('.ikan-item-info h4').textContent.trim() : '-',
                    kategori: pEl ? pEl.textContent.trim() : '',
                    nomor_tank: tankEl ? tankEl.textContent.trim() : '',
                    is_team_champion: false,
                    is_mvp: false
                };         
            }
        });

        function canShowTeamChampionButton(ikan){
            return isTeamChampionOpen && !isTeamChampionSubmitted && ikan;
        }

        function hasPendingMvp(){
            return Object.values(currentIkans || {}).some(function(i){
                return i && i.is_mvp && (parseInt(i.mvp_batch, 10) || 0) === 0;
            });
        }

        function mvpPendingCount(){
            return Object.values(currentIkans || {}).filter(function(i){
                return i && i.is_mvp && (parseInt(i.mvp_batch, 10) || 0) === 0;
            }).length;
        }

        function canShowMvpButton(ikan){
            // ★ MVP GELOMBANG: tombol bintang tetap ada selama masih ada gelombang
            //   yang bisa dikirim (gelombang awal / kuota tambahan dari admin).
            var canNextRound = (mvpSubmitCount < 1 + mvpExtraQuota) || hasPendingMvp();

            return isMvpOpen
                && (!currentMvpSubmitted || canNextRound)
                && ikan;
        }

        function buildTeamChampionButtonHtml(ikan){
            if (!canShowTeamChampionButton(ikan)) {
                if (isTeamChampionSubmitted && ikan && ikan.is_team_champion) {
                    return '<button class="btn-mvp-star btn-team-champion active" disabled title="Team Champion terkirim"><i class="fas fa-users"></i></button>';
                }
                return '';
            }

            return '<button class="btn-mvp-star btn-team-champion ' + (ikan.is_team_champion ? 'active' : '') + '" onclick="toggleTeamChampionIkan(' + ikan.id + ', this)" title="Pilih Team Champion"><i class="fas fa-users"></i></button>';
        }

        function buildMvpButtonHtml(ikan){
            // Ikan yang sudah terkirim di gelombang → bintang terkunci (nonaktif)
            if (ikan && ikan.is_mvp && (parseInt(ikan.mvp_batch, 10) || 0) >= 1) {
                return '<button class="btn-mvp-star active" disabled style="opacity:0.5;cursor:not-allowed;" title="MVP terkirim (Gelombang ' + (parseInt(ikan.mvp_batch, 10) || 1) + ')"><i class="fas fa-star"></i></button>';
            }

            if (!canShowMvpButton(ikan)) {
                return '';
            }

            return '<button class="btn-mvp-star ' + (ikan.is_mvp ? 'active' : '') + '" onclick="toggleMvp(' + ikan.id + ', this)" title="Daftarkan MVP"><i class="fas fa-star"></i></button>';
        }

        function renderFishActionButtons(){
            renderMvpPickerGrid();
            renderTcpickerGrid();

            Object.keys(currentIkans || {}).forEach(function(id){
                var ikan = currentIkans[id];
                if (!ikan) return;

                var el = document.getElementById('ikan-item-' + id);
                if (!el) return;

                var rightDiv = el.querySelector('.ikan-item-right');
                if (!rightDiv) return;

                rightDiv.querySelectorAll('.btn-team-champion, .btn-mvp-star').forEach(function(btn){
                    btn.remove();
                });

                var wrap = document.createElement('span');
                wrap.innerHTML = buildTeamChampionButtonHtml(ikan) + buildMvpButtonHtml(ikan);

                while (wrap.firstChild) {
                    rightDiv.insertBefore(wrap.firstChild, rightDiv.firstChild);
                }
            });

            // ★ Terapkan kembali filter menu MVP/TC setelah pemilih cepat dirender ulang
            if (typeof applyMvpMenuFilter === 'function') applyMvpMenuFilter();
        }

        function updateTeamChampionUI(){
            var selected = Object.values(currentIkans || {}).filter(function(i){
                return i && i.is_team_champion;
            });

            var count = selected.length;
            var badge = document.getElementById('teamChampionCountBadge');
            var fill = document.getElementById('teamChampionProgressFill');
            var list = document.getElementById('teamChampionListContainer');
            var empty = document.getElementById('teamChampionEmptyList');
            var submitBtn = document.getElementById('btnSubmitTeamChampion');
            var submittedBadge = document.getElementById('teamChampionSubmittedBadge');

            if (badge) badge.textContent = count + '/' + maxTeamChampion + ' TC';
            if (fill) fill.style.width = Math.min(100, (count / Math.max(1, maxTeamChampion)) * 100) + '%';

            if (list) {
                list.innerHTML = '';
                selected.forEach(function(ikan){
                    var row = document.createElement('div');
                    row.className = 'mvp-list-item' + (isTeamChampionSubmitted ? ' locked' : '');
                    row.innerHTML =
                        '<span><i class="fas fa-fish"></i> ' + (ikan.nama_peserta || '-') + ' — ' + (ikan.kategori || '-') + '</span>' +
                        (isTeamChampionSubmitted ? '' : '<button class="mvp-remove" onclick="toggleTeamChampionIkan(' + ikan.id + ')"><i class="fas fa-times"></i></button>');
                    list.appendChild(row);
                });
            }

            if (empty) empty.style.display = count > 0 ? 'none' : 'block';

            if (submitBtn) {
                var canSubmitTeamChampion = isTeamChampionOpen && !isTeamChampionSubmitted && count >= 1 && count <= maxTeamChampion;

                // ★ Sama seperti tombol MVP: hanya MUNCUL saat ada ikan Team Champion yang dipilih
                submitBtn.style.display = canSubmitTeamChampion ? 'flex' : 'none';

                submitBtn.disabled = !canSubmitTeamChampion;
                submitBtn.style.opacity = '1';
                submitBtn.style.cursor = 'pointer';

                submitBtn.innerHTML = isTeamChampionSubmitted
                    ? '<i class="fas fa-lock"></i> TEAM CHAMPION TERKIRIM'
                    : '<i class="fas fa-paper-plane"></i> KIRIM TEAM CHAMPION (' + count + '/' + maxTeamChampion + ')';
            }

            if (submittedBadge) submittedBadge.style.display = isTeamChampionSubmitted ? 'block' : 'none';

            // ★ Terapkan kembali filter menu MVP/TC setelah daftar Team Champion dirender ulang
            if (typeof applyMvpMenuFilter === 'function') applyMvpMenuFilter();
        }

        function updateTeamChampionOpenState(){
            var locked = document.getElementById('teamChampionLockedState');
            var unlocked = document.getElementById('teamChampionUnlockedState');

            if (locked) locked.style.display = isTeamChampionOpen ? 'none' : 'flex';
            if (unlocked) unlocked.style.display = isTeamChampionOpen ? 'block' : 'none';

            updateTeamChampionUI();
            renderFishActionButtons();
        }

        function updateMvpOpenState(){
            var locked = document.getElementById('mvpLockedState');
            var unlocked = document.getElementById('mvpUnlockedState');

            var canUseMvp = isMvpOpen;

            if (locked) locked.style.display = canUseMvp ? 'none' : 'flex';
            if (unlocked) unlocked.style.display = canUseMvp ? 'block' : 'none';

            updateMvpUI();
        }

        function mvpSubmittedTotalCount(){
            return Object.values(currentIkans || {}).filter(function(i){
                return i && i.is_mvp;
            }).length;
        }

        function updateMvpUI(){
            var pending = mvpPendingCount();
            var badge = document.getElementById('mvpCountBadge');
            var fill = document.getElementById('mvpProgressFill');
            var empty = document.getElementById('mvpEmptyList');
            var btn = document.getElementById('btnSubmitMvp');
            var submittedBadge = document.getElementById('mvpSubmittedBadge');
            var quotaNote = document.getElementById('mvpQuotaNote');
            var submittedTotal = mvpSubmittedTotalCount();

            var canNextRound = mvpSubmitCount < 1 + mvpExtraQuota;

            if (badge) badge.textContent = pending + '/' + maxMvp + ' MVP Baru' + (submittedTotal > 0 ? ' • Total ' + submittedTotal : '');
            if (fill) fill.style.width = Math.min(100, (pending / Math.max(1, maxMvp)) * 100) + '%';

            renderMvpListBatches();

            if (empty) empty.style.display = (pending === 0 && canNextRound) ? 'block' : 'none';
            if (btn) btn.style.display = (pending > 0 && canNextRound) ? 'flex' : 'none';
            if (submittedBadge) submittedBadge.style.display = (currentMvpSubmitted && pending === 0 && !canNextRound) ? 'block' : 'none';
            if (quotaNote) quotaNote.style.display = (currentMvpSubmitted && !canNextRound) ? 'flex' : 'none';

            renderFishActionButtons();
        }

        /* ★ Render daftar MVP per gelombang: gelombang terkirim (terkunci) + pilihan baru */
        function renderMvpListBatches(){
            var list = document.getElementById('mvpListContainer');
            if (!list) return;

            var all = Object.values(currentIkans || {}).filter(function(i){ return i && i.is_mvp; });

            var byBatch = {};
            var pending = [];
            all.forEach(function(ikan){
                var b = parseInt(ikan.mvp_batch, 10) || 0;
                if (b >= 1) {
                    if (!byBatch[b]) byBatch[b] = [];
                    byBatch[b].push(ikan);
                } else {
                    pending.push(ikan);
                }
            });

            var html = '';
            Object.keys(byBatch).map(Number).sort(function(a,b){ return a-b; }).forEach(function(b){
                html += '<div class="mvp-batch-group is-locked">'
                    + '<div class="mvp-batch-head">'
                        + '<span class="mvp-batch-title"><i class="fas fa-lock"></i> Gelombang ' + b + ' — TERKIRIM</span>'
                        + '<span class="mvp-batch-sub">' + byBatch[b].length + ' ikan terkunci</span>'
                    + '</div>';
                byBatch[b].forEach(function(ikan){
                    html += '<div class="mvp-list-item locked">'
                        + '<span><i class="fas fa-star" style="color:var(--gold-400);margin-right:6px;"></i>' + escapeHtml(ikan.kategori || '-') + ' (Tank ' + (ikan.nomor_tank || '--') + ')</span>'
                        + '</div>';
                });
                html += '</div>';
            });

            if (pending.length > 0) {
                html += '<div class="mvp-batch-group">'
                    + '<div class="mvp-batch-head">'
                        + '<span class="mvp-batch-title"><i class="fas fa-star" style="color:var(--gold-400);"></i> Pilihan Baru — Gelombang ' + (mvpSubmitCount + 1) + '</span>'
                        + '<span class="mvp-batch-sub">' + pending.length + '/' + maxMvp + ' ikan • belum dikirim</span>'
                    + '</div>';
                pending.forEach(function(ikan){
                    html += '<div class="mvp-list-item">'
                        + '<span><i class="fas fa-star" style="color:var(--gold-400);margin-right:6px;"></i>' + escapeHtml(ikan.kategori || '-') + ' (Tank ' + (ikan.nomor_tank || '--') + ')</span>'
                        + '<button class="mvp-remove" onclick="toggleMvp(' + ikan.id + ')" title="Batal pilih"><i class="fas fa-times"></i></button>'
                        + '</div>';
                });
                html += '</div>';
            }

            list.innerHTML = html;
        }

        /* ★ PEMILIH CEPAT MVP — ikon & aksi identik dengan Daftar Ikan Saya.
           Hanya tampil saat fitur aktif & pendaftaran dibuka + masih ada gelombang. */
        function renderMvpPickerGrid(){
            var grid = document.getElementById('mvpPickerGrid');
            if (!grid) return;

            var pickerOpen = isMvpOpen && ((mvpSubmitCount < 1 + mvpExtraQuota) || hasPendingMvp());
            var wrap = document.getElementById('mvpFastPicker');
            if (wrap) wrap.style.display = pickerOpen ? 'block' : 'none';
            if (!pickerOpen) { grid.innerHTML = ''; return; }

            fillPickerGrid(grid, 'mvp-picker-item-', 'mvp');
        }

        /* ★ PEMILIH CEPAT TEAM CHAMPION — hanya saat pendaftaran TC dibuka */
        function renderTcpickerGrid(){
            var grid = document.getElementById('tcPickerGrid');
            if (!grid) return;

            var pickerOpen = isTeamChampionOpen && !isTeamChampionSubmitted;
            var wrap = document.getElementById('tcFastPicker');
            if (wrap) wrap.style.display = pickerOpen ? 'block' : 'none';
            if (!pickerOpen) { grid.innerHTML = ''; return; }

            fillPickerGrid(grid, 'tc-picker-item-', 'tc');
        }

        function fillPickerGrid(grid, idPrefix, mode){
            var items = Object.values(currentIkans || {}).filter(function(i){ return i && i.id; });

            if (items.length === 0) {
                grid.innerHTML = '<div class="mvp-picker-empty">Belum ada ikan terdaftar. Daftarkan ikan terlebih dahulu di menu Daftar Ikan.</div>';
                return;
            }

            var html = '';
            items.forEach(function(ikan){
                html += '<div class="mvp-picker-item" id="' + idPrefix + ikan.id + '">'
                    + '<div style="min-width:0;">'
                        + '<div style="font-size:12px;font-weight:700;color:var(--text-hi);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">' + escapeHtml(ikan.kategori || '-') + '</div>'
                        + '<div style="font-size:10px;color:var(--text-mid);font-weight:700;letter-spacing:.06em;">TANK ' + (ikan.nomor_tank || '--') + '</div>'
                    + '</div>'
                    + '<div class="ikan-item-right" style="gap:6px;"></div>'
                + '</div>';
            });
            grid.innerHTML = html;

            // Tombol bintang/tim diisi dengan fungsi yang SAMA dengan Daftar Ikan Saya
            Object.keys(currentIkans || {}).forEach(function(id){
                var ikan = currentIkans[id];
                if (!ikan) return;
                var el = document.getElementById(idPrefix + id);
                if (!el) return;
                var rightDiv = el.querySelector('.ikan-item-right');
                if (!rightDiv) return;
                rightDiv.querySelectorAll('.btn-team-champion, .btn-mvp-star').forEach(function(btn){ btn.remove(); });
                var wrapBtn = document.createElement('span');
                wrapBtn.innerHTML = (mode === 'tc')
                    ? buildTeamChampionButtonHtml(ikan)
                    : buildMvpButtonHtml(ikan);
                while (wrapBtn.firstChild) rightDiv.insertBefore(wrapBtn.firstChild, rightDiv.firstChild);
            });
        }

        function renderComponentSubtotals(items, totalPoint){
            if (!items) return '';

            var order = [
                'overall',
                'head',
                'face',
                'body',
                'marking',
                'pearl',
                'color',
                'finnage'
            ];

            var totalNumber = parseFloat(totalPoint || 0);
            var totalText = Number.isInteger(totalNumber)
                ? String(totalNumber)
                : totalNumber.toFixed(2).replace(/\.00$/, '');

            var cards = [];

            /* Kartu tambahan: Total Point seluruh komponen */
            cards.push(
                '<div style="' +
                    'padding:8px 10px;' +
                    'border:1px solid rgba(245,158,11,.40);' +
                    'border-radius:10px;' +
                    'background:rgba(245,158,11,.08);' +
                '">' +
                    '<div style="' +
                        'font-size:9px;' +
                        'color:var(--gold-300);' +
                        'font-weight:900;' +
                        'text-transform:uppercase;' +
                        'letter-spacing:.08em;' +
                    '">Total Point</div>' +
                    '<div style="' +
                        'font-family:JetBrains Mono,monospace;' +
                        'font-size:15px;' +
                        'color:var(--gold-300);' +
                        'font-weight:900;' +
                        'margin-top:3px;' +
                    '">' + escapeHtml(totalText) + '</div>' +
                '</div>'
            );

            order.forEach(function(key){
                var row = items[key];
                if (!row) return;

                cards.push(
                    '<div style="' +
                        'padding:8px 10px;' +
                        'border:1px solid var(--bd-2);' +
                        'border-radius:10px;' +
                        'background:rgba(255,255,255,.035);' +
                    '">' +
                        '<div style="' +
                            'font-size:9px;' +
                            'color:var(--text-low);' +
                            'font-weight:900;' +
                            'text-transform:uppercase;' +
                            'letter-spacing:.08em;' +
                        '">' + escapeHtml(row.label || key) + '</div>' +
                        '<div style="' +
                            'font-family:JetBrains Mono,monospace;' +
                            'font-size:15px;' +
                            'color:var(--cyan-300);' +
                            'font-weight:900;' +
                            'margin-top:3px;' +
                        '">' + escapeHtml(String(row.value ?? 0)) + '</div>' +
                    '</div>'
                );
            });

            return '<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(92px,1fr));gap:8px;margin-top:12px;">' +
                cards.join('') +
            '</div>';
        }

        var _publicResultsLoaded = false;

        var publicResultsDashboardData = {
            results: [],
            mvp: [],
            teamChampion: [],
            activeGroup: '',
            activeMvpTeamIndex: 0
        };

        function publicResultGroupKey(item){
            return item.group_key || (
                (item.kategori || '-') + '|' + (item.kelas || '-')
            );
        }

        function publicResultGroupLabel(item){
            if(item.group_label){
                return item.group_label;
            }

            var kategori = item.kategori || '-';
            var kelas = item.kelas || '-';

            if(
                kategori === 'Bonsai' ||
                kategori === 'Jumbo' ||
                kelas === '-' ||
                kelas === ''
            ){
                return kategori;
            }

            return kategori + ' - Kelas ' + kelas;
        }

        function publicTeamLabel(item){
            var label = String(
                item.asal_label ||
                item.detail_anggota ||
                ''
            ).trim();

            return label || 'Tanpa Team/Kota';
        }

        function formatPublicPoint(value){
            var number = parseFloat(value || 0);

            if(Number.isInteger(number)){
                return String(number);
            }

            return number.toFixed(2).replace(/\.00$/, '');
        }

        function getPublicResultGroups(items){
            var groups = {};

            (items || []).forEach(function(item){
                var key = publicResultGroupKey(item);

                if(!groups[key]){
                    groups[key] = {
                        key: key,
                        label: publicResultGroupLabel(item)
                    };
                }
            });

            return Object.keys(groups)
                .map(function(key){
                    return groups[key];
                })
                .sort(function(a, b){
                    return a.label.localeCompare(b.label);
                });
        }

        function setDashboardResultGroup(groupKey){
            publicResultsDashboardData.activeGroup = groupKey;
            renderDashboardRankingPreview();
        }

        function renderDashboardRankingPreview(){
            var list = document.getElementById('hasilJuaraList');
            var results = publicResultsDashboardData.results || [];

            if(!list){
                return;
            }

            if(!results.length){
                list.innerHTML =
                    '<div style="padding:16px;border:1px solid var(--bd-2);border-radius:14px;background:var(--glass-2);color:var(--text-mid);font-size:13px;text-align:center;">' +
                        'Belum ada data hasil juara.' +
                    '</div>';
                return;
            }

            var groups = getPublicResultGroups(results);

            if(
                !publicResultsDashboardData.activeGroup ||
                !groups.some(function(group){
                    return group.key === publicResultsDashboardData.activeGroup;
                })
            ){
                publicResultsDashboardData.activeGroup = groups[0].key;
            }

            var activeGroup = publicResultsDashboardData.activeGroup;

            var selectedResults = results
                .filter(function(item){
                    return publicResultGroupKey(item) === activeGroup;
                })
                .sort(function(a, b){
                    return (parseInt(a.position, 10) || 99999) -
                        (parseInt(b.position, 10) || 99999);
                });

            var activeLabel = groups.find(function(group){
                return group.key === activeGroup;
            });

            var chips = groups.map(function(group){
                var activeClass = group.key === activeGroup ? ' active' : '';

                return '<button type="button" class="result-group-chip' + activeClass + '"' +
                    ' data-group="' + escapeHtml(group.key) + '"' +
                    ' onclick="setDashboardResultGroup(this.dataset.group)">' +
                    escapeHtml(group.label) +
                '</button>';
            }).join('');

            var cards = selectedResults.map(function(result){
                var asalText = result.asal_label || result.detail_anggota || '-';
                var finalPoint = result.final_rank_point || result.rank_point || 0;

                return '<article class="result-preview-card">' +
                    '<div class="result-preview-top">' +
                        '<div class="result-preview-name">' +
                            '<strong>' + escapeHtml(result.nama_peserta || '-') + '</strong>' +
                            '<span>' + escapeHtml(asalText) + '</span>' +
                            '<span>' +
                                escapeHtml(publicResultGroupLabel(result)) +
                                ' · Tank ' +
                                escapeHtml(String(result.nomor_tank || '-')) +
                            '</span>' +
                            ((Array.isArray(result.bonus_names) && result.bonus_names.length) ?
                                '<span class="result-bonus-badges">' +
                                    result.bonus_names.map(function(nm){
                                        return '<span class="result-bonus-badge"><i class="fas fa-gift"></i> ' + escapeHtml(nm) + '</span>';
                                    }).join('') +
                                '</span>' : '') +
                        '</div>' +
                        '<div class="result-preview-rank">' +
                            '<small>Juara</small>' +
                            '<b>' + escapeHtml(String(result.position || '-')) + '</b>' +
                            '<span>' + formatPublicPoint(finalPoint) + ' pts</span>' +
                        '</div>' +
                    '</div>' +
                    '<details class="ranking-detail">' +
                        '<summary>Lihat rincian point</summary>' +
                        renderComponentSubtotals(
                            result.component_subtotals,
                            result.total_point ?? result.point ?? 0
                        ) +
                    '</details>' +
                '</article>';
            }).join('');

            list.innerHTML =
                '<div class="result-group-picker" aria-label="Pilih kategori dan kelas hasil juara">' +
                    chips +
                '</div>' +
                '<div class="result-preview-info">' +
                    '<strong>' + escapeHtml(activeLabel ? activeLabel.label : '-') + '</strong>' +
                    '<span>' + selectedResults.length + ' ikan final</span>' +
                '</div>' +
                '<div class="result-preview-grid">' + cards + '</div>';
        }

        function groupPublicMvpByTeam(items){
            var teams = {};

            (items || []).forEach(function(item){
                var teamName = publicTeamLabel(item);

                if(!teams[teamName]){
                    teams[teamName] = {
                        name: teamName,
                        items: []
                    };
                }

                teams[teamName].items.push(item);
            });

            return Object.keys(teams)
                .map(function(key){
                    var team = teams[key];

                    team.items.sort(function(a, b){
                        return (parseInt(a.position, 10) || 99999) -
                            (parseInt(b.position, 10) || 99999);
                    });

                    return team;
                })
                .sort(function(a, b){
                    return a.name.localeCompare(b.name);
                });
        }

        function setDashboardMvpTeam(index){
            publicResultsDashboardData.activeMvpTeamIndex =
                Math.max(0, parseInt(index, 10) || 0);

            renderDashboardMvpByTeam();
        }

        function renderDashboardMvpByTeam(){
            var mvpList = document.getElementById('hasilMvpList');
            var teams = groupPublicMvpByTeam(publicResultsDashboardData.mvp || []);

            if(!mvpList){
                return;
            }

            if(!teams.length){
                mvpList.innerHTML =
                    '<div style="padding:16px;border:1px solid var(--bd-2);border-radius:14px;background:var(--glass-2);color:var(--text-mid);font-size:13px;text-align:center;">' +
                        'Belum ada data MVP.' +
                    '</div>';
                return;
            }

            var activeIndex = parseInt(
                publicResultsDashboardData.activeMvpTeamIndex,
                10
            );

            if(
                isNaN(activeIndex) ||
                activeIndex < 0 ||
                activeIndex >= teams.length
            ){
                activeIndex = 0;
            }

            publicResultsDashboardData.activeMvpTeamIndex = activeIndex;

            var activeTeam = teams[activeIndex];

            var chips = teams.map(function(team, index){
                var activeClass = index === activeIndex ? ' active' : '';

                return '<button type="button" ' +
                    'class="result-group-chip' + activeClass + '" ' +
                    'onclick="setDashboardMvpTeam(' + index + ')">' +
                    escapeHtml(team.name) +
                    ' <span style="opacity:.7;">(' + team.items.length + ')</span>' +
                '</button>';
            }).join('');

            var rows = activeTeam.items
                .slice()
                .sort(function(a, b){
                    var groupCompare = publicResultGroupLabel(a)
                        .localeCompare(publicResultGroupLabel(b));

                    if(groupCompare !== 0){
                        return groupCompare;
                    }

                    return (parseInt(a.position, 10) || 99999) -
                        (parseInt(b.position, 10) || 99999);
                })
                .map(function(item, index){
                    var point = item.final_rank_point || item.rank_point || 0;

                    return '<tr>' +
                        '<td class="mvp-no">' + (index + 1) + '</td>' +
                        '<td>' + escapeHtml(item.nama_peserta || '-') + '</td>' +
                        '<td class="mvp-kategori">' +
                            escapeHtml(publicResultGroupLabel(item)) +
                        '</td>' +
                        '<td style="text-align:center;font-family:JetBrains Mono,monospace;">' +
                            escapeHtml(String(item.nomor_tank || '-')) +
                        '</td>' +
                        '<td class="mvp-juara">' +
                            escapeHtml(String(item.position || '-')) +
                        '</td>' +
                        '<td class="mvp-rank-point">' +
                            formatPublicPoint(point) +
                        '</td>' +
                    '</tr>';
                }).join('');

            mvpList.innerHTML =
                '<div class="result-group-picker" aria-label="Pilih Team atau Kota MVP">' +
                    chips +
                '</div>' +

                '<div class="mvp-team-summary">' +
                    '<div>' +
                        '<strong>' + escapeHtml(activeTeam.name) + '</strong>' +
                        '<span>' +
                            activeTeam.items.length +
                            ' ikan MVP pada Team/Kota ini' +
                        '</span>' +
                    '</div>' +
                    '<div class="mvp-team-summary-badge">' +
                        activeTeam.items.length +
                    '</div>' +
                '</div>' +

                '<div class="mvp-team-table-wrap">' +
                    '<table class="mvp-team-table">' +
                        '<thead>' +
                            '<tr>' +
                                '<th style="text-align:center;">No</th>' +
                                '<th>Peserta</th>' +
                                '<th>Kategori</th>' +
                                '<th style="text-align:center;">Tank</th>' +
                                '<th style="text-align:center;">Juara</th>' +
                                '<th style="text-align:right;">Rank Pt</th>' +
                            '</tr>' +
                        '</thead>' +
                        '<tbody>' + rows + '</tbody>' +
                    '</table>' +
                '</div>';
        }

        function renderDashboardTeamChampion(){
            var tcList = document.getElementById('hasilTeamChampionList');

            var teams = (publicResultsDashboardData.teamChampion || [])
                .slice()
                .sort(function(a, b){
                    return (parseInt(a.position, 10) || 99999) -
                        (parseInt(b.position, 10) || 99999);
                });

            if(!tcList){
                return;
            }

            if(!teams.length){
                tcList.innerHTML =
                    '<div style="padding:16px;border:1px solid var(--bd-2);border-radius:14px;background:var(--glass-2);color:var(--text-mid);font-size:13px;text-align:center;">' +
                        'Belum ada data Team Champion.' +
                    '</div>';

                return;
            }

            tcList.innerHTML =
                '<div class="team-champion-grid">' +

                teams.map(function(team){
                    var fishes = (team.ikans || [])
                        .slice()
                        .sort(function(a, b){
                            var finalCompare =
                                Number(!!b.is_final) - Number(!!a.is_final);

                            if(finalCompare !== 0){
                                return finalCompare;
                            }

                            return parseFloat(b.final_rank_point || 0) -
                                parseFloat(a.final_rank_point || 0);
                        });

                    /*
                    * total_ikan = semua ikan Team Champion yang dikirim.
                    * total_ikan_final = yang sudah final dan memiliki rank point.
                    */
                    var totalTerdaftar = parseInt(
                        team.total_ikan || fishes.length || 0,
                        10
                    );

                    var totalFinal = parseInt(team.total_ikan_final, 10);

                    if(isNaN(totalFinal)){
                        totalFinal = fishes.filter(function(item){
                            return item.is_final === true;
                        }).length;
                    }

                    var rows = fishes.map(function(item){
                        var pointHtml = item.is_final === false
                            ? '<span style="color:var(--text-low);font-family:inherit;font-size:10px;">Tidak Masuk Nominasi </span>'
                            : formatPublicPoint(item.final_rank_point || 0) + ' pts';

                        return '<tr>' +
                            '<td class="tc-tank">Tank ' +
                                escapeHtml(String(item.nomor_tank || '-')) +
                            '</td>' +

                            '<td class="tc-category">' +
                                escapeHtml(publicResultGroupLabel(item)) +
                            '</td>' +

                            '<td class="tc-point">' +
                                pointHtml +
                            '</td>' +
                        '</tr>';
                    }).join('');

                    return '<article class="team-champion-card">' +

                        '<div class="team-champion-card-head">' +
                            '<div>' +
                                '<h4>' +
                                    escapeHtml(team.detail_anggota || 'Tanpa Team') +
                                '</h4>' +

                                '<p>' +
                                    totalTerdaftar +
                                    ' ikan terdaftar · ' +
                                    totalFinal +
                                    ' ikan final dinilai' +
                                '</p>' +
                            '</div>' +

                            '<div class="team-champion-position">' +
                                '<small>Rank</small>' +
                                '<b>' +
                                    escapeHtml(String(team.position || '-')) +
                                '</b>' +
                            '</div>' +
                        '</div>' +

                        '<div class="team-champion-metrics">' +
                            '<div class="team-champion-metric">' +
                                '<span>Total Rank Point</span>' +
                                '<b>' +
                                    formatPublicPoint(team.total_rank_point || 0) +
                                '</b>' +
                            '</div>' +

                            '<div class="team-champion-metric is-cyan">' +
                                '<span>Ikan Terdaftar</span>' +
                                '<b>' +
                                    totalTerdaftar +
                                '</b>' +
                            '</div>' +
                        '</div>' +

                        '<div class="team-champion-table-wrap">' +
                            '<table class="team-champion-table">' +
                                '<thead>' +
                                    '<tr>' +
                                        '<th>Tank</th>' +
                                        '<th>Kategori / Kelas</th>' +
                                        '<th style="text-align:right;">Rank Pt</th>' +
                                    '</tr>' +
                                '</thead>' +

                                '<tbody>' +
                                    rows +
                                '</tbody>' +
                            '</table>' +
                        '</div>' +

                    '</article>';
                }).join('') +

                '</div>';
        }

        function renderHasilJuara(response){
            // Hasil Juara kini global (semua team), dimuat dari endpoint khusus (sekali).
            if (_publicResultsLoaded) return;
            _publicResultsLoaded = true;
            loadPublicResultsIntoDashboard();
        }

        function loadPublicResultsIntoDashboard(){
            var badge = document.getElementById('hasilJuaraStatusBadge');
            var locked = document.getElementById('hasilJuaraLockedState');
            var unlockedBox = document.getElementById('hasilJuaraUnlockedState');
            var totalIkan = document.getElementById('hasilTotalIkan');
            var totalMvp = document.getElementById('hasilTotalMvp');
            var list = document.getElementById('hasilJuaraList');
            var mvpList = document.getElementById('hasilMvpList');
            var tcList = document.getElementById('hasilTeamChampionList');
            if (!badge || !locked || !unlockedBox) return;

            fetch('/api/user/public-results?_t=' + Date.now(), { headers:{'Accept':'application/json','X-Requested-With':'XMLHttpRequest'} })
            .then(function(r){ return r.ok ? r.json() : null; })
            .then(function(d){
                if (!d || !d.published) {
                    badge.textContent = 'TERKUNCI'; badge.className = 'status-badge';
                    locked.style.display = 'block'; unlockedBox.style.display = 'none';
                    return;
                }
                badge.textContent = 'DIBUKA'; badge.className = 'status-badge success';
                locked.style.display = 'none'; unlockedBox.style.display = 'block';

                var results = Array.isArray(d.results) ? d.results : [];
                var mvp = Array.isArray(d.mvp) ? d.mvp : [];
                var tc = Array.isArray(d.team_champion) ? d.team_champion : [];

                publicResultsDashboardData.results = results;
                publicResultsDashboardData.mvp = mvp;
                publicResultsDashboardData.teamChampion = tc;

                if (totalIkan) {
                    totalIkan.textContent = results.length;
                }

                if (totalMvp) {
                    totalMvp.textContent = mvp.length;
                }

                renderDashboardRankingPreview();
                renderDashboardMvpByTeam();
                renderDashboardTeamChampion();

                loadMyPiagamDashboard();
            })
            .catch(function(){ /* diamkan: badge tetap apa adanya */ });
        }

        function loadMyPiagamDashboard(){
            var wrap = document.getElementById('hasilPiagamWrap');
            var list = document.getElementById('hasilPiagamList');
            if (!wrap || !list) return;

            fetch('/api/user/my-piagam?_t=' + Date.now(), { headers:{'Accept':'application/json','X-Requested-With':'XMLHttpRequest'} })
            .then(function(r){ return r.ok ? r.json() : null; })
            .then(function(d){
                var items = (d && Array.isArray(d.piagams)) ? d.piagams : [];
                if (items.length === 0) { wrap.style.display = 'none'; list.innerHTML = ''; return; }
                wrap.style.display = 'block';

                var html = '<div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:14px;">';
                items.forEach(function(pg){
                    var title = pg.judul || pg.original_name || ('Piagam #'+pg.id);
                    var meta = [];
                    if (pg.kategori) meta.push(escapeHtml(pg.kategori));
                    if (pg.kelas) meta.push('Kelas '+escapeHtml(pg.kelas));
                    var metaLine = meta.length ? '<div style="font-size:10px;color:var(--text-low);margin-top:2px;">'+meta.join(' &bull; ')+'</div>' : '';

                    var preview = pg.is_pdf
                        ? '<div style="height:150px;display:grid;place-items:center;background:var(--glass-2);border-bottom:1px solid var(--bd-2);color:var(--gold-400);font-size:34px;"><i class="fas fa-file-pdf"></i></div>'
                        : '<a href="'+pg.view_url+'" target="_blank" rel="noopener"><img src="'+pg.view_url+'" alt="'+escapeHtml(title)+'" style="width:100%;height:150px;object-fit:cover;display:block;border-bottom:1px solid var(--bd-2);"></a>';

                    html += '<div style="border:1px solid var(--bd-2);border-radius:12px;overflow:hidden;background:var(--glass-1);">'
                        + preview
                        + '<div style="padding:10px 12px;">'
                            + '<div style="font-size:12px;font-weight:800;color:var(--text-hi);line-height:1.3;">'+escapeHtml(title)+'</div>'
                            + metaLine
                            + '<div style="display:flex;gap:8px;margin-top:10px;">'
                                + '<a href="'+pg.view_url+'" target="_blank" rel="noopener" style="flex:1;text-align:center;font-size:10px;font-weight:800;padding:7px 8px;border-radius:8px;background:var(--glass-3);border:1px solid var(--bd-2);color:var(--text-mid);text-decoration:none;"><i class="fas fa-eye"></i> Lihat</a>'
                                + '<a href="'+pg.download_url+'" style="flex:1;text-align:center;font-size:10px;font-weight:800;padding:7px 8px;border-radius:8px;background:linear-gradient(135deg,var(--gold-500),var(--gold-700));border:none;color:#fff;text-decoration:none;"><i class="fas fa-download"></i> Unduh</a>'
                            + '</div>'
                        + '</div>'
                    + '</div>';
                });
                html += '</div>';
                list.innerHTML = html;
            })
            .catch(function(){ wrap.style.display = 'none'; });
        }

        function updateRegistrationLimitTexts() {
            var mvpText = document.getElementById('mvpLimitText');
            if (mvpText) {
                mvpText.textContent =
                    'Pilih maksimal ' + maxMvp + ' ikan per gelombang MVP. Pilihan MVP tidak harus dari Team Champion. '
                    + 'Gelombang terkirim: ' + mvpSubmitCount + ' dari ' + (1 + mvpExtraQuota) + ' akses.';
            }

            var teamText = document.getElementById('teamChampionLimitText');
            if (teamText) {
                teamText.textContent =
                    'Pilih maksimal ' + maxTeamChampion + ' ikan untuk Team Champion. Pilihan ini terpisah dari MVP.';
            }
        }

        function pollIkans() {
            if (auth401Count >= MAX_401_RETRY) return;

            apiFetch('/api/user/my-ikans')
            .then(function(r) {
                if (r.status === 401) {
                    auth401Count++;
                    console.warn('Auth 401 count:', auth401Count, '- Session mungkin tidak valid');
                    if (auth401Count >= MAX_401_RETRY) {
                        console.error('Session expired confirmed - redirecting to login');
                        window.location.href = '/login';
                    }
                    return null;
                }
                auth401Count = 0;
                if (r.status === 419) {
                    console.warn('CSRF token mismatch - reloading page');
                    window.location.reload();
                    return null;
                }
                if (!r.ok) { throw new Error('Server error: ' + r.status); }
                return r.json();
            })
            .then(function(response) {
                if (!response) return;

                renderHasilJuara(response);

                const data = response.ikans || [];
                const resetInfo = response.reset_info;
                const mvpOpen = !!response.mvp_open;
                const mvpSubmitted = !!response.mvp_submitted;

                const teamChampionOpen = !!response.team_champion_open;
                const teamChampionSubmitted = !!response.team_champion_submitted;

                if (response.max_mvp) maxMvp = parseInt(response.max_mvp, 10) || maxMvp;
                if (response.max_team_champion) maxTeamChampion = parseInt(response.max_team_champion, 10) || maxTeamChampion;

                // ★ MVP GELOMBANG — sinkronkan status gelombang dari server
                if (typeof response.mvp_submit_count === 'number') mvpSubmitCount = response.mvp_submit_count;
                if (typeof response.mvp_extra_quota === 'number') mvpExtraQuota = response.mvp_extra_quota;

                updateRegistrationLimitTexts();

                isMvpOpen = mvpOpen;
                currentMvpSubmitted = mvpSubmitted;

                isTeamChampionOpen = teamChampionOpen;
                isTeamChampionSubmitted = teamChampionSubmitted;            

                if (response.tank_range_max) tankDrawMax = response.tank_range_max;

                // ★ UPDATE STATUS MESIN UNDIAN
                const undianOpen = response.undian_open ?? true;
                if (undianOpen !== isUndianOpen) {
                    isUndianOpen = undianOpen;
                    updateUndianLockUI(isUndianOpen);
                }

                updateTeamChampionOpenState();
                updateMvpOpenState();
                renderFishActionButtons();

                let mvpCount = 0;
                let mvpListHtml = '';
                let hasResetIkan = false;
                let listContainer = document.getElementById('ikanListContainer');
                let emptyState = document.querySelector('.ikan-empty-state');

                if (!listContainer && data.length > 0) {
                    if (emptyState) emptyState.remove();
                    listContainer = document.createElement('div');
                    listContainer.className = 'ikan-list';
                    listContainer.id = 'ikanListContainer';
                    document.getElementById('ikanListWrapper').appendChild(listContainer);
                }

                data.forEach(ikan => {
                    if(ikan.is_mvp) {
                        mvpCount++;
                    }

                    let existingEl = document.getElementById(`ikan-item-${ikan.id}`);
                    if (!existingEl) {
                        if (!listContainer) return;
                        const badge = ikan.dibuat_oleh === 'admin' ? '<span class="badge-admin"><i class="fas fa-shield-halved"></i> Admin</span>' : '';
                        const tempIkanForButton = {
                            id: ikan.id,
                            nama_peserta: ikan.nama_peserta,
                            kategori: formatKategoriKelas(ikan.kategori, ikan.kelas),
                            nomor_tank: ikan.nomor_tank ?? '--',
                            is_team_champion: !!ikan.is_team_champion,
                            is_mvp: !!ikan.is_mvp
                        };

                        const teamChampionBtnHtml = buildTeamChampionButtonHtml(tempIkanForButton);
                        const mvpBtnHtml = buildMvpButtonHtml(tempIkanForButton);
                        const newEl = document.createElement('div');
                        newEl.className = 'ikan-item';
                        newEl.id = `ikan-item-${ikan.id}`;
                        newEl.style.animation = 'cardEntry 0.5s ease both';
                        const acakBtnHtml = !ikan.nomor_tank ? `<button class="btn-acak-kecil" onclick="mulaiAcak(${ikan.id}, this)" style="${isUndianOpen ? '' : 'display:none;'}"><i class="fas fa-shuffle"></i> ACAK</button>` : `<span style="color:var(--green-500); font-size:14px;"><i class="fas fa-circle-check"></i></span>`;
                        const fotoBadge = ikan.has_foto ? ' <span class="foto-badge" title="Foto sudah dikirim"><i class="fas fa-camera"></i> FOTO</span>' : '';
                        newEl.innerHTML = `<div class="ikan-item-info"><h4><i class="fas fa-fish" style="color:var(--blue-400); margin-right:6px;"></i>${ikan.nama_peserta || document.getElementById('namaPeserta').value} ${badge}${fotoBadge}</h4>${kategoriKelasLineHtml(ikan.kategori, ikan.kelas)}</div><div class="ikan-item-right">${teamChampionBtnHtml}${mvpBtnHtml}<div class="tank-num ${ikan.nomor_tank ? 'filled' : 'empty'}" id="tank-num-${ikan.id}">${ikan.nomor_tank ?? '--'}</div>${acakBtnHtml}</div>`;
                        listContainer.prepend(newEl);
                        currentIkans[ikan.id] = {
                            id: ikan.id,
                            nama_peserta: ikan.nama_peserta,
                            kategori: formatKategoriKelas(ikan.kategori, ikan.kelas),
                            kategori_asli: ikan.kategori ?? '',
                            kelas: ikan.kelas ?? null,
                            nomor_tank: ikan.nomor_tank ?? '--',
                            is_team_champion: !!ikan.is_team_champion,
                            is_mvp: !!ikan.is_mvp
                        };
                    } else {
                        if (!currentIkans[ikan.id]) {
                            currentIkans[ikan.id] = {
                                id: ikan.id,
                                nama_peserta: ikan.nama_peserta,
                                kategori: '',
                                kategori_asli: ikan.kategori ?? '',
                                kelas: ikan.kelas ?? null,
                                nomor_tank: '--',
                                is_team_champion: false,
                                is_mvp: false
                            };
                        }
                        const currentTank = ikan.nomor_tank ?? '--';

                        var infoDiv = existingEl.querySelector('.ikan-item-info');
                        var existingH4 = infoDiv ? infoDiv.querySelector('h4') : null;
                        var existingP = infoDiv ? infoDiv.querySelector('p') : null;

                        if (existingH4) {
                            var badgeHtml = ikan.dibuat_oleh === 'admin' ? ' <span class="badge-admin"><i class="fas fa-shield-halved"></i> Admin</span>' : '';
                            var fotoBadgeHtml = ikan.has_foto ? ' <span class="foto-badge" title="Foto sudah dikirim"><i class="fas fa-camera"></i> FOTO</span>' : '';
                            existingH4.innerHTML = '<i class="fas fa-fish" style="color:var(--blue-400); margin-right:6px;"></i>' + (ikan.nama_peserta || document.getElementById('namaPeserta').value) + badgeHtml + fotoBadgeHtml;
                        }

                        var kategoriKelasText = formatKategoriKelas(ikan.kategori, ikan.kelas);
                        if (existingP) {
                            existingP.textContent = kategoriKelasText;
                        } else if (infoDiv) {
                            var newP = document.createElement('p');
                            newP.textContent = kategoriKelasText;
                            infoDiv.appendChild(newP);
                        }
                        currentIkans[ikan.id].kategori = kategoriKelasText;

                        currentIkans[ikan.id].id = ikan.id;
                        currentIkans[ikan.id].nama_peserta = ikan.nama_peserta;
                        currentIkans[ikan.id].is_team_champion = !!ikan.is_team_champion;
                        currentIkans[ikan.id].is_mvp = !!ikan.is_mvp;
                        currentIkans[ikan.id].mvp_batch = parseInt(ikan.mvp_batch, 10) || 0;

                        if (currentIkans[ikan.id].is_mvp !== ikan.is_mvp && isMvpOpen) {
                            let mvpBtn = existingEl.querySelector('.btn-mvp-star');
                            if(mvpBtn) {
                                if(ikan.is_mvp) mvpBtn.classList.add('active'); else mvpBtn.classList.remove('active');
                            }
                            currentIkans[ikan.id].is_mvp = ikan.is_mvp;
                        }

                        if (currentIkans[ikan.id].nomor_tank !== '--' && currentTank === '--') {
                            hasResetIkan = true;
                            const tankEl = document.getElementById(`tank-num-${ikan.id}`);
                            if (tankEl) {
                                tankEl.textContent = '--';
                                tankEl.classList.remove('filled');
                                tankEl.classList.add('empty');
                                let checkmark = existingEl.querySelector('.fa-circle-check');
                                if (checkmark) {
                                    const parent = checkmark.closest('span') || checkmark.parentElement;
                                    if (parent) parent.outerHTML = `<button class="btn-acak-kecil" onclick="mulaiAcak(${ikan.id}, this)" style="${isUndianOpen ? '' : 'display:none;'}"><i class="fas fa-shuffle"></i> ACAK</button>`;
                                }
                            }
                            currentIkans[ikan.id].nomor_tank = '--';
                        } else if (currentIkans[ikan.id].nomor_tank !== currentTank && currentTank !== '--') {
                            const tankEl = document.getElementById(`tank-num-${ikan.id}`);
                            if (tankEl) {
                                tankEl.textContent = currentTank;
                                tankEl.classList.remove('empty');
                                tankEl.classList.add('filled');
                                let btn = existingEl.querySelector('.btn-acak-kecil');
                                if (btn) btn.outerHTML = '<span style="color:var(--green-500); font-size:14px;"><i class="fas fa-circle-check"></i></span>';
                            }
                            currentIkans[ikan.id].nomor_tank = currentTank;
                        }
                    }
                });

                // ★ MVP GELOMBANG — UI MVP (gelombang terkirim + pilihan baru + pemilih cepat)
                //   dirender terpusat lewat updateMvpOpenState() → updateMvpUI()
                updateMvpOpenState();

                const banner = document.getElementById('resetBanner');
                if (hasResetIkan && resetInfo && resetInfo.reason) {
                    banner.style.display = 'flex';
                    document.getElementById('resetBannerText').innerHTML = `Nomor tank Anda telah direset oleh panitia. Alasan: <strong style="color:#fff;">${resetInfo.reason}</strong>`;
                }

                const total = data.length;
                const undi = data.filter(i => i.nomor_tank).length;
                const statusBadge = document.querySelector('.status-badge');
                if (statusBadge) {
                    statusBadge.textContent = total > 0 ? `${undi}/${total} DIUNDI` : 'MENUNGGU IKAN';
                    statusBadge.className = 'status-badge ' + (total > 0 ? 'success' : '');
                }

                // Re-apply filter setelah polling update
                // Re-apply filter setelah polling update
                if (typeof applyFishFilter === 'function') {
                    applyFishFilter();
                }
            })
            .catch(function(err) {
                console.error('Polling error:', err);
            });
        }

        // ★ INIT LOCK UI SEGERA (tanpa tunggu polling)
        updateUndianLockUI(isUndianOpen);

        // ★ INIT UI MVP & TEAM CHAMPION SEGERA (tanpa tunggu polling 3 detik)
        updateTeamChampionOpenState();
        updateMvpOpenState();

        setTimeout(function() {
            console.log('Starting polling...');
            pollIkans();
            pollingInterval = setInterval(pollIkans, 5000);
        }, 3000);

        document.addEventListener('visibilitychange', function() {
            if (document.hidden) {
                if (pollingInterval) { clearInterval(pollingInterval); pollingInterval = null; }
            } else {
                if (auth401Count < MAX_401_RETRY && !pollingInterval) {
                    pollIkans();
                    pollingInterval = setInterval(pollIkans, 5000);
                }
            }
        });

        // --- LOGIC TOGGLE MVP ---
        function toggleMvp(ikanId, btnElement) {
            if (!btnElement || btnElement.disabled) return;
            btnElement.disabled = true;

            const formData = new FormData();
            formData.append('_token', getCsrf());
            formData.append('ikan_id', ikanId);

            apiFetch('/api/toggle-mvp-ikan', {
                method: 'POST',
                body: formData
            })
            .then(normalizeApiJson)
            .then(function(data){
                if (!data.success) throw data;

                if (!currentIkans[ikanId]) currentIkans[ikanId] = { id: parseInt(ikanId, 10) };

                currentIkans[ikanId].id = parseInt(ikanId, 10);
                currentIkans[ikanId].is_mvp = !!data.is_mvp;

                updateMvpOpenState();
                renderFishActionButtons();

                userPopupSuccess(
                    data.is_mvp ? 'MVP Ditambahkan' : 'MVP Dihapus',
                    data.message || 'Data MVP berhasil diperbarui.'
                );

                pollIkans();
            })
            .catch(function(e){
                userPopupError('Gagal', e.message || 'Gagal mengubah status MVP.');
            })
            .finally(function(){
                btnElement.disabled = false;
            });
        }

        // --- RANGE UNDIAN (DEFAULT) ---
        let tankDrawMax = 1000;

        // --- HIDE KELAS UNTUK BONSAI/JUMBO ---
        var noKelasKategori = @json(\App\Helpers\Taxonomy::noKelasNames());
        var ikanKategoriSelect = document.getElementById('ikanKategoriSelect');
        var ikanKelasWrap = document.getElementById('ikanKelasWrap');
        var ikanKelasSelectEl = document.getElementById('ikanKelasSelect');

        function resetIkanFormState() {
            if(ikanKelasWrap) ikanKelasWrap.style.display = '';
            if(ikanKelasSelectEl) ikanKelasSelectEl.value = '';
        }

        // ═══════════ IMPORT IKAN VIA EXCEL (USER) ═══════════
        var _importIkanFile = null;
        function openImportIkan(){
            var m = document.getElementById('userImportModal');
            if(!m){
                m = document.createElement('div');
                m.id = 'userImportModal';
                m.style.cssText = 'position:fixed;inset:0;z-index:99999;display:flex;align-items:center;justify-content:center;padding:16px;background:rgba(3,7,18,.82);backdrop-filter:blur(6px);';
                m.innerHTML =
                    '<div style="width:100%;max-width:560px;max-height:90vh;overflow:auto;background:linear-gradient(180deg,#0b1220,#0a0f1c);border:1px solid rgba(255,255,255,.12);border-radius:20px;box-shadow:0 25px 60px -15px rgba(0,0,0,.7);">'
                    + '<div style="display:flex;align-items:center;justify-content:space-between;padding:16px 20px;border-bottom:1px solid rgba(255,255,255,.08);">'
                        + '<h3 style="margin:0;font-size:15px;font-weight:800;color:#e5edff;"><i class="fas fa-file-excel" style="color:#4ade80;margin-right:6px;"></i> Import Ikan dari Excel</h3>'
                        + '<button onclick="closeImportIkan()" style="background:rgba(255,255,255,.06);border:1px solid rgba(255,255,255,.12);color:#cbd5e1;width:34px;height:34px;border-radius:9px;cursor:pointer;"><i class="fas fa-xmark"></i></button>'
                    + '</div>'
                    + '<div style="padding:18px 20px;">'
                        + '<div style="font-size:12px;color:#94a3b8;line-height:1.6;margin-bottom:12px;">Kolom Excel: <b style="color:#e5edff;">Nama</b>, <b style="color:#e5edff;">Nama Team / Club</b>, <b style="color:#e5edff;">Kategori</b>, <b style="color:#e5edff;">Kelas</b>, <b style="color:#e5edff;">Nomor Tank</b>. Kategori/kelas boleh huruf kecil (mis. <i>cencu, a</i>). Peserta hasil import otomatis jadi <b style="color:#e5edff;">TEAM</b>. <b style="color:#fca5a5;">Jika ada satu saja yang salah/bentrok, tidak ada data yang tersimpan.</b>'
                            + '<div style="margin-top:8px;"><a href="/api/user/import-template" style="color:#67e8f9;font-weight:700;text-decoration:underline;"><i class="fas fa-download"></i> Download Template</a></div>'
                        + '</div>'
                        + '<div onclick="document.getElementById(\'userImportFile\').click()" style="border:2px dashed rgba(255,255,255,.18);border-radius:12px;padding:26px 14px;text-align:center;cursor:pointer;background:rgba(255,255,255,.03);">'
                            + '<i class="fas fa-cloud-arrow-up" style="font-size:26px;color:#64748b;"></i>'
                            + '<div id="userImportLabel" style="font-size:12px;color:#94a3b8;font-weight:600;margin-top:8px;">Klik untuk pilih file (.xlsx / .xls / .csv)</div>'
                            + '<input type="file" id="userImportFile" accept=".xlsx,.xls,.csv" style="display:none;" onchange="onUserImportFile(this)">'
                        + '</div>'
                        + '<div id="userImportResult" style="display:none;margin-top:14px;"></div>'
                    + '</div>'
                    + '<div style="display:flex;justify-content:flex-end;gap:10px;padding:14px 20px;border-top:1px solid rgba(255,255,255,.08);">'
                        + '<button onclick="closeImportIkan()" style="padding:10px 16px;border-radius:10px;background:rgba(255,255,255,.06);border:1px solid rgba(255,255,255,.12);color:#cbd5e1;font-weight:700;cursor:pointer;">Tutup</button>'
                        + '<button id="userImportSubmit" onclick="submitImportIkan()" style="padding:10px 18px;border-radius:10px;background:linear-gradient(135deg,#16A34A,#15803D);border:none;color:#fff;font-weight:800;cursor:pointer;"><i class="fas fa-upload"></i> Import Sekarang</button>'
                    + '</div>'
                    + '</div>';
                document.body.appendChild(m);
                m.addEventListener('click', function(e){ if(e.target === m) closeImportIkan(); });
            }
            _importIkanFile = null;
            var lbl=document.getElementById('userImportLabel'); if(lbl) lbl.textContent='Klik untuk pilih file (.xlsx / .xls / .csv)';
            var res=document.getElementById('userImportResult'); if(res){ res.style.display='none'; res.innerHTML=''; }
            m.style.display='flex';
        }
        function closeImportIkan(){ var m=document.getElementById('userImportModal'); if(m) m.style.display='none'; }
        function onUserImportFile(input){
            if(input.files && input.files[0]){
                _importIkanFile = input.files[0];
                var lbl=document.getElementById('userImportLabel');
                if(lbl) lbl.innerHTML='<i class="fas fa-file-excel" style="color:#4ade80;"></i> '+_importIkanFile.name;
            }
        }
        function submitImportIkan(){
            if(!_importIkanFile){ alert('Pilih file Excel terlebih dahulu.'); return; }
            var btn=document.getElementById('userImportSubmit');
            var old=btn.innerHTML; btn.disabled=true; btn.innerHTML='<i class="fas fa-spinner fa-spin"></i> Mengimpor...';
            var res=document.getElementById('userImportResult'); res.style.display='none';
            var fd=new FormData();
            fd.append('_token', getCsrf());
            fd.append('file', _importIkanFile);
            fetch('/api/user/import-ikan', {method:'POST', headers:{'X-Requested-With':'XMLHttpRequest','Accept':'application/json'}, body:fd})
            .then(function(r){ return r.json().then(function(d){ return d; }); })
            .then(function(d){
                if(d.success){
                    res.innerHTML='<div style="background:rgba(16,185,129,.1);border:1px solid rgba(16,185,129,.35);border-radius:11px;padding:14px 16px;color:#6ee7b7;font-size:13px;font-weight:700;"><i class="fas fa-check-circle"></i> '+d.message+'</div>';
                    res.style.display='block';
                    setTimeout(function(){ location.reload(); }, 1400);
                    return;
                }
                var html='<div style="background:rgba(239,68,68,.1);border:1px solid rgba(239,68,68,.35);border-radius:11px;padding:14px 16px;">'
                    +'<div style="font-size:13px;font-weight:800;color:#fca5a5;margin-bottom:'+((d.errors&&d.errors.length)?'8px':'0')+';"><i class="fas fa-triangle-exclamation"></i> '+(d.message||'Import gagal.')+'</div>';
                if(d.errors && d.errors.length){
                    html+='<div style="font-size:11.5px;color:#fecaca;line-height:1.7;max-height:220px;overflow:auto;">';
                    var mx=Math.min(d.errors.length,50);
                    for(var i=0;i<mx;i++){ html+='<div>• '+String(d.errors[i]).replace(/</g,'&lt;')+'</div>'; }
                    if(d.errors.length>50) html+='<div style="opacity:.7;font-style:italic;">... dan '+(d.errors.length-50)+' lainnya</div>';
                    html+='</div>';
                }
                html+='</div>';
                res.innerHTML=html; res.style.display='block';
            })
            .catch(function(){ res.innerHTML='<div style="background:rgba(239,68,68,.1);border:1px solid rgba(239,68,68,.35);border-radius:11px;padding:14px 16px;color:#fca5a5;font-size:13px;">Koneksi error. Coba lagi.</div>'; res.style.display='block'; })
            .finally(function(){ btn.disabled=false; btn.innerHTML=old; });
        }

        function openModalIkan() {
            resetIkanFormState();
            var el = document.getElementById('inlineFormIkan');
            el.style.display = el.style.display === 'block' ? 'none' : 'block';
        }

        function kategoriKelasLineHtml(kategori, kelas) {
            if (noKelasKategori.indexOf(kategori) !== -1 || !kelas) return '<p>' + kategori + '</p>';
            return '<p>' + kategori + ' - Kelas ' + kelas + '</p>';
        }

        function formatKategoriKelas(kategori, kelas) {
            if (noKelasKategori.indexOf(kategori) !== -1 || !kelas) return kategori;
            return kategori + ' - Kelas ' + kelas;
        }

        if(ikanKategoriSelect && ikanKelasWrap){
            ikanKategoriSelect.addEventListener('change', function(){
                if(noKelasKategori.indexOf(this.value) !== -1){
                    if(ikanKelasSelectEl) ikanKelasSelectEl.value = '';
                    ikanKelasWrap.style.display = 'none';
                } else {
                    ikanKelasWrap.style.display = '';
                }
            });
        }

        // --- LOGIC MESIN UNDIAN ---
        const numberDisplay = document.getElementById('numberDisplay');
        const lcdInfo = document.getElementById('lcdInfo');

        function mulaiAcak(ikanId, btnElement) {
            if (btnElement.disabled) return;
            if (!isUndianOpen) {
                alert('Mesin undian belum dibuka oleh panitia. Silakan tunggu.');
                return;
            }
            btnElement.disabled = true;
            btnElement.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
            lcdInfo.textContent = 'Sedang mengundi...';
            numberDisplay.classList.add('rolling');
            numberDisplay.classList.remove('final');
            var maxForAnim = tankDrawMax || 1000;
            var rolling = true;
            var rollTimer = setInterval(function() {
                numberDisplay.textContent = Math.floor(Math.random() * maxForAnim) + 1;
            }, 40);
            var formData = new FormData();
            formData.append('_token', document.querySelector('meta[name="csrf-token"]').getAttribute('content'));
            formData.append('ikan_id', ikanId);
            apiFetch('{{ route("api.acak.tank.user") }}', { method: 'POST', body: formData })
            .then(function(res) { return res.json(); })
            .then(function(data) {
                if (!data.success) throw new Error(data.message || 'Gagal mengacak nomor.');
                var finalNumber = data.nomor_tank;
                rolling = false;
                clearInterval(rollTimer);
                var slowSteps = 8;
                var slowIndex = 0;
                function slowRoll() {
                    slowIndex++;
                    var progress = slowIndex / slowSteps;
                    var spread = Math.max(0, Math.round(50 * (1 - progress)));
                    var minN = Math.max(1, finalNumber - spread);
                    var maxN = finalNumber + spread;
                    var shown = Math.floor(Math.random() * (maxN - minN + 1)) + minN;
                    if (slowIndex >= slowSteps) shown = finalNumber;
                    numberDisplay.textContent = shown;
                    if (slowIndex >= slowSteps) {
                        numberDisplay.classList.remove('rolling');
                        numberDisplay.classList.add('final');
                        lcdInfo.textContent = 'Berhasil!';
                        var tankNumEl = document.getElementById('tank-num-' + ikanId);
                        if (tankNumEl) {
                            tankNumEl.textContent = finalNumber;
                            tankNumEl.classList.remove('empty');
                            tankNumEl.classList.add('filled');
                        }
                        btnElement.outerHTML = '<span style="color:var(--green-500); font-size:14px;"><i class="fas fa-circle-check"></i></span>';
                        setTimeout(function() {
                            numberDisplay.textContent = '--';
                            numberDisplay.classList.remove('final');
                            lcdInfo.textContent = 'Klik ACAK pada daftar ikan';
                        }, 2500);
                    } else {
                        var delay = 100 + (progress * progress * 250);
                        setTimeout(slowRoll, delay);
                    }
                }
                slowRoll();
            })
            .catch(function(err) {
                rolling = false;
                clearInterval(rollTimer);
                numberDisplay.textContent = '--';
                numberDisplay.classList.remove('rolling');
                var errorMsg = err.message || 'Terjadi kesalahan';
                if (errorMsg.indexOf('NOMOR TANK PENUH') !== -1) {
                    lcdInfo.textContent = 'Nomor tank penuh';
                    alert('⚠️ ' + errorMsg);
                } else {
                    lcdInfo.textContent = 'Gagal';
                    alert('Gagal mengacak: ' + errorMsg);
                }
                pollIkans();
                setTimeout(function() {
                    var checkBtn = document.querySelector('#ikan-item-' + ikanId + ' .btn-acak-kecil');
                    if (checkBtn) {
                        checkBtn.disabled = false;
                        checkBtn.innerHTML = '<i class="fas fa-shuffle"></i> ACAK';
                    }
                }, 600);
            });
        }

        document.getElementById('mvpAgree').addEventListener('change', function() {
            document.getElementById('btnConfirmSubmitMvp').disabled = !this.checked;
        });

        function confirmSubmitMvp() {
            // ★ Kirim hanya pilihan BARU (belum masuk gelombang terkirim)
            var count = mvpPendingCount();

            if (count < 1) {
                userPopupError('Belum Ada Ikan', 'Pilih minimal 1 ikan MVP baru sebelum mengirim.');
                return;
            }

            if (count > maxMvp) {
                userPopupError('Melebihi Batas', 'MVP maksimal ' + maxMvp + ' ikan per gelombang. Saat ini terpilih ' + count + ' ikan.');
                return;
            }

            if (mvpSubmitCount >= 1 + mvpExtraQuota) {
                userPopupError('Kuota Habis', 'Semua gelombang MVP sudah terkirim. Minta panitia memberi akses gelombang tambahan.');
                return;
            }

            document.getElementById('mvpAgree').checked = false;
            document.getElementById('btnConfirmSubmitMvp').disabled = true;
            document.getElementById('modalConfirmMvp').classList.add('show');
        }

        function submitMvpIkan() {
            var btn = document.getElementById('btnConfirmSubmitMvp');
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Mengirim...';

            var formData = new FormData();
            formData.append('_token', document.querySelector('meta[name="csrf-token"]').getAttribute('content'));

            apiFetch('/api/submit-mvp-ikan', { method: 'POST', body: formData })
            .then(res => res.json())
            .then(data => {
                if(data.success) {
                    document.getElementById('modalConfirmMvp').classList.remove('show');
                    var modalTitle = document.getElementById('successModalTitle');
                    var modalDesc = document.getElementById('successModalDesc');
                    if(modalTitle) modalTitle.textContent = 'Gelombang MVP Terkirim!';
                    if(modalDesc) modalDesc.innerHTML = (data.message || 'Pilihan ikan MVP berhasil dikirim') + ' <b style="color:var(--gold-300);">TERKUNCI</b>.'
                        + ((1 + mvpExtraQuota) > mvpSubmitCount ? ' Masih ada sisa akses gelombang — Anda bisa memilih ikan MVP baru lagi.' : ' Minta panitia memberi akses gelombang tambahan untuk mengirim pilihan baru.');
                    document.getElementById('successModal').classList.add('show');
                    pollIkans();
                } else {
                    alert(data.message || 'Gagal mengirim data MVP.');
                }
            })
            .catch(() => alert('Terjadi kesalahan jaringan.'))
            .finally(() => { btn.disabled = false; btn.innerHTML = '<i class="fas fa-paper-plane"></i> Ya, Kirim MVP'; });
        }

        /* ============================================================
           ENHANCEMENT: Pure-frontend search & filter pada daftar ikan
           (Tidak mengubah API atau business logic - hanya CSS display)
           ============================================================ */
        function applyFishFilter() {
            var q = (document.getElementById('fishSearchInput') || {}).value || '';
            var katFilter = (document.getElementById('fishFilterKategori') || {}).value || '';
            var kelasFilter = (document.getElementById('fishFilterKelas') || {}).value || '';
            var stsFilter = (document.getElementById('fishFilterStatus') || {}).value || '';

            q = q.toLowerCase().trim();

            document.querySelectorAll('.ikan-item').forEach(function(el) {
                var h4 = el.querySelector('.ikan-item-info h4');
                var pEl = el.querySelector('.ikan-item-info p');
                var tank = el.querySelector('.tank-num');

                var titleText = h4 ? h4.textContent : '';
                var infoText = pEl ? pEl.textContent : '';
                var fullText = (titleText + ' ' + infoText).toLowerCase();

                var infoLower = infoText.toLowerCase();

                var matchSearch = !q || fullText.indexOf(q) !== -1;

                var matchKat = !katFilter ||
                    infoLower.indexOf(katFilter.toLowerCase()) !== -1;

                var kelasValue = '__no_kelas';
                var kelasMatch = infoText.match(/kelas\s*([A-E])/i);

                if (kelasMatch && kelasMatch[1]) {
                    kelasValue = kelasMatch[1].toUpperCase();
                }

                var matchKelas = !kelasFilter ||
                    (kelasFilter === '__no_kelas'
                        ? kelasValue === '__no_kelas'
                        : kelasValue === kelasFilter);

                var isDiundi = tank && !tank.classList.contains('empty');

                var matchSts = !stsFilter ||
                    (stsFilter === 'diundi' && isDiundi) ||
                    (stsFilter === 'belum' && !isDiundi);

                el.style.display = (matchSearch && matchKat && matchKelas && matchSts) ? '' : 'none';
            });
        }

        /* ============================================================
           ★ FILTER PER MENU — MVP & TEAM CHAMPION
           Filter berada DI DALAM pemilih cepat masing-masing menu,
           tepat di bawah "Klik ikon bintang/tim untuk memilih / membatalkan".
           ============================================================ */
        function pickerReadFilter(prefix){
            var qEl  = document.getElementById(prefix + 'Search');
            var kEl  = document.getElementById(prefix + 'Kategori');
            var klEl = document.getElementById(prefix + 'Kelas');
            var tEl  = document.getElementById(prefix + 'Tank');

            return {
                q:     ((qEl && qEl.value) || '').toLowerCase().trim(),
                kat:   (kEl && kEl.value) || '',
                kelas: (klEl && klEl.value) || '',
                tank:  (tEl && tEl.value) || '',
                els:   { q: qEl, k: kEl, kl: klEl, t: tEl }
            };
        }

        function pickerSyncTankOptions(prefix){
            var selEl = document.getElementById(prefix + 'Tank');
            if (!selEl) return;

            var prev = selEl.value;
            var tanks = [];
            Object.values(currentIkans || {}).forEach(function(i){
                var t = (i && i.nomor_tank !== undefined && i.nomor_tank !== null) ? String(i.nomor_tank) : '';
                if (t && t !== '--' && tanks.indexOf(t) === -1) tanks.push(t);
            });
            tanks.sort(function(a,b){
                var na = parseInt(a,10) || 0, nb = parseInt(b,10) || 0;
                return na !== nb ? na - nb : a.localeCompare(b);
            });

            var html = '<option value="">Semua Tank</option>';
            tanks.forEach(function(t){
                html += '<option value="' + escapeHtml(t) + '">Tank ' + escapeHtml(t) + '</option>';
            });
            selEl.innerHTML = html;

            if (prev && tanks.indexOf(prev) !== -1) selEl.value = prev;
        }

        // Cocokkan satu ikan (dari currentIkans) dengan filter
        function pickerIkanMatches(ikan, f){
            if (!ikan) return false;

            var nama    = String(ikan.nama_peserta || '').toLowerCase();
            var katAsli = String(ikan.kategori_asli || '').toLowerCase();
            var katForm = String(ikan.kategori || '').toLowerCase();
            var kelasI  = String(ikan.kelas || '').toLowerCase();
            var tankI   = String(ikan.nomor_tank === undefined || ikan.nomor_tank === null ? '--' : ikan.nomor_tank).toLowerCase();

            var matchQ = !f.q || (nama + ' ' + katAsli + ' ' + katForm + ' ' + kelasI + ' tank ' + tankI).indexOf(f.q) !== -1;

            var matchKat = !f.kat ||
                katAsli === f.kat.toLowerCase() ||
                (katAsli === '' && katForm.indexOf(f.kat.toLowerCase()) !== -1);

            var matchKelas = !f.kelas ||
                (f.kelas === '__no_kelas'
                    ? kelasI === ''
                    : kelasI === f.kelas.toLowerCase());

            var matchTank = !f.tank || tankI === f.tank.toLowerCase();

            return matchQ && matchKat && matchKelas && matchTank;
        }

        // Cocokkan teks baris daftar (nama — kategori / kategori (Tank X))
        function pickerTextMatches(text, f){
            var t = String(text || '').toLowerCase();

            var matchQ = !f.q || t.indexOf(f.q) !== -1;
            var matchKat = !f.kat || t.indexOf(f.kat.toLowerCase()) !== -1;

            var matchKelas = !f.kelas ||
                (f.kelas === '__no_kelas'
                    ? !/kelas\s*[a-z0-9]/i.test(t)
                    : t.indexOf('kelas ' + f.kelas.toLowerCase()) !== -1);

            var matchTank = !f.tank || t.indexOf('tank ' + f.tank.toLowerCase()) !== -1;

            return matchQ && matchKat && matchKelas && matchTank;
        }

        function pickerFilterInfo(infoId, adaFilter, shown, total){
            var infoEl = document.getElementById(infoId);
            if (!infoEl) return;

            if (adaFilter) {
                infoEl.style.display = 'block';
                infoEl.innerHTML = shown > 0
                    ? '<i class="fas fa-filter"></i> Menampilkan ' + shown + ' dari ' + total + ' ikan'
                    : '<i class="fas fa-circle-exclamation"></i> Tidak ada ikan yang cocok dengan filter';
            } else {
                infoEl.style.display = 'none';
                infoEl.innerHTML = '';
            }
        }

        // ★ FILTER MENU MVP — pemilih cepat MVP + daftar gelombang MVP
        function applyMvpPickerFilter(){
            pickerSyncTankOptions('mvpFilter');
            var f = pickerReadFilter('mvpFilter');
            var adaFilter = !!(f.q || f.kat || f.kelas || f.tank);
            var shown = 0, total = 0;

            document.querySelectorAll('#mvpPickerGrid .mvp-picker-item').forEach(function(el){
                var id = (el.id || '').replace(/^mvp-picker-item-/, '');
                var ikan = currentIkans[id];

                var match = ikan
                    ? pickerIkanMatches(ikan, f)
                    : pickerTextMatches(el.textContent, f);

                total++;
                if (match) shown++;
                el.style.display = match ? '' : 'none';
            });

            document.querySelectorAll('#mvpListContainer .mvp-list-item').forEach(function(el){
                var match = pickerTextMatches(el.textContent, f);
                total++;
                if (match) shown++;
                el.style.display = match ? '' : 'none';
            });

            // Sembunyikan grup gelombang yang seluruh isinya tersaring
            document.querySelectorAll('#mvpListContainer .mvp-batch-group').forEach(function(grp){
                var items = grp.querySelectorAll('.mvp-list-item');
                var adaTampil = false;
                items.forEach(function(it){ if (it.style.display !== 'none') adaTampil = true; });
                grp.style.display = (items.length === 0 || adaTampil) ? '' : 'none';
            });

            pickerFilterInfo('mvpFilterInfo', adaFilter, shown, total);
        }

        // ★ FILTER MENU TEAM CHAMPION — pemilih cepat TC + daftar pilihan TC
        function applyTcPickerFilter(){
            pickerSyncTankOptions('tcFilter');
            var f = pickerReadFilter('tcFilter');
            var adaFilter = !!(f.q || f.kat || f.kelas || f.tank);
            var shown = 0, total = 0;

            document.querySelectorAll('#tcPickerGrid .mvp-picker-item').forEach(function(el){
                var id = (el.id || '').replace(/^tc-picker-item-/, '');
                var ikan = currentIkans[id];

                var match = ikan
                    ? pickerIkanMatches(ikan, f)
                    : pickerTextMatches(el.textContent, f);

                total++;
                if (match) shown++;
                el.style.display = match ? '' : 'none';
            });

            document.querySelectorAll('#teamChampionListContainer .mvp-list-item').forEach(function(el){
                var match = pickerTextMatches(el.textContent, f);
                total++;
                if (match) shown++;
                el.style.display = match ? '' : 'none';
            });

            pickerFilterInfo('tcFilterInfo', adaFilter, shown, total);
        }

        // Wrapper: hook lama (renderFishActionButtons / updateTeamChampionUI) tetap bekerja
        function applyMvpMenuFilter(){
            applyMvpPickerFilter();
            applyTcPickerFilter();
        }

        (function initPickerFilters(){
            ['mvpFilter', 'tcFilter'].forEach(function(prefix){
                var s  = document.getElementById(prefix + 'Search');
                var k  = document.getElementById(prefix + 'Kategori');
                var kl = document.getElementById(prefix + 'Kelas');
                var t  = document.getElementById(prefix + 'Tank');

                if (s)  s.addEventListener('input', applyMvpMenuFilter);
                if (k)  k.addEventListener('change', applyMvpMenuFilter);
                if (kl) kl.addEventListener('change', applyMvpMenuFilter);
                if (t)  t.addEventListener('change', applyMvpMenuFilter);
            });
        })();

        /* ============================================================
           ★ FILTER MENU MVP & TEAM CHAMPION
           Menyaring ikan pada pemilih cepat & daftar pilihan berdasarkan
           nama, kategori, kelas, dan nomor tank (meniru Daftar Ikan Saya).
           ============================================================ */
        function syncMvpMenuTankOptions(){
            var tankSel = document.getElementById('mvpMenuFilterTank');
            if (!tankSel) return;

            var prev = tankSel.value;
            var tanks = [];
            Object.values(currentIkans || {}).forEach(function(i){
                var t = (i && i.nomor_tank !== undefined && i.nomor_tank !== null) ? String(i.nomor_tank) : '';
                if (t && t !== '--' && tanks.indexOf(t) === -1) tanks.push(t);
            });
            tanks.sort(function(a,b){
                var na = parseInt(a,10) || 0, nb = parseInt(b,10) || 0;
                return na !== nb ? na - nb : a.localeCompare(b);
            });

            var html = '<option value="">Semua Tank</option>';
            tanks.forEach(function(t){
                html += '<option value="' + escapeHtml(t) + '">Tank ' + escapeHtml(t) + '</option>';
            });
            tankSel.innerHTML = html;

            if (prev && tanks.indexOf(prev) !== -1) tankSel.value = prev;
        }

        // Cocokkan satu ikan (dari currentIkans) dengan filter
        function mvpMenuIkanMatches(ikan, q, kat, kelas, tank){
            if (!ikan) return false;

            var nama    = String(ikan.nama_peserta || '').toLowerCase();
            var katAsli = String(ikan.kategori_asli || '').toLowerCase();
            var katForm = String(ikan.kategori || '').toLowerCase();
            var kelasI  = String(ikan.kelas || '').toLowerCase();
            var tankI   = String(ikan.nomor_tank === undefined || ikan.nomor_tank === null ? '--' : ikan.nomor_tank).toLowerCase();

            var matchQ = !q || (nama + ' ' + katAsli + ' ' + katForm + ' ' + kelasI + ' tank ' + tankI).indexOf(q) !== -1;

            var matchKat = !kat ||
                katAsli === kat.toLowerCase() ||
                (katAsli === '' && katForm.indexOf(kat.toLowerCase()) !== -1);

            var matchKelas = !kelas ||
                (kelas === '__no_kelas'
                    ? kelasI === ''
                    : kelasI === kelas.toLowerCase());

            var matchTank = !tank || tankI === tank.toLowerCase();

            return matchQ && matchKat && matchKelas && matchTank;
        }

        // Cocokkan teks baris daftar (nama — kategori / kategori (Tank X))
        function mvpMenuTextMatches(text, q, kat, kelas, tank){
            var t = String(text || '').toLowerCase();

            var matchQ = !q || t.indexOf(q) !== -1;
            var matchKat = !kat || t.indexOf(kat.toLowerCase()) !== -1;

            var matchKelas = !kelas ||
                (kelas === '__no_kelas'
                    ? !/kelas\s*[a-z0-9]/i.test(t)
                    : t.indexOf('kelas ' + kelas.toLowerCase()) !== -1);

            var matchTank = !tank || t.indexOf('tank ' + tank.toLowerCase()) !== -1;

            return matchQ && matchKat && matchKelas && matchTank;
        }

        function applyMvpMenuFilter(){
            var searchEl = document.getElementById('mvpMenuSearchInput');
            var katEl    = document.getElementById('mvpMenuFilterKategori');
            var kelasEl  = document.getElementById('mvpMenuFilterKelas');
            var tankEl   = document.getElementById('mvpMenuFilterTank');
            var infoEl   = document.getElementById('mvpMenuFilterInfo');
            if (!searchEl && !katEl && !kelasEl && !tankEl) return;

            syncMvpMenuTankOptions();

            var q    = ((searchEl && searchEl.value) || '').toLowerCase().trim();
            var kat  = (katEl && katEl.value) || '';
            var kelas = (kelasEl && kelasEl.value) || '';
            var tank = (tankEl && tankEl.value) || '';

            var adaFilter = !!(q || kat || kelas || tank);
            var shown = 0, total = 0;

            // 1) Pemilih cepat MVP & Team Champion — cocokkan lewat data currentIkans
            document.querySelectorAll('#mvpPickerGrid .mvp-picker-item, #tcPickerGrid .mvp-picker-item').forEach(function(el){
                var id = (el.id || '').replace(/^(mvp|tc)-picker-item-/, '');
                var ikan = currentIkans[id];

                var match = ikan
                    ? mvpMenuIkanMatches(ikan, q, kat, kelas, tank)
                    : mvpMenuTextMatches(el.textContent, q, kat, kelas, tank);

                total++;
                if (match) shown++;
                el.style.display = match ? '' : 'none';
            });

            // 2) Daftar pilihan MVP (gelombang terkirim & pilihan baru) + Team Champion
            document.querySelectorAll('#mvpListContainer .mvp-list-item, #teamChampionListContainer .mvp-list-item').forEach(function(el){
                var match = mvpMenuTextMatches(el.textContent, q, kat, kelas, tank);
                total++;
                if (match) shown++;
                el.style.display = match ? '' : 'none';
            });

            // 3) Sembunyikan grup gelombang yang seluruh isinya tersaring
            document.querySelectorAll('#mvpListContainer .mvp-batch-group').forEach(function(grp){
                var items = grp.querySelectorAll('.mvp-list-item');
                var adaTampil = false;
                items.forEach(function(it){ if (it.style.display !== 'none') adaTampil = true; });
                grp.style.display = (items.length === 0 || adaTampil) ? '' : 'none';
            });

            if (infoEl) {
                if (adaFilter) {
                    infoEl.style.display = 'block';
                    infoEl.innerHTML = shown > 0
                        ? '<i class="fas fa-filter"></i> Menampilkan ' + shown + ' dari ' + total + ' ikan'
                        : '<i class="fas fa-circle-exclamation"></i> Tidak ada ikan yang cocok dengan filter';
                } else {
                    infoEl.style.display = 'none';
                    infoEl.innerHTML = '';
                }
            }
        }

        (function initMvpMenuFilter(){
            var s  = document.getElementById('mvpMenuSearchInput');
            var k  = document.getElementById('mvpMenuFilterKategori');
            var kl = document.getElementById('mvpMenuFilterKelas');
            var t  = document.getElementById('mvpMenuFilterTank');

            if (s)  s.addEventListener('input', applyMvpMenuFilter);
            if (k)  k.addEventListener('change', applyMvpMenuFilter);
            if (kl) kl.addEventListener('change', applyMvpMenuFilter);
            if (t)  t.addEventListener('change', applyMvpMenuFilter);
        })();

        /* ★ FIX: versi LAMA updateTeamChampionUI & updateTeamChampionOpenState
           yang duplikat di sini sudah DIHAPUS karena menimpa versi baru di atas
           (di JavaScript, fungsi yang dideklarasikan TERAKHIR yang dipakai).
           Versi baru kini aktif: tombol KIRIM hanya muncul saat ada ikan dipilih. */

        function normalizeApiJson(r){
            if (!r) {
                return Promise.reject({ message: 'Response server kosong.' });
            }

            if (typeof r.json === 'function') {
                try {
                    var jsonResult = r.json();

                    if (jsonResult && typeof jsonResult.then === 'function') {
                        return jsonResult.then(function(d){
                            if (r.ok === false) throw d;
                            return d;
                        });
                    }

                    if (r.ok === false) throw jsonResult;
                    return Promise.resolve(jsonResult);
                } catch (err) {
                    return Promise.reject(err);
                }
            }

            return Promise.resolve(r);
        }

        function readApiJsonResponse(r){
            return new Promise(function(resolve, reject){
                try {
                    if (!r || typeof r.json !== 'function') {
                        resolve(r || {});
                        return;
                    }

                    var data = r.json();

                    if (r.ok === false) {
                        reject(data || { message: 'Request gagal.' });
                        return;
                    }

                    resolve(data || {});
                } catch (err) {
                    reject({ message: err.message || 'Gagal membaca response server.' });
                }
            });
        }

        function toggleTeamChampionIkan(ikanId, btn){
            if (btn && btn.disabled) return;
            if (btn) btn.disabled = true;

            var fd = new FormData();
            fd.append('_token', getCsrf());
            fd.append('ikan_id', ikanId);

            apiFetch('/api/toggle-team-champion-ikan', {
                method: 'POST',
                body: fd
            })
            .then(readApiJsonResponse)
            .then(function(d){
                if (!d.success) throw d;

                if (!currentIkans[ikanId]) currentIkans[ikanId] = { id: parseInt(ikanId, 10) };

                currentIkans[ikanId].id = parseInt(ikanId, 10);
                currentIkans[ikanId].is_team_champion = !!d.is_team_champion;
                currentIkans[ikanId].is_mvp = !!d.is_mvp;

                updateTeamChampionOpenState();
                updateMvpOpenState();
                renderFishActionButtons();

                userPopupSuccess('Berhasil', d.message || 'Data Team Champion diperbarui.');
                pollIkans();
            })
            .catch(function(e){
                userPopupError('Gagal', e.message || 'Gagal mengubah Team Champion.');
            })
            .finally(function(){
                if (btn) btn.disabled = false;
            });
        }

        function confirmSubmitTeamChampion(){
            var count = Object.values(currentIkans || {}).filter(function(i){
                return i && i.is_team_champion;
            }).length;

            if (count < 1) {
                userPopupError('Belum Ada Ikan', 'Pilih minimal 1 ikan Team Champion sebelum mengirim.');
                return;
            }

            if (count > maxTeamChampion) {
                userPopupError('Melebihi Batas', 'Team Champion maksimal ' + maxTeamChampion + ' ikan. Saat ini terpilih ' + count + ' ikan.');
                return;
            }

            var desc = document.getElementById('teamChampionConfirmDesc');
            if (desc) {
            desc.innerHTML =
                'Anda akan mengirim <b style="color:var(--gold-300);">' + count + ' ikan Team Champion</b>. ' +
                'Setelah dikirim, pilihan Team Champion tidak dapat diubah. Pilihan MVP tetap terpisah dan bisa dipilih dari daftar ikan Anda.';
            }

            var agree = document.getElementById('teamChampionAgree');
            var btn = document.getElementById('btnConfirmSubmitTeamChampion');

            if (agree) agree.checked = false;
            if (btn) {
                btn.disabled = true;
                btn.innerHTML = '<i class="fas fa-paper-plane"></i> Ya, Kirim';
            }

            document.getElementById('modalConfirmTeamChampion').classList.add('show');
        }

        function submitTeamChampion(){
            var btn = document.getElementById('btnConfirmSubmitTeamChampion');

            if (btn) {
                btn.disabled = true;
                btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Mengirim...';
            }

            var fd = new FormData();
            fd.append('_token', getCsrf());

            apiFetch('/api/submit-team-champion-ikan', {
                method: 'POST',
                body: fd
            })
            .then(normalizeApiJson)
            .then(function(d){
                if (!d.success) throw d;

                document.getElementById('modalConfirmTeamChampion').classList.remove('show');

                isTeamChampionSubmitted = true;

                updateTeamChampionOpenState();
                updateMvpOpenState();
                renderFishActionButtons();

            userPopupSuccess(
                'Team Champion Terkirim!',
                'Data Team Champion berhasil dikirim dan sudah <b style="color:var(--gold-300);">TERKUNCI</b>. Pilihan MVP tetap terpisah dan bisa dipilih dari daftar ikan Anda.'
            );

                pollIkans();
            })
            .catch(function(e){
                userPopupError('Gagal', e.message || 'Gagal mengirim Team Champion.');
            })
            .finally(function(){
                if (btn) {
                    btn.disabled = false;
                    btn.innerHTML = '<i class="fas fa-paper-plane"></i> Ya, Kirim';
                }
            });
        }
        var teamChampionAgree = document.getElementById('teamChampionAgree');
        if (teamChampionAgree) {
            teamChampionAgree.addEventListener('change', function() {
                var btn = document.getElementById('btnConfirmSubmitTeamChampion');
                if (btn) btn.disabled = !this.checked;
            });
        }

/* ============================================================
           FOTO IKAN (MULTI) — antrian, galeri, kamera, kuota 3MB
           ============================================================ */
        var fotoIkanCurrentId = null;
        var fotoIkanStream     = null;
        var fotoIkanCanUpload  = false;
        var fotoIkanQueue      = [];               // [{file, url, size}]
        var fotoIkanUsedBytes  = 0;                // sudah tersimpan di server
        var fotoIkanMaxBytes   = 3 * 1024 * 1024;  // 3 MB

        // Klik nama ikan → buka modal
        document.addEventListener('click', function(e){
            var info = e.target.closest('.ikan-item-info');
            if (!info) return;
            var item = info.closest('.ikan-item');
            if (!item || !item.id) return;
            var id = item.id.replace('ikan-item-', '');
            if (id) openFotoIkanModal(id);
        });

        function fotoEl(id){ return document.getElementById(id); }

        function fotoIkanShowStatus(msg, ok){
            var s = fotoEl('fotoIkanStatus');
            if(!s) return;
            s.style.display = 'block';
            s.style.background = ok ? 'rgba(16,185,129,.12)' : 'rgba(239,68,68,.12)';
            s.style.border = '1px solid ' + (ok ? 'rgba(16,185,129,.35)' : 'rgba(239,68,68,.35)');
            s.style.color = ok ? '#6EE7B7' : '#FCA5A5';
            s.innerHTML = '<i class="fas ' + (ok ? 'fa-circle-check' : 'fa-circle-xmark') + '" style="margin-right:6px;"></i>' + msg;
        }
        function fotoIkanHideStatus(){ var s = fotoEl('fotoIkanStatus'); if(s) s.style.display = 'none'; }

        function fotoIkanQueueBytes(){
            return fotoIkanQueue.reduce(function(sum, it){ return sum + (it.size || 0); }, 0);
        }

        // Tampilkan kuota + tombol Ambil Foto / Pilih File sesuai sisa kuota
        function fotoIkanRefreshQuotaUI(){
            // ★ MODE LIHAT-SAJA: upload foto dipindah ke panel Juri. User hanya bisa melihat.
            fotoIkanCanUpload = false;
            var uploadAct = fotoEl('fotoIkanUploadActions');
            var fullNote  = fotoEl('fotoIkanFullNote');
            var quota     = fotoEl('fotoIkanQuota');
            if (uploadAct) uploadAct.style.display = 'none';
            if (fullNote)  fullNote.style.display = 'none';
            if (quota)     quota.style.display = 'none';
        }

        // Render galeri foto yang SUDAH tersimpan
        function fotoIkanRenderGallery(data){
            var g = fotoEl('fotoIkanGallery');
            var fotos = data.fotos || [];
            if (fotos.length > 0) {
                var inner = '';
                fotos.forEach(function(f){
                    inner += '<div style="border-radius:12px;overflow:hidden;border:1px solid var(--bd-2);">'
                        + '<img src="' + f.url + '" title="Klik untuk lihat penuh" onclick="window.open(this.src,\'_blank\')" style="width:100%;height:92px;object-fit:cover;display:block;cursor:zoom-in;">'
                        + '</div>';
                });
                g.innerHTML = '<div style="display:grid;grid-template-columns:repeat(3,1fr);gap:8px;">' + inner + '</div>';
            } else {
                g.innerHTML = '<div style="padding:20px 14px;border:1px dashed var(--bd-3);border-radius:16px;color:var(--text-mid);font-size:13px;text-align:center;"><i class="fas fa-fish" style="font-size:24px;color:var(--cyan-400);display:block;margin-bottom:8px;"></i>Belum ada foto untuk ikan ini.</div>';
            }
            g.style.display = 'block';

            fotoIkanUsedBytes = data.used_bytes || 0;
            if (data.max_bytes) fotoIkanMaxBytes = data.max_bytes;
            fotoIkanRefreshQuotaUI();
        }

        // Render antrian foto yang BELUM disimpan (dengan tombol hapus ×)
        function fotoIkanRenderQueue(){
            var wrap = fotoEl('fotoIkanPreviewWrap');
            var btnSave = fotoEl('btnUploadFotoIkan');
            var fileName = fotoEl('fotoIkanFileName');

            if (fotoIkanQueue.length === 0) {
                wrap.innerHTML = '';
                wrap.style.display = 'none';
                if (btnSave) btnSave.style.display = 'none';
                if (fileName) fileName.style.display = 'none';
                return;
            }

            var html = '<div style="display:grid;grid-template-columns:repeat(3,1fr);gap:8px;">';
            fotoIkanQueue.forEach(function(it, idx){
                html += '<div style="position:relative;border-radius:12px;overflow:hidden;border:1px solid var(--bd-2);">'
                    + '<img src="' + it.url + '" style="width:100%;height:80px;object-fit:cover;display:block;">'
                    + '<button type="button" title="Hapus dari antrian" onclick="fotoIkanRemoveQueue(' + idx + ')" style="position:absolute;top:4px;right:4px;width:22px;height:22px;border:none;border-radius:7px;background:rgba(239,68,68,.92);color:#fff;cursor:pointer;font-size:10px;display:grid;place-items:center;"><i class="fas fa-xmark"></i></button>'
                    + '</div>';
            });
            html += '</div>';
            wrap.innerHTML = html;
            wrap.style.display = 'block';

            if (fileName) { fileName.style.display = 'block'; fileName.textContent = fotoIkanQueue.length + ' foto siap disimpan'; }
            if (btnSave) { btnSave.style.display = 'inline-flex'; btnSave.innerHTML = '<i class="fas fa-cloud-arrow-up" style="margin-right:6px;"></i> Simpan Foto (' + fotoIkanQueue.length + ')'; }
        }

        function fotoIkanRemoveQueue(idx){
            var it = fotoIkanQueue[idx];
            if (it && it.url) { try { URL.revokeObjectURL(it.url); } catch(e){} }
            fotoIkanQueue.splice(idx, 1);
            fotoIkanRenderQueue();
            fotoIkanRefreshQuotaUI();
        }

        function fotoIkanClearQueue(){
            fotoIkanQueue.forEach(function(it){ if (it.url) { try { URL.revokeObjectURL(it.url); } catch(e){} } });
            fotoIkanQueue = [];
            fotoIkanRenderQueue();
        }

        function openFotoIkanModal(id){
            fotoIkanCurrentId = id;
            fotoIkanCanUpload = false;
            fotoIkanStopCamera();
            fotoIkanClearQueue();
            fotoIkanHideStatus();

            var loading = fotoEl('fotoIkanLoading');
            var desc    = fotoEl('fotoIkanDesc');

            fotoEl('fotoIkanGallery').style.display = 'none';
            fotoEl('fotoIkanQuota').style.display = 'none';
            fotoEl('fotoIkanFullNote').style.display = 'none';
            fotoEl('fotoIkanUploadActions').style.display = 'none';
            fotoEl('fotoIkanCamera').style.display = 'none';
            fotoEl('fotoIkanPreviewWrap').style.display = 'none';
            if (loading) loading.style.display = 'block';
            desc.textContent = 'Memuat info foto...';
            fotoEl('fotoIkanModal').classList.add('show');

            apiFetch('/api/user/ikan-foto/' + id)
            .then(function(r){ return r.json(); })
            .then(function(d){
                if (loading) loading.style.display = 'none';
                if (!d || !d.success) { desc.textContent = 'Gagal memuat info foto.'; return; }
                desc.textContent = (d.nama ? d.nama + ' — ' : '') + (d.kategori || '');
                fotoIkanRenderGallery(d);
            })
            .catch(function(){
                if (loading) loading.style.display = 'none';
                desc.textContent = 'Gagal memuat info foto.';
            });
        }

        function closeFotoIkanModal(){
            fotoIkanStopCamera();
            fotoIkanClearQueue();
            fotoEl('fotoIkanModal').classList.remove('show');
        }

        /* ---- Kamera live (HANYA saat tombol diklik) ---- */
        function fotoIkanStartCamera(){
            fotoIkanHideStatus();
            if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                fotoEl('fotoIkanInputCamera').click();
                return;
            }
            navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' }, audio: false })
            .then(function(stream){
                fotoIkanStream = stream;
                fotoEl('fotoIkanVideo').srcObject = stream;
                fotoEl('fotoIkanCamera').style.display = 'block';
                fotoEl('fotoIkanUploadActions').style.display = 'none';
                fotoEl('fotoIkanPreviewWrap').style.display = 'none';
                var btnSave = fotoEl('btnUploadFotoIkan'); if (btnSave) btnSave.style.display = 'none';
            })
            .catch(function(){ fotoEl('fotoIkanInputCamera').click(); });
        }

        function fotoIkanCapture(){
            var video = fotoEl('fotoIkanVideo');
            if (!video || !video.videoWidth) { fotoIkanCancelCamera(); return; }
            var canvas = document.createElement('canvas');
            canvas.width = video.videoWidth;
            canvas.height = video.videoHeight;
            canvas.getContext('2d').drawImage(video, 0, 0, canvas.width, canvas.height);
            canvas.toBlob(function(blob){
                fotoIkanStopCamera();
                if (!blob) { fotoIkanRenderQueue(); fotoIkanRefreshQuotaUI(); return; }
                fotoIkanPick(new File([blob], 'kamera_' + Date.now() + '.jpg', { type: 'image/jpeg' }));
            }, 'image/jpeg', 0.85);
        }

        function fotoIkanStopCamera(){
            if (fotoIkanStream) { fotoIkanStream.getTracks().forEach(function(t){ t.stop(); }); fotoIkanStream = null; }
            var video = fotoEl('fotoIkanVideo'); if (video) video.srcObject = null;
            var cam = fotoEl('fotoIkanCamera'); if (cam) cam.style.display = 'none';
        }

        // Batal kamera: kembalikan antrian + tombol
        function fotoIkanCancelCamera(){
            fotoIkanStopCamera();
            fotoIkanRenderQueue();
            fotoIkanRefreshQuotaUI();
        }

        /* ---- Tambah foto ke antrian (kamera / file) ---- */
        function fotoIkanPick(file){
            if (!file) return;
            fotoIkanHideStatus();
            fotoIkanResize(file, function(resized){
                var size = resized.size || 0;
                var used = fotoIkanUsedBytes + fotoIkanQueueBytes();
                if (used + size > fotoIkanMaxBytes) {
                    fotoIkanShowStatus('Foto tidak ditambahkan: melebihi batas total 3 MB.', false);
                    fotoIkanRefreshQuotaUI();
                    return;
                }
                fotoIkanQueue.push({ file: resized, url: URL.createObjectURL(resized), size: size });
                fotoIkanRenderQueue();
                fotoIkanRefreshQuotaUI();
            });
        }

        document.getElementById('fotoIkanInputFile').addEventListener('change', function(){ if(this.files[0]) fotoIkanPick(this.files[0]); this.value = ''; });
        document.getElementById('fotoIkanInputCamera').addEventListener('change', function(){ if(this.files[0]) fotoIkanPick(this.files[0]); this.value = ''; });

        /* ---- Kompres di browser agar upload cepat ---- */
        function fotoIkanResize(file, cb){
            try {
                var img = new Image();
                var url = URL.createObjectURL(file);
                img.onload = function(){
                    URL.revokeObjectURL(url);
                    var maxDim = 1280;
                    var w = img.width, h = img.height;
                    var scale = Math.min(1, maxDim / Math.max(w, h));
                    var nw = Math.round(w * scale), nh = Math.round(h * scale);
                    var canvas = document.createElement('canvas');
                    canvas.width = nw; canvas.height = nh;
                    canvas.getContext('2d').drawImage(img, 0, 0, nw, nh);
                    canvas.toBlob(function(blob){
                        if (!blob) { cb(file); return; }
                        var base = (file.name || 'foto').replace(/\.(png|jpe?g)$/i, '');
                        cb(new File([blob], base + '.jpg', { type: 'image/jpeg' }));
                    }, 'image/jpeg', 0.82);
                };
                img.onerror = function(){ URL.revokeObjectURL(url); cb(file); };
                img.src = url;
            } catch (e) { cb(file); }
        }

        /* ---- Kirim SEMUA foto di antrian ---- */
        function kirimFotoIkan(){
            if (!fotoIkanCurrentId || fotoIkanQueue.length === 0) return;

            var btn = fotoEl('btnUploadFotoIkan');
            btn.disabled = true;

            var items = fotoIkanQueue.slice();
            var total = items.length;
            var i = 0, ok = 0, lastErr = null;

            function step(){
                if (i >= items.length) {
                    fotoIkanClearQueue();
                    if (lastErr) fotoIkanShowStatus((ok > 0 ? ok + '/' + total + ' foto tersimpan. ' : '') + 'Sebagian gagal: ' + lastErr, ok > 0);
                    else fotoIkanShowStatus(ok + ' foto berhasil disimpan.', true);

                    apiFetch('/api/user/ikan-foto/' + fotoIkanCurrentId).then(function(r){ return r.json(); })
                    .then(function(info){ if (info && info.success) fotoIkanRenderGallery(info); })
                    .finally(function(){ btn.disabled = false; });
                    return;
                }

                btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Mengunggah ' + (i + 1) + '/' + total + '...';

                var fd = new FormData();
                fd.append('_token', getCsrf());
                fd.append('ikan_id', fotoIkanCurrentId);
                fd.append('foto', items[i].file);

                apiFetch('/api/user/upload-foto-ikan', { method: 'POST', body: fd })
                .then(function(r){ return r.json(); })
                .then(function(d){ if (!d.success) throw new Error(d.message || 'gagal'); ok++; })
                .catch(function(e){ lastErr = e.message || 'gagal'; })
                .finally(function(){ i++; step(); });
            }
            step();
        }
    </script>
    </main>
</div>
</body>
</html>