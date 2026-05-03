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

        $this->game->bga->notify->all('volantPlaced', clienttranslate('${player_name} sticks a ${color_label} volant'), [
            'i18n' => ['color_label'],
            'player_id' => $playerId,
            'player_name' => $this->game->getPlayerNameById($playerId),
            'volant_id' => $volantId,
            'color' => $cardColor,
            'color_label' => $cardColor === Game::COLOR_RED ? clienttranslate('red') : clienttranslate('blue'),
            'row' => $row,
            'col' => $col,
            'card' => $card,
        ]);

        // Check win [H11] — immediate, before blocker
        $winner = $this->game->checkWin();
        if ($winner !== null) {
            $winnerId = $this->game->getPlayerIdByGameColor($winner);
            $this->game->bga->playerScore->set($winnerId, 1);
            return EndScore::class;
        }

        // Blocker action if placed opponent's color
        $playerColor = $this->game->getPlayerGameColor($playerId);
        $needsBlocker = ($cardColor !== $playerColor);

        if ($needsBlocker && $this->game->getAvailableBlockers() !== []) {
            $this->game->bga->globals->set('needs_blocker_action', true);
            return MoveBlocker::class;
        }

        return NextPlayer::class;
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
