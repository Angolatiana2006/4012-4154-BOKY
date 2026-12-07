<?php
// test_db.php
$pdo = new PDO('sqlite:' . __DIR__ . '/database/biblio.sqlite');
$stmt = $pdo->query("SELECT titre, prix FROM books");
$books = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo "Liste des livres en base :\n";
foreach ($books as $book) {
    echo "- " . $book['titre'] . " : " . number_format($book['prix'], 0, ',', ' ') . " Ar\n";
}