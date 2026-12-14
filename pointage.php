<?php
session_start();
require_once __DIR__ . '/config/database.php';

if (empty($_SESSION['user_id'])) { header('Location: login.php'); exit; }
$nomUtilisateur = $_SESSION['user_nom'] ?? 'Administrateur';

$etudiants = $pdo->query("
    SELECT e.id, e.matricule, e.nom, e.filiere, c.nom_classe
    FROM etudiants e
    LEFT JOIN classes c ON e.classe_id = c.id
    ORDER BY e.matricule ASC
")->fetchAll();

$message = '';
$erreur = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $etudiant_id = (int) ($_POST['etudiant_id'] ?? 0);
    $date_pointage = trim($_POST['date_pointage'] ?? date('Y-m-d'));
    $statut = trim($_POST['statut'] ?? 'Présent');
    $remarque = trim($_POST['remarque'] ?? '');

    if ($etudiant_id <= 0) {
        $erreur = "Sélectionnez un élève par son matricule ou nom.";
    } else {
        $stmt = $pdo->prepare("INSERT INTO pointage (etudiant_id, date_pointage, statut, remarque) VALUES (:eid, :dt, :st, :rm)");
        $stmt->execute([
            'eid' => $etudiant_id,
            'dt' => $date_pointage,
            'st' => $statut,
            'rm' => $remarque !== '' ? $remarque : null,
        ]);
        $message = "✅ Enregistrement effectué !";
    }
}

$filtreQ = trim($_GET['q'] ?? '');
$sqlP = "
    SELECT p.id, p.date_pointage, p.statut, p.remarque, e.matricule, e.nom, e.filiere, c.nom_classe
    FROM pointage p
    LEFT JOIN etudiants e ON p.etudiant_id = e.id
    LEFT JOIN classes c ON e.classe_id = c.id
";
$paramsP = [];
if ($filtreQ !== '') {
    $sqlP .= " WHERE LOWER(COALESCE(e.matricule,'')) LIKE :q OR LOWER(COALESCE(e.nom,'')) LIKE :q OR LOWER(COALESCE(c.nom_classe,'')) LIKE :q";
    $paramsP['q'] = '%' . strtolower($filtreQ) . '%';
}
$sqlP .= " ORDER BY p.id DESC";
$stP = $pdo->prepare($sqlP);
$stP->execute($paramsP);
$pointages = $stP->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>⏰ Absences, Retards &amp; Discipline</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <header class="topbar">
        <div class="topbar-brand"><span class="brand-pill">⏰ Suivi</span><span>Absences · Retards · Discipline</span></div>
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
            <a class="nav-item active" href="pointage.php">⏰ Absences &amp; Discipline</a>
            <a class="nav-item" href="comptabilite.php">💰 Finances &amp; Frais</a>
            <a class="nav-item" href="enseignants.php">👨‍🏫 Enseignants</a>
            <a class="nav-item" href="emplois_temps.php">🗓️ Emplois du temps &amp; Classes</a>
            <a class="nav-item" href="communication_ressources.php">💬 Comm. &amp; Ressources</a>
        </aside>
        <main class="main-area">
            <div class="dash-header"><h1>⏰ Absences, Retards &amp; Discipline</h1></div>
            <?php if ($message !== ''): ?><div class="alert-ok"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
            <?php if ($erreur !== ''): ?><div class="alert-err"><?= htmlspecialchars($erreur, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>

            <div class="card-box">
                <h2>➕ Enregistrer une absence, un retard ou une discipline</h2>
                <form method="POST" action="pointage.php" class="form-grid">
                    <div>
                        <label for="mat_search">🔎 Matricule</label>
                        <input list="list_mat_p" id="mat_search" placeholder="Tape le matricule..." autocomplete="off">
                        <datalist id="list_mat_p">
                            <?php foreach ($etudiants as $etu): ?>
                                <option value="<?= htmlspecialchars($etu['matricule'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($etu['nom'] . ' · ' . ($etu['nom_classe'] ?: ''), ENT_QUOTES, 'UTF-8') ?></option>
                            <?php endforeach; ?>
                        </datalist>
                    </div>
                    <div>
                        <label for="etudiant_id">👤 Élève *</label>
                        <select id="etudiant_id" name="etudiant_id" required>
                            <option value="">-- Choisir --</option>
                            <?php foreach ($etudiants as $etu): ?>
                                <option value="<?= (int) $etu['id'] ?>" data-mat="<?= htmlspecialchars(strtolower($etu['matricule']), ENT_QUOTES, 'UTF-8') ?>" data-info="<?= htmlspecialchars('Filière: ' . ($etu['filiere'] ?: 'Générale') . ' · Classe: ' . ($etu['nom_classe'] ?: 'Non affecté'), ENT_QUOTES, 'UTF-8') ?>">
                                    <?= htmlspecialchars($etu['matricule'] . ' — ' . $etu['nom'], ENT_QUOTES, 'UTF-8') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <div class="lookup-box" id="infoPointage">Sélectionne un matricule pour afficher sa filière et sa classe.</div>
                    </div>
                    <div><label for="date_pointage">📅 Date *</label><input type="date" id="date_pointage" name="date_pointage" value="<?= htmlspecialchars(date('Y-m-d'), ENT_QUOTES, 'UTF-8') ?>" required></div>
                    <div>
                        <label for="statut">📌 Type *</label>
                        <select id="statut" name="statut">
                            <option value="Absence injustifiée">🚫 Absence injustifiée</option>
                            <option value="Absence justifiée">📄 Absence justifiée</option>
                            <option value="Retard">⏳ Retard</option>
                            <option value="Présent">✅ Présent</option>
                            <option value="Avertissement / Sanction">⚠️ Avertissement / Sanction</option>
                            <option value="Incident disciplinaire">🚨 Incident disciplinaire</option>
                            <option value="Récompense">🏅 Récompense</option>
                        </select>
                    </div>
                    <div><label for="remarque">📝 Remarque</label><input type="text" id="remarque" name="remarque" placeholder="Motif ou observation"></div>
                    <div><button type="submit" class="frame-action">💾 Enregistrer</button></div>
                </form>
            </div>

            <div class="card-box">
                <h2>🔎 Filtrer par matricule, nom ou classe</h2>
                <form method="GET" action="pointage.php" class="form-grid" style="margin-bottom:10px;">
                    <div><input type="text" name="q" value="<?= htmlspecialchars($filtreQ, ENT_QUOTES, 'UTF-8') ?>" placeholder="Matricule, nom ou classe..."></div>
                    <div style="display:flex;gap:8px;"><button type="submit" class="frame-action">🔎 Filtrer</button><a class="mode-pill" href="pointage.php">Réinitialiser</a></div>
                </form>
                <table class="dark-table">
                    <thead><tr><th>Date</th><th>Matricule</th><th>Élève</th><th>Classe / Filière</th><th>Statut</th><th>Remarque</th></tr></thead>
                    <tbody>
                        <?php if (empty($pointages)): ?><tr><td colspan="6">Aucun enregistrement.</td></tr><?php else: ?>
                            <?php foreach ($pointages as $ptg): ?>
                                <?php
                                $badge = 'badge-ok';
                                if (strpos($ptg['statut'], 'Absence injustifiée') !== false || strpos($ptg['statut'], 'Sanction') !== false || strpos($ptg['statut'], 'Incident') !== false) $badge = 'badge-bad';
                                elseif ($ptg['statut'] === 'Retard' || strpos($ptg['statut'], 'justifiée') !== false) $badge = 'badge-warn';
                                ?>
                                <tr>
                                    <td><?= htmlspecialchars($ptg['date_pointage'] ?? '-', ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= htmlspecialchars($ptg['matricule'] ?? '-', ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= htmlspecialchars($ptg['nom'] ?? '-', ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= htmlspecialchars(($ptg['nom_classe'] ?? '-') . ' · ' . ($ptg['filiere'] ?? 'Générale'), ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><span class="badge <?= $badge ?>"><?= htmlspecialchars($ptg['statut'], ENT_QUOTES, 'UTF-8') ?></span></td>
                                    <td><?= htmlspecialchars($ptg['remarque'] ?? '-', ENT_QUOTES, 'UTF-8') ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>
    <script>
        const ms = document.getElementById('mat_search');
        const es = document.getElementById('etudiant_id');
        const ib = document.getElementById('infoPointage');
        function majInfoP() {
            if (!es || !ib) return;
            const o = es.options[es.selectedIndex];
            ib.textContent = (o && o.value) ? o.getAttribute('data-info') : "Sélectionne un matricule pour afficher sa filière et sa classe.";
        }
        if (ms && es) {
            ms.addEventListener('input', () => {
                const v = ms.value.trim().toLowerCase();
                for (let i = 0; i < es.options.length; i++) {
                    const m = es.options[i].getAttribute('data-mat') || '';
                    if (m === v || (v.length >= 3 && m.includes(v))) { es.selectedIndex = i; majInfoP(); break; }
                }
            });
            es.addEventListener('change', majInfoP);
        }
    </script>
</body>
</html>
