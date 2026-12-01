#!/bin/bash
# Automatic posting, once a day (owner, 2026-12-01): the news bot finds the newest defense articles, N per site
# category, then the site's importer publishes them. Started by cron as root (scripts/autopost/globalarmspost-newsbot.cron);
# the bot runs as the user "newsbot", the importer as www-data (the database's owner). Setup: docs/AUTOPOST.md.
#
# Admin -> Settings -> Automatic posting turns it on or off and sets the number per category: the --check below
# reads that, so nothing here needs changing.
set -u
BOT=/opt/newsbot
SITE=/var/www/globalarmspost.com
PHP=php8.5
IMPORT="$SITE/backend/app/cli/import-articles.php"
LIST="$BOT/out/site-articles.json"
LOG="$BOT/logs/daily.log"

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

# Start at a different minute every night (03:00-03:25 Bangkok), not like clockwork on the dot.
WAIT=$(( RANDOM % 1500 ))
echo "Starting in $(( WAIT / 60 )) min."
sleep "$WAIT"

cd "$BOT" || exit 1
if ! sudo -u newsbot env PYTHONIOENCODING=utf-8 "$BOT/.venv/bin/python" -m newsbot run --per-category "$PER" --days 2 --quiet --site-json "$LIST"; then
    echo "The news bot failed. Nothing imported."
    exit 1
fi

sudo -u www-data "$PHP" "$IMPORT" "$LIST" --auto
echo "==== done $(date -u '+%Y-%m-%d %H:%M:%S') UTC"
