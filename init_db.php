<?php
// init_db.php

// 1. Définir le chemin de la base
$databaseDir = __DIR__ . '/database';
$dbFile = $databaseDir . '/biblio.sqlite';

// 2. Créer le dossier database s'il n'existe pas
if (!is_dir($databaseDir)) {
    mkdir($databaseDir, 0775, true);
    echo "📁 Dossier 'database' créé.\n";
}

// 3. Supprimer l'ancienne base si elle existe
if (file_exists($dbFile)) {
    unlink($dbFile);
    echo "🗑️  Ancienne base supprimée.\n";
}

// 4. Créer la connexion
$pdo = new PDO('sqlite:' . $dbFile);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->exec('PRAGMA foreign_keys = ON;');

// 5. Exécuter le schéma (tables)
$schema = file_get_contents(__DIR__ . '/migrations/schema.sql');
$pdo->exec($schema);
echo "✅ Schéma (tables) créé avec succès.\n";

// 6. Exécuter les données de test
$seed = file_get_contents(__DIR__ . '/seeds/seed.sql');
$pdo->exec($seed);
echo "✅ Données de test insérées avec succès.\n";

// 7. Hacher et insérer les mots de passe pour chaque utilisateur
$users = [
    'admin@biblio.com'   => 'admin123',
    'bob@biblio.com'     => 'gestion123',
    'claire@biblio.com'  => 'biblio123',
    'david@biblio.com'   => 'biblio456'
];

foreach ($users as $email => $password) {
    $hash = password_hash($password, PASSWORD_BCRYPT);
    $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE email = ?");
    $stmt->execute([$hash, $email]);
}

// 8. Valider automatiquement les emails de test
$pdo->exec("UPDATE users SET email_verified_at = CURRENT_TIMESTAMP");
echo "✅ Emails de test marqués comme vérifiés.\n";
echo "✅ Mots de passe mis à jour pour les utilisateurs de test.\n";
echo "🎉 Base de données prête !\n";