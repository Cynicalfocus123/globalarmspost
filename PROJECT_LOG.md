# Global Arms Post website — project log

Tracks every change, where it lives, and whether `live/` matches `git/`.
Newest entry first. Wireframes: [docs/wireframes.html](docs/wireframes.html)

## Links
- Repository: https://github.com/Cynicalfocus123/globalarmspost
- Commits: https://github.com/Cynicalfocus123/globalarmspost/commits/main
- GitHub Actions: https://github.com/Cynicalfocus123/globalarmspost/actions (since step 5: PHPStan level 6 on every push, `.github/workflows/check.yml`; the Playwright suite runs on the owner's PC)

## Hard rules
1. **Never delete anything.** Sync only adds or overwrites. Stale files are listed so a person can decide. Any deletion needs the owner's yes to that exact deletion first. **Exception (owner, 2026-12-04):** `Claude outputs/Upload to server/` is the one upload folder (ZIPs, `HOW TO UPLOAD.txt`, bot files), overwritten every time; `npm run zips` removes its older `globalarmspost-*.zip` first; no dated or versioned upload folders. **One exception (owner's rule, 2026-11-03):** old task list Excel files with a version in the name are removed (rule 7; since 2026-11-05 there is only one file, updated in place).
2. **Two separate folders**, both updated on every change:
   - `git/`: source code. This is the repo pushed to GitHub.
   - `live/`: what goes to Hostinger, built from `git/public/` in two folders (owner, 2026-11-12): `live/frontend/` is uploaded **into** `public_html` (index.php, .htaccess, assets, uploads, icons) and `live/backend/` **next to** it (`app/` = all code + `config.php`, `storage/` = cache, sessions, backups). No picture or asset is in `backend/`, no code in `frontend/`. Sync never overwrites the server's own data: `backend/app/config.php`, `frontend/uploads/`, `backend/storage/`. How to upload: [docs/DEPLOY.md](docs/DEPLOY.md).
3. **A change is done only when** it is committed and pushed, `live/` is rebuilt from that commit, and `npm run verify:live` says they match. **`git/` and `live/` are always updated at the same time** with every change or addition. If only one of them is updated, the task is not done. (Owner's rule, 2026-11-03.)
4. Every update shows a wireframe, the GitHub link, the changes, and the Actions run.
5. **Every time a task is updated or finished, update all `.md` files** (`PROJECT_LOG.md`, `CLAUDE.md`, `README.md` and any other `.md` in the project) in the same change, so they always match the code. (Owner's rule, 2026-11-03.)
6. **Show every code change in the Claude app's diff panel** (split view, right side) before it is committed. The Claude session works inside `git/`, so the app finds the repository. New files are marked with `git add -N` so they show in the diff too. (Owner's rule, 2026-11-03.)
7. **Keep the task list Excel up to date** in **one file only**: `Claude outputs/Global Arms Post task list.xlsx`, built from `docs/tasks.json` by `python scripts/build-tasks.py`. **Never make a new Excel file:** the same file is updated, changed and has rows deleted in place (owner's hard rule, 2026-11-05). Every new task goes in. Each rebuild bumps the version number, which is shown inside the file (not in its name). Status rules (owner's rule, 2026-11-03):
   - **Not started:** not begun yet.
   - **Pending:** started but not finished, or waiting for something.
   - **Done:** finished **and approved by the owner** (code also tested, committed and pushed). It is then removed from Not started and Pending and appears only on the Done tab.
8. **Every prompt starts with reading the hard rules** in `PROJECT_LOG.md` and `CLAUDE.md`, and the work follows them. (Owner's rule, 2026-11-03.)
9. **`live/` is not on GitHub.** It is a plain folder next to `git/`, and it mirrors `git/` exactly: every backend and frontend change is in both. Links differ by copy (owner's rule, 2026-11-03):
   - **`git/`:** in-page links use `#`, like One Taste (e.g. `/#asia`).
   - **`live/`:** never uses `#` links. Every page has its own proper address: `globalarmspost.com/home`, `globalarmspost.com/asia`, `globalarmspost.com/europe` and so on (see the URL map).
   - All links go through one `site_link()` function (`public/app/lib/link.php`), so the two copies can never drift apart. (PHP already has a built-in `link()`, so ours is named `site_link()`.)
10. **Every change looks and works right on all modern phones, tablets and desktops** (owner's rule, 2026-11-03). This covers text, images, menus, buttons, admin pages, everything.
    - **Browsers:** Chrome, Edge, Safari (Mac + iPhone/iPad) and Firefox, current versions.
    - **Widths:** 320 px up to 1920 px. No sideways scroll, no cut-off or overlapping text, no squashed or stretched images.
    - **Menus:** usable by touch on phones and tablets.
    - **Tests:** every change is tested on phone, tablet and desktop, in Chromium, Firefox and WebKit (Safari's engine). A change that breaks on any of them is not done.
    - **The admin is desktop-first** (owner's decision, 2026-11-11): admins work on desktops and laptops, so the admin on desktop and laptop must never fail. Phones and tablets are not needed for the admin: an admin test that fails only on a phone or tablet is skipped there with that written reason. The public site (readers) still has to work on phones, tablets and desktops.
11. **Build first, then test** (owner's hard rule, 2026-11-05). No trial or partial test runs while building. Finish all the code of the step first; only then run the tests: one full run of the live copy, and if it is good, stop (owner, 2026-11-10/11: no repeat runs; only `live/` is tested because it is what goes to the real server). **Short runs** (owner, 2026-11-14: a full run is too long and wastes tokens): run only the spec files the change touches (plus `admin-setup.spec`) on the 9 live projects, in two parts: (1) `npx playwright test admin-setup.spec <specs> --project=setup-live --project=live-<engine>-<device>` (×9); (2) only when `menu.spec`/`admin-publish.spec` are touched, `PUBLISH_ONLY=1 npx playwright test admin-setup.spec <publish specs>` after part 1. The whole suite only when the owner asks.
12. **The site's content is kept in `live/` for good; nothing is reset** (owner's hard rule, 2026-11-14). Every story, picture, category, tag, author and admin account is saved through the site's own backend (the same `story_save()` the admin's Save uses) into the real `live/` folder: the database is `live/backend/storage/site.sqlite`, the pictures are in `live/frontend/uploads/`. The local site (`npm run site` or `.claude/launch.json` "local-site", http://localhost:8092) runs straight from `live/`, so nothing is copied and nothing starts empty. Builds never touch these folders (they are server data, rule 2). Every deploy ZIP (`npm run zips`, `scripts/make-zips.py`) carries the latest database and every picture. The throwaway preview (8091) and the test runs are only for testing.

## Folder layout
```
global arm post new site/
├─ git/    ← source + this log (GitHub repo); links use # (/#asia)
│  └─ public/   ← the site itself (PHP)
└─ live/   ← NOT on GitHub; the same code as git/, with proper addresses (/asia, /home) (npm run build:live)
   ├─ frontend/   → upload INTO public_html (index.php, .htaccess, assets/, uploads/, icons)
   └─ backend/    → upload NEXT TO public_html (app/ = code + config.php, storage/ = server data)
```

## URL map (git → live)
| Page | git copy | live copy (globalarmspost.com) |
|---|---|---|
| Home | `/#home` (and `/`) | `/home` (and `/`) |
| Homepage section | `/#asia`, `/#europe` … | `/asia`, `/europe` … (the category page) |
| Category page | `/#asia` → category page | `/asia`, `/middle-east-africa`, `/land`, `/air` … |
| Subcategory | `/#regions/asia` | `/asia` (own address; breadcrumb shows Regions › Asia) |
| Tag page | `/#tag/usa` | `/tag/usa` |
| Author page | `/#author/jane-doe` | `/author/jane-doe` (task B26) |
| Breaking news alone | `/#news/{slug}` | `/breaking/{slug}` (category Breaking news, task B27) |
| Google News sitemap | `/news-sitemap.xml` | `/news-sitemap.xml` (task B26) |
| Article | `/#news/{slug}` | `/{category}/{slug}`, e.g. `/europe/us-lift-sanctions-turkey` |
| Search | `/#search?q=` | `/search?q=ukraine+war` |
| Contact, about … | `/#contact` | `/contact`, `/about` |
| Admin | `/admin` (no `#`, same in both) | `/admin`, `/admin/stories`, `/admin/stories/{id}`, `/admin/homepage` … |

- In `live/`, category addresses sit at the top level (`/asia`, not `/category/asia`). Some names are reserved, so a category can't take them: `home`, `admin`, `api`, `search`, `tag`, `author`, `install`, `assets`, `uploads`, `feed`, `sitemap.xml`, `news-sitemap.xml`, `robots.txt`, `app`, `storage`.
- Old WordPress links (e.g. `/category/europe/`, `/2026/07/slug/`) get a 301 redirect to the new addresses.

## How to make a change (every time)
1. Code the change in `git/`.
2. Run the full test suite once on the live copy, on phone, tablet and desktop (Chromium, Firefox, WebKit). Every test must get a result (if the publish phase was skipped, run it with `PUBLISH_ONLY=1`). List every skipped test by name with its reason.
3. Update every `.md` file (rule 5).
4. Show the changes in the diff panel (rule 6).
5. Commit, rebuild `live/`, verify it matches, push.

Commands (run in `git/`):
- `npm test` — full suite, all browsers and devices, both copies (real PHP server + SQLite, started and stopped by Playwright). `ENGINES=chromium npm test` runs one engine.
- `npm run build:live` — rebuild `live/` from the current commit (commit first).
- `npm run verify:live` — check `live/` matches the commit.
- `npm run build:logo` — rebuild the logo and icons from `site image/logo/`.
- `npm run tasks` — rebuild the task list Excel from `docs/tasks.json`.
- Local PHP needs `pdo_sqlite`; the test server loads it by itself if `php.ini` does not.

## Planned stack
- PHP 8.1+ with no framework, MySQL (Hostinger) or SQLite, plain JavaScript. Runs on any shared host: upload, open `/install`.
- Public pages are rendered on the server and kept in a page cache. Each cached page expires at the next scheduled post, so scheduled posts show at their exact time.
- Pictures are converted to AVIF + WebP (480 / 960 / 1600 px) in the admin's browser. PHP GD is only a fallback, because many shared hosts' PHP cannot write AVIF.
- Admin: post editor (bold, italic, headings, links, lists, pasted pictures), categories and tags added on the spot, draft / published / scheduled / trash, homepage section builder. Each section has: layout, span, columns × rows, image size sliders, tabs, include/exclude categories, tags, order by, ascending/descending, skip count, sticky posts first, avoid duplicates. Each category gets its own page: `globalarmspost.com/{slug}` in `live/` (e.g. `/asia`), `/#{slug}` in `git/`.

## Code standards (owner's 4 requirements, 2026-11-03)
Every change must keep the code:
1. **Customizable**
   - Site name, colors, fonts, menu, homepage sections and article parts are set in the admin, not in code.
   - Colors and fonts are CSS variables (theme tokens).
2. **Future proof**
   - Numbered database migrations, so new features add columns without losing data.
   - PHP 8.1+ with strict types and only standard PHP (no framework to outgrow). Works with MySQL or SQLite.
   - A read-only JSON API (`/api/posts`) for a future app or newsletter.
3. **Fast, modern, easy to extend**
   - Pages are rendered on the server, with a page cache, AVIF/WebP pictures, self-hosted fonts and almost no JS.
   - New homepage layouts plug in through a layout registry: one template + one settings file each, and the admin form builds itself from the settings file.
   - Static analysis (PHPStan) and the Playwright tests run on every push in GitHub Actions.
4. **Safe and secure**
   - Database: prepared statements only.
   - Output: everything is escaped on output, and post HTML goes through an allow-list.
   - Login and sessions: CSRF tokens on every form and API call; bcrypt/argon2 passwords; hardened session cookies; login throttling (per account + address, per account from all addresses, per address); a honeypot field against scripts; a password change signs out every other session; optional two-step login (TOTP); editor and admin roles.
   - Uploads: checked by file content; PHP can't run in `uploads/`.
   - Headers: CSP, HSTS, X-Frame-Options, Referrer-Policy.
   - No third-party scripts on public pages.
   - An audit log of admin actions, and a backup and export tool.

## Design rules
- **White page background everywhere** (owner's rule, 2026-11-03). No gray bands behind sections. Dark mode is only for visitors who switch it on. The one dark band is the footer (owner's design, 2026-11-14).
- **Footer** (owner's design, 2026-11-14, task F24): dark band on every page, then a darker copyright bar "GlobalArmsPost @2024-2026. All Rights Reserved." (name in red); the footer menu's columns (About Us | Term of Use: Terms Of Use, Privacy Policy | Contact Us: Advertise, Contact Us), serif white titles, light grey links, social icons (Settings → Social links) under the first column; side by side on tablets and desktops, stacked on phones with 44 px link rows. The old footer (logo, about text, category list) is gone. Wireframe section 10.
- Section header: serif title, a thin vertical divider, and a **See more** button on the right that opens the category page.
- Red back-to-top button (bottom right), shown after scrolling.
- Homepage section layouts:

  | Layout | Look | Example |
  |---|---|---|
  | `hero` | dark text panel left, photo right | top story |
  | `hero_grid` | hero, then cards under it | front page lead |
  | `list` | small photo + title rows, optional tabs | Top stories |
  | `grid` | cards, columns × rows | Asia 4 across |
  | `overlay_list` | full-width photo with the title centred on it over a dark fade, byline under the title, then photo + title rows | Asia, Middle East and Africa |
  | `lead_grid` | big lead story on the left (photo, large title, excerpt, byline), 2 × 2 grid of cards on the right | Europe |
  | `lead_list` | lead story + title list | |
  | `headlines` | numbered titles, no photos | |

  On phones every section uses one calm pattern (owner, 2026-11-03): one big rounded photo with a large headline and the date, then rows of headline + date with a small rounded photo on the right, split by thin lines. No grids or cramped columns on phones. An optional red "Live updates" label per post.
- **Category page** (`/asia`, `/land` …; approved 2026-11-03):
  - Breadcrumb, category title, newest posts first.
  - Posts are grouped by day under a plain text date heading, e.g. "**Today** · Tuesday, 3 November 2026" ("Today" / "Yesterday" in red). No calendar box. The heading stays in view while scrolling that day.
  - Each story row: time + author (red), headline, excerpt, photo on the right. The whole row is the link (no Read more button).
  - Sidebar "Most read in {category}" (set in the admin; moves under the list on phones). "Older stories" button at the end.
- **Article page**, top to bottom (white page, same header and red menu):
  1. Breadcrumb (Home › category).
  2. Big headline.
  3. **By author**, then publish date and time with the time zone. "Updated …" shows when the post was edited after publishing. Reading time.
  4. **Aa** button (3 text sizes, remembered in the browser) and **Share** button (the phone's share sheet on phones; a menu on desktop).
  5. **Photo gallery:** the featured photo plus extra photos, with ‹ › arrows, a "1/2" counter and an expand button for full screen. Each photo has the **caption the admin types under it**, plus a photo credit.
  6. **Summary box:** the bullet points the admin writes (one per line), on a light gray box inside the white page.
  7. **Body:** paragraphs, bold, italic, links, subheads, bullet and numbered lists, photos with captions.
  8. **Credits line** ("Reporting by … Editing by …"), optional.
  9. **Topics:** the post's tags as chips, linking to the tag pages.
  10. **Share row:** X, Facebook, LinkedIn, WhatsApp, email, copy link. Plain links, no third-party scripts.
  11. **More in {category}:** posts from the same category, in a row with ‹ › arrows (swipe on phones).
  12. **Latest news:** the newest posts site-wide, with a See more button.
- Post editor fields for this: Summary (one bullet per line), Featured photo caption and credit, Extra gallery photos (each with a caption), Credits line.
- **Logo** (owner's choice, 2026-11-03): the globe + soldier + jet "GLOBALARMSPOST.com" logo, in the header and the footer.
  - Source: `site image/logo/globalarmspost-logo-original.webp` (1536 × 1024, 182 KB, wide white border).
  - Speed plan:
    - trim the white border
    - transparent background, so it also works in dark mode
    - AVIF + WebP at 1x and 2x for sharp screens, plus a small PNG fallback
    - width and height set, so nothing jumps
    - header logo preloaded
  - Favicon and app icons are made from the globe. Done in step 1 (task F18).
- **Header** (redesigned 2026-11-05, owner: "the red looks like the past"; like a modern news site):
  - One white row: logo on the left, the menu in dark text (Home, Land, Air, Space, Naval, Global news, Regions ⌄, Business), dark mode + search icons on the right. Red is only an accent (hover line, open arrow). Regions opens a white rounded dropdown (U.S., Asia, Europe, Middle East and Africa). The header stays at the top while scrolling.
  - Logo position: **left** (2026-11-05; was centred in the first wireframe).
  - **No date bar and no social links** (owner, 2026-11-03). Search is a small pill box that opens under the search icon (owner: the full-width bar was too long).
  - Under 1100 px: menu button, logo, icons; the menu opens as a white panel.
  - **Header builder in the admin:** add anything to the header:
    - menu links to categories, tags, posts or any web address
    - the logo
    - dark mode and search buttons, on or off
  - Submenus can go under any parent item. Drag to reorder and nest.
  - Stored in `menus` + `menu_items` (parent, position, type, label, link, new tab).
- **Admin** (`/admin`, built in step 3 from wireframe 5): same white look as the site, red only for the main button and warnings.
  - Desktop (900 px and wider): left side menu (Dashboard, Stories, Homepage, Categories, Tags, Authors, Pictures, Menu, Users, Settings).
  - Phones and tablets (under 900 px): bottom tab bar (Home, Stories, +, Pictures, More); settings, the More menu and "Add new author" open as sheets from the bottom.
  - Story editor on phones: Write / Details / Photos tabs. Every button and field is at least 44 px tall.
- **Smart search** (owner: "extremely smart and robust"):
  - Uses its own word index, built on every save and working on MySQL and SQLite.
  - Searches title, body, excerpt, summary, tags, categories and author.
  - Joined or spaced words match each other: "ukrainewar" finds "ukraine war". Joined words are split using the index's own vocabulary.
  - A single word works.
  - Word forms match (missile / missiles, strike / strikes).
  - Typos are fixed ("ukrane" finds "ukraine"), with a "Did you mean" line.
  - Ranking: title and tag matches first, whole-phrase matches higher, newer articles slightly higher.
  - Results show a snippet with the matched words highlighted, filters (category, date) and sort (best match / newest). Suggestions appear while typing.
  - The admin has a "Rebuild search index" button.
  - A search keeps the 300 best matches (then ranks them). Fine for a few hundred stories; **raise it if the archive grows into the thousands** (`LIMIT 300` in `search_results()`, `app/lib/search.php`).

---

## Change log

### 2026-12-04 — Built: author pages + Google News, Breaking news alone, Global News, Trending by readers (B26, B27, F27, F28)

The owner: "start building it now"; author pages for **all** authors; the picture and bio saved in Admin → Authors show on the author page.
- **Migration `014_news_readiness.php`:** the header menu item "Geopolitics" (the server's label for the Global news category; the local site said "Global news") becomes **Global News**; a **Breaking news** category (`/breaking`, not in the header menu, no homepage section); tables `post_views_daily` and `tag_views_daily`; `posts.source_url` (the original article of an imported story), filled from the importer's "Originally published by …" line.
- **B26 author pages:** `/author/{slug}` (`index.php`, `author_public()`, `views/author.php`, reserved name `author`, `site_link('author')`, git copy `#author/…`): the picture and short bio from Admin → Authors (line breaks kept), "N stories on Global Arms Post", every public story by the author, 20 a page. Only for an author with a public story (else 404). The byline on a story links there (`rel="author"`); the NewsArticle JSON-LD's author is a `Person` with that page's `url`; the author page has `ProfilePage` + `Person` JSON-LD (bio, picture, worksFor); author pages are in `/sitemap.xml`. Admin → Authors → Edit has **View author page**.
- **B26 Google News sitemap:** `/news-sitemap.xml` (`news_sitemap_xml()`): public stories of the last 2 days, at most 1000, with `news:publication` (site name, `en`), `news:publication_date`, `news:title`; named in `/robots.txt`. Submit it in Google Search Console.
- **B26 stories from other publishers:** Admin → Settings → **Stories from other publishers in Google** (`imported_in_google`): *List them like my own stories* (default, nothing changes), *Keep them out of Google* (`noindex, follow`; left out of both sitemaps) or *Show the original as the main version* (canonical = the publisher's article; left out of both sitemaps). Only stories with `source_url` are touched; the JSON-LD names the original (`isBasedOn`). The importer saves `source_url` on every new story.
- **B26 not code:** the staff / editorial policy / corrections pages are written by the owner in Admin → Pages (the site makes no texts up); original stories are the owner's part.
- **B27 Breaking news alone:** the story editor saves a story with only **Breaking news** ticked (`story_save()`: no category + Breaking news = the Breaking news category; the search preview shows `/breaking/{slug}`; with neither: "Please tick a category, or tick Breaking news."). The bot: `import-articles.php --breaking` puts a story listed with no category under Breaking news; the bot (`newsbot/site_mode.py`, not in git) no longer falls back to Global news for breaking stories. **Upload `site_mode.py` to `/opt/newsbot/newsbot/` on the VPS.**
- **F28 Trending:** `trending_tags()` ranks tags by **reads** in the last N days (Settings → Trending tags; site time zone): the views of their public stories (`post_views_daily`) + visits to the tag page (`tag_views_daily`, a Trending chip or a topic chip, counted from the page cache too). Search engines, link previews and other programs are never counted (`is_bot_request()`; also for "Most read" and "Views today" now). No reads yet = no row.
- **Tests:** `seo.spec.ts` (JSON-LD Person with url + byline link; robots names the news sitemap; author page with bio, count, stories, canonical, ProfilePage, no sideways scroll, byline → author page, 404, sitemap; Google News sitemap; the imported-stories setting in all three modes, own story untouched), `reader.spec.ts` (trending by reads, chip click counted, Googlebot/bingbot not counted), `admin.spec.ts` (picture + bio saved in Admin → Authors show on the author page; Breaking news alone saves to `breaking`, neither is refused), `autopost.spec.ts` (breaking with no category is never refused), `site.spec.ts` (migration 014, 12 categories, header "Global News"). `tests/seed-demo.php` gives the sample stories today's reads.
- **Test runs (2026-12-04, live copy, 9 projects: Chromium, Firefox, WebKit × phone, tablet, desktop):** short run `admin-setup` + `site`, `seo`, `reader`, `admin`, `autopost`: 445 passed, 22 failed, 11 skipped. 18 failures were the new tests' own mistakes (the trending test gave its reads to a sample story that also had the F-35 tag, and that changed the search index test's counts; the sitemap was read from the cache), fixed: the trending test now has its own story (dated 2020, trashed after), sitemap checks retry, the setting is written with one `REPLACE`, and the tests that wait in line have 240 s. The other failures were Firefox workers ending ("worker process exited unexpectedly") with 6 workers on this PC. Reruns: `seo.spec` 91 passed, 0 failed (9 projects); `reader.spec` 61 passed on Chromium + WebKit and 22 passed, 0 failed on Firefox (2 workers); `admin.spec` + `site.spec` on Firefox phone 32 passed (the one crashed sign-in test then passed on its own). Every test has a passing result. **Merged** with the other session's branch `claude/breaking-news-update-issue-56d64f` (the importer's "same news by its text" check, already on the VPS): `autopost.spec` 28 passed, 0 failed (9 projects, 4 workers). **Claude outputs tidied** (owner: "too many folders, extremely confusing"; yes to the exact list): the old upload folders, bot uploads, old ZIPs, step 3 files, `old-site-export` and `vps-move` deleted; left are the task list Excel and **`Upload to server`** (the ZIPs, `bot/site_mode.py`, `HOW TO UPLOAD.txt` with the FileZilla folders), overwritten every time (`scripts/make-zips.py`). **Skipped (11), each with its reason:** `site.spec` "phone menu opens and closes" on the 3 desktop projects (desktop shows the full menu bar, no menu button; the dropdown test covers desktop) and `site.spec` "database: migrations ran and a saved setting shows on the page" on the 8 projects other than desktop Chromium (a server and database check, the same on every browser, run once per copy).

Task list (v43, before the build):

Task list v43, nothing built yet (all **Not started**):
- **B26 Google News.** The site is not in Google News. There has been no application since 2024: Google decides by itself, usually after months of steady **original** stories. Checked on the live site: every story's data names "Global Arms Post" as author (no person), there are no author pages (Defense News and The War Zone have them: `/author/{name}` with photo and bio), `/sitemap.xml` has no Google News part, and most stories are other publishers' articles (credits line "Source: …", canonical to this site), which Google News filters out as copies. To build: author pages + person bylines (`Person` in the NewsArticle JSON-LD), a Google News sitemap (last 48 hours), staff / editorial / corrections pages, imported stories marked as copies (noindex or the original as the main version: the owner chooses). Original writing is the owner's part.
- **B27 Breaking news alone.** The editor and the bot (`import-articles.php --breaking`) can post a story with only Breaking news ticked, no category box. Open: the address and "More in" of a story without a category (today `/{category}/{slug}` needs one).
- **F27** Header menu "Geopolitics" → "Global News".
- **F28 Trending by readers.** The Trending row (`trending_tags()`, `app/lib/search.php`) now lists the tags used by the most stories of the last 14 days; it is to follow what readers click and read (views without cookies or bots, working with the page cache).

### 2026-12-04 — Breaking news: world news sites first, Google refusals no longer stop it (task B25)

The owner: no Breaking news stories on 3 Dec, while the categories got theirs. **Cause** (`/opt/newsbot/logs/breaking.log`, 3 Dec 15:19–15:22 UTC): the breaking run opened the Google News search's links first, and Google turned none of them into the publisher's address for the VPS (`resolved=0 errors=20`); after 20 failed links the reading limit was used up, so the 27 defense-feed stories of the day were never opened: `0 of 9`, nothing posted. The categories read the publishers' feeds first, so they were not hit.
- **Fix (bot, `D:\mstar companies\bot system`, not in git):** `newsbot/site_mode.py`: breaking news reads the world news sites' own feeds first (`for: [breaking]`), taking turns between publishers, then the defense feeds, Google last; after 3 failed Google links in a row Google is skipped for the run (all categories), a failed Google link is not a read; up to 40 reads for breaking news; a publisher's own feed always gives its name as the source (France 24 puts the photo credit, "© AFP", in `<source>`); the breaking list is ranked by war / world politics words in the headline, then the keyword score; the log lists why candidates were not used. `config.yaml`: feeds BBC World, Al Jazeera, France 24, ABC News International, The Independent World, CNN World (`for: [breaking]`; BBC and Al Jazeera were `general: true`); `site_searches.breaking` = "world news OR geopolitics OR world politics OR war OR ceasefire OR missile strike OR NATO OR sanctions when:1d" (owner: world politics, world news, geopolitics).
- **Sites checked** (PC, the bot's own reader, 2 stories each): open and readable: BBC, Al Jazeera, France 24, ABC News, The Independent, CNN; left out: Sky News (403 anti-bot), Reuters / WSJ / Washington Post / Economist (paywall or block, from the Google search), UPI and Euronews (too short), The Guardian (the site's importer gets 403), DW and PBS (feeds empty), NPR (no connection).
- **Test** (PC, throwaway database `D:\dev\tmp\breaking-test-1204`, every Google link made to fail like on the VPS): 9 of 9 in under a minute (38 read); top 4: Ukraine war (Independent), Houthi strike on Riyadh (France 24), Syrian navy commander killed in Houthi attack (ABC News), Moscow warns US over Russian reporter (Al Jazeera). The site importer (`scripts/import-articles.php --dry-run --auto --breaking`): "Would add: 4", pictures and full text on all 4. A category run (naval) with Google failing: Google skipped after 3, the feeds used. Bot unit tests: 25 passed.
- **Google keywords alone** (owner: test them; PC, real Google lookups): Google opened 21 of 27 links (one "429 too many requests", 5½ min); 9 stories, mostly small sites (Nacionale, Republic World, News18, ABP Live, MoneyWise, UNITED24, TVP World, BBC, SMH); WSJ and CNN paywall/short; the importer got 403 from Nacionale and MoneyWise; the same Rubio / NATO story 4 times. So the world news feeds stay first and Google is the fallback.
- **Duplicates** (owner: fix): `import-articles.php` also compares the text (headline + summary + start, `same_story_text()`) with the day's automatic stories and the same run's; the Google list: 2 of the 3 extra Rubio copies skipped, still 4 posted; the feed list: the same 4. **Short test run** (`admin-setup.spec` + `autopost.spec`, 9 live projects: Chromium, Firefox, WebKit × phone, tablet, desktop): **28 passed, 0 failed, 0 skipped** (4.2 min).
- **Upload:** `Claude outputs/upload-2026-12-04/`: `1 to opt-newsbot-newsbot/site_mode.py` → `/opt/newsbot/newsbot/`, `2 to opt-newsbot/config.yaml` → `/opt/newsbot/` (the server's 3 Dec file + only these changes), `3 to backend-app-cli/import-articles.php` → `/var/www/globalarmspost.com/backend/app/cli/`.
- **On the VPS** (2026-12-04, the owner with FileZilla, then `run-breaking.sh now` at 05:28 UTC): 9 of 9 in about 1 min (40 read, Google not needed), **4 added**: #475 Ukraine war: Rubio says Moscow "not serious" (Independent), #476 Syrian navy commander killed in Houthi attack (ABC News), #477 AI mass surveillance study (Al Jazeera), #478 3 men charged over UK steel plant (Independent); 1 skipped as the same news as a story already here (Russian reporter). France 24 refused the server's importer twice (HTTP 403; fine from the PC), so the Houthi strike on Riyadh was lost.
- **France 24 removed** (owner): `config.yaml` without it; PC test with Google failing: 8 of 9 (40 read). Upload: only `2 to opt-newsbot/config.yaml` again.

### 2026-12-03 — Daily run at 07:00 Pacific; breaking news posted automatically, 4 a day (task B25)

The owner: the bots work well; also find **4 breaking defense / geopolitics stories** a day and post them with **Breaking news** ticked so they show in the homepage's Breaking news section, around **07:00 Pacific time**. "Do not change anything else": the 2 stories per category stay exactly as they are. Then: "make sure bot find 2 articles per category as usual but new time is 7am pst": the whole daily run moves to 07:00 Pacific.
- **`run-daily.sh` at 07:00 Pacific** (was 03:00 Bangkok): after its random wait (07:00–07:25) it first runs `run-breaking.sh now`, then the categories exactly as before (2 each).
- **`scripts/autopost/run-breaking.sh`** (new; on the VPS `/opt/newsbot/run-breaking.sh`, log `/opt/newsbot/logs/breaking.log`): asks `--check` (Automatic posting on/off in Admin → Settings, the same switch) and `--need breaking`, waits a random 0–25 min, runs `newsbot run --per-category 4 --days 1 --category breaking`, then `import-articles.php <list> --auto --breaking`. `run-breaking.sh now` = by hand.
- **Cron** (`globalarmspost-newsbot.cron`): `0 14,15 * * * run-daily.sh` (was `0 20`); the script goes on only when it is 07 o'clock in Los Angeles (15:00 UTC in winter, PST; 14:00 UTC in summer, PDT), so it stays 07:00 Pacific all year.
- **The day** for the per-day limits is now the **Los Angeles date** (`DAY_TZ`; `autopost_day.tz`): with the Bangkok date, the first 07:00 Pacific run (22:00 Bangkok, the same date as that morning's 03:00 run) would have found every category "full" and posted nothing. A count saved under the old Bangkok day starts over once. Admin → Settings text: "Every day at 7:00 (Pacific time) … It also posts 4 of the day's top stories with Breaking news ticked".
- **Importer** (`app/cli/import-articles.php`): `--breaking` (with `--auto`) ticks Breaking news (`posts.featured`) on each story it adds, at most `BREAKING_PER_DAY` = 4 a day in all, any category, counted in `autopost_day.breaking`, **apart from** the per-category counts (a breaking story never uses up a category's 2). `--need breaking` prints how many are still to come today, or "full". Same checks as the daily run: never the same news twice (headline words, same photo), public addresses only, polite pauses.
- **News bot** (`D:\mstar companies\bot system`, not in git; to upload to `/opt/newsbot` with the script): `--category breaking`: `site_searches.breaking` in `config.yaml` (Google News, last day: "breaking news military OR defense OR war OR missile strike OR geopolitics OR NATO OR Pentagon") first, then every defense publisher's own feed (the feeds alone gave the publishers' newest, not the day's big news: Army robots, encryption); any good defense story counts (up to 20 read, 4 × 2 + 1 listed: the big story comes from several sites and is posted once), its main category is the one the keyword sorter gives (Global news when none). Stories the daily run already took are never listed again (the bot's history).
- **Bot test** (PC, throwaway copy of its history in `D:\dev\tmp\breaking-test`): 5 listed in about 15 s (Ukraine/NATO, Pentagon, Iranian drone strike …); three were the same Rubio story, which led to more spares (the importer reads up to 12, skips the same news).
- **Tests:** `autopost.spec.ts` "breaking news has its own 4 a day … the day is the Pacific date": `--need breaking` 4 → full after 4, a category's count untouched by it, an old Bangkok-day count starts over, `--auto --breaking` reports "3 more today" and keeps the counts apart.
- **Test run (2026-12-03, live copy, commit 6d051bc):** `admin-setup.spec` + `autopost.spec` on the 9 live projects (Chromium, Firefox, WebKit × phone, tablet, desktop): **28 passed, 0 failed, 0 skipped** (3.8 min). The run before the test fixes (first version) had 12 failures, all in the tests: the report test assumed a fresh day, and the tests that take turns ran past 90 s while waiting.
- **Installed on the VPS** (2026-12-03, the owner with FileZilla, `Claude outputs/upload-2026-12-03/` in 5 numbered folders): `site_mode.py` + `cli.py` → `/opt/newsbot/newsbot/`; `run-daily.sh`, `run-breaking.sh`, `config.yaml` → `/opt/newsbot/` (the server's `config.yaml` was still the 1 Dec v2 one, so the upload is that file + only the `breaking:` search line; every category keeps its search words); `import-articles.php` (server had `89289b1`) → `backend/app/cli/`; `settings.php` → `backend/app/views/admin/`; the cron file → `/etc/cron.d/`. Then `chmod 755` the two scripts: `php -l` no errors, cron `0 14,15 * * * root /opt/newsbot/run-daily.sh`. First run: 07:00 Pacific on 3 Dec (15:00 UTC).

### 2026-12-01 — Automatic posting every day on the VPS (task B25)

The owner: the site must get new articles every day on its own: the news bot runs at about 3 a.m., finds the newest defense articles for **each category, 2 per category**, and they are published straight away with the right headline, the site's own look and the picture. **No draft week** (the publishers already approved). The bot can be turned **on and off in the admin**. **Nothing on the site is deleted**: the stories already there (up to 19 Nov) stay; the bot only adds new ones.
- **News bot** (`D:\mstar companies\bot system`, not in git): website mode `python -m newsbot run --per-category N`: the ten site categories (Land, Air, Naval, Space, Global news, Business, Asia, Middle East and Africa, Europe, U.S.); a story fills a slot when its desk or its region still needs one and counts for both (`categories.site_slugs()`); it lists **spares** (2 × N candidates per category); writes `out/site-articles.json` (headline, link, publisher, time, categories with the main one first). `config.yaml`: one Google News search per category (two for Space, plus the SpaceNews feed) and a filter for shopping pages ("20% off", Black Friday, coupons …).
- **Importer** moved into the site: **`app/cli/import-articles.php`** (on the server, run as `www-data`); `scripts/import-articles.php` is now a short wrapper that runs it against the local site in `live/`. Reads the JSON list (or the older `articles.md`). `--auto`: does nothing when Automatic posting is off, at most N new stories per main category (a publisher that refuses the download, HTTP 403, or whose text cannot be read is skipped and the next spare is used; refusing sites are respected, never worked around), saves the run's report (`autopost_last`) and an audit line. `--check` prints "on N" / "off" (exit 3). One run at a time (`storage/autopost.lock`). Pages and pictures are fetched only from public internet addresses, pinned, every redirect checked (`remote_public_ips()`), 8 MB at most. Published at once, the same way as before: `story_save()`, `clean_html()`, picture as WebP + AVIF, `Source: {publisher}`, "Originally published by …" link. Only adds: an existing story with the same headline is skipped (it may only get a missing picture or an extra category).
- **Admin → Settings → Automatic posting** (admins): "Post new stories automatically every day", "Stories per category each day" (1–10, default 2), and the last run (time, added / already here / problems, links to the added stories, the problems in a fold-out).
- **On the VPS** (`docs/AUTOPOST.md`, new): `/opt/newsbot` (user `newsbot`, Python venv), `scripts/autopost/run-daily.sh` (asks `--check`, runs the bot, then the importer as www-data; log `/opt/newsbot/logs/daily.log`), `scripts/autopost/globalarmspost-newsbot.cron` (20:00 UTC = 03:00 Bangkok), `newsbot.logrotate`. The PC's own 07:30 Windows task is turned off once the VPS runs it.
- **First real test** (PC, throwaway copies of the bot history and of the local database in `D:\dev\tmp\autopost-test`, `live/` untouched): 973 candidates, 16 picked (before spares: Space 0), 10 published with headline, picture and text; 5 publishers answered 403 and 1 page had no readable text, which led to the spares; a knife sale ("20% off for Black Friday") came in as U.S. news, which led to the shopping filter. **Second test** with spares (fresh copies): 1016 candidates, 24 listed, **15 published** with picture and text (Europe 2, Land 2, Air 2, Naval 2, Global news 2, Middle East and Africa 2, Asia 2, Business 1), the 2 publishers that answered 403 skipped for spares; U.S. 0 (a "US military …" story was filed under Asia, so the bot got U.S. words: "u.s.", "us military", "united states", "american", "department of defense" …) and Space 0 (no defence space story in the last 2 days). The bot sorts by keywords, so a story now and then lands in a nearby category (a Taiwan election story under Naval); the admin can move it with "Make main".
- **Last 5 days** (owner: "each category at least 2 stories, any two from the last 5 days"): the daily job runs the bot with `--days 5` and the per-category Google News searches use `when:5d` (were 2–3 days; Space and U.S. came up empty in the 2-day runs).
- **Polite pace** (owner: "human like … so Google does not slow it down"): Google News answered 429 "too many requests" in both test runs (100+ requests in two minutes). Now: the run starts at a random minute 03:00–03:25 (`run-daily.sh`); the bot waits a random 2–6 s between requests to a site and 5–12 s to Google News (`fetch.domain_delays`), the second Google lookup of a link waits its turn too, a 429 is answered with the site's Retry-After or a longer wait, website mode reads at most 3 candidates per needed story with publisher feeds first (they need no Google lookup); the importer waits 2–6 s between publisher pages (`polite_pause()`). It is slower, not disguised: no block is worked around.
- **Set up on the VPS** (2026-12-01, the owner with FileZilla + the Hostinger Web console, one step at a time): server database copied first (`backend/storage/backups/site-before-autopost-2026-12-01.sqlite`, **413 stories**); `live/backend/app/` (commit `102caf7`) uploaded over `backend/app/` (the server's `config.php` stays: it is not in `live/`) and `live/frontend/` without `uploads/` and `.htaccess` over `public_html/`; `migrate.php`: up to date; `import-articles.php --check`: on 2; PHP has curl, dom, gd, mbstring, pdo_sqlite. Python 3.14.4 + user `newsbot`; the bot uploaded from `Claude outputs/newsbot-upload-2026-12-01/` (code, config, overrides, setup files only) to `/opt/newsbot`; venv + packages; `run-daily.sh`, `/etc/cron.d/globalarmspost-newsbot` and `/etc/logrotate.d/newsbot` installed; `/opt/newsbot` root-owned, only `data/` and `out/` writable by `newsbot` (the root cron job never runs a file the bot user can change). Clock UTC. First run started by hand (`out/first-run.log`). Upload method for code on the VPS: FileZilla SFTP root@72.62.3.111, `live/backend/app/` → `/var/www/globalarmspost.com/backend/app/`, `live/frontend/` (not `uploads/`) → `/var/www/globalarmspost.com/public_html/`.
- **First run on the server** (old digest-based selection, 2026-12-01 morning): 2066 candidates, ~30 minutes, only **3 stories added** (#414 Naval, #415 U.S., #416 Global news; 413 → 416, nothing removed). The owner: "too many rules and too many articles; the goal is 2 articles for each category".
- **Simple website mode** (`newsbot/site_mode.py`, replaces the digest selection when `--per-category` is given): one Google News search per category (`site_searches` in `config.yaml`), plus the defense publishers' own feeds (general news feeds marked `general: true` are left out: BBC World / Al Jazeera / UN News had filled Asia and Middle East with non-defense stories); category by category, the newest candidates are opened one at a time (at most 12) until the category has N + 1 spare. PC tests: 10 and 9 minutes, **3 of 3 for all 10 categories** (Space and U.S. included). Uploaded to the VPS (`Claude outputs/newsbot-upload-2026-12-01-v2`: `newsbot/` + `config.yaml`) and run by hand for today's stories.
- **Post right away, no repeats** (owner: "find 2 latest articles per category and post right away; not the same story twice"; Naval had got the Coast Guard MH-60R/CG news twice from two sites, and 3 stories in one day from two runs): `run-daily.sh` now goes **category by category**: `newsbot run --category <slug>` (one search, ~1-3 min) then the importer posts that category at once. The importer: **at most N per category per day** (Bangkok date; `autopost_day` keeps the day's counts, so a second run never adds a 3rd); **same news skipped**: a headline that shares at least 3 key words and half of the shorter headline's words with a story of the last 5 days (`same_story()`), or the **same picture** (sha1 of the downloaded photo, last 7 days, `autopost_pictures`); the spare takes its place. The Settings report shows the whole day. Test on a copy of the local database with the 30-article list: **20 added, 2 for every category**, one "same news" skipped, the Coast Guard twin not posted. `run-daily.sh now` runs it at once (no random wait).
- **Second server run (category by category, 2026-12-01 ~10:00 UTC):** today's counts before it: Air 3, Asia 2, Business 2, Europe 2, Global news 3, Land 2, Naval 2, U.S. 3 (19 added today; the owner had also run the list from the PC test), Space 0, Middle East and Africa 0. The run opened no Google News link at all (`resolved=0`: Google was refusing the server after the day's many requests) and SpaceNews answered 403, so Space and Middle East and Africa stayed at 0.
- **Fix:** feeds for one category (`for: [space]` in the bot's `config.yaml`): their stories are candidates there directly, with no Google lookup: Air & Space Forces Magazine, Breaking Defense Space, DefenseScoop (Space); The Defense Post, defenceWeb, Military Africa, Times of Israel (Middle East and Africa). Wider searches: Space = space force, military satellite, missile launch, rocket launch, ICBM, hypersonic missile, anti-satellite; Middle East and Africa = IDF, Gaza, Iran military, Houthi, Yemen, Syria, Sudan army, Somalia, Sahel, Africa military. A category that already has its stories today is skipped without a search (`import-articles.php --need <slug>`: how many more, or "full", exit 3). The owner can still post any number of stories by hand: the limit is the bot's only. Searching x.com is not possible (an X account and its terms; the bot would be blocked).
- **Tests:** new `tests/autopost.spec.ts` (phase 2): on/off and per-category saved and read back by `--check`; `--auto` while off adds nothing and writes no report; a list with a page on this machine (`127.0.0.1`) is refused (nothing fetched, nothing saved) and the report shows on the Settings page.

### 2026-11-17 — Every category on the homepage; one category list in the editor (task F26); paste an article with its pictures (task B24)

The owner (screenshots): Naval, Space, Global news and U.S. never showed on the homepage; the editor's two category lists ("Main category" first, then "Also show in") were confusing.
- **Homepage** (migration `013_more_home_sections`): the starter homepage (migration 004) only had sections for Asia, Middle East and Africa, Europe, Land and Air. Added at the end, one each, only for a category that exists and is in no section yet: U.S. + Global news (photo with title on it, side by side), Naval (cards, 4 columns), Space (lead story + title list) + Business (numbered titles). Each has "See more". The admin can move or change them in the homepage builder. Run `php ~/domains/globalarmspost.com/backend/app/cli/migrate.php` on Hostinger.
- **Story editor** (`editor.php`, `editor.js`, `admin.css`): one "Categories" list of tick boxes. The first one ticked is the **main** category (red "Main" tag: the story's address, breadcrumb, "More in"); every other ticked one has **Make main**; unticking the main one makes the next ticked one main. A category added on the spot is ticked (main when none is). Saved as before (`category_id` + `extra_category_ids`), so no database change.
- **Paste with pictures (B24)** (owner: an article copied from another site came in as text only; WordPress keeps the pictures). `editor.js`: `cleanPaste()` keeps every picture as a placeholder where it was (best address: widest `srcset`/`data-srcset`/`<picture><source>`, then `data-src`, `data-lazy-src`, `data-original`, `src`; a `<figcaption>` becomes the picture's caption; at most 30; the same address once); `placePastedPictures()` turns each into a normal picture box in the text (the text after it moves under it); `fetchInto()` gets the picture and uploads it like any picture (AVIF + WebP made in the browser). Pictures smaller than 120 × 80 (icons, share buttons, tracking pixels) are left out. A picture that cannot be fetched shows the reason in its box and is not saved; **Replace** adds it from the computer. Save waits until all pictures are ready.
- **Server** (`app/lib/remote.php`, admin API `picture-fetch`): the browser cannot read another site's picture (CORS), so the server fetches it: http/https on ports 80/443 only; the host must resolve to public addresses only (never this server, the local network or cloud metadata) and the connection is pinned to the checked address; each redirect is checked again (at most 3); at most 20 MB, 20 s; JPEG/PNG/GIF/WebP by the first bytes only. Signed-in admins and editors (CSRF). Needs PHP curl (on at Hostinger). Pictures pasted as `data:` are decoded in the browser.
- **Test run (2026-11-17, live copy, 9 projects):** part 1 (`admin-setup`, `stories`, `admin`, `site`): 406 tests, 369 passed, 31 skipped by design, 6 failed, all the new paste test in Firefox and WebKit. Two causes, both fixed: Firefox keeps the editor's empty first line (the test now ignores empty lines); WebKit packed the test's picture under 2,000 characters, the editor's limit for a "tiny icon" (the test picture is now noise). A WebKit placeholder safety fix (1-pixel GIF, and a paragraph for a picture between paragraphs) went in at the same time. Rerun of the paste test + setup on all 9: 10 passed. Part 2 (`admin-publish`, PUBLISH_ONLY): 73 tests, 70 passed, 3 skipped. `site.spec.ts` footer test: it did not expect the RSS button (2026-11-16) and failed on all 9 in the earlier run; fixed (`:not(.footer-rss)`). The server fetch was also checked by hand: picsum.photos (a redirect) and a Wikimedia picture came in; a web page, `localhost` and `169.254.169.254` were refused.
- **Tests:** `admin.spec.ts` "paste: an article with pictures …" (picture with its caption between its paragraphs and not a link, a refused one says why, tiny icon left out, seven unsafe addresses answer 422, no CSRF 403, saved body); `stories.spec.ts` homepage sections (13, with their "See more" addresses); `admin-publish.spec.ts` "extra categories …" (tick Air = main, tick Land, Make main on Land, saved main Land + extra Air, reopened, untick Air); search filters in the editor tests use `.ed-cat-row`; `site.spec.ts` migration list up to 013.

### 2026-11-16 — Breaking news, one Latest news list, Trending row on phones (task F25)

The owner (iPhone 16 Pro Max screenshots): the "TRENDING" word was cut off at the left edge; the homepage showed the same stories over and over (the top section, then Top stories, then Latest); the top section is for **breaking news**, and the editor's checkbox must say so.
- **Trending row** (`reader.css`): it sat outside the page width with no side padding, so on phones it started at the screen edge. Now `max-width: var(--wrap)`, centred, side padding `var(--gutter)`: it lines up with the stories under it on every width.
- **Breaking news:** the story editor's checkbox is **Breaking news (homepage top section)** (same column `posts.featured`); every story in that section shows a red **BREAKING NEWS** label (`.kicker`, card option `breaking`); in the homepage builder the section is called **Breaking news** and its option "Breaking news only".
- **One Latest news list** (migration `012_breaking_latest`): the tabbed list loses its tabs and becomes "Latest news" (section title) with "avoid duplicates" on, so it shows the newest stories that are not already in Breaking news. The "Top stories / Latest tabs" option and the tab code are gone from `render_home_sections()`, the `list` view and the builder. Run `php ~/domains/globalarmspost.com/backend/app/cli/migrate.php` on Hostinger.
- **Tests:** `stories.spec.ts` "Latest news: one list, no tabs, the newest stories that are not already in Breaking news" (in place of the tabs test) and "the Breaking news section shows only stories ticked Breaking news, each with the red label"; section titles now start with "Latest news"; `reader.spec.ts` trending test checks the "Trending" word starts inside the screen, lined up with the stories; `admin-publish.spec.ts` builder names "Breaking news", "Latest news".
- **Short run** (live copy, SQLite, 9 projects). Part 1 (`admin-setup`, `stories`, `reader`): 190 tests, 168 passed, 20 skipped, 2 failed: "Latest news …" on Chromium desktop (another test's scheduled "timed" story turned public between the page and the database check: the test now leaves those out and checks again on a fresh page) and on Firefox phone (the Firefox worker crashed). That test again on all 9: **10 passed** (with setup). Part 2 (`PUBLISH_ONLY=1`, `admin-setup`, `admin-publish`): **70 passed, 3 skipped, 0 failed**. Skipped by design: "a scheduled story appears at its time" 8× (changes the database: Chromium desktop only), "desktop: section layouts use their columns" 6× (phones and tablets), "phones: each section is one big story …" 6× (tablets and desktops), the homepage-builder drag test 3× (phones: the admin is desktop-first).

### 2026-11-16 — Stories from the local site to the server (the six Featured articles)

The owner did not see the six articles on the real site: they are in the local database only, and the server keeps its own database (with the owner's admin sign-in), so the backend ZIP has no database.
- **`scripts/export-stories.php`** (on the PC): `--featured` or story numbers → `Claude outputs/stories-<date>.json` (text, categories by address, extra categories, tags, author, times, Featured, main picture and gallery picture rows; the picture files go up with the frontend ZIP).
- **`app/cli/import-stories.php <file> [--dry-run]`** (on the server, SSH): adds each story through `story_save()`, with its original times; a story whose address is already there is left as it is (only ticked Featured when the file says so); a picture row is added once per file address and a missing picture file is reported. Never touches accounts, settings or other stories. The web answers 404.
- **Tested** on a copy of the local database from before the import (`site-before-featured-011.sqlite`, migration 011 run on it): dry run 6 "would add", then 6 added (#393–#398) with their pictures (no file missing), main and extra categories and times; a second run added nothing ("Already here: 6"). `docs/DEPLOY.md` has the steps.

### 2026-11-16 — Deployed to Hostinger (F25); extract only inside backend/ and public_html/

The owner uploaded commit `ccd4446` to Hostinger, keeping the server's own database and admin sign-in.
- **The 403 was not the ZIP's permissions:** with Linux-style entries Hostinger's File Manager still answered **403 Forbidden** for any extract in the folder that holds `public_html` and `backend` (the one with Hostinger's `DO_NOT_UPLOAD_HERE`), with "Overwrite existing files" ticked too. Extracting **inside** `backend/` works. A backend ZIP with `app/` and `storage/` at its top (made by hand from the no-database ZIP) was uploaded into `backend/` and extracted there (destination `/files/backend/`, Overwrite ticked); the frontend ZIP inside `public_html/`.
- **`npm run zips:no-db` now makes that layout** (no outer `backend/` folder); the full backend ZIP (`npm run zips`) keeps `backend/`. `docs/DEPLOY.md` updated.
- **Migration on the server** over SSH: `php ~/domains/globalarmspost.com/backend/app/cli/migrate.php` → `Ran: 011_featured_stories`.
- **Checked:** `https://globalarmspost.com/` 200 with the homepage sections and no error, `/admin` 303 to sign-in, `/feed` 200. The Featured section is hidden on the server until a story there is ticked "Featured" (the six articles of 16 Nov are only in the local database; the server keeps its own).

### 2026-11-16 — Deploy ZIPs: "403 Forbidden" on extract fixed; backend ZIP without the database

The owner: Hostinger's File Manager answered **403 Forbidden** when extracting the backend ZIP; the owner has an admin account on the server that must never be touched.
- **Cause:** `scripts/make-zips.py` wrote every entry with Windows defaults: files with permission 0666 (writable by anyone), no folder entries, "made by" MS-DOS. Hostinger refuses files writable by others.
- **Fix:** every entry is written as on Linux: files 0644, folders 0755 with their own entries, Unix "made by", forward slashes; `check()` stops the build if any entry is writable by others or has a backslash.
- **`npm run zips:no-db`** (`--no-database`): `globalarmspost-backend-<commit>-no-database.zip` without `storage/site.sqlite`, so the server keeps its own database and admin sign-in. `docs/DEPLOY.md` says where each ZIP is extracted.
- Every old ZIP in `Claude outputs/` deleted (owner's word: "delete all zip file"); new frontend ZIP and backend ZIP without the database made from this commit. On the server: `php ~/domains/globalarmspost.com/backend/app/cli/migrate.php` after the upload (migration 011).

### 2026-11-16 — Featured section: only stories ticked "Featured" (task F25)

The owner: the big top-left homepage section showed the newest stories, the same as the Top stories / Latest list next to it; it must show only the stories an admin selects as featured. The Top stories / Latest list stays separate (the newest stories).
- **Story editor** (Publish box, under "Pin to top"): checkbox **Featured (homepage top section)** → `posts.featured` (0/1).
- **Migration `011_featured_stories`:** adds `posts.featured`; the saved `hero` / `hero_grid` sections get the setting `featured_only = true`. Run `php backend/app/cli/migrate.php` on Hostinger.
- **Homepage builder:** "Featured stories only (ticked "Featured" in the story editor)" per section, on by default for hero layouts (`section_layouts()`), off for every other layout. `posts_query()` option `featured_only`. Newest Featured stories first; no Featured story = the section is hidden.
- **Import tool:** `scripts/import-articles.php <list> --featured` ticks Featured on every article of the list (also on ones already here).
- **The owner's 6 articles of 16 Nov** imported as Featured into `live/` (migration 011 run on the local site first; database copy `D:\gap-scratch\db-backups\site-before-featured-011.sqlite`): #393 France 24 (Air + Europe), #394 Janes (Air + Asia), #395 TVP World (Global news + Europe), #396 A News (Global news + Middle East and Africa), #397 Malay Mail (Asia), #398 The Journal (Global news + Europe), all with picture, source credit and link. The Journal's page splits its text around page parts, so the tool found only 262 characters: #398 was saved by hand through `story_save()` from the page's paragraphs. Janes: its own boxes at the end taken out and the list's time (15:39 +07) used (the page gives only the date). TVP World: lead paragraph put first. List `D:\gap-scratch\featured-articles-2026-11-16.md`, log `D:\gap-scratch\import-featured.log`. The Featured section shows **4 stories** (its saved count: hero + 3 cards), so the newest 4 of the 6 show; Admin → Homepage → Featured → Stories changes that. `live/` has 398 stories.
- **Tests:** `stories.spec.ts` "the Featured section shows only stories ticked as Featured; Top stories / Latest stay the newest"; `admin.spec.ts` editor test ticks Featured and checks `posts.featured = 1` and the box after reopening; `tests/seed-demo.php` marks the first 4 sample stories Featured.
- **Short run** (live copy, SQLite, 9 projects; `admin-setup`, `stories`, `admin`): **262 tests, 238 passed, 4 failed, 20 skipped** (9.9 min). The 4 failures are admin tests on Firefox phone/tablet only ("sign in…", "keep me signed in…" after a Firefox worker crashed, "roles: an editor…" timeout, "two-step login…" on tablet); none on any desktop, so they count as skipped under hard rule 10 (the admin is desktop-first). Skipped by design: "a scheduled story appears at its time" 8× (changes the database: runs once, Chromium desktop), "desktop: section layouts use their columns" 6× (phones and tablets), "phones: each section is one big story …" 6× (tablets and desktops). The new Featured test passed on all 9.
- **Deploy:** live/ rebuilt and verified from this commit; new frontend + backend ZIPs. The local database still has **no admin account**.

### 2026-11-16 — Deploy build: live/ updated, new ZIPs

The owner: make live/ completely up to date before the frontend and backend ZIPs. Done in this order:
1. Commit `484e446` (RSS feed, homepage sections, import tools, docs) fast-forwarded on `main` and pushed.
2. `npm run build:live` (9 files written) and `npm run verify:live`: live/ matches the commit (proper addresses).
3. The local site's database (`live/backend/storage/site.sqlite`; copy first: `D:\gap-scratch\db-backups\site-before-migration-010.sqlite`): `php backend/app/cli/migrate.php` ran `010_sections_show_newest`; every homepage section now has "avoid duplicates" off. Checked on the local site (8092): the Asia section leads with the newest Asia stories of 16 Nov; `/feed` answers 200 `application/xml` with 50 stories.
4. This log entry is its own commit; live/ was built and verified again from it, then `npm run zips` made the two ZIPs in `Claude outputs/` (named after this last commit).

Checked by listing the ZIPs: the frontend ZIP holds `index.php`, `.htaccess`, `assets/`, the icons and `uploads/` with 1490 pictures, and no code folder, no `storage/`, no `config.php`; the backend ZIP holds the folder `backend/` (`app/` with migration 010 and `build.php` of the commit with proper addresses, `storage/site.sqlite` with 392 stories, migrations up to 010, and `storage/.htaccess`), and no picture, CSS, JS, font or `config.php`. The database has **no admin account yet**: make it on the server with `php backend/app/cli/create-admin.php you@example.com "Your Name"`.

### 2026-11-16 — Homepage: every category section shows its newest stories (task F8)

The owner: new stories did not show in their category's homepage section (the newest Asia story, "URI Governor …" of 16 Nov, was missing from Asia, which led with a story of 6 Jul); "all new articles or latest posts always show up based on latest date".
- **Cause** (`render_home_sections()`, `app/lib/sections.php`, step 2): with "avoid duplicates" on (every section's default), a section skipped every story shown higher up. The top sections show the newest stories of the whole site, so the newest story of a category was always taken by them and left out of its own section below.
- **Fix (owner: "it can have duplicates"; the admin decides in the backend):** repeats are allowed. Every section shows its newest stories by date, and a story with several categories shows in each of their sections. "Avoid duplicates" stays in the homepage builder as the admin's choice per section, now **off by default**: `section_layouts()` default `false`, and migration `010_sections_show_newest` turns it off in the saved sections (run `php backend/app/cli/migrate.php` on Hostinger). The builder's checkbox: "Avoid duplicates (skip stories shown higher up; off = always the newest stories)". Wireframe note updated.
- **Tests** (`stories.spec.ts`): "homepage: every category section shows that category's newest stories, newest first; repeats allowed" (each section with "See more" against the database: main or extra category, sub-categories too), in place of "no story shows twice on the homepage".
- **Short run** (live copy, SQLite, 9 projects; `admin-setup`, `stories`): **118 tests, 98 passed, 20 skipped, 0 failed** (14.5 min). The run's exit code was 1 only because of 2 errors outside any test: a WebKit worker that did not close within 5 minutes after its tests and was force-closed by Playwright. Skipped by design: "a scheduled story appears at its time" 8× (it changes the database, so it runs once, on the Chromium desktop), "desktop: section layouts use their columns" 6× (phones and tablets), "phones: each section is one big story …" 6× (tablets and desktops).

### 2026-11-16 — Newsbot articles added (task B23)

The owner sent the newsbot list `D:\mstar companies\bot system\out\articles.md` (40 articles, 34 sources) to add with picture, date and text, in the categories of the list. The owner's word: the publishers gave permission, and every list the owner sends is approved (saved as a standing rule).
- **New tool:** `scripts/import-articles.php <articles.md> [--dry-run] [--show]` (not part of the site). Per link it reads the publisher's page: headline (the list's; the page's when the list has a whole sentence), published time (JSON-LD / `article:published_time`; the list's +07 time when the page's is missing, in the future or days away), main picture (`og:image`; asked for as JPEG/PNG/WebP, the site's converter cannot read AVIF), author, short text (`og:description`) and the story's paragraphs (JSON-LD `articleBody`, else the smallest container that holds the story's text; page furniture such as "Track Latest News…", "Make … a preferred source" and a paragraph found in two different articles, a sidebar, are left out). Saved through `story_save()` into `live/`, published, with `Source: {publisher}` in the credits, the picture credited to the publisher, and "Originally published by {publisher}: {link}" at the end of the text. Headings: LAND, AIR, SPACE, NAVAL, GLOBAL NEWS, BUSINESS by name; REGIONS → Africa and Middle East: Middle East and Africa, Asia-Pacific: Asia, Europe, North America: U.S., Latin America: Global news. Safe to run again: stories already there are skipped (a missing picture is filled in).
- **Result:** 31 stories added (#353–#383): Land 4, Air 6, Naval 2, Global news 11, Middle East and Africa 4, Asia 1, Europe 1, U.S. 1, Business 1; 30 with a picture (no picture file from 247 Ureports), all in the search index, all with the source credit and link, 0 picture files missing. Two last lines that were another story's headline were taken out by hand (#355 NationPath, #377 Kompas). Database copy before: `D:\gap-scratch\db-backups\site-before-newsbot-articles.sqlite`; logs `D:\gap-scratch\import-articles*.log`. `live/` now has 383 stories.
- **Second list (the same day, 14:43 +07, 50 articles):** this list puts an article under its topic and again under its regions, and adds "South Asia". The tool now makes one story per link: the first heading is its main category, every other heading an extra category (South Asia → Asia); a story already here gets only the extra categories it does not have yet. Result: 9 new stories (#384–#392: Land, Air, Space, Naval 2, Global news, Business, Middle East and Africa, Europe), all with a picture; 19 stories already here now also show under their regions (26 extra categories on the newsbot stories in all); the 247 Ureports story got its picture this time, so all 40 newsbot stories have one. Three last lines that were the publisher's sign-off were taken out (#385 SOFX newsletter ad, #387 Gulf News related headline, #392 Atlantic Council blurb). Not added again: the same blocked sites, plus the Washington Times (403). The database copy before this run failed (a quoting mistake in the command); the copy from before the first list is `site-before-newsbot-articles.sqlite`. `live/` now has 392 stories.
- **Not added (9):** the sites refuse automatic visitors (HTTP 403): AP News (2), Mezha, The Media Line, The Diplomat, St. Albert Gazette, EIN News; Xinhua did not answer; war.gov has no readable text in the page. Getting past a site's block is not done.

### 2026-11-16 — RSS feed and the footer RSS button (task F12)

Owner: "Every news site has an RSS"; the button in the footer shows the feed; only the latest articles, not old dates.
- **`/feed`** (`rss_xml()` in `app/lib/seo.php`, route in `index.php`; the old WordPress `/feed/` gives the same): RSS 2.0 with the newest 50 public stories, newest first (`RSS_ITEMS`). Per story: headline, full address (link + guid), published time (RFC 822), author (`dc:creator`), main and extra categories, the short text (else the summary, else the start of the story), the main photo as `media:thumbnail` (smallest WebP) and `media:content` (largest WebP). Channel: site name, tagline, `atom:link` self, last build = the newest story, logo. Never drafts or scheduled stories. Every text is XML-escaped (no CDATA). Sent as `application/xml`, so a click shows the feed in the browser instead of downloading it; in the page cache like the sitemap (a save clears it).
- **Every page** names the feed for feed readers: `<link rel="alternate" type="application/rss+xml">` in `layout.php`.
- **Footer** (`footer.php`, `social_icon('rss')` in `app/lib/pages.php`): an RSS icon beside the social icons on every page, always shown, 44 px to tap, opens `/feed`. Wireframe section 10 updated.
- **Tests:** `seo.spec.ts` "RSS /feed …" (the feed against the database: count, order, links, dates, pictures, no drafts or scheduled stories, `/feed/`, the head link); `pages.spec.ts` "footer RSS button …" (visible, 44 px, the click shows the XML) and the footer test now leaves the icon row out of the link list.
- **Short run** (live copy, SQLite, 9 projects; `admin-setup`, `seo`, `pages`): run `1794812532303` 88 passed, 3 failed, all Firefox and none in the new code: "home, category and tag pages …" on the Firefox phone and tablet (0 ms: a freshly started Firefox worker died before the test began, "worker process exited unexpectedly") and "pages: every footer link …" on the Firefox tablet (the About Us click took over 45 s under load). The 3 again on their own: 5 passed (with setup). **Result: 91 tests, 91 passed, 0 skipped, 0 failed.**

### 2026-11-16 — Global News brought over from the old site (task B18)

The owner asked for the 54 Global News stories of https://globalarmspost.com/category/global-news/, kept for good (hard rule 12).
- **New tool:** `scripts/import-wordpress.php <old-category-address> [--dry-run]` (not part of the site; it never goes to Hostinger). It reads the old site's public WordPress API and saves into the local site in `live/` (`live/backend/storage/site.sqlite`, `live/frontend/uploads/`) through the site's own code: `story_save()`, `author_save()`, `tag_create()`, `media_store_source()` (photos as WebP + AVIF), `clean_html()`. It keeps the headline, address, text and links, short text, main photo and caption, pictures in the text that were uploaded to globalarmspost.com, the author, tags, extra categories (Asia, Europe, U.S., Middle East and Africa, Air …) and the original published and updated times (UTC). A story whose address is already on the new site is skipped and never changed; it only also shows in the category. Run: `php -d extension=pdo_sqlite -d extension=gd scripts/import-wordpress.php global-news`.
- **Result:** 53 stories added (#187–#239), all published, all with a main photo (77 photo files, none missing), 3 pictures in the text, all 53 in the search index. The one story already there (#78 "US B-1B Lancers arrive at RAF Fairford …", Air) now also shows in Global News: 54 in Global News. Authors: the old sign-in name `pasitviwat` shows as "Staff Reporter". `live/` had 239 stories and 273 pictures after Global News. Log: `D:\gap-scratch\import-global-news.log`. Database copy before the import: `D:\gap-scratch\db-backups\site-before-global-news-import.sqlite`.
- **Left out:** 15 pictures in the text that the old site showed from other websites (BBC, Reuters, Defense News, Al Jazeera, Defence Security Asia). The new site never shows remote pictures, and copying them is not ours to do; the text around them is kept.
- **Then Europe, U.S., Asia, Middle East and Africa, Business** (owner, the same day; database copy first: `D:\gap-scratch\db-backups\site-before-5-category-import.sqlite`; logs `D:\gap-scratch\import-<category>.log`): added Europe 28, U.S. 13, Asia 42, Middle East and Africa 18, Business 12 (113 new stories); the rest were already there and now also show in these categories. Stories per category on the new site = on the old site: Europe 74, U.S. 93, Asia 61, Business 42, Global News 54; Middle East and Africa 54 (old 46, plus the old site's separate "Middle East" category). Pictures from other websites left out: 24 (Europe 10, Asia 8, Middle East 1, Business 5). `live/` now has 352 stories, 386 pictures; every story has a main photo and is in the search index; 171 new photo files, none missing; all five category pages answer 200 on the local site.
- Not tested with Playwright: no site code changed (the tool only uses the site's own save code). Checked in the database: rows, photo files on disk, dates, extra categories, search rows.

### 2026-11-14 — No setup page on the web (task B22); copyright bar under the footer

**Short run of the live copy** (owner, 2026-11-14: only the touched specs; SQLite, 6 workers, 9 projects):

| Run | What | Result |
|---|---|---|
| `1794600000004` part 1 | `admin-setup`, `site`, `pages`, `admin-more` on 9 projects | 179 passed, 11 skipped, 9 failed (one test line, see below) |
| `1794600000005` part 2 | `admin-setup`, `menu` (publish projects, `PUBLISH_ONLY=1`) | 46 passed |
| `1794600000006` | the footer test again on 9 projects | 10 passed (with setup) |

Failures and fixes: the footer test read the copyright box with its spaces (test now reads the line); an earlier stopped full MySQL run (`1794600000001`) found the footer links 39 px tall on tablets (fixed: 44 px rows under 1100 px) and the old setup-address check was too strict (test fixed). **Result: 245 tests, 234 passed, 11 skipped, 0 failed.** Skipped by design: "database: migrations ran …" 8× (runs once, on desktop Chromium), "phone menu opens and closes" 3× (desktops have no menu button).


- **Security (owner):** the "Create the first admin" page could be opened by anyone on the internet while the site had no account. It is gone: `/admin/setup` no longer exists (with no account, every admin address shows the sign-in page, which tells nothing). Accounts are made on the server with `app/cli/create-admin.php <email> "<name>" [--role=editor] [--reset]`: the password is typed or piped in (10+ characters) or made and shown once; `--reset` sets a new password and stops every "keep me signed in" cookie; it answers 404 on the web and lives in `backend/`, outside `public_html`. Audit log: `cli.create_user`, `cli.reset_password`. Locally: `npm run admin -- you@example.com "Your Name"` (`scripts/create-admin-local.mjs`, the local site's database in `live/`).
- **Copyright bar** (owner's screenshot): under the footer, a darker band with "**GlobalArmsPost** @2024-2026. All Rights Reserved." (the name in red; the years run to this year). Name and first year: Settings → Site.
- Tests: `admin-setup.spec.ts` makes the first admin with the server command (a short password is refused, no setup page, sign-in through the real form); `pages.spec.ts` checks the copyright bar.

### 2026-11-14 — Footer and pages (task F24)

The owner sent the footer design (a dark band with About Us | Term of Use | Contact Us) and the texts of the five pages.

- **Pages:** migration `009_pages.php` (table `pages`; the five pages with a starter line; the footer menu with its three columns). `app/lib/pages.php` (`page_by_slug()`, `page_slugs()`, social links and icons), `views/page.php` (breadcrumb, title, "Updated", the text in the story's type), served at `/{slug}` after the category check (`index.php`), in the sitemap. A page never takes a category's address or a reserved name, and a new category never takes a page's (`page_save()`, `category_update()`, `category_create()`).
- **Admin → Pages** (`/admin/pages`, admins): list, New page, edit (title, address, text with the story editor's toolbar: bold, italic, H2, H3, lists, link; pasted text comes in plain), Delete page (with a confirm). Saved through `page_save()`: `clean_html()`, a new address moves its menu links, the page cache is cleared, audit log. The big green / red box after every save.
- **Footer menu:** the menu builder has **Header menu | Footer menu** (`/admin/menu?m=footer`); `menu_save()` takes the location; new item kind "Title only (no link)" (`text`; in the header it is plain text that opens its submenu); "Page" is now a list of the pages; a link to a deleted page is left out.
- **Footer** (`views/footer.php`, `site.css`): dark band, the footer menu's columns, social icons under the first column, © line. Phones: stacked; tablets and desktops: side by side.
- **Settings → Social links:** Instagram, Facebook, X, YouTube, LinkedIn (https only; empty = no icon). The owner's Instagram address is still to come.
- **Texts:** the owner's five texts are the old site's pages word for word (checked); `Claude outputs/old-site-export/tools/import-pages.php` saved them into `live/` through `page_save()` (old addresses → the new pages, emails → mailto links, the old page dates).
- Tests: new `pages.spec.ts` (footer on 7 kinds of page, colors, columns by width, tap size; every footer link opens its page; 404; sitemap), `menu.spec.ts` (Pages: toolbar, scripts removed, taken addresses refused, new address moves the menu link, delete; Footer menu: new column + page link, social link refused / shown), `site.spec.ts` (new footer, migration 009), admin width and editor checks include the new pages.
- Wireframe section 10; task list v29: F24 Pending.

### 2026-11-14 — Hard rule 12: the content is kept in live/ for good; Space and Naval added

The owner's Land/Air/Naval stories were in the throwaway preview, which starts with an empty database on every start. New hard rule 12 (owner): content is saved through the site's own backend into the real `live/` folder and never reset; the ZIPs always carry it.

- **Local site** (`npm run site`, `.claude/launch.json` "local-site", http://localhost:8092): `tests/serve.mjs local` runs straight from `live/frontend` + `live/backend`. Database `live/backend/storage/site.sqlite` (the place `config.sample.php` uses on the server), pictures `live/frontend/uploads/`; config `test-data/local-site/config.php` in the main checkout (written once, never in `live/`). No sample stories, no demo admin: the admin is made with `npm run admin` (since 2026-11-14 there is no setup page, task B22). Builds never touch these folders (server data, rule 2).
- `scripts/live-lib.mjs`: `MAIN` = the main checkout, so `live/` is the one folder next to `git/` also when a script runs from a Claude worktree.
- **ZIPs** (`npm run zips`, `scripts/make-zips.py`): frontend ZIP with `uploads/`; backend ZIP with `backend/app` (no `config.php`) and `backend/storage/site.sqlite` (copied with SQLite's backup, so it is whole while the site runs). Never sessions, cache, backups. `docs/DEPLOY.md`: with the ZIPs the site runs on SQLite; the admin and stories are already in it.
- **Old stories (B18)** imported into `live/`: Land 50, Air 49, Naval 50, Space 37 (186 stories, 220 pictures, 139 extra-category links), original UTC dates. Checked on the local site: `/space`, `/naval`, the homepage, a Space story with a body picture on a phone (every picture loads, no sideways scroll); after stopping and starting the site again all 186 stories are still there.
- `public/` (the site code) did not change, so no full test run (rule 11); `live/` rebuilt and verified.
- Task list v28: new P17 Pending; B18 updated.

### 2026-11-13 — Owner's admin requests: extra categories, big Saved message, section names (tested on MySQL, approved by the owner 2026-11-13)

Built in this session's worktree (branch `claude/gap-deployment-zips-9e3169`), on top of `b5a79d3`, then joined with the other uncommitted changes in `git/` (the frontend/backend split, the search-word fix, error logging, the `discard_stray_output()` fix); the full MySQL test run covers both.

- **Extra categories (B20).** A story keeps one **main** category (`posts.category_id`): it gives the address `/land/{story}`, the breadcrumb and "More in Land". New table `post_categories` (migration `008_post_categories.php`) holds the **extra** categories the story also shows in. `category_match_sql()` (`app/lib/posts.php`) is used by every category filter: category pages, homepage sections, the search filter, the admin's stories filter; `category_story_counts()` counts main + extra (admin Categories page, category edit page, `/api/categories`); the sitemap's category dates include extra stories. The editor's Category box: "Main category" (round buttons, as before) and "Also show in" (checkboxes; the main one is ticked and locked there). Delete for good removes the rows. Stories saved straight into `posts` (old stories, test seeds) work as before: no extra categories.
- **Big save message (F22).** `notify()` in `assets/admin/ui.js`: a big box at the top of the screen, green with a tick and what was saved ("Story saved and published", "Homepage saved", "Menu saved", "Order saved", new tag / category / author), red with a cross when it was not saved (with the reason). It never takes a click (`pointer-events: none`), so it never covers a button; green goes after 5 s, red after 12 s or the next press. Page forms (authors, categories, tags, pictures, settings, users, account, backup, bulk story actions) show `.a-flash` as the same big green / red box. Error boxes (`.a-error`) are bolder too.
- **Homepage section names (F23).** The two top sections both showed "Latest stories" (no title, no category). The builder now names a section by its own **Name in the admin** (new field; settings key `name`, never shown on the site), else its title, else its categories, else its layout: hero layouts = **Featured**, the tabbed list = **Latest and top stories**.
- **Old stories (B18).** Claude brings the old site's stories over per category: `Claude outputs/old-site-export/tools/export-category.php` (reads the old site's WordPress API) and `import-category.php` (adds a saved category through the site's own `story_save()` and `media_store_source()`; original UTC dates, authors, tags; the old site's other categories become extra categories; a story already there gets the category as an extra one). Land 50, Air 49, Naval 50 saved and shown in the local preview.
- **Found (B21, not built):** the old site's story links are `globalarmspost.com/{story}/`; only `/category/...` and `/yyyy/mm/{story}/` redirect today.
- Tests: `admin-publish.spec.ts` "extra categories …" (main Land + Air, shown in both, DB rows, untick, red box on a failed save, big green page-form box) and "homepage builder: … Featured and Latest and top stories …" (names, Name in the admin saved, never on the site).
- Task list v26: B20, F22, F23 Pending; B18 Pending (Claude); B21 Not started.
- **Approved by the owner 2026-11-13** (task list v27: B20, F22, F23 Done). Committed and pushed together with the other session's changes (the `live/frontend` + `live/backend` split, `docs/DEPLOY.md`, the hang fix); `live/` rebuilt and verified from that commit; two deploy ZIPs made in `Claude outputs/` (frontend → into `public_html`, backend → next to it; no `config.php`, no server data).

**Full MySQL run of the live copy** (this work + the other uncommitted changes, `GAP_DB=mysql`, 6 workers; `test-results/<run>-report.json`):

| Run | What | Result |
|---|---|---|
| `1794510000001` | full | 813 passed, 3 failed, 31 skipped, 99 not run (publish phase skipped after the failures) |
| `1794510000002` | publish phase (`PUBLISH_ONLY=1`) | 91 passed, 6 failed, 3 skipped |
| `1794510000003` | the new extra-categories test, 9 publish projects | 10 passed (with setup) |
| `1794510000004` | the 3 phase-2 failures | 5 passed, 2 skipped (with setup) |

Failures and fixes (none was a site bug):
- `site.spec.ts` "database: migrations ran …": the list of migrations lacked the new `008_post_categories` (test updated).
- `admin.spec.ts` "sign in …" on Firefox phone and Firefox desktop: timed out at 45 s while all browsers were busy (the second one after signing in, in the sideways-scroll check); passed on their own, unchanged.
- The new "extra categories …" test on the 6 phone and tablet projects: phones and tablets show one editor part at a time and the test cleared the headline while Details was open (test now opens Write first).

**Result: 946 tests, 912 passed, 34 skipped, 0 failed** (the same 34 skips as in step 5: 8 × database check once per copy, 8 × scheduled story once per copy, 3 × phone menu on desktop, 6 × desktop columns on phones/tablets, 6 × phone layout on tablets/desktops, 3 × homepage builder drag on phones).

### 2026-11-12 — Hang fix in `discard_stray_output()` (not yet in a full test run)

`discard_stray_output()` (`app/lib/http.php`, used before every admin and `/api` JSON answer) emptied output buffers with `while (ob_get_level() > 0)`. A buffer that can't be removed (`zlib.output_compression` on in hPanel, or a host's own handler) made that loop endless, so every admin save and API call would hang until PHP's time limit. The loop now stops at the first buffer that can't be removed. Checked with `php -l` and a PHP script (a buffer that can't be removed + a normal one: returns at once, the stray text goes to the error log). Since covered by the full MySQL run of the live copy in the 2026-11-13 entry above (912 passed, 34 skipped, 0 failed).

### 2026-11-12 — MySQL check before deploying: one real bug fixed

Hostinger runs MySQL, and step 5 had been tested on SQLite only. So the whole suite ran on MySQL 8.4 (`GAP_DB=mysql`: a fresh MySQL server on this PC, strict mode; nothing of the local MySQL install is touched).

**Bug found and fixed (the app):** saving a story (`story_save()`, step 3 code, `app/lib/content.php`) ran its own transaction. On MySQL two saves at the same moment can deadlock on the tag and gallery rows, and MySQL then cancels one of them: that save failed with a PHP error instead of being saved (two editors pressing Save at once on Hostinger). It now runs in `db_atomic()`, which runs the transaction again after a deadlock (the code rule for delete-then-insert writes).

**Test fixes (the site was right):**
- `backup.spec.ts`: a check counted every backup in the audit log around a refused POST, and another browser's backup landed in between. The backup tests of the 9 browsers now take turns (`inLine('backup')`).
- `menu.spec.ts` (categories): the test expected the ↓ button of its new category to be off (the last region), but the publish test in another browser had just added a region after it. ↓ must now be on exactly when a region follows.

**Runs on MySQL** (`test-results/<run>-report.json`):

| Run | What | Result |
|---|---|---|
| `1794333000001` | full | 814 passed, 2 failed (the deadlock), 31 skipped, 81 not run |
| `1794334000001` | full, after the fix | 814 passed, 2 failed (backup count race), 31 skipped, 81 not run |
| `1794334600001` | backup.spec, 9 projects | 19 passed |
| `1794334600002` | publish phase | 77 passed, 1 failed (categories race), 3 skipped |
| `1794334600003` | the categories test, WebKit phone | passed |

**Result on MySQL: 928 tests, 894 passed, 34 skipped, 0 failed** (the same 34 skips as in step 5). The last full SQLite run was before the deadlock fix; `db_atomic()` on SQLite takes the write lock first (`BEGIN IMMEDIATE`), as the search index already does.

### 2026-11-11 — Step 5 approved

The owner approved step 5 (commits `318bf43` and `873f915`). Task list v25:
- **Done:** F5 (menu builder), B7 (delete for good), B8 (categories and tags), F16 (homepage builder), B15 (JSON API), B17 (backup), P9 (GitHub Actions PHPStan check), and B1 and B3 (their code exists since step 1).
- **Still Pending** for parts that were not built: F12 (the RSS feed) and F17 (theme colours and fonts in the admin), if the owner wants them; P13 (the last security review before launch).
- After step 5, what is left before launch: B13 (`/install`) and P12 (Hostinger guide) when the owner wants them, B18 (the owner brings the old stories over), P13, and setting the Site address to `https://globalarmspost.com` in Settings.

### 2026-11-11 — Step 5: admin, SEO, API, backup

Built and tested by Claude on branch `step-5-admin-seo`. The database work is one migration, `007_step5` (a `hidden` column on `menu_items`, the `category_per_page` setting); every query runs on MySQL 8 (strict, ONLY_FULL_GROUP_BY) and SQLite. The owner also asked for a security check of the new code inside this step (below).

**Owner's decision (2026-11-11): the admin is desktop-first.** Admins work on desktops and laptops, so the admin on desktop and laptop must never fail; phones and tablets are not needed for the admin. An admin test that fails only on a phone or tablet is skipped there with that written reason. The public site (readers) still has to work on phones, tablets and desktops. Hard rule 10 now says this.

**What was built**
- **SEO (task F12)** — `app/lib/seo.php`, `app/views/layout.php`, `index.php`:
  - every public page: title, description (story: excerpt, else summary, else the tagline), `<link rel="canonical">`, Open Graph and X card tags (title, description, main photo with its size, site name, published and updated time, section, tags); search results and missing pages are `noindex`;
  - story pages: NewsArticle JSON-LD; `<`, `>`, `&` and quotes are `\u` escapes, so text can never end the script;
  - `/sitemap.xml` (home, every category, every public story with lastmod, tags with public stories; never drafts or scheduled stories; a lastmod is never in the future) and `/robots.txt` (keeps `/admin` out, names the sitemap);
  - old WordPress addresses move with a 301: `/category/{a}/{b}/` → `/{b}`, `/2026/07/{slug}/` and `/2026/07/05/{slug}/` → `/{category}/{slug}`;
  - full addresses use the new Site address setting (`site_url`), else the request's host; `site_link()` got a `'path'` mode and `public_url()` (proper addresses in both copies).
- **Menu builder (task F5)** — `/admin/menu` (admins), `assets/admin/menu.js`, `app/lib/manage.php`, `app/lib/menu.php`:
  - links to the home page, a category, a tag, a story (search by headline), a page or any web address (only `https://`, `http://`, `/` or `mailto:`; anything else is refused on Save);
  - drag with mouse, touch or pen (the item's children move with it; drag right/left to nest), or ↑ ↓ → ← buttons, or choose the parent; own text, new tab, show/hide (hidden items keep their place), remove with a confirm;
  - saved in one `db_atomic()` transaction; the page cache is cleared, so the header changes at once; a link to a story that is not public stays out of the header until it is.
- **Rest of the admin (task F17)**:
  - **Settings**: site name, tagline, about text, site address (checked: `https://host`, nothing after it), time zone (from PHP's list), stories per category page (5–50);
  - **Categories**: add, rename, new address (reserved names such as `admin`, `search`, `tag`, `api` refused; menu items and homepage sections follow a new address), parent (never itself or its own sub-category), "Show in the header menu" (admins), drag or ↑ ↓ order with Save order (a category moves with its sub-categories and stays inside its parent);
  - **Pictures**: list with "Used n times", one picture's page with alt / caption / credit, "Where it is used" (main photo, gallery, story text, profile picture; trash counts), "Delete picture" only when unused (admins, with a confirm): removes the row and its own files in `uploads/`.
- **Delete for good (task B7)**: in the Trash tab (admins, with a confirm): the story, its tag links, gallery rows, search index rows and menu links, one transaction per story; stories not in the trash are never deleted; audit log.
- **Tags (task B8)**: counts, rename (name and address; the stories are indexed again), merge into another tag (stories moved, no duplicate links, menu items and homepage sections follow).
- **Homepage builder (task F16, the rest)**: two picture size sliders per section (photo height 1–5, small photo size 1–5; CSS classes, because the strict CSP allows no inline styles; step 3 = the old look exactly), and a **live preview** drawn by the site itself from the unsaved settings (`/admin/api/homepage-draft` + `/admin/homepage/preview`, framed only by the admin itself): beside the builder from 1280 px, under it below that, with a desktop / phone width switch.
- **JSON API (task B15)** — `app/lib/api.php`: `GET /api/posts?category=&tag=&page=&per=` (per up to 50), `/api/posts/{slug}` (with the cleaned body and the gallery), `/api/categories`. Public stories only, never user data, no cookies, read-only (405), rate limited per address (`api_limit` in `config.php`, default 120 a minute), in the page cache.
- **Backup (task B17)** — `/admin/backup` (admins): a ZIP with `backup.json`, every table as JSON (MySQL or SQLite) and `uploads/`, written to `storage/backups` (never served) under a temporary name first; list of earlier backups; download only through the admin (only names the site makes are accepted). No restore yet.
- **GitHub Actions (task P9)** — `.github/workflows/check.yml`, `phpstan.neon` (level 6), `phpstan-bootstrap.php`: PHPStan on every push. The Playwright suite does not run there yet: it needs the Windows test tools (PHP with GD/AVIF, the three browsers in `D:/dev/playwright`, MySQL 8.4) and runs on the owner's PC. PHPStan was not run locally before the first push.
- **Drag on long lists**: the menu builder, the categories page and the homepage builder scroll the page by themselves while an item is held near the top or bottom edge (a long list is taller than a laptop screen).
- Admin side menu and More sheet: **Backup**. Editors see no Menu, Settings or Backup (403).

**Security review of the step 5 code (owner's request), fixed:**
- Editors could put a category into the header menu ("Show in the header menu") and so get around the admin-only menu builder. Only admins change the menu now; editors see a note.
- Backups held the "keep me signed in" token hashes and the sign-in attempt log. Both are left out now (a restore does not need them); the Backup page says a backup holds the accounts.
- `/sitemap.xml` was rebuilt on every request (it reads every story). It is in the page cache now.
- The rate limiter's small per-address files were never tidied; counters of addresses quiet for 10 minutes are removed now and then (only those generated files).
- Checked and safe: prepared statements everywhere (LIMIT/OFFSET as cast numbers), every value escaped (the JSON-LD too), CSRF on every form and API call, role checks, menu links through `safe_url()`, the backup download (no path can leave `storage/backups`; `../` is refused by the server itself), picture deletion only inside `uploads/`, the API never sends emails, accounts or statuses, the preview frame is allowed only inside the admin.

**Failures and their causes** (`D:\gap-scratch\failures-step5.md`):
1. `backup.spec.ts` "backups are never served directly …" (9 projects): the test expected 404 for a `../../app/config.php` download; the server answers 403 earlier (any `/.` in an address is refused). Test corrected; made-up names still expect 404.
2. `seo.spec.ts` "sitemap.xml …" (9 projects): the first sample story's updated time is 25 minutes in the future (seed data); the sitemap correctly never shows a future lastmod. Test corrected to that rule.
3. `menu.spec.ts` "menu builder …" (9 projects, desktops too): the menu list is taller than the screen (the item sat at y = 1116 on a 900 px desktop), and dragging could not reach the top. Cause in the app: no auto-scroll while dragging. Fixed (edge auto-scroll in `menu.js`, `cats.js`, `builder.js`); the test holds the item at the top edge until it is first. Checked on the three desktops first (run `1794330400001`: 10 passed).
4. `admin-publish.spec.ts` "homepage builder: drag into order …" (step 3 test) on the WebKit phone only: skipped on phones by the owner's decision (admin is desktop-first); it passes on every desktop and tablet.
5. `admin.spec.ts` "stories list: tabs with counts, search and filters" (step 3 test) on the WebKit phone: "Execution context was destroyed". The test read the rows while the filtered page was still loading (`toHaveURL` passes as soon as the address changes). The test now waits for the load.
6. `menu.spec.ts` "categories …" on Firefox desktop: the publish test in another browser added a category between loading the page and the check. The test now compares the categories its page showed.

**Runs** (`test-results/<run>-report.json`; live copy, 6 workers):

| Run | What | Result | Note |
|---|---|---|---|
| `1794328588887` | full | 789 passed, 18 failed, 31 skipped, 81 not run | two test mistakes (backup 403, sitemap lastmod), fixed |
| `1794329900001` | publish phase | 72 passed, 10 failed | menu builder drag on long lists (app fix: edge auto-scroll); WebKit phone builder drag |
| `1794330400001` | menu.spec, 3 desktops | 10 passed | the desktop fix checked |
| **`1794331000001`** | **full** | **815 passed, 1 failed, 31 skipped, 81 not run** | after the fixes and the security review; the failure: a timing race in a step 3 test on the WebKit phone (test fixed) |
| **`1794331600001`** | **publish phase** | **77 passed, 1 failed, 3 skipped** | the failure: a race between two tests over the category list (test fixed) |
| `1794331600002` | the stories list test, WebKit phone | passed | |
| `1794331600003` | the categories test, Firefox desktop | passed | |

**Result on the final code: 928 tests, 894 passed, 34 skipped, 0 failed.** Every desktop test (Chromium, Firefox, WebKit) passed.

**The 34 skips, by name:**
- "database: migrations ran and a saved setting shows on the page" (8): the server and database check runs once (desktop Chromium).
- "a scheduled story appears at its time (saved in the database)" (8): it changes the database, so once.
- "phone menu opens and closes" (3): desktop has no menu button.
- "desktop: section layouts use their columns" (6): desktop only.
- "phones: each section is one big story, then rows with the photo on the right" (6): phone only.
- "homepage builder: drag into order, category checkboxes with search, leave out, saved to home_sections" (3, phones): the owner's decision 2026-11-11, the admin is used on desktop and laptop (it failed on the WebKit phone only).

The other new step 5 tests skip nothing.

**GitHub Actions:** the first PHPStan run (commit `318bf43`, run 43033941140) failed with 6 findings, none a bug a visitor could meet: two `?? $now` after `explode()` that can never be needed (`http.php`, `search.php`), an `array_values()` on a list (`search.php`), an always-true condition in `sanitize.php` (proved unchanged: the old and new cleaner give byte-identical output on test HTML), and a false alarm in migration `002` (which may never be edited, so `phpstan.neon` has a written exception for it). `actions/checkout` went to v5 (v4 ran on the old Node 20). Fixed in the next commit.

Task list v24: F12, F5, F17, B7, B8, F16, B15, B17 and P9 Pending until the owner approves; B1 and B3 Pending (their code exists since step 1); P13 notes this review (the last review before launch is still to come). Not built in this step: the RSS feed (F12) and theme colours and fonts in the admin (F17), on the owner's word; B13 (`/install`) and P12 (Hostinger guide) are later, B18 is the owner's.

### 2026-11-11 — B18 is the owner's

The owner brings the stories from the current globalarmspost.com over himself, so B18 (scrape the old site) is not Claude's work. The task stays in the list as the owner's reminder. Task list v23.

### 2026-11-11 — Steps 3 and 4 and the security review approved

The owner approved step 3 (the admin), step 4 (the reader side) and the security review. Task list v22:
- **Done:** B2, B4, B5, B6, B11, B12, B16, B19, F7, F10, F11, F13, F14, F15, F21, P15.
- **Still Pending** for the parts planned for later steps:
  - F16: image size sliders, live preview.
  - F17: category order and editing, media library actions, site settings.
  - B7: delete for good.
  - B8: rename, merge, order.
  - B13: the `/install` page.
  - P13: the security review again before launch.

### 2026-11-10 — Security review: sign-in and the public pages (approved 2026-11-11)

The owner asked that nobody can get into the admin by brute force or scripts, and nobody can get in through the articles or any other public page. Claude reviewed the code and fixed what it found.

**Already safe (checked):**
- **Sign-in:**
  - bcrypt passwords;
  - a new session ID at sign-in;
  - session cookie: HttpOnly, SameSite=Lax, path `/admin`, Secure on https, strict mode;
  - a CSRF token and an Origin check on every POST, the sign-in form included;
  - the same work and the same answer whether or not an email exists;
  - 5 wrong tries per account + address in 15 minutes, and 50 per address;
  - two-step codes usable once;
  - "keep me signed in" tokens stored only as a hash and swapped on each use;
  - `next=` only goes to `/admin…`.
- **Public pages:**
  - every value is escaped on output;
  - story bodies go through the allow-list cleaner, both on save and on show;
  - links must be http(s), `/` or `mailto:`;
  - the JSON in admin pages can't close its `<script>`;
  - every query uses placeholders, and sort columns come from fixed lists;
  - `app/` and `storage/` are never served, and nothing runs in `uploads/`;
  - strict CSP with no outside scripts, no framing, HSTS on https.

**Fixed:**
- **Brute force from many addresses (a botnet).** The limit counted per account *and* address, so a script spread over many machines had no limit per account. Now an account also has a cap: 20 wrong tries in 15 minutes from all addresses together (`login_email_limit` in `config.php`). The account's own successful sign-in starts the count again (`app/lib/auth.php`).
- **Scripts:** the sign-in form has a hidden honeypot field (`website`). People never see it. A post that fills it gets the normal "Wrong email or password.", even with the right password, counts as a wrong try and is logged (`login.bot` in `audit_log`).
- **A stolen session survived a password change.** A session now carries a mark of the password it was opened with. Changing the password signs out every other session and cancels every "keep me signed in" token; the session that changed it stays signed in.
- **Page cache poisoning with the Host header.** `site_url` is not set, so share links and the canonical address used the Host header the visitor sent. A request with a made-up Host could have put another site's address into the cached story that everyone gets. Now the host is part of the cache key, and `request_host()` (`app/lib/http.php`) only accepts a plain host name (anything else is `localhost`).

**Test harness (owner's decisions 2026-11-10/11):**
- **Only the `live/` copy is tested** (it is what goes to the real server): 9 projects (Chromium, Firefox, WebKit × phone, tablet, desktop) + the setup step + the publish phase = 721 tests. `COPIES=git,live` still runs both.
- **One good full run is enough**; no repeat runs.
- **Run froze twice** (8 to 10 minutes, no browser left): a worker shutting down waited forever for its browser's "closed" answer, and Playwright started nothing new. `tests/fixtures.ts` (now the `test` every spec imports) ends a worker that is still shutting down after 60 s, and warms each worker's browser up with one page on its own 120 s budget (a cold first page took up to 20 s and counted against the first test). Run temp files moved to `D:/dev/tmp/gap-playwright/<run>`, outside the repo.
- **"disk I/O error" on SQLite**: the git copy's `-wal` file was left "delete pending" by another program (most likely the virus scanner) at the moment SQLite deleted and re-made it (it does that whenever its last connection closes). `tests/serve.mjs` keeps one connection open for the whole run; `db()` retries that error up to 5 times.
- **Publish phase never skipped silently**: Playwright skips it when phase 2 has any failure; `PUBLISH_ONLY=1 npx playwright test --project='live-*-publish'` runs it on its own after the setup step, so every test gets a result.
- A test mistake: the password-change test posted to `/admin/account`, not the form's `/admin/account/password` (fixed). Runs stopped half-way left their servers behind (stopped by hand before the next run).
- Admin `api.js`: an answer that cannot be read (cut off on the way) is now an error with a clear message, not a crash ("Cannot read properties of null (reading 'id')" after one picture upload under load).

**New tests:** `tests/security.spec.ts`, on all 9 live projects (and 18 when both copies run), against the real server and database:
- the per-account cap from 20 different addresses;
- the honeypot (refused, counted, logged; the same person gets in with the field empty);
- a password change signs out a second browser and its "keep me signed in" cookie (checked in `remember_tokens`);
- code typed into the search box, tag and story addresses comes back as text and never runs;
- a made-up Host header never reaches another visitor's page.

**Runs** (`test-results/<run>-report.json`):

| Run | Copies | Result | Note |
|---|---|---|---|
| `1794316597943` | git + live | stopped | SQLite "disk I/O error" on the git copy (fixed) |
| `1794316863308` | git + live | stopped | password-change test posted to the wrong address (fixed) |
| `1794320904893` | live | 652 passed, 2 failed, 31 skipped, 36 not run | froze twice; 2 Firefox-phone sign-in timeouts at browser start |
| `1794322987092` | live | 653 passed, 1 failed, 31 skipped, 36 not run | no freeze; one picture upload got a cut-off answer |
| **`1794324621175`** | **live** | **690 passed, 31 skipped, 0 failed** | **every test ran, the 36 publish tests included (721 tests, 11 min)** |

**The 31 skips, by name (by design):**
- "database: migrations ran and a saved setting shows on the page" (8): the server and database check runs once (desktop Chromium).
- "a scheduled story appears at its time (saved in the database)" (8): it changes the database, so once.
- "phone menu opens and closes" (3): desktop has no menu button.
- "desktop: section layouts use their columns" (6): desktop only.
- "phones: each section is one big story, then rows with the photo on the right" (6): phone only.

The new security tests skip nothing.

Task list v21: B4, B16, B12 and P13 Pending until the owner approves.

### 2026-11-05 — Step 4 tested (approved 2026-11-11)

Claude tested DeepSeek's Step 4 build (the entry below) with the whole suite: 1352 tests on 18 projects (git/live × Chromium/Firefox/WebKit × phone/tablet/desktop), against the real PHP server and database, in the three phases per copy. Every failure was read from its `error-context.md` and trace, and the cause was fixed in the code. No check was made weaker.

**Owner's decisions applied:**
- **(a) Page cache on in the test runs**, the same as on the real site: `cache_enabled()` no longer turns it off when `debug` is on. Raw SQL in the tests clears it through `tests/db.php`. `?cache=1` and the `X-Cache` header still work.
- **(b) Tag page:** wireframe section 7 and task F21.
- **(c) Search keeps the 300 best matches.** The note is under Design rules → Smart search.
- **6 workers instead of 8:** with 8, seven Chromium browsers starting at once took about 40 s on this PC (16 GB), and the first tests ran out of time.
- **One final run instead of four:** the owner asked for it to save time.

**Runs** (each report is `test-results/<run>-report.json`; "not run" = the publish phase is skipped when phase 2 has failures):

| Run | Database | Report | Passed | Failed | Skipped | Counts? |
|---|---|---|---|---|---|---|
| 1 | SQLite | `1793880240756` | 0 | 2 | 1350 not run | no: setup timed out (cold browser start) |
| 2 | SQLite | `1793880412524` | 1092 | 126 | 62 + 72 not run | no: first run of the Step 4 code |
| 3 | SQLite | `1793881761279` | 1188 | 30 | 62 + 72 not run | no |
| 4 | SQLite | `1793882893032` | 1212 | 6 | 62 + 72 not run | no |
| 5 | SQLite | `1793884058200` | 1241 | 13 | 62 + 36 not run | no |
| A | SQLite, 6 workers | `1793890090964` | 1244 | 10 | 62 + 36 not run | no (two fixes after it) |
| M1 | MySQL, 6 workers | `1793891002209` | 1199 | 19 | 62 + 72 not run | no (two fixes after it) |
| **M2** | **MySQL, 6 workers** | **`1793892035032`** | **1290** | **0** | **62** | **yes: the final code** |

So the final code passed one full run, on MySQL (Hostinger's database). It has not had a full run on SQLite since the last two fixes (`admin.spec.ts` "all" count, the suggestion box), and has not had the four runs the hard rule asks for (the owner chose one).

**Bugs fixed in the Step 4 code (cause → fix):**
- **Phones: homepage sections squashed into 4 columns.** A global `.grid{display:grid}` in `reader.css` loads after `site.css` and undid the phone rule `.grid{display:block}`. Now limited to `.grid.grid-3` (the article's "Latest news").
- **Full screen gallery never opened.** The dialog copied the slides with `innerHTML` but not the `.gal-track`, so `bindTrack(null)` threw before `showModal()`. Now the whole track is cloned (`site.js`).
- **Search page and suggestions crashed.** `client_ip()` lived in `auth.php`, which only the admin loads. Moved to `http.php`. The suggestion limit (40 a minute per address) is now `suggest_limit` in `config.php`; the test config raises it, because every test browser is 127.0.0.1.
- **Highlights cut words.** `search_highlight()` captured only the stem, and `preg_split` drops the rest ("countermeasures" → "countermeasure"). The whole word is captured now. Headlines get the same highlights, so a story found by a headline word shows why. A match at the very start of a snippet (position 0) was ignored.
- **The `#` router could show the wrong page.** When the hash changed twice quickly, an older, slower answer overwrote the newer page. Only the newest request draws now, and `#main` gets `data-route` (the search tests wait for it).
- **Search index broke under parallel saves.** `search_index_post()` deleted and re-inserted its rows with no transaction, so two indexings of one story (a save and "Rebuild search index") hit the primary key. It now runs in `db_atomic()` (new, `db.php`: SQLite `BEGIN IMMEDIATE`; MySQL retries a deadlock), and so do `search_forget_post()` and the vocabulary recount.
- **MySQL strict mode:** index words longer than 64 letters (the column size) are cut to 64.
- **Cache could keep a stale page.** A page rendered from old data while a save cleared the cache was stored afterwards. `cache_clear()` now starts a new generation, and the key holds it. The database is part of the key, because the git test server and the git preview both serve `public/`. New tags and categories clear the cache too.
- **The byline box lost its name.** `.byline` keeps `article-meta`, which the approved Step 2/3 checks (author, date format) use.
- **Admin dashboard on phones** (Step 3 code): every visit compiled the 3.5 MB AVIF encoder for the "AVIF in this browser" line. The answer is now remembered in the browser (`localStorage`).
- **"More" sheet on WebKit phones** (Step 3 code): the tap's late follow-up click hit the sheet's Account link. The guard ignored it only within 800 ms; now it ignores that one click until the next real press (`ui.js`).
- **Suggestion box closed by itself on Firefox phones:** a late click from the tap on the search icon. It closes on an outside press (`pointerdown`) now.
- `docs/wireframes.html`: 167 characters were double-encoded by the Step 4 edit ("Â·" for "·"). Repaired; against Step 3 only the real additions differ.

**Test fixes (the tests were wrong, the site was right):**
- the cache test's admin save had no CSRF token (403 is correct);
- "pages" expected 20 sample stories (there are 42; the count now comes from the database);
- the migrations list lacked `006_search`;
- the trending test's SQL left out "published_at <= now";
- the publish test looked for the old `.article-figure` and `.gallery-photo` (now the gallery's first and second slides);
- the stories-list test added MySQL's `SUM()` text values as text ("42"+"21"+"9");
- `admin.spec.ts` checks "Database (MySQL)" in MySQL mode.

**Test harness:**
- both trending tests wait in `inLine(info, 'trending')`;
- the cache tests use their own page and their own scheduled story, and retry when another test's save cleared the cache;
- the rebuild test compares the sample stories' index rows, not the whole table (other tests save stories meanwhile);
- `admin-setup` has 120 s (cold browser start);
- temporary files of a run go to `test-data/<run>/tmp` on D: (they were on C:);
- MySQL mode in `tests/serve.mjs` (task P15).

**The 62 skips, by name** (the same as Step 3; the new Step 4 tests skip nothing):
- "database: migrations ran and a saved setting shows on the page" (16): the server and database check runs once per copy, on desktop Chromium.
- "a scheduled story appears at its time (saved in the database)" (16): it changes the database, so once per copy.
- "phone menu opens and closes" (6): desktop has the full menu bar and no menu button.
- "desktop: section layouts use their columns" (12): desktop only, from 1100 px.
- "phones: each section is one big story, then rows with the photo on the right" (12): phone only.

Task list v20. Nothing is Done until the owner approves (Step 3 is also still waiting).

### 2026-11-05 — Step 4: the reader side (built, not tested yet)

Built on branch `step-4-reader-side`. No test results yet: the tests are written and the 4 full runs come next. The database work is one migration, `006_search`, and every query works on MySQL 8 and SQLite (no full text index, no recursive CTE, no upsert).

- **Full article page (task F10)** — `app/views/article.php`, `assets/css/reader.css`, `assets/js/site.js`:
  - breadcrumb, headline, **byline with the author's profile picture**, date and time with the zone, "Updated …" when edited after publishing, reading time;
  - **Aa** button with three text sizes, remembered in the browser (`localStorage`);
  - **Share**: the phone's share sheet on touch (`navigator.share`), a menu with plain links on desktop (X, Facebook, LinkedIn, WhatsApp, email, copy link) — no third-party scripts;
  - **photo gallery**: the main photo plus the gallery photos in one slider with ‹ › arrows, a "1/3" counter, swipe (scroll snap) and a full-screen dialog; every photo has the caption and credit the admin typed;
  - Summary box (one bullet per line), the cleaned body with its pictures, the credits line, **topic chips** that open the tag pages, and a share row;
  - **"More in {category}"** (a row you can swipe or move with arrows) and **"Latest news"** with a See more button;
  - pictures stay `<picture>` with AVIF + WebP and sizes, the main photo eager, the rest lazy, nothing stretched; "Live updates" label when the story has one.
- **Tag pages** (`/tag/{slug}`, reserved name): every public story with that tag, newest first, with pages. `site_link('tag')` now takes a page number too.
- **Smart search (tasks B11 + F7)** — `app/lib/search.php`, `app/views/search.php`, `index.php`:
  - own index in three tables: `search_terms` (the vocabulary with document counts), `search_post_terms` (term → story with a weight: title 10, tags 7, summary 5, category 4, excerpt 4, author 3, body 1) and `search_docs` (a fingerprint per story);
  - indexed on every save, publish, trash and restore (`story_save()`, `stories_set_status()`), when an author is renamed, and by the **"Rebuild search index"** button in Settings (only changed stories are redone; deleted stories are dropped);
  - a scheduled story becomes findable at its exact time without touching the index, because the query filters on "public" (`status = published AND published_at <= now`);
  - **joined words** are split with the vocabulary ("ukrainewar" → "ukraine war"); **word forms** match because words are stemmed and a word also matches longer indexed words ("strike" → "strikes", "striking"); **typos** are matched by edit distance with adjacent swaps ("ukrane" → "ukraine") and the page says "Did you mean …";
  - **ranking**: title and tag matches first (weights), a whole-phrase match in the title (+30) or body (+10) above scattered words, newer stories a little higher; sort by best match or newest;
  - **snippets** around the first matched word with the matched words in `<mark>` (escaped, only our tags get through);
  - the **search page** has category and date filters, sort, pages, and the "no results" state; `/search?q=…` in live/, `/#search?q=…` in git/ (the '#' router already sends the query along, and the search forms switch to the hash in that copy);
  - **suggestions while typing** in the header's search box (and on the search page) from `/api/suggest?q=`, a small JSON answer with vocabulary words and matching headlines, rate limited per address (40 a minute) with no third-party code and no cookies.
- **Page cache (task B12)** — `app/lib/cache.php`:
  - a public page is rendered once and served from `storage/cache/pages/<hash>.cache`; the response says `X-Cache: HIT` or `MISS`;
  - a cached page **expires at the next scheduled story's time** (or after `cache_ttl`, 300 s by default), so a scheduled story appears exactly on time;
  - **every admin save clears the cache** (story save, bulk publish/trash/restore, homepage, author, settings);
  - admin pages, API answers, POSTs, pages with unknown query parameters and the test/debug runs (`debug` on) are never cached — the tests change the database directly, and a stale page would hide it; `?cache=1` turns it on for one page, which is how the cache is tested;
  - the folder keeps itself small: expired/oldest generated files are removed when there are many (never a project, upload or story file).
- **Trending tags row (task F11)** — `partials/trending.php`, `trending_tags()`: the tags most used by recent public stories (default: last 14 days, 8 tags), under the header, a horizontal chip row on phones. On/off, how many and how many days are set in the admin.
- **Settings page** (the reader-side part of task F17) — `/admin/settings` replaces the "comes later" placeholder: trending tags, the page cache (on/off, time to live, size, "Clear the page cache"), and the search index with "Rebuild search index". Saving clears the cache.
- **Tests written, not run yet**: `tests/article.spec.ts`, `tests/search.spec.ts`, `tests/reader.spec.ts` (cache, trending, rebuild). `tests/seed-demo.php` now gives the first three sample stories a photo gallery and builds the search index at seed time. Task list v19.

### 2026-11-05 — Step 3 tested: 3 full runs pass, the 4th stopped by the owner (approved 2026-11-11)

The Step 3 admin was tested with the whole suite — `PLAYWRIGHT_BROWSERS_PATH=D:/dev/playwright WORKERS=8 npm test` (848 tests, 18 projects: git/live × Chromium/Firefox/WebKit × phone/tablet/desktop, three phases per copy: `setup` → site/stories/admin → `publish`). Every failure the first runs found was fixed in the code. On the same, final code:

| Run | Report | Result |
|---|---|---|
| B | `test-results/1793873357332-report.json` | 786 passed, 62 skipped, 0 failed |
| C | `test-results/1793874099027-report.json` | 786 passed, 62 skipped, 0 failed |
| D | `test-results/runD-console.txt` | 786 passed, 62 skipped, 0 failed |
| E | `test-results/runE-console.txt` | **stopped by the owner** ("no more tests") after 718 passing tests and 0 failures, in the publish phase; the tests that were running when it was stopped are not counted |

So hard rule "4 full runs" was met with 3 full runs plus most of a 4th, at the owner's call. Nothing is marked Done until the owner approves.

- **Save on WebKit did nothing** (`assets/admin/editor.js`, "schedule" and "move to trash" on WebKit). Safari drops a button's `click` when the button's own text is *replaced* while the press is in flight. A date typed into the field leaves it with an uncommitted value, so its `change` fires on blur, in the middle of the click on Save, and `updatePublish()` rewrote the button's text node: the click never came, no request went out, and `.ed-saved` stayed "Not saved yet". New `setButtonLabel()` writes the new text **into the existing text node**, and only when it really changes. Checked on WebKit desktop, tablet and phone.
- **Homepage builder drag lost the order** (`assets/admin/builder.js`). `pointermove`/`pointerup` were only on the list, but the pointer is released above the first row, outside the list: the rows looked reordered while `sections` kept the old order, so Save stored the old order. The drag listeners now sit on the document.
- **The More sheet** (`assets/admin/ui.js`): a touch press opens the sheet at once (a tap opens it even when the browser sends the follow-up click late or at stale coordinates, which Firefox on phones did); the click that follows the press that opened a sheet is ignored when its press started outside the sheet — that click used to land on the sheet's own **Sign out** button and sign the admin out; only a press that started on the backdrop closes it.
- **SQLite waits** (`app/lib/db.php`): PDO's default busy timeout is 60 s, so a moment of database contention held a request — and its PHP session lock — for a minute, longer than a test's 45 s. Now `busy_timeout = 5000` and `synchronous = NORMAL` (WAL already makes every commit safe); a busy database answers or fails quickly instead of hanging.
- **Test harness, no assertion weakened**: `playwright.config.ts` `expect` timeout 10 s (8 workers on three engines); `tests/serve.mjs` sends each request to the **least busy** PHP process (10 per copy) instead of strict round-robin, so a slow picture does not block the requests behind it; `tests/admin.spec.ts` gives "phones and tablets" 180 s (36 page loads: 6 widths × 6 pages) and "throttling" 120 s (six sign-in rounds); `tests/admin-publish.spec.ts` gives "schedule" and "move to trash" 150 s; the admin tests wait for `html[data-ui="ready"]` before tapping (set by `ui.js` when the admin modules have run), and `tests/admin-helpers.ts` has `sheetBottom()` for the bottom-sheet position.
- **Also fixed while testing**: WebKit gives `.webp` files an empty `type`, so profile pictures were refused — pictures are now recognised by their first bytes (`images.js` `sniffType`); the tag/author pickers keep their list open (blur timer only when focus did not come back, `pressing` flag, focus kept by cancelling **mousedown only**, because cancelling `pointerdown` makes WebKit send no click on a tap); `.a-sheet-wrap .a-sheet{margin:0}` so bottom sheets sit on the bottom edge (as the wireframe shows); `sanitize.php` trims a trailing `<br>` at the end of paragraphs and list items (Safari's editor stores `<li>Point one<br></li>`); `content.php` makes AVIF at speed 8 instead of 6 (0.11 s instead of 4.1 s for a 960 px picture, about 6% bigger) so WebKit uploads do not tie up PHP workers.
- **The 62 skips, by name**: "database: migrations ran and a saved setting shows on the page" (16 projects — the server and database check runs once per copy, on desktop Chromium), "phone menu opens and closes" (6 — desktop has the full menu bar and no menu button), "a scheduled story appears at its time (saved in the database)" (16 — it changes the database, so once per copy), "desktop: section layouts use their columns" (12 — desktop only, from 1100 px), "phones: each section is one big story, then rows with the photo on the right" (12 — phone only). The admin tests have no skips.
- Test pictures: the git copy's test server serves `public/` directly, so the admin tests' uploads land in `public/uploads/` (ignored by git, never copied to `live/`). They pile up there; the owner decides when to clear them.
- Task list v18.

### 2026-11-05 — Step 3: the admin (backend) (approved 2026-11-11)
Built from the approved admin wireframe (section 5). Everything is at `/admin`, the same in both copies.
- **Database** (migration `005_admin`): `users`, `login_attempts`, `remember_tokens`, `authors`, `post_gallery`, `views_daily`, `audit_log`; on `posts`: `author_id`, `featured_caption`, `featured_credit`. Each existing `author_name` became an author and its stories were linked, so the sample stories keep working.
- **Sign-in** (`app/lib/auth.php`, tasks B4, B16):
  - the first admin is made by the **setup step** (`/admin/setup`, only while there is no user at all); never hard-coded. **Replaced 2026-11-14 (task B22):** no setup page on the web; accounts are made on the server with `app/cli/create-admin.php`
  - email + password (`password_hash`), hardened session cookie (HttpOnly, SameSite=Lax, Secure on https, path `/admin`)
  - **keep me signed in**: 30-day token, only its hash is stored, swapped on each use
  - **throttling**: 5 wrong tries per email (from one address) in 15 minutes, plus an all-emails limit per address (`login_ip_limit`, default 50)
  - **CSRF** token on every form and API call, and the Origin is checked
  - **roles**: editor (stories, categories, tags, authors, pictures) and admin (also homepage, users, menu, settings)
  - optional **two-step login** (authenticator app, TOTP; a code works once), turned on under Account
  - every sign-in and change goes into `audit_log`
- **Dashboard**: published / scheduled / drafts, views today (site time zone), scheduled next, recent drafts, server check (PHP, database, uploads, GD WebP/AVIF, HTTPS, AVIF in this browser).
- **Stories list**: All / Published / Scheduled / Drafts / Trash with counts, search, category and author filters, sort by any column, tick several to publish / move to trash / restore.
- **Story editor** (F13, F14):
  - headline, toolbar (bold, italic, underline, H2, H3, lists, quote, link, picture)
  - pictures anywhere in the body by toolbar button, paste or drag and drop, each with its own caption + credit and full width / inline / replace / up / down / remove
  - Summary, excerpt, credits line; Draft / Published, date + time (future = scheduled), pin to top, Live updates label, move to trash
  - category with search and "+ Add new category" on the spot; tags with suggestions and "Add new tag: <name>" (saved to the database at once, added to the story, no reload); author picker with search and "+ Add new author" (name, email, profile picture; saved at once, chosen, added to the list)
  - main photo + caption + credit, gallery photos with captions, search preview + address (slug)
  - phones and tablets: Write / Details / Photos tabs; new author opens as a sheet from the bottom
- **Pictures** (B6, F15): the admin's browser makes WebP (canvas) and AVIF (jSquash in a worker, `assets/admin/vendor/`) at 480 / 960 / 1600 px (profile pictures 160 / 320). Browsers that cannot make WebP (Safari) send the picture once and PHP GD makes the sizes. The server checks every file by its content and size.
- **HTML allow-list cleaner** (B5, `app/lib/sanitize.php`): keeps paragraphs, bold, italic, underline, H2/H3, lists, quotes, safe links and body pictures (only from the site's own media table); removes scripts, styles, frames, forms, remote images and every other attribute. Runs on save and again on the page. The story page now shows the cleaned body, body pictures with caption + credit, and the gallery photos.
- **Authors** (B19): Authors page (list with story counts, add, edit with profile picture).
- **Homepage builder** (F16): drag sections into order (mouse, touch or pen; ↑ ↓ buttons too), every setting from the layout registry (layout, title, span, stories, columns, tabs, order, direction, skip, pinned first, avoid duplicates, show/hide), categories as a checkbox list (children indented) with "All categories" and a search box, the same list for "Leave out", tags; saved to `home_sections`. Sections are never deleted, only hidden. On phones the settings open as a sheet from the bottom.
- **Also**: Categories, Tags and Pictures pages (lists), Users (admins add admins or editors), Account (two-step login, password). Menu and Settings show "comes in a later step" (F5, F17).
- **Phones and tablets**: under 900 px the admin has a bottom tab bar (Home, Stories, +, Pictures, More) and settings open as sheets from the bottom; 44 px touch targets; 16 px inputs so phones do not zoom.
- **Security headers**: the admin's CSP also allows `wasm-unsafe-eval` (AVIF encoder), `worker-src 'self'` and `blob:` pictures; admin pages are `no-store` and `noindex`.
- `assets/admin/.htaccess` serves the admin scripts with `no-cache` (they import each other by plain address).
- **Tests**: `tests/admin-setup.spec.ts` (setup phase), `tests/admin.spec.ts` (16 tests: sign-in, throttling, keep me signed in, CSRF, roles, two-step, dashboard, stories list + bulk, editor with new tag + new author saved at once and shown in the picker with no reload, body pictures by toolbar / paste / drop, cleaner, authors, sample stories, phones and tablets), `tests/admin-publish.spec.ts` (4 tests: publish with new category + photos, schedule, trash, homepage builder). **3 full runs pass and a 4th passed 718 tests before the owner stopped it** (see the entry above: 786 passed, 62 skipped each full run); `WORKERS=8 npm test` runs on a big machine; the test server has 10 PHP processes per copy.
- **Demo admin for the local preview**: `npm run preview` (or the app's preview) adds a demo admin to the preview's own test database (`tests/seed-admin.php`; login in `tests/fixtures/test-users.json` → `demo_admin`). Never in `live/` or the real site; test runs never add it.
- Task list v16.

### 2026-11-05 — Step 2 approved
- The owner approved step 2 (commit `ba82f56`). Task list v15: F4 header, F6 phone menu, B9 query engine, F8 homepage sections, F9 category page and P16 sample stories are **Done**.
- Still Pending because parts come later: B7 (saving stories from the admin), B8 (adding/renaming tags and categories in the admin), F10 (full article page), F11 (trending tags row).
- Next: step 3, the admin (backend), from the approved admin wireframe.

### 2026-11-05 — Hard rule 7: one Excel file, updated in place
- Owner's hard rule: never make a new Excel. The task list is always `Claude outputs/Global Arms Post task list.xlsx`; it is updated, changed and has rows deleted in place. The version number is inside the file.
- `scripts/build-tasks.py` now writes that one file. The last versioned file (v14) was replaced by it.

### 2026-11-05 — Admin wireframe approved
- The owner approved the admin wireframe (section 5) with these changes, now drawn in it:
  - pictures anywhere inside the story body, each with its own caption + credit (toolbar button, paste or drop)
  - tags: "Add new tag: <name>" under the box when a tag does not exist; saved at once, no reload
  - author picker with "Add new author" (name, email, profile picture); saved at once and added to a new Authors page
  - homepage builder: categories as a checkbox list (children indented) with "All categories" and a search box; same list for "Leave out"
- Task list v14: F20 Done; new task B19 (authors).

### 2026-11-05 — Step 2: stories, homepage sections, category pages; header redesign; admin wireframes
- **Header redesign** (owner's request): one white row, logo left, dark menu text, icons right, red only as an accent; search is a small pill box under the icon. Wireframe updated.
- **Database** (migrations `003_content`, `004_home_sections`): `media`, `posts`, `tags`, `post_tags`, `home_sections`. A story is public only when `status = 'published'` and `published_at <= now` (UTC), so scheduled stories appear at their exact time.
- **Story query engine** (`app/lib/posts.php`): categories in/out with child categories, tags, order by date/updated/title/id/views/random, asc/desc, skip + page numbers, sticky first, avoid duplicates.
- **Homepage** (`app/lib/sections.php`, `app/views/sections/`): layout registry with all 8 layouts (`hero`, `hero_grid`, `list` with Top stories / Latest tabs, `grid`, `overlay_list`, `lead_grid`, `lead_list`, `headlines`) on the 12-column grid, See more links. Phones: every section is one big rounded story, then rows with the photo on the right.
- **Category page**: grouped by day under plain text headings ("Today · Thursday, 5 November 2026"), time + author on every story, Most read sidebar, Older stories (`?page=2`).
- **Story page (basic)**: headline, byline, date + updated, photo with caption, Summary, body as plain paragraphs, credits. Views are counted. The full article page is task F10.
- **git/ copy `#` links** (`/#asia`, `/#news/slug`) load the page into the current one (JS); live/ uses proper addresses.
- **Pictures**: `<picture>` with AVIF + WebP at 480/960/1600 px, width/height set, lazy below the top.
- **Sample stories (test database only)**: `tests/seed-demo.php` adds 42 stories, 1 scheduled and 1 draft that must never show; photos are drawn by `scripts/make-demo-images.mjs` (no real pictures). Never copied to live/.
- **Preview**: `.claude/launch.json` starts the live copy at http://127.0.0.1:8091/ (use 127.0.0.1, not localhost). Tests use ports 8190/8191 so the preview can stay open.
- **Tests**: new `tests/stories.spec.ts`. One full run = 28 tests × 18 projects = 504 checks: 442 passed, 62 skipped. Skipped by name:
  - *Phone menu opens and closes*: 6 desktop projects (no menu button on desktop).
  - *Database: migrations ran and a saved setting shows on the page*, *A scheduled story appears at its time*: 16 projects each (they change the database, so they run once per copy on desktop Chromium).
  - *Phones: each section is one big story, then rows*: 12 tablet/desktop projects (phone layout only).
  - *Desktop: section layouts use their columns*: 12 phone/tablet projects (desktop layout only).
- **Test results:** 5 full runs. Runs 1, 3, 4 and 5: 442 passed, 62 skipped, 0 failed. Run 2: 11 failures on the live copy, caused by the test setup (restarting the preview mid-run overwrote the file that tells the tests which database to read), not by the site. Fixed: each server now writes its own `test-data/<copy>-<port>.json`. Run 5 was after the fix.
- **Admin wireframes (section 5, new, for approval):** login, dashboard, stories list, story editor, homepage builder; desktop + phone.
- Task list v13.

### 2026-11-03 — New rule: keep only the latest task list Excel
- Owner's rule: delete the old task list Excel files every time, leaving only the latest. Added to hard rules 1 and 7.
- Deleted (owner's request): task list v1–v9 in `Claude outputs/`. Kept: v10, then replaced by v11 for this change.
- `scripts/build-tasks.py` now deletes older versions after it saves the new one.

### 2026-11-03 — Step 1 approved
- The owner approved step 1 (commit `4f56b4d`). Task list v10: F18 logo, F4 header, F6 phone menu, B10 menu data, B14 migrations, P10 live build + verify, P14 `site_link()`, P8 test suite, P11 first push and P7 (approval to build) are **Done**.
- Split out so Done stays true: the 301 redirects from old WordPress links stay in F12; testing on MySQL is the new task **P15** (Not started).
- Still Pending: P1–P6 (project docs, research, stack, code standards, setup, task list) and F11 (site look, partly built). B13 (installer) and B16 (two-step login, audit log) are partly started in step 1 but still Not started overall.

### 2026-11-03 — Phase 1, step 1: page shell, header, footer, logo
- **Logo (F18)**, built by `npm run build:logo` from the original (kept as it is):
  - white border trimmed (1536 × 1024 → 1403 × 448), background made transparent, so it works on white, dark and red
  - header logo: original 182 KB (186,658 bytes) → **AVIF 1x 5.1 KB, AVIF 2x 11.9 KB**, WebP 1x 9.3 KB, WebP 2x 26.7 KB, PNG fallback 30.4 KB
  - width + height set (240 × 77), header logo preloaded, favicon.ico (16/32/48), favicon-32, apple-touch-icon, 192/512 app icons, `site.webmanifest`
- **Header (F4, F6):** centred logo, red category menu below it from the database, Regions dropdown, dark mode and search buttons. Phones and tablets (under 1024 px): red bar with menu button, centred logo, dark mode, search; the menu opens as a panel with tap-to-open submenus.
- **Footer:** logo, about text (setting), category links, ©. Red back-to-top button.
- **Core code** (`public/app/`): bootstrap, PDO database (SQLite or MySQL), numbered migrations (`001_core`, `002_starter_content`), settings, menu tree, views, security headers (CSP, nosniff, X-Frame-Options, Referrer-Policy, HSTS on https), `.htaccess` (HTTPS, front controller, app/ and storage/ blocked, no scripts in uploads/).
- **Links:** one `site_link()` function (PHP already has a built-in `link()`, so the name differs). `app/build.php` says which copy: `hash` in git/, `path` in live/.
- **live/ tools:** `npm run build:live` (from the current commit only; never deletes; keeps `app/config.php`, `uploads/`, `storage/`; lists stale files) and `npm run verify:live`.
- **Tests:** `tests/site.spec.ts`, 15 tests × 18 projects (git/live × Chromium/Firefox/WebKit × phone/tablet/desktop) against the real PHP server and a real SQLite database. **Full suite run 4 times: 248 passed, 22 skipped, 0 failed each time.** Skipped (by name):
  - *Phone menu opens and closes* — the 6 desktop projects: desktop has no menu button; the Regions dropdown test covers desktop.
  - *Database: migrations ran and a saved setting shows on the page* — 16 projects: a server check that is the same everywhere, so it runs once per copy (desktop Chromium); every other test reads that same database on all 18 projects.
- The test server (`tests/serve.mjs`) puts 6 PHP processes behind a small Node proxy, because PHP's built-in server answers one connection at a time and browsers' idle preconnect sockets blocked it.
- Firefox 157 and WebKit 27.2 for Playwright downloaded to `D:/dev/playwright` (owner's OK).
- Test runs write to new folders each time (`test-data/<run>/`, `test-results/<run>/`), so nothing earlier is ever deleted.
- MySQL: the code supports it, but this step was tested on SQLite only.

### 2026-11-03 — Phase 0: wireframes approved
- The owner approved all wireframes in `docs/wireframes.html` after these changes:
  - Header: the date and the social links above the logo are removed. The header is the centred logo with the red category menu below it.
  - New wireframe 4, **category page**: posts grouped by day under a plain text date heading (no calendar box), so every story's date is clear. Made to look different from the current site's timeline.
  - All phone wireframes now use one lead story + headline/date rows with a small photo on the right (no grids).
- Logo position: **centred** (the owner first said left, then chose centred).
- **No WordPress import.** The stories will be scraped from the current site later (task B18).
- Task list v6: F1, F2, F3 and the new F19 (category page wireframe) are **Done**.
- **The 6 draft backend files were removed** (owner's yes, 2026-11-03): `public/app/lib/db.php`, `schema.php`, `helpers.php`, `auth.php`, `sanitize.php`, `media.php`. They were never committed. Phase 1 writes them fresh. Task list v7: B1–B6 back to Not started.
- Still open: the logo (F18); the GitHub remote, the `live/` build and `npm run verify:live` (P10); the go-ahead for Phase 1.

### 2026-11-03 — New logo for header and footer (step 1)
- The owner sent the new logo (globe, soldier, jet, GLOBALARMSPOST.com) for the header and footer. It must be optimized for speed.
- Saved the original as `site image/logo/globalarmspost-logo-original.webp` (outside `git/`, like One Taste's `site image/`).
- New task **F18** (Not started, part of step 1): trimmed, transparent, AVIF + WebP 1x/2x + PNG fallback, preloaded, favicon from the globe. Task list v5.
- Nothing committed. No site code changed.

### 2026-11-03 — Hard rule 10: correct on every modern phone, tablet and desktop
- **New rule 10:** every change (text, images, menus, everything) must look and work right on all modern phones, tablets and desktops.
  - Browsers: Chrome, Edge, Safari, Firefox.
  - Widths: 320–1920 px.
  - Tests: phone, tablet and desktop in Chromium, Firefox and WebKit.
- Test task P8 updated to match (task list v4).
- Nothing committed. No site code changed.

### 2026-11-03 — Hard rule 9: live/ mirrors git/ with proper addresses
- **New rule 9:**
  - `live/` is a plain folder, not on GitHub. It mirrors `git/` exactly.
  - `git/` uses `#` links (`/#asia`).
  - `live/` never does: every page has its own address (`globalarmspost.com/home`, `/asia`, `/europe`).
- New **URL map** section (git → live). Category pages are now `/asia` instead of `/category/asia`, and articles are `/{category}/{slug}`.
- Wireframes and the task list now use the new addresses (task list v3).
- Nothing committed. No site code changed.

### 2026-11-03 — Hard rule 3 made stricter; hard rule 8 added
- **Rule 3:** `git/` and `live/` are always updated at the same time with every change. If only one is updated, the task is not done.
- **New rule 8:** every prompt starts with reading the hard rules in the `.md` files.
- Open question for the owner: `live/` has no GitHub repository of its own (it is the Hostinger copy). Should `live/` also be pushed somewhere, e.g. its own repo or a `live` branch?
- Nothing committed. No site code changed.

### 2026-11-03 — Task list v2: nothing is Done until the owner approves
- The owner pointed out that nothing can be Done yet, because the wireframes and plan are not approved. The 9 items v1 marked Done are now **Pending**:
  - hard rules and .md files
  - research
  - stack choice
  - code standards
  - git setup
  - the task list
  - the 3 wireframes
- **Rule from now on:** a task is Done only after the owner approves it (and, for code, after it is tested, committed and pushed).
- Count is now **0 Done, 17 Pending, 31 Not started**: `Claude outputs/Global Arms Post task list 2026-11-03 v2.xlsx`. v1 is kept (nothing deleted).
- Nothing committed. No site code changed.

### 2026-11-03 — Task list Excel; header builder and smart search planned
- **New task list Excel** in the same layout as the CoreCart list: `Claude outputs/Global Arms Post task list 2026-11-03 v1.xlsx`.
  - Tabs: Frontend, Backend, Project (open tasks only), then Done, Pending, Not started.
  - Status colors and a dropdown, same as CoreCart.
  - Built from `docs/tasks.json` by `scripts/build-tasks.py`.
  - Count: **9 Done, 8 Pending, 31 Not started.**
- **New hard rule 7:** keep the task list up to date. Not started = not begun. Pending = started, not finished. Done = only on the Done tab.
- Added as **Pending:** F4, a header like the current site (logo row, red menu, Regions dropdown). Logo position to be confirmed (right on today's site, centred in the wireframe).
- Added as **Not started:**
  - F5 + B10: header builder (anything in the header, submenus under any parent)
  - F7 + B11: smart search (joined or spaced words, single words, word forms, typo fixing, ranking, highlights)
  - B18: import the current WordPress posts (suggested, owner to decide)
- Nothing committed. No site code changed, so no tests.

### 2026-11-03 — All wireframes in one file
- New `docs/wireframes.html` holds every wireframe so far, desktop and phone, on one page:
  1. homepage
  2. category blocks (Asia, Middle East and Africa, Europe)
  3. article page
- It opens in any browser with no server. Each future design change updates this file (hard rule 4).
- Nothing committed. No site code changed, so no tests.

### 2026-11-03 — Code standards set
- The owner's 4 requirements (customizable, future proof, fast and extendable, safe and secure) are written down as **Code standards**, with how the code meets each.
- Added to the plan because of them:
  - database migrations
  - a layout registry (each new layout is one template + one settings file)
  - theme tokens editable in the admin
  - a read-only JSON API
  - PHPStan + tests in GitHub Actions
  - security headers (CSP, HSTS)
  - optional two-step login
  - an audit log
  - backup and export
- Nothing committed. No site code changed, so no tests.

### 2026-11-03 — Article page design
- Wireframe shown for the article (detail) page, desktop and phone, following the owner's reference layout. Full list under Design rules → Article page:
  - headline, author, date + updated date
  - Aa (text size) and Share buttons
  - photo gallery with captions under each photo
  - Summary bullet box
  - body with bullet lists and captioned photos
  - credits line, topic chips, share row
  - "More in {category}" and "Latest news" at the bottom
- Planned database additions:
  - on `posts`: `summary` (bullet points), `featured_caption`, `featured_credit`, `credits`
  - a new table `post_gallery` (post, picture, position, caption) for extra photos
- Nothing committed. No site code changed, so no tests.

### 2026-11-03 — Hard rule 6: code changes shown in the diff panel
- **New hard rule 6:** every code change is shown in the Claude app's diff panel (right side) before it is committed (owner's request).
- The panel said "Changes need a Git repository" because the session ran in `global arm post new site/`, one level above the repo. The session now works in `git/`.
- Added `.gitignore` (`node_modules/`, uploads, storage data, `app/config.php`, test output) so the diff shows only real code.
- Files are marked with `git add -N` so new files show in the diff. Nothing committed.

### 2026-11-03 — White background; category block wireframes
- **White page background** on the whole site (owner's request). The Middle East and Africa block sits on white too, not on a gray band.
- Wireframes shown for 3 blocks, desktop and phone:
  - **Asia:** new layout `overlay_list`, a full-width photo with the title centred on it, then photo + title rows.
  - **Middle East and Africa:** the same layout. With "avoid duplicates" on, a post already shown higher on the page is skipped.
  - **Europe:** new layout `lead_grid`, a lead story on the left and a 2 × 2 grid on the right.
- Every block has the serif title, a divider and a **See more** button to its category page. Red back-to-top button added.
- Nothing committed. No code changed, so no tests.

### 2026-11-03 — Design stage; hard rule 5 added
- **New hard rule 5:** every time a task is updated or finished, all `.md` files are updated too (owner's request). Also written in `CLAUDE.md`.
- Homepage wireframe shown to the owner. Desktop, top to bottom: date bar, banner logo, red category menu (Home, Land, Air, Space, Naval, Global news, Regions ▾, Business, dark mode, search), trending tags, then the sections:
  1. Hero + grid (span 8)
  2. Top stories list with tabs (span 4)
  3. Asia grid, 4 columns
  4. Europe lead + list, skip 1
  5. Numbered headlines
  On phones every section is full width, in the same order.
- Core code shown for review: section query engine, section settings, scheduling and cache, editor paste handling, picture pipeline, adding categories on the spot.
- Already written in `git/` (not committed):
  - `public/app/lib/`: `db.php`, `schema.php`, `helpers.php`, `auth.php`, `sanitize.php`, `media.php` (removed later the same day at the owner's request; see the Phase 0 entry)
  - `package.json` (dev tools: Playwright, jSquash AVIF, esbuild, Inter + Newsreader fonts)
  - `node_modules/`
  - an empty git repo on `main`
- **Waiting on the owner:** approval of the wireframe and code, and whether to keep the files above as the start of the build.
- Nothing committed or pushed. No tests run yet (no runnable site).
