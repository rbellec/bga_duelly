#!/usr/bin/env bash
# Installs a git pre-commit hook that runs `make audit` on every commit.
# Opt-in: run this script once per clone if you want the audit loop automated.
# To remove later: rm .git/hooks/pre-commit

set -euo pipefail

REPO_ROOT="$(git rev-parse --show-toplevel)"
HOOK="$REPO_ROOT/.git/hooks/pre-commit"

if [[ -e "$HOOK" ]]; then
    echo "✗ A pre-commit hook already exists at $HOOK"
    echo "  Inspect it before overwriting:"
    echo "    cat $HOOK"
    exit 1
fi

cat > "$HOOK" <<'HOOK_EOF'
#!/usr/bin/env bash
# Auto-installed by scripts/install-precommit-hook.sh
# Runs `make audit` (read-only) before each commit. Aborts the commit on failure.
set -e
exec make audit
HOOK_EOF

chmod +x "$HOOK"
echo "✓ Pre-commit hook installed at $HOOK"
echo "  It will run 'make audit' on every commit."
echo "  To remove: rm $HOOK"
