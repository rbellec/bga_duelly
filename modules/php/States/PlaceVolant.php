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

        $this->game->bga->notify->all('volantPlaced', clienttranslate('${player_name} places a ${color_label} volant'), [
            'i18n' => ['color_label'],
            'player_id' => $playerId,
            'player_name' => $this->game->getPlayerNameById($playerId),
            'volant_id' => $volantId,
            'color' => $volantColor,
            'color_label' => $volantColor === Game::COLOR_RED ? clienttranslate('red') : clienttranslate('blue'),
            'row' => $row,
            'col' => $col,
            'card' => $card,
        ]);

        // Check for win [H11] — immediate, before blocker action
        $winner = $this->game->checkWin();
        if ($winner !== null) {
            $winnerId = $this->game->getPlayerIdByGameColor($winner);
            $this->game->bga->playerScore->set($winnerId, 1);
            return EndScore::class;
        }

        return $this->routeAfterPlacement($volantColor, $playerId, $cardAction === 'piocher');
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

    /**
     * Picks the next state after a successful, non-winning placement:
     * - opponent color placed + blockers available → MoveBlocker (piocher pending if applicable)
     * - piocher card → PiocherExtra
     * - otherwise → NextPlayer
     */
    private function routeAfterPlacement(string $volantColor, int $playerId, bool $isPiocher): string
    {
        $playerColor = $this->game->getPlayerGameColor($playerId);
        $needsBlocker = ($volantColor !== $playerColor);

        if ($needsBlocker && $this->game->getAvailableBlockers() !== []) {
            $this->game->bga->globals->set('needs_blocker_action', true);
            if ($isPiocher) {
                $this->game->bga->globals->set('pending_piocher', true);
            }
            return MoveBlocker::class;
        }

        if ($isPiocher) {
            return PiocherExtra::class;
        }

        return NextPlayer::class;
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
