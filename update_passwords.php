<?php
// Connexion à la VRAIE base SQLite (celle qui est à la racine)
$pdo = new PDO('sqlite:' . __DIR__ . '/database.sqlite');
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// Tableau avec l'ID de l'utilisateur et son mot de passe en clair
$users = [
    1 => 'admin123',       // Alice (Admin)
    2 => 'gestion123',     // Bob (Gestionnaire)
    3 => 'biblio123',      // Claire (Bibliothécaire)
    4 => 'biblio456'       // David (Bibliothécaire)
];

foreach ($users as $id => $password) {
    // Génération du hash sécurisé
    $hash = password_hash($password, PASSWORD_BCRYPT);
    
    // Mise à jour dans la base
    $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
    $stmt->execute([$hash, $id]);
    
    echo "✅ Utilisateur ID $id mis à jour (mot de passe: $password)\n";
}

echo "\n🎉 Terminé !\n";