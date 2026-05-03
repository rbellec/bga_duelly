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
        parent::__construct(
            $game,
            id: 40,
            type: StateType::ACTIVE_PLAYER,
            description: clienttranslate('${actplayer} must move a blocker'),
            descriptionMyTurn: clienttranslate('${you} must move a blocker'),
        );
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
        $blockerPiece = $this->findBlocker($blocker_id);
        $this->game->assertPositionInBoundsAndFree($row, $col);

        // Move the blocker; the returned IDs are blockers reverted to light [H4]
        $revertedIds = $this->game->moveBlocker($blocker_id, $row, $col);
        $this->game->bga->playerStats->inc('blockers_moved', 1, $playerId);

        $this->game->bga->notify->all('blockerMoved', clienttranslate('${player_name} moves a blocker'), [
            'player_id' => $playerId,
            'player_name' => $this->game->getPlayerNameById($playerId),
            'blocker_id' => $blocker_id,
            'fromRow' => (int) $blockerPiece['row'],
            'fromCol' => (int) $blockerPiece['col'],
            'toRow' => $row,
            'toCol' => $col,
            'revertedIds' => $revertedIds,
        ]);

        $this->game->bga->globals->set('needs_blocker_action', false);

        // Resume a pending Piocher draw if this MoveBlocker was triggered mid-piocher
        if ($this->game->bga->globals->get('pending_piocher')) {
            $this->game->bga->globals->set('pending_piocher', false);
            return PiocherExtra::class;
        }

        return NextPlayer::class;
    }

    /**
     * Returns the available blocker matching $blockerId, or throws if not movable.
     *
     * @return array<string, mixed>
     */
    private function findBlocker(int $blockerId): array
    {
        foreach ($this->game->getAvailableBlockers() as $b) {
            if ((int) $b['id'] === $blockerId) {
                return $b;
            }
        }
        throw new UserException(clienttranslate('Invalid blocker'));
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
