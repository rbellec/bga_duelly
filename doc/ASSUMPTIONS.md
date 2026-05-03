# Duelly — Hypothèses d'implémentation

Hypothèses retenues, mises à jour avec les réponses des auteurs (2025-04-15).
Chaque hypothèse est marquée d'un identifiant [Hx]. Statut : CONFIRMED / UPDATED / REMOVED.

## Plateau

**[H1] Grille 7x7** — UPDATED. 7 lignes x 7 colonnes = 49 croisements. Coordonnées : (row 0-6, col 0-6). Confirmé par le développeur.

**[H2] Position initiale des bloqueurs** — CONFIRMED. 3 bloqueurs en ligne horizontale au centre de la grille : (3,2), (3,3), (3,4).

## Bloqueurs

**[H3] Bloqueurs sur croisements libres uniquement** — CONFIRMED (Q2).

**[H4] Cycle des bloqueurs (phase d'ouverture + régime normal)** — CONFIRMED (Q10, test autrice 2026-05-02). Après chaque déplacement, le bloqueur est grisé (côté sombre) et ne peut pas être déplacé au tour suivant.

- **Phase d'ouverture** : les 3 bloqueurs commencent clairs. Les bloqueurs grisés s'accumulent tant que les 3 n'ont pas tous été grisés. Au 3ᵉ déplacement, les **deux premiers** redeviennent clairs ; **seul le dernier déplacé reste grisé**. La règle normale prend alors le relais. Cette règle force à activer chaque bloqueur en début de partie pour libérer le centre.
- **Régime normal** (à partir du 4ᵉ déplacement) : un seul bloqueur est grisé à la fois — le dernier déplacé. Lorsqu'un autre est grisé à son tour, le précédent redevient clair. Impossible de déplacer deux fois de suite le même bloqueur.

## Cartes

**[H5] Déplacer : destination libre** — CONFIRMED (Q8).

**[H6] Déplacer : pas hors du plateau** — CONFIRMED (Q9).

**[H13] Directions de mouvement et d'adjacence** — RESOLVED pour Déplacer (8 directions, diagonales incluses). L'option de table « Movement and adjacency » s'applique aussi à la définition d'« à côté » pour les cartes Coller : en mode étendu (8 directions), un volant peut se coller à un volant adverse ou à un bloqueur sur les 8 cases voisines, pas uniquement les 4 orthogonales. « Mouvement classique » (4 directions) reste disponible comme variante.

**[H7] Voler : couleur de la carte** — Inchangé (pas questionné, évident à la relecture).

## Joker

**[H8] à [H10] — REMOVED.** Les Jokers sont entièrement supprimés du jeu (Q3, Q4, Q12).

## Victoire et fin de partie

**[H11] Victoire immédiate** — CONFIRMED (Q11). Vérification avant l'action de bloqueur.

**[H12] Match nul** — UPDATED (Q5). Le match nul survient uniquement quand **la grille est pleine** (36 croisements occupés). La pioche ne s'épuise pas : quand le deck est vide, on reforme la pioche à partir de la défausse (`autoreshuffle`).
