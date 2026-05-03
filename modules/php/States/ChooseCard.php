<?php

declare(strict_types=1);

namespace Bga\Games\Duelly\States;

use Bga\GameFramework\States\GameState;
use Bga\GameFramework\States\PossibleAction;
use Bga\GameFramework\StateType;
use Bga\GameFramework\UserException;
use Bga\Games\Duelly\Game;

class ChooseCard extends GameState
{
    public function __construct(protected Game $game)
    {
        parent::__construct(
            $game,
            id: 15,
            type: StateType::ACTIVE_PLAYER,
            description: clienttranslate('${actplayer} must choose which card to play'),
            descriptionMyTurn: clienttranslate('${you} must choose which card to play'),
        );
    }

    public function getArgs(): array
    {
        $playerId = $this->game->getActivePlayerId();
        $drawnCard = $this->game->bga->globals->get('current_card');
        $savedCardId = (int) $this->game->getObjectFromDB(
            "SELECT saved_card_id FROM player WHERE player_id = $playerId",
        )['saved_card_id'];
        $savedCard = $this->game->cards->getCard($savedCardId);

        return [
            'drawnCard' => $drawnCard,
            'savedCard' => $savedCard,
        ];
    }

    #[PossibleAction]
    public function actChooseCard(int $card_id): string
    {
        $playerId = (int) $this->game->getActivePlayerId();
        $drawnCard = $this->game->bga->globals->get('current_card');
        $savedCardId = (int) $this->game->getObjectFromDB(
            "SELECT saved_card_id FROM player WHERE player_id = $playerId",
        )['saved_card_id'];

        if ($card_id === (int) $drawnCard['id']) {
            // Play drawn card, put saved card back to bottom of deck
            $this->game->cards->insertCardOnExtremePosition($savedCardId, 'deck', false);
            $this->game->DbQuery("UPDATE player SET saved_card_id = NULL WHERE player_id = $playerId");
            $chosenCard = $drawnCard;
        } elseif ($card_id === $savedCardId) {
            // Play saved card, put drawn card back to bottom of deck
            $this->game->cards->insertCardOnExtremePosition((int) $drawnCard['id'], 'deck', false);
            $this->game->DbQuery("UPDATE player SET saved_card_id = NULL WHERE player_id = $playerId");
            $chosenCard = $this->game->cards->getCard($savedCardId);
            $this->game->bga->playerStats->inc('saved_card_used', 1, $playerId);
        } else {
            throw new UserException(clienttranslate('Invalid card choice'));
        }

        // Move chosen card to "drawn" location
        $this->game->cards->moveCard($card_id, 'drawn');
        $this->game->bga->globals->set('current_card', $chosenCard);

        $this->game->bga->notify->all('cardChosen', clienttranslate('${player_name} chooses a card to play'), [
            'player_id' => $playerId,
            'player_name' => $this->game->getPlayerNameById($playerId),
            'card' => $chosenCard,
        ]);

        return DrawCard::resolveCard($chosenCard);
    }

    public function zombie(int $playerId): string
    {
        // Zombie plays the drawn card
        $drawnCard = $this->game->bga->globals->get('current_card');
        return $this->actChooseCard((int) $drawnCard['id']);
    }
}
