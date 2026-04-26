<?php

declare(strict_types=1);

namespace Bga\Games\Duelly\States;

use Bga\GameFramework\States\GameState;
use Bga\GameFramework\States\PossibleAction;
use Bga\GameFramework\StateType;
use Bga\GameFramework\UserException;
use Bga\Games\Duelly\Game;

class VolerVolant extends GameState
{
    public function __construct(protected Game $game)
    {
        parent::__construct($game, id: 35, type: StateType::ACTIVE_PLAYER);
    }

    public function getArgs(): array
    {
        $card = $this->game->bga->globals->get('current_card');
        $cardColor = $this->game->getCardColor($card['type']);
        $targets = $this->game->getVolerTargets($cardColor);

        return [
            'card' => $card,
            'cardColor' => $cardColor,
            'targets' => $targets,
            'hasTargets' => !empty($targets),
        ];
    }

    #[PossibleAction]
    public function actVolerVolant(int $volant_id): string
    {
        $playerId = (int) $this->game->getActivePlayerId();
        $card = $this->game->bga->globals->get('current_card');
        $cardColor = $this->game->getCardColor($card['type']);

        // Validate
        $targets = $this->game->getVolerTargets($cardColor);
        $valid = false;
        $targetPiece = null;
        foreach ($targets as $t) {
            if ((int) $t['id'] === $volant_id) {
                $valid = true;
                $targetPiece = $t;
                break;
            }
        }
        if (!$valid) {
            throw new UserException('Invalid volant to steal');
        }

        // Remove the volant
        $this->game->DbQuery("DELETE FROM duelly_board WHERE id = $volant_id");

        $this->game->cards->moveCard((int) $card['id'], 'discard');
        // $this->game->bga->playerStats->inc('volants_stolen', 1, $playerId);

        $this->game->bga->notify->all('volantStolen', clienttranslate('${player_name} steals a ${color} volant'), [
            'player_id' => $playerId,
            'player_name' => $this->game->getPlayerNameById($playerId),
            'color' => $cardColor,
            'volant_id' => $volant_id,
            'row' => (int) $targetPiece['row'],
            'col' => (int) $targetPiece['col'],
            'card' => $card,
        ]);

        // No blocker action after Voler
        return NextPlayer::class;
    }

    /**
     * Fallback: if no targets, place a volant of the card's color.
     */
    #[PossibleAction]
    public function actFallbackPlace(int $row, int $col): string
    {
        $playerId = (int) $this->game->getActivePlayerId();
        $card = $this->game->bga->globals->get('current_card');
        $cardColor = $this->game->getCardColor($card['type']);

        if (!$this->game->isPositionFree($row, $col)) {
            throw new UserException('Position is occupied');
        }

        $this->game->DbQuery(sprintf(
            "INSERT INTO duelly_board (`row`, `col`, piece_type, piece_color) VALUES (%d, %d, '%s', '%s')",
            $row,
            $col,
            Game::PIECE_VOLANT,
            $cardColor,
        ));

        $this->game->cards->moveCard((int) $card['id'], 'discard');
        // $this->game->bga->playerStats->inc('volants_placed', 1, $playerId);

        $this->game->bga->notify->all('volantPlaced', clienttranslate('${player_name} places a ${color} volant (nothing to steal)'), [
            'player_id' => $playerId,
            'player_name' => $this->game->getPlayerNameById($playerId),
            'color' => $cardColor,
            'row' => $row,
            'col' => $col,
            'card' => $card,
        ]);

        $winner = $this->game->checkWin();
        if ($winner !== null) {
            $winnerId = $this->game->getPlayerIdByGameColor($winner);
            $this->game->bga->playerScore->set($winnerId, 1);
            return EndScore::class;
        }

        $playerColor = $this->game->getPlayerGameColor($playerId);
        if ($cardColor !== $playerColor && !empty($this->game->getAvailableBlockers())) {
            $this->game->bga->globals->set('needs_blocker_action', true);
            return MoveBlocker::class;
        }

        return NextPlayer::class;
    }

    public function zombie(int $playerId): string
    {
        $args = $this->getArgs();
        if (!$args['hasTargets']) {
            $free = $this->game->getFreePositions();
            if (!empty($free)) {
                $pos = $free[array_rand($free)];
                return $this->actFallbackPlace((int) $pos['row'], (int) $pos['col']);
            }
            return NextPlayer::class;
        }
        $target = $args['targets'][array_rand($args['targets'])];
        return $this->actVolerVolant((int) $target['id']);
    }
}
