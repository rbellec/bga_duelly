# BGA Skill - Améliorations à faire

Liste des améliorations identifiées pour le skill `bga-alpha` au fil du développement de Duelly.

## Phase 1 - Setup

- [x] **Ne pas lire les fichiers privés** : le skill ne doit jamais tenter de lire ou lister des fichiers sensibles (~/.ssh/id_rsa, etc.). Ajouté dans SKILL.md section 1.4.
- [x] **Ajouter une étape "Conversion des règles en .md"** : avant l'implémentation, convertir les règles PDF en Markdown. Ajouté dans SKILL.md section 1.4.
- [x] **Ajouter une phase "Analyse des règles et clarification auteurs"** : processus complet de gestion des questions avec catégorisation (OPEN/ASSUMED/CLOSED), format de document pour les auteurs, gestion des hypothèses. Créé `references/rules-clarification.md` et ajouté section 1.4 dans SKILL.md.

## Phase 2 - Implementation

- [ ] **Commiter à chaque étape, pas en batch** : le skill mentionne les commits aux milestones mais ne les force pas assez. En pratique, l'agent oublie de commiter jusqu'à ce que l'utilisateur le rappelle. Le skill devrait être plus directif : "commit IMMEDIATELY after completing each step, before moving to the next one."
- [ ] **Ne pas sur-interpréter les règles dans RULES.md** : la conversion PDF→Markdown doit rester fidèle au texte original. Les interprétations doivent aller dans ASSUMPTIONS.md, pas dans RULES.md (ex: "haut, bas, gauche, droite" ajouté alors que le PDF dit "dans le sens que vous souhaitez").

## Phase 3 - Test Loop

(à compléter au fil du développement)

## Retours sur le processus

- [ ] **Le format QUESTIONS_AUTEURS.md** a été restructuré en cours de route : la v1 était classée par priorité, la v2 par statut (OPEN/ASSUMED/CLOSED) avec catégories. Le skill devrait prescrire le format v2 dès le départ pour éviter la réécriture.
- [ ] **La question 3x2 (5 vs 6 volants)** n'a été identifiée qu'au moment de l'implémentation du win check, pas pendant l'analyse initiale. Le skill pourrait suggérer de "simuler mentalement" chaque condition de victoire pendant l'analyse.
- [x] **Ne pas sur-interpréter les règles dans RULES.md** : déplacé en Phase 2 (retour sur le processus).
