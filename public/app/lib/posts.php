<?php
declare(strict_types=1);

/**
 * Story query engine (task B9). Only public stories: status 'published' AND published_at <= now (UTC),
 * so scheduled stories appear at their exact time.
 *
 * Options:
 *   categories          category slugs to include (their child categories too)
 *   exclude_categories  category slugs to leave out (children too)
 *   tags                tag slugs (any of them)
 *   author              author id (the author page, task B26)
 *   order_by            date | updated | title | id | views | random
 *   dir                 desc | asc
 *   count, skip         how many, and how many to skip first (works with page numbers)
 *   page                1, 2, ... (page × count is added to skip)
 *   sticky_first        sticky stories before the rest
 *   featured_only       only stories an admin ticked as Featured (the homepage's top section)
 *   exclude_ids         story ids already shown (avoid duplicates)
 *
 * @param array<string, mixed> $o
 * @return list<array<string, mixed>>
 */
function posts_query(array $o): array
{
    [$where, $params] = posts_where($o);
    $dir = strtolower((string) ($o['dir'] ?? 'desc')) === 'asc' ? 'ASC' : 'DESC';
    $order = match ((string) ($o['order_by'] ?? 'date')) {
        'updated' => "p.updated_at $dir",
        'title' => "p.title $dir",
        'id' => "p.id $dir",
        'views' => "p.views $dir, p.published_at DESC",
        'random' => db_driver() === 'mysql' ? 'RAND()' : 'RANDOM()',
        default => "p.published_at $dir",
    };
    if (!empty($o['sticky_first'])) {
        $order = 'p.sticky DESC, ' . $order;
    }
    $count = max(1, min(100, (int) ($o['count'] ?? 10)));
    $page = max(1, (int) ($o['page'] ?? 1));
    $skip = max(0, (int) ($o['skip'] ?? 0)) + ($page - 1) * $count;
    $sql = posts_select() . ' WHERE ' . $where . ' ORDER BY ' . $order . ', p.id DESC LIMIT ' . $count . ' OFFSET ' . $skip;
    return q_all($sql, $params);
}

/** @param array<string, mixed> $o */
function posts_count(array $o): int
{
    [$where, $params] = posts_where($o);
    return (int) (q_one('SELECT COUNT(*) AS n FROM posts p WHERE ' . $where, $params)['n'] ?? 0);
}

function posts_select(): string
{
    // The author comes from the authors table (B19); author_name is the fallback for stories without one.
    // The main photo's caption and credit are the story's own, else the picture's.
    return "SELECT p.id, p.title, p.slug, p.excerpt, p.summary, p.body, p.credits, COALESCE(a.name, p.author_name) AS author_name,
                   a.slug AS author_slug, p.source_url, p.author_id, p.sticky, p.featured, p.live_label, p.views, p.published_at, p.updated_at,
                   c.slug AS cat_slug, c.name AS cat_name, pc.slug AS cat_parent, pc.name AS cat_parent_name,
                   m.path AS m_path, m.widths AS m_widths, m.has_avif AS m_has_avif, m.width AS m_width, m.height AS m_height, m.alt AS m_alt,
                   CASE WHEN COALESCE(p.featured_caption, '') <> '' THEN p.featured_caption ELSE m.caption END AS m_caption,
                   CASE WHEN p.featured_credit <> '' THEN p.featured_credit ELSE m.credit END AS m_credit
              FROM posts p
              JOIN categories c ON c.id = p.category_id
              LEFT JOIN categories pc ON pc.id = c.parent_id
              LEFT JOIN authors a ON a.id = p.author_id
              LEFT JOIN media m ON m.id = p.media_id";
}

/**
 * @param array<string, mixed> $o
 * @return array{0: string, 1: list<mixed>}
 */
function posts_where(array $o): array
{
    $where = ["p.status = 'published'", 'p.published_at <= ?'];
    $params = [now_utc()];
    foreach (['categories' => 'IN', 'exclude_categories' => 'NOT IN'] as $key => $op) {
        $slugs = array_values(array_filter((array) ($o[$key] ?? []), 'is_string'));
        if ($slugs === []) {
            continue;
        }
        $ids = category_ids_with_children($slugs);
        if ($ids === []) {
            $where[] = $op === 'IN' ? '1 = 0' : '1 = 1';
            continue;
        }
        [$sql, $more] = category_match_sql($ids, $op === 'IN');
        $where[] = $sql;
        array_push($params, ...$more);
    }
    $tags = array_values(array_filter((array) ($o['tags'] ?? []), 'is_string'));
    if ($tags !== []) {
        $where[] = 'p.id IN (SELECT pt.post_id FROM post_tags pt JOIN tags t ON t.id = pt.tag_id WHERE t.slug IN ('
            . implode(',', array_fill(0, count($tags), '?')) . '))';
        array_push($params, ...$tags);
    }
    if ((int) ($o['author'] ?? 0) > 0) {
        $where[] = 'p.author_id = ?';
        $params[] = (int) $o['author'];
    }
    if (!empty($o['featured_only'])) {
        $where[] = 'p.featured = 1';
    }
    $exclude = array_values(array_filter(array_map('intval', (array) ($o['exclude_ids'] ?? []))));
    if ($exclude !== []) {
        $where[] = 'p.id NOT IN (' . implode(',', $exclude) . ')';
    }
    return [implode(' AND ', $where), $params];
}

/**
 * SQL for "story p is in one of these categories": its main category (posts.category_id) or one of its extra
 * categories (post_categories). $in = false gives the opposite: in none of them, main or extra.
 * @param list<int> $ids
 * @return array{0: string, 1: list<int>}
 */
function category_match_sql(array $ids, bool $in = true): array
{
    $ph = implode(',', array_fill(0, count($ids), '?'));
    $sql = $in
        ? "(p.category_id IN ($ph) OR p.id IN (SELECT pcx.post_id FROM post_categories pcx WHERE pcx.category_id IN ($ph)))"
        : "(p.category_id NOT IN ($ph) AND p.id NOT IN (SELECT pcx.post_id FROM post_categories pcx WHERE pcx.category_id IN ($ph)))";
    return [$sql, [...$ids, ...$ids]];
}

/**
 * Stories per category, main and extra categories both counted (a story counts once per category).
 * $where filters the stories (alias p), e.g. "p.status <> 'trash'".
 * @param list<mixed> $params
 * @return array<int, int> category id => stories
 */
function category_story_counts(string $where, array $params = []): array
{
    $counts = [];
    $rows = q_all("SELECT x.category_id, COUNT(*) AS n FROM (
                       SELECT p.id AS post_id, p.category_id FROM posts p WHERE $where
                       UNION
                       SELECT p.id AS post_id, pc.category_id FROM post_categories pc JOIN posts p ON p.id = pc.post_id WHERE $where
                   ) x GROUP BY x.category_id", [...$params, ...$params]);
    foreach ($rows as $r) {
        $counts[(int) $r['category_id']] = (int) $r['n'];
    }
    return $counts;
}

/**
 * The extra categories of a story (not its main one), in menu order.
 * @return list<array{id: int, name: string, slug: string}>
 */
function post_extra_categories(int $postId): array
{
    return array_map(static fn (array $c): array => ['id' => (int) $c['id'], 'name' => (string) $c['name'], 'slug' => (string) $c['slug']],
        q_all('SELECT c.id, c.name, c.slug FROM post_categories pc JOIN categories c ON c.id = pc.category_id
                WHERE pc.post_id = ? ORDER BY c.position, c.id', [$postId]));
}

/**
 * Category ids for these slugs, with all their child categories (any depth).
 * @param list<string> $slugs
 * @return list<int>
 */
function category_ids_with_children(array $slugs): array
{
    static $all = null;
    if ($all === null) {
        $all = q_all('SELECT id, parent_id, slug FROM categories');
    }
    $ids = [];
    foreach ($all as $c) {
        if (in_array($c['slug'], $slugs, true)) {
            $ids[] = (int) $c['id'];
        }
    }
    for ($added = true; $added;) {
        $added = false;
        foreach ($all as $c) {
            if ($c['parent_id'] !== null && in_array((int) $c['parent_id'], $ids, true) && !in_array((int) $c['id'], $ids, true)) {
                $ids[] = (int) $c['id'];
                $added = true;
            }
        }
    }
    return $ids;
}

/**
 * Every category for the reader side (the search filter): parents before their children, with a depth so
 * the list can be indented. No recursive SQL, so it runs the same on MySQL and SQLite.
 * @return list<array{id: int, name: string, slug: string, depth: int}>
 */
function public_category_tree(): array
{
    static $tree = null;
    if ($tree !== null) {
        return $tree;
    }
    $rows = q_all('SELECT id, name, slug, parent_id FROM categories ORDER BY name');
    $by = [];
    foreach ($rows as $row) {
        $by[(int) ($row['parent_id'] ?? 0)][] = $row;
    }
    $out = [];
    $walk = function (int $parent, int $depth) use (&$walk, &$out, $by): void {
        foreach ($depth > 8 ? [] : ($by[$parent] ?? []) as $row) {
            $out[] = ['id' => (int) $row['id'], 'name' => (string) $row['name'], 'slug' => (string) $row['slug'], 'depth' => $depth];
            $walk((int) $row['id'], $depth + 1);
        }
    };
    $walk(0, 0);
    $tree = $out;
    return $tree;
}

/** @param array<string, mixed> $p */
function post_url(array $p): string
{
    return site_link('article', ['category' => (string) $p['cat_slug'], 'slug' => (string) $p['slug']]);
}

/** @param array<string, mixed> $p */
function category_url_of(array $p): string
{
    return site_link('category', ['slug' => (string) $p['cat_slug'], 'parent' => (string) ($p['cat_parent'] ?? '')]);
}

/** @return array<string, mixed>|null a public story by slug */
function post_by_slug(string $slug): ?array
{
    return q_one(posts_select() . " WHERE p.slug = ? AND p.status = 'published' AND p.published_at <= ?", [$slug, now_utc()]);
}

/**
 * Extra gallery photos of a story, in order, each with its caption and credit.
 * @return list<array<string, mixed>>
 */
function post_gallery(int $postId): array
{
    return q_all('SELECT m.path, m.widths, m.has_avif, m.width, m.height, m.alt, g.caption, g.credit
                    FROM post_gallery g JOIN media m ON m.id = g.media_id WHERE g.post_id = ? ORDER BY g.position, g.id', [$postId]);
}

/**
 * A request from a search engine, a link preview or another program, not a reader: never counted as a view, so the
 * Trending row and "Most read" follow people (task F28). The browsers' own words (Chrome, Firefox, Safari) are kept,
 * headless ones too (the test runs read pages that way).
 */
function is_bot_request(): bool
{
    $ua = (string) ($_SERVER['HTTP_USER_AGENT'] ?? '');
    return $ua === '' || preg_match('~bot\b|bot/|crawl|spider|slurp|facebookexternalhit|embedly|preview|feedfetcher|python-|curl/|wget/|httpclient|okhttp|go-http|java/|libwww|scrapy|headless-shell~i', $ua) === 1;
}

/** One more today (site time zone) in a per-day table: $table has the key column $col, a day and views. */
function count_daily(string $table, string $col, int $id, string $day): void
{
    if (q("UPDATE $table SET views = views + 1 WHERE $col = ? AND day = ?", [$id, $day])->rowCount() === 0) {
        try {
            q("INSERT INTO $table ($col, day, views) VALUES (?, ?, 1)", [$id, $day]);
        } catch (PDOException) {
            q("UPDATE $table SET views = views + 1 WHERE $col = ? AND day = ?", [$id, $day]); // another request added the day first
        }
    }
}

/** One more story view today (site time zone): the dashboard's "Views today", Most read and the Trending row. */
function count_view(int $postId): void
{
    if (is_bot_request()) {
        return;
    }
    q('UPDATE posts SET views = views + 1 WHERE id = ?', [$postId]);
    $day = (new DateTimeImmutable('now', site_tz()))->format('Y-m-d');
    if (q('UPDATE views_daily SET views = views + 1 WHERE day = ?', [$day])->rowCount() === 0) {
        try {
            q('INSERT INTO views_daily (day, views) VALUES (?, 1)', [$day]);
        } catch (PDOException) {
            q('UPDATE views_daily SET views = views + 1 WHERE day = ?', [$day]); // another request added the day first
        }
    }
    count_daily('post_views_daily', 'post_id', $postId, $day);
}

/** A reader opened a tag page (a Trending chip or a topic chip under a story): counted for the Trending row (F28). */
function count_tag_view(string $slug): void
{
    if (is_bot_request()) {
        return;
    }
    $tag = q_one('SELECT id FROM tags WHERE slug = ?', [$slug]);
    if ($tag !== null) {
        count_daily('tag_views_daily', 'tag_id', (int) $tag['id'], (new DateTimeImmutable('now', site_tz()))->format('Y-m-d'));
    }
}

/** The "Breaking news" category (migration 014, task B27): the main category of a breaking story with no other. */
function breaking_category_id(): int
{
    return (int) (q_one("SELECT id FROM categories WHERE slug = 'breaking'")['id'] ?? 0);
}

/**
 * A public author (task B26): name, slug, bio, picture, and how many public stories. Null when there is no such
 * author or the author has no public story yet (an author page is only for someone with stories here).
 * @return array<string, mixed>|null
 */
function author_public(string $slug): ?array
{
    $a = q_one('SELECT a.id, a.name, a.slug, a.bio, m.path, m.widths, m.has_avif, m.width, m.height, m.alt
                  FROM authors a LEFT JOIN media m ON m.id = a.media_id WHERE a.slug = ?', [$slug]);
    if ($a === null) {
        return null;
    }
    $a['stories'] = posts_count(['author' => (int) $a['id']]);
    return $a['stories'] > 0 ? $a : null;
}

/** "How Google treats stories from other publishers" (Settings, task B26): index | noindex | original. */
function imported_in_google(): string
{
    $v = setting('imported_in_google', 'index');
    return in_array($v, ['index', 'noindex', 'original'], true) ? $v : 'index';
}

/** SQL for "story p is one Google may list": with "noindex" or "original", imported stories are left out (sitemaps). */
function google_listed_sql(): string
{
    return imported_in_google() === 'index' ? '1 = 1' : "p.source_url = ''";
}
