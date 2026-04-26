<?php

declare(strict_types=1);

namespace Bga\Games\Duelly\States;

use Bga\GameFramework\States\GameState;
use Bga\GameFramework\States\PossibleAction;
use Bga\GameFramework\StateType;
use Bga\GameFramework\UserException;
use Bga\Games\Duelly\Game;

class DeplacerVolant extends GameState
{
    public function __construct(protected Game $game)
    {
        parent::__construct($game, id: 30, type: StateType::ACTIVE_PLAYER);
    }

    public function getArgs(): array
    {
        $card = $this->game->bga->globals->get('current_card');
        $cardColor = $this->game->getCardColor($card['type']);
        $moves = $this->game->getDeplacerMoves($cardColor);

        return [
            'card' => $card,
            'cardColor' => $cardColor,
            'moves' => $moves,
            'hasMoves' => !empty($moves),
        ];
    }

    #[PossibleAction]
    public function actDeplacerVolant(int $volant_id, int $row, int $col): string
    {
        $playerId = (int) $this->game->getActivePlayerId();
        $card = $this->game->bga->globals->get('current_card');
        $cardColor = $this->game->getCardColor($card['type']);

        // Validate
        $moves = $this->game->getDeplacerMoves($cardColor);
        if (!isset($moves[$volant_id])) {
            throw new UserException('Invalid volant to move');
        }

        $validDest = false;
        foreach ($moves[$volant_id] as $dest) {
            if ((int) $dest['row'] === $row && (int) $dest['col'] === $col) {
                $validDest = true;
                break;
            }
        }
        if (!$validDest) {
            throw new UserException('Invalid destination');
        }

        // Get old position for notification
        $volant = $this->game->getObjectFromDB("SELECT `row`, `col` FROM duelly_board WHERE id = $volant_id");

        // Move the volant
        $this->game->DbQuery(
            "UPDATE duelly_board SET `row` = $row, `col` = $col WHERE id = $volant_id",
        );

        $this->game->cards->moveCard((int) $card['id'], 'discard');
        // $this->game->bga->playerStats->inc('volants_moved', 1, $playerId);

        $this->game->bga->notify->all('volantMoved', clienttranslate('${player_name} moves a ${color} volant'), [
            'player_id' => $playerId,
            'player_name' => $this->game->getPlayerNameById($playerId),
            'color' => $cardColor,
            'volant_id' => $volant_id,
            'fromRow' => (int) $volant['row'],
            'fromCol' => (int) $volant['col'],
            'toRow' => $row,
            'toCol' => $col,
            'card' => $card,
        ]);

        // No blocker action after Déplacer
        // Check win [H11]
        $winner = $this->game->checkWin();
        if ($winner !== null) {
            $winnerId = $this->game->getPlayerIdByGameColor($winner);
            $this->game->bga->playerScore->set($winnerId, 1);
            return EndScore::class;
        }

        return NextPlayer::class;
    }

    /**
     * Fallback: if no moves possible, place a volant of the card's color instead.
     */
    #[PossibleAction]
    public function actFallbackPlace(int $row, int $col): string
    {
        $playerId = (int) $this->game->getActivePlayerId();
        $card = $this->game->bga->globals->get('current_card');
        $cardColor = $this->game->getCardColor($card['type']);

        if (!$this->game->isPositionFree($row, $col)) {
            throw new UserException('Position is occupied');
        }

        $this->game->DbQuery(sprintf(
            "INSERT INTO duelly_board (`row`, `col`, piece_type, piece_color) VALUES (%d, %d, '%s', '%s')",
            $row,
            $col,
            Game::PIECE_VOLANT,
            $cardColor,
        ));

        $this->game->cards->moveCard((int) $card['id'], 'discard');
        // $this->game->bga->playerStats->inc('volants_placed', 1, $playerId);

        $this->game->bga->notify->all('volantPlaced', clienttranslate('${player_name} places a ${color} volant (no move possible)'), [
            'player_id' => $playerId,
            'player_name' => $this->game->getPlayerNameById($playerId),
            'color' => $cardColor,
            'row' => $row,
            'col' => $col,
            'card' => $card,
        ]);

        $winner = $this->game->checkWin();
        if ($winner !== null) {
            $winnerId = $this->game->getPlayerIdByGameColor($winner);
            $this->game->bga->playerScore->set($winnerId, 1);
            return EndScore::class;
        }

        // Blocker action if placed opponent's color
        $playerColor = $this->game->getPlayerGameColor($playerId);
        if ($cardColor !== $playerColor && !empty($this->game->getAvailableBlockers())) {
            $this->game->bga->globals->set('needs_blocker_action', true);
            return MoveBlocker::class;
        }

        return NextPlayer::class;
    }

    public function zombie(int $playerId): string
    {
        $args = $this->getArgs();
        if (!$args['hasMoves']) {
            $free = $this->game->getFreePositions();
            if (!empty($free)) {
                $pos = $free[array_rand($free)];
                return $this->actFallbackPlace((int) $pos['row'], (int) $pos['col']);
            }
            return NextPlayer::class;
        }
        $volantId = array_rand($args['moves']);
        $dests = $args['moves'][$volantId];
        $dest = $dests[array_rand($dests)];
        return $this->actDeplacerVolant($volantId, (int) $dest['row'], (int) $dest['col']);
    }
}
