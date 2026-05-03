# Duelly — Notes locales (non versionnées)

## River variant — option masquée mais code conservé (2026-05-03)

L'option **"River (2 face-up + deck)"** (valeur `2` de l'option `101 — Card source`)
a été **retirée de `gameoptions.json`** sur demande de l'auteur, mais **tout le code
support reste en place** parce qu'elle peut être réintégrée plus tard.

À garder à l'esprit si on touche à ces fichiers :
- `modules/php/Game.php` — méthode `isRiverMode()`, `refillRiver()`, et le bloc
  `if ($this->isRiverMode())` dans `setupNewGame()`.
- `modules/php/States/ChooseFromRiver.php` — l'État entier (Active player, id 17 ou
  proche, vérifier dans `Game.php`).
- `modules/js/Game.js` — `ChooseFromRiverState`, `gamedatas.riverMode`, le bloc
  `<div id="duelly-river">`, `notif_riverRefilled`, `renderRiver()`.
- `dbmodel.sql` — pas de table dédiée, donc rien à changer.

**Pour réactiver** : ré-ajouter l'entrée `"2": { … }` dans `gameoptions.json` (option
`101`) et déployer + reload via la page manage de Studio.
