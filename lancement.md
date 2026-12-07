WINDOWS
-mkdir database
-creer fichier init_db.php a la racine
-lancer le script dans la racine: php init_db.php

configuration PDO
-app/Config/config.php
'file_path' => __DIR__ . '/../../database/biblio.sqlite'
-app/Utils/DatabaseFactory.php
ajout a la fin du fonction create
if ($driver === 'sqlite') {
        $pdo->exec('PRAGMA foreign_keys = ON;');
    }

    return $pdo;

Test connexion
controller/BookController
ajout dans routes
lancer: php -S localhost:8080 -t public
et tester: http://localhost:8080/test-db