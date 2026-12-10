<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$pageCourante = basename($_SERVER['PHP_SELF']);
$estAcad = in_array($pageCourante, ['departements.php', 'parcours.php', 'parcours_crud.php'], true);
?>
<!DOCTYPE html>
<html lang="fr" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($titre ?? 'Gestion des Étudiants') ?></title>
    <link rel="stylesheet" href="../assets/sweetalert/sweetalert2.min.css">
    <script src="../assets/sweetalert/sweetalert2.all.min.js"></script>
    <script>
        (function() {
            const savedTheme = localStorage.getItem('stolas_ui_theme') || 'dark';
            document.documentElement.setAttribute('data-theme', savedTheme);
        })();
    </script>
    <style>
        /* =========================================================
           VARIABLES DE THÈME : UNIVERS DE STOLAS (ARS GOETIA)
           ========================================================= */
        :root, [data-theme="dark"] {
            --bg-main: #060813;
            --bg-ambient:
                radial-gradient(circle at 85% 10%, rgba(124, 58, 237, 0.24) 0%, transparent 42%),
                radial-gradient(circle at 15% 90%, rgba(245, 158, 11, 0.14) 0%, transparent 42%),
                radial-gradient(circle at 50% 40%, #0d1026 0%, #060813 100%);
            --sidebar-bg: linear-gradient(180deg, #070917 0%, #120e33 55%, #1d1147 100%);
            --topbar-bg: rgba(12, 15, 34, 0.78);
            --card-bg: rgba(17, 21, 46, 0.82);
            --card-hover: rgba(23, 28, 60, 0.94);
            --input-bg: rgba(9, 12, 28, 0.85);
            --table-head-bg: rgba(124, 58, 237, 0.18);
            --table-row-hover: rgba(168, 85, 247, 0.1);
            --border-color: rgba(168, 85, 247, 0.24);
            --border-gold: rgba(251, 191, 36, 0.35);
            --text-primary: #f8fafc;
            --text-secondary: #cbd5e1;
            --text-muted: #94a3b8;
            --title-grad: linear-gradient(90deg, #ffffff 0%, #fde68a 55%, #c084fc 100%);
            --royal-purple: #8b5cf6;
            --royal-deep: #6d28d9;
            --celestial-gold: #f59e0b;
            --crimson-eye: #f43f5e;
            --shadow-card: 0 12px 35px rgba(0, 0, 0, 0.45);
            --dropdown-bg: #131736;
            --stars-opacity: 0.75;
        }

        [data-theme="light"] {
            --bg-main: #f4f1fc;
            --bg-ambient:
                radial-gradient(circle at 90% 8%, rgba(168, 85, 247, 0.16) 0%, transparent 40%),
                radial-gradient(circle at 12% 92%, rgba(245, 158, 11, 0.12) 0%, transparent 40%),
                #f4f1fc;
            --sidebar-bg: linear-gradient(180deg, #0b0e23 0%, #191442 55%, #261659 100%);
            --topbar-bg: rgba(255, 255, 255, 0.82);
            --card-bg: rgba(255, 255, 255, 0.94);
            --card-hover: #ffffff;
            --input-bg: #ffffff;
            --table-head-bg: linear-gradient(90deg, #f5f3ff 0%, #ede9fe 100%);
            --table-row-hover: #faf5ff;
            --border-color: rgba(124, 58, 237, 0.14);
            --border-gold: rgba(245, 158, 11, 0.45);
            --text-primary: #1e1b4b;
            --text-secondary: #334155;
            --text-muted: #64748b;
            --title-grad: linear-gradient(90deg, #1e1b4b 0%, #7c3aed 65%, #d97706 100%);
            --royal-purple: #7c3aed;
            --royal-deep: #5b21b6;
            --celestial-gold: #d97706;
            --crimson-eye: #e11d48;
            --shadow-card: 0 8px 28px rgba(30, 27, 75, 0.07);
            --dropdown-bg: #ffffff;
            --stars-opacity: 0;
        }

        * { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            font-family: 'Inter', 'Segoe UI', system-ui, -apple-system, sans-serif;
            background: var(--bg-ambient);
            background-color: var(--bg-main);
            color: var(--text-primary);
            display: flex;
            min-height: 100vh;
            transition: background-color 0.3s ease, color 0.3s ease;
            position: relative;
        }

        body::before {
            content: "";
            position: fixed;
            inset: 0;
            pointer-events: none;
            background-image:
                radial-gradient(1.5px 1.5px at 22% 14%, #fde68a, transparent),
                radial-gradient(1px 1px at 48% 28%, #ffffff, transparent),
                radial-gradient(2px 2px at 78% 19%, #c4b5fd, transparent),
                radial-gradient(1.5px 1.5px at 88% 64%, #fde68a, transparent),
                radial-gradient(1px 1px at 34% 78%, #a855f7, transparent),
                radial-gradient(1.5px 1.5px at 64% 86%, #ffffff, transparent);
            opacity: var(--stars-opacity);
            transition: opacity 0.4s ease;
            z-index: 0;
        }

        /* Menu latéral Palais Ars Goetia */
        .sidebar {
            width: 270px;
            background: var(--sidebar-bg);
            color: #e2e8f0;
            display: flex;
            flex-direction: column;
            flex-shrink: 0;
            position: sticky;
            top: 0;
            height: 100vh;
            overflow-y: auto;
            border-right: 1px solid var(--border-gold);
            box-shadow: 6px 0 32px rgba(6, 4, 24, 0.4);
            z-index: 10;
        }

        .sidebar-brand {
            padding: 1.5rem 1.35rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
            display: flex;
            align-items: center;
            gap: 13px;
        }

        .brand-crest {
            width: 44px;
            height: 44px;
            border-radius: 14px;
            background: linear-gradient(135deg, #7c3aed 0%, #f59e0b 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.3rem;
            box-shadow: 0 0 22px rgba(245, 158, 11, 0.5);
            flex-shrink: 0;
        }

        .brand-text {
            font-size: 1.08rem;
            font-weight: 800;
            color: #fff;
            letter-spacing: -0.2px;
        }

        .brand-text small {
            display: block;
            font-size: 0.7rem;
            color: #fbbf24;
            font-weight: 700;
            letter-spacing: 0.8px;
            text-transform: uppercase;
            margin-top: 2px;
        }

        .sidebar-nav {
            padding: 1.2rem 0.9rem;
            flex: 1;
            display: flex;
            flex-direction: column;
            gap: 7px;
        }

        .sidebar-nav a {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 0.8rem 1.05rem;
            border-radius: 13px;
            color: #cbd5e1;
            text-decoration: none;
            font-weight: 500;
            font-size: 0.93rem;
            transition: all 0.22s cubic-bezier(0.16, 1, 0.3, 1);
            border: 1px solid transparent;
        }

        .sidebar-nav a:hover {
            background: rgba(168, 85, 247, 0.18);
            color: #fff;
            transform: translateX(4px);
            border-color: rgba(168, 85, 247, 0.3);
        }

        .sidebar-nav a.active {
            background: linear-gradient(135deg, rgba(124, 58, 237, 0.95) 0%, rgba(168, 85, 247, 0.85) 100%);
            color: #fff;
            font-weight: 700;
            border: 1px solid rgba(251, 191, 36, 0.6);
            box-shadow: 0 6px 22px rgba(124, 58, 237, 0.55), inset 0 1px 0 rgba(255, 255, 255, 0.25);
        }

        /* Grand titre déroulant Structure Académique (Départements & Parcours) */
        .nav-group { display: flex; flex-direction: column; }
        .nav-group-toggle {
            display: flex;
            align-items: center;
            justify-content: space-between;
            width: 100%;
            padding: 0.8rem 1.05rem;
            border-radius: 13px;
            background: transparent;
            border: 1px solid transparent;
            color: #cbd5e1;
            font-family: inherit;
            font-size: 0.93rem;
            font-weight: 600;
            cursor: pointer;
            text-align: left;
            transition: all 0.22s ease;
        }
        .nav-group-toggle:hover {
            background: rgba(168, 85, 247, 0.18);
            color: #fff;
        }
        .nav-group-toggle.active-parent {
            background: rgba(124, 58, 237, 0.28);
            color: #fde68a;
            border-color: rgba(251, 191, 36, 0.35);
        }
        .nav-group-arrow { font-size: 0.78rem; transition: transform 0.25s ease; }
        .nav-group.open .nav-group-arrow { transform: rotate(180deg); }
        .nav-submenu {
            display: none;
            flex-direction: column;
            gap: 5px;
            padding: 6px 0 4px 14px;
            margin-left: 12px;
            border-left: 1.5px solid rgba(251, 191, 36, 0.35);
        }
        .nav-group.open .nav-submenu { display: flex; }
        .nav-submenu a { padding: 0.62rem 0.9rem; font-size: 0.88rem; }

        /* Contenu & Topbar Glassmorphism */
        .main-wrapper { flex: 1; display: flex; flex-direction: column; min-width: 0; position: relative; z-index: 1; }

        .topbar {
            background: var(--topbar-bg);
            backdrop-filter: blur(18px);
            -webkit-backdrop-filter: blur(18px);
            padding: 0.9rem 1.85rem;
            border-bottom: 1px solid var(--border-color);
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            position: sticky;
            top: 0;
            z-index: 900;
            transition: background 0.3s ease;
        }

        .topbar h2 {
            font-size: 1.32rem;
            font-weight: 800;
            letter-spacing: -0.3px;
            background: var(--title-grad);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .topbar-actions { display: flex; align-items: center; gap: 14px; }

        /* Bouton Switch Mode Sombre / Mode Clair */
        .theme-toggle {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 0.48rem 0.95rem;
            border-radius: 999px;
            border: 1px solid var(--border-gold);
            background: var(--card-bg);
            color: var(--text-primary);
            font-size: 0.82rem;
            font-weight: 700;
            cursor: pointer;
            box-shadow: 0 4px 14px rgba(124, 58, 237, 0.18);
            transition: all 0.22s ease;
        }
        .theme-toggle:hover {
            transform: translateY(-1px);
            border-color: var(--celestial-gold);
            box-shadow: 0 6px 18px rgba(245, 158, 11, 0.28);
        }

        main {
            padding: 1.8rem;
            flex: 1;
            max-width: 1320px;
            width: 100%;
            margin: 0 auto;
        }

        /* Avatar Stolas + Menu déroulant */
        .profile-menu { position: relative; display: inline-block; }
        .profile-trigger {
            width: 50px;
            height: 50px;
            padding: 2.5px;
            border-radius: 50%;
            border: none;
            background: linear-gradient(135deg, #f59e0b, #a855f7, #f43f5e, #f59e0b);
            cursor: pointer;
            box-shadow: 0 0 20px rgba(168, 85, 247, 0.45), 0 4px 12px rgba(0, 0, 0, 0.25);
            transition: transform 0.24s cubic-bezier(0.16, 1, 0.3, 1), box-shadow 0.24s ease;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .profile-trigger:hover { transform: scale(1.09) rotate(3deg); }
        .profile-trigger img { width: 100%; height: 100%; border-radius: 50%; object-fit: cover; display: block; background: #0d1026; }

        .profile-dropdown {
            display: none;
            position: absolute;
            right: 0;
            top: 60px;
            width: 260px;
            background: var(--dropdown-bg);
            border: 1px solid var(--border-gold);
            border-radius: 18px;
            box-shadow: 0 24px 50px rgba(0, 0, 0, 0.4);
            z-index: 1000;
            overflow: hidden;
        }
        .profile-dropdown.open { display: block; }
        .profile-info {
            padding: 1.1rem 1.2rem;
            background: linear-gradient(135deg, #110e2e 0%, #3b0764 100%);
            color: #fff;
            border-bottom: 1px solid rgba(251, 191, 36, 0.25);
        }
        .profile-info strong { display: block; font-size: 0.96rem; font-weight: 700; color: #fff; }
        .profile-role {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            margin-top: 7px;
            padding: 0.25rem 0.75rem;
            border-radius: 999px;
            background: rgba(245, 158, 11, 0.22);
            border: 1px solid rgba(251, 191, 36, 0.65);
            color: #fde68a;
            font-size: 0.76rem;
            font-weight: 700;
        }
        .profile-logout {
            display: flex;
            align-items: center;
            gap: 9px;
            padding: 0.92rem 1.2rem;
            color: var(--crimson-eye);
            text-decoration: none;
            font-weight: 700;
            font-size: 0.9rem;
        }
        .profile-logout:hover { background: rgba(244, 63, 94, 0.12); }

        /* Cartes KPI & Conteneurs */
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(215px, 1fr)); gap: 1.15rem; margin-bottom: 1.6rem; }
        .stat-card {
            background: var(--card-bg);
            backdrop-filter: blur(14px);
            padding: 1.35rem 1.45rem;
            border-radius: 18px;
            box-shadow: var(--shadow-card);
            border: 1px solid var(--border-color);
            border-left: 5px solid var(--royal-purple);
        }
        .stat-card span { font-size: 0.75rem; color: var(--text-muted); font-weight: 700; text-transform: uppercase; }
        .stat-card strong { display: block; font-size: 1.95rem; color: var(--text-primary); margin-top: 5px; font-weight: 800; }

        .card {
            background: var(--card-bg);
            backdrop-filter: blur(14px);
            padding: 1.65rem;
            border-radius: 18px;
            box-shadow: var(--shadow-card);
            border: 1px solid var(--border-color);
            margin-bottom: 1.5rem;
        }
        .card h3 { color: var(--text-primary); }

        /* Formulaires & Boutons */
        .form-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(230px, 1fr)); gap: 1rem; }
        label { display: block; font-size: 0.85rem; font-weight: 600; color: var(--text-secondary); margin-bottom: 6px; }
        input[type="text"], input[type="email"], input[type="tel"], input[type="date"], input[type="password"], input[type="number"], select {
            width: 100%;
            padding: 0.68rem 0.92rem;
            border: 1.5px solid var(--border-color);
            border-radius: 11px;
            font-size: 0.94rem;
            background: var(--input-bg);
            color: var(--text-primary);
        }
        input:focus, select:focus { outline: none; border-color: var(--celestial-gold); box-shadow: 0 0 0 3.5px rgba(245, 158, 11, 0.2); }
        .err-champ { color: var(--crimson-eye); font-size: 0.8rem; margin-top: 4px; font-weight: 600; }

        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            padding: 0.68rem 1.25rem;
            border-radius: 11px;
            border: 1px solid rgba(251, 191, 36, 0.35);
            background: linear-gradient(135deg, #7c3aed 0%, #9333ea 100%);
            color: #fff;
            font-weight: 700;
            font-size: 0.92rem;
            cursor: pointer;
            text-decoration: none;
            box-shadow: 0 4px 16px rgba(124, 58, 237, 0.35);
            transition: transform 0.18s ease, box-shadow 0.18s ease;
        }
        .btn:hover { transform: translateY(-1px); box-shadow: 0 6px 20px rgba(124, 58, 237, 0.5); }

        .btn-sm {
            display: inline-block;
            padding: 0.42rem 0.78rem;
            border-radius: 9px;
            font-size: 0.82rem;
            font-weight: 700;
            text-decoration: none;
            border: none;
            cursor: pointer;
        }
        .btn-detail { background: rgba(124, 58, 237, 0.18); color: #c4b5fd; border: 1px solid rgba(168, 85, 247, 0.3); }
        [data-theme="light"] .btn-detail { background: #ede9fe; color: #5b21b6; }
        .btn-modifier { background: rgba(245, 158, 11, 0.18); color: #fbbf24; border: 1px solid rgba(245, 158, 11, 0.35); }
        [data-theme="light"] .btn-modifier { background: #fef3c7; color: #b45309; }
        .btn-valider { background: linear-gradient(135deg, #059669, #10b981); color: #fff; }
        .btn-supprimer { background: rgba(244, 63, 94, 0.18); color: #fb7185; border: 1px solid rgba(244, 63, 94, 0.35); }
        [data-theme="light"] .btn-supprimer { background: #ffe4e6; color: #be123c; }

        /* Tableaux & Avatars */
        .table-wrap { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 0.9rem 1rem; text-align: left; border-bottom: 1px solid var(--border-color); }
        th { background: var(--table-head-bg); color: var(--text-primary); font-size: 0.82rem; text-transform: uppercase; letter-spacing: 0.4px; }
        tr:hover td { background: var(--table-row-hover); }

        .badge {
            display: inline-block;
            padding: 0.26rem 0.7rem;
            border-radius: 999px;
            font-size: 0.78rem;
            font-weight: 700;
            background: rgba(124, 58, 237, 0.22);
            color: #e9d5ff;
            border: 1px solid rgba(168, 85, 247, 0.35);
        }
        [data-theme="light"] .badge { background: #ede9fe; color: #5b21b6; }

        .etu-cell { display: flex; align-items: center; gap: 10px; }
        .avatar, .avatar-init {
            width: 38px;
            height: 38px;
            border-radius: 50%;
            object-fit: cover;
            flex-shrink: 0;
        }
        .avatar-init {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #7c3aed, #f59e0b);
            color: #fff;
            font-weight: 800;
            font-size: 0.82rem;
        }
    </style>
</head>
<body>

<aside class="sidebar">
    <div class="sidebar-brand">
        <div class="brand-crest">🦉</div>
        <div class="brand-text">
            Ars Goetia Uni
            <small>Espace Administratrice</small>
        </div>
    </div>

    <nav class="sidebar-nav">
        <a href="dashboard.php" class="<?= $pageCourante === 'dashboard.php' ? 'active' : '' ?>">📊 Tableau de bord</a>
        <a href="liste.php" class="<?= in_array($pageCourante, ['liste.php', 'ajouter.php', 'modifier.php', 'detail.php'], true) ? 'active' : '' ?>">🎓 Étudiants</a>
        <a href="inscriptions.php" class="<?= $pageCourante === 'inscriptions.php' ? 'active' : '' ?>">🔄 Réinscriptions</a>

        <div class="nav-group <?= $estAcad ? 'open' : '' ?>" id="acadNavGroup">
            <button type="button" class="nav-group-toggle <?= $estAcad ? 'active-parent' : '' ?>" onclick="document.getElementById('acadNavGroup').classList.toggle('open')">
                <span>🏛️ Structure Académique</span>
                <span class="nav-group-arrow">▼</span>
            </button>
            <div class="nav-submenu">
                <a href="departements.php" class="<?= $pageCourante === 'departements.php' ? 'active' : '' ?>">🏢 Départements</a>
                <a href="parcours.php" class="<?= in_array($pageCourante, ['parcours.php', 'parcours_crud.php'], true) ? 'active' : '' ?>">🧭 Parcours</a>
            </div>
        </div>

        <a href="corbeille.php" class="<?= $pageCourante === 'corbeille.php' ? 'active' : '' ?>">🗄️ Corbeille</a>
        <a href="users.php" class="<?= $pageCourante === 'users.php' ? 'active' : '' ?>">🛡️ Utilisateurs</a>
    </nav>
</aside>

<div class="main-wrapper">
    <header class="topbar">
        <h2><?= htmlspecialchars($titre ?? 'Gestion des Étudiants') ?></h2>

        <div class="topbar-actions">
            <button type="button" class="theme-toggle" id="themeSwitchBtn" onclick="toggleStolasTheme()">
                <span id="themeIcon">☀️</span>
                <span id="themeLabel">Mode Clair</span>
            </button>

            <div class="profile-menu">
                <button type="button" class="profile-trigger" onclick="document.getElementById('profileDropdown').classList.toggle('open')" title="Profil Administratrice">
                    <img src="../assets/stolas.png" alt="Profil">
                </button>
                <div class="profile-dropdown" id="profileDropdown">
                    <div class="profile-info">
                        <strong><?= htmlspecialchars($_SESSION['nom'] ?? $_SESSION['username'] ?? 'Stolas') ?></strong>
                        <span class="profile-role">👑 Administratrice</span>
                    </div>
                    <a href="../logout.php" class="profile-logout">🚪 Se déconnecter</a>
                </div>
            </div>
        </div>
    </header>

    <main>