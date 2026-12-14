<?php
$host = 'localhost';
$dbname = 'gestion_ecole_app';
$username = 'root';
$password = '';
$charset = 'utf8mb4';

$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
];

try {
    // Connexion initiale au serveur MySQL pour créer la base automatiquement si absente
    $pdoServer = new PDO("mysql:host={$host};charset={$charset}", $username, $password, $options);
    $pdoServer->exec("CREATE DATABASE IF NOT EXISTS `{$dbname}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $pdo = new PDO("mysql:host={$host};dbname={$dbname};charset={$charset}", $username, $password, $options);
} catch (PDOException $e) {
    die("Erreur de connexion à MySQL (vérifie que WampServer/MySQL est démarré) : " . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8'));
}

require_once __DIR__ . '/matieres_filieres.php';

function table_columns(PDO $pdo, string $table): array {
    try {
        $stmt = $pdo->query("SHOW COLUMNS FROM `{$table}`");
        $cols = [];
        foreach ($stmt->fetchAll() as $row) {
            if (!empty($row['Field'])) {
                $cols[] = (string) $row['Field'];
            }
        }
        return $cols;
    } catch (PDOException $e) {
        return [];
    }
}

function ensure_column(PDO $pdo, string $table, string $column, string $definition): void {
    $cols = table_columns($pdo, $table);
    if (!in_array($column, $cols, true)) {
        try {
            $pdo->exec("ALTER TABLE `{$table}` ADD COLUMN `{$column}` {$definition}");
        } catch (PDOException $e) {}
    }
}

function bootstrap_schema(PDO $pdo): void {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS utilisateurs (
            id INT AUTO_INCREMENT PRIMARY KEY,
            nom VARCHAR(120) NOT NULL,
            email VARCHAR(150) NOT NULL UNIQUE,
            mot_de_passe VARCHAR(255) NOT NULL,
            role VARCHAR(50) NOT NULL DEFAULT 'admin',
            provider VARCHAR(30) NOT NULL DEFAULT 'local'
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
    ensure_column($pdo, 'utilisateurs', 'provider', "VARCHAR(30) NOT NULL DEFAULT 'local'");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS filieres (
            id INT AUTO_INCREMENT PRIMARY KEY,
            nom_filiere VARCHAR(120) NOT NULL,
            description VARCHAR(255) NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS classes (
            id INT AUTO_INCREMENT PRIMARY KEY,
            nom_classe VARCHAR(100) NOT NULL,
            niveau VARCHAR(100) NOT NULL DEFAULT '',
            filiere VARCHAR(100) NOT NULL DEFAULT ''
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
    ensure_column($pdo, 'classes', 'nom_classe', "VARCHAR(100) NOT NULL DEFAULT 'Classe'");
    ensure_column($pdo, 'classes', 'niveau', "VARCHAR(100) NOT NULL DEFAULT ''");
    ensure_column($pdo, 'classes', 'filiere', "VARCHAR(100) NOT NULL DEFAULT ''");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS etudiants (
            id INT AUTO_INCREMENT PRIMARY KEY,
            matricule VARCHAR(60) NOT NULL,
            nom VARCHAR(140) NOT NULL,
            filiere VARCHAR(100) NOT NULL DEFAULT '',
            telephone VARCHAR(50) NULL,
            adresse VARCHAR(200) NULL,
            tuteur VARCHAR(140) NULL,
            photo VARCHAR(255) NULL,
            type_inscription VARCHAR(40) NOT NULL DEFAULT 'Nouvelle inscription',
            classe_id INT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
    ensure_column($pdo, 'etudiants', 'matricule', "VARCHAR(60) NOT NULL DEFAULT ''");
    ensure_column($pdo, 'etudiants', 'nom', "VARCHAR(140) NOT NULL DEFAULT ''");
    ensure_column($pdo, 'etudiants', 'filiere', "VARCHAR(100) NOT NULL DEFAULT ''");
    ensure_column($pdo, 'etudiants', 'telephone', "VARCHAR(50) NULL");
    ensure_column($pdo, 'etudiants', 'adresse', "VARCHAR(200) NULL");
    ensure_column($pdo, 'etudiants', 'tuteur', "VARCHAR(140) NULL");
    ensure_column($pdo, 'etudiants', 'photo', "VARCHAR(255) NULL");
    ensure_column($pdo, 'etudiants', 'type_inscription', "VARCHAR(40) NOT NULL DEFAULT 'Nouvelle inscription'");
    ensure_column($pdo, 'etudiants', 'classe_id', "INT NULL");

    $etuCols = table_columns($pdo, 'etudiants');
    if (in_array('nom_complet', $etuCols, true)) {
        try { $pdo->exec("UPDATE `etudiants` SET `nom` = `nom_complet` WHERE (`nom` = '' OR `nom` IS NULL) AND `nom_complet` IS NOT NULL"); } catch (PDOException $e) {}
    }

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS enseignants (
            id INT AUTO_INCREMENT PRIMARY KEY,
            nom VARCHAR(120) NOT NULL,
            specialite VARCHAR(120) NOT NULL,
            charge_horaire INT NOT NULL DEFAULT 18,
            telephone VARCHAR(40) NULL,
            email VARCHAR(150) NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
    ensure_column($pdo, 'enseignants', 'nom', "VARCHAR(120) NOT NULL DEFAULT ''");
    ensure_column($pdo, 'enseignants', 'specialite', "VARCHAR(120) NOT NULL DEFAULT ''");
    ensure_column($pdo, 'enseignants', 'charge_horaire', "INT NOT NULL DEFAULT 18");
    ensure_column($pdo, 'enseignants', 'telephone', "VARCHAR(40) NULL");
    ensure_column($pdo, 'enseignants', 'email', "VARCHAR(150) NULL");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS matieres_catalogue (
            id INT AUTO_INCREMENT PRIMARY KEY,
            filiere VARCHAR(100) NOT NULL DEFAULT '',
            classe_nom VARCHAR(100) NOT NULL DEFAULT '',
            nom_matiere VARCHAR(120) NOT NULL,
            coefficient DECIMAL(4,2) NOT NULL DEFAULT 1.00
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
    ensure_column($pdo, 'matieres_catalogue', 'filiere', "VARCHAR(100) NOT NULL DEFAULT ''");
    ensure_column($pdo, 'matieres_catalogue', 'classe_nom', "VARCHAR(100) NOT NULL DEFAULT ''");
    ensure_column($pdo, 'matieres_catalogue', 'coefficient', "DECIMAL(4,2) NOT NULL DEFAULT 1.00");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS pointage (
            id INT AUTO_INCREMENT PRIMARY KEY,
            etudiant_id INT NOT NULL,
            date_pointage DATE NOT NULL,
            statut VARCHAR(40) NOT NULL,
            remarque VARCHAR(255) NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS comptabilite (
            id INT AUTO_INCREMENT PRIMARY KEY,
            type_operation VARCHAR(40) NOT NULL,
            libelle VARCHAR(160) NOT NULL,
            montant DECIMAL(12,2) NOT NULL DEFAULT 0,
            date_operation DATE NOT NULL,
            etudiant_id INT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS resultats_examens (
            id INT AUTO_INCREMENT PRIMARY KEY,
            etudiant_id INT NOT NULL,
            session_examen VARCHAR(120) NOT NULL,
            matiere VARCHAR(120) NOT NULL,
            note DECIMAL(5,2) NOT NULL DEFAULT 0
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS emplois_du_temps (
            id INT AUTO_INCREMENT PRIMARY KEY,
            jour VARCHAR(30) NOT NULL,
            creneau VARCHAR(60) NOT NULL,
            classe_nom VARCHAR(100) NOT NULL,
            matiere VARCHAR(120) NOT NULL,
            enseignant_nom VARCHAR(120) NOT NULL DEFAULT '',
            salle VARCHAR(80) NOT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS communications (
            id INT AUTO_INCREMENT PRIMARY KEY,
            canal VARCHAR(60) NOT NULL,
            destinataire VARCHAR(140) NOT NULL,
            objet VARCHAR(200) NOT NULL,
            date_envoi DATE NOT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS ressources_scolaires (
            id INT AUTO_INCREMENT PRIMARY KEY,
            categorie VARCHAR(80) NOT NULL,
            designation VARCHAR(160) NOT NULL,
            quantite INT NOT NULL DEFAULT 1,
            etat VARCHAR(60) NOT NULL DEFAULT 'Disponible'
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
}

bootstrap_schema($pdo);

function get_all_filieres(PDO $pdo, array $codeFilieres): array {
    $list = [];
    foreach ($codeFilieres as $f) {
        $f = trim((string) $f);
        if ($f !== '' && !in_array($f, $list, true)) {
            $list[] = $f;
        }
    }
    $rows = $pdo->query("SELECT nom_filiere FROM filieres ORDER BY id ASC")->fetchAll();
    foreach ($rows as $r) {
        $f = trim((string) ($r['nom_filiere'] ?? ''));
        if ($f !== '' && !in_array($f, $list, true)) {
            $list[] = $f;
        }
    }
    return $list;
}

function get_all_matieres(PDO $pdo, array $codeMatieres): array {
    $list = [];
    foreach ($codeMatieres as $m) {
        if (is_array($m) && !empty($m['nom'])) {
            $list[] = [
                'nom_matiere' => trim((string) $m['nom']),
                'filiere' => trim((string) ($m['filiere'] ?? '')),
                'coefficient' => (float) ($m['coefficient'] ?? 1),
            ];
        } elseif (is_string($m) && trim($m) !== '') {
            $list[] = [
                'nom_matiere' => trim($m),
                'filiere' => '',
                'coefficient' => 1.0,
            ];
        }
    }
    $rows = $pdo->query("SELECT nom_matiere, filiere, coefficient FROM matieres_catalogue ORDER BY id ASC")->fetchAll();
    foreach ($rows as $r) {
        $list[] = [
            'nom_matiere' => (string) $r['nom_matiere'],
            'filiere' => (string) ($r['filiere'] ?? ''),
            'coefficient' => (float) ($r['coefficient'] ?? 1),
        ];
    }
    return $list;
}

function save_uploaded_photo(string $fieldName = 'photo'): ?string {
    if (empty($_FILES[$fieldName]) || ($_FILES[$fieldName]['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if (($_FILES[$fieldName]['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
        return null;
    }
    $tmp = $_FILES[$fieldName]['tmp_name'] ?? '';
    $orig = $_FILES[$fieldName]['name'] ?? 'photo.jpg';
    $ext = strtolower(pathinfo($orig, PATHINFO_EXTENSION));
    $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    if (!in_array($ext, $allowed, true)) {
        return null;
    }
    $dir = __DIR__ . '/../uploads/photos';
    if (!is_dir($dir)) {
        mkdir($dir, 0777, true);
    }
    $filename = 'etu_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
    $dest = $dir . '/' . $filename;
    if (move_uploaded_file($tmp, $dest)) {
        return 'uploads/photos/' . $filename;
    }
    return null;
}
