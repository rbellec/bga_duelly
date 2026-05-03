# Duelly — TODO

Items à traiter une fois le bloc principal (graphismes, stats, traduction) terminé.

## Animations

- **Voler / Déplacer** : actuellement la pièce disparaît du croisement source et réapparaît au croisement cible (transition CSS `all 0.3s` sur `.duelly-piece`). Faire une vraie animation de déplacement (translation absolue source → cible) pour rendre l'action lisible.
- **Bloqueur déplacé** : pareil, animation de translation au lieu de remplacement.
- **Carte tirée** : animation deck → emplacement carte active.
- **Cycle clair/sombre du bloqueur** : transition douce sur le swap d'image (fade ~250ms).

## Tooltips

- Survol d'une carte : libellé + court rappel de l'effet (cf. prompt worktree dédié).
- Survol d'un bloqueur sombre : "Inactif ce tour".

## Polish divers

- (à compléter au fil des retours testeurs)
