#!/usr/bin/env bash
# Runs on the server, inside the deployment root, as the site account:
#   git show <sha>:scripts/deploy.sh | bash -s -- <sha> [--dry-run]
# scripts/deploy.ps1 does that from a developer machine.

set -Eeuo pipefail

# The whole script is parsed before anything runs, so a command that reads
# stdin cannot swallow the rest of it.
main() {
    TARGET="${1:?usage: deploy.sh <commit> [--dry-run]}"
    DRY_RUN=0
    [[ "${2:-}" == "--dry-run" ]] && DRY_RUN=1

    PHP="${PHP_BIN:-php}"
    COMPOSER="${COMPOSER_BIN:-composer}"
    BACKUP_DIR="${DEPLOY_BACKUP_DIR:-$(dirname "$PWD")/backups/deploys}"
    KEEP_BACKUPS=10

    [[ -f artisan && -d .git ]] || fail "Not a deployment root: $PWD"
    [[ -z "$(git status --porcelain --untracked-files=no)" ]] \
        || fail "Tracked files were edited on the server; review them first: git status"

    git fetch --quiet origin main
    TARGET="$(git rev-parse --verify "$TARGET^{commit}")"
    PREVIOUS="$(git rev-parse HEAD)"

    if [[ "$PREVIOUS" == "$TARGET" ]]; then
        step "Already at ${TARGET:0:7}, nothing to deploy."
        return 0
    fi
    git merge-base --is-ancestor "$PREVIOUS" "$TARGET" \
        || fail "${TARGET:0:7} is not a fast-forward of ${PREVIOUS:0:7}."

    local changed
    changed="$(git diff --name-only "$PREVIOUS" "$TARGET")"
    DEPS=0
    MIGRATIONS=0
    grep -qx 'composer.lock' <<<"$changed" && DEPS=1
    grep -q '^database/migrations/' <<<"$changed" && MIGRATIONS=1

    step "Deploy ${PREVIOUS:0:7} -> ${TARGET:0:7}"
    git log --oneline "$PREVIOUS..$TARGET"
    echo "composer install: $(yesno $DEPS) | new migrations: $(yesno $MIGRATIONS) | maintenance mode: $(yesno $((DEPS | MIGRATIONS)))"

    if ((DRY_RUN)); then
        step "Dry run: nothing was changed."
        return 0
    fi

    LOCK="storage/framework/deploy.lock"
    mkdir "$LOCK" 2>/dev/null || fail "Another deploy is running (remove $LOCK if it is stale)."
    SWITCHED=0
    DOWN=0
    BACKUP=""
    CNF=""
    trap finish EXIT

    backup_database

    if ((DEPS | MIGRATIONS)); then
        step "Maintenance mode on"
        "$PHP" artisan down --retry=30
        DOWN=1
    fi

    step "Update code"
    SWITCHED=1
    git merge --ff-only --quiet "$TARGET"
    ((DEPS)) && install_dependencies

    step "Migrate and rebuild caches"
    "$PHP" artisan optimize:clear
    "$PHP" artisan migrate --force
    rebuild_caches

    if ((DOWN)); then
        "$PHP" artisan up
        DOWN=0
    fi

    step "Health check"
    health_check

    SWITCHED=0
    step "Deployed ${TARGET:0:7}. Database backup: $BACKUP"
}

step() { printf '\n==> %s\n' "$*"; }
fail() { printf 'ERROR: %s\n' "$*" >&2; exit 1; }
yesno() { (($1)) && echo yes || echo no; }

# Boots Laravel and runs a snippet, so settings come from the same place the site reads them.
laravel() {
    "$PHP" -r 'require "vendor/autoload.php"; $app = require "bootstrap/app.php";
        $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
        eval($argv[1]);' -- "$@"
}

install_dependencies() {
    "$COMPOSER" install --no-dev --optimize-autoloader --no-interaction
}

rebuild_caches() {
    "$PHP" artisan config:cache
    "$PHP" artisan route:cache
    "$PHP" artisan view:cache
    "$PHP" artisan queue:restart
}

backup_database() {
    step "Back up the database"
    local dump database
    dump="$(command -v mariadb-dump || command -v mysqldump)" || fail "mysqldump not found."

    umask 077
    mkdir -p "$BACKUP_DIR"
    # The password goes through a private options file, never the command line.
    CNF="$(mktemp)"
    database="$(laravel '
        $c = app("db")->connection()->getConfig();
        $q = fn ($v) => "\"".addcslashes((string) $v, "\\\"")."\"";
        $lines = ["[client]", "user=".$q($c["username"]), "password=".$q($c["password"])];
        if (! empty($c["unix_socket"])) { $lines[] = "socket=".$q($c["unix_socket"]); }
        else { $lines[] = "host=".$q($c["host"]); $lines[] = "port=".(int) $c["port"]; }
        file_put_contents($argv[2], implode("\n", $lines)."\n");
        echo $c["database"];
    ' "$CNF")"

    BACKUP="$BACKUP_DIR/$(date +%Y%m%d-%H%M%S)-${PREVIOUS:0:7}.sql.gz"
    "$dump" --defaults-extra-file="$CNF" --single-transaction --quick --no-tablespaces "$database" | gzip >"$BACKUP"
    gzip -t "$BACKUP"
    rm -f "$CNF"
    echo "$BACKUP ($(du -h "$BACKUP" | cut -f1))"

    # Only files this script wrote live in this directory.
    ls -1t "$BACKUP_DIR"/*.sql.gz | tail -n +$((KEEP_BACKUPS + 1)) | xargs -r rm -f --
    umask 022
}

health_check() {
    local url attempt
    url="$(laravel 'echo rtrim(config("app.url"), "/");')/up"
    for attempt in 1 2 3; do
        if curl -fsS -m 30 -o /dev/null "$url"; then
            echo "$url OK"
            return 0
        fi
        sleep 3
    done
    echo "$url did not answer." >&2
    return 1
}

finish() {
    local status=$?
    trap - EXIT
    set +e
    [[ -n "$CNF" ]] && rm -f "$CNF"

    if ((status != 0 && SWITCHED)); then
        if ((MIGRATIONS)); then
            # Old code on a half-migrated schema is worse than a closed site.
            "$PHP" artisan down --retry=60
            printf '\nDEPLOY FAILED with new migrations. The site stays in maintenance mode.\n' >&2
            printf 'Previous revision: %s\nDatabase backup:   %s\n' "$PREVIOUS" "$BACKUP" >&2
            printf 'See "Rollback" in docs/deployment-guide.md.\n' >&2
        else
            printf '\nDEPLOY FAILED, restoring %s\n' "${PREVIOUS:0:7}" >&2
            git reset --hard --quiet "$PREVIOUS"
            ((DEPS)) && install_dependencies
            "$PHP" artisan optimize:clear
            rebuild_caches
            "$PHP" artisan up
        fi
    elif ((status != 0 && DOWN)); then
        "$PHP" artisan up
    fi

    rmdir "$LOCK"
    exit "$status"
}

main "$@" </dev/null
