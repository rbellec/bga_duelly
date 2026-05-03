# Duelly

Adaptation pour [Board Game Arena](https://boardgamearena.com) du jeu de plateau **Duelly**, un duel asymétrique 2 joueurs sur grille 7×7.

> Deux robots, **Steam** (rouge) et **Punk** (bleu), s'affrontent en plaçant leurs volants et en manœuvrant les blockers. Le premier à aligner 5 volants de sa couleur l'emporte.

## Liens

- **Jouer sur BGA** : *à venir* (lien BGA Studio en cours, version Alpha)
- **Site officiel du jeu** : *à venir*

## Auteurs

- **Création du jeu** : *(à compléter — auteurs originaux de Duelly)*
- **Illustrations** : *(à compléter)*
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
