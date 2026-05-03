<?php

declare(strict_types=1);

namespace Bga\Games\Duelly\States;

use Bga\GameFramework\States\GameState;
use Bga\GameFramework\States\PossibleAction;
use Bga\GameFramework\StateType;
use Bga\GameFramework\UserException;
use Bga\Games\Duelly\Game;

class PlaceColler extends GameState
{
    public function __construct(protected Game $game)
    {
        parent::__construct(
            $game,
            id: 25,
            type: StateType::ACTIVE_PLAYER,
            description: clienttranslate('${actplayer} must stick a volant'),
            descriptionMyTurn: clienttranslate('${you} must stick a volant adjacent to an opposite-colored volant'),
        );
    }

    public function getArgs(): array
    {
        $card = $this->game->bga->globals->get('current_card');
        $cardColor = $this->game->getCardColor($card['type']);
        $collerPositions = $this->game->getCollerPositions($cardColor);

        // Fallback: if no valid coller position, use all free positions
        if ($collerPositions === []) {
            $collerPositions = $this->game->getFreePositions();
        }

        return [
            'card' => $card,
            'cardColor' => $cardColor,
            'validPositions' => $collerPositions,
        ];
    }

    #[PossibleAction]
    public function actPlaceColler(int $row, int $col): string
    {
        $playerId = (int) $this->game->getActivePlayerId();
        $card = $this->game->bga->globals->get('current_card');
        $cardColor = $this->game->getCardColor($card['type']);

        // Validate position
        $args = $this->getArgs();
        $valid = false;
        foreach ($args['validPositions'] as $pos) {
            if ((int) $pos['row'] === $row && (int) $pos['col'] === $col) {
                $valid = true;
                break;
            }
        }
        if (!$valid) {
            throw new UserException(clienttranslate('Invalid position for Coller'));
        }

        // Place the volant
        $volantId = $this->game->placeVolant($row, $col, $cardColor);

        $this->game->cards->moveCard((int) $card['id'], 'discard');
        $this->game->bga->playerStats->inc('volants_placed', 1, $playerId);

        $this->game->notifyVolantPlaced(
            $playerId,
            $volantId,
            $cardColor,
            $row,
            $col,
            $card,
            clienttranslate('${player_name} sticks a ${color_label} volant'),
        );

        if ($end = $this->game->resolveWinIfAny()) {
            return $end;
        }

        return $this->game->routeAfterPlacement($playerId, $cardColor);
    }

    public function zombie(int $playerId): string
    {
        $args = $this->getArgs();
        $positions = $args['validPositions'];
        if (empty($positions)) {
            return NextPlayer::class;
        }
        $pos = $positions[array_rand($positions)];
        return $this->actPlaceColler((int) $pos['row'], (int) $pos['col']);
    }
}
