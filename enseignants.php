<?php
session_start();
require_once __DIR__ . '/config/database.php';

if (empty($_SESSION['user_id'])) { header('Location: login.php'); exit; }
$nomUtilisateur = $_SESSION['user_nom'] ?? 'Administrateur';

$message = '';
$erreur = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom = trim($_POST['nom'] ?? '');
    $specialite = trim($_POST['specialite'] ?? '');
    $charge = (int) ($_POST['charge_horaire'] ?? 18);
    $telephone = trim($_POST['telephone'] ?? '');
    $email = trim($_POST['email'] ?? '');

    if ($nom === '' || $specialite === '') {
        $erreur = "Renseignez le nom et la matière / spécialité.";
    } else {
        $stmt = $pdo->prepare("INSERT INTO enseignants (nom, specialite, charge_horaire, telephone, email) VALUES (:nom, :sp, :ch, :tel, :em)");
        $stmt->execute([
            'nom' => $nom,
            'sp' => $specialite,
            'ch' => max(1, $charge),
            'tel' => $telephone !== '' ? $telephone : null,
            'em' => $email !== '' ? $email : null,
        ]);
        $message = "✅ Enseignant enregistré !";
    }
}

$enseignants = $pdo->query("SELECT id, nom, specialite, charge_horaire, telephone, email FROM enseignants ORDER BY id DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>👨‍🏫 Enseignants</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <header class="topbar">
        <div class="topbar-brand"><span class="brand-pill">👨‍🏫 Profs</span><span>Enseignants</span></div>
        <div class="topbar-right"><span>👤 <?= htmlspecialchars($nomUtilisateur, ENT_QUOTES, 'UTF-8') ?></span><a href="login.php?logout=1">🚪 Déconnexion</a></div>
    </header>
    <div class="app-shell">
        <aside class="sidebar">
            <div class="sidebar-label">📌 Navigation</div>
            <a class="nav-item" href="index.php">🎯 Tableau de bord</a>
            <a class="nav-item" href="etudiants.php?mode=inscription">🆕 Page Inscription</a>
            <a class="nav-item" href="etudiants.php?mode=reinscription">🔄 Page Réinscription</a>
            <a class="nav-item" href="profil.php">🪪 Profils Élèves (Photo)</a>
            <a class="nav-item" href="filieres.php">🎓 Filières</a>
            <a class="nav-item" href="resultats_examens.php">📊 Résultats &amp; Bulletin PDF</a>
            <a class="nav-item" href="pointage.php">⏰ Absences &amp; Discipline</a>
            <a class="nav-item" href="comptabilite.php">💰 Finances &amp; Frais</a>
            <a class="nav-item active" href="enseignants.php">👨‍🏫 Enseignants</a>
            <a class="nav-item" href="emplois_temps.php">🗓️ Emplois du temps &amp; Classes</a>
            <a class="nav-item" href="communication_ressources.php">💬 Comm. &amp; Ressources</a>
        </aside>
        <main class="main-area">
            <div class="dash-header"><h1>👨‍🏫 Enseignants (<?= count($enseignants) ?>)</h1></div>
            <?php if ($message !== ''): ?><div class="alert-ok"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
            <?php if ($erreur !== ''): ?><div class="alert-err"><?= htmlspecialchars($erreur, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
            <div class="card-box">
                <h2>➕ Ajouter un enseignant</h2>
                <form method="POST" action="enseignants.php" class="form-grid">
                    <div><label for="nom">👤 Nom *</label><input type="text" id="nom" name="nom" required placeholder="Rakoto Jean"></div>
                    <div><label for="specialite">📖 Matière / Spécialité *</label><input type="text" id="specialite" name="specialite" required placeholder="Mathématiques"></div>
                    <div><label for="charge_horaire">🕒 Charge horaire (h/sem)</label><input type="number" id="charge_horaire" name="charge_horaire" min="1" value="18"></div>
                    <div><label for="telephone">📞 Téléphone</label><input type="text" id="telephone" name="telephone" placeholder="034 00 000 00"></div>
                    <div><label for="email">✉️ Email</label><input type="email" id="email" name="email" placeholder="prof@ecole.mg"></div>
                    <div><button type="submit" class="frame-action">💾 Enregistrer</button></div>
                </form>
            </div>
            <div class="card-box">
                <h2>📋 Liste (<?= count($enseignants) ?>)</h2>
                <table class="dark-table">
                    <thead><tr><th>ID</th><th>Nom</th><th>Matière</th><th>Charge</th><th>Téléphone</th><th>Email</th></tr></thead>
                    <tbody>
                        <?php if (empty($enseignants)): ?><tr><td colspan="6">Aucun enseignant.</td></tr><?php else: ?>
                            <?php foreach ($enseignants as $ens): ?>
                                <tr>
                                    <td><?= (int) $ens['id'] ?></td>
                                    <td><?= htmlspecialchars($ens['nom'], ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= htmlspecialchars($ens['specialite'], ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= (int) $ens['charge_horaire'] ?> h/sem</td>
                                    <td><?= htmlspecialchars($ens['telephone'] ?? '-', ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= htmlspecialchars($ens['email'] ?? '-', ENT_QUOTES, 'UTF-8') ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>
</body>
</html>
