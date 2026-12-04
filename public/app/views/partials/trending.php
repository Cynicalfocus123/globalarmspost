<?php
declare(strict_types=1);
/** @var list<array{name: string, slug: string, n: int}> $tags */

// Trending tags row under the header (task F11; F28, owner 2026-12-04): the tags readers clicked and read the most
// in the last days (trending_tags()). The admin decides whether it shows, how many tags and how many days
// (Settings → Trending tags).
if ($tags === []):
    return;
endif;
?>
<nav class="trending" aria-label="Trending topics">
  <span class="trending-label">Trending</span>
  <ul class="trending-list">
    <?php foreach ($tags as $tag): ?>
    <li><a class="chip" href="<?= e(site_link('tag', ['slug' => (string) $tag['slug']])) ?>"><?= e((string) $tag['name']) ?></a></li>
    <?php endforeach; ?>
  </ul>
</nav>
