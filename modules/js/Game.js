/**
 * Duelly — BGA Client
 */

// ─── State: DrawCard (no player action, just show card drawn) ───
class DrawCardState {
    constructor(game, bga) { this.game = game; this.bga = bga; }
    onEnteringState(args, isCurrentPlayerActive) {}
    onLeavingState() {}
}

// ─── State: ChooseCard ───
class ChooseCardState {
    constructor(game, bga) { this.game = game; this.bga = bga; }

    onEnteringState(args, isCurrentPlayerActive) {
        if (!isCurrentPlayerActive) return;

        this.bga.statusBar.setTitle(_('${you} must choose which card to play'));

        const drawnCard = args.drawnCard;
        const savedCard = args.savedCard;

        const chooseDrawn = () => this.bga.actions.performAction('actChooseCard', { card_id: parseInt(drawnCard.id, 10) });
        const chooseSaved = () => this.bga.actions.performAction('actChooseCard', { card_id: parseInt(savedCard.id, 10) });

        // Status-bar buttons (kept for players who prefer button input)
        this.bga.statusBar.addActionButton(
            this.game.getCardLabel(drawnCard.type) + ' (' + _('drawn') + ')',
            chooseDrawn,
        );
        this.bga.statusBar.addActionButton(
            this.game.getCardLabel(savedCard.type) + ' (' + _('saved') + ')',
            chooseSaved,
            { color: 'secondary' },
        );

        // Make sure the saved card is rendered (in case setup data didn't include it)
        this.game.showSavedCard(savedCard);

        // Clickable cards (equivalent to the buttons above)
        const drawnEl = document.getElementById('duelly-current-card');
        if (drawnEl) {
            drawnEl.classList.add('duelly-card-clickable');
            drawnEl.onclick = chooseDrawn;
        }
        const savedEl = document.getElementById('duelly-saved-card');
        if (savedEl) {
            savedEl.classList.add('duelly-card-clickable');
            savedEl.onclick = chooseSaved;
        }
    }

    onLeavingState() {
        ['duelly-current-card', 'duelly-saved-card'].forEach(id => {
            const el = document.getElementById(id);
            if (el) {
                el.classList.remove('duelly-card-clickable');
                el.onclick = null;
            }
        });
    }
}

// ─── State: ChooseFromRiver (river variant) ───
class ChooseFromRiverState {
    constructor(game, bga) { this.game = game; this.bga = bga; }

    onEnteringState(args, isCurrentPlayerActive) {
        if (!isCurrentPlayerActive) return;

        this.bga.statusBar.setTitle(_('${you} must choose a card from the river, the deck, or your saved card'));

        (args.river || []).forEach(card => {
            this.bga.statusBar.addActionButton(
                this.game.getCardLabel(card.type) + ' (' + _('river') + ')',
                () => this.bga.actions.performAction('actChooseFromRiver', {
                    source: 'river',
                    card_id: parseInt(card.id, 10),
                })
            );
        });

        if (args.hiddenAvailable) {
            this.bga.statusBar.addActionButton(
                _('Blind pick from deck'),
                () => this.bga.actions.performAction('actChooseFromRiver', { source: 'hidden', card_id: 0 }),
                { color: 'secondary' }
            );
        }

        if (args.savedCard) {
            this.bga.statusBar.addActionButton(
                this.game.getCardLabel(args.savedCard.type) + ' (' + _('saved') + ')',
                () => this.bga.actions.performAction('actChooseFromRiver', {
                    source: 'saved',
                    card_id: parseInt(args.savedCard.id, 10),
                }),
                { color: 'secondary' }
            );
        }
    }

    onLeavingState() {}
}

// ─── State: PlaceVolant ───
class PlaceVolantState {
    constructor(game, bga) { this.game = game; this.bga = bga; }

    onEnteringState(args, isCurrentPlayerActive) {
        if (!isCurrentPlayerActive) return;

        const isBlack = args.isBlack;
        const cardColor = args.cardColor;

        if (isBlack) {
            this.bga.statusBar.setTitle(_('${you} must choose a color and place a volant'));
            this.game.pendingBlackChoice = true;
            this.bga.statusBar.addActionButton(_('Red'), () => {
                this.game.selectedColor = 'red';
                this.game.pendingBlackChoice = false;
                this.game.highlightFreePositions(args.freePositions);
                this.bga.statusBar.setTitle(_('${you} must place a red volant'));
            }, { color: 'red' });
            this.bga.statusBar.addActionButton(_('Blue'), () => {
                this.game.selectedColor = 'blue';
                this.game.pendingBlackChoice = false;
                this.game.highlightFreePositions(args.freePositions);
                this.bga.statusBar.setTitle(_('${you} must place a blue volant'));
            }, { color: 'blue' });
        } else {
            this.game.selectedColor = cardColor;
            this.bga.statusBar.setTitle(
                cardColor === 'red'
                    ? _('${you} must place a red volant')
                    : _('${you} must place a blue volant')
            );
            this.game.highlightFreePositions(args.freePositions);
        }
    }

    onLeavingState() {
        this.game.clearHighlights();
        this.game.pendingBlackChoice = false;
    }
}

// ─── State: PlaceColler ───
class PlaceCollerState {
    constructor(game, bga) { this.game = game; this.bga = bga; }

    onEnteringState(args, isCurrentPlayerActive) {
        if (!isCurrentPlayerActive) return;

        this.game.selectedColor = args.cardColor;
        this.bga.statusBar.setTitle(
            args.cardColor === 'red'
                ? _('${you} must stick a red volant adjacent to an opposite-colored volant (or to a blocker if none exist)')
                : _('${you} must stick a blue volant adjacent to an opposite-colored volant (or to a blocker if none exist)')
        );
        this.game.highlightPositions(args.validPositions);
    }

    onLeavingState() {
        this.game.clearHighlights();
    }
}

// ─── State: DeplacerVolant ───
class DeplacerVolantState {
    constructor(game, bga) { this.game = game; this.bga = bga; }

    onEnteringState(args, isCurrentPlayerActive) {
        if (!isCurrentPlayerActive) return;

        if (!args.hasMoves) {
            this.bga.statusBar.setTitle(_('${you} cannot move any volant — place one instead'));
            this.game.highlightFreePositions(null);
            this.game.fallbackMode = 'deplacer';
            return;
        }

        this.bga.statusBar.setTitle(
            args.cardColor === 'red'
                ? _('${you} must select a red volant to move')
                : _('${you} must select a blue volant to move')
        );
        this.game.deplacerMoves = args.moves;
        this.game.highlightMovableVolants(args.moves);
    }

    onLeavingState() {
        this.game.clearHighlights();
        this.game.deplacerMoves = null;
        this.game.selectedVolantId = null;
        this.game.fallbackMode = null;
    }
}

// ─── State: VolerVolant ───
class VolerVolantState {
    constructor(game, bga) { this.game = game; this.bga = bga; }

    onEnteringState(args, isCurrentPlayerActive) {
        if (!isCurrentPlayerActive) return;

        if (!args.hasTargets) {
            this.bga.statusBar.setTitle(_('${you} cannot steal any volant — place one instead'));
            this.game.highlightFreePositions(null);
            this.game.fallbackMode = 'voler';
            return;
        }

        this.bga.statusBar.setTitle(
            args.cardColor === 'red'
                ? _('${you} must select a red volant to steal')
                : _('${you} must select a blue volant to steal')
        );
        this.game.highlightStealableVolants(args.targets);
    }

    onLeavingState() {
        this.game.clearHighlights();
        this.game.fallbackMode = null;
    }
}

// ─── State: MoveBlocker ───
class MoveBlockerState {
    constructor(game, bga) { this.game = game; this.bga = bga; }

    onEnteringState(args, isCurrentPlayerActive) {
        if (!isCurrentPlayerActive) return;

        this.bga.statusBar.setTitle(_('${you} must move a blocker'));
        this.game.blockerMode = true;
        this.game.availableBlockers = args.blockers;
        this.game.highlightBlockers(args.blockers);
        this.game.blockerFreePositions = args.freePositions;
    }

    onLeavingState() {
        this.game.clearHighlights();
        this.game.blockerMode = false;
        this.game.selectedBlockerId = null;
        this.game.availableBlockers = null;
        this.game.blockerFreePositions = null;
    }
}


// ═══════════════════════════════════════════════════
// Main Game class
// ═══════════════════════════════════════════════════

const ANIM_PIECE_MOVE_MS = 380;
const ANIM_PIECE_DESTROY_MS = 320;
const ANIM_BLOCKER_FADE_MS = 280;
const ANIM_CARD_DRAW_SLIDE_MS = 380;
const ANIM_CARD_DRAW_REVEAL_MS = 160;

export class Game {
    constructor(bga) {
        this.bga = bga;

        // State classes
        this.bga.states.register('DrawCard', new DrawCardState(this, bga));
        this.bga.states.register('ChooseCard', new ChooseCardState(this, bga));
        this.bga.states.register('ChooseFromRiver', new ChooseFromRiverState(this, bga));
        this.bga.states.register('PlaceVolant', new PlaceVolantState(this, bga));
        this.bga.states.register('PlaceColler', new PlaceCollerState(this, bga));
        this.bga.states.register('DeplacerVolant', new DeplacerVolantState(this, bga));
        this.bga.states.register('VolerVolant', new VolerVolantState(this, bga));
        this.bga.states.register('MoveBlocker', new MoveBlockerState(this, bga));

        // Game state
        this.selectedColor = null;
        this.pendingBlackChoice = false;
        this.deplacerMoves = null;
        this.selectedVolantId = null;
        this.fallbackMode = null;
        this.blockerMode = false;
        this.selectedBlockerId = null;
        this.availableBlockers = null;
        this.blockerFreePositions = null;
    }

    setup(gamedatas) {
        console.log('Duelly setup', gamedatas);
        this.gamedatas = gamedatas;

        const gridRows = parseInt(gamedatas.gridRows, 10);
        const gridCols = parseInt(gamedatas.gridCols, 10);

        // Build the grid — cards above board for readability
        const gameArea = this.bga.gameArea.getElement();
        gameArea.insertAdjacentHTML('beforeend', `
            <div id="duelly-card-area">
                <div id="duelly-card-area-spacer" style="display: none;"></div>
                <div class="duelly-card-slot">
                    <div id="duelly-deck"></div>
                    <div id="duelly-deck-count" class="duelly-card-label">${gamedatas.deckCount} ${_('remaining')}</div>
                </div>
                ${gamedatas.riverMode ? '<div id="duelly-river"></div>' : ''}
                <div class="duelly-card-slot">
                    <div id="duelly-current-card"></div>
                    <div id="duelly-current-card-label" class="duelly-card-label"></div>
                </div>
                <div id="duelly-saved-card-slot" class="duelly-card-slot" style="display: none;">
                    <div id="duelly-saved-card"></div>
                    <div id="duelly-saved-card-label" class="duelly-card-label"></div>
                </div>
            </div>
            <div id="duelly-board-wrap">
                <div id="duelly-board-frame">
                    <div id="duelly-board"></div>
                </div>
            </div>
        `);

        const board = document.getElementById('duelly-board');
        board.style.gridTemplateColumns = `repeat(${gridCols}, 1fr)`;
        board.style.gridTemplateRows = `repeat(${gridRows}, 1fr)`;

        for (let r = 0; r < gridRows; r++) {
            for (let c = 0; c < gridCols; c++) {
                const cell = document.createElement('div');
                cell.className = 'duelly-cell';
                cell.id = `duelly-cell-${r}-${c}`;
                cell.dataset.row = r;
                cell.dataset.col = c;
                cell.addEventListener('click', (e) => this.onCellClick(r, c));
                board.appendChild(cell);
            }
        }

        // Place initial pieces
        if (gamedatas.board) {
            gamedatas.board.forEach(piece => {
                this.placePieceOnBoard(piece);
            });
        }

        // Show current card
        if (gamedatas.currentCard) {
            this.showCurrentCard(gamedatas.currentCard);
        }

        // Show saved card if the current player has one (private — only sent to them)
        if (gamedatas.savedCard) {
            this.showSavedCard(gamedatas.savedCard);
        }

        // River variant: render face-up cards
        if (gamedatas.riverMode) {
            this.renderRiver(gamedatas.river || []);
        }

        // Notifications
        this.bga.notifications.setupPromiseNotifications();
    }

    // ─── Card labels ───

    getCardLabel(cardType) {
        const labels = {
            'volant_red': _('Red Volant'),
            'volant_blue': _('Blue Volant'),
            'volant_black': _('Black Volant'),
            'coller_red': _('Red Coller'),
            'coller_blue': _('Blue Coller'),
            'deplacer_red': _('Red Déplacer'),
            'deplacer_blue': _('Blue Déplacer'),
            'piocher_red': _('Red Piocher'),
            'piocher_blue': _('Blue Piocher'),
            'voler_red': _('Red Voler'),
            'voler_blue': _('Blue Voler'),
        };
        return labels[cardType] || cardType;
    }

    getCardTooltip(cardType) {
        const tooltips = {
            'volant_red': _('Place a red volant on any free intersection.'),
            'volant_blue': _('Place a blue volant on any free intersection.'),
            'volant_black': _('Choose a color, then place a volant of that color on any free intersection.'),
            'coller_red': _('Place a red volant adjacent to an opposite-colored volant (or to a blocker if none exist).'),
            'coller_blue': _('Place a blue volant adjacent to an opposite-colored volant (or to a blocker if none exist).'),
            'deplacer_red': _('Move one of your red volants by one intersection in any direction. No blocker action follows.'),
            'deplacer_blue': _('Move one of your blue volants by one intersection in any direction. No blocker action follows.'),
            'piocher_red': _('Place a red volant on any free intersection, then secretly draw an extra card to keep for next turn.'),
            'piocher_blue': _('Place a blue volant on any free intersection, then secretly draw an extra card to keep for next turn.'),
            'voler_red': _('Remove any red volant from the grid. No blocker action follows.'),
            'voler_blue': _('Remove any blue volant from the grid. No blocker action follows.'),
        };
        return tooltips[cardType] || '';
    }

    // ─── Tooltip helpers ───
    //
    // Wrap bga.gameui.addTooltip so call sites stay short. Pass the DOM element
    // (we ensure each tooltipped element has an id). Re-attaching with the same
    // id replaces the prior tooltip text — safe to call after every DOM update.

    attachTooltip(el, text) {
        if (!el || !el.id || !text) return;
        try {
            this.bga.gameui.removeTooltip(el.id);
        } catch (e) { /* no prior tooltip — ignore */ }
        this.bga.gameui.addTooltip(el.id, text, '');
    }

    detachTooltip(el) {
        if (!el || !el.id) return;
        try {
            this.bga.gameui.removeTooltip(el.id);
        } catch (e) { /* nothing to remove */ }
    }

    // ─── Board rendering ───

    placePieceOnBoard(piece) {
        const row = parseInt(piece.row, 10);
        const col = parseInt(piece.col, 10);
        const cell = document.getElementById(`duelly-cell-${row}-${col}`);
        if (!cell) return;

        // Remove existing piece in cell (and its tooltip)
        const existing = cell.querySelector('.duelly-piece');
        if (existing) {
            this.detachTooltip(existing);
            existing.remove();
        }

        const el = document.createElement('div');

        if (piece.piece_type === 'blocker') {
            el.className = `duelly-piece duelly-blocker duelly-blocker-${piece.piece_color}`;
            el.id = `duelly-blocker-${piece.id}`;
        } else {
            el.className = `duelly-piece duelly-volant duelly-volant-${piece.piece_color}`;
            el.id = `duelly-volant-${piece.id}`;
        }

        el.dataset.pieceId = piece.id;
        cell.appendChild(el);
        this.attachTooltip(el, this.getPieceTooltip(piece));
    }

    getPieceTooltip(piece) {
        if (piece.piece_type === 'blocker') {
            return piece.piece_color === 'dark'
                ? _('Inactive blocker (cannot move this turn)')
                : _('Active blocker');
        }
        return piece.piece_color === 'red' ? _('Red Volant') : _('Blue Volant');
    }

    showCurrentCard(card) {
        const area = document.getElementById('duelly-current-card');
        if (!area) return;
        area.className = `duelly-card duelly-card-${card.type}`;
        const label = document.getElementById('duelly-current-card-label');
        if (label) label.textContent = this.getCardLabel(card.type);
        this.attachTooltip(area, this.getCardTooltip(card.type));
    }

    clearCurrentCard() {
        const area = document.getElementById('duelly-current-card');
        if (!area) return;
        area.className = '';
        const label = document.getElementById('duelly-current-card-label');
        if (label) label.textContent = '';
        this.detachTooltip(area);
    }

    showSavedCard(card) {
        const slot = document.getElementById('duelly-saved-card-slot');
        const el = document.getElementById('duelly-saved-card');
        const label = document.getElementById('duelly-saved-card-label');
        const spacer = document.getElementById('duelly-card-area-spacer');
        if (!slot || !el || !label) return;
        el.className = `duelly-card duelly-card-${card.type}`;
        el.dataset.cardId = card.id;
        label.textContent = this.getCardLabel(card.type) + ' (' + _('saved') + ')';
        slot.style.display = '';
        if (spacer) spacer.style.display = '';
        this.attachTooltip(el, this.getCardTooltip(card.type));
    }

    clearSavedCard() {
        const slot = document.getElementById('duelly-saved-card-slot');
        const el = document.getElementById('duelly-saved-card');
        const label = document.getElementById('duelly-saved-card-label');
        const spacer = document.getElementById('duelly-card-area-spacer');
        if (!slot || !el || !label) return;
        slot.style.display = 'none';
        el.className = '';
        delete el.dataset.cardId;
        label.textContent = '';
        if (spacer) spacer.style.display = 'none';
        this.detachTooltip(el);
    }

    renderRiver(river) {
        const area = document.getElementById('duelly-river');
        if (!area) return;
        // Detach tooltips from outgoing river cards before clearing the DOM.
        area.querySelectorAll('.duelly-river-card').forEach(el => this.detachTooltip(el));
        area.innerHTML = '';
        river.forEach(card => {
            const slot = document.createElement('div');
            slot.className = 'duelly-card-slot';

            const el = document.createElement('div');
            el.className = `duelly-card duelly-card-${card.type} duelly-river-card`;
            el.id = `duelly-river-card-${card.id}`;
            el.dataset.cardId = card.id;

            const label = document.createElement('div');
            label.className = 'duelly-card-label';
            label.textContent = this.getCardLabel(card.type);

            slot.appendChild(el);
            slot.appendChild(label);
            area.appendChild(slot);
            this.attachTooltip(el, this.getCardTooltip(card.type));
        });
    }

    // ─── Highlight helpers ───

    highlightFreePositions(positions) {
        this.clearHighlights();
        if (!positions) {
            document.querySelectorAll('.duelly-cell').forEach(cell => {
                if (!cell.querySelector('.duelly-piece')) {
                    cell.classList.add('duelly-selectable');
                }
            });
            return;
        }
        positions.forEach(pos => {
            const cell = document.getElementById(`duelly-cell-${pos.row}-${pos.col}`);
            if (cell) cell.classList.add('duelly-selectable');
        });
    }

    highlightPositions(positions) {
        this.clearHighlights();
        positions.forEach(pos => {
            const cell = document.getElementById(`duelly-cell-${pos.row}-${pos.col}`);
            if (cell) cell.classList.add('duelly-selectable');
        });
    }

    highlightMovableVolants(moves) {
        this.clearHighlights();
        Object.keys(moves).forEach(volantId => {
            const el = document.getElementById(`duelly-volant-${volantId}`);
            if (el) {
                el.classList.add('duelly-selectable-piece');
                el.onclick = (e) => {
                    e.stopPropagation();
                    const parentCell = el.parentElement;
                    const r = parseInt(parentCell.dataset.row, 10);
                    const c = parseInt(parentCell.dataset.col, 10);
                    this.onCellClick(r, c);
                };
            }
        });
    }

    highlightStealableVolants(targets) {
        this.clearHighlights();
        targets.forEach(t => {
            const el = document.getElementById(`duelly-volant-${t.id}`);
            if (el) {
                el.classList.add('duelly-selectable-piece');
                el.onclick = (e) => {
                    e.stopPropagation();
                    const parentCell = el.parentElement;
                    this.onCellClick(parseInt(parentCell.dataset.row, 10), parseInt(parentCell.dataset.col, 10));
                };
            }
        });
    }

    highlightBlockers(blockers) {
        this.clearHighlights();
        blockers.forEach(b => {
            const el = document.getElementById(`duelly-blocker-${b.id}`);
            if (el) {
                el.classList.add('duelly-selectable-piece');
                el.onclick = (e) => {
                    e.stopPropagation();
                    const parentCell = el.parentElement;
                    this.onCellClick(parseInt(parentCell.dataset.row, 10), parseInt(parentCell.dataset.col, 10));
                };
            }
        });
    }

    highlightDestinations(destinations) {
        destinations.forEach(dest => {
            const cell = document.getElementById(`duelly-cell-${dest.row}-${dest.col}`);
            if (cell) cell.classList.add('duelly-destination');
        });
    }

    clearHighlights() {
        document.querySelectorAll('.duelly-selectable, .duelly-destination').forEach(el => el.classList.remove('duelly-selectable', 'duelly-destination'));
        document.querySelectorAll('.duelly-selectable-piece').forEach(el => {
            el.classList.remove('duelly-selectable-piece');
            el.onclick = null;
        });
        document.querySelectorAll('.duelly-selected').forEach(el => el.classList.remove('duelly-selected'));
    }

    // ─── Click handlers ───

    onCellClick(row, col) {
        // Blocker mode: selecting destination for blocker
        if (this.blockerMode && this.selectedBlockerId) {
            const cell = document.getElementById(`duelly-cell-${row}-${col}`);
            if (cell && cell.classList.contains('duelly-selectable')) {
                this.bga.actions.performAction('actMoveBlocker', {
                    blocker_id: this.selectedBlockerId,
                    row: row,
                    col: col,
                });
            }
            return;
        }

        // Blocker mode: selecting a blocker on a cell
        if (this.blockerMode && !this.selectedBlockerId) {
            const cell = document.getElementById(`duelly-cell-${row}-${col}`);
            const blockerEl = cell?.querySelector('.duelly-selectable-piece');
            if (blockerEl) {
                this.selectedBlockerId = parseInt(blockerEl.dataset.pieceId, 10);
                this.clearHighlights();
                blockerEl.classList.add('duelly-selected');
                this.highlightFreePositions(this.blockerFreePositions);
                this.bga.statusBar.setTitle(_('${you} must choose where to place the blocker'));
                return;
            }
            return;
        }

        // Fallback mode (Déplacer/Voler with no targets)
        if (this.fallbackMode) {
            const cell = document.getElementById(`duelly-cell-${row}-${col}`);
            if (cell && cell.classList.contains('duelly-selectable')) {
                this.bga.actions.performAction('actFallbackPlace', { row: row, col: col });
            }
            return;
        }

        // Déplacer: first click selects volant, second click selects destination
        if (this.deplacerMoves) {
            if (this.selectedVolantId) {
                const cell = document.getElementById(`duelly-cell-${row}-${col}`);
                if (cell && cell.classList.contains('duelly-destination')) {
                    this.bga.actions.performAction('actDeplacerVolant', {
                        volant_id: this.selectedVolantId,
                        row: row,
                        col: col,
                    });
                }
                return;
            }

            const cell = document.getElementById(`duelly-cell-${row}-${col}`);
            const volantEl = cell?.querySelector('.duelly-selectable-piece');
            if (volantEl) {
                this.selectedVolantId = parseInt(volantEl.dataset.pieceId, 10);
                this.clearHighlights();
                volantEl.classList.add('duelly-selected');
                const dests = this.deplacerMoves[this.selectedVolantId];
                if (dests) this.highlightDestinations(dests);
                this.bga.statusBar.setTitle(_('${you} must choose where to move the volant'));
            }
            return;
        }

        // Voler: click on a stealable volant
        const stealableEl = document.getElementById(`duelly-cell-${row}-${col}`)?.querySelector('.duelly-selectable-piece');
        if (stealableEl && !this.blockerMode && !this.deplacerMoves) {
            this.bga.actions.performAction('actVolerVolant', {
                volant_id: parseInt(stealableEl.dataset.pieceId, 10),
            });
            return;
        }

        // Black card color not chosen yet
        if (this.pendingBlackChoice) return;

        // PlaceVolant / PlaceColler: click on highlighted cell
        const cell = document.getElementById(`duelly-cell-${row}-${col}`);
        if (cell && cell.classList.contains('duelly-selectable') && this.selectedColor) {
            const gamestate = this.gamedatas?.gamestate;
            if (gamestate?.name === 'PlaceColler') {
                this.bga.actions.performAction('actPlaceColler', { row, col });
            } else {
                this.bga.actions.performAction('actPlaceVolant', {
                    row: row,
                    col: col,
                    chosenColor: this.selectedColor,
                });
            }
        }
    }

    // ─── Animation helpers ───

    animationsEnabled() {
        try {
            return this.bga.gameui.bgaAnimationsActive();
        } catch (e) {
            return true;
        }
    }

    // FLIP translation: reparent piece to toCell, snap visually back to fromCell
    // via a transform, then animate the transform to zero. Keeps the percentage-
    // based positioning intact (no inline pixel top/left lingers after).
    animateMoveBetweenCells(pieceEl, fromCell, toCell, duration = ANIM_PIECE_MOVE_MS) {
        if (!pieceEl || !fromCell || !toCell) return Promise.resolve();
        if (!this.animationsEnabled()) {
            if (pieceEl.parentElement !== toCell) toCell.appendChild(pieceEl);
            return Promise.resolve();
        }
        const fromRect = fromCell.getBoundingClientRect();
        if (pieceEl.parentElement !== toCell) toCell.appendChild(pieceEl);
        const toRect = toCell.getBoundingClientRect();
        const dx = fromRect.left - toRect.left;
        const dy = fromRect.top - toRect.top;
        pieceEl.style.transition = 'none';
        pieceEl.style.transform = `translate(${dx}px, ${dy}px)`;
        pieceEl.style.zIndex = '5';
        void pieceEl.offsetWidth;
        pieceEl.style.transition = `transform ${duration}ms cubic-bezier(.45,.05,.55,.95)`;
        pieceEl.style.transform = 'translate(0, 0)';
        return new Promise(resolve => setTimeout(() => {
            pieceEl.style.transition = '';
            pieceEl.style.transform = '';
            pieceEl.style.zIndex = '';
            resolve();
        }, duration + 30));
    }

    animateDestroy(pieceEl, duration = ANIM_PIECE_DESTROY_MS) {
        if (!pieceEl) return Promise.resolve();
        this.detachTooltip(pieceEl);
        if (!this.animationsEnabled()) {
            pieceEl.remove();
            return Promise.resolve();
        }
        pieceEl.classList.add('duelly-anim-destroy');
        return new Promise(resolve => setTimeout(() => {
            pieceEl.remove();
            resolve();
        }, duration));
    }

    // Cross-fade an overlay child showing the OLD image while the base swaps
    // class to the new color. Overlay is a child of the blocker so it follows
    // automatically if the blocker is reparented (slide) at the same time.
    animateBlockerColorSwap(blockerEl, newColor, duration = ANIM_BLOCKER_FADE_MS) {
        if (!blockerEl) return Promise.resolve();
        const oldColor = blockerEl.classList.contains('duelly-blocker-dark') ? 'dark' : 'light';
        if (oldColor === newColor) return Promise.resolve();
        if (!this.animationsEnabled()) {
            blockerEl.classList.remove(`duelly-blocker-${oldColor}`);
            blockerEl.classList.add(`duelly-blocker-${newColor}`);
            return Promise.resolve();
        }
        const overlay = document.createElement('div');
        overlay.className = `duelly-blocker-fade-overlay duelly-blocker-${oldColor}`;
        blockerEl.appendChild(overlay);
        blockerEl.classList.remove(`duelly-blocker-${oldColor}`);
        blockerEl.classList.add(`duelly-blocker-${newColor}`);
        void overlay.offsetWidth;
        overlay.style.transition = `opacity ${duration}ms ease-out`;
        overlay.style.opacity = '0';
        return new Promise(resolve => setTimeout(() => {
            overlay.remove();
            resolve();
        }, duration + 30));
    }

    animateCardDraw(card) {
        const deckEl = document.getElementById('duelly-deck');
        const slotEl = document.getElementById('duelly-current-card');
        if (!this.animationsEnabled() || !deckEl || !slotEl) {
            this.showCurrentCard(card);
            return Promise.resolve();
        }
        const deckRect = deckEl.getBoundingClientRect();
        const slotRect = slotEl.getBoundingClientRect();
        const flyer = document.createElement('div');
        flyer.className = 'duelly-card-flyer';
        flyer.style.left = `${deckRect.left}px`;
        flyer.style.top = `${deckRect.top}px`;
        flyer.style.width = `${deckRect.width}px`;
        flyer.style.height = `${deckRect.height}px`;
        document.body.appendChild(flyer);
        void flyer.offsetWidth;
        flyer.style.transition = `transform ${ANIM_CARD_DRAW_SLIDE_MS}ms cubic-bezier(.4,.1,.3,1)`;
        flyer.style.transform = `translate(${slotRect.left - deckRect.left}px, ${slotRect.top - deckRect.top}px)`;
        return new Promise(resolve => setTimeout(() => {
            this.showCurrentCard(card);
            flyer.style.transition = `opacity ${ANIM_CARD_DRAW_REVEAL_MS}ms ease-out`;
            flyer.style.opacity = '0';
            setTimeout(() => {
                flyer.remove();
                resolve();
            }, ANIM_CARD_DRAW_REVEAL_MS + 20);
        }, ANIM_CARD_DRAW_SLIDE_MS + 20));
    }

    // ─── Notifications ───

    async notif_cardDrawn(args) {
        const deckCount = document.getElementById('duelly-deck-count');
        if (deckCount) deckCount.textContent = `${args.deckCount} ${_('remaining')}`;
        if (args.river) this.renderRiver(args.river);
        await this.animateCardDraw(args.card);
    }

    async notif_currentCardCleared(args) {
        this.clearCurrentCard();
    }

    async notif_riverRefilled(args) {
        this.renderRiver(args.river);
        const deckCount = document.getElementById('duelly-deck-count');
        if (deckCount) deckCount.textContent = `${args.deckCount} ${_('remaining')}`;
    }

    async notif_cardChosen(args) {
        this.showCurrentCard(args.card);
        this.clearSavedCard();
    }

    async notif_volantPlaced(args) {
        const row = parseInt(args.row, 10);
        const col = parseInt(args.col, 10);
        const piece = {
            id: parseInt(args.volant_id, 10),
            row: row,
            col: col,
            piece_type: 'volant',
            piece_color: args.color,
        };
        this.placePieceOnBoard(piece);
    }

    async notif_volantMoved(args) {
        const fromRow = parseInt(args.fromRow, 10);
        const fromCol = parseInt(args.fromCol, 10);
        const toRow = parseInt(args.toRow, 10);
        const toCol = parseInt(args.toCol, 10);

        const fromCell = document.getElementById(`duelly-cell-${fromRow}-${fromCol}`);
        const toCell = document.getElementById(`duelly-cell-${toRow}-${toCol}`);
        const pieceEl = fromCell?.querySelector('.duelly-piece');
        if (!pieceEl || !toCell) return;

        await this.animateMoveBetweenCells(pieceEl, fromCell, toCell);
    }

    async notif_volantStolen(args) {
        const row = parseInt(args.row, 10);
        const col = parseInt(args.col, 10);
        const cell = document.getElementById(`duelly-cell-${row}-${col}`);
        const pieceEl = cell?.querySelector('.duelly-piece');
        await this.animateDestroy(pieceEl);
    }

    async notif_blockerMoved(args) {
        const fromRow = parseInt(args.fromRow, 10);
        const fromCol = parseInt(args.fromCol, 10);
        const toRow = parseInt(args.toRow, 10);
        const toCol = parseInt(args.toCol, 10);
        const revertedIds = (args.revertedIds || []).map(id => parseInt(id, 10));

        const fromCell = document.getElementById(`duelly-cell-${fromRow}-${fromCol}`);
        const toCell = document.getElementById(`duelly-cell-${toRow}-${toCol}`);
        const blockerEl = fromCell?.querySelector('.duelly-blocker');
        if (!blockerEl || !toCell) return;

        const animations = [];

        // Turn reverted blockers back to light [H4] — runs in parallel with the move.
        // Steady state: 1 ID (the previous dark). Opening transition (3rd move): up to 2 IDs.
        for (const id of revertedIds) {
            const prevEl = document.getElementById(`duelly-blocker-${id}`);
            if (prevEl) {
                animations.push(this.animateBlockerColorSwap(prevEl, 'light'));
                this.attachTooltip(prevEl, this.getPieceTooltip({ piece_type: 'blocker', piece_color: 'light' }));
            }
        }

        // Cross-fade the moved blocker to dark while it slides to its new cell.
        animations.push(this.animateBlockerColorSwap(blockerEl, 'dark'));
        animations.push(this.animateMoveBetweenCells(blockerEl, fromCell, toCell));
        this.attachTooltip(blockerEl, this.getPieceTooltip({ piece_type: 'blocker', piece_color: 'dark' }));

        await Promise.all(animations);
    }

    async notif_piocherExtra(args) {
        const deckCount = document.getElementById('duelly-deck-count');
        if (deckCount) deckCount.textContent = `${args.deckCount} ${_('remaining')}`;
    }

    async notif_cardSaved(args) {
        this.showSavedCard(args.card);
    }
}
