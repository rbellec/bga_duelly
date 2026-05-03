<?php

declare(strict_types=1);

namespace Bga\Games\Duelly;

use RuntimeException;
use Bga\GameFramework\Components\Deck;
use Bga\GameFramework\Table;
use Bga\GameFramework\UserException;
use Bga\Games\Duelly\States\DrawCard;
use Bga\Games\Duelly\States\EndScore;
use Bga\Games\Duelly\States\MoveBlocker;
use Bga\Games\Duelly\States\NextPlayer;
use Bga\Games\Duelly\States\PiocherExtra;

class Game extends Table
{
    // Grid dimensions (7x7 = 49 intersections)
    public const GRID_ROWS = 7;
    public const GRID_COLS = 7;

    // Initial blocker positions [H2] — 3 blockers in horizontal line, center of grid
    public const INITIAL_BLOCKERS = [[3, 2], [3, 3], [3, 4]];

    // Piece types on the board
    public const PIECE_VOLANT = 'volant';
    public const PIECE_BLOCKER = 'blocker';

    // Colors
    public const COLOR_RED = 'red';
    public const COLOR_BLUE = 'blue';

    // Card types (used as card_type in Deck)
    public const CARD_VOLANT_RED = 'volant_red';
    public const CARD_VOLANT_BLUE = 'volant_blue';
    public const CARD_VOLANT_BLACK = 'volant_black';
    public const CARD_COLLER_RED = 'coller_red';
    public const CARD_COLLER_BLUE = 'coller_blue';
    public const CARD_DEPLACER_RED = 'deplacer_red';
    public const CARD_DEPLACER_BLUE = 'deplacer_blue';
    public const CARD_PIOCHER_RED = 'piocher_red';
    public const CARD_PIOCHER_BLUE = 'piocher_blue';
    public const CARD_VOLER_RED = 'voler_red';
    public const CARD_VOLER_BLUE = 'voler_blue';

    // Card distribution (64 cards total)
    public const CARD_DISTRIBUTION = [
        self::CARD_VOLANT_RED => 16,
        self::CARD_VOLANT_BLUE => 16,
        self::CARD_VOLANT_BLACK => 8,
        self::CARD_COLLER_RED => 3,
        self::CARD_COLLER_BLUE => 3,
        self::CARD_DEPLACER_RED => 4,
        self::CARD_DEPLACER_BLUE => 4,
        self::CARD_PIOCHER_RED => 3,
        self::CARD_PIOCHER_BLUE => 3,
        self::CARD_VOLER_RED => 2,
        self::CARD_VOLER_BLUE => 2,
    ];

    // TEST-ONLY deck — one card of each type. Lets us exercise every card mechanic
    // quickly. Selected via OPT_CARD_SOURCE = OPT_CARD_SOURCE_TEST in the BGA option UI
    // (alpha-testing convenience; switch the gameoptions.json default before any prod release).
    public const TEST_CARD_DISTRIBUTION = [
        self::CARD_VOLANT_RED => 1,
        self::CARD_VOLANT_BLUE => 1,
        self::CARD_VOLANT_BLACK => 1,
        self::CARD_COLLER_RED => 1,
        self::CARD_COLLER_BLUE => 1,
        self::CARD_DEPLACER_RED => 1,
        self::CARD_DEPLACER_BLUE => 1,
        self::CARD_PIOCHER_RED => 1,
        self::CARD_PIOCHER_BLUE => 1,
        self::CARD_VOLER_RED => 1,
        self::CARD_VOLER_BLUE => 1,
    ];

    // Blocker states
    public const BLOCKER_LIGHT = 'light';
    public const BLOCKER_DARK = 'dark';

    // Game options [H13]
    public const OPT_MOVEMENT = 100;
    public const OPT_MOVEMENT_PLUS = 1;       // « + » variant — 4 directions (orthogonal only)
    public const OPT_MOVEMENT_STANDARD = 2;   // Official rule — 8 directions (incl. diagonals)

    // Card source variant
    public const OPT_CARD_SOURCE = 101;
    public const OPT_CARD_SOURCE_CLASSIC = 1;
    public const OPT_CARD_SOURCE_RIVER = 2;
    public const OPT_CARD_SOURCE_TEST = 3;
    public const RIVER_SIZE = 2;

    // Player colors mapping (player_color hex => game color)
    public const PLAYER_COLOR_MAP = [
        'dc3545' => self::COLOR_RED,
        '2b7de9' => self::COLOR_BLUE,
    ];

    public Deck $cards;

    public function __construct()
    {
        parent::__construct();
        $this->cards = $this->deckFactory->createDeck('duelly_card');
        $this->cards->autoreshuffle = true;
    }

    protected function setupNewGame($players, $options = []): mixed
    {
        // Set player colors (red and blue)
        $gameinfos = $this->getGameinfos();
        $default_colors = $gameinfos['player_colors'];

        $query_values = [];
        foreach ($players as $player_id => $player) {
            $color = array_shift($default_colors);
            $query_values[] = vsprintf("(%s, '%s', '%s')", [
                $player_id,
                $color,
                addslashes((string) $player['player_name']),
            ]);
        }

        $this->DbQuery(
            sprintf(
                'INSERT INTO `player` (`player_id`, `player_color`, `player_name`) VALUES %s',
                implode(',', $query_values),
            ),
        );

        $this->reloadPlayersBasicInfos();

        // Create the deck — full distribution by default; test deck if the table option is set.
        $sourceOpt = (int) $this->bga->tableOptions->get(self::OPT_CARD_SOURCE);
        $distribution = ($sourceOpt === self::OPT_CARD_SOURCE_TEST)
            ? self::TEST_CARD_DISTRIBUTION
            : self::CARD_DISTRIBUTION;
        $cards = [];
        foreach ($distribution as $type => $nbr) {
            $cards[] = ['type' => $type, 'type_arg' => 0, 'nbr' => $nbr];
        }
        $this->cards->createCards($cards, 'deck');
        $this->cards->shuffle('deck');

        $this->placeInitialBlockers();

        // Init stats. PlayerStats::init applies to all players — no per-player loop.
        // The third arg is bool $updateTableStat, not a player id (earlier crash root cause).
        $this->bga->tableStats->init('turns_number', 0);
        $this->bga->playerStats->init('volants_placed', 0);
        $this->bga->playerStats->init('volants_moved', 0);
        $this->bga->playerStats->init('volants_stolen', 0);
        $this->bga->playerStats->init('blockers_moved', 0);
        $this->bga->playerStats->init('saved_card_used', 0);
        $this->bga->playerStats->init('black_volants_own', 0);
        $this->bga->playerStats->init('black_volants_opponent', 0);
        $this->bga->playerStats->init('fallback_placements', 0);

        // Init globals
        $this->bga->globals->set('last_blocker_id', 0);
        $this->bga->globals->set('blocker_move_count', 0);
        $this->bga->globals->set('current_card', null);
        $this->bga->globals->set('needs_blocker_action', false);

        // Draw first card to determine starting player
        $firstCard = $this->cards->pickCardForLocation('deck', 'discard');
        $firstCardColor = $this->getCardColor($firstCard['type']);

        $this->gamestate->changeActivePlayer($this->chooseStartingPlayer($firstCardColor));

        // River variant: deal the initial face-up cards
        if ($this->isRiverMode()) {
            $this->refillRiver();
        }

        return DrawCard::class;
    }

    /**
     * Places the 3 starting blockers in their initial positions [H2], all light side.
     */
    private function placeInitialBlockers(): void
    {
        foreach (self::INITIAL_BLOCKERS as $pos) {
            $this->DbQuery(sprintf(
                "INSERT INTO `duelly_board` (`row`, `col`, `piece_type`, `piece_color`) VALUES (%d, %d, '%s', '%s')",
                $pos[0],
                $pos[1],
                self::PIECE_BLOCKER,
                self::BLOCKER_LIGHT,
            ));
        }
    }

    /**
     * Picks the starting player from the first-card color: matching player goes first.
     * Black card (no color) falls back to red, per rulebook.
     */
    private function chooseStartingPlayer(?string $firstCardColor): int
    {
        $targetColor = $firstCardColor ?? self::COLOR_RED;
        foreach ($this->getCollectionFromDb('SELECT player_id AS id, player_color FROM player') as $p) {
            if ((self::PLAYER_COLOR_MAP[(string) $p['player_color']] ?? null) === $targetColor) {
                return (int) $p['id'];
            }
        }
        throw new RuntimeException('No matching player found for color: ' . $targetColor);
    }

    public function isRiverMode(): bool
    {
        return (int) $this->bga->tableOptions->get(self::OPT_CARD_SOURCE) === self::OPT_CARD_SOURCE_RIVER;
    }

    public function getRiverCards(): array
    {
        return array_values($this->cards->getCardsInLocation('river'));
    }

    /**
     * @SuppressWarnings("PHPMD.CountInLoopExpression")
     * count() is intentionally re-evaluated each iteration: pickCardForLocation()
     * mutates the 'river' location, so getRiverCards() returns a different list each tick.
     */
    public function refillRiver(): array
    {
        $added = [];
        while (count($this->getRiverCards()) < self::RIVER_SIZE
            && $this->cards->countCardInLocation('deck') > 0) {
            $added[] = $this->cards->pickCardForLocation('deck', 'river');
        }
        return $added;
    }

    public function getAllDatas(int $currentPlayerId): array
    {
        $result = [];

        $result['players'] = $this->getCollectionFromDb(
            'SELECT player_id AS id, player_score AS score, player_color, saved_card_id FROM player',
        );

        // Board state: all pieces (volants + blockers)
        $result['board'] = $this->getObjectListFromDB(
            'SELECT id, `row`, `col`, piece_type, piece_color FROM duelly_board',
        );

        // Current card being played (if any)
        $result['currentCard'] = $this->bga->globals->get('current_card');

        // Cards in deck count
        $result['deckCount'] = $this->cards->countCardInLocation('deck');

        // Player's saved card (private — only for current player)
        $playerInfo = $this->getObjectFromDB(
            "SELECT saved_card_id FROM player WHERE player_id = $currentPlayerId",
        );
        if ($playerInfo && $playerInfo['saved_card_id']) {
            $result['savedCard'] = $this->cards->getCard((int) $playerInfo['saved_card_id']);
        } else {
            $result['savedCard'] = null;
        }

        // Grid dimensions
        $result['gridRows'] = self::GRID_ROWS;
        $result['gridCols'] = self::GRID_COLS;

        // River variant
        $result['riverMode'] = $this->isRiverMode();
        $result['river'] = $result['riverMode'] ? $this->getRiverCards() : [];

        return $result;
    }

    public function getGameProgression(): int
    {
        // Progression based on grid fill (match nul when full)
        $totalPositions = self::GRID_ROWS * self::GRID_COLS;
        $occupied = (int) $this->getUniqueValueFromDB('SELECT COUNT(*) FROM duelly_board');
        return (int) round(100 * $occupied / $totalPositions);
    }

    // ───────────────────────────────────────────────
    // Utility methods
    // ───────────────────────────────────────────────

    public function getCardColor(string $cardType): ?string
    {
        if (str_contains($cardType, '_red')) {
            return self::COLOR_RED;
        }
        if (str_contains($cardType, '_blue')) {
            return self::COLOR_BLUE;
        }
        return null; // black
    }

    public function getCardAction(string $cardType): string
    {
        $parts = explode('_', $cardType);
        return $parts[0];
    }

    public function getPlayerGameColor(int $playerId): string
    {
        $hex = $this->getObjectFromDB(
            "SELECT player_color FROM player WHERE player_id = $playerId",
        )['player_color'];
        return self::PLAYER_COLOR_MAP[$hex];
    }

    public function getOpponentColor(string $color): string
    {
        return $color === self::COLOR_RED ? self::COLOR_BLUE : self::COLOR_RED;
    }

    public function getOpponentId(int $playerId): int
    {
        return (int) $this->getObjectFromDB(
            "SELECT player_id FROM player WHERE player_id != $playerId",
        )['player_id'];
    }

    public function isPositionFree(int $row, int $col): bool
    {
        $count = (int) $this->getUniqueValueFromDB(
            "SELECT COUNT(*) FROM duelly_board WHERE `row` = $row AND `col` = $col",
        );
        return $count === 0;
    }

    /**
     * Throws if (row, col) is out of grid bounds or already occupied.
     * Centralised so each placement-state action can validate in one call.
     */
    public function assertPositionInBoundsAndFree(int $row, int $col): void
    {
        if ($row < 0 || $row >= self::GRID_ROWS || $col < 0 || $col >= self::GRID_COLS) {
            throw new UserException(clienttranslate('Invalid position'));
        }
        if (!$this->isPositionFree($row, $col)) {
            throw new UserException(clienttranslate('Position is occupied'));
        }
    }

    public function getPieceAt(int $row, int $col): ?array
    {
        return $this->getObjectFromDB(
            "SELECT id, `row`, `col`, piece_type, piece_color FROM duelly_board WHERE `row` = $row AND `col` = $col",
        );
    }

    /**
     * Returns a "row,col" => true map of every occupied cell, in a single query.
     * Use this when you need to test multiple cells; it avoids the N+1 you'd get
     * by calling isPositionFree() in a loop.
     *
     * @return array<string, true>
     */
    public function getOccupiedSet(): array
    {
        $rows = $this->getObjectListFromDB('SELECT `row`, `col` FROM duelly_board');
        $set = [];
        foreach ($rows as $r) {
            $set[(int) $r['row'] . ',' . (int) $r['col']] = true;
        }
        return $set;
    }

    public function getFreePositions(): array
    {
        $occupiedSet = $this->getOccupiedSet();
        $free = [];
        for ($r = 0; $r < self::GRID_ROWS; $r++) {
            for ($c = 0; $c < self::GRID_COLS; $c++) {
                if (!isset($occupiedSet["$r,$c"])) {
                    $free[] = ['row' => $r, 'col' => $c];
                }
            }
        }
        return $free;
    }

    /**
     * Check if the grid is completely full (match nul condition) [H12].
     */
    public function isGridFull(): bool
    {
        $count = (int) $this->getUniqueValueFromDB('SELECT COUNT(*) FROM duelly_board');
        return $count >= self::GRID_ROWS * self::GRID_COLS;
    }

    public function getCollerPositions(string $cardColor): array
    {
        // [H13] Adjacency follows the same direction option as Déplacer (4 or 8 directions)
        $directions = $this->getMovementDirections();
        $targetColor = $this->getOpponentColor($cardColor);

        // Primary targets: volants of the OPPOSITE color (livret p.6)
        $targets = $this->getObjectListFromDB(
            'SELECT `row`, `col` FROM duelly_board ' .
            "WHERE piece_type = '" . self::PIECE_VOLANT . "' AND piece_color = '$targetColor'",
        );

        // Fallback: if no volant of the opposite color exists, blockers become valid targets
        if ($targets === []) {
            $targets = $this->getObjectListFromDB(
                "SELECT `row`, `col` FROM duelly_board WHERE piece_type = '" . self::PIECE_BLOCKER . "'",
            );
        }

        $occupied = $this->getOccupiedSet();
        $positions = [];
        $seen = [];
        foreach ($targets as $t) {
            foreach ($directions as $d) {
                $r = (int) $t['row'] + $d[0];
                $c = (int) $t['col'] + $d[1];
                $key = "$r,$c";
                if ($r >= 0 && $r < self::GRID_ROWS && $c >= 0 && $c < self::GRID_COLS
                    && !isset($seen[$key]) && !isset($occupied[$key])) {
                    $positions[] = ['row' => $r, 'col' => $c];
                    $seen[$key] = true;
                }
            }
        }
        return $positions;
    }

    public function getDeplacerMoves(string $color): array
    {
        $volants = $this->getObjectListFromDB(
            "SELECT id, `row`, `col` FROM duelly_board WHERE piece_type = '" . self::PIECE_VOLANT . "' AND piece_color = '$color'",
        );

        // [H13] Movement directions depend on game option
        $directions = $this->getMovementDirections();
        $occupied = $this->getOccupiedSet();
        $moves = [];
        foreach ($volants as $v) {
            $dests = [];
            foreach ($directions as $d) {
                $r = (int) $v['row'] + $d[0];
                $c = (int) $v['col'] + $d[1];
                if ($r >= 0 && $r < self::GRID_ROWS && $c >= 0 && $c < self::GRID_COLS
                    && !isset($occupied["$r,$c"])) {
                    $dests[] = ['row' => $r, 'col' => $c];
                }
            }
            if ($dests !== []) {
                $moves[(int) $v['id']] = $dests;
            }
        }
        return $moves;
    }

    /**
     * [H13] Get movement directions based on game option.
     */
    public function getMovementDirections(): array
    {
        $opt = (int) $this->bga->tableOptions->get(self::OPT_MOVEMENT);
        $dirs = [[0, 1], [0, -1], [1, 0], [-1, 0]];
        if ($opt === self::OPT_MOVEMENT_STANDARD) {
            return array_merge($dirs, [[1, 1], [1, -1], [-1, 1], [-1, -1]]);
        }
        return $dirs;
    }

    public function getVolerTargets(string $color): array
    {
        return $this->getObjectListFromDB(
            "SELECT id, `row`, `col` FROM duelly_board WHERE piece_type = '" . self::PIECE_VOLANT . "' AND piece_color = '$color'",
        );
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function getAvailableBlockers(): array
    {
        return $this->getObjectListFromDB(
            "SELECT id, `row`, `col` FROM duelly_board WHERE piece_type = '" . self::PIECE_BLOCKER . "' AND piece_color = '" . self::BLOCKER_LIGHT . "'",
        );
    }

    /**
     * Check for a winning alignment. Returns winning color or null.
     * Both colors are checked from a single SELECT (one query per turn instead of two).
     */
    public function checkWin(): ?string
    {
        $sets = $this->buildVolantPositionSetsByColor();
        foreach ([self::COLOR_RED, self::COLOR_BLUE] as $color) {
            if ($this->hasWinningAlignment($sets[$color])) {
                return $color;
            }
        }
        return null;
    }

    /**
     * @param array<string, true> $set
     */
    private function hasWinningAlignment(array $set): bool
    {
        if (count($set) < 5) {
            return false;
        }
        if ($this->hasAnyLineOfFive($set)) {
            return true;
        }
        return $this->hasAnyWinningRectangle($set);
    }

    /**
     * Lines of 5 in 4 directions: horizontal, vertical, diagonal ↘, diagonal ↙.
     *
     * @param array<string, true> $set
     */
    private function hasAnyLineOfFive(array $set): bool
    {
        foreach ([[0, 1], [1, 0], [1, 1], [1, -1]] as [$dr, $dc]) {
            for ($r = 0; $r < self::GRID_ROWS; $r++) {
                for ($c = 0; $c < self::GRID_COLS; $c++) {
                    if ($this->fitsLine($r, $c, $dr, $dc, 5) && $this->hasLine($set, $r, $c, $dr, $dc, 5)) {
                        return true;
                    }
                }
            }
        }
        return false;
    }

    /**
     * 6-volant rectangles: 2 rows × 3 cols, or 3 rows × 2 cols.
     *
     * @param array<string, true> $set
     */
    private function hasAnyWinningRectangle(array $set): bool
    {
        foreach ([[2, 3], [3, 2]] as [$h, $w]) {
            for ($r = 0; $r <= self::GRID_ROWS - $h; $r++) {
                for ($c = 0; $c <= self::GRID_COLS - $w; $c++) {
                    if ($this->hasRectangle($set, $r, $c, $h, $w)) {
                        return true;
                    }
                }
            }
        }
        return false;
    }

    /**
     * Builds two O(1)-lookup sets of "row,col" keys (one per color) in a single query.
     *
     * @return array{red: array<string, true>, blue: array<string, true>}
     */
    private function buildVolantPositionSetsByColor(): array
    {
        $volants = $this->getObjectListFromDB(
            "SELECT `row`, `col`, piece_color FROM duelly_board WHERE piece_type = '" . self::PIECE_VOLANT . "'",
        );
        $sets = [self::COLOR_RED => [], self::COLOR_BLUE => []];
        foreach ($volants as $v) {
            $color = (string) $v['piece_color'];
            if (isset($sets[$color])) {
                $sets[$color][(int) $v['row'] . ',' . (int) $v['col']] = true;
            }
        }
        return $sets;
    }

    /**
     * True if a line of $len cells starting at ($r, $c) and stepping by ($dr, $dc) stays inside the grid.
     */
    private function fitsLine(int $r, int $c, int $dr, int $dc, int $len): bool
    {
        $endR = $r + ($len - 1) * $dr;
        $endC = $c + ($len - 1) * $dc;
        return $endR >= 0 && $endR < self::GRID_ROWS && $endC >= 0 && $endC < self::GRID_COLS;
    }

    /**
     * @param array<string, true> $set
     */
    private function hasLine(array $set, int $r, int $c, int $dr, int $dc, int $len): bool
    {
        for ($i = 0; $i < $len; $i++) {
            if (!isset($set[($r + $i * $dr) . ',' . ($c + $i * $dc)])) {
                return false;
            }
        }
        return true;
    }

    /**
     * @param array<string, true> $set
     */
    private function hasRectangle(array $set, int $r, int $c, int $h, int $w): bool
    {
        for ($dr = 0; $dr < $h; $dr++) {
            for ($dc = 0; $dc < $w; $dc++) {
                if (!isset($set[($r + $dr) . ',' . ($c + $dc)])) {
                    return false;
                }
            }
        }
        return true;
    }

    public function getPlayerIdByGameColor(string $gameColor): int
    {
        $hexColor = array_search($gameColor, self::PLAYER_COLOR_MAP);
        return (int) $this->getUniqueValueFromDB(
            "SELECT player_id FROM player WHERE player_color = '$hexColor'",
        );
    }

    /**
     * Inserts a volant on the board and returns its new auto-increment id.
     * Centralised so notifications carry the real DB id (used by the client to wire click handlers).
     */
    public function placeVolant(int $row, int $col, string $color): int
    {
        $this->DbQuery(sprintf(
            "INSERT INTO duelly_board (`row`, `col`, piece_type, piece_color) VALUES (%d, %d, '%s', '%s')",
            $row,
            $col,
            self::PIECE_VOLANT,
            $color,
        ));
        return (int) $this->DbGetLastId();
    }

    /**
     * Standard volantPlaced notification. The message is passed in (each state
     * uses a slightly different wording — "places", "sticks", "(no move possible)", …).
     */
    public function notifyVolantPlaced(
        int $playerId,
        int $volantId,
        string $color,
        int $row,
        int $col,
        array $card,
        string $message,
    ): void {
        $this->bga->notify->all('volantPlaced', $message, [
            'i18n' => ['color_label'],
            'player_id' => $playerId,
            'player_name' => $this->getPlayerNameById($playerId),
            'volant_id' => $volantId,
            'color' => $color,
            'color_label' => $color === self::COLOR_RED ? clienttranslate('red') : clienttranslate('blue'),
            'row' => $row,
            'col' => $col,
            'card' => $card,
        ]);
    }

    /**
     * Run the post-placement win check [H11]. Returns EndScore::class if a player has won
     * (score is set as a side-effect), or null if the game continues.
     */
    public function resolveWinIfAny(): ?string
    {
        $winner = $this->checkWin();
        if ($winner === null) {
            return null;
        }
        $winnerId = $this->getPlayerIdByGameColor($winner);
        $this->bga->playerScore->set($winnerId, 1);
        return EndScore::class;
    }

    /**
     * Routes the state machine after a non-winning volant placement:
     * - opponent color placed + blockers available → MoveBlocker
     * - piocher card → PiocherExtra (direct, or after MoveBlocker via pending_piocher)
     * - otherwise → NextPlayer
     */
    public function routeAfterPlacement(int $playerId, string $placedColor, bool $isPiocher = false): string
    {
        $playerColor = $this->getPlayerGameColor($playerId);
        $needsBlocker = ($placedColor !== $playerColor);

        if ($needsBlocker && $this->getAvailableBlockers() !== []) {
            $this->bga->globals->set('needs_blocker_action', true);
            if ($isPiocher) {
                $this->bga->globals->set('pending_piocher', true);
            }
            return MoveBlocker::class;
        }

        if ($isPiocher) {
            return PiocherExtra::class;
        }

        return NextPlayer::class;
    }

    /**
     * Shared "fallback placement" flow used by Déplacer (no move possible)
     * and Voler (nothing to steal): place a volant of the card's color at (row, col),
     * notify, count the fallback stat, then run win-check + post-placement routing.
     */
    public function performFallbackPlacement(int $playerId, int $row, int $col, string $message): string
    {
        $card = $this->bga->globals->get('current_card');
        $cardColor = $this->getCardColor($card['type']);

        $this->assertPositionInBoundsAndFree($row, $col);

        $volantId = $this->placeVolant($row, $col, $cardColor);
        $this->cards->moveCard((int) $card['id'], 'discard');
        $this->bga->playerStats->inc('volants_placed', 1, $playerId);
        $this->bga->playerStats->inc('fallback_placements', 1, $playerId);

        $this->notifyVolantPlaced($playerId, $volantId, $cardColor, $row, $col, $card, $message);

        if ($end = $this->resolveWinIfAny()) {
            return $end;
        }

        return $this->routeAfterPlacement($playerId, $cardColor);
    }

    public function getSavedCardId(int $playerId): int
    {
        return (int) $this->getUniqueValueFromDB(
            "SELECT saved_card_id FROM player WHERE player_id = $playerId",
        );
    }

    public function clearSavedCard(int $playerId): void
    {
        $this->DbQuery("UPDATE player SET saved_card_id = NULL WHERE player_id = $playerId");
    }

    /**
     * Moves a blocker and updates the dark/light cycle.
     *
     * Opening phase (moves 1–2): darkened blockers accumulate, no reversion.
     * Move 3 (transition): all currently dark blockers revert to light, then the new one darkens.
     * Steady state (moves >= 4): only the previously dark blocker reverts; the new one darkens.
     *
     * @return int[] IDs of blockers that were reverted to light (so the client can update visuals).
     */
    public function moveBlocker(int $blockerId, int $toRow, int $toCol): array
    {
        $moveCount = (int) $this->bga->globals->get('blocker_move_count') + 1;
        $revertedIds = [];

        if ($moveCount < 3) {
            // Opening phase: dark blockers accumulate
        } elseif ($moveCount === 3) {
            // Transition: all currently dark blockers revert to light
            $rows = $this->getObjectListFromDB(
                "SELECT id FROM duelly_board WHERE piece_type = '" . self::PIECE_BLOCKER . "' AND piece_color = '" . self::BLOCKER_DARK . "'",
            );
            $revertedIds = array_map(fn($r) => (int) $r['id'], $rows);
            if ($revertedIds !== []) {
                $idList = implode(',', $revertedIds);
                $this->DbQuery(
                    "UPDATE duelly_board SET piece_color = '" . self::BLOCKER_LIGHT . "' WHERE id IN ($idList)",
                );
            }
        } else {
            // Steady state: revert the last dark blocker
            $lastBlockerId = (int) $this->bga->globals->get('last_blocker_id');
            if ($lastBlockerId > 0) {
                $this->DbQuery(
                    "UPDATE duelly_board SET piece_color = '" . self::BLOCKER_LIGHT . "' WHERE id = $lastBlockerId",
                );
                $revertedIds = [$lastBlockerId];
            }
        }

        // Move the selected blocker and turn it dark
        $this->DbQuery(
            "UPDATE duelly_board SET `row` = $toRow, `col` = $toCol, piece_color = '" . self::BLOCKER_DARK . "' WHERE id = $blockerId",
        );

        $this->bga->globals->set('last_blocker_id', $blockerId);
        $this->bga->globals->set('blocker_move_count', $moveCount);

        return $revertedIds;
    }

    public function upgradeTableDb($from_version) {}
}
