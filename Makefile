# Quality tools toolbox (shared across BGA projects)
export PATH := $(HOME)/.bga-tools/vendor/bin:$(PATH)

BGA_USER   := GoOn
BGA_HOST   := 1.studio.boardgamearena.com
BGA_PORT   := 2022
BGA_GAME   := duelly
BGA_REMOTE := $(BGA_GAME)
BGA_SCP    := scp -i ~/.ssh/id_rsa -P $(BGA_PORT) -o IdentitiesOnly=yes

DEPLOY_ROOT := gameinfos.inc.php dbmodel.sql stats.json gameoptions.json gamepreferences.json
DEPLOY_PHP  := modules/php/Game.php
DEPLOY_JS   := modules/js/Game.js
DEPLOY_CSS  := duelly.css

check:
	@php -l modules/php/Game.php
	@for f in modules/php/States/*.php; do php -l "$$f" || exit 1; done
	@php -l gameinfos.inc.php
	@echo "✓ PHP OK"

# Quality loop — auto-apply (CS-Fixer + Rector). Use after reviewing fix-dry.
fix:
	@echo "→ PHP-CS-Fixer (apply)"
	@php-cs-fixer fix
	@echo "→ Rector (apply)"
	@rector process

# Quality loop — dry-run, no file changes. Shows what fix would do.
fix-dry:
	@echo "→ PHP-CS-Fixer (dry-run)"
	@php-cs-fixer fix --dry-run --diff || true
	@echo "→ Rector (dry-run)"
	@rector process --dry-run || true

# Static analysis — never modifies files.
# PHPMD/PDepend stderr is muted: PHP 8.5 emits deprecation warnings on these tools (no upstream fix yet).
analyze:
	@echo "→ PHPStan (level max + baseline)"
	@phpstan analyse --memory-limit=512M --no-progress || true
	@echo "→ PHPMD"
	@php -d error_reporting='E_ALL & ~E_DEPRECATED & ~E_USER_DEPRECATED' \
	     -d display_errors=stderr \
	     $$HOME/.bga-tools/vendor/phpmd/phpmd/src/bin/phpmd \
	     modules/php,gameinfos.inc.php text phpmd.xml 2>/dev/null || true

# Full local "PR review" — read-only, safe to run anytime.
audit: check fix-dry analyze
	@echo "✓ Audit complete (read-only)"

deploy: check
	$(BGA_SCP) $(DEPLOY_ROOT) $(BGA_USER)@$(BGA_HOST):$(BGA_REMOTE)/
	$(BGA_SCP) $(DEPLOY_CSS) $(BGA_USER)@$(BGA_HOST):$(BGA_REMOTE)/$(BGA_GAME).css
	$(BGA_SCP) $(DEPLOY_PHP) $(BGA_USER)@$(BGA_HOST):$(BGA_REMOTE)/modules/php/
	$(BGA_SCP) $(wildcard modules/php/States/*.php) $(BGA_USER)@$(BGA_HOST):$(BGA_REMOTE)/modules/php/States/
	$(BGA_SCP) $(DEPLOY_JS) $(BGA_USER)@$(BGA_HOST):$(BGA_REMOTE)/modules/js/
	@echo "✓ Deployed"

deploy-img:
	$(BGA_SCP) img/* $(BGA_USER)@$(BGA_HOST):$(BGA_REMOTE)/img/
	@echo "✓ Images deployed"
