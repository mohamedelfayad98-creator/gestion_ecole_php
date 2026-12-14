<?php
session_start();
require_once __DIR__ . '/config/database.php';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(24));
}

$stmtAdmin = $pdo->prepare("SELECT id FROM utilisateurs WHERE email = :email LIMIT 1");
$stmtAdmin->execute(['email' => 'admin@ecole.mg']);
if (!$stmtAdmin->fetch()) {
    $ins = $pdo->prepare(
        "INSERT INTO utilisateurs (nom, email, mot_de_passe, role, provider)
         VALUES (:nom, :email, :mot_de_passe, 'admin', 'local')"
    );
    $ins->execute([
        'nom' => 'Administrateur',
        'email' => 'admin@ecole.mg',
        'mot_de_passe' => password_hash('admin123', PASSWORD_DEFAULT),
    ]);
}

if (isset($_GET['logout'])) {
    $_SESSION = [];
    session_destroy();
    header('Location: login.php');
    exit;
}

if (!empty($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

$mode = $_POST['action_type'] ?? ($_GET['mode'] ?? 'login');
if (!in_array($mode, ['login', 'register'], true)) {
    $mode = 'login';
}

$erreur = '';
$emailSaisi = '';
$nomSaisi = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    if (!hash_equals($_SESSION['csrf_token'], $token)) {
        $erreur = "Session expirée. Veuillez recharger la page.";
    } else {
        $action = $_POST['action_type'] ?? 'login';

        if ($action === 'login') {
            $mode = 'login';
            $emailSaisi = trim($_POST['email'] ?? '');
            $mot_de_passe = $_POST['mot_de_passe'] ?? '';

            if ($emailSaisi === '' || $mot_de_passe === '') {
                $erreur = "Veuillez saisir votre adresse email et votre mot de passe.";
            } else {
                $stmt = $pdo->prepare("SELECT * FROM utilisateurs WHERE email = :email LIMIT 1");
                $stmt->execute(['email' => $emailSaisi]);
                $user = $stmt->fetch();

                if (!$user) {
                    $erreur = "Aucun compte trouvé avec cette adresse email.";
                } else {
                    $hashStocke = $user['mot_de_passe'] ?? ($user['password'] ?? '');
                    if ($hashStocke !== '' && (password_verify($mot_de_passe, $hashStocke) || hash_equals($hashStocke, $mot_de_passe))) {
                        session_regenerate_id(true);
                        $_SESSION['user_id'] = $user['id'];
                        $_SESSION['user_nom'] = $user['nom'] ?? $emailSaisi;
                        $_SESSION['user_email'] = $user['email'];
                        $_SESSION['user_role'] = $user['role'] ?? 'admin';
                        header('Location: index.php');
                        exit;
                    } else {
                        $erreur = "Mot de passe incorrect.";
                    }
                }
            }
        } elseif ($action === 'register') {
            $mode = 'register';
            $nomSaisi = trim($_POST['nom'] ?? '');
            $emailSaisi = trim($_POST['email'] ?? '');
            $mot_de_passe = $_POST['mot_de_passe'] ?? '';

            if ($nomSaisi === '' || !filter_var($emailSaisi, FILTER_VALIDATE_EMAIL) || strlen($mot_de_passe) < 4) {
                $erreur = "Renseignez un nom complet, un email valide et un mot de passe (4 caractères minimum).";
            } else {
                $chk = $pdo->prepare("SELECT id FROM utilisateurs WHERE email = :email LIMIT 1");
                $chk->execute(['email' => $emailSaisi]);
                if ($chk->fetch()) {
                    $erreur = "Cette adresse email est déjà enregistrée.";
                } else {
                    $ins = $pdo->prepare("INSERT INTO utilisateurs (nom, email, mot_de_passe, role, provider) VALUES (:nom, :email, :mot_de_passe, 'utilisateur', 'local')");
                    $ins->execute([
                        'nom' => $nomSaisi,
                        'email' => $emailSaisi,
                        'mot_de_passe' => password_hash($mot_de_passe, PASSWORD_DEFAULT),
                    ]);
                    session_regenerate_id(true);
                    $_SESSION['user_id'] = (int) $pdo->lastInsertId();
                    $_SESSION['user_nom'] = $nomSaisi;
                    $_SESSION['user_email'] = $emailSaisi;
                    $_SESSION['user_role'] = 'utilisateur';
                    header('Location: index.php');
                    exit;
                }
            }
        } elseif ($action === 'google_login') {
            $googleEmail = trim($_POST['google_email'] ?? '');
            $googleNom = trim($_POST['google_nom'] ?? '');
            if ($googleEmail === '' || !filter_var($googleEmail, FILTER_VALIDATE_EMAIL)) {
                $erreur = "Veuillez saisir une adresse Google (Gmail) valide.";
            } else {
                if ($googleNom === '') {
                    $googleNom = ucfirst(strstr($googleEmail, '@', true));
                }
                $chkG = $pdo->prepare("SELECT * FROM utilisateurs WHERE email = :email LIMIT 1");
                $chkG->execute(['email' => $googleEmail]);
                $userG = $chkG->fetch();
                if ($userG) {
                    $uid = (int) $userG['id'];
                    $unom = $userG['nom'] ?: $googleNom;
                    $urole = $userG['role'] ?? 'utilisateur';
                } else {
                    $insG = $pdo->prepare("INSERT INTO utilisateurs (nom, email, mot_de_passe, role, provider) VALUES (:nom, :email, :mot_de_passe, 'utilisateur', 'google')");
                    $insG->execute([
                        'nom' => $googleNom,
                        'email' => $googleEmail,
                        'mot_de_passe' => password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT),
                    ]);
                    $uid = (int) $pdo->lastInsertId();
                    $unom = $googleNom;
                    $urole = 'utilisateur';
                }
                session_regenerate_id(true);
                $_SESSION['user_id'] = $uid;
                $_SESSION['user_nom'] = $unom;
                $_SESSION['user_email'] = $googleEmail;
                $_SESSION['user_role'] = $urole;
                header('Location: index.php');
                exit;
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion — Portail Académique &amp; Gestion Scolaire</title>
    <style>
        :root {
            --bg-page: #050a18;
            --panel-left: linear-gradient(155deg, #0b1b3d 0%, #15367a 52%, #0a142e 100%);
            --panel-right: #0b152c;
            --input-bg: #060d1f;
            --border-subtle: #1f3768;
            --accent: #3b82f6;
            --accent-hover: #2563eb;
            --text-main: #f8fafc;
            --text-muted: #94a3b8;
        }

        * { box-sizing: border-box; }

        body {
            margin: 0;
            min-height: 100vh;
            font-family: "Inter", "Segoe UI", Roboto, Arial, sans-serif;
            background: radial-gradient(circle at 20% 20%, #10244d 0%, var(--bg-page) 68%);
            color: var(--text-main);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .auth-wrapper {
            width: 100%;
            max-width: 960px;
            min-height: 560px;
            background: var(--panel-right);
            border: 1px solid #23427d;
            border-radius: 18px;
            overflow: hidden;
            display: grid;
            grid-template-columns: 1.05fr 1fr;
            box-shadow: 0 28px 70px rgba(0, 0, 0, 0.65);
        }

        .brand-side {
            background: var(--panel-left);
            padding: 42px 38px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            border-right: 1px solid #1e3a70;
            position: relative;
        }

        .brand-badge {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            background: rgba(59, 130, 246, 0.16);
            border: 1px solid rgba(96, 165, 250, 0.4);
            padding: 7px 14px;
            border-radius: 999px;
            font-size: 12.5px;
            font-weight: 700;
            color: #93c5fd;
            width: fit-content;
        }

        .brand-hero h1 {
            margin: 22px 0 12px 0;
            font-size: 28px;
            line-height: 1.25;
            font-weight: 800;
            color: #ffffff;
        }

        .brand-hero p {
            margin: 0 0 24px 0;
            font-size: 14px;
            line-height: 1.6;
            color: #cbd5e1;
        }

        .feature-pills {
            display: grid;
            gap: 10px;
        }

        .feature-pill {
            display: flex;
            align-items: center;
            gap: 10px;
            background: rgba(6, 13, 31, 0.55);
            border: 1px solid rgba(59, 130, 246, 0.28);
            padding: 10px 14px;
            border-radius: 10px;
            font-size: 13px;
            color: #e2e8f0;
        }

        .brand-footer {
            font-size: 12px;
            color: #94a3b8;
            display: flex;
            align-items: center;
            justify-content: space-between;
            border-top: 1px solid rgba(148, 163, 184, 0.18);
            padding-top: 14px;
        }

        .form-side {
            padding: 40px 38px;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .form-head h2 {
            margin: 0 0 6px 0;
            font-size: 22px;
            font-weight: 700;
            color: #fff;
        }

        .form-head p {
            margin: 0 0 20px 0;
            font-size: 13.5px;
            color: var(--text-muted);
        }

        .btn-google {
            width: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            padding: 11px 14px;
            border-radius: 10px;
            border: 1px solid #33589e;
            background: #112144;
            color: #fff;
            font-size: 13.5px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.18s ease;
        }

        .btn-google:hover {
            background: #172c59;
            border-color: #60a5fa;
        }

        .divider {
            display: flex;
            align-items: center;
            gap: 12px;
            margin: 18px 0;
            color: var(--text-muted);
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 0.06em;
        }

        .divider::before,
        .divider::after {
            content: "";
            flex: 1;
            height: 1px;
            background: var(--border-subtle);
        }

        .auth-tabs {
            display: grid;
            grid-template-columns: 1fr 1fr;
            background: var(--input-bg);
            border: 1px solid var(--border-subtle);
            border-radius: 10px;
            padding: 4px;
            margin-bottom: 18px;
        }

        .auth-tab {
            text-align: center;
            padding: 8px 10px;
            border-radius: 7px;
            text-decoration: none;
            font-size: 13px;
            font-weight: 600;
            color: var(--text-muted);
            transition: all 0.15s ease;
        }

        .auth-tab.active {
            background: var(--accent-hover);
            color: #fff;
        }

        .field {
            margin-bottom: 14px;
        }

        .field label {
            display: block;
            font-size: 12.5px;
            font-weight: 600;
            color: #cbd5e1;
            margin-bottom: 6px;
        }

        .input-wrap {
            position: relative;
            display: flex;
            align-items: center;
        }

        .input-wrap input {
            width: 100%;
            padding: 11px 13px;
            border-radius: 9px;
            border: 1px solid #284682;
            background: var(--input-bg);
            color: #fff;
            font-size: 13.5px;
            outline: none;
            transition: border-color 0.15s ease, box-shadow 0.15s ease;
        }

        .input-wrap input:focus {
            border-color: var(--accent);
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.2);
        }

        .toggle-pwd {
            position: absolute;
            right: 10px;
            background: transparent;
            border: none;
            color: #93c5fd;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            padding: 4px 6px;
        }

        .btn-submit {
            width: 100%;
            padding: 12px;
            margin-top: 4px;
            border: none;
            border-radius: 10px;
            background: linear-gradient(90deg, #1d4ed8, #3b82f6);
            color: #fff;
            font-size: 14px;
            font-weight: 700;
            cursor: pointer;
            box-shadow: 0 8px 20px rgba(37, 99, 235, 0.35);
            transition: transform 0.12s ease, background 0.15s ease;
        }

        .btn-submit:hover {
            background: linear-gradient(90deg, #2563eb, #60a5fa);
            transform: translateY(-1px);
        }

        .alert-err {
            background: rgba(244, 63, 94, 0.15);
            border: 1px solid #f43f5e;
            color: #fda4af;
            padding: 10px 13px;
            border-radius: 9px;
            margin-bottom: 14px;
            font-size: 13px;
        }

        .demo-hint {
            margin-top: 16px;
            padding: 10px 12px;
            background: rgba(59, 130, 246, 0.1);
            border: 1px dashed #2d559e;
            border-radius: 8px;
            font-size: 12px;
            color: #93c5fd;
            text-align: center;
        }

        .modal-bg {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(3, 7, 18, 0.78);
            backdrop-filter: blur(4px);
            align-items: center;
            justify-content: center;
            padding: 16px;
            z-index: 99;
        }

        .modal-bg.open { display: flex; }

        .modal-box {
            background: #0e1b38;
            border: 1px solid #3b82f6;
            border-radius: 14px;
            padding: 24px;
            width: 100%;
            max-width: 400px;
            box-shadow: 0 24px 60px rgba(0, 0, 0, 0.7);
        }

        @media (max-width: 820px) {
            .auth-wrapper { grid-template-columns: 1fr; }
            .brand-side { padding: 28px 24px; }
            .form-side { padding: 28px 24px; }
        }
    </style>
</head>
<body>
    <div class="auth-wrapper">
        <section class="brand-side">
            <div>
                <div class="brand-badge">🎓 GESTION SCOLAIRE &amp; UNIVERSITAIRE</div>
                <div class="brand-hero">
                    <h1>Plateforme complète de pilotage scolaire</h1>
                    <p>Inscriptions, profils élèves avec photo, filières personnalisées, saisie des notes, bulletins PDF, absences, finances et emplois du temps.</p>
                </div>
                <div class="feature-pills">
                    <div class="feature-pill">🪪 <span>Recherche rapide par matricule &amp; dossier photo</span></div>
                    <div class="feature-pill">📚 <span>Filières et matières 100 % personnalisables</span></div>
                    <div class="feature-pill">🖨️ <span>Génération directe de bulletins officiels en PDF</span></div>
                </div>
            </div>
            <div class="brand-footer">
                <span>🔒 Accès sécurisé PHP / MySQL</span>
                <span>Version Établissement</span>
            </div>
        </section>

        <section class="form-side">
            <div class="form-head">
                <h2><?= $mode === 'register' ? 'Créer un compte administrateur' : 'Bienvenue sur votre espace' ?></h2>
                <p><?= $mode === 'register' ? 'Renseignez vos informations pour accéder au tableau de bord.' : 'Connectez-vous pour gérer votre établissement.' ?></p>
            </div>

            <button type="button" class="btn-google" id="openG">
                <svg width="18" height="18" viewBox="0 0 48 48" aria-hidden="true">
                    <path fill="#EA4335" d="M24 9.5c3.54 0 6.71 1.22 9.21 3.6l6.85-6.85C35.9 2.38 30.47 0 24 0 14.62 0 6.51 5.38 2.56 13.22l7.98 6.19C12.43 13.72 17.74 9.5 24 9.5z"/>
                    <path fill="#4285F4" d="M46.98 24.55c0-1.57-.15-3.09-.38-4.55H24v9.02h12.94c-.58 2.96-2.26 5.48-4.78 7.18l7.73 6c4.51-4.18 7.09-10.36 7.09-17.65z"/>
                    <path fill="#FBBC05" d="M10.53 28.59c-.48-1.45-.76-2.99-.76-4.59s.27-3.14.76-4.59l-7.98-6.19C.92 16.46 0 20.12 0 24c0 3.88.92 7.54 2.56 10.78l7.97-6.19z"/>
                    <path fill="#34A853" d="M24 48c6.48 0 11.93-2.13 15.89-5.81l-7.73-6c-2.15 1.45-4.92 2.3-8.16 2.3-6.26 0-11.57-4.22-13.47-9.91l-7.98 6.19C6.51 42.62 14.62 48 24 48z"/>
                </svg>
                <span>Continuer avec Google</span>
            </button>

            <div class="divider">ou avec votre email</div>

            <div class="auth-tabs">
                <a href="login.php?mode=login" class="auth-tab <?= $mode === 'login' ? 'active' : '' ?>">Se connecter</a>
                <a href="login.php?mode=register" class="auth-tab <?= $mode === 'register' ? 'active' : '' ?>">Créer un compte</a>
            </div>

            <?php if ($erreur !== ''): ?>
                <div class="alert-err"><?= htmlspecialchars($erreur, ENT_QUOTES, 'UTF-8') ?></div>
            <?php endif; ?>

            <?php if ($mode === 'login'): ?>
                <form method="POST" action="login.php">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                    <input type="hidden" name="action_type" value="login">
                    <div class="field">
                        <label for="email">Adresse email</label>
                        <div class="input-wrap">
                            <input type="email" id="email" name="email" required autocomplete="email" placeholder="admin@ecole.mg" value="<?= htmlspecialchars($emailSaisi, ENT_QUOTES, 'UTF-8') ?>">
                        </div>
                    </div>
                    <div class="field">
                        <label for="mot_de_passe">Mot de passe</label>
                        <div class="input-wrap">
                            <input type="password" id="mot_de_passe" name="mot_de_passe" required autocomplete="current-password" placeholder="Votre mot de passe">
                            <button type="button" class="toggle-pwd" onclick="togglePassword('mot_de_passe', this)">Afficher</button>
                        </div>
                    </div>
                    <button type="submit" class="btn-submit">Se connecter au tableau de bord</button>
                </form>
                <div class="demo-hint">Compte par défaut : <strong>admin@ecole.mg</strong> · Mot de passe : <strong>admin123</strong></div>
            <?php else: ?>
                <form method="POST" action="login.php">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                    <input type="hidden" name="action_type" value="register">
                    <div class="field">
                        <label for="nom">Nom complet</label>
                        <div class="input-wrap">
                            <input type="text" id="nom" name="nom" required placeholder="Ex: Rakoto Jean" value="<?= htmlspecialchars($nomSaisi, ENT_QUOTES, 'UTF-8') ?>">
                        </div>
                    </div>
                    <div class="field">
                        <label for="reg_email">Adresse email</label>
                        <div class="input-wrap">
                            <input type="email" id="reg_email" name="email" required placeholder="nom@ecole.mg" value="<?= htmlspecialchars($emailSaisi, ENT_QUOTES, 'UTF-8') ?>">
                        </div>
                    </div>
                    <div class="field">
                        <label for="reg_mdp">Mot de passe (4 caractères min.)</label>
                        <div class="input-wrap">
                            <input type="password" id="reg_mdp" name="mot_de_passe" required minlength="4" placeholder="Choisissez un mot de passe">
                            <button type="button" class="toggle-pwd" onclick="togglePassword('reg_mdp', this)">Afficher</button>
                        </div>
                    </div>
                    <button type="submit" class="btn-submit">Créer mon compte et accéder</button>
                </form>
            <?php endif; ?>
        </section>
    </div>

    <div class="modal-bg" id="gModal">
        <div class="modal-box">
            <h3 style="margin:0 0 6px 0;font-size:18px;">Connexion avec Google</h3>
            <p style="margin:0 0 14px 0;font-size:12.5px;color:#94a3b8;">Saisissez votre adresse Gmail pour ouvrir votre session.</p>
            <form method="POST" action="login.php">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="action_type" value="google_login">
                <div class="field">
                    <label for="google_email">Adresse Gmail *</label>
                    <div class="input-wrap">
                        <input type="email" id="google_email" name="google_email" required placeholder="exemple@gmail.com">
                    </div>
                </div>
                <div class="field">
                    <label for="google_nom">Nom affiché</label>
                    <div class="input-wrap">
                        <input type="text" id="google_nom" name="google_nom" placeholder="Votre nom complet">
                    </div>
                </div>
                <div style="display:flex;gap:10px;justify-content:flex-end;margin-top:16px;">
                    <button type="button" id="closeG" style="padding:9px 14px;border-radius:8px;border:1px solid #3b82f6;background:transparent;color:#fff;cursor:pointer;font-weight:600;">Annuler</button>
                    <button type="submit" class="btn-submit" style="width:auto;padding:9px 18px;margin:0;">Continuer</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function togglePassword(inputId, btn) {
            const inp = document.getElementById(inputId);
            if (!inp) return;
            if (inp.type === 'password') {
                inp.type = 'text';
                btn.textContent = 'Masquer';
            } else {
                inp.type = 'password';
                btn.textContent = 'Afficher';
            }
        }
        const gModal = document.getElementById('gModal');
        document.getElementById('openG').addEventListener('click', () => gModal.classList.add('open'));
        document.getElementById('closeG').addEventListener('click', () => gModal.classList.remove('open'));
        gModal.addEventListener('click', (e) => { if (e.target === gModal) gModal.classList.remove('open'); });
    </script>
</body>
</html>
