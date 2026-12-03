#!/bin/bash
# Breaking news, once a day at 07:00 Pacific time (owner, 2026-12-03): the news bot finds the day's top defense /
# geopolitics stories and the site posts 4 of them with "Breaking news" ticked, so they show in the homepage's
# Breaking news section. Any category (the bot's sorter picks the main one). The daily run of 2 stories per category
# (run-daily.sh, 03:00 Bangkok) is not changed: these 4 are counted apart from it.
#
# Cron (scripts/autopost/globalarmspost-newsbot.cron) starts this at 14:00 and 15:00 UTC; only the one that is 07:00
# in Los Angeles goes on (15:00 UTC in winter, PST; 14:00 UTC in summer, PDT), so the time stays 07:00 Pacific all year.
# Admin -> Settings -> Automatic posting turns it on or off with the daily run.
#
#   run-breaking.sh          the 07:00 Pacific run (starts at a random minute in the next 25)
#   run-breaking.sh now      the same, right away (by hand)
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
    WAIT=$(( RANDOM % 1500 )) # 07:00-07:25 Pacific, not on the dot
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
