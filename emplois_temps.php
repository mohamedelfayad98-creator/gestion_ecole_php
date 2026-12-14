<?php
session_start();
require_once __DIR__ . '/config/database.php';

if (empty($_SESSION['user_id'])) { header('Location: login.php'); exit; }
$nomUtilisateur = $_SESSION['user_nom'] ?? 'Administrateur';

$message = '';
$erreur = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = $_POST['act_edt'] ?? 'creneau';

    if ($act === 'ajouter_classe') {
        $nomCl = trim($_POST['nom_classe'] ?? '');
        $nivCl = trim($_POST['niveau_classe'] ?? 'Général');
        $filCl = trim($_POST['filiere_classe'] ?? 'Générale');
        if ($nomCl !== '') {
            $insCl = $pdo->prepare("INSERT INTO classes (nom_classe, niveau, filiere) VALUES (:nc, :nv, :fl)");
            $insCl->execute(['nc' => $nomCl, 'nv' => $nivCl, 'fl' => $filCl]);
            $message = "✅ Classe « {$nomCl} » enregistrée !";
        }
    } else {
        $jour = trim($_POST['jour'] ?? 'Lundi');
        $creneau = trim($_POST['creneau'] ?? '');
        $matiere = trim($_POST['matiere'] ?? '');
        $salle = trim($_POST['salle'] ?? '');

        $classesCoches = $_POST['classes_coches'] ?? [];
        $classeLibre = trim($_POST['classe_libre'] ?? '');
        $classesChoisies = !empty($classesCoches) ? $classesCoches : ($classeLibre !== '' ? [$classeLibre] : []);

        $profsCoches = $_POST['profs_coches'] ?? [];
        $profLibre = trim($_POST['prof_libre'] ?? '');
        $profsChoisis = !empty($profsCoches) ? $profsCoches : ($profLibre !== '' ? [$profLibre] : ['']);

        if ($creneau === '' || empty($classesChoisies) || $matiere === '' || $salle === '') {
            $erreur = "Renseignez l'horaire, la/les classe(s), la matière et la salle.";
        } else {
            $stmt = $pdo->prepare("INSERT INTO emplois_du_temps (jour, creneau, classe_nom, matiere, enseignant_nom, salle) VALUES (:j, :c, :cl, :m, :e, :s)");
            foreach ($classesChoisies as $clNom) {
                foreach ($profsChoisis as $prNom) {
                    $stmt->execute([
                        'j' => $jour,
                        'c' => $creneau,
                        'cl' => trim((string) $clNom),
                        'm' => $matiere,
                        'e' => trim((string) $prNom),
                        's' => $salle,
                    ]);
                }
            }
            $message = "✅ Créneau enregistré dans l'emploi du temps !";
        }
    }
}

$profsEnregistres = $pdo->query("SELECT id, nom, specialite FROM enseignants ORDER BY nom ASC")->fetchAll();
$classesEnregistrees = $pdo->query("SELECT id, nom_classe, niveau, filiere FROM classes ORDER BY nom_classe ASC")->fetchAll();
$creneaux = $pdo->query("SELECT * FROM emplois_du_temps ORDER BY id DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>🗓️ Emplois du temps &amp; Classes</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <header class="topbar">
        <div class="topbar-brand"><span class="brand-pill">🗓️ Planning</span><span>Emplois du temps &amp; Classes</span></div>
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
            <a class="nav-item active" href="emplois_temps.php">🗓️ Emplois du temps &amp; Classes</a>
            <a class="nav-item" href="communication_ressources.php">💬 Comm. &amp; Ressources</a>
        </aside>
        <main class="main-area">
            <div class="dash-header"><h1>🗓️ Emplois du temps &amp; Classes</h1></div>
            <?php if ($message !== ''): ?><div class="alert-ok"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
            <?php if ($erreur !== ''): ?><div class="alert-err"><?= htmlspecialchars($erreur, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>

            <div class="card-box">
                <h2>➕ Ajouter un créneau</h2>
                <form method="POST" action="emplois_temps.php" class="form-grid">
                    <input type="hidden" name="act_edt" value="creneau">
                    <div><label for="jour">📅 Jour</label><select id="jour" name="jour"><option>Lundi</option><option>Mardi</option><option>Mercredi</option><option>Jeudi</option><option>Vendredi</option><option>Samedi</option></select></div>
                    <div><label for="creneau">🕒 Horaire *</label><input type="text" id="creneau" name="creneau" required placeholder="08h00 - 10h00"></div>

                    <div>
                        <label>🏫 Classe(s)</label>
                        <?php if (!empty($classesEnregistrees)): ?>
                            <div class="check-list">
                                <?php foreach ($classesEnregistrees as $cl): ?>
                                    <label class="check-row">
                                        <input type="checkbox" name="classes_coches[]" value="<?= htmlspecialchars($cl['nom_classe'], ENT_QUOTES, 'UTF-8') ?>">
                                        <span><?= htmlspecialchars($cl['nom_classe'] . ' (' . $cl['niveau'] . ')', ENT_QUOTES, 'UTF-8') ?></span>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <input type="text" name="classe_libre" required placeholder="Nom de la classe">
                        <?php endif; ?>
                    </div>

                    <div>
                        <label>👨‍🏫 Enseignant(s)</label>
                        <?php if (!empty($profsEnregistres)): ?>
                            <div class="check-list">
                                <?php foreach ($profsEnregistres as $pr): ?>
                                    <label class="check-row">
                                        <input type="checkbox" name="profs_coches[]" value="<?= htmlspecialchars($pr['nom'], ENT_QUOTES, 'UTF-8') ?>">
                                        <span><?= htmlspecialchars($pr['nom'] . ' (' . $pr['specialite'] . ')', ENT_QUOTES, 'UTF-8') ?></span>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <input type="text" name="prof_libre" placeholder="Nom de l'enseignant (saisie libre)">
                        <?php endif; ?>
                    </div>

                    <div><label for="matiere">📖 Matière *</label><input type="text" id="matiere" name="matiere" required placeholder="Mathématiques"></div>
                    <div><label for="salle">🚪 Salle *</label><input type="text" id="salle" name="salle" required placeholder="Salle 101"></div>
                    <div><button type="submit" class="frame-action">💾 Enregistrer le créneau</button></div>
                </form>
            </div>

            <div class="card-box">
                <h2>🏫 Classes enregistrées (<?= count($classesEnregistrees) ?>)</h2>
                <form method="POST" action="emplois_temps.php" class="form-grid" style="margin-bottom:12px;">
                    <input type="hidden" name="act_edt" value="ajouter_classe">
                    <div><label for="nom_classe">➕ Nouvelle classe *</label><input type="text" id="nom_classe" name="nom_classe" required placeholder="Ex: L2 Informatique"></div>
                    <div><label for="niveau_classe">📊 Niveau</label><input type="text" id="niveau_classe" name="niveau_classe" value="Université"></div>
                    <div><label for="filiere_classe">🎓 Filière</label><input type="text" id="filiere_classe" name="filiere_classe" value="Informatique &amp; Gestion"></div>
                    <div><button type="submit" class="mode-pill active">➕ Ajouter la classe</button></div>
                </form>
                <table class="dark-table">
                    <thead><tr><th>Classe</th><th>Niveau</th><th>Filière</th></tr></thead>
                    <tbody>
                        <?php foreach ($classesEnregistrees as $cl): ?>
                            <tr>
                                <td><?= htmlspecialchars($cl['nom_classe'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars($cl['niveau'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars($cl['filiere'], ENT_QUOTES, 'UTF-8') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div class="card-box">
                <h2>📋 Planning (<?= count($creneaux) ?>)</h2>
                <table class="dark-table">
                    <thead><tr><th>Jour</th><th>Horaire</th><th>Classe</th><th>Matière</th><th>Enseignant</th><th>Salle</th></tr></thead>
                    <tbody>
                        <?php if (empty($creneaux)): ?><tr><td colspan="6">Aucun créneau.</td></tr><?php else: ?>
                            <?php foreach ($creneaux as $cr): ?>
                                <tr>
                                    <td><?= htmlspecialchars($cr['jour'], ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= htmlspecialchars($cr['creneau'], ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= htmlspecialchars($cr['classe_nom'], ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= htmlspecialchars($cr['matiere'], ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= htmlspecialchars($cr['enseignant_nom'] ?: '-', ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><span class="badge badge-ok"><?= htmlspecialchars($cr['salle'], ENT_QUOTES, 'UTF-8') ?></span></td>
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
