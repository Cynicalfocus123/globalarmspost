#!/bin/bash
# Automatic posting, once a day (owner, 2026-12-01): for EACH site category the news bot finds the newest defense
# articles and the site posts them right away, then the next category. Started by cron as root
# (scripts/autopost/globalarmspost-newsbot.cron); the bot runs as the user "newsbot", the importer as www-data (the
# database's owner). Setup: docs/AUTOPOST.md.
#
# Admin -> Settings -> Automatic posting turns it on or off and sets the number per category: the --check below
# reads that, so nothing here needs changing. The importer keeps it to that number per category per day, and never
# posts the same news twice (same headline words or same picture as a story of the last days).
#
#   run-daily.sh          the nightly run (starts at a random minute in the next 25)
#   run-daily.sh now      the same, right away (by hand)
set -u
BOT=/opt/newsbot
SITE=/var/www/globalarmspost.com
PHP=php8.5
IMPORT="$SITE/backend/app/cli/import-articles.php"
LOG="$BOT/logs/daily.log"
CATEGORIES="land air naval space global-news business asia middle-east-africa europe us"

mkdir -p "$BOT/logs"
exec >>"$LOG" 2>&1
echo "==== $(date -u '+%Y-%m-%d %H:%M:%S') UTC"

CHECK=$(sudo -u www-data "$PHP" "$IMPORT" --check)
rc=$?
if [ "$rc" -eq 3 ]; then
    echo "Automatic posting is off (Admin -> Settings). Nothing done."
    exit 0
fi
if [ "$rc" -ne 0 ]; then
    echo "Could not read the site's setting (exit $rc): $CHECK"
    exit 1
fi
PER="${CHECK#on }"

if [ "${1:-}" != "now" ]; then
    # Start at a different minute every night (03:00-03:25 Bangkok), not like clockwork on the dot.
    WAIT=$(( RANDOM % 1500 ))
    echo "Starting in $(( WAIT / 60 )) min."
    sleep "$WAIT"
fi

cd "$BOT" || exit 1
for CAT in $CATEGORIES; do
    LIST="$BOT/out/$CAT.json"
    echo "---- $CAT"
    # Skip a category that already has its stories today (no search, no Google requests).
    if ! sudo -u www-data "$PHP" "$IMPORT" --need "$CAT" >/dev/null; then
        echo "$CAT already has its stories today."
        continue
    fi
    if sudo -u newsbot env PYTHONIOENCODING=utf-8 "$BOT/.venv/bin/python" -m newsbot run --per-category "$PER" --days 5 \
        --category "$CAT" --quiet --site-json "$LIST"; then
        sudo -u www-data "$PHP" "$IMPORT" "$LIST" --auto
    else
        echo "The news bot failed for $CAT; next category."
    fi
done
echo "==== done $(date -u '+%Y-%m-%d %H:%M:%S') UTC"
