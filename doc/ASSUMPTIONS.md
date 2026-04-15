# Duelly — Hypothèses d'implémentation

Hypothèses retenues, mises à jour avec les réponses des auteurs (2025-04-15).
Chaque hypothèse est marquée d'un identifiant [Hx]. Statut : CONFIRMED / UPDATED / REMOVED.

## Plateau

**[H1] Grille 7x7** — UPDATED. 7 lignes x 7 colonnes = 49 croisements. Coordonnées : (row 0-6, col 0-6). Confirmé par le développeur.

**[H2] Position initiale des bloqueurs** — EN ATTENTE. Photo reçue par mail, pas encore analysée. Implémentation temporaire sur grille 7x7 : (2,3), (3,3), (3,4).

## Bloqueurs

**[H3] Bloqueurs sur croisements libres uniquement** — CONFIRMED (Q2).

**[H4] Cycle des bloqueurs au premier usage** — CONFIRMED (Q10). Au premier déplacement, on tourne simplement le bloqueur côté sombre sans en retourner d'autre.

## Cartes

**[H5] Déplacer : destination libre** — CONFIRMED (Q8).

**[H6] Déplacer : pas hors du plateau** — CONFIRMED (Q9).

**[H13] Déplacer : directions de mouvement** — OPTION DE JEU. Les deux interprétations (4 directions orthogonales vs 8 directions incluant les diagonales) donnent deux jeux différents. Implémenté comme option de table : "Mouvement classique" (4 directions) ou "Mouvement étendu" (8 directions, diagonales incluses).

**[H7] Voler : couleur de la carte** — Inchangé (pas questionné, évident à la relecture).

## Joker

**[H8] à [H10] — REMOVED.** Les Jokers sont entièrement supprimés du jeu (Q3, Q4, Q12).

## Victoire et fin de partie

**[H11] Victoire immédiate** — CONFIRMED (Q11). Vérification avant l'action de bloqueur.

**[H12] Match nul** — UPDATED (Q5). Le match nul survient uniquement quand **la grille est pleine** (36 croisements occupés). La pioche ne s'épuise pas : quand le deck est vide, on reforme la pioche à partir de la défausse (`autoreshuffle`).
