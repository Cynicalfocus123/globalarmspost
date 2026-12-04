<?php
declare(strict_types=1);

/**
 * Every link on the site goes through site_link() (PHP already has a built-in link()), so the two copies never drift apart (hard rule 9).
 *
 *   route      git/ copy (hash)         live/ copy (path)
 *   home       /#home                   /home
 *   category   /#asia, /#regions/asia   /asia          (?page=2 for older stories)
 *   article    /#news/{slug}            /{category}/{slug}
 *   tag        /#tag/usa                /tag/usa
 *   author     /#author/jane-doe        /author/jane-doe
 *   search     /#search?q=              /search?q=
 *   page       /#contact                /contact
 *   admin      /admin                   /admin
 *
 * $mode 'path' gives the proper address in both copies (canonical addresses, the sitemap, the JSON API): the
 * server answers /asia and /{category}/{slug} in the git/ copy too; only its in-page links use '#'.
 *
 * @param array<string, string> $p
 */
function site_link(string $route, array $p = [], ?string $mode = null): string
{
    $hash = ($mode ?? build_info()['link_mode']) === 'hash';
    $slug = rawurlencode($p['slug'] ?? '');
    $query = isset($p['q']) && $p['q'] !== '' ? '?q=' . rawurlencode($p['q']) : '';
    $page = isset($p['page']) && (int) $p['page'] > 1 ? '?page=' . (int) $p['page'] : '';
    return match ($route) {
        'home' => $hash ? '/#home' : '/home',
        'category' => ($hash
            ? '/#' . (($p['parent'] ?? '') !== '' ? rawurlencode($p['parent']) . '/' : '') . $slug
            : '/' . $slug) . $page,
        'article' => $hash ? '/#news/' . $slug : '/' . rawurlencode($p['category'] ?? '') . '/' . $slug,
        'tag' => (($hash ? '/#tag/' : '/tag/') . $slug) . $page,
        'author' => (($hash ? '/#author/' : '/author/') . $slug) . $page,
        'search' => ($hash ? '/#search' : '/search') . $query,
        'page' => ($hash ? '/#' : '/') . $slug,
        'admin' => '/admin',
        default => throw new InvalidArgumentException('Unknown link route: ' . $route),
    };
}

/** Asset address with a version so browsers fetch new files after an update. */
function asset(string $path): string
{
    $file = PUBLIC_DIR . '/assets/' . $path;
    $v = is_file($file) ? substr(md5((string) filemtime($file) . filesize($file)), 0, 8) : '0';
    return '/assets/' . $path . '?v=' . $v;
}

/**
 * One version for a whole asset folder (e.g. the admin's JS modules, which import each other),
 * so every file of the folder is fetched new after an update.
 */
function asset_dir_version(string $dir): string
{
    $parts = '';
    $base = PUBLIC_DIR . '/assets/' . $dir;
    foreach (array_merge(glob($base . '/*.js') ?: [], glob($base . '/*.css') ?: []) as $file) {
        $parts .= basename($file) . filemtime($file) . filesize($file);
    }
    return substr(md5($parts), 0, 8);
}

/**
 * The full address of this site (for share links and the sitemap): the configured site_url, else the
 * address of the current request.
 */
function absolute_url(string $path = '/'): string
{
    $base = rtrim(setting('site_url', ''), '/');
    if ($base === '') {
        $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
        $host = request_host();
        $base = ($https ? 'https://' : 'http://') . $host;
    }
    return $base . '/' . ltrim($path, '/');
}

/**
 * The full proper address of a page (canonical links, Open Graph, the sitemap, the API): site_url (or the request's
 * host) + the path form of site_link(), the same in both copies.
 * @param array<string, string> $p
 */
function public_url(string $route, array $p = []): string
{
    return absolute_url(site_link($route, $p, 'path'));
}

/**
 * The search page's address with its filters (q, cat, from, to, sort, page) in both copies:
 * /#search?q=… in git/, /search?q=… in live/.
 * @param array<string, mixed> $p
 */
function search_url(array $p, int $page = 1): string
{
    $query = [];
    foreach (['q', 'cat', 'from', 'to', 'sort'] as $key) {
        $value = trim((string) ($p[$key] ?? ''));
        if ($value !== '') {
            $query[$key] = $value;
        }
    }
    if ($page > 1) {
        $query['page'] = (string) $page;
    }
    $base = build_info()['link_mode'] === 'hash' ? '/#search' : '/search';
    return $base . ($query === [] ? '' : '?' . http_build_query($query));
}

/**
 * Names a category cannot use, because live/ puts categories at the top level (/asia).
 * @return list<string>
 */
function reserved_slugs(): array
{
    return ['home', 'admin', 'api', 'search', 'tag', 'author', 'install', 'assets', 'uploads', 'feed', 'sitemap.xml', 'news-sitemap.xml', 'robots.txt', 'app', 'storage'];
}
