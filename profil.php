<?php
session_start();
require_once __DIR__ . '/config/database.php';

if (empty($_SESSION['user_id'])) { header('Location: login.php'); exit; }
$nomUtilisateur = $_SESSION['user_nom'] ?? 'Administrateur';

$message = '';
$erreur = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = $_POST['act_profil'] ?? 'update';
    $eid = (int) ($_POST['etudiant_id'] ?? 0);
    if ($eid > 0) {
        $photoPath = save_uploaded_photo('photo');
        if ($photoPath !== null) {
            $pdo->prepare("UPDATE etudiants SET photo = :ph WHERE id = :id")->execute(['ph' => $photoPath, 'id' => $eid]);
        }
        $upd = $pdo->prepare("
            UPDATE etudiants
            SET nom = :nom, filiere = :fil, classe_id = :cid, telephone = :tel, tuteur = :tut, adresse = :adr
            WHERE id = :id
        ");
        $upd->execute([
            'nom' => trim($_POST['nom'] ?? ''),
            'fil' => trim($_POST['filiere'] ?? ''),
            'cid' => ((int) ($_POST['classe_id'] ?? 0)) > 0 ? (int) $_POST['classe_id'] : null,
            'tel' => trim($_POST['telephone'] ?? '') ?: null,
            'tut' => trim($_POST['tuteur'] ?? '') ?: null,
            'adr' => trim($_POST['adresse'] ?? '') ?: null,
            'id' => $eid,
        ]);
        $message = "✅ Profil élève mis à jour !";
    }
}

$tousEleves = $pdo->query("
    SELECT e.*, c.nom_classe, c.niveau
    FROM etudiants e
    LEFT JOIN classes c ON e.classe_id = c.id
    ORDER BY e.matricule ASC
")->fetchAll();

$classes = $pdo->query("SELECT id, nom_classe, niveau FROM classes ORDER BY nom_classe ASC")->fetchAll();
$filieresList = get_all_filieres($pdo, $FILIERES_CODE);

$matRecherche = trim($_GET['matricule'] ?? '');
$eleveActif = null;

if ($matRecherche !== '') {
    foreach ($tousEleves as $el) {
        if (strcasecmp($el['matricule'], $matRecherche) === 0 || stripos($el['matricule'], $matRecherche) !== false) {
            $eleveActif = $el;
            break;
        }
    }
    if (!$eleveActif) {
        $erreur = "Aucun élève trouvé avec le matricule « {$matRecherche} ».";
    }
} elseif (!empty($tousEleves)) {
    $eleveActif = $tousEleves[0];
}

$notesEleve = [];
$pointagesEleve = [];
$paiementsEleve = [];

if ($eleveActif) {
    $stN = $pdo->prepare("SELECT * FROM resultats_examens WHERE etudiant_id = :id ORDER BY id DESC");
    $stN->execute(['id' => $eleveActif['id']]);
    $notesEleve = $stN->fetchAll();

    $stPt = $pdo->prepare("SELECT * FROM pointage WHERE etudiant_id = :id ORDER BY id DESC");
    $stPt->execute(['id' => $eleveActif['id']]);
    $pointagesEleve = $stPt->fetchAll();

    $stCp = $pdo->prepare("SELECT * FROM comptabilite WHERE etudiant_id = :id ORDER BY id DESC");
    $stCp->execute(['id' => $eleveActif['id']]);
    $paiementsEleve = $stCp->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>🪪 Profil Élève (Matricule &amp; Photo)</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <header class="topbar">
        <div class="topbar-brand"><span class="brand-pill">🪪 Profil</span><span>Fiche Complète Élève</span></div>
        <div class="topbar-right"><span>👤 <?= htmlspecialchars($nomUtilisateur, ENT_QUOTES, 'UTF-8') ?></span><a href="login.php?logout=1">🚪 Déconnexion</a></div>
    </header>
    <div class="app-shell">
        <aside class="sidebar">
            <div class="sidebar-label">📌 Navigation</div>
            <a class="nav-item" href="index.php">🎯 Tableau de bord</a>
            <a class="nav-item" href="etudiants.php?mode=inscription">🆕 Page Inscription</a>
            <a class="nav-item" href="etudiants.php?mode=reinscription">🔄 Page Réinscription</a>
            <a class="nav-item active" href="profil.php">🪪 Profils Élèves (Photo)</a>
            <a class="nav-item" href="filieres.php">🎓 Filières</a>
            <a class="nav-item" href="resultats_examens.php">📊 Résultats &amp; Bulletin PDF</a>
            <a class="nav-item" href="pointage.php">⏰ Absences &amp; Discipline</a>
            <a class="nav-item" href="comptabilite.php">💰 Finances &amp; Frais</a>
            <a class="nav-item" href="enseignants.php">👨‍🏫 Enseignants</a>
            <a class="nav-item" href="emplois_temps.php">🗓️ Emplois du temps &amp; Classes</a>
            <a class="nav-item" href="communication_ressources.php">💬 Comm. &amp; Ressources</a>
        </aside>
        <main class="main-area">
            <div class="dash-header"><h1>🪪 Profils des Élèves (Recherche par Matricule)</h1></div>
            <?php if ($message !== ''): ?><div class="alert-ok"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
            <?php if ($erreur !== ''): ?><div class="alert-err"><?= htmlspecialchars($erreur, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>

            <div class="card-box">
                <h2>🔎 Écrire ou choisir le matricule de l'élève</h2>
                <form method="GET" action="profil.php" class="form-grid">
                    <div>
                        <label for="matricule">🏷️ Matricule de l'élève</label>
                        <input list="liste_mat_profil" type="text" id="matricule" name="matricule" value="<?= htmlspecialchars($eleveActif['matricule'] ?? $matRecherche, ENT_QUOTES, 'UTF-8') ?>" placeholder="Écris le matricule ici...">
                        <datalist id="liste_mat_profil">
                            <?php foreach ($tousEleves as $el): ?>
                                <option value="<?= htmlspecialchars($el['matricule'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($el['nom'], ENT_QUOTES, 'UTF-8') ?></option>
                            <?php endforeach; ?>
                        </datalist>
                    </div>
                    <div style="display:flex;gap:8px;flex-wrap:wrap;">
                        <button type="submit" class="frame-action">🔎 Afficher le profil</button>
                        <?php if ($eleveActif): ?>
                            <a class="mode-pill" href="resultats_examens.php?tab=bulletin&matricule=<?= urlencode($eleveActif['matricule']) ?>">🖨️ Bulletin PDF</a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>

            <?php if ($eleveActif): ?>
                <div class="profil-card">
                    <div class="profil-top">
                        <?php if (!empty($eleveActif['photo']) && file_exists(__DIR__ . '/' . $eleveActif['photo'])): ?>
                            <img class="photo-avatar" src="<?= htmlspecialchars($eleveActif['photo'], ENT_QUOTES, 'UTF-8') ?>" alt="Photo élève">
                        <?php else: ?>
                            <div class="photo-avatar">👤</div>
                        <?php endif; ?>
                        <div>
                            <span class="badge badge-ok">🏷️ Matricule : <?= htmlspecialchars($eleveActif['matricule'], ENT_QUOTES, 'UTF-8') ?></span>
                            <h2 style="margin:6px 0 4px 0;color:#fff;font-size:18px;"><?= htmlspecialchars($eleveActif['nom'], ENT_QUOTES, 'UTF-8') ?></h2>
                            <div>
                                <span class="badge badge-warn">🎓 Filière : <?= htmlspecialchars($eleveActif['filiere'] ?: 'Non renseignée', ENT_QUOTES, 'UTF-8') ?></span>
                                <span class="badge badge-ok">🏫 Classe : <?= htmlspecialchars($eleveActif['nom_classe'] ?: 'Non affectée', ENT_QUOTES, 'UTF-8') ?></span>
                                <span class="badge badge-warn">📌 <?= htmlspecialchars($eleveActif['type_inscription'], ENT_QUOTES, 'UTF-8') ?></span>
                            </div>
                        </div>
                    </div>

                    <div class="profil-grid">
                        <div class="profil-item"><strong>📞 Téléphone :</strong><br><?= htmlspecialchars($eleveActif['telephone'] ?: '-', ENT_QUOTES, 'UTF-8') ?></div>
                        <div class="profil-item"><strong>👨‍👩‍👧 Parent / Tuteur :</strong><br><?= htmlspecialchars($eleveActif['tuteur'] ?: '-', ENT_QUOTES, 'UTF-8') ?></div>
                        <div class="profil-item"><strong>📍 Adresse / Description :</strong><br><?= htmlspecialchars($eleveActif['adresse'] ?: '-', ENT_QUOTES, 'UTF-8') ?></div>
                        <div class="profil-item"><strong>🎓 Niveau :</strong><br><?= htmlspecialchars($eleveActif['niveau'] ?: '-', ENT_QUOTES, 'UTF-8') ?></div>
                    </div>

                    <form method="POST" action="profil.php?matricule=<?= urlencode($eleveActif['matricule']) ?>" enctype="multipart/form-data" class="form-grid">
                        <input type="hidden" name="act_profil" value="update">
                        <input type="hidden" name="etudiant_id" value="<?= (int) $eleveActif['id'] ?>">
                        <div><label for="p_photo">📷 Photo de l'élève</label><input type="file" id="p_photo" name="photo" accept="image/*"></div>
                        <div><label for="p_nom">👤 Nom complet</label><input type="text" id="p_nom" name="nom" value="<?= htmlspecialchars($eleveActif['nom'], ENT_QUOTES, 'UTF-8') ?>"></div>
                        <div>
                            <label for="p_filiere">🎓 Filière</label>
                            <input list="filieres_datalist" type="text" id="p_filiere" name="filiere" value="<?= htmlspecialchars($eleveActif['filiere'] ?? '', ENT_QUOTES, 'UTF-8') ?>" placeholder="Filière">
                            <datalist id="filieres_datalist">
                                <?php foreach ($filieresList as $fl): ?>
                                    <option value="<?= htmlspecialchars($fl, ENT_QUOTES, 'UTF-8') ?>">
                                <?php endforeach; ?>
                            </datalist>
                        </div>
                        <div>
                            <label for="p_classe">🏫 Classe</label>
                            <select id="p_classe" name="classe_id">
                                <option value="">-- Classe --</option>
                                <?php foreach ($classes as $cl): ?>
                                    <option value="<?= (int) $cl['id'] ?>" <?= (int) ($eleveActif['classe_id'] ?? 0) === (int) $cl['id'] ? 'selected' : '' ?>><?= htmlspecialchars($cl['nom_classe'], ENT_QUOTES, 'UTF-8') ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div><label for="p_tel">📞 Téléphone</label><input type="text" id="p_tel" name="telephone" value="<?= htmlspecialchars($eleveActif['telephone'] ?? '', ENT_QUOTES, 'UTF-8') ?>"></div>
                        <div><label for="p_tut">👨‍👩‍👧 Parent / Tuteur</label><input type="text" id="p_tut" name="tuteur" value="<?= htmlspecialchars($eleveActif['tuteur'] ?? '', ENT_QUOTES, 'UTF-8') ?>"></div>
                        <div><label for="p_adr">📝 Description / Adresse</label><input type="text" id="p_adr" name="adresse" value="<?= htmlspecialchars($eleveActif['adresse'] ?? '', ENT_QUOTES, 'UTF-8') ?>"></div>
                        <div><button type="submit" class="frame-action">💾 Mettre à jour le profil</button></div>
                    </form>
                </div>

                <div class="card-box">
                    <h2>📊 Notes (<?= count($notesEleve) ?>)</h2>
                    <table class="dark-table">
                        <thead><tr><th>Session</th><th>Matière</th><th>Note / 20</th></tr></thead>
                        <tbody>
                            <?php if (empty($notesEleve)): ?><tr><td colspan="3">Aucune note.</td></tr><?php else: ?>
                                <?php foreach ($notesEleve as $n): ?>
                                    <tr><td><?= htmlspecialchars($n['session_examen'], ENT_QUOTES, 'UTF-8') ?></td><td><?= htmlspecialchars($n['matiere'], ENT_QUOTES, 'UTF-8') ?></td><td><?= number_format((float) $n['note'], 2) ?> / 20</td></tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <div class="card-box">
                    <h2>⏰ Absences / Discipline (<?= count($pointagesEleve) ?>) &amp; 💰 Paiements (<?= count($paiementsEleve) ?>)</h2>
                    <table class="dark-table">
                        <thead><tr><th>Date</th><th>Type / Motif</th><th>Détail</th></tr></thead>
                        <tbody>
                            <?php foreach ($pointagesEleve as $pt): ?>
                                <tr><td><?= htmlspecialchars($pt['date_pointage'], ENT_QUOTES, 'UTF-8') ?></td><td><?= htmlspecialchars($pt['statut'], ENT_QUOTES, 'UTF-8') ?></td><td><?= htmlspecialchars($pt['remarque'] ?: '-', ENT_QUOTES, 'UTF-8') ?></td></tr>
                            <?php endforeach; ?>
                            <?php foreach ($paiementsEleve as $cp): ?>
                                <tr><td><?= htmlspecialchars($cp['date_operation'], ENT_QUOTES, 'UTF-8') ?></td><td><?= htmlspecialchars($cp['type_operation'] . ' — ' . $cp['libelle'], ENT_QUOTES, 'UTF-8') ?></td><td><?= number_format((float) $cp['montant'], 0, '.', ' ') ?> Ar</td></tr>
                            <?php endforeach; ?>
                            <?php if (empty($pointagesEleve) && empty($paiementsEleve)): ?>
                                <tr><td colspan="3">Aucun suivi enregistré.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </main>
    </div>
</body>
</html>
