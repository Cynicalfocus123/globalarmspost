<?php
declare(strict_types=1);

/**
 * Add the articles of a newsbot list to the LOCAL site in live/ (hard rule 12), by hand on the PC. The import itself
 * is app/cli/import-articles.php (the same code the server's daily job runs, 2026-12-01); this file only points it at
 * live/ and the local site's config.
 *
 * Usage (in git/):
 *   php -d extension=pdo_sqlite -d extension=gd scripts/import-articles.php "D:/mstar companies/bot system/out/site-articles.json" [--dry-run] [--featured] [--show] [--auto]
 * (or the older out/articles.md). Run `npm run build:live` first so live/ has the current code.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

// ---- The local site in live/ (as scripts/import-wordpress.php)
$root = dirname(__DIR__);
$common = trim((string) shell_exec('git -C ' . escapeshellarg($root) . ' rev-parse --path-format=absolute --git-common-dir'));
$main = $common !== '' ? dirname($common) : $root;
$live = dirname($main) . '/live';
$config = $main . '/test-data/local-site/config.php';
if (!is_file($config) || !is_file("$live/backend/app/cli/import-articles.php")) {
    fwrite(STDERR, "The local site in live/ is not ready (config or build missing).\n");
    exit(1);
}
putenv('GAP_CONFIG=' . $config);
define('PUBLIC_DIR', "$live/frontend");
require "$live/backend/app/cli/import-articles.php";
