<?php

declare(strict_types=1);

namespace Bga\Games\Duelly\States;

use Bga\GameFramework\States\GameState;
use Bga\GameFramework\States\PossibleAction;
use Bga\GameFramework\StateType;
use Bga\GameFramework\UserException;
use Bga\Games\Duelly\Game;

class ChooseFromRiver extends GameState
{
    public function __construct(protected Game $game)
    {
        parent::__construct(
            $game,
            id: 12,
            type: StateType::ACTIVE_PLAYER,
            description: clienttranslate('${actplayer} must choose a card'),
            descriptionMyTurn: clienttranslate('${you} must choose a card from the river, the deck, or your saved card'),
        );
    }

    public function getArgs(): array
    {
        $playerId = (int) $this->game->getActivePlayerId();
        $savedCardId = (int) $this->game->getObjectFromDB(
            "SELECT saved_card_id FROM player WHERE player_id = $playerId",
        )['saved_card_id'];
        $savedCard = $savedCardId !== 0 ? $this->game->cards->getCard($savedCardId) : null;

        return [
            'river' => $this->game->getRiverCards(),
            'savedCard' => $savedCard,
            'hiddenAvailable' => $this->game->cards->countCardInLocation('deck') > 0,
        ];
    }

    #[PossibleAction]
    public function actChooseFromRiver(string $source, int $card_id = 0): string
    {
        $playerId = (int) $this->game->getActivePlayerId();

        $chosenCard = match ($source) {
            'river' => $this->takeFromRiver($card_id),
            'hidden' => $this->takeFromDeck(),
            'saved' => $this->takeSaved($playerId, $card_id),
            default => throw new UserException(clienttranslate('Invalid card source')),
        };

        $this->game->bga->globals->set('current_card', $chosenCard);

        $this->game->bga->notify->all('cardDrawn', clienttranslate('${player_name} plays a card'), [
            'player_id' => $playerId,
            'player_name' => $this->game->getPlayerNameById($playerId),
            'card' => $chosenCard,
            'source' => $source,
            'deckCount' => $this->game->cards->countCardInLocation('deck'),
            'river' => $this->game->getRiverCards(),
        ]);

        return DrawCard::resolveCard($chosenCard);
    }

    private function takeFromRiver(int $cardId): array
    {
        $card = $this->game->cards->getCard($cardId);
        if (!$card || $card['location'] !== 'river') {
            throw new UserException(clienttranslate('Card is not in the river'));
        }
        $this->game->cards->moveCard($cardId, 'drawn');
        return $card;
    }

    private function takeFromDeck(): array
    {
        if ($this->game->cards->countCardInLocation('deck') === 0) {
            throw new UserException(clienttranslate('Deck is empty'));
        }
        return $this->game->cards->pickCardForLocation('deck', 'drawn');
    }

    private function takeSaved(int $playerId, int $cardId): array
    {
        $savedCardId = (int) $this->game->getObjectFromDB(
            "SELECT saved_card_id FROM player WHERE player_id = $playerId",
        )['saved_card_id'];
        if (!$savedCardId || $savedCardId !== $cardId) {
            throw new UserException(clienttranslate('No such saved card'));
        }
        $this->game->DbQuery("UPDATE player SET saved_card_id = NULL WHERE player_id = $playerId");
        $this->game->cards->moveCard($savedCardId, 'drawn');
        return $this->game->cards->getCard($savedCardId);
    }

    public function zombie(int $playerId): string
    {
        $river = $this->game->getRiverCards();
        if ($river !== []) {
            return $this->actChooseFromRiver('river', (int) $river[0]['id']);
        }
        if ($this->game->cards->countCardInLocation('deck') > 0) {
            return $this->actChooseFromRiver('hidden');
        }
        $savedCardId = (int) $this->game->getObjectFromDB(
            "SELECT saved_card_id FROM player WHERE player_id = $playerId",
        )['saved_card_id'];
        if ($savedCardId !== 0) {
            return $this->actChooseFromRiver('saved', $savedCardId);
        }
        return NextPlayer::class;
    }
}
