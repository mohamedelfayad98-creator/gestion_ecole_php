<?php
session_start();
require_once __DIR__ . '/config/database.php';

if (empty($_SESSION['user_id'])) { header('Location: login.php'); exit; }
$nomUtilisateur = $_SESSION['user_nom'] ?? 'Administrateur';
$vue = $_GET['vue'] ?? 'communication';
if (!in_array($vue, ['communication', 'ressources'], true)) { $vue = 'communication'; }

$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form_type = $_POST['form_type'] ?? '';
    if ($form_type === 'comm') {
        $vue = 'communication';
        $stmt = $pdo->prepare("INSERT INTO communications (canal, destinataire, objet, date_envoi) VALUES (:c, :d, :o, :dt)");
        $stmt->execute([
            'c' => trim($_POST['canal'] ?? 'SMS'),
            'd' => trim($_POST['destinataire'] ?? ''),
            'o' => trim($_POST['objet'] ?? ''),
            'dt' => trim($_POST['date_envoi'] ?? date('Y-m-d')),
        ]);
        $message = "✅ Communication enregistrée !";
    } elseif ($form_type === 'ress') {
        $vue = 'ressources';
        $stmt = $pdo->prepare("INSERT INTO ressources_scolaires (categorie, designation, quantite, etat) VALUES (:cat, :des, :qte, :et)");
        $stmt->execute([
            'cat' => trim($_POST['categorie'] ?? 'Salle'),
            'des' => trim($_POST['designation'] ?? ''),
            'qte' => max(1, (int) ($_POST['quantite'] ?? 1)),
            'et' => trim($_POST['etat'] ?? 'Disponible'),
        ]);
        $message = "✅ Ressource enregistrée !";
    }
}

$comms = $pdo->query("SELECT * FROM communications ORDER BY id DESC")->fetchAll();
$ressources = $pdo->query("SELECT * FROM ressources_scolaires ORDER BY id DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>💬 Communication &amp; 🏫 Ressources</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <header class="topbar">
        <div class="topbar-brand"><span class="brand-pill">💬 🏫</span><span>Communication &amp; Ressources</span></div>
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
            <a class="nav-item" href="enseignants.php">👨‍🏫 Enseignants</a>
            <a class="nav-item" href="emplois_temps.php">🗓️ Emplois du temps &amp; Classes</a>
            <a class="nav-item active" href="communication_ressources.php">💬 Comm. &amp; Ressources</a>
        </aside>
        <main class="main-area">
            <div class="dash-header">
                <h1>💬 Communication &amp; 🏫 Ressources Scolaires</h1>
                <div class="mode-pills">
                    <a class="mode-pill <?= $vue === 'communication' ? 'active' : '' ?>" href="communication_ressources.php?vue=communication">💬 Communication</a>
                    <a class="mode-pill <?= $vue === 'ressources' ? 'active' : '' ?>" href="communication_ressources.php?vue=ressources">🏫 Ressources</a>
                </div>
            </div>
            <?php if ($message !== ''): ?><div class="alert-ok"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
            <?php if ($vue === 'communication'): ?>
                <div class="card-box">
                    <h2>➕ Enregistrer un message / convocation</h2>
                    <form method="POST" action="communication_ressources.php?vue=communication" class="form-grid">
                        <input type="hidden" name="form_type" value="comm">
                        <div><label for="canal">📡 Canal</label><select id="canal" name="canal"><option>SMS</option><option>Notification</option><option>Message aux parents</option><option>Convocation</option><option>Communication interne</option></select></div>
                        <div><label for="destinataire">👤 Destinataire *</label><input type="text" id="destinataire" name="destinataire" required placeholder="Parents"></div>
                        <div><label for="objet">📝 Objet *</label><input type="text" id="objet" name="objet" required placeholder="Réunion"></div>
                        <div><label for="date_envoi">📅 Date *</label><input type="date" id="date_envoi" name="date_envoi" value="<?= htmlspecialchars(date('Y-m-d'), ENT_QUOTES, 'UTF-8') ?>" required></div>
                        <div><button type="submit" class="frame-action">💾 Enregistrer</button></div>
                    </form>
                </div>
                <div class="card-box">
                    <h2>📋 Historique (<?= count($comms) ?>)</h2>
                    <table class="dark-table">
                        <thead><tr><th>Date</th><th>Canal</th><th>Destinataire</th><th>Objet</th></tr></thead>
                        <tbody>
                            <?php if (empty($comms)): ?><tr><td colspan="4">Aucune communication.</td></tr><?php else: ?>
                                <?php foreach ($comms as $c): ?>
                                    <tr><td><?= htmlspecialchars($c['date_envoi'], ENT_QUOTES, 'UTF-8') ?></td><td><span class="badge badge-ok"><?= htmlspecialchars($c['canal'], ENT_QUOTES, 'UTF-8') ?></span></td><td><?= htmlspecialchars($c['destinataire'], ENT_QUOTES, 'UTF-8') ?></td><td><?= htmlspecialchars($c['objet'], ENT_QUOTES, 'UTF-8') ?></td></tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="card-box">
                    <h2>➕ Ajouter une ressource</h2>
                    <form method="POST" action="communication_ressources.php?vue=ressources" class="form-grid">
                        <input type="hidden" name="form_type" value="ress">
                        <div><label for="categorie">🏷️ Catégorie</label><select id="categorie" name="categorie"><option>Salle</option><option>Laboratoire</option><option>Équipement</option><option>Matériel informatique</option><option>Bibliothèque</option></select></div>
                        <div><label for="designation">🏫 Désignation *</label><input type="text" id="designation" name="designation" required placeholder="Salle Info 1"></div>
                        <div><label for="quantite">🔢 Quantité</label><input type="number" id="quantite" name="quantite" min="1" value="1"></div>
                        <div><label for="etat">📌 État</label><select id="etat" name="etat"><option>Disponible</option><option>Occupée</option><option>Maintenance</option></select></div>
                        <div><button type="submit" class="frame-action">💾 Ajouter</button></div>
                    </form>
                </div>
                <div class="card-box">
                    <h2>📋 Inventaire (<?= count($ressources) ?>)</h2>
                    <table class="dark-table">
                        <thead><tr><th>Catégorie</th><th>Désignation</th><th>Quantité</th><th>État</th></tr></thead>
                        <tbody>
                            <?php if (empty($ressources)): ?><tr><td colspan="4">Aucune ressource.</td></tr><?php else: ?>
                                <?php foreach ($ressources as $r): ?>
                                    <tr><td><?= htmlspecialchars($r['categorie'], ENT_QUOTES, 'UTF-8') ?></td><td><?= htmlspecialchars($r['designation'], ENT_QUOTES, 'UTF-8') ?></td><td><?= (int) $r['quantite'] ?></td><td><span class="badge badge-ok"><?= htmlspecialchars($r['etat'], ENT_QUOTES, 'UTF-8') ?></span></td></tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </main>
    </div>
</body>
</html>
