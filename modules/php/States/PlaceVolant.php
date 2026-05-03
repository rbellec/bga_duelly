<?php

declare(strict_types=1);

namespace Bga\Games\Duelly\States;

use Bga\GameFramework\States\GameState;
use Bga\GameFramework\States\PossibleAction;
use Bga\GameFramework\StateType;
use Bga\GameFramework\UserException;
use Bga\Games\Duelly\Game;

class PlaceVolant extends GameState
{
    public function __construct(protected Game $game)
    {
        parent::__construct(
            $game,
            id: 20,
            type: StateType::ACTIVE_PLAYER,
            description: clienttranslate('${actplayer} must place a volant'),
            descriptionMyTurn: clienttranslate('${you} must place a volant'),
        );
    }

    public function getArgs(): array
    {
        $card = $this->game->bga->globals->get('current_card');
        $cardColor = $this->game->getCardColor($card['type']);
        $isBlack = ($cardColor === null);

        return [
            'card' => $card,
            'cardColor' => $cardColor,
            'isBlack' => $isBlack,
            'freePositions' => $this->game->getFreePositions(),
        ];
    }

    #[PossibleAction]
    public function actPlaceVolant(int $row, int $col, string $chosenColor): string
    {
        $playerId = (int) $this->game->getActivePlayerId();
        $card = $this->game->bga->globals->get('current_card');
        $cardColor = $this->game->getCardColor($card['type']);
        $cardAction = $this->game->getCardAction($card['type']);

        $volantColor = $this->resolveVolantColor($cardColor, $chosenColor);
        $this->game->assertPositionInBoundsAndFree($row, $col);

        $volantId = $this->game->placeVolant($row, $col, $volantColor);
        $this->game->cards->moveCard((int) $card['id'], 'discard');
        $this->game->bga->playerStats->inc('volants_placed', 1, $playerId);
        if ($cardColor === null) {
            $playerColor = $this->game->getPlayerGameColor($playerId);
            $blackStat = ($volantColor === $playerColor) ? 'black_volants_own' : 'black_volants_opponent';
            $this->game->bga->playerStats->inc($blackStat, 1, $playerId);
        }

        $this->game->notifyVolantPlaced(
            $playerId,
            $volantId,
            $volantColor,
            $row,
            $col,
            $card,
            clienttranslate('${player_name} places a ${color_label} volant'),
        );

        if ($end = $this->game->resolveWinIfAny()) {
            return $end;
        }

        return $this->game->routeAfterPlacement($playerId, $volantColor, $cardAction === 'piocher');
    }

    /**
     * Red/blue cards force the volant color; black cards require the player's chosen color.
     */
    private function resolveVolantColor(?string $cardColor, string $chosenColor): string
    {
        if ($cardColor !== null) {
            return $cardColor;
        }
        if ($chosenColor !== Game::COLOR_RED && $chosenColor !== Game::COLOR_BLUE) {
            throw new UserException(clienttranslate('Invalid color choice'));
        }
        return $chosenColor;
    }

    public function zombie(int $playerId): string
    {
        $args = $this->getArgs();
        $freePositions = $args['freePositions'];
        if (empty($freePositions)) {
            return NextPlayer::class;
        }
        $pos = $freePositions[array_rand($freePositions)];
        $color = $args['cardColor'] ?? Game::COLOR_RED;
        return $this->actPlaceVolant((int) $pos['row'], (int) $pos['col'], $color);
    }
}
