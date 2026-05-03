# Duelly

Adaptation pour [Board Game Arena](https://boardgamearena.com) du jeu de plateau **Duelly**, un duel 2 joueurs sur grille 7×7.

> Deux robots, **Steam** (rouge) et **Punk** (bleu), s'affrontent en plaçant leurs volants et en manœuvrant les bloqueurs. Le premier à former une configuration gagnante avec ses volants l'emporte.

## Conditions de victoire

Le joueur remporte la partie dès qu'il réunit, avec ses propres volants, l'une des configurations suivantes :

- **5 volants alignés horizontalement**
- **5 volants alignés verticalement**
- **5 volants alignés en diagonale**
- **Rectangle plein 3×2** (6 volants — 3 colonnes × 2 lignes ou 2 colonnes × 3 lignes)

> La condition rectangle est en cours de confirmation auprès des auteurs (5 vs 6 volants — voir [`doc/AUTHOR_QUESTIONS.md`](doc/AUTHOR_QUESTIONS.md), Q7).

## Liens

- **Jouer sur BGA** : *à venir* (BGA Studio, version Alpha)
- **Site officiel du jeu** : *à venir*
- **Article — développement assisté par IA sur BGA** : *à venir*
- **Skill Claude Code pour BGA** : <https://github.com/rbellec/claude-code-bga>

## Auteurs

- **Création du jeu** : Sandrine Reverbel, Lucas Reverbel-Longhi
- **Graphisme et illustrations** : Noémie Bezier
- **Portage Board Game Arena** : Raphael Bellec

## À propos de ce dépôt

Ce dépôt contient le code source du portage Duelly sur le **nouveau framework BGA (2025+)**. C'est aussi une étude de cas du développement assisté par IA dans l'environnement BGA Studio : architecture, machine à états, déploiement, tests, et itérations graphiques sont documentés au fil de l'eau dans `doc/`.

## Statut

Version Alpha — règles principales implémentées, graphismes en cours d'intégration. Le mode "rivière" (cartes face visible) est disponible en option.

## Développement

```bash
make check       # Lint PHP
make deploy      # Déploiement BGA Studio (SCP)
make deploy-img  # Images uniquement
make audit       # Lint + analyse statique (PHPStan, PHPMD, …)
```

Voir [`CLAUDE.md`](CLAUDE.md) pour l'architecture (machine à états, base de données, contraintes du framework).

## Licence

*(à définir avant publication — par défaut : tous droits réservés)*
