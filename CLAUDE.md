# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Project

Duelly is a 2-player board game being adapted for Board Game Arena (BGA) Studio using the **new BGA framework (2025+)**. Two robots (Steam/red and Punk/blue) compete on a 7x7 grid by placing volants and maneuvering blockers, trying to align 5 of their color.

## Commands

```bash
make check       # PHP lint all files (must pass before deploy)
make deploy      # Deploy to BGA Studio via SCP (runs check first)
make deploy-img  # Deploy images only
```

Deploy target: `GoOn@1.studio.boardgamearena.com:2022` via `~/.ssh/id_rsa`.

## Architecture

### State machine (PHP)

The game uses BGA's new framework state classes in `modules/php/States/`. Each state has an `id` and `type` (GAME or ACTIVE_PLAYER).

```
DrawCard(10,GAME) → [grid full?] → EndScore(98)
                  → [has saved card?] → ChooseCard(15,ACTIVE)
                  → resolveCard() dispatches to:
                      PlaceVolant(20) / PlaceColler(25) / DeplacerVolant(30) / VolerVolant(35)
                  → [win?] → EndScore(98)
                  → [placed opponent color?] → MoveBlocker(40,ACTIVE)
                  → [piocher card?] → PiocherExtra(45,GAME)
                  → NextPlayer(90,GAME) → DrawCard
```

Key rules:
- Win is checked **immediately after placement, before blocker action** [H11]
- Deck auto-reshuffles from discard — game ends only when grid is full (49 positions) [H12]
- Jokers are **removed** from the BGA version (author decision)
- Act methods use `getActivePlayerId()` (not `getCurrentPlayerId()`) so zombie mode works

### Client (JS)

`modules/js/Game.js` has one state class per PHP ACTIVE_PLAYER state, registered via `bga.states.register()`. The main `Game` class handles board rendering, click routing, and `notif_*` handlers.

Click routing in `onCellClick()` uses mode flags: `blockerMode`, `deplacerMoves`, `fallbackMode`, `pendingBlackChoice`.

### Database

- `duelly_card` — BGA Deck component (64 cards, auto-reshuffle)
- `duelly_board` — grid pieces (volants + blockers), unique constraint on (row, col)
- `player.saved_card_id` — card kept from Piocher mechanic

### Card types

11 types encoded as `{action}_{color}` strings: `volant_red`, `volant_blue`, `volant_black`, `coller_red/blue`, `deplacer_red/blue`, `piocher_red/blue`, `voler_red/blue`. `DrawCard.resolveCard()` parses the action prefix to dispatch.

## Rules status

Open questions with authors tracked in `doc/AUTHOR_QUESTIONS.md`. Implementation assumptions in `doc/ASSUMPTIONS.md` with `[Hx]` IDs referenced in code comments. Key pending items:
- [H2] Exact blocker starting positions (photo pending)
- Q7: Whether 3x2 win condition requires 5 or 6 volants (6 assumed)

[H13] Déplacer movement is **resolved**: 8 directions (diagonals included) is now the default; 4-direction "Classic" is kept as a table option variant.

## BGA framework constraints

- `dbmodel.sql`: **zero SQL comments** (`--` comments corrupt the schema)
- No tables named `moves`, `player` (CREATE), `global`, `stats`, `gamelog`
- Config JSON files: no comments, no trailing commas
- After config changes: deploy AND reload via BGA Studio manage page
- PHP: no `self::` on instance methods, `{$var}` not `${var}`, cast DB integers
