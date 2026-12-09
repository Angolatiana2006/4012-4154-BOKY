# Projet Bibliothèque "Boky" - Guide de lancement

##  Installation et Lancement

### 1. Cloner le projet
> Clonez le dépôt Git sur votre machine locale :
```bash
git clone https://github.com/VOTRE_NOM/4012-4154-BOKY.git
cd 4012-4154-BOKY
```

> Installer les dependances
si composer
```bash
composer install
```

> initialiser la base de donnee
```bash
php init_db.php
```

> Lancer le serveur
```bash
php -S localhost:8080 -t public
```

> Acceder a l'application
```bash
http://localhost:8080
```

> Compte de test
> Administrateur
Email: admin@biblio.com
mdp: admin123

> Gestionnaire
Email: bob@biblio.com
mdp: gestion123

>Bibliothecaire
Email: claire@biblio.com
mdp: biblio123