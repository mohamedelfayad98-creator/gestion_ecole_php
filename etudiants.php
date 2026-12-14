<?php
session_start();
require_once __DIR__ . '/config/database.php';

if (empty($_SESSION['user_id'])) { header('Location: login.php'); exit; }
$nomUtilisateur = $_SESSION['user_nom'] ?? 'Administrateur';

$mode = $_GET['mode'] ?? ($_POST['mode_page'] ?? 'inscription');
if (!in_array($mode, ['inscription', 'reinscription'], true)) {
    $mode = 'inscription';
}

$classes = $pdo->query("SELECT id, nom_classe, niveau, filiere FROM classes ORDER BY nom_classe ASC")->fetchAll();
$filieresList = get_all_filieres($pdo, $FILIERES_CODE);

$message = '';
$erreur = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action_etudiant'] ?? '';

    if ($action === 'inscription') {
        $mode = 'inscription';
        $matricule = trim($_POST['matricule'] ?? '');
        $nom = trim($_POST['nom'] ?? '');
        $filiere = trim($_POST['filiere'] ?? '');
        $telephone = trim($_POST['telephone'] ?? '');
        $adresse = trim($_POST['adresse'] ?? '');
        $tuteur = trim($_POST['tuteur'] ?? '');
        $classe_id = (int) ($_POST['classe_id'] ?? 0);
        $photoPath = save_uploaded_photo('photo');

        if ($matricule === '' || $nom === '') {
            $erreur = "Renseignez le matricule et le nom de l'élève.";
        } else {
            if ($filiere !== '') {
                $chkF = $pdo->prepare("SELECT id FROM filieres WHERE LOWER(nom_filiere) = LOWER(:f) LIMIT 1");
                $chkF->execute(['f' => $filiere]);
                if (!$chkF->fetch()) {
                    $pdo->prepare("INSERT INTO filieres (nom_filiere) VALUES (:f)")->execute(['f' => $filiere]);
                }
            }
            $stmt = $pdo->prepare("
                INSERT INTO etudiants (matricule, nom, filiere, telephone, adresse, tuteur, photo, type_inscription, classe_id)
                VALUES (:mat, :nom, :fil, :tel, :adr, :tut, :ph, 'Nouvelle inscription', :cid)
            ");
            $stmt->execute([
                'mat' => $matricule,
                'nom' => $nom,
                'fil' => $filiere,
                'tel' => $telephone !== '' ? $telephone : null,
                'adr' => $adresse !== '' ? $adresse : null,
                'tut' => $tuteur !== '' ? $tuteur : null,
                'ph' => $photoPath,
                'cid' => $classe_id > 0 ? $classe_id : null,
            ]);
            $message = "✅ Inscription enregistrée pour {$nom} ({$matricule}) !";
        }
    } elseif ($action === 'reinscription') {
        $mode = 'reinscription';
        $matricule = trim($_POST['matricule_reinsc'] ?? '');
        $classe_id = (int) ($_POST['classe_id_reinsc'] ?? 0);
        $filiere_reinsc = trim($_POST['filiere_reinsc'] ?? '');

        if ($matricule === '') {
            $erreur = "Saisissez uniquement le matricule de l'élève.";
        } else {
            if ($filiere_reinsc !== '') {
                $chkF = $pdo->prepare("SELECT id FROM filieres WHERE LOWER(nom_filiere) = LOWER(:f) LIMIT 1");
                $chkF->execute(['f' => $filiere_reinsc]);
                if (!$chkF->fetch()) {
                    $pdo->prepare("INSERT INTO filieres (nom_filiere) VALUES (:f)")->execute(['f' => $filiere_reinsc]);
                }
            }

            $chk = $pdo->prepare("SELECT * FROM etudiants WHERE LOWER(matricule) = LOWER(:mat) ORDER BY id DESC LIMIT 1");
            $chk->execute(['mat' => $matricule]);
            $existant = $chk->fetch();

            if ($existant) {
                $filFinale = $filiere_reinsc !== '' ? $filiere_reinsc : ($existant['filiere'] ?? '');
                $upd = $pdo->prepare("
                    UPDATE etudiants
                    SET type_inscription = 'Réinscription',
                        classe_id = :cid,
                        filiere = :fil
                    WHERE id = :id
                ");
                $upd->execute([
                    'cid' => $classe_id > 0 ? $classe_id : $existant['classe_id'],
                    'fil' => $filFinale,
                    'id' => $existant['id'],
                ]);
                $message = "✅ Réinscription validée pour le matricule {$matricule} ({$existant['nom']}) !";
            } else {
                $ins = $pdo->prepare("
                    INSERT INTO etudiants (matricule, nom, filiere, type_inscription, classe_id)
                    VALUES (:mat, :nom, :fil, 'Réinscription', :cid)
                ");
                $ins->execute([
                    'mat' => $matricule,
                    'nom' => 'Élève ' . $matricule,
                    'fil' => $filiere_reinsc,
                    'cid' => $classe_id > 0 ? $classe_id : null,
                ]);
                $message = "✅ Réinscription enregistrée pour le matricule {$matricule} !";
            }
        }
    }
}

$etudiants = $pdo->query("
    SELECT e.*, c.nom_classe
    FROM etudiants e
    LEFT JOIN classes c ON e.classe_id = c.id
    ORDER BY e.id DESC
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>👥 Inscription &amp; Réinscription</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <header class="topbar">
        <div class="topbar-brand"><span class="brand-pill">👥 Élèves</span><span>Inscription &amp; Réinscription</span></div>
        <div class="topbar-right"><span>👤 <?= htmlspecialchars($nomUtilisateur, ENT_QUOTES, 'UTF-8') ?></span><a href="login.php?logout=1">🚪 Déconnexion</a></div>
    </header>
    <div class="app-shell">
        <aside class="sidebar">
            <div class="sidebar-label">📌 Navigation</div>
            <a class="nav-item" href="index.php">🎯 Tableau de bord</a>
            <a class="nav-item <?= $mode === 'inscription' ? 'active' : '' ?>" href="etudiants.php?mode=inscription">🆕 Page Inscription</a>
            <a class="nav-item <?= $mode === 'reinscription' ? 'active' : '' ?>" href="etudiants.php?mode=reinscription">🔄 Page Réinscription</a>
            <a class="nav-item" href="profil.php">🪪 Profils Élèves (Photo)</a>
            <a class="nav-item" href="filieres.php">🎓 Filières</a>
            <a class="nav-item" href="resultats_examens.php">📊 Résultats &amp; Bulletin PDF</a>
            <a class="nav-item" href="pointage.php">⏰ Absences &amp; Discipline</a>
            <a class="nav-item" href="comptabilite.php">💰 Finances &amp; Frais</a>
            <a class="nav-item" href="enseignants.php">👨‍🏫 Enseignants</a>
            <a class="nav-item" href="emplois_temps.php">🗓️ Emplois du temps &amp; Classes</a>
            <a class="nav-item" href="communication_ressources.php">💬 Comm. &amp; Ressources</a>
        </aside>
        <main class="main-area">
            <div class="dash-header">
                <h1>👥 <?= $mode === 'reinscription' ? '🔄 Page Réinscription' : '🆕 Page Inscription' ?></h1>
                <div class="mode-pills">
                    <a class="mode-pill <?= $mode === 'inscription' ? 'active' : '' ?>" href="etudiants.php?mode=inscription">🆕 Inscription</a>
                    <a class="mode-pill <?= $mode === 'reinscription' ? 'active' : '' ?>" href="etudiants.php?mode=reinscription">🔄 Réinscription (Matricule)</a>
                    <a class="mode-pill" href="profil.php">🪪 Profils Élèves</a>
                </div>
            </div>

            <?php if ($message !== ''): ?><div class="alert-ok"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
            <?php if ($erreur !== ''): ?><div class="alert-err"><?= htmlspecialchars($erreur, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>

            <datalist id="mes_filieres">
                <?php foreach ($filieresList as $fl): ?>
                    <option value="<?= htmlspecialchars($fl, ENT_QUOTES, 'UTF-8') ?>">
                <?php endforeach; ?>
            </datalist>

            <?php if ($mode === 'inscription'): ?>
                <div class="card-box">
                    <h2>🆕 Nouvelle Inscription</h2>
                    <form method="POST" action="etudiants.php?mode=inscription" enctype="multipart/form-data" class="form-grid">
                        <input type="hidden" name="action_etudiant" value="inscription">
                        <div><label for="matricule">🏷️ Matricule *</label><input type="text" id="matricule" name="matricule" required placeholder="Matricule"></div>
                        <div><label for="nom">👤 Nom complet *</label><input type="text" id="nom" name="nom" required placeholder="Nom complet"></div>
                        <div>
                            <label for="filiere">🎓 Filière (choisir ou écrire — <a href="filieres.php" style="color:#60a5fa;">gérer mes filières</a>)</label>
                            <input list="mes_filieres" type="text" id="filiere" name="filiere" placeholder="Écris ou sélectionne une filière">
                        </div>
                        <div>
                            <label for="classe_id">🏫 Attribuer une classe</label>
                            <select id="classe_id" name="classe_id">
                                <option value="">-- Choisir la classe --</option>
                                <?php foreach ($classes as $cl): ?>
                                    <option value="<?= (int) $cl['id'] ?>"><?= htmlspecialchars($cl['nom_classe'], ENT_QUOTES, 'UTF-8') ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div><label for="photo">📷 Photo de l'élève</label><input type="file" id="photo" name="photo" accept="image/*"></div>
                        <div><label for="telephone">📞 Téléphone</label><input type="text" id="telephone" name="telephone" placeholder="Téléphone"></div>
                        <div><label for="tuteur">👨‍👩‍👧 Parent / Tuteur</label><input type="text" id="tuteur" name="tuteur" placeholder="Tuteur"></div>
                        <div><label for="adresse">📍 Adresse / Description</label><input type="text" id="adresse" name="adresse" placeholder="Description ou adresse"></div>
                        <div><button type="submit" class="frame-action">💾 Enregistrer l'inscription</button></div>
                    </form>
                </div>
            <?php else: ?>
                <div class="card-box">
                    <h2>🔄 Réinscription (Matricule uniquement)</h2>
                    <form method="POST" action="etudiants.php?mode=reinscription" class="form-grid">
                        <input type="hidden" name="action_etudiant" value="reinscription">
                        <div><label for="matricule_reinsc">🏷️ Matricule uniquement *</label><input type="text" id="matricule_reinsc" name="matricule_reinsc" required placeholder="Écris le matricule"></div>
                        <div>
                            <label for="classe_id_reinsc">🏫 Attribuer la classe *</label>
                            <select id="classe_id_reinsc" name="classe_id_reinsc" required>
                                <option value="">-- Choisir la classe --</option>
                                <?php foreach ($classes as $cl): ?>
                                    <option value="<?= (int) $cl['id'] ?>"><?= htmlspecialchars($cl['nom_classe'], ENT_QUOTES, 'UTF-8') ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label for="filiere_reinsc">🎓 Filière (optionnel)</label>
                            <input list="mes_filieres" type="text" id="filiere_reinsc" name="filiere_reinsc" placeholder="Écris ou sélectionne une filière">
                        </div>
                        <div><button type="submit" class="frame-action">🔄 Valider la réinscription</button></div>
                    </form>
                </div>
            <?php endif; ?>

            <div class="card-box">
                <h2>📋 Élèves enregistrés (<?= count($etudiants) ?>)</h2>
                <table class="dark-table">
                    <thead><tr><th>Photo</th><th>Matricule</th><th>Nom</th><th>Filière</th><th>Classe</th><th>Profil</th></tr></thead>
                    <tbody>
                        <?php if (empty($etudiants)): ?><tr><td colspan="6">Aucun élève.</td></tr><?php else: ?>
                            <?php foreach ($etudiants as $e): ?>
                                <tr>
                                    <td>
                                        <?php if (!empty($e['photo']) && file_exists(__DIR__ . '/' . $e['photo'])): ?>
                                            <img src="<?= htmlspecialchars($e['photo'], ENT_QUOTES, 'UTF-8') ?>" alt="" style="width:36px;height:36px;object-fit:cover;border-radius:6px;">
                                        <?php else: ?>
                                            👤
                                        <?php endif; ?>
                                    </td>
                                    <td><?= htmlspecialchars($e['matricule'], ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= htmlspecialchars($e['nom'], ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= htmlspecialchars($e['filiere'] ?: '-', ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= htmlspecialchars($e['nom_classe'] ?: '-', ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><a class="mode-pill" href="profil.php?matricule=<?= urlencode($e['matricule']) ?>">🪪 Voir profil</a></td>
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
