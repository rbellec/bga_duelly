<?php

declare(strict_types=1);

namespace Bga\Games\Duelly\States;

use Bga\GameFramework\States\GameState;
use Bga\GameFramework\StateType;
use Bga\Games\Duelly\Game;

class DrawCard extends GameState
{
    public function __construct(protected Game $game)
    {
        parent::__construct($game, id: 10, type: StateType::GAME);
    }

    public function onEnteringState(int $activePlayerId): mixed
    {
        // TODO: re-enable when stats work — $this->game->bga->tableStats->inc('turns_number', 1);

        // Check if grid is full → match nul [H12]
        if ($this->game->isGridFull()) {
            return EndScore::class;
        }

        // River variant: the player picks a card from the river / deck / saved
        if ($this->game->isRiverMode()) {
            return ChooseFromRiver::class;
        }

        // Draw a card from the deck
        $card = $this->game->cards->pickCardForLocation('deck', 'drawn');

        // Check if player has a saved card (from Piocher)
        $savedCardId = $this->game->getObjectFromDB(
            "SELECT saved_card_id FROM player WHERE player_id = {$activePlayerId}",
        )['saved_card_id'];

        // Store the drawn card
        $this->game->bga->globals->set('current_card', $card);

        // Notify drawn card
        $this->game->bga->notify->all('cardDrawn', clienttranslate('${player_name} draws a card'), [
            'player_id' => $activePlayerId,
            'player_name' => $this->game->getPlayerNameById($activePlayerId),
            'card' => $card,
            'deckCount' => $this->game->cards->countCardInLocation('deck'),
        ]);

        if ($savedCardId) {
            // Player has a saved card — must choose which to play
            return ChooseCard::class;
        }

        // Otherwise, play the drawn card directly
        return self::resolveCard($card);
    }

    /**
     * Determine which state to go to based on card type.
     */
    public static function resolveCard(array $card): string
    {
        $cardType = $card['type'];
        $action = explode('_', (string) $cardType)[0];

        return match ($action) {
            'volant' => PlaceVolant::class,
            'coller' => PlaceColler::class,
            'deplacer' => DeplacerVolant::class,
            'voler' => VolerVolant::class,
            'piocher' => PlaceVolant::class, // Piocher also places a volant first
            default => PlaceVolant::class,
        };
    }
}
