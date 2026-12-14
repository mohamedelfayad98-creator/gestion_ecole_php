<?php
session_start();
require_once __DIR__ . '/config/database.php';

if (empty($_SESSION['user_id'])) { header('Location: login.php'); exit; }
$nomUtilisateur = $_SESSION['user_nom'] ?? 'Administrateur';

$message = '';
$erreur = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = $_POST['act_fil'] ?? 'add';
    if ($act === 'add') {
        $nomF = trim($_POST['nom_filiere'] ?? '');
        $descF = trim($_POST['description'] ?? '');
        if ($nomF === '') {
            $erreur = "Saisissez le nom de la filière.";
        } else {
            $ins = $pdo->prepare("INSERT INTO filieres (nom_filiere, description) VALUES (:n, :d)");
            $ins->execute(['n' => $nomF, 'd' => $descF !== '' ? $descF : null]);
            $message = "✅ Filière « {$nomF} » ajoutée !";
        }
    } elseif ($act === 'delete') {
        $fid = (int) ($_POST['filiere_id'] ?? 0);
        if ($fid > 0) {
            $pdo->prepare("DELETE FROM filieres WHERE id = :id")->execute(['id' => $fid]);
            $message = "✅ Filière supprimée.";
        }
    }
}

$filieresDb = $pdo->query("SELECT * FROM filieres ORDER BY id ASC")->fetchAll();
$toutesFilieres = get_all_filieres($pdo, $FILIERES_CODE);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>🎓 Filières</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <header class="topbar">
        <div class="topbar-brand"><span class="brand-pill">🎓 Filières</span><span>Gestion des Filières</span></div>
        <div class="topbar-right"><span>👤 <?= htmlspecialchars($nomUtilisateur, ENT_QUOTES, 'UTF-8') ?></span><a href="login.php?logout=1">🚪 Déconnexion</a></div>
    </header>
    <div class="app-shell">
        <aside class="sidebar">
            <div class="sidebar-label">📌 Navigation</div>
            <a class="nav-item" href="index.php">🎯 Tableau de bord</a>
            <a class="nav-item" href="etudiants.php?mode=inscription">🆕 Page Inscription</a>
            <a class="nav-item" href="etudiants.php?mode=reinscription">🔄 Page Réinscription</a>
            <a class="nav-item" href="profil.php">🪪 Profils Élèves (Photo)</a>
            <a class="nav-item active" href="filieres.php">🎓 Filières</a>
            <a class="nav-item" href="resultats_examens.php">📊 Résultats &amp; Bulletin PDF</a>
            <a class="nav-item" href="pointage.php">⏰ Absences &amp; Discipline</a>
            <a class="nav-item" href="comptabilite.php">💰 Finances &amp; Frais</a>
            <a class="nav-item" href="enseignants.php">👨‍🏫 Enseignants</a>
            <a class="nav-item" href="emplois_temps.php">🗓️ Emplois du temps &amp; Classes</a>
            <a class="nav-item" href="communication_ressources.php">💬 Comm. &amp; Ressources</a>
        </aside>
        <main class="main-area">
            <div class="dash-header"><h1>🎓 Filières (<?= count($toutesFilieres) ?>)</h1></div>
            <?php if ($message !== ''): ?><div class="alert-ok"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
            <?php if ($erreur !== ''): ?><div class="alert-err"><?= htmlspecialchars($erreur, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>

            <div class="card-box">
                <h2>➕ Ajouter une filière</h2>
                <div class="lookup-box" style="margin-bottom:12px;">
                    💡 Tu peux ajouter tes filières ici ou les écrire directement dans le tableau <code>$FILIERES_CODE</code> de <code>config/matieres_filieres.php</code>. Aucune filière n'est imposée par défaut.
                </div>
                <form method="POST" action="filieres.php" class="form-grid">
                    <input type="hidden" name="act_fil" value="add">
                    <div><label for="nom_filiere">🎓 Nom de la filière *</label><input type="text" id="nom_filiere" name="nom_filiere" required placeholder="Ex: Génie Logiciel / Comptabilité..."></div>
                    <div><label for="description">📝 Description (optionnel)</label><input type="text" id="description" name="description" placeholder="Précision sur la filière"></div>
                    <div><button type="submit" class="frame-action">💾 Enregistrer la filière</button></div>
                </form>
            </div>

            <div class="card-box">
                <h2>📋 Filières enregistrées en base (<?= count($filieresDb) ?>)</h2>
                <table class="dark-table">
                    <thead><tr><th>ID</th><th>Filière</th><th>Description</th><th>Action</th></tr></thead>
                    <tbody>
                        <?php if (empty($filieresDb)): ?>
                            <tr><td colspan="4">Aucune filière ajoutée pour l'instant.</td></tr>
                        <?php else: ?>
                            <?php foreach ($filieresDb as $fl): ?>
                                <tr>
                                    <td><?= (int) $fl['id'] ?></td>
                                    <td><span class="badge badge-ok"><?= htmlspecialchars($fl['nom_filiere'], ENT_QUOTES, 'UTF-8') ?></span></td>
                                    <td><?= htmlspecialchars($fl['description'] ?? '-', ENT_QUOTES, 'UTF-8') ?></td>
                                    <td>
                                        <form method="POST" action="filieres.php" style="display:inline;">
                                            <input type="hidden" name="act_fil" value="delete">
                                            <input type="hidden" name="filiere_id" value="<?= (int) $fl['id'] ?>">
                                            <button type="submit" class="mode-pill" onclick="return confirm('Supprimer cette filière ?')">🗑️ Supprimer</button>
                                        </form>
                                    </td>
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
