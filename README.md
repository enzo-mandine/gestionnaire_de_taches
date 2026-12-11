# Gestionnaire de tâches

Application de gestion de tâches personnelles avec un tableau Kanban, développée
avec [CodeIgniter 4](https://codeigniter.com/), PHP et MySQL.

## Fonctionnalités

- Inscription, connexion et accès aux seules tâches de son compte.
- Création, modification et suppression des tâches dans des fenêtres modales.
- Trois colonnes : « À faire », « En cours » et « Terminées ».
- Priorité obligatoire, avec une couleur par niveau, et échéance facultative.
- Recherche dans le titre et la description, et filtre par priorité. Le
  tableau affiche au plus les 200 tâches les plus récentes ; un message
  l'indique quand d'autres tâches correspondent, et la recherche permet de
  les retrouver.
- Changement de statut par glisser-déposer, affiché immédiatement pendant son
  enregistrement. En cas d'erreur, le tableau indique la marche à suivre.

Pour modifier une tâche, double-cliquez sur sa carte ou sélectionnez-la au
clavier puis appuyez sur Entrée. Son statut peut aussi être modifié dans la
fenêtre de modification, notamment sur mobile.

## Prérequis

- Docker et Docker Compose.
- PHP 8.2 ou supérieur et Composer pour installer les dépendances.

L'image Docker utilise PHP 8.4 et MySQL 8.4. La configuration Docker fournie
est destinée au développement : adaptez les identifiants et les ports avant
toute exposition sur un réseau non fiable.

## Installation et démarrage

À la racine du projet :

1. Installez les dépendances, y compris celles nécessaires aux tests :

   ```sh
   composer install
   ```

2. Créez un fichier `.env` s'il n'existe pas. Il est ignoré par Git ; ne le
   publiez pas. L'URL par défaut est `http://localhost:8080/` et peut être
   adaptée avec `app.baseURL` dans ce fichier.

3. Configurez `HOST_GID` avec un identifiant de groupe disponible dans l'image
   Docker. Sous Linux, utilisez celui de votre utilisateur :

   ```sh
   HOST_GID="$(id -g)" docker compose up -d --build
   ```

   Sous Windows avec PowerShell, par exemple :

   ```powershell
   $env:HOST_GID = "1000"
   docker compose up -d --build
   ```

   Adaptez cette valeur si le groupe existe déjà dans l'image ou si les
   permissions des dossiers `writable/` nécessitent un autre identifiant.

4. Appliquez les migrations :

   ```sh
   docker compose exec app php spark migrate
   ```

L'application est accessible sur <http://localhost:8080/> et phpMyAdmin sur
<http://localhost:8081/>. MySQL est accessible sur le port local `3307`. Le
serveur web doit servir uniquement le dossier `public/`.

> La migration initiale impose une priorité et un propriétaire pour chaque
> tâche. La suppression d'un utilisateur supprime ses tâches. Une base déjà
> migrée n'est pas modifiée automatiquement : une migration adaptée est
> nécessaire pour y appliquer ces contraintes.

### Données de démonstration

Pour ajouter des données de démonstration à la **base de l'application** :

```sh
docker compose exec app php spark db:seed TaskSeeder
```

Cette commande ajoute 50 tâches et crée les utilisateurs manquants parmi les
identifiants 1 à 10. Les tâches sont réparties entre ces utilisateurs, y compris
ceux qui existaient déjà. Les comptes créés ont des mots de passe aléatoires ;
réexécuter la commande ajoute de nouvelles tâches.

## Tests

Les tests utilisent une base MySQL dédiée dans le service `db_test`, sans port
publié sur la machine. Elle est distincte de la base de l'application et son
contenu est perdu à l'arrêt du conteneur.

1. Ajoutez un `TEST_DB_PASSWORD` aléatoire et unique au fichier `.env`, sans
   réutiliser le mot de passe de la base de l'application. Sous PowerShell,
   cette commande en génère un si la variable n'existe pas :

   ```powershell
   if (-not (Select-String -Path .env -Pattern '^\s*TEST_DB_PASSWORD\s*=' -Quiet)) {
       $bytes = New-Object byte[] 32
       $rng = [System.Security.Cryptography.RandomNumberGenerator]::Create()
       try { $rng.GetBytes($bytes) } finally { $rng.Dispose() }
       Add-Content -Path .env -Value ("`nTEST_DB_PASSWORD=" + ([BitConverter]::ToString($bytes) -replace '-', '').ToLowerInvariant())
       Remove-Variable bytes, rng
   }
   ```

2. Démarrez la base de test et attendez qu'elle soit prête :

   ```sh
   docker compose --profile test up -d --wait db_test
   ```

3. Lancez les tests dans le conteneur applicatif :

   ```sh
   docker compose exec app php vendor/bin/phpunit
   ```

Les mêmes tests sont lancés automatiquement par GitHub Actions
(`.github/workflows/ci.yml`) à chaque `push` et à chaque pull request, avec
PHP 8.4 et MySQL 8.4.

Pour produire les rapports de couverture avec Xdebug :

```sh
docker compose exec app php -d xdebug.mode=coverage vendor/bin/phpunit --coverage-clover build/logs/clover.xml --coverage-html build/logs/html --coverage-php build/logs/coverage.serialized --coverage-text
```

Les rapports sont générés dans `build/logs/`. Xdebug est désactivé par défaut
dans l'image et activé uniquement pour cette commande.

## Structure du projet

- `app/Controllers/` : authentification et gestion des tâches.
- `app/Models/` : accès aux utilisateurs et aux tâches.
- `app/Database/` : migrations et jeux de données.
- `app/Views/` : pages, tableau Kanban et modales.
- `public/` : point d'entrée web, styles et scripts.
- `tests/` : tests unitaires et fonctionnels.

## Licence

Ce projet est distribué sous la licence indiquée dans [LICENSE](./LICENSE).
