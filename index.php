<?php
session_start();
require_once __DIR__ . '/config/database.php';

if (empty($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$nomUtilisateur = $_SESSION['user_nom'] ?? 'Administrateur';
$vue = $_GET['vue'] ?? '12-tableaux';
if (!in_array($vue, ['12-tableaux', 'regroupes'], true)) {
    $vue = '12-tableaux';
}

$tableaux12 = [
    [
        'num' => '01',
        'emoji' => '👥',
        'titre' => 'Inscription & Réinscription',
        'fonctions' => [
            '🆕 Page Inscription & 🔄 Page Réinscription',
            '🏷️ Réinscription par matricule + choix classe',
            '📷 Photo & coordonnées élève'
        ],
        'lien' => 'etudiants.php?mode=inscription',
        'cta' => 'Ouvrir'
    ],
    [
        'num' => '02',
        'emoji' => '🪪',
        'titre' => 'Profil Élève (Matricule + Photo)',
        'fonctions' => [
            '🔎 Recherche par matricule',
            '📷 Photo & tous les renseignements élève',
            '📊 Notes, absences & paiements liés'
        ],
        'lien' => 'profil.php',
        'cta' => 'Ouvrir Profil'
    ],
    [
        'num' => '03',
        'emoji' => '🎓',
        'titre' => 'Filières',
        'fonctions' => [
            '➕ Ajouter tes propres filières',
            '📝 Ou les écrire dans config/matieres_filieres.php',
            '🔄 Utilisées dans Inscription & Réinscription'
        ],
        'lien' => 'filieres.php',
        'cta' => 'Gérer Filières'
    ],
    [
        'num' => '04',
        'emoji' => '📊',
        'titre' => 'Résultats & Bulletin PDF',
        'fonctions' => [
            '🔎 Saisie par matricule',
            '📚 Matières ajoutées par toi (sans pré-remplissage imposé)',
            '🖨️ Bulletin officiel imprimable en PDF'
        ],
        'lien' => 'resultats_examens.php',
        'cta' => 'Ouvrir'
    ],
    [
        'num' => '05',
        'emoji' => '⏰',
        'titre' => 'Absences & Retards',
        'fonctions' => [
            '🔎 Recherche matricule / classe',
            '🚫 Absences quotidiennes & injustifiées',
            '⏳ Retards par date et élève'
        ],
        'lien' => 'pointage.php',
        'cta' => 'Ouvrir'
    ],
    [
        'num' => '06',
        'emoji' => '💰',
        'titre' => 'Financier & Frais de scolarité',
        'fonctions' => [
            '🔎 Recherche matricule, filière ou classe',
            '💳 Paiements & frais de scolarité',
            '💵 Recettes, dépenses & solde'
        ],
        'lien' => 'comptabilite.php',
        'cta' => 'Ouvrir'
    ],
    [
        'num' => '07',
        'emoji' => '⚖️',
        'titre' => 'Discipline',
        'fonctions' => [
            '⚠️ Avertissements & sanctions',
            '🚨 Incidents disciplinaires',
            '🏅 Récompenses'
        ],
        'lien' => 'pointage.php',
        'cta' => 'Ouvrir'
    ],
    [
        'num' => '08',
        'emoji' => '👨‍🏫',
        'titre' => 'Enseignants',
        'fonctions' => [
            '➕ Ajouter / gérer les enseignants',
            '🕒 Charges horaires',
            '📖 Spécialités'
        ],
        'lien' => 'enseignants.php',
        'cta' => 'Ouvrir'
    ],
    [
        'num' => '09',
        'emoji' => '🗓️',
        'titre' => 'Emplois du temps & Classes',
        'fonctions' => [
            '☑️ Cases à cocher si enregistrés',
            '✏️ Saisie libre si aucun enregistré',
            '🏫 Ajout de classes & créneaux'
        ],
        'lien' => 'emplois_temps.php',
        'cta' => 'Ouvrir'
    ],
    [
        'num' => '10',
        'emoji' => '🖨️',
        'titre' => 'Bulletins PDF',
        'fonctions' => [
            '🔎 Choisir un matricule',
            '📄 Bulletin officiel prêt pour PDF',
            '🖨️ Impression directe'
        ],
        'lien' => 'resultats_examens.php?tab=bulletin',
        'cta' => 'Bulletin PDF'
    ],
    [
        'num' => '11',
        'emoji' => '💬',
        'titre' => 'Communication',
        'fonctions' => [
            '📩 SMS & notifications',
            '👨‍👩‍👧 Messages parents & convocations',
            '📢 Communications internes'
        ],
        'lien' => 'communication_ressources.php?vue=communication',
        'cta' => 'Ouvrir'
    ],
    [
        'num' => '12',
        'emoji' => '🏫',
        'titre' => 'Ressources scolaires',
        'fonctions' => [
            '🔬 Salles & laboratoires',
            '💻 Équipements & informatique',
            '📚 Bibliothèques'
        ],
        'lien' => 'communication_ressources.php?vue=ressources',
        'cta' => 'Ouvrir'
    ],
];

$groupesRegroupes = [
    [
        'num' => 'G1',
        'emoji' => '👥🪪🎓',
        'titre' => 'Inscription, Réinscription, Filières & Profils',
        'fonctions' => [
            '🆕 Inscription / 🔄 Réinscription par matricule + classe',
            '🎓 Filières ajoutées par toi (sans pré-remplissage)',
            '🪪 profil.php : matricule + photo + tous les renseignements'
        ],
        'lien' => 'profil.php',
        'cta' => 'Ouvrir Profils'
    ],
    [
        'num' => 'G2',
        'emoji' => '📊🖨️⏰',
        'titre' => 'Notes, Bulletin PDF, Absences & Discipline',
        'fonctions' => [
            '📚 Matières écrites par toi ou ajoutées librement',
            '🖨️ Bulletin officiel imprimable en PDF',
            '⏰ Absences, retards & discipline'
        ],
        'lien' => 'resultats_examens.php',
        'cta' => 'Ouvrir Notes'
    ],
    [
        'num' => 'G3',
        'emoji' => '💰🧾',
        'titre' => 'Finances & Frais de scolarité',
        'fonctions' => [
            '🔎 Recherche matricule, filière ou classe',
            '💵 Paiements, recettes, dépenses & solde'
        ],
        'lien' => 'comptabilite.php',
        'cta' => 'Ouvrir Finances'
    ],
    [
        'num' => 'G4',
        'emoji' => '👨‍🏫🗓️💬🏫',
        'titre' => 'Enseignants, Classes, Emplois du temps & Comm.',
        'fonctions' => [
            '☑️ Cases à cocher si enregistrés / ✏️ saisie libre sinon',
            '💬 Communication & 🏫 ressources'
        ],
        'lien' => 'emplois_temps.php',
        'cta' => 'Ouvrir Planning'
    ],
];

$cardsToShow = ($vue === 'regroupes') ? $groupesRegroupes : $tableaux12;
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tableau de Bord — Gestion Scolaire</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <header class="topbar">
        <div class="topbar-brand">
            <span class="brand-pill">🎓 GEU</span>
            <span>Gestion Scolaire</span>
        </div>
        <div class="topbar-right">
            <span>👤 <?= htmlspecialchars($nomUtilisateur, ENT_QUOTES, 'UTF-8') ?></span>
            <a href="login.php?logout=1">🚪 Déconnexion</a>
        </div>
    </header>

    <div class="app-shell">
        <aside class="sidebar">
            <div class="sidebar-label">📌 Navigation</div>
            <a class="nav-item active" href="index.php">🎯 Tableau de bord</a>
            <a class="nav-item" href="etudiants.php?mode=inscription">🆕 Page Inscription</a>
            <a class="nav-item" href="etudiants.php?mode=reinscription">🔄 Page Réinscription</a>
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
                <h1>🎯 Tableau de Bord</h1>
                <div class="mode-pills">
                    <a class="mode-pill <?= $vue === '12-tableaux' ? 'active' : '' ?>" href="index.php?vue=12-tableaux">📋 12 Cadres</a>
                    <a class="mode-pill <?= $vue === 'regroupes' ? 'active' : '' ?>" href="index.php?vue=regroupes">🧩 Fonctionnalités regroupées</a>
                </div>
            </div>

            <div class="frames-grid">
                <?php foreach ($cardsToShow as $c): ?>
                    <div class="frame-card">
                        <div>
                            <span class="frame-num"><?= htmlspecialchars($c['emoji'] . ' · ' . $c['num'], ENT_QUOTES, 'UTF-8') ?></span>
                            <h3 class="frame-title"><?= htmlspecialchars($c['titre'], ENT_QUOTES, 'UTF-8') ?></h3>
                            <ul class="func-list">
                                <?php foreach ($c['fonctions'] as $fn): ?>
                                    <li class="func-chip"><?= htmlspecialchars($fn, ENT_QUOTES, 'UTF-8') ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                        <a class="frame-action" href="<?= htmlspecialchars($c['lien'], ENT_QUOTES, 'UTF-8') ?>">➡️ <?= htmlspecialchars($c['cta'], ENT_QUOTES, 'UTF-8') ?></a>
                    </div>
                <?php endforeach; ?>
            </div>
        </main>
    </div>
</body>
</html>
