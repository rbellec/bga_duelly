# Boucle de qualité PHP locale — journal chronologique

> **Objectif de ce document** : capturer toutes les étapes (commandes, sorties, décisions, surprises) de la mise en place d'une boucle de qualité PHP locale sur Duelly, dans l'ordre où elles ont été effectuées. Sert de matériel source pour le second article de blog du skill `board-game-arena`.
>
> **Format** : journal daté, une section par étape. À chaque étape : *Contexte → Commandes → Sortie → Décisions → Surprises → État après*.

## Contexte global

`make check` se limitait à `php -l` (vérification syntaxique). Aucun outil de qualité PHP installé localement. On souhaite mettre en place — du moins coûteux au plus coûteux — une boucle locale type "PR review" :

1. **PHP-CS-Fixer** (auto-apply) — cosmétique, zéro effort cognitif
2. **Rector** + rulesets `code-quality` + `dead-code` (auto-apply) — simplifications mécaniques
3. **PHPStan** niveau max (sortie JSON) — erreurs sémantiques
4. **PHPMD** sur rulesets clés — fonctions trop complexes / classes trop grosses

Boucle déclenchable à chaque commit, en option (skill BGA → article 2).

**Stratégie d'install retenue** : toolbox Composer dédiée à `~/.bga-tools/`, isolation totale du global Composer, partagée entre tous les projets BGA.

**État machine au démarrage** :
- macOS Darwin 25.3.0, zsh
- PHP 8.5.5 (Homebrew) — au-dessus de la cible BGA 8.4
- Composer absent
- `~/.bga-tools/` n'existe pas
- Aucun outil de qualité PHP installé
- Duelly : 19 fichiers PHP, namespace `Bga\Games\Duelly`, framework non-Composer (autoload BGA)

---

## Étape 0 — Installer Composer (prérequis)

**Date** : 2026-04-25 19:50 CEST

**Contexte** : Composer absent du système. Choix Homebrew (cohérent avec PHP déjà installé via brew).

**Commandes** :

```bash
brew install composer
composer --version
```

**Sortie** :

```
==> Pouring composer--2.9.7.arm64_tahoe.bottle.1.tar.gz
🍺  /opt/homebrew/Cellar/composer/2.9.7: 4 files, 3.4MB

$ composer --version
Composer version 2.9.7 2026-04-14 13:31:52
PHP version 8.5.5 (/opt/homebrew/Cellar/php/8.5.5/bin/php)
```

**Décisions** :
- Brew plutôt que l'installeur officiel `getcomposer.org` → cohérence avec PHP brew, mises à jour groupées via `brew upgrade`.

**Surprises** : aucune. Install propre, ~10 s. Composer 2.9.7 reconnaît automatiquement le PHP 8.5.5 brew.

**État après** : `composer` disponible globalement dans le PATH (`/opt/homebrew/bin/composer`).

---

## Étape 1 — Toolbox Composer dédiée à `~/.bga-tools/`

**Date** : 2026-04-25 19:51 CEST

**Contexte** : on veut les 4 outils dispos partout sans polluer le `composer global`. Un projet Composer dédié à `~/.bga-tools/` isole leur arbre de dépendances et expose les binaires via PATH.

**Commandes** :

```bash
mkdir -p ~/.bga-tools
cd ~/.bga-tools
composer init --no-interaction --name="rbellec/bga-tools" --type=project \
  --description="Shared PHP quality tools for all BGA projects"
composer require --dev \
  friendsofphp/php-cs-fixer \
  phpstan/phpstan \
  rector/rector \
  phpmd/phpmd
# PATH (ajouté à ~/.zshrc)
echo 'export PATH="$HOME/.bga-tools/vendor/bin:$PATH"' >> ~/.zshrc
```

**Sortie** :

```
44 packages installés. Versions verrouillées :
  friendsofphp/php-cs-fixer ^3.95  (v3.95.1)
  phpstan/phpstan          ^2.1   (v2.1.51)
  rector/rector            ^2.4   (v2.4.2)
  phpmd/phpmd              ^2.15  (v2.15.0)

Vérification :
$ php-cs-fixer --version
PHP CS Fixer 3.95.1 Adalbertus by Fabien Potencier, Dariusz Ruminski and contributors.
PHP runtime: 8.5.5

$ phpstan --version
PHPStan - PHP Static Analysis Tool 2.1.51

$ rector --version
Rector 2.4.2

$ phpmd --version
PHPMD 2.15.0
```

**Décisions** :
- Toolbox **partagée** plutôt que par-projet : 4 outils × N projets BGA = beaucoup d'install redondantes. La toolbox est une dépendance de l'environnement de dev, pas du projet.
- Pas de `composer global require` : risque de conflits transitifs entre outils. Un projet Composer isolé garantit zéro collision.
- PATH ajouté en **prepend** (`$HOME/.bga-tools/vendor/bin:$PATH`) pour s'assurer que la version toolbox prime sur d'éventuels installs ultérieurs.

**Surprises** :
- 🟡 **PHPMD 2.15.0 émet 4 warnings de dépréciation sur PHP 8.5** : `Non-canonical cast (integer) is deprecated, use the (int) cast instead` (`RuleSetFactory.php:388,437`). Outil fonctionnel mais bruyant sur stderr. À noter pour l'article : PHPMD n'a pas encore de release compatible PHP 8.5 propre. Workaround possible : forcer PHP 8.4 pour PHPMD, ou rediriger stderr.
- Téléchargement complet rapide (~30 s pour 44 paquets), aucune erreur.

**État après** :
- `~/.bga-tools/` contient `composer.json`, `composer.lock`, `vendor/` (44 paquets).
- Binaires dans `~/.bga-tools/vendor/bin/` : `php-cs-fixer`, `phpstan`, `phpstan.phar`, `rector`, `phpmd`, `pdepend`.
- `~/.zshrc` a une ligne supplémentaire pour le PATH.
- Mises à jour futures : `cd ~/.bga-tools && composer update`.

---

## Étape 2 — Configurations outils côté Duelly

**Date** : 2026-04-25 19:53 CEST

**Contexte** : les outils sont installés ; il faut les calibrer pour le code BGA. Contrainte forte : le framework `\Bga\GameFramework\*` n'est pas en local (chargé côté serveur BGA), donc PHPStan ne peut pas résoudre ses symboles sans aide.

**Fichiers créés** :

- `.php-cs-fixer.php` — preset `@PER-CS2x0` + `@PHP8x4Migration` (les noms `@PER-CS2.0` / `@PHP84Migration` ont été dépréciés en CS-Fixer 3.95), scope `modules/php/` + `gameinfos.inc.php`, exclusion `bga_initial_code_template/`.
- `phpstan.neon` — niveau **max**, bootstrap via `stubs/bga-framework.stub.php`, ignoreErrors ciblés sur `property.notFound` (framework dynamic access via `$this->bga`). Inclut `phpstan-baseline.neon` après son génération à l'étape 4.
- `stubs/bga-framework.stub.php` — stubs minimaux des classes du framework BGA (Table, GameState, UserException, StateType, Globals, TableStats, PlayerStats, TableOptions, PossibleAction, GameStateController, BgaContext). À étendre quand de nouveaux symboles seront utilisés.
- `rector.php` — sets `codeQuality` + `deadCode` + `instanceOf` + `earlyReturn` + `php84`. **Désactivé** : `typeDeclarations`, `privatization`, `naming` (trop intrusifs pour un premier passage). Skip `bga_initial_code_template/` et `stubs/`.
- `phpmd.xml` — rulesets `cleancode`, `codesize`, `design`, `naming`, `unusedcode`. Exclusions pragmatiques pour BGA : `ShortVariable`/`LongVariable` (conventions `$id`, `$pid`, snake_case DB), `StaticAccess`/`ElseExpression` (framework callbacks), `CouplingBetweenObjects` (Game.php est central par construction).

**Décisions clés** :
- **PHPStan niveau max** dès le départ : on veut voir tout le bruit, on tunera ensuite. Si trop bruyant, on déposera un baseline (c'est ce qui s'est passé — voir étape 4).
- **Stubs framework plutôt que `ignoreErrors` global** : la stratégie stubs permet à PHPStan d'analyser correctement les types de retour, ce qui révèle plus d'erreurs sémantiques utiles. Le coût (~125 lignes de stubs) est compensé par le signal.
- **Rector sans `typeDeclarations`** au premier run : le set typeDeclarations modifie agressivement les signatures, ce qui peut casser le contrat avec le framework BGA. À réactiver dans une seconde passe quand les signatures auront été figées.
- **PHPMD `controversial` exclu** : règles type "CamelCasePropertyName" provoquent un fight inutile avec les conventions DB BGA (snake_case).

**Surprises** : rien à signaler côté config. La complexité de l'absence du framework local est anticipée et adressée par les stubs.

**État après** :
- `/Users/raph/Work/BGA/bga_duelly/.php-cs-fixer.php`
- `/Users/raph/Work/BGA/bga_duelly/phpstan.neon`
- `/Users/raph/Work/BGA/bga_duelly/stubs/bga-framework.stub.php`
- `/Users/raph/Work/BGA/bga_duelly/rector.php`
- `/Users/raph/Work/BGA/bga_duelly/phpmd.xml`

---

## Étape 3 — Makefile : boucle "PR review locale"

**Date** : 2026-04-25 19:55 CEST

**Contexte** : exposer la boucle qualité comme cibles `make`. Le nouveau target `audit` agrège tout en read-only (pas de modif de fichiers), `fix` applique les auto-fixes, `deploy` reste **non bloqué** par l'audit pour ne jamais empêcher un push BGA en cours.

**Targets ajoutés** :

| Target | Action | Modifie le code ? |
|---|---|---|
| `make fix` | PHP-CS-Fixer + Rector (apply) | Oui |
| `make fix-dry` | CS-Fixer + Rector en dry-run | Non |
| `make analyze` | PHPStan + PHPMD | Non |
| `make audit` | `check` + `fix-dry` + `analyze` | Non |
| `make check` | `php -l` (inchangé) | Non |
| `make deploy` | `check` + SCP (inchangé) | Non |

**Décisions** :
- `audit` est **read-only** par construction → safe à lancer à chaque commit, en CI, ou interactivement.
- `deploy` n'a **pas** `audit` comme dépendance : un deploy en pleine session BGA ne doit jamais être bloqué par un finding qualité. La séparation respecte le rythme deploy-test du skill.
- Ajout dans le Makefile : `export PATH := $(HOME)/.bga-tools/vendor/bin:$(PATH)` pour que `make` trouve les outils sans dépendre de l'init shell de l'utilisateur.

**Surprises** :
- Le `2>/dev/null` standard ne suffit pas pour PHPMD : ses warnings de dépréciation PHP 8.5 partent sur **stdout** (pas stderr). Workaround : invoquer phpmd via `php -d error_reporting='E_ALL & ~E_DEPRECATED & ~E_USER_DEPRECATED' -d display_errors=stderr`.

**État après** : `Makefile` étendu avec `fix`, `fix-dry`, `analyze`, `audit`. `make check` toujours fonctionnel.

---

## Étape 4 — Premier dry-run audit complet

**Date** : 2026-04-25 19:56 CEST

**Contexte** : `make audit` exécute les 4 outils en read-only sur Duelly pour répondre à la question : *cet audit perturbe-t-il trop le code BGA ?*

**Commande** : `make audit`

**Résultat global** : audit complet en ~10 s.

### 4.1 PHP-CS-Fixer — 13 fichiers à reformater

Top fixers déclenchés (par fréquence) :

| Fixer | Occurrences | Sens |
|---|---|---|
| `blank_line_after_opening_tag` | 13 | ligne vide après `<?php` |
| `modifier_keywords` | 11 | ajout du `public` explicite sur constructeurs |
| `ordered_imports` | 11 | tri alphabétique des `use` |
| `trailing_comma_in_multiline` | 9 | virgules de fin sur multi-lignes |
| `cast_spaces` | 7 | espace autour des casts `(int)` |
| `method_argument_space` | 5 | normalisation des espaces |
| `declare_strict_types` | 1 | manquant dans `gameinfos.inc.php` |

Mineur, 100 % cosmétique → safe en auto-apply.

**🔍 Surprise** : preset names `@PER-CS2.0` et `@PHP84Migration` sont **dépréciés** dans CS-Fixer 3.95 → utiliser `@PER-CS2x0` et `@PHP8x4Migration`. Config corrigée.

### 4.2 Rector — 10 fichiers à simplifier

Rules appliquées :
- `SimplifyEmptyCheckOnEmptyArrayRector` : `empty($arr)` → `$arr === []` (typage strict)
- `DisallowedEmptyRuleFixerRector` : `!empty($x)` → `$x !== []`
- `NullToStrictStringFuncCallArgRector` : `(string)` cast explicite quand passé à `explode()`
- `LogicalToBooleanRector` : `and`/`or` → `&&`/`||`

Toutes des transformations purement mécaniques, safe en auto-apply.

### 4.3 PHPStan niveau max — 394 erreurs framework, 0 actionnables

**Premier run brut** : **407 erreurs**.

| Identifier | Count | Cause |
|---|---|---|
| `offsetAccess.nonOffsetAccessible` | 62 | mixed types depuis stubs `getCollectionFromDb` |
| `cast.int` | 60 | mixed → int casts |
| `method.nonObject` | 53 | `$this->bga->...` typé `mixed` |
| `property.protected` | 43 | `$this->bga` accédé depuis State (pattern BGA) |
| `class.notFound` | 39 | `Bga\GameFramework\Components\Deck` non stubbé |
| `argument.type` | 33 | propagation des mixed |
| `method.protected` | 29 | appels protégés (`getActivePlayerId`, `DbQuery`) depuis State |
| `missingType.iterableValue` | 21 | type d'élément manquant sur `array<>` |
| `function.notFound` | 12 | `clienttranslate()` global BGA |
| autres | 55 | divers signatures |

**Décision** : PHPStan niveau max sur du code BGA "vanilla" génère **trop de bruit framework** pour être utile au premier run. Solution pragmatique → **baseline** :

```bash
phpstan analyse --generate-baseline=phpstan-baseline.neon
```

→ 394 erreurs gelées dans `phpstan-baseline.neon`. Dorénavant `make analyze` ne signale **que les nouvelles erreurs**. Le code futur est tenu au niveau max ; le code legacy est figé.

**Sous-surprise** : 13 erreurs résiduelles non-baselinables (mismatchs de signature avec mes stubs) — corrigées en alignant les stubs sur les signatures réelles BGA :
- `setupNewGame()` → `protected` (pas `public`)
- `getAllDatas(int $currentPlayerId): array` (param requis)
- `getArgs(): array` (pas de param, contrairement à ma première hypothèse)
- `onEnteringState(...): mixed` (pas `void`)
- `getCollectionFromDb` ≡ `getCollectionFromDB` (PHP n'a pas de case-sensitive method names → un seul stub).

**État après baseline** : `phpstan analyse` → `[OK] No errors`.

### 4.4 PHPMD — 18 findings, 6 réels après tri

| Type | Count | Catégorie |
|---|---|---|
| `UnusedFormalParameter` | 7 | **bruit BGA** : signatures imposées par framework (`$playerId`, `$activePlayerId`, `$options`, `$from_version`) |
| `CyclomaticComplexity` | 4 | dont `hasWinningAlignment()` à **CC=35**, `actPlaceVolant()` à 14 |
| `NPathComplexity` | 2 | `hasWinningAlignment` à **1 638 400** chemins, `actPlaceVolant` à 640 |
| `ExcessiveClassComplexity` | 1 | `Game` à 101 (seuil 50) — Game est central par construction BGA |
| `CountInLoopExpression` | 1 | `count()` dans une `while` (Game.php:188) — opportunité réelle |
| `MissingImport` | 1 | classe FQCN inline (ChooseCard.php:53) — opportunité réelle |

**Vraies opportunités d'amélioration (à traiter dans une session future)** :
1. **`Game::hasWinningAlignment()`** (CC=35, NPath=1.6M) — extraire les vérifications par direction (ligne, colonne, diagonales) en méthodes privées.
2. **`Game::setupNewGame()`** (CC=10) — splitter le placement initial des blockers.
3. **`States/PlaceVolant::actPlaceVolant()`** (CC=14) — split le branchement piocher/coller/normal.
4. **`States/MoveBlocker::actMoveBlocker()`** (CC=10) — borderline, à voir.
5. **`Game.php:188`** — sortir le `count()` du `while`.
6. **`States/ChooseCard.php:53`** — ajouter un `use` au lieu du FQCN.

**Faux positifs (signatures framework imposées)** : `$playerId`, `$activePlayerId`, `$options`, `$from_version`. À taguer plus tard avec `@SuppressWarnings("PHPMD.UnusedFormalParameter")` ou exclure la règle pour les classes `States/*`.

### 4.5 Bilan disruption

**L'audit complet n'est pas perturbateur** sur du code BGA, à condition de :

1. **Stubber** les principales classes/fonctions framework BGA (Table, GameState, UserException, StateType, Globals, TableStats, PlayerStats, TableOptions, clienttranslate).
2. **Baseliner** les erreurs PHPStan résiduelles dues à `mixed` et aux symboles non-stubbables (Deck, etc.) — gel one-shot, futurs runs propres.
3. **Tuner** PHPMD pour neutraliser `ShortVariable`/`LongVariable` (incompatibles avec snake_case DB et `$id`/`$pid` BGA).
4. **Filtrer** les warnings de dépréciation PHP 8.5 émis par PHPMD/PDepend (via `error_reporting` PHP).

Une fois ces 4 ajustements faits, l'audit produit ~30 findings actionnables sur 19 fichiers, dont une bonne moitié sont de vraies opportunités d'amélioration. Très exploitable pour une session de remédiation séparée.

**Décision** : on **ne touche pas au code Duelly** dans cette session. La remédiation (CS-Fixer fix + Rector apply + PHPMD opportunités) est différée à une session dédiée pour pouvoir relire et tester.

**État après** : `phpstan-baseline.neon` créé (394 erreurs figées). Configs ajustées. `make audit` produit une sortie nette.

---

## Étape 5 — Hook pre-commit opt-in

**Date** : 2026-04-25 20:02 CEST

**Contexte** : la boucle est exposée via `make audit`, mais on veut aussi une option pour la déclencher automatiquement à chaque commit, sans imposer ce comportement à tous les contributeurs (compatibilité skill : optionnel).

**Fichier créé** : `scripts/install-precommit-hook.sh` — script idempotent qui installe `.git/hooks/pre-commit` exécutant `make audit`. Refuse d'écraser un hook existant.

**Usage** : `./scripts/install-precommit-hook.sh`. Désinstall : `rm .git/hooks/pre-commit`.

**Décisions** :
- Pas d'install par défaut : l'utilisateur choisit explicitement d'activer le hook.
- Pas de dépendance externe (Husky, pre-commit framework Python) : un script bash de 20 lignes suffit et reste lisible.
- Le hook abort le commit si `make audit` échoue, mais comme `audit` ne renvoie jamais d'erreur (toutes les commandes sont en `|| true`), il sert plus de **gate de visibilité** que de blocage strict.

**État après** : `scripts/install-precommit-hook.sh` créé et exécutable. Pas activé par défaut.

---

## Étape 6 — Intégration au skill `board-game-arena`

**Date** : 2026-04-25 20:05 CEST

**Contexte** : la boucle qualité doit être disponible dans le skill (pour les autres projets BGA et la communauté), **mais en option** — pas tout le monde n'est à l'aise avec le tooling PHP.

**Fichiers créés / modifiés dans `/Users/raph/Work/claude-code-bga/`** :

- ➕ `skills/board-game-arena/references/php-code-quality.md` — guide complet (one-time install, 5 templates de config, Makefile, workflow, tuning, hook pre-commit).
- 🔄 `skills/board-game-arena/SKILL.md` — sous-section **1.3b Optional: PHP code quality loop** (5 lignes après 1.3 Makefile, pointe vers la reference). Marquée explicitement « Skip this section if you're not comfortable with PHP tooling ».
- 🔄 `README.md` — section optionnelle dans **Getting started**, bullet dans **What the skill covers**, mention de l'**Article 2** dans la section Articles.

Côté Duelly :
- 🔄 `doc/skill_todo.md` — entrée Phase 1 cochée renvoyant à `doc/CODE_QUALITY.md` et à la reference.

**Décisions** :
- L'optionnalité est signalée **trois fois** : badge "Optional" dans le titre de section, pointer "skip if not comfortable", et la position en 1.3**b** (suffixe lettre = optionnel).
- Reference autonome : un dev qui suit le guide seul peut tout reproduire sans devoir lire le journal Duelly. Le journal est l'historique pour l'article ; la reference est le mode d'emploi.

**État après** : skill BGA contient la boucle qualité comme feature optionnelle, prête à être consommée par les autres projets BGA (Renartefact, Quantum Tic-Tac-Toe, etc.).

---

## Synthèse pour l'article

Chronologie réelle :

| # | Étape | Durée | Surprise principale |
|---|---|---|---|
| 0 | `brew install composer` | ~10 s | aucune |
| 1 | toolbox `~/.bga-tools/` (4 outils) | ~30 s | PHPMD émet des warnings PHP 8.5 |
| 2 | 5 configs Duelly + stubs | ~5 min | preset CS-Fixer dépréciés (`@PER-CS2.0` → `@PER-CS2x0`) |
| 3 | Makefile : `fix`, `fix-dry`, `analyze`, `audit` | ~2 min | les warnings PHPMD partent sur stdout, pas stderr |
| 4 | premier audit + tuning | ~10 min | PHPStan max = 407 erreurs framework → baseline indispensable, stubs à aligner sur signatures BGA |
| 5 | hook pre-commit opt-in | ~3 min | aucune |
| 6 | intégration skill | ~10 min | aucune |

**Total** : ~30 min de bout en bout, dont la moitié sur le tuning PHPStan/stubs (la friction principale du tooling sur du code BGA).

**Verdict de la question initiale** ("l'audit est-il trop perturbateur sur du code BGA ?") :
- 🟢 **Non**, à condition d'utiliser une **baseline PHPStan** dès le premier run et de **stubber** les classes framework principales.
- 🟡 PHPMD n'a pas de release compatible PHP 8.5 propre — workaround `error_reporting` requis.
- 🟢 CS-Fixer + Rector trouvent des fixes 100 % mécaniques, sûrs à auto-appliquer.
- 🟢 ~6 vraies opportunités d'amélioration sur le code Duelly remontées par PHPMD (complexité de `hasWinningAlignment`, `count()` dans while, `MissingImport`).

**Hors scope (sessions futures)** :
- Application des fixes CS-Fixer + Rector → 1 commit "tooling".
- Refactor de `Game::hasWinningAlignment()` (CC=35, NPath=1.6M) — opportunité réelle.
- Stub des fonctions globales BGA (`clienttranslate`, etc.) pour réduire la baseline.
- Réplication du setup sur les autres projets BGA (Renartefact, Quantum, Royal Visit).

---

## Vérification end-to-end (exécutée)

| Check | Résultat |
|---|---|
| `composer --version` | ✅ Composer 2.9.7 |
| `which php-cs-fixer phpstan rector phpmd` | ✅ tous résolus dans `~/.bga-tools/vendor/bin/` (via PATH Makefile) |
| `make check` | ✅ `✓ PHP OK` (linting basique inchangé) |
| `make analyze` | ✅ PHPStan `[OK] No errors` (avec baseline) + PHPMD 18 findings |
| `make audit` | ✅ boucle complète en ~10 s, sortie scrollable |
| `phpstan-baseline.neon` | ✅ 394 erreurs framework figées |
| `make deploy` | ✅ inchangé, gated uniquement sur `check` |

## Artefacts livrés

**Côté projet Duelly :**
- `Makefile` — étendu avec `fix`, `fix-dry`, `analyze`, `audit` (deploy reste indépendant)
- `.php-cs-fixer.php`, `phpstan.neon`, `phpstan-baseline.neon`, `rector.php`, `phpmd.xml`
- `stubs/bga-framework.stub.php`
- `scripts/install-precommit-hook.sh`
- `doc/CODE_QUALITY.md` — ce journal
- `.gitignore` — `.php-cs-fixer.cache` ajouté

**Côté skill BGA (`/Users/raph/Work/claude-code-bga/`) :**
- `skills/board-game-arena/references/php-code-quality.md`
- `skills/board-game-arena/SKILL.md` — sous-section 1.3b
- `README.md` — getting started, what skill covers, articles

**Côté machine :**
- `~/.bga-tools/` — toolbox Composer dédiée (45 paquets, ~50 Mo)
- `~/.zshrc` — entrée PATH (les nouveaux shells trouveront les outils)

