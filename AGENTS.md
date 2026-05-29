# AGENTS.md — Festival de Cannes (SAE S5)

## Architecture

Symfony 7.4 app managing the Cannes Film Festival: projections, reservations, accommodations, VIP area, messaging, and an intelligent chatbot.

**Layered architecture** (current `deptrac.yaml` state):
- `src/Domain/` — Pure domain: enums, value objects, domain entities (e.g. `Domain\Film\Entity\Film`). No framework dependency.
- `src/Application/` — Use cases, DTOs, services. May depend on Domain + Entity (temporary).
- `src/Entity/` — Doctrine ORM entities with attribute mapping (`src/Entity/`). `User` uses **joined inheritance** (`User` → `Vip`).
- `src/Controller/` — Symfony controllers (attribute routing). Allowed to depend on all layers.
- `src/Repository/` — Doctrine repositories, one per entity.
- `src/Service/` — Infrastructure services (`PhotoUploader`, `UserManager`).
- `src/Security/` — Voters (e.g. `HebergementVoter`).

Deptrac currently defines `Domain`, `Application`, plus transition/legacy layers (`Infrastructure`, `UI`, `Controller`, `Entity`, `Repository`, `Chatbot`) in `deptrac.yaml`. Keep this in mind when adding new directories/layers.

Doctrine maps **two directories**: `src/Entity` (prefix `App\Entity`) and `src/Domain` (prefix `App\Domain`). See `config/packages/doctrine.yaml`.

## Chatbot System

The chatbot is the most architecturally complex module. Main flow in `ChatbotService::process()`: `ChatController` → `ChatbotService` → `ParameterExtractor` + `IntentDetector` → `IntentRouter` → `*Handler`.

### Intent Classification (semantic + regex fallback)

The intent detection uses a **two-tier strategy**:
1. **Primary — Semantic classification**: embeddings (Sentence Transformers `paraphrase-multilingual-MiniLM-L12-v2`) + pre-computed centroids + cosine similarity. Key files:
   - `config/chatbot/intent_examples.json` — example phrases per intent (source of truth)
   - `bin/chatbot/compute_centroids.py` — pre-computes centroids → `var/chatbot/centroids.json`
   - `bin/chatbot/embedding_server.py` — Python HTTP server for runtime embeddings
   - `src/Application/Chatbot/Service/SemanticIntentClassifier.php` — PHP classifier
   - `src/Application/Chatbot/Service/EmbeddingClient.php` — HTTP bridge to Python server
2. **Fallback — Regex/keyword scoring**: `IntentScorer` + `IntentPatterns` (original system, activates automatically when Python server is unavailable **or** when semantic confidence is too low)

**Setup semantic classification:**
```bash
pip install -r requirements-chatbot.txt
python bin/chatbot/compute_centroids.py           # pre-compute centroids (once)
python bin/chatbot/embedding_server.py             # start embedding server (keep running)
```
Configuration: `CHATBOT_EMBEDDING_URL` in `.env`, thresholds in `config/services.yaml` parameters.

### Adding a new intent
1. Add case to `Domain\Chatbot\Intent\IntentEnum` (with `getRequiredParameters`, `getDescription`)
2. Add example phrases in `config/chatbot/intent_examples.json` (minimum 8 varied phrases)
3. Re-run `python bin/chatbot/compute_centroids.py` to update centroids
4. Create handler implementing `Application\Chatbot\Handler\IntentHandlerInterface`
5. Register handler in `config/services.yaml` with tag `chatbot.intent_handler`
6. (Optional) Add regex patterns in `Domain\Chatbot\Intent\IntentPatterns` for fallback

- Handlers receive `ExtractedParameters` DTO and return `ChatResponse` DTO.
- Session-based conversation history (max 10 messages) in `ChatController::ask()`.
- Debug endpoint: `POST /chatbot/debug` (dev only) — shows classification method, top 3 scores, all details.

## Key Commands

```bash
# Full QA pipeline (lint, cs-fixer, phpstan, tests)
composer qa

# Auto-fix code style
composer fix

# Run tests
composer test            # or: php bin/phpunit

# Rector dry-run (Symfony 7.4 + Doctrine upgrades)
composer rect

# Reset database (drop + create + schema + fixtures)
bash reinit_db.sh

# SCSS watch mode
php bin/console sass:build --watch
```

### Chatbot — Classification sémantique

```bash
# 1. Installer les dépendances Python (une seule fois)
pip install -r requirements-chatbot.txt

# 2. Pré-calculer les centroids (après modification de intent_examples.json)
python bin/chatbot/compute_centroids.py
#   → Affiche la matrice de similarité inter-centroids
#   → ⚠ si deux intents > 0.85 : réécrire les phrases d'exemples pour les différencier
#   → Génère var/chatbot/centroids.json

# 3. Lancer le serveur d'embeddings (garder ouvert dans un terminal séparé)
python bin/chatbot/embedding_server.py
#   → http://127.0.0.1:5776/health pour vérifier
#   → Sans ce serveur, le chatbot utilise le fallback regex automatiquement

# 4. Tests unitaires du chatbot (ne nécessitent PAS le serveur Python)
php bin/phpunit tests/Chatbot/ --no-coverage

# 5. Debug d'une classification (serveur Symfony + embedding server lancés)
#   POST /chatbot/debug  {"message": "Quel film à 14h ?"}
#   → Retourne : classification_method (semantic|regex_fallback), top3_intents, scores détaillés
```

### Chatbot — Tester la brique `search_projection` (intent + SQL)

```bash
# 1. Recalcule des centroids après modif des exemples d'intents
python bin/chatbot/compute_centroids.py

# 2. Vérifier la détection regex/sémantique sur les tests ciblés
php bin/phpunit tests/Chatbot/IntentDetectorTest.php --no-coverage
php bin/phpunit tests/Chatbot/AdvancedIntentDetectorTest.php --no-coverage
php bin/phpunit tests/Chatbot/IntentDetectorFallbackTest.php --no-coverage

# 3. Vérifier la cohérence du fichier d'exemples
php bin/phpunit tests/Chatbot/IntentExamplesValidationTest.php --no-coverage

# 4. (Optionnel) Debug HTTP complet sur un cas search_projection
# POST /chatbot/debug  {"message": "Quels films passent dans la salle Debussy a 18h ?"}
```

## Roles & Security

Role hierarchy in `config/packages/security.yaml`:
- `ROLE_USER` → `ROLE_VIP` → `ROLE_HEBERGEUR`
- `ROLE_STAFF` → `ROLE_STAFF_VIP` / `ROLE_STAFF_HEBERGEUR` → `ROLE_ADMIN`

Auth uses `login` field (not email). Access control is split between `security.yaml` rules and `#[IsGranted]` in controllers. Use Voters for entity-level auth (see `HebergementVoter`).

**Test accounts** (fixtures): `staff.vip`/`staff.vip`, `staff.hebergeur`/`staff.hebergeur`, `brad.pitt`/`brad.pitt`.

## Conventions

- **i18n**: All user-facing strings go through translation files (`translations/messages.{locale}.yaml`). 5 locales: fr, en, de, es, it. `LocaleListener` handles locale switching.
- **Forms**: One `*Type.php` per entity in `src/Form/`. Controllers use standard `handleRequest` + flash messages pattern.
- **Routing**: Attribute-based (`#[Route]`). Route names follow `app_{entity}_{action}` (e.g. `app_projection_index`).
- **Fixtures**: Single `AppFixtures.php` using FakerPHP. Festival dates: 2026-05-12 to 2026-05-23.
- **Frontend**: Symfony AssetMapper + Stimulus controllers (`assets/controllers/`), SCSS via `symfonycasts/sass-bundle`. No Webpack/Encore.
- **Photos**: Uploaded to `public/uploads/photos/` via `PhotoUploader` service (bound parameter `$photosDirectory`).

## Testing

- `tests/Chatbot/` — Unit tests for intent detection, parameter extraction, similarity, NLP.
- `tests/Controller/` — Functional tests (BrowserKit) for access control, CRUD flows, filtering.
- PHPUnit 11 with `failOnDeprecation`, `failOnNotice`, `failOnWarning` enabled. Test env uses `_test` DB suffix.

## Static Analysis

- **PHPStan**: `vendor/bin/phpstan analyse` (baseline in `phpstan-baseline.neon`)
- **PHP-CS-Fixer**: `vendor/bin/php-cs-fixer fix`
- **Deptrac**: `vendor/bin/deptrac` — enforces layer dependency rules
- **Rector**: Symfony 7.4 + Doctrine code quality sets

