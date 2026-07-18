# Duelly — Cartes v2 : langage pictographique

Refonte des cartes action pour supprimer tout texte français et rendre le jeu
lisible dans toutes les langues. Spec de référence pour la production des
visuels définitifs (BGA d'abord, jeu physique ensuite).

## Décisions actées (2026-07-17)

- **Titres supprimés** : plus aucun mot sur les cartes (« Coller », « Déplacer »…
  disparaissent). Le pictogramme devient l'identité de la carte ; le nom localisé
  reste disponible via les tooltips BGA (`getCardLabel` / `getCardTooltip` dans
  `modules/js/Game.js`).
- **Périmètre : les 8 cartes action BGA uniquement** — Coller R/B, Déplacer R/B,
  Piocher R/B, Voler R/B. Les cartes Rejouer et Switch (jeu physique) ne sont pas
  traitées : elles seront probablement retirées de la prochaine version physique.
- **Déplacer : étoile à 8 flèches** — la règle officielle (8 directions,
  diagonales comprises) est retenue pour **tous les graphismes**, avec l'accord
  des auteurs. L'option de table « Classic 4 directions » reste disponible sur
  BGA le temps des tests auteurs/testeurs et sera probablement supprimée ensuite.
- **Cartes inchangées** : Volant rouge, Volant bleu, Volant noir, dos de carte
  (aucun texte). Le visuel du **Volant noir est définitif** (généré par IA,
  accepté par les auteurs) — retirer le préfixe `TEMP_` lors de la réorganisation.
- **Production** : l'illustratrice a donné carte blanche et ne travaille plus dans
  ce domaine ; les visuels sont désormais produits avec Claude, en restant
  cohérents avec la direction artistique existante (steampunk rouillé, robots
  pots-de-fleurs, panneaux de bois, texte crème).

## Vocabulaire visuel

Tous les pictogrammes se composent à partir de ce petit lexique, dessiné en
traits crème (`#f2e7d0`) cerné de brun foncé, posé sur le panneau de bois
existant des cartes (le panneau est conservé, seul son contenu change).

| Élément | Dessin | Signification |
|---|---|---|
| Case | carré aux coins arrondis, trait plein | intersection de la grille |
| Case cible | carré en trait **pointillé** | où l'on peut poser (placement) |
| Volant R/B/N | roue 8 rayons aux couleurs du jeu | le pion volant |
| Manomètre | cadran à aiguille | le bloqueur |
| `+` | signe plus | « et aussi » / ajout |
| Flèche sortante | flèche épaisse quittant la case | retirer de la grille |
| Étoile de déplacement | 8 flèches autour du pion | déplacer (8 directions) |
| Carte + œil barré | dos de carte, badge œil barré | piocher une carte gardée secrète |

Adjacence : deux cases dessinées **bord à bord** signifient « à côté de ».

## Composition par carte

Chaque carte existe en rouge et en bleu ; seule la couleur du volant joué (et,
pour Coller, la couleur du volant de référence) s'inverse.

### Coller (place adjacent)
`[case pleine : volant adverse] [case pointillée accolée : volant de la carte, petit +]`
- Le volant de la carte se pose **contre** un volant adverse.
- Petit badge manomètre sous la case adverse, précédé d'un « / » : rappel du
  repli « à côté d'un manomètre s'il n'y a pas encore de volant » (règle
  complète dans le tooltip).

### Déplacer (bouge d'une case)
`[case pleine : volant de la carte, 8 flèches en étoile autour]`
- Les 8 directions (orthogonales + diagonales) sont montrées : c'est la règle
  officielle retenue partout.

### Piocher (place libre + carte secrète)
`[case pointillée : volant de la carte] + [dos de carte, badge œil barré]`
- Placement libre (case pointillée seule, sans voisine), puis pioche d'une
  carte gardée face cachée pour le tour suivant.

### Voler (retire de la grille)
`[case pleine : volant de la carte, flèche épaisse qui l'extrait de la case]`
- Le volant de la couleur indiquée est retiré du plateau.

## Implantation sur la carte (v3, validée sur Coller rouge)

- L'illustration du robot et le **fond de carte d'origine** (photo floue) sont
  conservés. Seule la zone d'action change.
- **Cartouche de titre : supprimé** (plus de titre). Reconstruction au cas par
  cas :
  - *Coller / Piocher* : torse prolongé 1:1 avec la tranche de torse complet
    de la carte Déplacer du même robot (raccord aligné sur les largeurs de
    cône mesurées, fondu vertical 16 px), fond flou recomposé par clones
    horizontaux, barre du cadre refermée avec sa ligne noire.
  - *Déplacer* : panneau incliné (pente mesurée +0.0929) mais texte
    horizontal → travail « à plat » via cisaillement vertical, bandes
    opaques (fond + barre), re-cisaillement, recollage des seules zones
    peintes.
  - *Voler* : panneau **rehaussé** de 79 px (barre + coins remontés,
    montants prolongés) pour que la tête-pot repose dessus.
- **Intérieur des panneaux : texture plaques rivetées** du jeu (reconstituée
  depuis dos + volant par `tools/make_plate.py`, fonds identiques pixel pour
  pixel), reteintée rouille aux couleurs du panneau v1. Rivets « en bosse »
  assumés, cohérents sur les 8 cartes.
- Détourages (`tools/make_masks.py`, rembg isnet-general-use) utilisés pour
  les greffes de torse et les re-poses (mains, mentons, pieds).
- Le pictogramme occupe ~70 % de la largeur du panneau, centré.

## Contraintes techniques

- **BGA** : régénérer les `img/card_*.webp` aux mêmes dimensions et mêmes noms
  de fichiers → aucun changement de code, `make deploy-img` suffit.
- **Physique** : produire depuis les sources haute résolution
  (`files/Duelly/cartes_v2_picto/`), fond perdu et 300 dpi à prévoir au moment
  de l'impression.
- Anciens visuels archivés dans `files/Duelly/cartes_v1_texte/` (renommage du
  répertoire `cartes/` actuel) une fois la v2 validée.

## Processus de production

1. Brouillons SVG des bandes pictogrammes : `tools/generate_pictos.py` →
   `files/Duelly/cartes_v2_picto/drafts/`.
2. Itération sur la page comparative ancien/nouveau (générée en scratchpad,
   non versionnée ; copies partageables dans `~/Documents/Work/duelly/`).
3. Visuels finaux : `tools/make_plate.py` (fond plaques propre) puis
   `tools/make_masks.py` (détourage rembg, une fois) puis
   `tools/build_final_cards.py` (Pillow via `uv`, `rsvg-convert`) — compose
   premier plan + ombre sur la plaque, recouvre les zones de texte des
   panneaux d'une planche procédurale (couleur échantillonnée sur place),
   pose la bande picto → `files/Duelly/cartes_v2_picto/cards/`.
4. Après validation : déclinaison webp pour `img/`, archivage v1
   (`cartes_v1_texte/`), déploiement Studio.
