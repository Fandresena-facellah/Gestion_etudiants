<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!empty($_SESSION['user_id']) or !empty($_SESSION['username'])) {
    header('Location: views/dashboard.php');
    exit;
}

require_once 'config/database.php';

if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

// Récupération des statistiques d'aperçu en temps réel
$nbEtudiants    = 0;
$nbDepartements = 0;
$nbParcours     = 0;
$apercuDeps     = [];

try {
    $nbEtudiants    = (int) $pdo->query("SELECT COUNT(*) FROM students WHERE statut = 'actif'")->fetchColumn();
    $nbDepartements = (int) $pdo->query("SELECT COUNT(*) FROM departements")->fetchColumn();
    $nbParcours     = (int) $pdo->query("SELECT COUNT(*) FROM parcours")->fetchColumn();

    $apercuDeps = $pdo->query("
        SELECT d.nom, COUNT(s.student_id) AS total
        FROM departements d
        LEFT JOIN students s ON s.departement_id = d.id AND s.statut = 'actif'
        GROUP BY d.id, d.nom
        ORDER BY total DESC, d.nom ASC
        LIMIT 3
    ")->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    // Repli silencieux
}

$erreur = '';
$identifiantSaisi = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        $erreur = 'Session expirée, veuillez réessayer.';
    } else {
        $identifiantSaisi = trim($_POST['identifiant'] ?? $_POST['username'] ?? $_POST['email'] ?? '');
        $motDePasse = $_POST['password'] ?? '';

        if ($identifiantSaisi === '' or $motDePasse === '') {
            $erreur = 'Veuillez renseigner votre identifiant et votre mot de passe.';
        } else {
            $colsUser = $pdo->query("SHOW COLUMNS FROM users")->fetchAll(PDO::FETCH_COLUMN);
            $colPass  = in_array('password', $colsUser, true) ? 'password' : 'mot_de_passe';

            $conds  = [];
            $params = [];
            if (in_array('username', $colsUser, true)) {
                $conds[]  = 'username = ?';
                $params[] = $identifiantSaisi;
            }
            if (in_array('email', $colsUser, true)) {
                $conds[]  = 'email = ?';
                $params[] = $identifiantSaisi;
            }

            if (!empty($conds)) {
                $st = $pdo->prepare('SELECT * FROM users WHERE ' . implode(' OR ', $conds) . ' LIMIT 1');
                $st->execute($params);
                $user = $st->fetch(PDO::FETCH_ASSOC);

                $hash = $user[$colPass] ?? '';
                $valide = ($user and (password_verify($motDePasse, $hash) or hash_equals((string) $hash, $motDePasse)));

                if ($valide) {
                    session_regenerate_id(true);
                    $_SESSION['user_id']  = $user['id'] ?? 1;
                    $_SESSION['username'] = $user['username'] ?? $user['nom'] ?? $identifiantSaisi;
                    $_SESSION['nom']      = $user['nom'] ?? $user['username'] ?? 'Stolas';
                    $_SESSION['role']     = $user['role'] ?? 'admin';

                    header('Location: views/dashboard.php');
                    exit;
                }
            }
            $erreur = 'Identifiant ou mot de passe incorrect.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion — Ars Goetia Uni</title>
    <script>
        (function() {
            var savedTheme = localStorage.getItem('stolas_ui_theme');
            if (!savedTheme) { savedTheme = 'dark'; }
            document.documentElement.setAttribute('data-theme', savedTheme);
        })();
    </script>
    <style>
        :root, [data-theme="dark"] {
            --bg-main: #050712;
            --bg-ambient:
                radial-gradient(circle at 18% 22%, rgba(124, 58, 237, 0.34) 0%, transparent 45%),
                radial-gradient(circle at 82% 80%, rgba(245, 158, 11, 0.18) 0%, transparent 45%),
                radial-gradient(circle at 50% 50%, #0b0e24 0%, #050712 100%);
            --shell-bg: rgba(14, 18, 42, 0.80);
            --showcase-bg: linear-gradient(150deg, rgba(22, 15, 58, 0.94) 0%, rgba(10, 12, 32, 0.97) 58%, rgba(59, 7, 100, 0.78) 100%);
            --form-bg: rgba(12, 15, 36, 0.90);
            --input-bg: rgba(7, 10, 24, 0.92);
            --border-color: rgba(168, 85, 247, 0.28);
            --border-gold: rgba(251, 191, 36, 0.48);
            --text-primary: #f8fafc;
            --text-secondary: #cbd5e1;
            --text-muted: #94a3b8;
            --title-grad: linear-gradient(90deg, #ffffff 0%, #fde68a 52%, #c084fc 100%);
            --shadow-shell: 0 30px 80px rgba(0, 0, 0, 0.72), 0 0 40px rgba(124, 58, 237, 0.22);
            --stars-opacity: 0.9;
        }

        [data-theme="light"] {
            --bg-main: #f3effc;
            --bg-ambient:
                radial-gradient(circle at 18% 18%, rgba(168, 85, 247, 0.18) 0%, transparent 45%),
                radial-gradient(circle at 85% 85%, rgba(245, 158, 11, 0.16) 0%, transparent 45%),
                #f3effc;
            --shell-bg: rgba(255, 255, 255, 0.94);
            --showcase-bg: linear-gradient(150deg, #16113a 0%, #271761 55%, #4c1d95 100%);
            --form-bg: #ffffff;
            --input-bg: #f8f7ff;
            --border-color: rgba(124, 58, 237, 0.18);
            --border-gold: rgba(245, 158, 11, 0.55);
            --text-primary: #1e1b4b;
            --text-secondary: #334155;
            --text-muted: #64748b;
            --title-grad: linear-gradient(90deg, #1e1b4b 0%, #7c3aed 60%, #d97706 100%);
            --shadow-shell: 0 24px 65px rgba(30, 27, 75, 0.16);
            --stars-opacity: 0.15;
        }

        * { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            font-family: 'Inter', 'Segoe UI', system-ui, -apple-system, sans-serif;
            background: var(--bg-ambient);
            background-color: var(--bg-main);
            color: var(--text-primary);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1.5rem;
            position: relative;
            overflow-x: hidden;
            transition: background-color 0.35s ease, color 0.35s ease;
        }

        body::before {
            content: "";
            position: fixed;
            inset: 0;
            pointer-events: none;
            background-image:
                radial-gradient(1.5px 1.5px at 14% 18%, #fde68a, transparent),
                radial-gradient(1px 1px at 36% 12%, #ffffff, transparent),
                radial-gradient(2px 2px at 68% 22%, #c4b5fd, transparent),
                radial-gradient(1.5px 1.5px at 88% 35%, #fde68a, transparent),
                radial-gradient(1.5px 1.5px at 24% 82%, #a855f7, transparent),
                radial-gradient(1px 1px at 54% 88%, #ffffff, transparent),
                radial-gradient(2px 2px at 82% 76%, #fbbf24, transparent);
            opacity: var(--stars-opacity);
            animation: twinkle 6s ease-in-out infinite alternate;
        }

        @keyframes twinkle {
            0% { opacity: calc(var(--stars-opacity) * 0.7); }
            100% { opacity: var(--stars-opacity); }
        }

        .theme-top {
            position: fixed;
            top: 20px;
            right: 24px;
            z-index: 30;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 0.52rem 1.05rem;
            border-radius: 999px;
            border: 1px solid var(--border-gold);
            background: var(--shell-bg);
            color: var(--text-primary);
            font-size: 0.82rem;
            font-weight: 700;
            cursor: pointer;
            backdrop-filter: blur(14px);
            box-shadow: 0 8px 24px rgba(124, 58, 237, 0.25);
            transition: transform 0.2s ease, border-color 0.2s ease;
        }
        .theme-top:hover { transform: translateY(-2px); border-color: #fbbf24; }

        .auth-shell {
            width: 100%;
            max-width: 1040px;
            display: grid;
            grid-template-columns: 1.15fr 0.95fr;
            background: var(--shell-bg);
            backdrop-filter: blur(22px);
            -webkit-backdrop-filter: blur(22px);
            border: 1px solid var(--border-gold);
            border-radius: 28px;
            overflow: hidden;
            box-shadow: var(--shadow-shell);
            position: relative;
            z-index: 5;
            animation: shellAppear 0.5s cubic-bezier(0.16, 1, 0.3, 1);
        }

        @keyframes shellAppear {
            from { opacity: 0; transform: translateY(20px) scale(0.97); }
            to { opacity: 1; transform: translateY(0) scale(1); }
        }

        .auth-showcase {
            background: var(--showcase-bg);
            color: #fff;
            padding: 2.3rem 2.2rem;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            gap: 1.3rem;
            position: relative;
            overflow: hidden;
            border-right: 1px solid rgba(251, 191, 36, 0.28);
        }

        .showcase-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
        }

        .royal-badge {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 0.36rem 0.85rem;
            border-radius: 999px;
            background: rgba(245, 158, 11, 0.16);
            border: 1px solid rgba(251, 191, 36, 0.55);
            color: #fde68a;
            font-size: 0.72rem;
            font-weight: 800;
            letter-spacing: 0.7px;
            text-transform: uppercase;
        }

        .live-dot {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: 0.74rem;
            color: #6ee7b7;
            font-weight: 700;
        }
        .live-dot::before {
            content: "";
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: #10b981;
            box-shadow: 0 0 10px #10b981;
        }

        .brand-hero {
            display: flex;
            align-items: center;
            gap: 16px;
        }

        .astrolabe-wrap {
            position: relative;
            width: 84px;
            height: 84px;
            flex-shrink: 0;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .astrolabe-ring {
            position: absolute;
            inset: 0;
            border-radius: 50%;
            border: 1.5px dashed rgba(251, 191, 36, 0.7);
            animation: spinSlow 24s linear infinite;
        }

        @keyframes spinSlow { to { transform: rotate(360deg); } }

        .stolas-medallion {
            width: 64px;
            height: 64px;
            padding: 2.5px;
            border-radius: 50%;
            background: linear-gradient(135deg, #f59e0b, #a855f7, #f43f5e, #f59e0b);
            box-shadow: 0 0 24px rgba(168, 85, 247, 0.65);
            z-index: 2;
        }

        .stolas-medallion img, .stolas-medallion span {
            width: 100%;
            height: 100%;
            border-radius: 50%;
            object-fit: cover;
            background: #0b0e24;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.8rem;
        }

        .brand-hero h2 {
            font-size: 1.5rem;
            font-weight: 800;
            background: linear-gradient(90deg, #ffffff 0%, #fde68a 60%, #d8b4fe 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .brand-hero p {
            color: #cbd5e1;
            font-size: 0.84rem;
            line-height: 1.45;
            margin-top: 3px;
        }

        .preview-window {
            background: rgba(9, 12, 28, 0.68);
            border: 1px solid rgba(168, 85, 247, 0.35);
            border-radius: 18px;
            padding: 1.1rem 1.15rem;
            box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.08);
        }

        .preview-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 0.85rem;
            padding-bottom: 0.65rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
        }

        .window-dots { display: flex; gap: 6px; }
        .window-dots span {
            width: 9px;
            height: 9px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.22);
        }
        .window-dots span:nth-child(1) { background: #f43f5e; }
        .window-dots span:nth-child(2) { background: #f59e0b; }
        .window-dots span:nth-child(3) { background: #10b981; }

        .preview-caption {
            font-size: 0.72rem;
            font-weight: 700;
            color: #fde68a;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .preview-kpis {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 8px;
            margin-bottom: 0.9rem;
        }

        .kpi-mini {
            background: rgba(124, 58, 237, 0.16);
            border: 1px solid rgba(168, 85, 247, 0.28);
            border-radius: 12px;
            padding: 0.65rem 0.7rem;
            text-align: center;
        }

        .kpi-mini strong {
            display: block;
            font-size: 1.25rem;
            font-weight: 800;
            color: #fff;
        }

        .kpi-mini span {
            font-size: 0.68rem;
            color: #cbd5e1;
            text-transform: uppercase;
            font-weight: 700;
        }

        .preview-bars {
            display: flex;
            flex-direction: column;
            gap: 7px;
        }

        .bar-row {
            display: flex;
            flex-direction: column;
            gap: 3px;
        }

        .bar-meta {
            display: flex;
            justify-content: space-between;
            font-size: 0.76rem;
            color: #e2e8f0;
            font-weight: 600;
        }

        .bar-track {
            height: 6px;
            border-radius: 999px;
            background: rgba(255, 255, 255, 0.1);
            overflow: hidden;
        }

        .bar-fill {
            height: 100%;
            border-radius: 999px;
            background: linear-gradient(90deg, #8b5cf6, #f59e0b);
        }

        .modules-strip {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 8px;
        }

        .mod-chip {
            background: rgba(255, 255, 255, 0.06);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 11px;
            padding: 0.55rem 0.75rem;
            font-size: 0.76rem;
            color: #e2e8f0;
            display: flex;
            align-items: center;
            gap: 7px;
            font-weight: 600;
        }

        .auth-form-panel {
            background: var(--form-bg);
            padding: 2.8rem 2.3rem;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .form-head { margin-bottom: 1.7rem; }

        .form-head h1 {
            font-size: 1.65rem;
            font-weight: 800;
            letter-spacing: -0.3px;
            background: var(--title-grad);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .form-head p {
            color: var(--text-muted);
            font-size: 0.88rem;
            margin-top: 5px;
        }

        .alert-error {
            background: rgba(244, 63, 94, 0.14);
            border: 1px solid rgba(244, 63, 94, 0.45);
            color: #fb7185;
            padding: 0.8rem 1rem;
            border-radius: 13px;
            font-size: 0.85rem;
            font-weight: 600;
            margin-bottom: 1.25rem;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        [data-theme="light"] .alert-error { color: #be123c; background: #ffe4e6; }

        .field-group { margin-bottom: 1.2rem; }
        .field-group label {
            display: block;
            font-size: 0.83rem;
            font-weight: 700;
            color: var(--text-secondary);
            margin-bottom: 7px;
        }

        .input-box {
            position: relative;
            display: flex;
            align-items: center;
        }

        .input-icon {
            position: absolute;
            left: 14px;
            font-size: 1rem;
            opacity: 0.85;
            pointer-events: none;
        }

        .input-box input {
            width: 100%;
            padding: 0.84rem 2.7rem 0.84rem 2.65rem;
            border-radius: 13px;
            border: 1.5px solid var(--border-color);
            background: var(--input-bg);
            color: var(--text-primary);
            font-size: 0.94rem;
            transition: all 0.22s ease;
        }

        .input-box input:focus {
            outline: none;
            border-color: #f59e0b;
            box-shadow: 0 0 0 4px rgba(245, 158, 11, 0.2);
        }

        .toggle-pwd {
            position: absolute;
            right: 12px;
            background: none;
            border: none;
            color: var(--text-muted);
            cursor: pointer;
            font-size: 1.05rem;
            padding: 4px;
            transition: color 0.2s;
        }
        .toggle-pwd:hover { color: #fbbf24; }

        .btn-royal {
            position: relative;
            overflow: hidden;
            width: 100%;
            margin-top: 0.5rem;
            padding: 0.92rem 1.3rem;
            border-radius: 14px;
            border: 1px solid rgba(251, 191, 36, 0.55);
            background: linear-gradient(135deg, #7c3aed 0%, #9333ea 52%, #b45309 100%);
            color: #fff;
            font-size: 0.98rem;
            font-weight: 800;
            letter-spacing: 0.3px;
            cursor: pointer;
            box-shadow: 0 10px 28px rgba(124, 58, 237, 0.45);
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }

        .btn-royal::before {
            content: "";
            position: absolute;
            top: 0;
            left: -75%;
            width: 50%;
            height: 100%;
            background: linear-gradient(120deg, transparent, rgba(255, 255, 255, 0.32), transparent);
            transform: skewX(-22deg);
            transition: left 0.55s ease;
        }

        .btn-royal:hover {
            transform: translateY(-2px);
            box-shadow: 0 14px 34px rgba(245, 158, 11, 0.35);
        }

        .btn-royal:hover::before { left: 130%; }

        .security-note {
            margin-top: 1.6rem;
            padding-top: 1.1rem;
            border-top: 1px solid var(--border-color);
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 0.77rem;
            color: var(--text-muted);
        }

        @media (max-width: 860px) {
            .auth-shell { grid-template-columns: 1fr; max-width: 460px; }
            .auth-showcase { padding: 1.8rem 1.5rem; border-right: none; border-bottom: 1px solid rgba(251, 191, 36, 0.28); }
            .auth-form-panel { padding: 2rem 1.5rem; }
        }
    </style>
</head>
<body>

<button type="button" class="theme-top" onclick="toggleLoginTheme()">
    <span id="loginThemeIcon">☀️</span>
    <span id="loginThemeLabel">Mode Clair</span>
</button>

<div class="auth-shell">
    <section class="auth-showcase">
        <div class="showcase-top">
            <span class="royal-badge">👑 Ars Goetia Uni</span>
            <span class="live-dot">Base connectée</span>
        </div>

        <div class="brand-hero">
            <div class="astrolabe-wrap">
                <div class="astrolabe-ring"></div>
                <div class="stolas-medallion">
                    <?php if (is_file('assets/stolas.png')): ?>
                        <img src="assets/stolas.png" alt="Stolas">
                    <?php else: ?>
                        <span>🦉</span>
                    <?php endif; ?>
                </div>
            </div>
            <div>
                <h2>Scolarité &amp; Gestion</h2>
                <p>Aperçu en temps réel des effectifs universitaires et des parcours académiques.</p>
            </div>
        </div>

        <div class="preview-window">
            <div class="preview-header">
                <div class="window-dots">
                    <span></span><span></span><span></span>
                </div>
                <span class="preview-caption">📊 Aperçu Tableau de bord</span>
            </div>

            <div class="preview-kpis">
                <div class="kpi-mini">
                    <strong><?= $nbEtudiants ?></strong>
                    <span>Étudiants</span>
                </div>
                <div class="kpi-mini">
                    <strong><?= $nbDepartements ?></strong>
                    <span>Départements</span>
                </div>
                <div class="kpi-mini">
                    <strong><?= $nbParcours ?></strong>
                    <span>Parcours</span>
                </div>
            </div>

            <?php if (!empty($apercuDeps)): ?>
                <div class="preview-bars">
                    <?php
                    $maxDep = max(1, max(array_column($apercuDeps, 'total')));
                    foreach ($apercuDeps as $dep):
                        $pct = (int) round(($dep['total'] / $maxDep) * 100);
                    ?>
                    <div class="bar-row">
                        <div class="bar-meta">
                            <span><?= htmlspecialchars($dep['nom']) ?></span>
                            <span><?= (int) $dep['total'] ?> étu.</span>
                        </div>
                        <div class="bar-track">
                            <div class="bar-fill" style="width: <?= $pct ?>%;"></div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <div class="modules-strip">
            <div class="mod-chip">🎓 Dossiers Étudiants</div>
            <div class="mod-chip">🔄 Réinscriptions 2026</div>
            <div class="mod-chip">🏛️ Départements &amp; Parcours</div>
            <div class="mod-chip">🗄️ Corbeille &amp; Sécurité</div>
        </div>
    </section>

    <section class="auth-form-panel">
        <div class="form-head">
            <h1>Bienvenue ✨</h1>
            <p>Connectez-vous pour gérer l'ensemble de la plateforme.</p>
        </div>

        <?php if ($erreur !== ''): ?>
            <div class="alert-error">⚠️ <?= htmlspecialchars($erreur) ?></div>
        <?php endif; ?>

        <form method="POST" autocomplete="off">
            <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['csrf']) ?>">

            <div class="field-group">
                <label for="identifiant">Identifiant ou Email</label>
                <div class="input-box">
                    <span class="input-icon">👤</span>
                    <input type="text" id="identifiant" name="identifiant" placeholder="Ex: admin ou admin@uni.mg" value="<?= htmlspecialchars($identifiantSaisi) ?>" required autofocus>
                </div>
            </div>

            <div class="field-group">
                <label for="password">Mot de passe</label>
                <div class="input-box">
                    <span class="input-icon">🔑</span>
                    <input type="password" id="password" name="password" placeholder="••••••••" required>
                    <button type="button" class="toggle-pwd" onclick="togglePassword()" title="Afficher / masquer">👁️</button>
                </div>
            </div>

            <button type="submit" class="btn-royal">Accéder au tableau de bord →</button>
        </form>

        <div class="security-note">
            <span>🔒 Session &amp; CSRF protégés</span>
            <span>Année 2026–2027</span>
        </div>
    </section>
</div>

<script>
function updateLoginThemeBtn(theme) {
    var icon = document.getElementById('loginThemeIcon');
    var label = document.getElementById('loginThemeLabel');
    if (theme === 'light') {
        icon.textContent = '🌙';
        label.textContent = 'Mode Sombre';
    } else {
        icon.textContent = '☀️';
        label.textContent = 'Mode Clair';
    }
}

function toggleLoginTheme() {
    var current = document.documentElement.getAttribute('data-theme');
    var next = (current === 'light') ? 'dark' : 'light';
    document.documentElement.setAttribute('data-theme', next);
    localStorage.setItem('stolas_ui_theme', next);
    updateLoginThemeBtn(next);
}

function togglePassword() {
    var input = document.getElementById('password');
    input.type = (input.type === 'password') ? 'text' : 'password';
}

document.addEventListener('DOMContentLoaded', function() {
    var current = document.documentElement.getAttribute('data-theme');
    if (!current) { current = 'dark'; }
    updateLoginThemeBtn(current);
});
</script>

</body>
</html>