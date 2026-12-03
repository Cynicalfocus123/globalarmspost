#!/bin/bash
# Automatic posting, once a day at 07:00 Pacific time (owner, 2026-12-03; was 03:00 Bangkok): first the day's 4
# Breaking news stories (run-breaking.sh), then for EACH site category the news bot finds the newest defense
# articles and the site posts them right away, then the next category. Started by cron as root
# (scripts/autopost/globalarmspost-newsbot.cron); the bot runs as the user "newsbot", the importer as www-data (the
# database's owner). Setup: docs/AUTOPOST.md.
#
# Admin -> Settings -> Automatic posting turns it on or off and sets the number per category: the --check below
# reads that, so nothing here needs changing. The importer keeps it to that number per category per day, and never
# posts the same news twice (same headline words or same picture as a story of the last days).
#
# Cron starts it at 14:00 and 15:00 UTC; only the one that is 07:00 in Los Angeles goes on (15:00 UTC in winter, PST;
# 14:00 UTC in summer, PDT), so it stays 07:00 Pacific all year.
#
#   run-daily.sh          the daily run (starts at a random minute in the next 25)
#   run-daily.sh now      the same, right away (by hand)
set -u
if [ "${1:-}" != "now" ] && [ "$(TZ=America/Los_Angeles date +%H)" != "07" ]; then
    exit 0 # the other of the two cron times (not 07:00 in Los Angeles today)
fi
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
    # Start at a different minute every day (07:00-07:25 Pacific), not like clockwork on the dot.
    WAIT=$(( RANDOM % 1500 ))
    echo "Starting in $(( WAIT / 60 )) min."
    sleep "$WAIT"
fi

# Breaking news first (4 a day, "Breaking news" ticked; its own log, breaking.log), then the categories as before.
"$BOT/run-breaking.sh" now
echo "Breaking news run finished (log: $BOT/logs/breaking.log)."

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
