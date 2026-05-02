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

---

## Étape 7 — INCIDENT PRODUCTION : Rector casse le lancement de partie BGA ⚠️

**Date** : 2026-04-26 14:30 CEST

**Contexte** : après application des auto-fixes (commits `6f4dfe2` CS-Fixer + `fbd9ad1` Rector), déploiement sur BGA Studio. **Le lancement d'une partie échoue silencieusement.** L'audit local restait `[OK] No errors` — la régression n'a été visible qu'en production.

### Cause racine

Deux changements de Rector dans `Game.php`, tous deux issus de l'interaction entre le set `deadCode` et les **stubs framework à corps vide**.

#### 1. `parent::__construct()` SUPPRIMÉ

**Diff fautif** (`fbd9ad1`) :

```diff
 public function __construct()
 {
-    parent::__construct();
     $this->cards = $this->deckFactory->createDeck('duelly_card');
     $this->cards->autoreshuffle = true;
 }
```

**Règle responsable** : `Rector\DeadCode\Rector\ClassMethod\RemoveParentDelegatingConstructorRector`.

**Mécanisme** : Rector lit le stub PHPStan `stubs/bga-framework.stub.php` qui déclare :

```php
abstract class Table {
    public function __construct() {}  // ← corps vide
}
```

et conclut que `parent::__construct()` est un appel délégant à une méthode vide → suppression "morte". **En production**, le vrai `Bga\GameFramework\Table::__construct()` fait l'init du framework (`$bga`, `$gamestate`, `deckFactory`, etc.). Sans cet appel, **toutes ces propriétés restent non initialisées** et le moindre `$this->bga->...` crashe au runtime.

**Symptôme** : pas d'erreur explicite côté logs — l'init plante avant le rendu, Studio affiche un état vide ou un timeout.

#### 2. `public $bga;` et `public $gamestate;` AJOUTÉS

**Diff fautif** :

```diff
 class Game extends Table
 {
+    public $bga;
+    public $gamestate;
     public const GRID_ROWS = 7;
```

**Mécanisme** : ces propriétés sont **injectées par le framework** sur la classe parente `Table`. Les déclarer dans la classe enfant **shadow** l'injection : PHP initialise `$bga` à `null` au moment de la construction d'instance, et selon la stratégie d'injection du framework (assignation directe vs reflection sur la classe déclarante), l'injection peut être perdue.

**Pourquoi Rector les a ajoutées** : indirectement déclenché par le code-quality / dead-code set qui "résout" les accès `$this->bga` non typés dans la classe — il introduit une déclaration locale plutôt que de remonter la chaîne d'héritage. Le stub déclare `protected $bga;` sur Table, mais Rector préfère localiser quand le typage parent est `mixed`.

### Remédiation appliquée (commit `7d65868`)

Dans `modules/php/Game.php` :
- ✅ Restauré `parent::__construct();` en première ligne du constructeur.
- ✅ Supprimé `public $bga;` et `public $gamestate;`.

Dans `rector.php` :
- ✅ Ajouté au `withSkip()` :
  - `RemoveParentDelegatingConstructorRector::class`
  - `RemoveParentCallWithoutParentRector::class`

```php
->withSkip([
    __DIR__ . '/bga_initial_code_template',
    __DIR__ . '/stubs',

    // BGA framework safety: stubs have empty constructor bodies, so Rector
    // would otherwise eat parent::__construct() calls and break framework init.
    RemoveParentDelegatingConstructorRector::class,
    RemoveParentCallWithoutParentRector::class,
])
```

Dans `phpstan-baseline.neon` :
- ✅ Régénéré (394 erreurs framework figées, comme à l'initial).

Vérifications : `make check` ✅, `make audit` ✅, dry-run ne touche plus à `Game.php` côté Rector.

### 🚨 Ce qu'il faut anticiper sur les autres jeux BGA

**Avant tout `make fix` sur un projet BGA**, vérifier au minimum :

1. **Rector touche-t-il `parent::__construct()` ?** Lancer `make fix-dry`, lire le diff Rector ligne par ligne, **rejeter toute suppression de `parent::method()`** dans les classes qui étendent `Bga\GameFramework\Table` ou `Bga\GameFramework\States\GameState`. Avec les skips ajoutés à `rector.php`, ce risque est neutralisé.

2. **Rector ajoute-t-il des propriétés `public $X;` non typées ?** En particulier `$bga`, `$gamestate`, `$cards`, ou toute autre propriété **injectée par le framework**. **Toute déclaration ajoutée sur ces propriétés est un drapeau rouge.**

3. **Les stubs (`stubs/bga-framework.stub.php`) doivent rester *informatifs* sur la signature, mais Rector les lit comme la vérité opérationnelle.** Toute méthode framework dont le corps est vide dans le stub est candidate à être traitée comme dead-code par Rector. Workaround possible (à explorer) : ajouter dans les stubs un commentaire ou une instruction triviale qui empêche Rector de juger les corps "vides". Plus robuste : **garder les rules `RemoveParentDelegatingConstructorRector` et `RemoveParentCallWithoutParentRector` dans le `withSkip()` de tous les projets BGA**.

4. **L'audit local ne détecte pas ce type de régression.** PHPStan + PHPMD sont muets sur la suppression de `parent::__construct()` (le code reste syntaxiquement et sémantiquement valide). **Il n'y a pas de test runtime** dans la boucle locale → le seul filet est la lecture du diff `make fix-dry`.

5. **Workflow recommandé pour les autres projets BGA** :
   - Ne **JAMAIS** lancer `make fix` directement sur un projet en prod sans dry-run préalable.
   - Toujours : `make fix-dry` → relecture humaine du diff → `make fix` → `make check` → deploy → **vérification du lancement de partie sur Studio**.
   - Tenir à jour la liste de skips dans `rector.php` (la pousser dans le template du skill BGA).

6. **gameinfos.inc.php** : CS-Fixer y ajoute `declare(strict_types=1)` (règle `declare_strict_types`). Sur Duelly ça n'a pas posé problème (le fichier ne fait que déclarer `$gameinfos = [...]`), mais c'est à surveiller : **un fichier de config inclus par BGA pourrait casser** si quelque chose dans le loader BGA ne tolère pas `strict_types`. À noter pour les autres jeux.

### Mises à jour propagées au skill BGA

À faire (next session) dans `/Users/raph/Work/claude-code-bga/skills/board-game-arena/references/php-code-quality.md` :
- 🔄 Ajouter les deux skips à la section template `rector.php`.
- 🔄 Ajouter une section **⚠️ Known incidents** documentant le piège `parent::__construct()` + propriétés framework shadowées.
- 🔄 Ajouter dans le workflow recommandé une étape **« vérification runtime sur Studio »** explicite, à exécuter après chaque `make fix` ou `make audit` qui touche au code.

**Leçon générale** : un audit qualité statique est **excellent à signaler les opportunités d'amélioration**, mais **dangereux en auto-apply** sur un framework dont les stubs sont incomplets. Le piège n'est pas l'outil, c'est l'asymétrie entre la connaissance de Rector (stubs locaux) et la réalité d'exécution (framework distant). Sur du code BGA, la règle d'or : **tout `make fix` qui touche `Game.php` ou les classes de State doit faire l'objet d'une revue manuelle ligne par ligne avant commit**.

---

## Étape 8 — Phase A : tuning pour un signal sans bruit

**Date** : 2026-05-02

**Contexte** : reprise sur la branche après la session initiale. Objectif clarifié avec l'auteur : faire de `make audit` un **vrai outil de revue de PR**, à lancer après qu'une feature soit fonctionnelle. Pour cela, chaque finding remonté doit être **actionnable** — sinon l'outil devient du bruit qu'on apprend à ignorer.

**État au démarrage** : merge `bloqueurs` apporté dans la branche (règle des bloqueurs [H4] + nouvelle méthode `Game::placeVolant()` centralisant l'INSERT volant). Audit montre 18 findings PHPMD dont ~10 sont des faux positifs structurels.

**Actions** :

1. **`phpmd.xml`** : exclusion de `UnusedFormalParameter` du ruleset `unusedcode`. Toutes les occurrences (8 sur 18) sont des **callbacks framework imposés** :
   - `actX($playerId, ...)` sur les `#[PossibleAction]` (paramètre injecté par le framework)
   - `zombie($activePlayerId)` sur les classes State
   - `upgradeTableDb($from_version)` sur `Table`
   - `setupNewGame($players, $options)` (`$options` toujours `[]` dans l'API actuelle)
   On ne peut rien y changer sans casser le contrat — c'est du bruit définitif.

2. **`Game::refillRiver()`** : annotation `@SuppressWarnings("PHPMD.CountInLoopExpression")` avec docblock expliquant que `count($this->getRiverCards())` doit être réévalué à chaque tour parce que `pickCardForLocation('deck', 'river')` mute la location 'river'. La règle PHPMD est correcte sur le principe (on évite `count()` dans une boucle), mais factuellement fausse ici (le count est dynamique). C'est exactement le cas-limite qui justifie une annotation localisée plutôt qu'une exclusion globale.

**Résultat** : 18 → **8 findings PHPMD**, tous des vraies opportunités de complexité :

| Lieu | Finding | Plan de remédiation |
|---|---|---|
| `Game.php:11` | `ExcessiveClassComplexity` 105 | Inhérent au pattern BGA, `Game.php` est central par construction |
| `Game::setupNewGame()` | CC=10 | Extraire `placeInitialBlockers()` + `chooseStartingPlayer()` |
| `Game::hasWinningAlignment()` | CC=35 / NPath=1.6M / 117 lignes | Extraction de helpers `hasLine()` + `hasRectangle()` (pattern très régulier) |
| `States/MoveBlocker::actMoveBlocker()` | CC=10 | Borderline, à voir |
| `States/PlaceVolant::actPlaceVolant()` | CC=14 / NPath=640 | Split du branchement piocher/coller/normal |

**Décisions** :
- Annotation localisée (option 2) plutôt qu'exclusion globale de `CountInLoopExpression` : la règle est utile en général, on ne la désactive pas pour un seul cas justifié. Le `@SuppressWarnings` documente la décision dans le code, là où elle s'applique.
- `ExcessiveClassComplexity` sur `Game` n'est **pas** corrigeable sans casser le pattern BGA (la classe `Game` est l'ancre du framework, elle agrège les responsabilités). On choisit de le laisser tel quel comme finding "de fond" non-actionable, plutôt que de relever le seuil ou exclure la règle.

**État après** :
- `make audit` produit une sortie de **8 lignes**, toutes lisibles en un scroll, toutes actionables ou justifiées comme structurelles.
- L'outil est désormais utilisable comme étape de revue de PR : si après une feature, l'audit signale autre chose que ces 8 findings de fond, c'est un signal réel à traiter.

**Hors scope (étape 9, branche dédiée)** : remédiation effective des 4 opportunités complexité actionables. Sera faite sur une branche séparée pour pouvoir être testée indépendamment via les tests auteurs prévus cette semaine + l'outil de snapshot/replay BGA Studio.

---

## Étape 9 — Phase B : remédiation des opportunités de complexité

**Date** : 2026-05-02 (même jour)

**Branche** : `quality/refactor-complexity` (off `code_quality`). PR séparée pour tester indépendamment des changements de tooling de la Phase A.

**Contexte** : à la sortie de la Phase A, l'audit signale **8 findings** dont 4 actionables (CC élevé, NPath élevé, méthode trop longue) et 4 structurels (`ExcessiveClassComplexity` sur `Game`). Objectif : faire tomber les 4 actionables sans changer le comportement observable.

### 9.1 — `Game::hasWinningAlignment()` (CC=35 → 2)

Six boucles imbriquées quasi-identiques (4 directions de lignes-de-5 + 2 rectangles 6 volants), toutes suivant le même squelette : itérer sur les positions de départ, parcourir la forme cible, retourner `true` si toutes les positions appartiennent au set du joueur.

**Extraction de 5 helpers privés** :
- `buildVolantPositionSet(color)` — la requête SQL + construction du set O(1).
- `fitsLine(r, c, dr, dc, len)` — bornes (la ligne reste dans la grille).
- `hasLine(set, r, c, dr, dc, len)` — toutes les positions de la ligne sont présentes.
- `hasRectangle(set, r, c, h, w)` — toutes les positions du rectangle sont présentes.
- `hasAnyLineOfFive` / `hasAnyWinningRectangle` — les deux scans top-level.

`hasWinningAlignment` passe de **117 lignes / CC=35 / NPath=1.6M** à **8 lignes / CC=2**. Disparaît complètement des findings PHPMD. Comportement identique bit-pour-bit (même ordre de scan, même short-circuit sur première occurrence).

**Surprise mineure** : Rector a proposé `ReturnBinaryOrToEarlyReturnRector` après extraction (transformer `return A || B` en early-return). Appliqué pour cohérence avec le ruleset `earlyReturn` déjà actif sur le projet.

### 9.2 — `Game::setupNewGame()` (CC=10 → ~5)

Le constructeur de partie faisait 7 choses en 90+ lignes. Deux extractions naturelles :

- **`placeInitialBlockers()`** — pure code motion, le foreach d'INSERT des 3 bloqueurs initiaux.
- **`chooseStartingPlayer(?string)`** — fusion du double `foreach` original (premier passage cherche le joueur de la couleur de la première carte ; second passage en cas d'échec, fallback sur rouge) en un seul `foreach` ciblant `$firstCardColor ?? COLOR_RED`. **Comportement identique** : en Duelly, `$firstCardColor` n'est `null` que pour les cartes black, et il y a toujours un joueur rouge — donc la branche `null` du `??` correspond exactement au fallback du code original.

**Surprise** : la signature `: int` (pas `?int`) impose une fin de fonction explicite. J'ajoute un `throw new RuntimeException` défensif à la fin (branche en pratique inatteignable, mais nécessaire pour le typage strict). Rector propose immédiatement `use RuntimeException;` au lieu du FQN inline — appliqué.

### 9.3 — `States/PlaceVolant::actPlaceVolant()` (CC=14, NPath=640 → CC≈3)

Quatre préoccupations interleavées dans une seule méthode : résolution de couleur (cartes black), validation de position (bornes + libre), placement+notification, routage vers le prochain état (MoveBlocker / PiocherExtra / NextPlayer).

**Trois helpers privés** :
- `resolveVolantColor(?string $cardColor, string $chosenColor)` — la branche carte black.
- `assertValidPlacement(int, int)` — bornes + position libre (sera ré-extrait à l'étape 9.4 vers `Game`).
- `routeAfterPlacement(string, int, bool)` — la machine d'état post-placement.

`actPlaceVolant` devient une séquence linéaire de 8 lignes. CC s'effondre.

### 9.4 — `States/MoveBlocker::actMoveBlocker()` (CC=10 → 5) + DRY position validation

Découverte en travaillant sur cette méthode : la même validation `bounds + free` était maintenant dupliquée entre `PlaceVolant::assertValidPlacement` (extrait en 9.3) et l'inline de `MoveBlocker`. C'est exactement le signal qu'un audit de qualité doit produire — on remonte la duplication au moment où on l'observe, pas plus tard.

**Trois mouvements coordonnés** :
1. `Game::assertPositionInBoundsAndFree(int, int): void` (public) — la validation centralisée.
2. `PlaceVolant` : suppression de son `assertValidPlacement` privé, délégation à `Game::assert...`.
3. `MoveBlocker::findBlocker(int): array` (privé) — wraps le foreach + validation, throw `UserException` sur miss.

**Surprise typing** : PHPStan se plaint au premier passage (`findBlocker should return array<string, mixed> but returns mixed`). Cause : `Game::getAvailableBlockers(): array` n'avait pas de docblock `@return list<array<string, mixed>>`, donc PHPStan voyait juste `array` (donc `mixed` à l'iteration). Ajout du docblock → erreur résolue. **Bonne illustration du fait que PHPStan force à propager l'information de type sur les méthodes publiques** — ce qui finit par bénéficier à tous les sites d'appel.

**Surprise PHPMD** : `MissingImport` sur `\Bga\GameFramework\UserException` inline dans `Game.php`. Ajout du `use Bga\GameFramework\UserException;` qui manquait au top de `Game.php`. Rappelée par PHPMD, pas par PHPStan — chaque outil capture son angle.

### Bilan Phase B

| Métrique | Début Phase A | Fin Phase A | Fin Phase B |
|---|---|---|---|
| Findings PHPMD | 18 | 8 | **1** (structurel) |
| `hasWinningAlignment` CC | 35 | 35 | 2 |
| `setupNewGame` CC | 10 | 10 | ~5 |
| `actPlaceVolant` CC | 14 | 14 | ~3 |
| `actMoveBlocker` CC | 10 | 10 | 5 |
| `Game` class complexity | 105 | 96 | 102 |
| PHPStan errors (au-delà baseline) | 0 | 0 | 0 |
| Lignes nettes ajoutées | — | — | +146 / -167 |

`Game` class complexity remonte légèrement (96 → 102) parce que les helpers extraits restent dans la classe. C'est attendu — la classe `Game` est l'ancre du framework BGA, on ne peut pas la décomposer sans casser le pattern. Le finding `ExcessiveClassComplexity` reste donc, mais documenté comme **structurel et non-actionable**.

**Verdict** : 4 commits indépendants (un par méthode refactorée), chacun avec un message expliquant la transformation et un disclaimer `⚠️ Untested at runtime` listant les scénarios à tester sur Studio. La PR `quality/refactor-complexity` peut être mergée séparément après validation manuelle des refactos via les tests auteurs + outil de snapshot/replay Studio.

**Décision durable** : la séparation Phase A (tooling) / Phase B (refacto métier) est validée comme pattern. La Phase A produit une PR "version qui marche" mergeable rapidement sur main ; la Phase B produit une PR séparée à valider plus prudemment. C'est exactement ce qu'on attend d'un outil d'audit utilisé en revue de PR : il signale les opportunités, mais leur traitement reste manuel et progressif.

