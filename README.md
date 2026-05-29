# 🎬 Festival de Cannes — SAE S5

Application web de gestion de cinéma développée avec **Symfony 7.4**.
Elle inclut un chatbot intelligent, un système de projections, de réservations, d'hébergements, un espace VIP et une messagerie.

---

## Prérequis

Avant de commencer, assurez-vous d'avoir les éléments suivants installés sur votre machine :

| Outil | Version requise | Vérification |
|---|---|---|
| **PHP** | >= 8.2 | `php -v` |
| **Composer** | >= 2.x | `composer -V` |
| **MySQL / MariaDB** | >= 10.11 (MariaDB) ou >= 8.0 (MySQL) | `mysql --version` |
| **Symfony CLI** *(recommandé)* | Latest | `symfony version` |
| **Git** | >= 2.x | `git --version` |

### Extensions PHP requises

Les extensions suivantes doivent être **décommentées** dans votre fichier `php.ini` (retirer le `;` devant la ligne) :

```ini
extension=curl
extension=fileinfo
extension=intl
extension=mbstring
extension=mysqli
extension=openssl
extension=pdo_mysql
extension=zip
```

> [!TIP]
> Vous pouvez vérifier vos extensions actives avec `php -m` ou, si vous avez la Symfony CLI, avec `symfony check:requirements`.
>
> Pour trouver votre fichier `php.ini`, exécutez : `php --ini`

---

## Installation

### 1. Cloner le dépôt

```bash
git clone <URL_DU_DEPOT>
cd SAES5
```

### 2. Installer les dépendances PHP

```bash
composer install
```

Cette commande installe les dépendances et exécute automatiquement :
- Le vidage du cache Symfony
- L'installation des assets
- L'installation de l'importmap (JS)

### 3. Configurer l'environnement

Créez votre fichier de configuration locale :

```bash
cp .env .env.local
```

Éditez `.env.local` et configurez **a minima** la connexion à la base de données :

```dotenv
# Exemple avec MariaDB
DATABASE_URL="mysql://UTILISATEUR:MOT_DE_PASSE@127.0.0.1:3306/sae_s5?serverVersion=mariadb-10.11.4-MariaDB&charset=utf8mb4"

# Exemple avec MySQL
DATABASE_URL="mysql://UTILISATEUR:MOT_DE_PASSE@127.0.0.1:3306/sae_s5?serverVersion=8.0.32&charset=utf8mb4"
```

> [!IMPORTANT]
> Le fichier `.env.local` n'est **jamais** versionné (présent dans `.gitignore`). Utilisez-le pour vos identifiants locaux.

### 4. Créer et initialiser la base de données

#### Option A — Script automatique (recommandé)

```bash
bash reinit_db.sh
```

Ce script effectue les étapes suivantes :
1. Supprime la base de données si elle existe
2. Crée la base de données
3. Crée le schéma (tables)
4. Charge les fixtures (données de test)

#### Option B — Étape par étape

```bash
# Créer la base de données
php bin/console doctrine:database:create

# Créer les tables
php bin/console doctrine:schema:create

# Charger les données de test (fixtures)
php bin/console doctrine:fixtures:load -n
```

### 5. Compiler les assets SCSS

```bash
php bin/console sass:build
```

> [!NOTE]
> En développement, vous pouvez utiliser `php bin/console sass:build --watch` pour recompiler automatiquement les fichiers SCSS à chaque modification.

---

## Lancer le projet

### Avec Symfony CLI (recommandé)

```bash
symfony serve
```

L'application est accessible à l'adresse : **https://127.0.0.1:8000**

### Avec le serveur PHP intégré

```bash
php -S 127.0.0.1:8000 -t public
```

L'application est accessible à l'adresse : **http://127.0.0.1:8000**

---

## Comptes par défaut (fixtures)

> [!IMPORTANT]
> Les fixtures doivent être chargées au préalable pour que ces comptes existent :
> ```bash
> php bin/console doctrine:fixtures:load -n
> ```

| Rôle | Login | Mot de passe |
|---|---|---|
| Staff VIP (planning & VIP) | `staff.vip` | `staff.vip` |
| Staff Hébergeur | `staff.hebergeur` | `staff.hebergeur` |
| VIP | `brad.pitt` | `brad.pitt` |

> [!CAUTION]
> Ces identifiants sont uniquement destinés à l'environnement de développement. Ne jamais les utiliser en production.

---
