=========================================================
INSTALLATION RAPIDE — GESTION SCOLAIRE (WAMPSERVER / PHP)
=========================================================

1. Extraire le dossier `gestion_ecole_app` dans :
   C:\wamp64\www\gestion_ecole_app

2. Démarrer WampServer (icône verte).

3. Ouvrir le navigateur à l'adresse :
   http://localhost/gestion_ecole_app/login.php
   (La base de données `gestion_ecole_app` et toutes ses tables sont créées automatiquement !
    Un fichier `database.sql` est aussi inclus si tu veux l'importer manuellement dans phpMyAdmin.)

4. Identifiants par défaut :
   Email : admin@ecole.mg
   Mot de passe : admin123
   (Tu peux aussi créer ton propre compte ou utiliser "Continuer avec Google".)

5. Personnalisation des matières et filières dans le code PHP :
   Ouvre `config/matieres_filieres.php` pour écrire tes propres filières ($FILIERES_CODE)
   et tes propres matières ($MATIERES_CODE), ou ajoute-les directement depuis `filieres.php`
   et `resultats_examens.php`.
