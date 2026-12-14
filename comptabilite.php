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
    $type_operation = trim($_POST['type_operation'] ?? 'Recette');
    $libelle = trim($_POST['libelle'] ?? 'Frais de scolarité');
    $montant = (float) str_replace(',', '.', trim($_POST['montant'] ?? '0'));
    $date_operation = trim($_POST['date_operation'] ?? date('Y-m-d'));
    $etudiant_id = (int) ($_POST['etudiant_id'] ?? 0);

    if ($montant <= 0) {
        $erreur = "Saisissez un montant supérieur à 0.";
    } else {
        $stmt = $pdo->prepare("INSERT INTO comptabilite (type_operation, libelle, montant, date_operation, etudiant_id) VALUES (:tp, :lib, :mt, :dt, :eid)");
        $stmt->execute([
            'tp' => $type_operation,
            'lib' => $libelle !== '' ? $libelle : 'Frais de scolarité',
            'mt' => $montant,
            'dt' => $date_operation,
            'eid' => $etudiant_id > 0 ? $etudiant_id : null,
        ]);
        $message = "✅ Paiement / opération enregistré !";
    }
}

$q = trim($_GET['q'] ?? '');
$sqlC = "
    SELECT cp.id, cp.type_operation, cp.libelle, cp.montant, cp.date_operation, e.matricule, e.nom, e.filiere, c.nom_classe
    FROM comptabilite cp
    LEFT JOIN etudiants e ON cp.etudiant_id = e.id
    LEFT JOIN classes c ON e.classe_id = c.id
";
$paramsC = [];
if ($q !== '') {
    $sqlC .= " WHERE LOWER(COALESCE(e.matricule,'')) LIKE :q OR LOWER(COALESCE(e.nom,'')) LIKE :q OR LOWER(COALESCE(e.filiere,'')) LIKE :q OR LOWER(COALESCE(c.nom_classe,'')) LIKE :q OR LOWER(cp.libelle) LIKE :q";
    $paramsC['q'] = '%' . strtolower($q) . '%';
}
$sqlC .= " ORDER BY cp.id DESC";
$stC = $pdo->prepare($sqlC);
$stC->execute($paramsC);
$operations = $stC->fetchAll();

$recettes = 0.0;
$depenses = 0.0;
foreach ($operations as $op) {
    if ($op['type_operation'] === 'Recette') $recettes += (float) $op['montant'];
    elseif ($op['type_operation'] === 'Dépense') $depenses += (float) $op['montant'];
}
$solde = $recettes - $depenses;
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>💰 Finances &amp; Frais de scolarité</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <header class="topbar">
        <div class="topbar-brand"><span class="brand-pill">💰 Finances</span><span>Paiements · Frais · Trésorerie</span></div>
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
            <a class="nav-item active" href="comptabilite.php">💰 Finances &amp; Frais</a>
            <a class="nav-item" href="enseignants.php">👨‍🏫 Enseignants</a>
            <a class="nav-item" href="emplois_temps.php">🗓️ Emplois du temps &amp; Classes</a>
            <a class="nav-item" href="communication_ressources.php">💬 Comm. &amp; Ressources</a>
        </aside>
        <main class="main-area">
            <div class="dash-header"><h1>💰 Finances &amp; Frais — Solde : <?= number_format($solde, 0, '.', ' ') ?> Ar</h1></div>
            <?php if ($message !== ''): ?><div class="alert-ok"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
            <?php if ($erreur !== ''): ?><div class="alert-err"><?= htmlspecialchars($erreur, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>

            <div class="card-box">
                <h2>💳 Enregistrer un paiement / frais de scolarité</h2>
                <form method="POST" action="comptabilite.php" class="form-grid">
                    <div>
                        <label for="rech_eleve">🔎 Chercher par matricule, nom, filière ou classe</label>
                        <input list="list_etu_fin" id="rech_eleve" placeholder="Tape matricule, filière ou classe..." autocomplete="off">
                        <datalist id="list_etu_fin">
                            <?php foreach ($etudiants as $etu): ?>
                                <option value="<?= htmlspecialchars($etu['matricule'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($etu['nom'] . ' · ' . ($etu['filiere'] ?: 'Générale') . ' · ' . ($etu['nom_classe'] ?: ''), ENT_QUOTES, 'UTF-8') ?></option>
                            <?php endforeach; ?>
                        </datalist>
                    </div>
                    <div>
                        <label for="etudiant_id">👤 Élève trouvé</label>
                        <select id="etudiant_id" name="etudiant_id">
                            <option value="">-- Opération générale / sans élève --</option>
                            <?php foreach ($etudiants as $etu): ?>
                                <option value="<?= (int) $etu['id'] ?>" data-search="<?= htmlspecialchars(strtolower($etu['matricule'] . ' ' . $etu['nom'] . ' ' . ($etu['filiere'] ?? '') . ' ' . ($etu['nom_classe'] ?? '')), ENT_QUOTES, 'UTF-8') ?>" data-desc="<?= htmlspecialchars($etu['matricule'] . ' — ' . $etu['nom'] . ' | Filière: ' . ($etu['filiere'] ?: 'Générale') . ' | Classe: ' . ($etu['nom_classe'] ?: 'Non affecté'), ENT_QUOTES, 'UTF-8') ?>">
                                    <?= htmlspecialchars($etu['matricule'] . ' — ' . $etu['nom'] . ' (' . ($etu['nom_classe'] ?: 'Classe?') . ')', ENT_QUOTES, 'UTF-8') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <div class="lookup-box" id="infoFin">Tape un matricule, une filière ou une classe pour trouver l'élève directement.</div>
                    </div>
                    <div>
                        <label for="type_operation">📌 Type</label>
                        <select id="type_operation" name="type_operation">
                            <option value="Recette">💵 Paiement / Recette</option>
                            <option value="Dépense">📉 Dépense</option>
                        </select>
                    </div>
                    <div><label for="libelle">📝 Motif / Tranche</label><input type="text" id="libelle" name="libelle" value="Frais de scolarité"></div>
                    <div><label for="montant">💰 Montant (Ar) *</label><input type="number" step="0.01" min="0.01" id="montant" name="montant" required placeholder="50000"></div>
                    <div><label for="date_operation">📅 Date</label><input type="date" id="date_operation" name="date_operation" value="<?= htmlspecialchars(date('Y-m-d'), ENT_QUOTES, 'UTF-8') ?>"></div>
                    <div><button type="submit" class="frame-action">💾 Valider le paiement</button></div>
                </form>
            </div>

            <div class="card-box">
                <h2>🔎 Rechercher dans l'historique (matricule, filière, classe)</h2>
                <form method="GET" action="comptabilite.php" class="form-grid" style="margin-bottom:10px;">
                    <div><input type="text" name="q" value="<?= htmlspecialchars($q, ENT_QUOTES, 'UTF-8') ?>" placeholder="Matricule, filière, classe..."></div>
                    <div style="display:flex;gap:8px;"><button type="submit" class="frame-action">🔎 Rechercher</button><a class="mode-pill" href="comptabilite.php">Tout voir</a></div>
                </form>
                <table class="dark-table">
                    <thead><tr><th>Date</th><th>Matricule</th><th>Élève</th><th>Filière / Classe</th><th>Motif</th><th>Type</th><th>Montant</th></tr></thead>
                    <tbody>
                        <?php if (empty($operations)): ?><tr><td colspan="7">Aucune opération.</td></tr><?php else: ?>
                            <?php foreach ($operations as $op): ?>
                                <tr>
                                    <td><?= htmlspecialchars($op['date_operation'] ?? '-', ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= htmlspecialchars($op['matricule'] ?? '-', ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= htmlspecialchars($op['nom'] ?? '-', ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= htmlspecialchars(($op['filiere'] ?? '-') . ' · ' . ($op['nom_classe'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= htmlspecialchars($op['libelle'], ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><span class="badge <?= $op['type_operation'] === 'Recette' ? 'badge-ok' : 'badge-warn' ?>"><?= htmlspecialchars($op['type_operation'], ENT_QUOTES, 'UTF-8') ?></span></td>
                                    <td><?= number_format((float) $op['montant'], 0, '.', ' ') ?> Ar</td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>
    <script>
        const re = document.getElementById('rech_eleve');
        const se = document.getElementById('etudiant_id');
        const inf = document.getElementById('infoFin');
        function majFin() {
            if (!se || !inf) return;
            const o = se.options[se.selectedIndex];
            inf.textContent = (o && o.value) ? o.getAttribute('data-desc') : "Tape un matricule, une filière ou une classe pour trouver l'élève directement.";
        }
        if (re && se) {
            re.addEventListener('input', () => {
                const v = re.value.trim().toLowerCase();
                if (!v) return;
                for (let i = 1; i < se.options.length; i++) {
                    const s = se.options[i].getAttribute('data-search') || '';
                    if (s.includes(v)) { se.selectedIndex = i; majFin(); break; }
                }
            });
            se.addEventListener('change', majFin);
        }
    </script>
</body>
</html>
