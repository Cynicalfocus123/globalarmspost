<?php
declare(strict_types=1);

/**
 * Automatic posting (owner, 2026-12-01): add the newsbot's articles to this site as published stories. The
 * publishers already gave permission (owner, 2026-11-16), so they are published at once, with the publisher in the
 * credits line and a link to the original at the end of the text.
 *
 *   php app/cli/import-articles.php <site-articles.json | articles.md> [--auto] [--breaking] [--dry-run] [--featured] [--show]
 *   php app/cli/import-articles.php --check      prints "on 2" (exit 0) or "off" (exit 3): Admin -> Settings
 *   php app/cli/import-articles.php --need land  prints how many more today (exit 0), or "full" (exit 3)
 *   php app/cli/import-articles.php --need breaking   the same for the day's Breaking news stories
 *
 * --breaking (with --auto; owner, 2026-12-03; scripts/autopost/run-breaking.sh, run by run-daily.sh at 07:00 Pacific): the bot's breaking
 * news list. At most BREAKING_PER_DAY new stories a day in all (any category), each ticked "Breaking news" (the
 * homepage's top section). They are counted apart: the 2 stories per category of the daily run stay as they are.
 * A breaking story the bot lists with no category goes to the Breaking news category (/breaking; owner 2026-12-04, B27).
 *
 * The list: the newsbot's out/site-articles.json (`python -m newsbot run --per-category 2`: headline, link,
 * publisher, time and the site categories, main first) or its older out/articles.md (category = list heading).
 * For each article: headline, published time, main picture and text from the publisher's page, saved through the
 * site's own code: story_save() (clean_html() keeps only the site's own HTML, so it looks like every other story),
 * media_store_source() for the picture (WebP + AVIF). Safe to run again: an article whose address (made from its
 * headline) is already on the site is skipped.
 *
 * --auto (the daily job, scripts/autopost/run-daily.sh): does nothing when "Automatic posting" is off in
 * Admin -> Settings, adds at most "Stories per category" new stories per main category, and saves a short report
 * of the run that the Settings page shows. One run at a time (a lock file in storage/). The bot lists spares
 * (about twice as many): a publisher that refuses this server (403) or whose text cannot be read is skipped and
 * the next article of that category is used. Nothing on the site is ever deleted; existing stories are only
 * given a missing picture or an extra category.
 *
 * Pages and pictures are fetched only from public internet addresses (never this server or its network), pinned to
 * the checked address, every redirect checked again (app/lib/remote.php). Runs only on the command line.
 * On the server run it as www-data (the database's owner): sudo -u www-data php8.5 backend/app/cli/import-articles.php
 * On the PC: scripts/import-articles.php runs this file against the local site in live/.
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
if (!function_exists('config')) {
    // On the server: the web folder next to backend/ is public_html/ (frontend/ in live/), for the pictures.
    if (getenv('GAP_PUBLIC_DIR') === false && !defined('PUBLIC_DIR')) {
        foreach (['public_html', 'frontend'] as $web) {
            if (is_dir(dirname(__DIR__, 3) . '/' . $web)) {
                putenv('GAP_PUBLIC_DIR=' . dirname(__DIR__, 3) . '/' . $web);
                break;
            }
        }
    }
    require dirname(__DIR__) . '/bootstrap.php';
}
require_once APP_DIR . '/lib/auth.php';
require_once APP_DIR . '/lib/content.php';
require_once APP_DIR . '/lib/remote.php';

const HEADING_MAP = [
    'land' => 'land', 'air' => 'air', 'space' => 'space', 'naval' => 'naval', 'global news' => 'global-news', 'business' => 'business',
    'africa' => 'middle-east-africa', 'middle east' => 'middle-east-africa', 'asia-pacific' => 'asia', 'asia' => 'asia', 'south asia' => 'asia',
    'europe' => 'europe', 'north america' => 'us', 'latin america' => 'global-news',
];
const LIST_TZ = 'Asia/Bangkok'; // the newsbot's articles.md writes its times in +07
const PAGE_MAX = 8 * 1048576;
const BREAKING_PER_DAY = 4; // Breaking news stories a day (owner, 2026-12-03)
// The posting day (owner, 2026-12-03: the run is at 07:00 Pacific): "N per category per day" counts by this date.
// A count saved before (Bangkok date, no 'tz') is from the old schedule and starts over.
const DAY_TZ = 'America/Los_Angeles';

$args = array_slice($argv, 1);
migrate();
if (in_array('--check', $args, true)) {
    if (setting('autopost_enabled', '1') !== '1') {
        echo "off\n";
        exit(3);
    }
    echo 'on ' . autopost_per_category() . "\n";
    exit(0);
}
$needAt = array_search('--need', $args, true);
if ($needAt !== false) {
    // The daily script asks this before searching a category: one that already has its stories today is skipped.
    $slug = (string) ($args[$needAt + 1] ?? '');
    $today = (new DateTimeImmutable('now', new DateTimeZone(DAY_TZ)))->format('Y-m-d');
    $day = json_decode(setting('autopost_day'), true);
    $isToday = is_array($day) && ($day['date'] ?? '') === $today && ($day['tz'] ?? '') === DAY_TZ;
    $have = $isToday ? (int) ($slug === 'breaking' ? ($day['breaking'] ?? 0) : ($day['counts'][$slug] ?? 0)) : 0;
    $left = ($slug === 'breaking' ? BREAKING_PER_DAY : autopost_per_category()) - $have;
    if ($left <= 0) {
        echo "full\n";
        exit(3);
    }
    echo $left . "\n";
    exit(0);
}
$dry = in_array('--dry-run', $args, true);
$auto = in_array('--auto', $args, true);
$featured = in_array('--featured', $args, true); // tick "Breaking news" on every article of the list
$breaking = $auto && in_array('--breaking', $args, true); // the day's Breaking news run: featured, BREAKING_PER_DAY in all
$featured = $featured || $breaking;
$listFile = (string) (array_values(array_filter($args, static fn (string $a): bool => !str_starts_with($a, '--')))[0] ?? '');
if ($listFile === '' || !is_file($listFile)) {
    fwrite(STDERR, "Usage: php app/cli/import-articles.php <site-articles.json | articles.md> [--auto] [--breaking] [--dry-run] [--featured] [--show]\n"
        . "       php app/cli/import-articles.php --check\n");
    exit(2);
}
if (!function_exists('imagecreatefromstring')) {
    fwrite(STDERR, "PHP GD is not loaded (pictures cannot be made).\n");
    exit(1);
}
if (!function_exists('curl_init')) {
    fwrite(STDERR, "PHP curl is not loaded (pages cannot be fetched).\n");
    exit(1);
}
if ($auto && setting('autopost_enabled', '1') !== '1') {
    echo "Automatic posting is off (Admin -> Settings). Nothing done.\n";
    exit(0);
}
$lock = fopen(STORAGE_DIR . '/autopost.lock', 'c');
if ($lock === false || !flock($lock, LOCK_EX | LOCK_NB)) {
    fwrite(STDERR, "Another import is running. Nothing done.\n");
    exit(1);
}

/**
 * A polite pause between requests to other sites (2026-12-01): a random 2-6 s, like a person opening one article
 * after another, so no publisher sees a burst. The first request of a run does not wait.
 */
function polite_pause(): void
{
    static $first = true;
    if (!$first) {
        usleep(random_int(2000, 6000) * 1000);
    }
    $first = false;
}

/** Stories per category for the daily job (Admin -> Settings), 1-10. */
function autopost_per_category(): int
{
    return max(1, min(10, (int) setting('autopost_per_category', '2')));
}

/**
 * GET a page or picture like a browser would, from public internet addresses only (each hop resolved, checked and
 * pinned, as remote_picture()). Returns [status, body, final url]; [0, '', url] when refused.
 * @return array{0: int, 1: string, 2: string}
 */
function fetch(string $url, bool $picture = false): array
{
    for ($hop = 0; $hop <= 6; $hop++) {
        $p = parse_url($url);
        $scheme = strtolower((string) ($p['scheme'] ?? ''));
        $host = (string) ($p['host'] ?? '');
        $port = (int) ($p['port'] ?? ($scheme === 'https' ? 443 : 80));
        if (!in_array($scheme, ['http', 'https'], true) || $host === '' || !in_array($port, [80, 443], true) || isset($p['user'])) {
            return [0, '', $url];
        }
        $ips = remote_public_ips($host);
        if ($ips === []) {
            return [0, '', $url];
        }
        $ip = str_contains($ips[0], ':') ? '[' . $ips[0] . ']' : $ips[0];
        $body = '';
        $ch = curl_init($url);
        $opts = [
            CURLOPT_RESOLVE => [trim($host, '[]') . ':' . $port . ':' . $ip],
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT => 45,
            CURLOPT_ENCODING => '',
            CURLOPT_USERAGENT => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0 Safari/537.36',
            // Pictures: JPEG, PNG or WebP only (the site's converter, PHP GD, cannot read AVIF).
            CURLOPT_HTTPHEADER => [$picture ? 'Accept: image/webp,image/jpeg,image/png,image/*;q=0.5' : 'Accept: text/html,application/xhtml+xml,*/*;q=0.8', 'Accept-Language: en-US,en;q=0.9'],
            CURLOPT_WRITEFUNCTION => static function ($c, string $chunk) use (&$body): int {
                $body .= $chunk;
                return strlen($body) > PAGE_MAX ? 0 : strlen($chunk);
            },
        ];
        if (PHP_OS_FAMILY === 'Windows' && defined('CURLSSLOPT_NATIVE_CA')) {
            $opts[CURLOPT_SSL_OPTIONS] = CURLSSLOPT_NATIVE_CA; // the local PC's PHP has no CA file of its own
        }
        curl_setopt_array($ch, $opts);
        curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $next = (string) curl_getinfo($ch, CURLINFO_REDIRECT_URL);
        curl_close($ch);
        if ($status >= 300 && $status < 400 && $next !== '') {
            $url = $next;
            continue;
        }
        return [$status, strlen($body) > PAGE_MAX ? '' : $body, $url];
    }
    return [0, '', $url];
}

/**
 * The words that say what a headline is about (lower case, no small words). "U.S." = "us".
 * @return array<string, true>
 */
function headline_words(string $title): array
{
    static $small = ['a', 'an', 'the', 'of', 'for', 'in', 'on', 'to', 'and', 'or', 'with', 'at', 'by', 'from', 'as', 'is', 'are',
        'its', 'it', 'new', 'us', 'after', 'over', 'into', 'up', 'out', 'says', 'say', 'said', 'will', 'be', 'has', 'have', 'than',
        'more', 'first', 'report', 'news', 'amid', 'about', 'how', 'why', 'what', 'who', 'not', 'no', 'this', 'that', 'his', 'her'];
    $t = str_replace(['u.s.', 'u.k.'], ['us', 'uk'], mb_strtolower($title));
    preg_match_all('~[\p{L}\p{N}]+(?:[-/][\p{L}\p{N}]+)*~u', $t, $m);
    $out = [];
    foreach ($m[0] as $w) {
        if (!in_array($w, $small, true) && mb_strlen($w) > 1) {
            $out[$w] = true;
        }
    }
    return $out;
}

/**
 * The same news event told by two sites (owner, 2026-12-01: "Sikorsky wins contract for 25 Coast Guard MH-60R/CG"
 * and "New MH-60R/CG Coast Guard helicopter unveiled" were both posted): at least 3 of the shorter headline's words,
 * and half of them, are in the other headline.
 */
function same_story(string $a, string $b): bool
{
    $x = headline_words($a);
    $y = headline_words($b);
    $shared = count(array_intersect_key($x, $y));
    $small = min(count($x), count($y));
    return $small > 0 && $shared >= 3 && $shared / $small >= 0.5;
}

/**
 * The text a story is compared by when the headlines alone do not tell (owner, 2026-12-04: "Russia Not Genuinely
 * Interested in Ending War in Ukraine: US Secretary of State Tells NATO Allies" and "Marco Rubio Tells NATO Allies
 * Russia Not Serious About Ukraine Peace Deal" would both have been posted): headline + summary + the start of the text.
 */
function story_text(string $title, string $excerpt, string $body): string
{
    return $title . '. ' . mb_substr(trim($excerpt . ' ' . plain($body)), 0, 400);
}

/**
 * The same news by its text: at least 40 % of the words of the shorter text in the other one, or 30 % and at least
 * 3 of the same names (people, places, groups). Only used for the stories of the same day's automatic runs: in the
 * 2026-12-04 test the same news scored 0.30-0.88 and different news at most 0.22, but over the site's last 200
 * stories different news of the same week (the same war, the same country) also reached 0.40.
 */
function same_story_text(string $a, string $b): bool
{
    static $small = ['the', 'and', 'for', 'with', 'from', 'are', 'its', 'new', 'after', 'over', 'into', 'out', 'says', 'say',
        'said', 'will', 'has', 'have', 'than', 'more', 'first', 'report', 'news', 'amid', 'about', 'how', 'why', 'what', 'who',
        'not', 'this', 'that', 'his', 'her', 'was', 'were', 'had', 'been', 'their', 'they', 'she', 'which', 'would', 'could',
        'also', 'but'];
    $words = static function (string $t) use ($small): array {
        preg_match_all('~[\p{L}\p{N}]+~u', str_replace(['U.S.', 'u.s.'], 'us', $t), $m);
        $out = [];
        foreach ($m[0] as $w) {
            $w = mb_strtolower($w);
            if (mb_strlen($w) > 2 && !in_array($w, $small, true)) {
                $out[$w] = true;
            }
        }
        return $out;
    };
    $names = static function (string $t): array {
        // Capitalised words that do not start a sentence or the text: people, places, groups.
        preg_match_all('~(?<![.!?:]\s)(?<!^)\b\p{Lu}\p{L}{2,}~u', $t, $m);
        return array_fill_keys(array_map('mb_strtolower', $m[0]), true);
    };
    $x = $words($a);
    $y = $words($b);
    $small2 = min(count($x), count($y));
    if ($small2 === 0) {
        return false;
    }
    $share = count(array_intersect_key($x, $y)) / $small2;
    return $share >= 0.40 || ($share >= 0.30 && count(array_intersect_key($names($a), $names($b))) >= 3);
}

/**
 * Download the main picture and store it with the site's own code (WebP + AVIF). Returns the media id, 0 when it
 * could not be loaded, or -1 when it is the same picture as a story posted in the last days ($seen: fingerprints).
 * @param array<string, string> $seen picture fingerprint (sha1) => date
 */
function store_picture(string $url, string $title, string $source, array &$problems, ?array &$seen = null): int
{
    polite_pause();
    [$st, $bytes] = fetch(html_entity_decode($url), true);
    if ($st !== 200 || !in_array(image_kind($bytes), ['jpeg', 'png', 'gif', 'webp'], true)) {
        $problems[] = "picture not loaded (HTTP $st, " . (image_kind($bytes) ?: 'not a picture') . "): $url";
        return 0;
    }
    $print = sha1($bytes);
    if ($seen !== null) {
        if (isset($seen[$print])) {
            return -1;
        }
        $seen[$print] = gmdate('Y-m-d');
    }
    $tmp = tempnam(sys_get_temp_dir(), 'gapimg');
    file_put_contents($tmp, $bytes);
    try {
        $id = (int) media_store_source($tmp, 'story', basename((string) parse_url($url, PHP_URL_PATH)) ?: 'picture', mb_substr($title, 0, 300))['id'];
        q('UPDATE media SET credit = ? WHERE id = ?', [mb_substr($source, 0, 200), $id]);
        return $id;
    } catch (Throwable $e) {
        $problems[] = "picture not stored ({$e->getMessage()}): $url";
        return 0;
    } finally {
        @unlink($tmp);
    }
}

function plain(string $s): string
{
    return trim((string) preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($s), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
}

/** Article objects in the page's JSON-LD (also inside @graph). @return list<array<string, mixed>> */
function jsonld_articles(DOMXPath $xp): array
{
    $out = [];
    foreach ($xp->query('//script[@type="application/ld+json"]') ?: [] as $s) {
        $data = json_decode(trim($s->textContent), true);
        $stack = is_array($data) ? [$data] : [];
        while ($stack !== []) {
            $d = array_pop($stack);
            if (!is_array($d)) {
                continue;
            }
            if (array_is_list($d)) {
                array_push($stack, ...$d);
                continue;
            }
            if (isset($d['@graph'])) {
                $stack[] = $d['@graph'];
            }
            $type = implode(' ', (array) ($d['@type'] ?? []));
            if (preg_match('/Article|BlogPosting|Report/i', $type) === 1) {
                $out[] = $d;
            }
        }
    }
    return $out;
}

function meta(DOMXPath $xp, string $key): string
{
    foreach (["//meta[@property='$key']", "//meta[@name='$key']", "//meta[@itemprop='$key']"] as $q) {
        $n = ($xp->query($q) ?: null)?->item(0);
        if ($n instanceof DOMElement && trim($n->getAttribute('content')) !== '') {
            return trim($n->getAttribute('content'));
        }
    }
    return '';
}

/** The story's paragraphs from the page: the container with the most paragraph text. @return list<string> HTML blocks */
function body_blocks(DOMXPath $xp): array
{
    $junk = '/^(advertisement|sponsored|subscribe|sign up|read more|read also|also read|related|follow us|follow our|share this|click here|newsletter|copyright|©|all rights reserved|watch:|listen to|this story|support |we use cookies|photo:|image:|published:|track latest news|make .{2,40} a preferred source|unlock exclusive|explore leadership|popular$|trending$|most read|essential context|this article was translated)/i';
    $skip = 'ancestor::nav or ancestor::aside or ancestor::footer or ancestor::header or ancestor::form or ancestor::figure or ancestor::figcaption'
        . ' or ancestor::*[contains(@class,"related") or contains(@class,"newsletter") or contains(@class,"share") or contains(@class,"comment") or contains(@class,"promo") or contains(@class,"caption") or contains(@class,"author-bio")]';
    $candidates = iterator_to_array($xp->query('//article | //*[@itemprop="articleBody"] | //main | //*[contains(@class,"article-body") or contains(@class,"entry-content") or contains(@class,"story-body") or contains(@class,"post-content") or contains(@class,"article__body") or contains(@class,"content-body") or contains(@class,"single_content") or contains(@class,"single-content") or contains(@class,"article-content") or contains(@class,"story-content") or contains(@class,"article__content") or contains(@class,"post-body") or contains(@class,"news-content") or contains(@class,"td-post-content")]') ?: []);
    $candidates[] = ($xp->query('//body') ?: null)?->item(0);
    $scored = [];
    foreach ($candidates as $c) {
        if (!$c instanceof DOMElement) {
            continue;
        }
        $len = 0;
        foreach ($xp->query(".//p[not($skip)]", $c) ?: [] as $p) {
            $t = plain($p->textContent);
            if (mb_strlen($t) >= 60) {
                $len += mb_strlen($t);
            }
        }
        $scored[] = [$c, $len, $c->getElementsByTagName('*')->length];
    }
    // The whole <body> only when no story container holds real text (it also holds the sidebars' other stories).
    $inner = array_values(array_filter($scored, static fn (array $s): bool => strtolower($s[0]->nodeName) !== 'body'));
    if (max(array_column($inner, 1) ?: [0]) >= 800) {
        $scored = $inner;
    }
    $max = max(array_column($scored, 1) ?: [0]);
    if ($max === 0) {
        return [];
    }
    // The smallest container that still holds almost all of the story's text (not the whole page with its extras).
    $best = null;
    foreach ($scored as [$c, $len, $size]) {
        if ($len >= $max * 0.9 && ($best === null || $size < $best[1])) {
            $best = [$c, $size];
        }
    }
    $best = $best[0];
    $blocks = [];
    $seen = [];
    foreach ($xp->query(".//p[not($skip)] | .//h2[not($skip)] | .//h3[not($skip)] | .//li[not($skip) and ancestor::ul and not(.//a[string-length(normalize-space(.)) = string-length(normalize-space(..))])]", $best) ?: [] as $n) {
        $t = plain($n->textContent);
        $tag = strtolower($n->nodeName);
        if ($t === '' || isset($seen[$t]) || preg_match($junk, $t) === 1) {
            continue;
        }
        if ($tag === 'p' && mb_strlen($t) < 40) {
            continue;
        }
        if ($tag === 'li' && mb_strlen($t) < 30) {
            continue;
        }
        $seen[$t] = true;
        $blocks[] = match ($tag) {
            'h2', 'h3' => mb_strlen($t) <= 120 ? "<h2>" . e($t) . '</h2>' : '<p>' . e($t) . '</p>',
            'li' => '<ul><li>' . e($t) . '</li></ul>',
            default => '<p>' . e($t) . '</p>',
        };
    }
    // Headings before the first paragraph or after the last one ("Popular", "More stories") are page furniture.
    while ($blocks !== [] && str_starts_with((string) end($blocks), '<h2>')) {
        array_pop($blocks);
    }
    while ($blocks !== [] && str_starts_with($blocks[0], '<h2>')) {
        array_shift($blocks);
    }
    return $blocks;
}

function to_utc(string $when, string $fallbackTz = 'UTC'): ?string
{
    if (trim($when) === '') {
        return null;
    }
    try {
        return (new DateTimeImmutable($when, new DateTimeZone($fallbackTz)))->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
    } catch (Throwable) {
        return null;
    }
}

function first_string(mixed $v): string
{
    if (is_string($v)) {
        return $v;
    }
    if (is_array($v)) {
        if (isset($v['url']) && is_string($v['url'])) {
            return $v['url'];
        }
        if (isset($v['name']) && is_string($v['name'])) {
            return $v['name'];
        }
        foreach ($v as $x) {
            $s = first_string($x);
            if ($s !== '') {
                return $s;
            }
        }
    }
    return '';
}

// ---- 1. Read the list: the newsbot's JSON (categories given, main first) or its Markdown (category = heading)
$items = [];
if (str_ends_with(strtolower($listFile), '.json')) {
    $data = json_decode((string) file_get_contents($listFile), true);
    foreach ((is_array($data) ? (array) ($data['articles'] ?? []) : []) as $a) {
        $url = is_array($a) ? (string) ($a['url'] ?? '') : '';
        if (preg_match('~^https?://~', $url) !== 1 || isset($items[$url])) {
            continue;
        }
        $slugs = array_values(array_unique(array_filter(array_map('strval', (array) ($a['categories'] ?? [])))));
        $items[$url] = [
            'title' => plain((string) ($a['title'] ?? '')), 'url' => $url,
            'source' => plain((string) ($a['source'] ?? '')) ?: (string) parse_url($url, PHP_URL_HOST),
            'date' => (string) ($a['published'] ?? ''), 'cat' => $slugs[0] ?? ($breaking ? 'breaking' : 'global-news'), 'extra' => array_slice($slugs, 1),
        ];
    }
} else {
    $heading = $sub = '';
    foreach (file($listFile, FILE_IGNORE_NEW_LINES) ?: [] as $line) {
        if (preg_match('/^## (.+?)\s*\(\d+\)\s*$/u', $line, $m) === 1) {
            $heading = strtolower(trim($m[1]));
            $sub = '';
        } elseif (preg_match('/^### (.+?)(?:\s*\(\d+\))?\s*$/u', $line, $m) === 1) {
            $sub = strtolower(trim($m[1]));
        } elseif (preg_match('/^- \[(.+)\]\((https?:\/\/[^)\s]+)\) — (.+) · (\d{4}-\d{2}-\d{2} \d{2}:\d{2})\s*$/u', $line, $m) === 1) {
            $key = $heading === 'regions' ? $sub : $heading;
            $cat = HEADING_MAP[$key] ?? '';
            // One story per link: the first heading it is listed under is its main category (the topics come before
            // REGIONS), every other heading an extra category, so it shows in each of those sections too.
            if (isset($items[$m[2]])) {
                if ($cat !== '' && $cat !== $items[$m[2]]['cat'] && !in_array($cat, $items[$m[2]]['extra'], true)) {
                    $items[$m[2]]['extra'][] = $cat;
                }
                continue;
            }
            $items[$m[2]] = ['title' => trim($m[1]), 'url' => $m[2], 'source' => trim($m[3]), 'date' => $m[4], 'cat' => $cat, 'extra' => []];
        }
    }
}
$items = array_values($items);
$cats = [];
foreach (q_all('SELECT id, slug FROM categories') as $c) {
    $cats[(string) $c['slug']] = (int) $c['id'];
}
$quota = $auto ? autopost_per_category() : 0; // 0 = no limit (a list run by hand)
// Today's count per category (owner, 2026-12-01: Naval got 3 in one day from two runs): the limit is per day.
$today = (new DateTimeImmutable('now', new DateTimeZone(DAY_TZ)))->format('Y-m-d');
$day = json_decode(setting('autopost_day'), true);
$day = is_array($day) && ($day['date'] ?? '') === $today && ($day['tz'] ?? '') === DAY_TZ ? $day
    : ['date' => $today, 'tz' => DAY_TZ, 'counts' => [], 'added' => 0, 'stories' => [], 'problems' => [], 'problem_count' => 0, 'skipped' => 0];
$breakingDone = (int) ($day['breaking'] ?? 0); // Breaking news stories posted today (counted apart from the categories)
// Pictures of the last 7 days' automatic stories (the same photo = the same story from another site).
$pictures = json_decode(setting('autopost_pictures'), true);
$pictures = array_filter(is_array($pictures) ? $pictures : [], static fn ($d): bool => is_string($d) && $d >= gmdate('Y-m-d', time() - 7 * 86400));
// Headlines of the last 5 days on the site: a new story about the same event is not posted again.
$recentTitles = array_map(static fn (array $r): string => (string) $r['title'],
    q_all('SELECT title FROM posts WHERE published_at >= ? ORDER BY published_at DESC', [gmdate('Y-m-d H:i:s', time() - 5 * 86400)]));
// Today's automatic stories (breaking news and every category's run) by their text: the same news from another site
// with other words in its headline is not posted twice on the same day (2026-12-04).
$todayIds = array_values(array_filter(array_map(static fn ($s): int => (int) (is_array($s) ? ($s['id'] ?? 0) : 0), (array) $day['stories'])));
$todayTexts = $todayIds === [] ? [] : array_map(static fn (array $r): array => [(string) $r['title'], story_text((string) $r['title'], (string) $r['excerpt'], (string) $r['body'])],
    q_all('SELECT title, excerpt, body FROM posts WHERE id IN (' . implode(',', array_fill(0, count($todayIds), '?')) . ')', $todayIds));
echo gmdate('Y-m-d H:i') . ' UTC: ' . count($items) . ' articles in the list'
    . ($breaking ? ', breaking news: ' . max(0, BREAKING_PER_DAY - $breakingDone) . ' more today' : ($quota > 0 ? ", at most $quota new per category" : '')) . ".\n"
    . ($dry ? "DRY RUN: nothing is saved.\n" : '') . "\n";

// ---- 2. Each article
$made = $skipped = 0;
$problems = $ready = $added = $perCat = [];
foreach ($items as $it) {
    if (!isset($cats[$it['cat']])) {
        $problems[] = "no category for '{$it['title']}' ({$it['cat']})";
        continue;
    }
    if ($breaking ? count($ready) >= BREAKING_PER_DAY * 3 : $quota > 0 && ($perCat[$it['cat']] ?? 0) >= $quota * 2) {
        continue; // enough candidates for this category (its stories + a spare each), or for today's Breaking news
    }
    polite_pause();
    [$st, $html, $final] = fetch($it['url']);
    $doc = new DOMDocument();
    if ($st !== 200 || $html === '' || !@$doc->loadHTML('<?xml encoding="utf-8"?>' . $html, LIBXML_NOERROR | LIBXML_NOWARNING)) {
        $problems[] = "page not loaded (HTTP $st): {$it['url']}";
        continue;
    }
    $xp = new DOMXPath($doc);
    $ld = jsonld_articles($xp)[0] ?? [];
    // The list's headline, unless it is missing or a whole sentence (over 150 characters): then the page's own.
    $pageTitle = plain((string) ($ld['headline'] ?? '')) ?: plain(meta($xp, 'og:title'));
    $title = (mb_strlen($it['title']) > 150 || mb_strlen($it['title']) < 10) && mb_strlen($pageTitle) >= 20 ? $pageTitle : $it['title'];
    $title = mb_substr($title, 0, 300);
    $slug = substr(slugify($title), 0, 100) ?: 'story';
    $extraIds = array_values(array_unique(array_map(static fn (string $c): int => $cats[$c] ?? 0, $it['extra'])));
    $extraIds = array_values(array_filter($extraIds, static fn (int $id): bool => $id > 0 && $id !== $cats[$it['cat']]));
    $have = q_one('SELECT id, media_id, category_id FROM posts WHERE slug = ? OR title = ?', [$slug, $title]);
    if ($have !== null) {
        // Already here: nothing of it changes, except a main picture that a run before could not load, and the
        // list's other categories, which it now also shows under (extra categories it does not have yet).
        $note = '';
        foreach ($extraIds as $cid) {
            if ($cid !== (int) $have['category_id'] && q_one('SELECT post_id FROM post_categories WHERE post_id = ? AND category_id = ?', [(int) $have['id'], $cid]) === null) {
                if (!$dry) {
                    q('INSERT INTO post_categories (post_id, category_id) VALUES (?, ?)', [(int) $have['id'], $cid]);
                }
                $note .= ', + ' . array_search($cid, $cats, true);
            }
        }
        if ($have['media_id'] === null && !$dry) {
            $img = meta($xp, 'og:image') ?: meta($xp, 'twitter:image');
            $mid = $img === '' ? 0 : store_picture($img, $title, $it['source'], $problems);
            if ($mid > 0) {
                q('UPDATE posts SET media_id = ?, featured_credit = ? WHERE id = ?', [$mid, mb_substr($it['source'], 0, 200), (int) $have['id']]);
                $note = ', picture added';
            }
        }
        if ($featured && !$dry) {
            q('UPDATE posts SET featured = 1 WHERE id = ?', [(int) $have['id']]);
            $note .= ', featured';
        }
        echo "  skip (already here as #{$have['id']}$note): $title\n";
        $skipped++;
        continue;
    }
    $listTime = to_utc($it['date'], LIST_TZ);
    $published = to_utc(first_string($ld['datePublished'] ?? '') ?: meta($xp, 'article:published_time') ?: meta($xp, 'datePublished'))
        ?? $listTime;
    $modified = to_utc(first_string($ld['dateModified'] ?? '') ?: meta($xp, 'article:modified_time')) ?? $published;
    // A page time in the future, or days away from the list's time (a site-wide date, not the story's), is not used.
    if ($published === null || $published > now_utc() || ($listTime !== null && abs(strtotime($published) - strtotime($listTime)) > 3 * 86400)) {
        $published = $listTime ?? now_utc();
        $modified = $published;
    }
    if ($modified === null || $modified < $published || $modified > now_utc()) {
        $modified = $published;
    }
    // og:image first: the JSON-LD "image" is often only a reference (#primaryimage) or the page itself.
    $image = meta($xp, 'og:image') ?: meta($xp, 'twitter:image') ?: first_string($ld['image'] ?? '');
    if ($image !== '' && !preg_match('~^https?://~', $image)) {
        $image = (string) preg_replace('~(?<!:)/+~', '/', rtrim((string) preg_replace('~^(https?://[^/]+).*$~', '$1', $final), '/') . '/' . ltrim($image, '/'));
    }
    $author = plain(first_string($ld['author'] ?? '')) ?: plain(meta($xp, 'author'));
    if (preg_match('~^(https?://|/)~', $author) === 1 || mb_strlen($author) > 80 || strcasecmp(str_replace(' ', '', $author), str_replace(' ', '', $it['source'])) === 0) {
        $author = '';
    }
    $excerpt = plain(meta($xp, 'og:description')) ?: plain((string) ($ld['description'] ?? ''));
    $blocks = [];
    $ldBody = trim((string) ($ld['articleBody'] ?? ''));
    if (mb_strlen($ldBody) > 400) {
        foreach (preg_split('/\n\s*\n|\r\n\s*\r\n|(?<=[.!?”"])\s{2,}/u', $ldBody) ?: [] as $para) {
            $t = plain($para);
            if ($t !== '') {
                $blocks[] = '<p>' . e($t) . '</p>';
            }
        }
        if (count($blocks) < 3) { // one long block: the page's own paragraphs are better
            $page = body_blocks($xp);
            $blocks = count($page) >= 3 ? $page : $blocks;
        }
    } else {
        $blocks = body_blocks($xp);
    }
    // Never the headline again.
    $blocks = array_values(array_filter($blocks, static fn (string $b): bool => plain($b) !== $title && plain($b) !== $it['title']));
    $ready[] = compact('it', 'title', 'slug', 'published', 'modified', 'image', 'author', 'excerpt', 'blocks', 'extraIds');
    $perCat[$it['cat']] = ($perCat[$it['cat']] ?? 0) + 1;
}
$done = $auto ? array_map('intval', (array) ($day['counts'] ?? [])) : []; // new stories per main category today

// ---- 3. A paragraph that two different articles of this list both have is a site's sidebar or box, not the story.
$seenIn = [];
foreach ($ready as $n => $r) {
    foreach (array_unique(array_map('plain', $r['blocks'])) as $t) {
        $seenIn[$t][$n] = true;
    }
}
foreach ($ready as $r) {
    ['it' => $it, 'title' => $title, 'slug' => $slug, 'published' => $published, 'modified' => $modified, 'image' => $image,
        'author' => $author, 'excerpt' => $excerpt, 'blocks' => $blocks, 'extraIds' => $extraIds] = $r;
    $blocks = array_values(array_filter($blocks, static fn (string $b): bool => count($seenIn[plain($b)] ?? []) < 2));
    if ($breaking ? $breakingDone >= BREAKING_PER_DAY : $quota > 0 && ($done[$it['cat']] ?? 0) >= $quota) {
        continue; // a spare this category (or today's Breaking news) does not need
    }
    $chars = mb_strlen(plain(implode(' ', $blocks)));
    if ($chars < 300) {
        $problems[] = "text not found (only $chars characters): {$it['url']}";
        continue;
    }
    $twin = '';
    foreach ($recentTitles as $rt) {
        if (same_story($title, $rt)) {
            $twin = $rt;
            break;
        }
    }
    $text = story_text($title, $excerpt, implode(' ', $blocks));
    if ($twin === '') {
        foreach ($todayTexts as [$tt, $ttText]) {
            if (same_story_text($text, $ttText)) {
                $twin = $tt;
                break;
            }
        }
    }
    if ($twin !== '') {
        echo "  skip (same news as \"" . mb_substr($twin, 0, 70) . "\"): $title\n";
        $skipped++;
        continue;
    }
    $source = $it['source'];
    $blocks[] = '<p>Originally published by ' . e($source) . ': <a href="' . e($it['url']) . '">' . e($title) . '</a></p>';
    if ($dry) {
        echo "  would add [{$it['cat']}] $title\n      $published · " . ($author ?: '-') . " · $chars chars · " . (count($blocks) - 1) . ' blocks · picture: ' . ($image !== '' ? 'yes' : 'NO') . "\n";
        if (in_array('--show', $args, true)) {
            $cut = static fn (string $b): string => mb_substr(plain($b), 0, 110);
            echo '      FIRST: ' . $cut($blocks[0]) . "\n      LAST:  " . $cut($blocks[max(0, count($blocks) - 2)]) . "\n";
        }
        $made++;
        if ($breaking) {
            $breakingDone++;
        } else {
            $done[$it['cat']] = ($done[$it['cat']] ?? 0) + 1;
        }
        $recentTitles[] = $title;
        $todayTexts[] = [$title, $text];
        continue;
    }

    $mediaId = $image === '' ? 0 : store_picture($image, $title, $source, $problems, $pictures);
    if ($mediaId === -1) {
        echo "  skip (same picture as a recent story): $title\n";
        $skipped++;
        continue;
    }
    $authorId = 0;
    if ($author !== '') {
        $a = q_one('SELECT id FROM authors WHERE LOWER(name) = LOWER(?)', [$author]);
        $authorId = $a !== null ? (int) $a['id'] : (int) (author_save(['name' => $author])['id'] ?? 0);
    }
    try {
        $saved = story_save([
            'title' => $title, 'slug' => $slug, 'excerpt' => mb_substr($excerpt, 0, 1000), 'body' => implode("\n", $blocks),
            'credits' => 'Source: ' . $source, 'category_id' => $cats[$it['cat']], 'extra_category_ids' => $extraIds, 'author_id' => $authorId, 'media_id' => $mediaId,
            'featured_credit' => $mediaId > 0 ? $source : '', 'status' => 'published', 'featured' => $featured,
            'published_local' => utc_to_local_input($published),
        ], 0);
    } catch (Throwable $e) {
        $problems[] = "NOT SAVED: $title: " . $e->getMessage();
        continue;
    }
    // source_url (task B26): the original article, for Settings -> "Stories from other publishers in Google".
    q('UPDATE posts SET published_at = ?, created_at = ?, updated_at = ?, source_url = ? WHERE id = ?', [$published, $published, max($published, (string) $modified), $it['url'], $saved['id']]);
    echo "  added #{$saved['id']} [{$it['cat']}] $title ($published" . ($mediaId > 0 ? ', picture' : ', NO picture') . ", $chars chars)\n";
    $added[] = ['id' => (int) $saved['id'], 'title' => $title, 'category' => $it['cat']];
    $made++;
    if ($breaking) {
        $breakingDone++; // counted apart: the category's own 2 a day stay free
    } else {
        $done[$it['cat']] = ($done[$it['cat']] ?? 0) + 1;
    }
    $recentTitles[] = $title;
    $todayTexts[] = [$title, $text];
}
if (!$dry) {
    cache_clear();
}
echo "\n" . ($dry ? 'Would add' : 'Added') . ": $made. Already here: $skipped. Problems: " . count($problems) . "\n";
if ($problems !== []) {
    echo '  ' . implode("\n  ", $problems) . "\n";
}
if ($auto && !$dry) {
    // The report Admin -> Settings shows under "Automatic posting".
    $day['counts'] = $done;
    $day['breaking'] = $breakingDone;
    $day['added'] = (int) $day['added'] + $made;
    $day['skipped'] = (int) $day['skipped'] + $skipped;
    $day['stories'] = array_slice(array_merge((array) $day['stories'], $added), -60);
    $day['problems'] = array_slice(array_merge((array) $day['problems'], $problems), -10);
    $day['problem_count'] = (int) $day['problem_count'] + count($problems);
    setting_save('autopost_day', (string) json_encode($day, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    setting_save('autopost_pictures', (string) json_encode($pictures));
    setting_save('autopost_last', (string) json_encode([
        'at' => now_utc(), 'listed' => count($items), 'added' => $day['added'], 'skipped' => $day['skipped'],
        'stories' => array_slice($day['stories'], 0, 60), 'problems' => $day['problems'], 'problem_count' => $day['problem_count'],
    ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    audit('autopost.run', "added $made, already here $skipped, problems " . count($problems));
}
flock($lock, LOCK_UN);
