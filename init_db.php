<?php
// init_db.php
$dbFile = __DIR__ . '/database/biblio.sqlite';

// 1. Supprimer l'ancienne base si elle existe
if (file_exists($dbFile)) {
    unlink($dbFile);
    echo "Ancienne base supprimée.\n";
}

// 2. Créer la connexion
$pdo = new PDO('sqlite:' . $dbFile);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->exec('PRAGMA foreign_keys = ON;');

// 3. Exécuter le schéma (tables)
$schema = file_get_contents(__DIR__ . '/migrations/schema.sql');
$pdo->exec($schema);
echo "✅ Schéma créé avec succès.\n";

// 4. Exécuter les données de test (sans les mots de passe)
$seed = file_get_contents(__DIR__ . '/seeds/seed.sql');
$pdo->exec($seed);
echo "✅ Données de test insérées avec succès.\n";

// 5. Hacher et insérer les mots de passe pour chaque utilisateur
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

echo "✅ Mots de passe des utilisateurs de test mis à jour.\n";
echo "🎉 Base de données prête !\n";