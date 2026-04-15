<?php
declare(strict_types=1);

namespace Bga\Games\Duelly\States;

use Bga\GameFramework\StateType;
use Bga\GameFramework\States\GameState;
use Bga\Games\Duelly\Game;

class NextPlayer extends GameState
{
    function __construct(protected Game $game)
    {
        parent::__construct($game, id: 90, type: StateType::GAME, updateGameProgression: true);
    }

    public function onEnteringState(int $activePlayerId): mixed
    {
        $this->game->giveExtraTime($activePlayerId);
        $this->game->activeNextPlayer();
        return DrawCard::class;
    }
}
