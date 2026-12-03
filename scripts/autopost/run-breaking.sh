#!/bin/bash
# Breaking news, once a day at 07:00 Pacific time (owner, 2026-12-03): the news bot finds the day's top defense /
# geopolitics stories and the site posts 4 of them with "Breaking news" ticked, so they show in the homepage's
# Breaking news section. Any category (the bot's sorter picks the main one). These 4 are counted apart from the
# 2 stories per category.
#
# run-daily.sh (cron, 07:00 Pacific) starts it with "now" before the categories. Admin -> Settings -> Automatic
# posting turns it on or off with the daily run.
#
#   run-breaking.sh now      right away (by hand, or from run-daily.sh)
#   run-breaking.sh          only at 07:00 in Los Angeles, after a random wait of up to 25 min
set -u
BOT=/opt/newsbot
SITE=/var/www/globalarmspost.com
PHP=php8.5
IMPORT="$SITE/backend/app/cli/import-articles.php"
LOG="$BOT/logs/breaking.log"
LIST="$BOT/out/breaking.json"

if [ "${1:-}" != "now" ] && [ "$(TZ=America/Los_Angeles date +%H)" != "07" ]; then
    exit 0 # the other of the two cron times (not 07:00 in Los Angeles today)
fi

mkdir -p "$BOT/logs"
exec >>"$LOG" 2>&1
echo "==== breaking news $(date -u '+%Y-%m-%d %H:%M:%S') UTC"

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
NEED=$(sudo -u www-data "$PHP" "$IMPORT" --need breaking)
if [ $? -ne 0 ]; then
    echo "Today's breaking news stories are already posted."
    exit 0
fi

if [ "${1:-}" != "now" ]; then
    WAIT=$(( RANDOM % 1500 )) # not on the dot
    echo "Starting in $(( WAIT / 60 )) min."
    sleep "$WAIT"
fi

cd "$BOT" || exit 1
# The bot lists the 4 + spares (a publisher that refuses the download is skipped for the next one).
if sudo -u newsbot env PYTHONIOENCODING=utf-8 "$BOT/.venv/bin/python" -m newsbot run --per-category 4 --days 1 \
    --category breaking --quiet --site-json "$LIST"; then
    sudo -u www-data "$PHP" "$IMPORT" "$LIST" --auto --breaking
else
    echo "The news bot failed (still $NEED to post)."
fi
echo "==== done $(date -u '+%Y-%m-%d %H:%M:%S') UTC"
