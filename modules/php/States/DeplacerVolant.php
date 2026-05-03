<?php

declare(strict_types=1);

namespace Bga\Games\Duelly\States;

use Bga\GameFramework\States\GameState;
use Bga\GameFramework\States\PossibleAction;
use Bga\GameFramework\StateType;
use Bga\GameFramework\UserException;
use Bga\Games\Duelly\Game;

class DeplacerVolant extends GameState
{
    public function __construct(protected Game $game)
    {
        parent::__construct(
            $game,
            id: 30,
            type: StateType::ACTIVE_PLAYER,
            description: clienttranslate('${actplayer} must move a volant'),
            descriptionMyTurn: clienttranslate('${you} must move a volant'),
        );
    }

    public function getArgs(): array
    {
        $card = $this->game->bga->globals->get('current_card');
        $cardColor = $this->game->getCardColor($card['type']);
        $moves = $this->game->getDeplacerMoves($cardColor);

        return [
            'card' => $card,
            'cardColor' => $cardColor,
            'moves' => $moves,
            'hasMoves' => $moves !== [],
        ];
    }

    #[PossibleAction]
    public function actDeplacerVolant(int $volant_id, int $row, int $col): string
    {
        $playerId = (int) $this->game->getActivePlayerId();
        $card = $this->game->bga->globals->get('current_card');
        $cardColor = $this->game->getCardColor($card['type']);

        // Validate
        $moves = $this->game->getDeplacerMoves($cardColor);
        if (!isset($moves[$volant_id])) {
            throw new UserException(clienttranslate('Invalid volant to move'));
        }

        $validDest = false;
        foreach ($moves[$volant_id] as $dest) {
            if ((int) $dest['row'] === $row && (int) $dest['col'] === $col) {
                $validDest = true;
                break;
            }
        }
        if (!$validDest) {
            throw new UserException(clienttranslate('Invalid destination'));
        }

        // Get old position for notification
        $volant = $this->game->getObjectFromDB("SELECT `row`, `col` FROM duelly_board WHERE id = $volant_id");

        // Move the volant
        $this->game->DbQuery(
            "UPDATE duelly_board SET `row` = $row, `col` = $col WHERE id = $volant_id",
        );

        $this->game->cards->moveCard((int) $card['id'], 'discard');
        $this->game->bga->playerStats->inc('volants_moved', 1, $playerId);

        $this->game->bga->notify->all('volantMoved', clienttranslate('${player_name} moves a ${color_label} volant'), [
            'i18n' => ['color_label'],
            'player_id' => $playerId,
            'player_name' => $this->game->getPlayerNameById($playerId),
            'color' => $cardColor,
            'color_label' => $cardColor === Game::COLOR_RED ? clienttranslate('red') : clienttranslate('blue'),
            'volant_id' => $volant_id,
            'fromRow' => (int) $volant['row'],
            'fromCol' => (int) $volant['col'],
            'toRow' => $row,
            'toCol' => $col,
            'card' => $card,
        ]);

        if ($end = $this->game->resolveWinIfAny()) {
            return $end;
        }

        return NextPlayer::class;
    }

    /**
     * Fallback: if no moves possible, place a volant of the card's color instead.
     */
    #[PossibleAction]
    public function actFallbackPlace(int $row, int $col): string
    {
        return $this->game->performFallbackPlacement(
            (int) $this->game->getActivePlayerId(),
            $row,
            $col,
            clienttranslate('${player_name} places a ${color_label} volant (no move possible)'),
        );
    }

    public function zombie(int $playerId): string
    {
        $args = $this->getArgs();
        if (!$args['hasMoves']) {
            $free = $this->game->getFreePositions();
            if ($free !== []) {
                $pos = $free[array_rand($free)];
                return $this->actFallbackPlace((int) $pos['row'], (int) $pos['col']);
            }
            return NextPlayer::class;
        }
        $volantId = array_rand($args['moves']);
        $dests = $args['moves'][$volantId];
        $dest = $dests[array_rand($dests)];
        return $this->actDeplacerVolant($volantId, (int) $dest['row'], (int) $dest['col']);
    }
}
