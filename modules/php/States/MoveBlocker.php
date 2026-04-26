<?php

declare(strict_types=1);

namespace Bga\Games\Duelly\States;

use Bga\GameFramework\States\GameState;
use Bga\GameFramework\States\PossibleAction;
use Bga\GameFramework\StateType;
use Bga\GameFramework\UserException;
use Bga\Games\Duelly\Game;

class MoveBlocker extends GameState
{
    public function __construct(protected Game $game)
    {
        parent::__construct($game, id: 40, type: StateType::ACTIVE_PLAYER);
    }

    public function getArgs(): array
    {
        return [
            'blockers' => $this->game->getAvailableBlockers(),
            'freePositions' => $this->game->getFreePositions(),
        ];
    }

    #[PossibleAction]
    public function actMoveBlocker(int $blocker_id, int $row, int $col): string
    {
        $playerId = (int) $this->game->getActivePlayerId();

        // Validate blocker
        $blockers = $this->game->getAvailableBlockers();
        $validBlocker = false;
        $blockerPiece = null;
        foreach ($blockers as $b) {
            if ((int) $b['id'] === $blocker_id) {
                $validBlocker = true;
                $blockerPiece = $b;
                break;
            }
        }
        if (!$validBlocker) {
            throw new UserException('Invalid blocker');
        }

        // Validate destination [H3] — any free cell on the board
        if ($row < 0 || $row >= Game::GRID_ROWS || $col < 0 || $col >= Game::GRID_COLS) {
            throw new UserException('Invalid position');
        }
        if (!$this->game->isPositionFree($row, $col)) {
            throw new UserException('Position is occupied');
        }

        // Get previous dark blocker ID before moving [H4]
        $previousDarkId = (int) $this->game->bga->globals->get('last_blocker_id');

        // Move the blocker
        $this->game->moveBlocker($blocker_id, $row, $col);
        // $this->game->bga->playerStats->inc('blockers_moved', 1, $playerId);

        $this->game->bga->notify->all('blockerMoved', clienttranslate('${player_name} moves a blocker'), [
            'player_id' => $playerId,
            'player_name' => $this->game->getPlayerNameById($playerId),
            'blocker_id' => $blocker_id,
            'fromRow' => (int) $blockerPiece['row'],
            'fromCol' => (int) $blockerPiece['col'],
            'toRow' => $row,
            'toCol' => $col,
            'previousDarkId' => $previousDarkId,
        ]);

        $this->game->bga->globals->set('needs_blocker_action', false);

        // Check if there's a pending Piocher action
        $pendingPiocher = $this->game->bga->globals->get('pending_piocher');
        if ($pendingPiocher) {
            $this->game->bga->globals->set('pending_piocher', false);
            return PiocherExtra::class;
        }

        return NextPlayer::class;
    }

    public function zombie(int $playerId): string
    {
        $args = $this->getArgs();
        $blockers = $args['blockers'];
        $freePositions = $args['freePositions'];
        if (empty($blockers) || empty($freePositions)) {
            return NextPlayer::class;
        }
        $blocker = $blockers[array_rand($blockers)];
        $pos = $freePositions[array_rand($freePositions)];
        return $this->actMoveBlocker((int) $blocker['id'], (int) $pos['row'], (int) $pos['col']);
    }
}
