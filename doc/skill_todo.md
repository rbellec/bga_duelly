# BGA Skill - Améliorations à faire

Liste des améliorations identifiées pour le skill `board-game-arena` au fil du développement de Duelly.

## Phase 1 - Setup

- [x] **Ne pas lire les fichiers privés** : ajouté dans les prérequis de SKILL.md.
- [x] **Ajouter une étape "Conversion des règles en .md"** : ajouté dans SKILL.md section 1.4.
- [x] **Ajouter une phase "Analyse des règles et clarification auteurs"** : créé `references/rules-clarification.md` et section 1.4 dans SKILL.md.
- [x] **Optional PHP code quality loop** : créé `references/php-code-quality.md`, sous-section 1.3b dans SKILL.md, mention dans README. Setup complet (toolbox `~/.bga-tools/`, 5 configs, Makefile targets, baseline PHPStan, hook pre-commit opt-in). Sera l'objet du second article. Journal d'implémentation : `doc/CODE_QUALITY.md`.

## Phase 2 - Implementation

- [x] **Commiter à chaque étape, pas en batch** : ajouté des "→ Commit now" explicites après chaque sous-étape dans SKILL.md (1.1, 1.3, 1.4). Section "Git Commits" renforcée.
- [x] **Ne pas sur-interpréter les règles dans RULES.md** : ajouté dans rules-clarification.md Step 1 + anti-patterns. RULES.md = fidèle au PDF, ASSUMPTIONS.md = interprétations.

## Phase 3 - Test Loop

(à compléter au fil du développement)

## Retours sur le processus

- [x] **Format AUTHOR_QUESTIONS.md prescrit dès le départ** : le format v2 (statuts/catégories) est maintenant dans rules-clarification.md Step 4. Ajouté en anti-pattern "Don't restructure the document format later". Fichier renommé QUESTIONS_AUTEURS.md → AUTHOR_QUESTIONS.md pour cohérence avec le skill.
- [x] **Simuler mentalement chaque mécanique** : ajouté dans rules-clarification.md Step 2 — "Simulate mentally" avec exemples concrets (victoire, mouvement, cartes).
