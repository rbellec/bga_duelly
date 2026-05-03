# Duelly — TODO

Items à traiter une fois le bloc principal (graphismes, stats, traduction) terminé.

## Animations

Tous les items ci-dessous sont traités sur la branche `worktree-add_animation` (Game.js : helpers `animateMoveBetweenCells` / `animateDestroy` / `animateBlockerColorSwap` / `animateCardDraw`, + duelly.css).

- [x] **Déplacer** : la pièce glisse maintenant du croisement source au croisement cible (FLIP transform, 380 ms).
- [x] **Voler** : le volant retiré rétrécit + tourne légèrement + disparaît (320 ms).
- [x] **Bloqueur déplacé** : translation FLIP du bloqueur déplacé, en parallèle du cross-fade sombre/clair.
- [x] **Carte tirée** : un dos de carte temporaire glisse du deck vers l'emplacement carte active, puis se fond pour révéler la face (380 ms slide + 160 ms reveal).
- [x] **Cycle clair/sombre du bloqueur** : cross-fade par overlay enfant qui suit le bloqueur même pendant son déplacement (280 ms).

## Tooltips

- Survol d'une carte : libellé + court rappel de l'effet (cf. prompt worktree dédié).
- Survol d'un bloqueur sombre : "Inactif ce tour".

## Polish divers

- (à compléter au fil des retours testeurs)
