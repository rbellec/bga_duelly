<?php

declare(strict_types=1);

namespace Bga\Games\Duelly\States;

use Bga\GameFramework\States\GameState;
use Bga\GameFramework\StateType;
use Bga\Games\Duelly\Game;

class PiocherExtra extends GameState
{
    public function __construct(protected Game $game)
    {
        parent::__construct($game, id: 45, type: StateType::GAME);
    }

    public function onEnteringState(int $activePlayerId): mixed
    {
        // Draw an extra card and save it for the player
        if ($this->game->cards->countCardInLocation('deck') === 0) {
            return NextPlayer::class;
        }

        $extraCard = $this->game->cards->pickCardForLocation('deck', 'saved');

        // Save the card ID on the player
        $this->game->DbQuery(
            "UPDATE player SET saved_card_id = {$extraCard['id']} WHERE player_id = $activePlayerId",
        );

        // Notify only the active player about their saved card
        $this->game->bga->notify->player($activePlayerId, 'cardSaved', clienttranslate('You draw an extra card and keep it'), [
            'card' => $extraCard,
        ]);

        // Notify all about the action (without revealing the card)
        $this->game->bga->notify->all('piocherExtra', clienttranslate('${player_name} draws an extra card'), [
            'player_id' => $activePlayerId,
            'player_name' => $this->game->getPlayerNameById($activePlayerId),
            'deckCount' => $this->game->cards->countCardInLocation('deck'),
        ]);

        return NextPlayer::class;
    }
}
