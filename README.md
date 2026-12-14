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


# Démonstration des fonctionnalités de sécurité

> **Important** : L'envoi d'e-mails est simulé. Les liens sont écrits dans des fichiers de log situés dans `app/log/`. Cela permet de tester le flux complet sans configuration SMTP.

---

## Comment fonctionne l'envoi simulé des e-mails ?

> Au lieu d'envoyer un vrai e-mail, l'application écrit le lien dans un fichier `.log`.

| Fonctionnalité | Fichier de log | Contenu |
| :--- | :--- | :--- |
| Mot de passe oublié | `app/log/reset_links.log` | Lien de réinitialisation (valide 1 heure). |
| Vérification d'e-mail | `app/log/email_verification.log` | Lien de vérification. |

> Pour consulter ces fichiers, ouvrez le dossier `app/log/` dans VS Code ou votre explorateur de fichiers.

---

##  Fonctionnalité 1 : Mot de passe oublié

> **Objectif** : Permettre à un utilisateur de réinitialiser son mot de passe en toute sécurité.

### Étape 1 : Demander un lien de réinitialisation
> Allez sur `http://localhost:8080/forgot-password`.
> Saisissez l'e-mail d'un compte existant (ex: `admin@biblio.com`).
> Cliquez sur "Envoyer le lien".
> **Résultat attendu** : Un message s'affiche : *"Si un compte est associé à cette adresse, un lien de réinitialisation vous a été envoyé."*

### Étape 2 : Récupérer le lien
> Ouvrez le fichier `app/log/reset_links.log`.
> Copiez l'URL complète qui ressemble à : `http://localhost:8080/reset-password?token=...`

### Étape 3 : Réinitialiser le mot de passe
> Collez le lien dans votre navigateur.
> Saisissez un nouveau mot de passe (au moins 6 caractères) et confirmez-le.
> Cliquez sur "Réinitialiser le mot de passe".
> **Résultat attendu** : Vous êtes redirigé vers la page de connexion avec un message de succès.

### Étape 4 : Tester la sécurité (jeton à usage unique et expiration)
> **Jeton déjà utilisé** : Réutilisez le même lien. Vous verrez *"Ce lien est invalide ou a expiré."*
> **Jeton expiré** : Demandez un nouveau lien, puis modifiez la date d'expiration en base pour qu'elle soit passée :
> ```bash
> sqlite3 database/biblio.sqlite "UPDATE password_resets SET expires_at = '2020-01-01 00:00:00' WHERE email = 'admin@biblio.com';"
> ```
> Cliquez sur le lien. Vous verrez *"Ce lien est invalide ou a expiré."*

---

##  Fonctionnalité 2 : Vérification de l'adresse e-mail

> **Objectif** : S'assurer que l'utilisateur possède bien l'adresse e-mail qu'il a fournie lors de l'inscription.

### Étape 1 : Créer un nouveau compte
> Allez sur `http://localhost:8080/register`.
> Remplissez le formulaire avec un nom, un e-mail (ex: `nouveau@test.com`) et un mot de passe.
> Cliquez sur "Créer un compte".
> **Résultat attendu** : Vous êtes redirigé vers la page de connexion. Le compte est créé mais **pas encore vérifié**.

### Étape 2 : Tenter de se connecter avant vérification
> Essayez de vous connecter avec `nouveau@test.com` et votre mot de passe.
> **Résultat attendu** : La connexion échoue avec le message *"Identifiant invalide."* (car l'e-mail n'est pas vérifié).

### Étape 3 : Récupérer le lien de vérification
> Ouvrez le fichier `app/log/email_verification.log`.
> Copiez l'URL qui ressemble à : `http://localhost:8080/verify-email?token=...`

### Étape 4 : Vérifier l'e-mail
> Collez le lien dans votre navigateur.
> **Résultat attendu** : Une page de succès s'affiche : *"Email vérifié ! Votre adresse e-mail a été confirmée avec succès."*

### Étape 5 : Se connecter après vérification
> Retournez sur `/login` et connectez-vous avec `nouveau@test.com`.
> **Résultat attendu** : La connexion réussit et vous êtes redirigé vers l'accueil visiteur.

---


---

##  Dépannage

| Problème | Solution |
| :--- | :--- |
| `PDOException: could not find driver` | Activez l'extension `pdo_sqlite` dans votre `php.ini`. |
| `Class "App\Controller\..." not found` | Vérifiez que vous avez bien exécuté `composer dump-autoload` après avoir ajouté de nouveaux fichiers. |
| Les e-mails ne s'envoient pas | C'est normal : les e-mails sont **simulés** et écrits dans `app/log/`. Consultez ces fichiers pour récupérer les liens. |
| La base de données est vide | Relancez `php init_db.php` pour recréer la base et insérer les données de test. |
| Erreur de session | Videz le cache de Twig (`rm -rf app/cache/twig/*`) et les sessions PHP (`rm -rf /tmp/flight_sessions/*`). |