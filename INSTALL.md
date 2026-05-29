# Guide d'Installation - Projet SAES5

Ce document détaille les étapes nécessaires pour configurer et lancer l'application sur un environnement de développement.

## Prérequis Techniques

Avant de commencer, assurez-vous de disposer des éléments suivants :
- **PHP 8.2+** et **Composer**
- **Node.js**
- **MySQL** (ou un système de gestion de base de données compatible)
- **Python 3.10+** (requis pour le module Chatbot)

## 1. Installation des Dépendances

Clonez le projet, puis installez les bibliothèques PHP :
```bash
composer install
```

## 2. Configuration de la Base de Données

1. Éditez le fichier `.env` pour configurer votre `DATABASE_URL`.
2. Initialisez la base de données (création du schéma et injection des données de test) :
```bash
bash reinit_db.sh
```
> [!NOTE]
> Identifiants administrateur par défaut : **admin** / **admin**.

## 3. Compilation des Ressources (CSS)

L'application utilise Sass pour le stylage. Compilez les fichiers avec :
```bash
php bin/console sass:build
```

## 4. Configuration IA du Chatbot

Le chatbot s'appuie sur une API Python locale pour :
- les embeddings (`POST /embed`) ;
- l'extraction d'entites (`POST /extract`) ;
- la synchronisation du gazetteer (`POST /gazetteer`).

### 4.1 Installation Python et dependances
```bash
python -m pip install -r requirements-chatbot.txt
```

Modele spaCy recommande (FR) :
```bash
python -m spacy download fr_core_news_sm
```

### 4.2 Configurer l'URL de l'API cote Symfony
Dans `.env` (ou mieux `.env.local`), configurez l'URL du serveur Python :

```bash
CHATBOT_EMBEDDING_URL=http://127.0.0.1:5776
```

Reference projet : `config/services.yaml` utilise cette variable via
`chatbot_embedding_server_url` (fallback interne: `http://127.0.0.1:5776`).

### 4.3 Configurer le serveur Python (si necessaire)
Le serveur Python lit ces variables optionnelles :
- `CHATBOT_EMBEDDING_PORT` (port HTTP, par defaut `5776`)
- `CHATBOT_MODEL` (modele Sentence Transformers)
- `CHATBOT_SPACY_MODEL` (modele spaCy)

Exemple avec options explicites :
```bash
python bin/chatbot/embedding_server.py --host 127.0.0.1 --port 5776 --model paraphrase-multilingual-MiniLM-L12-v2 --spacy-model fr_core_news_sm
```

Si vous changez host/port cote Python, mettez a jour `CHATBOT_EMBEDDING_URL` cote Symfony pour garder la meme cible.

### 4.4 Verification rapide
Le serveur Python doit rester actif dans un terminal dedie.

```bash
python bin/chatbot/embedding_server.py
```

Puis testez l'etat de l'API :
```bash
curl http://127.0.0.1:5776/health
```

## 5. Exécution de l'Application

Démarrez le serveur local Symfony :
```bash
symfony serve
```
L'interface est accessible à l'adresse suivante : `http://localhost:8000`.

---

## Assistance & Dépannage
- **Base de données** : Vérifiez la connectivité et les identifiants dans le fichier `.env`.
- **Chatbot** : Assurez-vous que le serveur Python est opérationnel si les réponses manquent de précision.
- **Affichage** : Si les styles ne s'appliquent pas, relancez la commande `sass:build`.
