<?php

declare(strict_types=1);

/**
 * Stubs minimaux du framework BGA (nouveau framework 2025+).
 * Permet à PHPStan d'analyser le code Duelly sans avoir le framework en local.
 *
 * À étendre au fur et à mesure que de nouveaux symboles sont utilisés.
 */

namespace Bga\GameFramework {

    /**
     * @property-read \Bga\GameFramework\Components\Globals $globals
     * @property-read \Bga\GameFramework\Components\TableStats $tableStats
     * @property-read \Bga\GameFramework\Components\PlayerStats $playerStats
     * @property-read \Bga\GameFramework\Components\TableOptions $tableOptions
     */
    class BgaContext
    {
    }

    abstract class Table
    {
        /** @var BgaContext */
        protected $bga;

        public function __construct() {}
        protected function initTable(): void {}
        protected function setupNewGame(array $players, array $options = []): mixed { return null; }
        public function getAllDatas(int $currentPlayerId): array { return []; }
        public function getGameProgression(): int { return 0; }

        protected function getActivePlayerId(): int { return 0; }
        protected function getCurrentPlayerId(): int { return 0; }
        protected function getGameinfos(): array { return []; }
        protected function getPlayersBasicInfos(): array { return []; }
        protected function getPlayersNumber(): int { return 0; }

        /** @return array<string,mixed>|null */
        protected function getObjectFromDB(string $sql): ?array { return null; }
        /** @return array<int|string,array<string,mixed>|mixed> */
        protected function getCollectionFromDb(string $sql): array { return []; }
        /** @return list<array<string,mixed>> */
        protected function getObjectListFromDB(string $sql): array { return []; }
        protected function getUniqueValueFromDB(string $sql): mixed { return null; }
        protected function DbQuery(string $sql): void {}
        protected function DbGetLastId(): int { return 0; }

        protected function notifyAllPlayers(string $type, string $message, array $args = []): void {}
        protected function notifyPlayer(int $playerId, string $type, string $message, array $args = []): void {}

        protected function giveExtraTime(int $playerId, ?int $specificTime = null): void {}

        public function gamestate(): \Bga\GameFramework\GameStateController { return new \Bga\GameFramework\GameStateController(); }
    }

    class UserException extends \Exception
    {
    }

    class StateType
    {
        public const GAME = 'game';
        public const ACTIVE_PLAYER = 'activePlayer';
        public const MULTIPLE_ACTIVE_PLAYER = 'multipleActivePlayer';
        public const MANAGER = 'manager';
    }

    class GameStateController
    {
        public function nextState(string $transition): void {}
        public function jumpToState(int $stateId): void {}
        public function setActivePlayer(int $playerId): void {}
        public function changeActivePlayer(int $playerId): void {}
    }
}

namespace Bga\GameFramework\States {

    abstract class GameState
    {
        public function __construct() {}
        public function getId(): int { return 0; }
        public function getName(): string { return ''; }
        public function getType(): string { return ''; }
        public function onEnteringState(int $activePlayerId): mixed { return null; }
        public function getArgs(): array { return []; }
        public function getPossibleActions(): array { return []; }
    }

    /**
     * @Attribute(Attribute::TARGET_METHOD)
     */
    #[\Attribute(\Attribute::TARGET_METHOD)]
    class PossibleAction
    {
        public function __construct(public string $name = '') {}
    }
}

namespace Bga\GameFramework\Components {

    class Globals
    {
        public function set(string $key, mixed $value): void {}
        public function get(string $key, mixed $default = null): mixed { return $default; }
        public function inc(string $key, int $delta = 1): int { return 0; }
        public function has(string $key): bool { return false; }
    }

    class TableStats
    {
        public function init(string $name, mixed $value): void {}
        public function set(string $name, mixed $value): void {}
        public function get(string $name): mixed { return null; }
        public function inc(string $name, int $delta = 1): void {}
    }

    class PlayerStats
    {
        public function init(string $name, mixed $value, bool $updateTableStat = false): void {}
        public function set(string $name, mixed $value, int $playerId): void {}
        public function get(string $name, int $playerId): mixed { return null; }
        public function inc(string $name, int $delta, int $playerId, bool $updateTableStat = false): void {}
    }

    class TableOptions
    {
        public function get(string $key): mixed { return null; }
    }
}
