<?php
// init_db.php
$dbFile = __DIR__ . '/database/biblio.sqlite';

// 1. Créer la connexion (ou la base si elle n'existe pas)
$pdo = new PDO('sqlite:' . $dbFile);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// Activer les clés étrangères (très important pour SQLite)
$pdo->exec('PRAGMA foreign_keys = ON;');

// 2. Lire et exécuter le schéma
$schema = file_get_contents(__DIR__ . '/migrations/schema.sql');
$pdo->exec($schema);
echo "✅ Schéma (tables) créé avec succès.\n";

// 3. Lire et exécuter les données de test
$seed = file_get_contents(__DIR__ . '/seeds/seed.sql');
$pdo->exec($seed);
echo "✅ Données de test (seed) insérées avec succès.\n";

echo "🎉 La base de données est prête !\n";