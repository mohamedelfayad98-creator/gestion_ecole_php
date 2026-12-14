<?php
session_start();
require_once __DIR__ . '/config/database.php';

if (empty($_SESSION['user_id'])) { header('Location: login.php'); exit; }
$nomUtilisateur = $_SESSION['user_nom'] ?? 'Administrateur';
$tab = $_GET['tab'] ?? 'saisie';
if (!in_array($tab, ['saisie', 'bulletin'], true)) { $tab = 'saisie'; }

$etudiants = $pdo->query("
    SELECT e.id, e.matricule, e.nom, e.filiere, c.nom_classe, c.niveau
    FROM etudiants e
    LEFT JOIN classes c ON e.classe_id = c.id
    ORDER BY e.matricule ASC
")->fetchAll();

$filieresList = get_all_filieres($pdo, $FILIERES_CODE);
$matieresList = get_all_matieres($pdo, $MATIERES_CODE);

$message = '';
$erreur = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = $_POST['act_res'] ?? 'note';

    if ($act === 'ajouter_matiere') {
        $mNom = trim($_POST['nouvelle_matiere'] ?? '');
        $mFil = trim($_POST['nouvelle_filiere'] ?? '');
        $mCoef = max(0.5, (float) str_replace(',', '.', trim($_POST['nouveau_coef'] ?? '1')));
        if ($mNom !== '') {
            $insM = $pdo->prepare("INSERT INTO matieres_catalogue (filiere, classe_nom, nom_matiere, coefficient) VALUES (:f, '', :m, :c)");
            $insM->execute(['f' => $mFil, 'm' => $mNom, 'c' => $mCoef]);
            $message = "✅ Matière « {$mNom} » ajoutée !";
            $matieresList = get_all_matieres($pdo, $MATIERES_CODE);
        }
    } else {
        $etudiant_id = (int) ($_POST['etudiant_id'] ?? 0);
        $session_examen = trim($_POST['session_examen'] ?? 'Session 1');
        $matiere = trim($_POST['matiere'] ?? '');
        $note = (float) str_replace(',', '.', trim($_POST['note'] ?? '-1'));

        if ($etudiant_id <= 0 || $matiere === '' || $note < 0 || $note > 20) {
            $erreur = "Choisissez un élève (matricule), une matière et une note entre 0 et 20.";
        } else {
            $stmt = $pdo->prepare("INSERT INTO resultats_examens (etudiant_id, session_examen, matiere, note) VALUES (:eid, :sess, :mat, :note)");
            $stmt->execute(['eid' => $etudiant_id, 'sess' => $session_examen, 'mat' => $matiere, 'note' => $note]);
            $message = "✅ Note enregistrée !";
        }
    }
}

$notes = $pdo->query("
    SELECT r.id, r.session_examen, r.matiere, r.note, e.matricule, e.nom, e.filiere, c.nom_classe
    FROM resultats_examens r
    LEFT JOIN etudiants e ON r.etudiant_id = e.id
    LEFT JOIN classes c ON e.classe_id = c.id
    ORDER BY r.id DESC
")->fetchAll();

$matBulletin = trim($_GET['matricule'] ?? ($etudiants[0]['matricule'] ?? ''));
$eleveBulletin = null;
foreach ($etudiants as $etu) {
    if (strcasecmp($etu['matricule'], $matBulletin) === 0) {
        $eleveBulletin = $etu;
        break;
    }
}
if (!$eleveBulletin && !empty($etudiants)) {
    $eleveBulletin = $etudiants[0];
}

$lignesBulletin = [];
$moyenneBulletin = 0.0;
if ($eleveBulletin) {
    $stB = $pdo->prepare("SELECT * FROM resultats_examens WHERE etudiant_id = :eid ORDER BY id ASC");
    $stB->execute(['eid' => $eleveBulletin['id']]);
    $lignesBulletin = $stB->fetchAll();
    if (!empty($lignesBulletin)) {
        $som = 0.0;
        foreach ($lignesBulletin as $l) { $som += (float) $l['note']; }
        $moyenneBulletin = $som / count($lignesBulletin);
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>📊 Résultats &amp; Bulletin PDF</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <header class="topbar">
        <div class="topbar-brand"><span class="brand-pill">📊 Notes</span><span>Résultats &amp; Bulletin PDF</span></div>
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
            <a class="nav-item <?= $tab === 'saisie' ? 'active' : '' ?>" href="resultats_examens.php?tab=saisie">📝 Saisie Notes</a>
            <a class="nav-item <?= $tab === 'bulletin' ? 'active' : '' ?>" href="resultats_examens.php?tab=bulletin">🖨️ Bulletin PDF</a>
            <a class="nav-item" href="pointage.php">⏰ Absences &amp; Discipline</a>
            <a class="nav-item" href="comptabilite.php">💰 Finances &amp; Frais</a>
            <a class="nav-item" href="enseignants.php">👨‍🏫 Enseignants</a>
            <a class="nav-item" href="emplois_temps.php">🗓️ Emplois du temps &amp; Classes</a>
            <a class="nav-item" href="communication_ressources.php">💬 Comm. &amp; Ressources</a>
        </aside>
        <main class="main-area">
            <div class="dash-header no-print">
                <h1>📊 Résultats &amp; Bulletin Officiel PDF</h1>
                <div class="mode-pills">
                    <a class="mode-pill <?= $tab === 'saisie' ? 'active' : '' ?>" href="resultats_examens.php?tab=saisie">📝 Saisie Notes</a>
                    <a class="mode-pill <?= $tab === 'bulletin' ? 'active' : '' ?>" href="resultats_examens.php?tab=bulletin">🖨️ Bulletin PDF</a>
                </div>
            </div>

            <?php if ($message !== ''): ?><div class="alert-ok no-print"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
            <?php if ($erreur !== ''): ?><div class="alert-err no-print"><?= htmlspecialchars($erreur, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>

            <?php if ($tab === 'saisie'): ?>
                <div class="card-box">
                    <h2>➕ Saisir une note</h2>
                    <div class="lookup-box" style="margin-bottom:12px;">
                        💡 Aucune matière n'est pré-remplie par défaut : écris tes matières dans <code>$MATIERES_CODE</code> (fichier <code>config/matieres_filieres.php</code>) ou ajoute-les ci-dessous, puis saisis ou choisis la matière.
                    </div>
                    <form method="POST" action="resultats_examens.php?tab=saisie" class="form-grid">
                        <input type="hidden" name="act_res" value="note">
                        <div>
                            <label for="matricule_input">🔎 Matricule</label>
                            <input list="liste_matricules" id="matricule_input" placeholder="Tape le matricule..." autocomplete="off">
                            <datalist id="liste_matricules">
                                <?php foreach ($etudiants as $etu): ?>
                                    <option value="<?= htmlspecialchars($etu['matricule'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($etu['nom'], ENT_QUOTES, 'UTF-8') ?></option>
                                <?php endforeach; ?>
                            </datalist>
                        </div>
                        <div>
                            <label for="etudiant_id">👤 Élève *</label>
                            <select id="etudiant_id" name="etudiant_id" required>
                                <option value="">-- Choisir --</option>
                                <?php foreach ($etudiants as $etu): ?>
                                    <option value="<?= (int) $etu['id'] ?>" data-matricule="<?= htmlspecialchars(strtolower($etu['matricule']), ENT_QUOTES, 'UTF-8') ?>">
                                        <?= htmlspecialchars($etu['matricule'] . ' — ' . $etu['nom'], ENT_QUOTES, 'UTF-8') ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label for="matiere">📖 Matière (choisir ou écrire) *</label>
                            <input list="liste_matieres" type="text" id="matiere" name="matiere" required placeholder="Écris ou sélectionne une matière">
                            <datalist id="liste_matieres">
                                <?php foreach ($matieresList as $m): ?>
                                    <option value="<?= htmlspecialchars($m['nom_matiere'], ENT_QUOTES, 'UTF-8') ?>">
                                <?php endforeach; ?>
                            </datalist>
                        </div>
                        <div><label for="session_examen">🎓 Session</label><input type="text" id="session_examen" name="session_examen" value="Session 1"></div>
                        <div><label for="note">📝 Note (/20) *</label><input type="number" step="0.25" min="0" max="20" id="note" name="note" required placeholder="14"></div>
                        <div><button type="submit" class="frame-action">💾 Enregistrer la note</button></div>
                    </form>
                </div>

                <div class="card-box">
                    <h2>➕ Ajouter une matière</h2>
                    <form method="POST" action="resultats_examens.php?tab=saisie" class="form-grid">
                        <input type="hidden" name="act_res" value="ajouter_matiere">
                        <div><label for="nouvelle_matiere">📖 Nom de la matière *</label><input type="text" id="nouvelle_matiere" name="nouvelle_matiere" required placeholder="Nom de la matière"></div>
                        <div>
                            <label for="nouvelle_filiere">🎓 Filière (optionnel)</label>
                            <input list="filieres_mat_dl" type="text" id="nouvelle_filiere" name="nouvelle_filiere" placeholder="Filière">
                            <datalist id="filieres_mat_dl">
                                <?php foreach ($filieresList as $fl): ?>
                                    <option value="<?= htmlspecialchars($fl, ENT_QUOTES, 'UTF-8') ?>">
                                <?php endforeach; ?>
                            </datalist>
                        </div>
                        <div><label for="nouveau_coef">⚖️ Coefficient</label><input type="number" step="0.5" min="0.5" id="nouveau_coef" name="nouveau_coef" value="1"></div>
                        <div><button type="submit" class="mode-pill">➕ Ajouter matière</button></div>
                    </form>
                </div>

                <div class="card-box">
                    <h2>📋 Notes enregistrées (<?= count($notes) ?>)</h2>
                    <table class="dark-table">
                        <thead><tr><th>Matricule</th><th>Élève</th><th>Session</th><th>Matière</th><th>Note / 20</th></tr></thead>
                        <tbody>
                            <?php if (empty($notes)): ?><tr><td colspan="5">Aucune note.</td></tr><?php else: ?>
                                <?php foreach ($notes as $n): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($n['matricule'] ?? '-', ENT_QUOTES, 'UTF-8') ?></td>
                                        <td><?= htmlspecialchars($n['nom'] ?? '-', ENT_QUOTES, 'UTF-8') ?></td>
                                        <td><?= htmlspecialchars($n['session_examen'], ENT_QUOTES, 'UTF-8') ?></td>
                                        <td><?= htmlspecialchars($n['matiere'], ENT_QUOTES, 'UTF-8') ?></td>
                                        <td><?= number_format((float) $n['note'], 2) ?> / 20</td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="card-box no-print">
                    <h2>🖨️ Choisir le matricule pour le Bulletin PDF</h2>
                    <form method="GET" action="resultats_examens.php" class="form-grid">
                        <input type="hidden" name="tab" value="bulletin">
                        <div>
                            <label for="matricule">🔎 Matricule</label>
                            <select id="matricule" name="matricule">
                                <?php foreach ($etudiants as $etu): ?>
                                    <option value="<?= htmlspecialchars($etu['matricule'], ENT_QUOTES, 'UTF-8') ?>" <?= ($eleveBulletin && $eleveBulletin['matricule'] === $etu['matricule']) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($etu['matricule'] . ' — ' . $etu['nom'], ENT_QUOTES, 'UTF-8') ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div style="display:flex;gap:8px;flex-wrap:wrap;">
                            <button type="submit" class="frame-action">📄 Charger</button>
                            <button type="button" class="mode-pill active" onclick="window.print()">🖨️ Imprimer / PDF</button>
                        </div>
                    </form>
                </div>
                <?php if ($eleveBulletin): ?>
                    <div class="bulletin-sheet">
                        <h3>🎓 BULLETIN DE NOTES</h3>
                        <div class="bulletin-meta">
                            <div><strong>Matricule :</strong> <?= htmlspecialchars($eleveBulletin['matricule'], ENT_QUOTES, 'UTF-8') ?></div>
                            <div><strong>Nom :</strong> <?= htmlspecialchars($eleveBulletin['nom'], ENT_QUOTES, 'UTF-8') ?></div>
                            <div><strong>Filière :</strong> <?= htmlspecialchars($eleveBulletin['filiere'] ?: '-', ENT_QUOTES, 'UTF-8') ?></div>
                            <div><strong>Classe :</strong> <?= htmlspecialchars($eleveBulletin['nom_classe'] ?: '-', ENT_QUOTES, 'UTF-8') ?></div>
                        </div>
                        <table class="bulletin-table">
                            <thead><tr><th>Session</th><th>Matière</th><th>Note / 20</th></tr></thead>
                            <tbody>
                                <?php if (empty($lignesBulletin)): ?><tr><td colspan="3">Aucune note.</td></tr><?php else: ?>
                                    <?php foreach ($lignesBulletin as $lb): ?>
                                        <tr><td><?= htmlspecialchars($lb['session_examen'], ENT_QUOTES, 'UTF-8') ?></td><td><?= htmlspecialchars($lb['matiere'], ENT_QUOTES, 'UTF-8') ?></td><td><?= number_format((float) $lb['note'], 2) ?></td></tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                        <div style="margin-top:12px;"><strong>Moyenne :</strong> <?= number_format($moyenneBulletin, 2) ?> / 20</div>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </main>
    </div>
    <script>
        const matInput = document.getElementById('matricule_input');
        const etuSelect = document.getElementById('etudiant_id');
        if (matInput && etuSelect) {
            matInput.addEventListener('input', () => {
                const val = matInput.value.trim().toLowerCase();
                for (let i = 0; i < etuSelect.options.length; i++) {
                    const m = etuSelect.options[i].getAttribute('data-matricule') || '';
                    if (m === val || (val.length >= 2 && m.includes(val))) { etuSelect.selectedIndex = i; break; }
                }
            });
        }
    </script>
</body>
</html>
