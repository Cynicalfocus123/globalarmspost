# Automatic posting (news bot on the VPS)

Owner, 2026-12-01: every day at **07:00 Pacific time** (owner, 2026-12-03; was 03:00 Bangkok) the news bot finds the newest defense articles, **2 per
site category** (Land, Air, Naval, Space, Global news, Business, Asia, Middle East and Africa, Europe, U.S.), and
the site publishes them at once (the publishers already gave permission): headline, published time, main picture
(WebP + AVIF), the text cleaned to the site's own HTML, the publisher in the credits line and a link to the
original at the end. No draft step.

**Breaking news** (owner, 2026-12-03): in the same run, first (`run-breaking.sh`), the bot also finds
the day's top defense / geopolitics stories and the site posts **4** of them with **Breaking news** ticked, so they
show in the homepage's Breaking news section (any category; the bot's sorter picks the main one). These 4 are counted
apart: the 2 stories per category above are not changed.

**On / off and the number per category: Admin → Settings → Automatic posting.** (The same switch turns breaking news on or off.) The card also shows the last
run: when, how many were added, the stories (links to the editor) and the problems.

## The parts

| Part | Where on the VPS | In the repo |
|---|---|---|
| News bot (Python) | `/opt/newsbot/` (user `newsbot`) | not in git: `D:\mstar companies\bot system` |
| Importer | `/var/www/globalarmspost.com/backend/app/cli/import-articles.php` (runs as `www-data`) | `public/app/cli/import-articles.php` |
| Daily script | `/opt/newsbot/run-daily.sh` | `scripts/autopost/run-daily.sh` |
| Breaking news script | `/opt/newsbot/run-breaking.sh` (4 a day; started by `run-daily.sh` before the categories) | `scripts/autopost/run-breaking.sh` |
| Timer | `/etc/cron.d/globalarmspost-newsbot` (14:00 + 15:00 UTC; `run-daily.sh` goes on only at the one that is 07:00 in Los Angeles: 15:00 UTC in winter, 14:00 UTC in summer) | `scripts/autopost/globalarmspost-newsbot.cron` |
| Log rotation | `/etc/logrotate.d/newsbot` | `scripts/autopost/newsbot.logrotate` |
| Log | `/opt/newsbot/logs/daily.log`, `/opt/newsbot/logs/breaking.log` | |

How one run goes: `run-daily.sh` asks the site whether automatic posting is on (`import-articles.php --check`,
"on 2" or "off"); if on, the bot runs `python -m newsbot run --per-category 2 --days 5` and writes
`/opt/newsbot/out/site-articles.json` (headline, link, publisher, time, site categories with the main one first);
then the importer (`--auto`) adds at most 2 new stories per main category, skips any already on the site, and saves
the report the Settings page shows. One run at a time (lock file `backend/storage/autopost.lock`).

**Polite pace** (2026-12-01): the run starts at a random minute between 07:00 and 07:25 Pacific; the bot waits a random
2–6 s between requests to a site and 5–12 s between requests to Google News (which had answered 429 "too many
requests" to a burst), reads at most 3 candidates per needed story with publisher feeds first, and after a 429 waits
what the site asks (Retry-After) or longer before asking again; the importer waits 2–6 s between publisher pages. A
run takes about 20–30 minutes. Nothing here disguises the bot or gets past a block.

**Simple website mode** (owner, 2026-12-01: "the goal is to find 2 articles for each category"; `newsbot/site_mode.py`):
one Google News search per category (`site_searches` in the bot's `config.yaml`) plus the defense publishers' own
feeds (Defense News, Breaking Defense, The War Zone, Defense One, Naval News, SpaceNews; general news feeds marked
`general: true` are left out). Category by category, the newest candidates are opened one at a time (at most 12)
until the category has 2 + 1 spare; then the next category. About 10 minutes. Test: 30 of 30 (3 for every category).

**Full categories are skipped:** before searching a category the script asks `import-articles.php --need <slug>`
("full" when it already has its 2 today). Stories you post yourself in the admin are never limited or counted.
**Category feeds:** feeds marked `for: [space]` in the bot's `config.yaml` give that category candidates directly,
without Google (Space: Air & Space Forces Magazine, Breaking Defense Space, DefenseScoop; Middle East and Africa:
The Defense Post, defenceWeb, Military Africa, Times of Israel).

**Category by category, posted at once:** `run-daily.sh` searches one category (`newsbot run --category land`, about
1–3 minutes) and the importer posts it right away, then the next category. **At most 2 per category per day**
(every run of the day counts), and **never the same news twice**: a headline about the same event as a story of the
last 5 days (same key words), or the same photo as a recent story, is skipped and the spare is used.
By hand, at once: `/opt/newsbot/run-daily.sh now` (log `/opt/newsbot/logs/daily.log`).

The bot lists **spares** (about 4 candidates per category for 2 stories): a publisher that refuses the site's
download (HTTP 403) or whose text cannot be read is skipped, and the next article of that category is used. Refusing
sites are respected, never worked around (owner, 2026-12-01).

**It only adds.** Nothing on the site is deleted or rewritten: the stories already there (up to 19 Nov 2026 when
this was set up) stay as they are; an existing story with the same headline is skipped (it may only get a missing
picture or an extra category). The bot looks back **5 days** (owner, 2026-12-01: every category gets at least 2 stories, any from the last 5 days), so it does not fill older gaps by itself.

The importer fetches pages and pictures only from public internet addresses (never the server itself or its
network), pinned to the checked address with every redirect checked again (`app/lib/remote.php`).

**Breaking news run** (`run-breaking.sh now`, started by `run-daily.sh` after its random wait, before the categories): `--check`, then `import-articles.php --need breaking` (how many of the
day's 4 are still to come, or "full"), a random wait of 0–25 min, `python -m newsbot run --per-category 4 --days 1
--category breaking` (since 2026-12-04: first the world news sites' own feeds, `for: [breaking]` in `config.yaml`:
BBC World, Al Jazeera, ABC News International, The Independent World, CNN World; taking turns between
them, newest first; then the defense publishers' feeds; the Google News search `site_searches.breaking` = "world news
OR geopolitics OR world politics OR war OR ceasefire OR missile strike OR NATO OR sanctions" last; each story must
pass the war / defense / world politics keyword check; up to 40 read; the list is ranked by war / world politics words
in the headline, so the site's 4 are the strongest and the rest are spares), then `import-articles.php /opt/newsbot/out/breaking.json --auto --breaking`: at most 4 new
stories a day in all, Breaking news ticked, counted apart from the categories (`autopost_day.breaking`). The same
rules as the daily run: never the same news twice, refusing publishers skipped, polite pauses. By hand:
`/opt/newsbot/run-breaking.sh now`.

**Google News refuses the VPS** (2026-12-03: all 20 Google links failed, `resolved=0 errors=20`, 0 breaking news
stories; the categories were fine because they read the publishers' feeds first): after 3 Google links in a row fail,
the bot stops asking Google for that run and uses the feeds; a failed Google link does not count as a read. The log
(`breaking.log`, `daily.log`) now lists why candidates were not used (`not used: ...`: Google link not opened, blocked,
too short / paywall, not about defense or world politics) and the ranked breaking list (`breaking: N in headline`).
Left out on purpose: Reuters, WSJ, Washington Post, Economist (paywall or block), Sky News (blocks bots), The Guardian and France 24
(the site's importer gets HTTP 403; France 24 only from the VPS), UPI and Euronews (text too short).

**Same news, other words** (2026-12-04): besides the headline check (`same_story()`, the last 5 days), the importer
compares each new story's text (headline + summary + the first 400 characters, `story_text()` / `same_story_text()`:
40 % of the words, or 30 % and 3 of the same names) with the stories already posted automatically that day (breaking
news and every category) and the ones of the same run. Only the same day: over a week, different stories about the
same war look alike. In the test this caught 2 of 3 extra copies of one Rubio / NATO story.

**The day** for "N per category per day" and "4 breaking news a day" is the **Los Angeles date** (`DAY_TZ` in the
importer; a count saved under the old Bangkok day starts over once).

### Moving the VPS to 07:00 Pacific + breaking news (2026-12-03)

1. Upload the new site code (`live/backend/app/` → `/var/www/globalarmspost.com/backend/app/`, the usual way).
2. Upload the bot's changed files from `D:\mstar companies\bot system` to `/opt/newsbot/`: `newsbot/site_mode.py`,
   `newsbot/cli.py`, `config.yaml`.
3. Copy `scripts/autopost/run-daily.sh` and `run-breaking.sh` to `/opt/newsbot/`, and `globalarmspost-newsbot.cron` to
   `/etc/cron.d/globalarmspost-newsbot` (it replaces the 20:00 UTC line); then
   `chown root:root /opt/newsbot/run-daily.sh /opt/newsbot/run-breaking.sh && chmod 755 /opt/newsbot/run-daily.sh /opt/newsbot/run-breaking.sh && chmod 644 /etc/cron.d/globalarmspost-newsbot`.
4. Check (no posting): `TZ=America/Los_Angeles date` shows the Pacific time; the next run is at 07:00 of it.
   To try the breaking news part at once: `/opt/newsbot/run-breaking.sh now`, then
   `tail -n 40 /opt/newsbot/logs/breaking.log` and look at the homepage's Breaking news section.

### Breaking news with no category (2026-12-04, task B27)

1. Upload the new site code (`live/backend/app/` → `/var/www/globalarmspost.com/backend/app/`) and run the migrations
   as www-data (`sudo -u www-data php /var/www/globalarmspost.com/backend/app/cli/migrate.php`): migration 014 adds the
   Breaking news category (`/breaking`), renames the header's "Geopolitics" to "Global News", and adds the view tables.
2. Upload the bot's `newsbot/site_mode.py` from `D:\mstar companies\bot system` to `/opt/newsbot/newsbot/`: a breaking
   story the sorter cannot place is now sent with no category (was: Global news), and the site puts it under Breaking news.

## Setup on the VPS (once)

The owner does these one at a time in the VPS terminal (Hostinger → VPS → Browser terminal, signed in as root),
with a screenshot after each. Nothing of agemaglobal.com or mstardefense is touched.

1. **Upload the new site code** (the importer and the Settings card) the usual way (`docs/DEPLOY.md`, the VPS part).
2. **PHP parts the importer needs:**
   `php8.5 -m | grep -E -i '^(curl|gd|dom|mbstring|pdo_sqlite)$'` must list all five. Missing ones:
   `apt install php8.5-curl php8.5-gd php8.5-xml php8.5-mbstring php8.5-sqlite3`.
3. **Python:** `apt install python3 python3-venv`.
4. **The bot user and folder:** `useradd --system --home /opt/newsbot --shell /usr/sbin/nologin newsbot`, then
   `mkdir -p /opt/newsbot`.
5. **Upload the bot:** on the PC, in PowerShell:
   `tar -czf D:\dev\tmp\newsbot.tar.gz --exclude=.venv --exclude=logs --exclude=out --exclude=out_ns --exclude=__pycache__ --exclude=newsbot.sqlite3* -C "D:\mstar companies\bot system" .`
   then `scp D:\dev\tmp\newsbot.tar.gz root@72.62.3.111:/opt/newsbot/` and on the VPS
   `tar -xzf /opt/newsbot/newsbot.tar.gz -C /opt/newsbot`.
6. **Bot packages:** `python3 -m venv /opt/newsbot/.venv && /opt/newsbot/.venv/bin/pip install -r /opt/newsbot/requirements.txt`.
7. **The daily script and the timer:** copy `scripts/autopost/run-daily.sh` to `/opt/newsbot/run-daily.sh`,
   `globalarmspost-newsbot.cron` to `/etc/cron.d/globalarmspost-newsbot`, `newsbot.logrotate` to
   `/etc/logrotate.d/newsbot`; then
   `chmod 755 /opt/newsbot/run-daily.sh && chmod 644 /etc/cron.d/globalarmspost-newsbot && chown -R newsbot:newsbot /opt/newsbot && mkdir -p /opt/newsbot/logs`.
   The script itself stays root-owned: `chown root:root /opt/newsbot/run-daily.sh` (cron runs it as root).
8. **Clock:** `timedatectl` must say `Time zone: Etc/UTC` (the timer's 14:00 and 15:00 are UTC). Otherwise change the hour in
   the cron file.
9. **First run by hand:** `/opt/newsbot/run-daily.sh`, then `tail -n 60 /opt/newsbot/logs/daily.log`, and look
   at Admin → Settings → Automatic posting and the homepage.
10. **The PC:** turn off its own 07:30 job so the PC no longer runs the bot:
    `schtasks /Change /TN "newsbot daily digest" /DISABLE`.

## Every day after that

Nothing. To stop: Admin → Settings → Automatic posting → untick → Save. To see what happened:
the Settings card, or `tail -n 100 /opt/newsbot/logs/daily.log` on the VPS.

## On the PC (by hand, into the local site in live/)

`php -d extension=pdo_sqlite -d extension=gd scripts/import-articles.php "D:/mstar companies/bot system/out/site-articles.json" [--dry-run]`
(the same importer; also reads the older `out/articles.md`). Bot in website mode on the PC:
`.venv\Scripts\python.exe -m newsbot run --per-category 2 --days 5`.
