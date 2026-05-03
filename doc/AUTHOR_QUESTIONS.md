# Duelly — Questions pour les auteurs

Bonjour Sandrine et Lucas,

Dans le cadre de l'adaptation de Duelly sur Board Game Arena, nous avons analysé le livret de règles en détail pour programmer toutes les mécaniques du jeu. Un programme informatique ne peut pas "interpréter" une règle — chaque cas doit être codé explicitement, y compris les cas limites qui ne se produisent que rarement en jeu physique.

Pour chaque question, nous indiquons :
- **Le statut** : OPEN (en attente de réponse), ASSUMED (on a choisi un comportement par défaut, à confirmer), CLOSED (résolu)
- **La catégorie** : ce qui permet de comprendre la nature du problème
- Ce que dit la règle, pourquoi c'est un problème, et ce qui nous aiderait

---

## Message groupé à envoyer aux auteurs

> Brouillon prêt à envoyer (en attente de retour). Une fois les réponses reçues, déplacer les questions vers la section CLOSED avec la date.

Bonjour Sandrine et Lucas,

Quelques dernières précisions de règle nous seraient utiles pour finaliser l'adaptation BGA :

**1. Configuration « 3×2 » : 5 ou 6 volants ?** *(Q7)*
La règle dit « aligner 5 volants… ou bien en groupé 3×2 ». Un rectangle 3×2 contient 6 cases ; le « 5 » concerne-t-il uniquement les lignes, le 3×2 étant alors une condition à 6 volants ? Hypothèse actuelle : rectangle plein de 6 volants.

**2. Déplacer — diagonales autorisées ?** *(Q13)*
La règle dit « d'un seul croisement dans le sens que vous souhaitez ». Cela inclut-il les 4 diagonales (8 directions au total) ou est-ce limité aux 4 directions orthogonales ? Hypothèse actuelle : 8 directions par défaut, avec une option « Classic » à 4 directions également disponible.

**3. Coller — repli sur un bloqueur, à quel moment exactement ?** *(Q14)*
Le livret dit « à côté d'un Volant de l'autre couleur, ou d'un Bloqueur s'il n'y a pas encore de Volant ». Deux lectures possibles :
- (a) Aucun volant **du tout** sur le plateau (lecture littérale) — ne s'applique qu'au tout premier coup de la partie.
- (b) Aucun volant **de la couleur opposée** (lecture par contexte) — chaque fois que la cible primaire est introuvable.

Nous avons retenu (b), plus jouable : sinon une carte Coller pour la couleur dominante peut devenir injouable jusqu'à ce que l'adversaire pose un volant. Pouvez-vous confirmer ?

**4. Question annexe — vocabulaire** *(Q14)*
Sur certaines cartes Coller, le bloqueur est désigné comme *manomètre*. Le terme officiel actuel est-il bien *bloqueur* ? Si oui, on conserve juste une note explicative pour les joueurs qui auraient l'ancienne édition.

Merci pour votre temps !

---

## Questions ouvertes (OPEN)

### Q1. [RULES-VISUAL] Position initiale des 3 bloqueurs
**Status :** OPEN — photo reçue par mail, en attente d'analyse

**Ce que dit la règle :** "Posez les 3 Bloqueurs côté clair sur les 3 croisements au centre de la grille."

**Réponse des auteurs (2025-04-15) :** "Il n'y a qu'une seule possibilité de position de départ avec 3 bloqueurs centraux, voir photo en pièce jointe."

**En attente :** Analyse de la photo pour extraire les coordonnées exactes.

---

### Q7. [RULES-AMBIGUOUS] Condition "3x2" — 5 ou 6 volants ?
**Status :** OPEN — pas encore posée aux auteurs

**Ce que dit la règle :** "aligner 5 volants... horizontal, vertical, diagonal ou bien en groupé : 3x2"

**Le problème :** Un rectangle 3x2 contient 6 cases, pas 5. Les illustrations montrent un rectangle plein. Le "5" ne s'applique-t-il qu'aux lignes, le 3x2 étant une condition alternative à 6 volants ?

**Notre hypothèse actuelle :** Rectangle plein de 6 volants.

---

### Q13. [RULES-AMBIGUOUS] Déplacer — en diagonale aussi ?
**Status :** OPEN — question posée aux auteurs

**Ce que dit la règle :** "Déplacez d'un seul croisement dans le sens que vous souhaitez."

**Le problème :** "Dans le sens que vous souhaitez" ne précise pas si le déplacement est limité aux 4 directions orthogonales (haut, bas, gauche, droite) ou s'il inclut aussi les 4 diagonales. Cela change le nombre de destinations possibles (4 vs 8) et impacte la stratégie.

**Notre hypothèse actuelle :** Orthogonal uniquement (4 directions). **Impact si faux :** ajouter les 4 directions diagonales dans le calcul des déplacements.

---

## Questions fermées (CLOSED)

### Q2. [RULES-AMBIGUOUS] Bloqueur sur un croisement occupé par un volant ?
**Status :** CLOSED (2025-04-15) — hypothèse [H3] confirmée

**Réponse :** "On ne superpose jamais un bloqueur, car cela ne sert absolument à rien ! Cela signifie en réalité : sur n'importe quel croisement libre."

**Impact code :** Aucun, notre implémentation est correcte.

---

### Q3. [RULES-AMBIGUOUS] Le Joker s'applique-t-il sur un Déplacer gagnant ?
**Status :** CLOSED (2025-04-15) — CHANGEMENT MAJEUR

**Réponse :** "En fait pour tout simplifier, on annule complètement les Jokers."

**Impact code :** Supprimer tout le mécanisme Joker (state UseJoker, state CheckWin, colonne has_joker, volant Joker, indicateur UI). Simplifie considérablement la machine d'états.

---

### Q4. [RULES-MISSING] Le Joker compte-t-il dans l'alignement de 5 ?
**Status :** CLOSED (2025-04-15) — N/A, Jokers supprimés

**Réponse :** "Annulation totale des Jokers."

---

### Q5. [RULES-MISSING] Fin de partie sans gagnant (match nul ?)
**Status :** CLOSED (2025-04-15) — hypothèse [H12] partiellement correcte

**Réponse :** "Normalement la pioche n'est jamais épuisée... Si ça arrive il suffit de re-mélanger les cartes. Oui il peut y avoir match nul lorsque toute la grille est remplie."

**Impact code :**
- Activer `autoreshuffle` sur le Deck (la pioche se reforme à partir de la défausse)
- Le match nul survient uniquement quand la grille est pleine (36 croisements occupés), pas quand la pioche est vide
- Mettre à jour [H12]

---

### Q6. [RULES-VISUAL] Taille de la grille
**Status :** CLOSED (2025-04-15)

**Réponse :** Grille de 7x7 croisements (49 intersections). Confirmé par le développeur.

**Impact code :** GRID_ROWS et GRID_COLS passés de 6 à 7.

---

### Q8. [RULES-IMPLICIT] Déplacer — croisement d'arrivée libre ?
**Status :** CLOSED (2025-04-15) — hypothèse [H5] confirmée

**Réponse :** "OK pour l'ajout du mot libre."

---

### Q9. [RULES-IMPLICIT] Déplacer — bord du plateau
**Status :** CLOSED (2025-04-15) — hypothèse [H6] confirmée

**Réponse :** "OK pour l'ajout : sans sortir de la grille."

---

### Q10. [RULES-IMPLICIT] Cycle des bloqueurs au premier usage
**Status :** CLOSED (2025-04-15) — hypothèse [H4] confirmée

**Réponse :** "OK pour l'ajout : Au premier déplacement de bloqueur, il n'y a pas de bloqueur précédent à retourner."

---

### Q11. [RULES-IMPLICIT] Victoire immédiate vs fin du tour
**Status :** CLOSED (2025-04-15) — hypothèse [H11] confirmée

**Réponse :** "OK pour l'ajout : La victoire est vérifiée immédiatement après le placement d'un volant, avant toute action de bloqueur."

---

### Q12. [RULES-IMPLICIT] Piocher + Joker — carte en main conservée ?
**Status :** CLOSED (2025-04-15) — N/A, Jokers supprimés

**Réponse :** "On annule le Joker du jeu."

---

### Q14. [RULES-IMPLICIT / CARD-TEXT] Coller — condition de repli sur bloqueur, et nomenclature *manomètre*
**Status :** ASSUMED (2026-05-03) — précision à confirmer par les auteurs

**Ce que dit le livret (p.6) :** « Placez le Volant Rouge ou Bleu obligatoirement à côté d'un Volant de l'autre couleur, ou d'un Bloqueur s'il n'y a pas encore de Volant. »

**Couleur cible — non ambigu :** le volant à poser va à côté d'un volant de **l'autre couleur** (livret + cartes). C'est bien ce que fait le code (`getOpponentColor`).

**Repli sur bloqueur — interprétation à valider :** la formulation « s'il n'y a pas encore de Volant » est lisible de deux façons :
- (a) Aucun volant **du tout** sur le plateau (lecture littérale) — ne s'applique qu'au tout premier coup de la partie.
- (b) Aucun volant **de la couleur opposée** (lecture par contexte) — chaque fois que la cible primaire de la règle est introuvable. C'est l'interprétation **retenue dans le code**, plus jouable : sinon la carte Coller pour la couleur dominante deviendrait injouable jusqu'à ce que l'adversaire pose un volant.

**Repli ultime (programmation) :** si aucun volant de la couleur opposée ET aucune case libre adjacente à un bloqueur, la carte se joue sur n'importe quelle case libre — évident pour les auteurs, à expliciter dans le code pour ne pas bloquer la partie.

**Vocabulaire — *manomètre* vs *bloqueur* :** certaines anciennes cartes Coller utilisent *manomètre* à la place de *bloqueur*. Le livret n'utilise plus que *bloqueur*. À conserver comme note pour les joueurs / traducteurs.

**Impact code :**
- `Game.php::getCollerPositions` : cible volants de la couleur opposée ; repli sur bloqueurs uniquement si aucun volant opposé n'existe.
- `PlaceColler::getArgs` : repli ultime sur toutes cases libres si la liste précédente est vide.
- `RULES.md` : section Coller alignée sur le livret + notes sur le repli ultime et la nomenclature.

---

Merci beaucoup pour votre aide ! N'hésitez pas à répondre directement dans ce document ou par message.
