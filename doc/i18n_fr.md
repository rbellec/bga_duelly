# Duelly — Traductions FR

Document destiné au portail de traduction BGA Studio. Chaque chaîne source (anglais) est suivie de sa traduction française.

> **Important pour les traducteurs / l'auteur :**
> - Conserver les placeholders **tels quels** : `${player_name}`, `${you}`, `${color_label}`. Ne pas les traduire ni les déplacer en dehors d'un emplacement grammaticalement cohérent.
> - `${color_label}` sera remplacé par un mot lui-même traduit (`rouge` / `bleu`). En français, l'adjectif vient *après* le nom : `un volant ${color_label}` → « un volant rouge ».
> - `${you}` est remplacé par BGA selon que le message s'adresse au joueur actif ou non — laisser tel quel.

---

## 1. Termes du jeu (couleurs i18n)

| Source (EN) | Traduction (FR) |
|---|---|
| `red` | `rouge` |
| `blue` | `bleu` |

---

## 2. Notifications (journal de partie — PHP `clienttranslate`)

| Source (EN) | Traduction (FR) |
|---|---|
| `${player_name} draws a card` | `${player_name} pioche une carte` |
| `${player_name} plays a card` | `${player_name} joue une carte` |
| `${player_name} chooses a card to play` | `${player_name} choisit une carte à jouer` |
| `${player_name} places a ${color_label} volant` | `${player_name} place un volant ${color_label}` |
| `${player_name} sticks a ${color_label} volant` | `${player_name} colle un volant ${color_label}` |
| `${player_name} moves a ${color_label} volant` | `${player_name} déplace un volant ${color_label}` |
| `${player_name} steals a ${color_label} volant` | `${player_name} vole un volant ${color_label}` |
| `${player_name} places a ${color_label} volant (no move possible)` | `${player_name} place un volant ${color_label} (aucun déplacement possible)` |
| `${player_name} places a ${color_label} volant (nothing to steal)` | `${player_name} place un volant ${color_label} (rien à voler)` |
| `${player_name} moves a blocker` | `${player_name} déplace un bloqueur` |
| `${player_name} draws an extra card` | `${player_name} pioche une carte supplémentaire` |
| `You draw an extra card and keep it` | `Vous piochez une carte supplémentaire et la gardez` |

---

## 3. Barre de statut & boutons (client JS — `_(…)`)

### Choix de carte

| Source (EN) | Traduction (FR) |
|---|---|
| `${you} must choose which card to play` | `${you} doit choisir quelle carte jouer` |
| `${you} must choose a card from the river, the deck, or your saved card` | `${you} doit choisir une carte parmi la rivière, la pioche ou votre carte gardée` |
| `Blind pick from deck` | `Pioche aveugle` |
| `drawn` | `piochée` |
| `saved` | `gardée` |
| `river` | `rivière` |

### Placement / Coller / Déplacer / Voler

| Source (EN) | Traduction (FR) |
|---|---|
| `${you} must choose a color and place a volant` | `${you} doit choisir une couleur et placer un volant` |
| `Red` | `Rouge` |
| `Blue` | `Bleu` |
| `${you} must place a red volant` | `${you} doit placer un volant rouge` |
| `${you} must place a blue volant` | `${you} doit placer un volant bleu` |
| `${you} must stick a red volant adjacent to an opposite-colored volant (or a blocker if none exists)` | `${you} doit coller un volant rouge à côté d'un volant de couleur opposée (ou d'un bloqueur s'il n'y en a aucun)` |
| `${you} must stick a blue volant adjacent to an opposite-colored volant (or a blocker if none exists)` | `${you} doit coller un volant bleu à côté d'un volant de couleur opposée (ou d'un bloqueur s'il n'y en a aucun)` |
| `${you} cannot move any volant — place one instead` | `${you} ne peut déplacer aucun volant — place-en un à la place` |
| `${you} must select a red volant to move` | `${you} doit sélectionner un volant rouge à déplacer` |
| `${you} must select a blue volant to move` | `${you} doit sélectionner un volant bleu à déplacer` |
| `${you} must choose where to move the volant` | `${you} doit choisir où déplacer le volant` |
| `${you} cannot steal any volant — place one instead` | `${you} ne peut voler aucun volant — place-en un à la place` |
| `${you} must select a red volant to steal` | `${you} doit sélectionner un volant rouge à voler` |
| `${you} must select a blue volant to steal` | `${you} doit sélectionner un volant bleu à voler` |

### Bloqueurs

| Source (EN) | Traduction (FR) |
|---|---|
| `${you} must move a blocker` | `${you} doit déplacer un bloqueur` |
| `${you} must choose where to place the blocker` | `${you} doit choisir où placer le bloqueur` |

### Pioche restante

| Source (EN) | Traduction (FR) |
|---|---|
| `remaining` | `restantes` |

### Étiquettes des cartes

> Note : « Coller », « Déplacer », « Piocher », « Voler » sont les noms des actions du jeu — déjà en français dans la version source. Ils restent identiques en FR. « Volant » désigne la pièce posée sur le plateau (vocabulaire du jeu — non traduit).

| Source (EN) | Traduction (FR) |
|---|---|
| `Red Volant` | `Volant rouge` |
| `Blue Volant` | `Volant bleu` |
| `Black Volant` | `Volant noir` |
| `Red Coller` | `Coller rouge` |
| `Blue Coller` | `Coller bleu` |
| `Red Déplacer` | `Déplacer rouge` |
| `Blue Déplacer` | `Déplacer bleu` |
| `Red Piocher` | `Piocher rouge` |
| `Blue Piocher` | `Piocher bleu` |
| `Red Voler` | `Voler rouge` |
| `Blue Voler` | `Voler bleu` |

---

## 4. Messages d'erreur (PHP `UserException`)

Affichés en pop-up rouge si le joueur tente une action invalide.

| Source (EN) | Traduction (FR) |
|---|---|
| `Invalid position` | `Position invalide` |
| `Position is occupied` | `La position est occupée` |
| `Invalid color choice` | `Choix de couleur invalide` |
| `Invalid position for Coller` | `Position invalide pour Coller` |
| `Invalid volant to move` | `Volant invalide à déplacer` |
| `Invalid destination` | `Destination invalide` |
| `Invalid volant to steal` | `Volant invalide à voler` |
| `Invalid card choice` | `Choix de carte invalide` |
| `Invalid card source` | `Source de carte invalide` |
| `Card is not in the river` | `La carte n'est pas dans la rivière` |
| `Deck is empty` | `La pioche est vide` |
| `No such saved card` | `Aucune carte gardée correspondante` |
| `Invalid blocker` | `Bloqueur invalide` |

---

## 5. Options de partie (`gameoptions.json`)

### Option 100 — « Movement and adjacency »

| Champ | Source (EN) | Traduction (FR) |
|---|---|---|
| `name` | `Movement and adjacency` | `Déplacement et adjacence` |
| `2.name` | `Standard (8 directions)` | `Standard (8 directions)` |
| `2.tmdisplay` | `Standard directions` | `Directions standard` |
| `2.description` | `Official rule — volants move and Coller adjacency include the 4 diagonals (8 directions total)` | `Règle officielle — les volants se déplacent et l'adjacence de Coller inclut les 4 diagonales (8 directions au total)` |
| `1.name` | `« + » variant (4 directions)` | `Variante « + » (4 directions)` |
| `1.tmdisplay` | `Plus variant` | `Variante Plus` |
| `1.description` | `Orthogonal only — volants move and Coller adjacency use up/down/left/right (cross/+ shape)` | `Orthogonal uniquement — les volants se déplacent et l'adjacence de Coller utilisent haut/bas/gauche/droite (forme en croix/+)` |

### Option 101 — « Card source »

| Champ | Source (EN) | Traduction (FR) |
|---|---|---|
| `name` | `Card source` | `Source des cartes` |
| `3.name` | `Test (one of each card)` | `Test (une de chaque carte)` |
| `3.tmdisplay` | `Test deck` | `Pioche test` |
| `3.description` | `TEST ONLY — short deck with one card of each type, useful for quick tests and exercising every card mechanic` | `TEST UNIQUEMENT — pioche réduite avec une carte de chaque type, utile pour des tests rapides et pour exercer chaque mécanique` |
| `1.name` | `Classic (deck only)` | `Classique (pioche seule)` |
| `1.tmdisplay` | `Classic draw` | `Pioche classique` |
| `1.description` | `Each turn, the top card of the deck is drawn automatically` | `À chaque tour, la première carte de la pioche est tirée automatiquement` |
| `2.name` | `River (2 face-up + deck)` | `Rivière (2 cartes visibles + pioche)` |
| `2.tmdisplay` | `River variant` | `Variante Rivière` |
| `2.description` | `Each turn, choose one of the 2 face-up cards or blindly pick the top of the deck` | `À chaque tour, choisissez l'une des 2 cartes visibles ou piochez aveuglément la première carte de la pioche` |

---

## 6. Statistiques (`stats.json`)

| Source (EN) | Traduction (FR) |
|---|---|
| `Number of turns` | `Nombre de tours` |
| `Volants placed` | `Volants placés` |
| `Volants moved` | `Volants déplacés` |
| `Volants stolen` | `Volants volés` |
| `Blockers moved` | `Bloqueurs déplacés` |
| `Saved cards played` | `Cartes gardées jouées` |
| `Black cards (own color)` | `Cartes noires (couleur du joueur)` |
| `Black cards (opponent color)` | `Cartes noires (couleur adverse)` |
| `Forced placements` | `Placements forcés` |

---

## Procédure de chargement sur BGA Studio

1. Déployer le code (`make deploy`) — BGA extrait automatiquement les chaînes wrappées dans `_()`, `clienttranslate()` et les fichiers JSON config.
2. Aller sur la page « Translation » du jeu dans BGA Studio.
3. Sélectionner la langue **français**.
4. Pour chaque chaîne extraite, copier la traduction depuis ce document.
5. Sauvegarder. La version française sera servie aux joueurs avec locale FR.

> Le code source reste en anglais (convention BGA). Les traductions vivent dans le portail BGA, pas dans le repo.
