# Duelly — Questions pour les auteurs

Bonjour Sandrine et Lucas,

Dans le cadre de l'adaptation de Duelly sur Board Game Arena, nous avons analysé le livret de règles en détail pour programmer toutes les mécaniques du jeu. Un programme informatique ne peut pas "interpréter" une règle — chaque cas doit être codé explicitement, y compris les cas limites qui ne se produisent que rarement en jeu physique.

Pour chaque question, nous indiquons :
- **Le statut** : OPEN (en attente de réponse), ASSUMED (on a choisi un comportement par défaut, à confirmer), CLOSED (résolu)
- **La catégorie** : ce qui permet de comprendre la nature du problème
- Ce que dit la règle, pourquoi c'est un problème, et ce qui nous aiderait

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

Merci beaucoup pour votre aide ! N'hésitez pas à répondre directement dans ce document ou par message.
