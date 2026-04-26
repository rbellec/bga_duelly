<?php

declare(strict_types=1);

namespace Bga\Games\Duelly\States;

use Bga\GameFramework\States\GameState;
use Bga\GameFramework\StateType;
use Bga\Games\Duelly\Game;

class NextPlayer extends GameState
{
    public function __construct(protected Game $game)
    {
        parent::__construct($game, id: 90, type: StateType::GAME, updateGameProgression: true);
    }

    public function onEnteringState(int $activePlayerId): mixed
    {
        // River variant: refill face-up cards at end of turn
        if ($this->game->isRiverMode()) {
            $added = $this->game->refillRiver();
            if (!empty($added)) {
                $this->game->bga->notify->all('riverRefilled', '', [
                    'river' => $this->game->getRiverCards(),
                    'deckCount' => $this->game->cards->countCardInLocation('deck'),
                ]);
            }
        }

        $this->game->giveExtraTime($activePlayerId);
        $this->game->activeNextPlayer();
        return DrawCard::class;
    }
}
