<?php
declare(strict_types=1);
/** @var array<string, mixed> $author a row of author_public() */
/** @var list<array<string, mixed>> $posts */
/** @var int $page */

// Author page (/author/{slug}, task B26, owner 2026-12-04): the picture and short bio saved in Admin -> Authors, then
// every public story by this author, newest first, 20 a page. The byline on a story links here.
$hasPic = (string) ($author['path'] ?? '') !== '';
$bio = trim((string) ($author['bio'] ?? ''));
$n = (int) $author['stories'];
?>
<section class="author-page">
  <header class="author-head">
    <?php if ($hasPic): ?><span class="author-pic"><?= picture($author, '120px', true) ?></span><?php endif; ?>
    <div class="author-text">
      <p class="author-kicker">Author</p>
      <h1 class="author-name"><?= e((string) $author['name']) ?></h1>
      <?php if ($bio !== ''): ?><div class="author-bio"><?= nl2br(e($bio), false) ?></div><?php endif; ?>
      <p class="author-count mute"><?= $n ?> stor<?= $n === 1 ? 'y' : 'ies' ?> on <?= e(setting('site_name', 'Global Arms Post')) ?></p>
    </div>
  </header>
  <div class="sec-head"><h2>Stories by <?= e((string) $author['name']) ?></h2></div>
  <?php if ($posts === []): ?>
  <p class="search-empty">No more stories.</p>
  <?php else: ?>
  <div class="rows">
    <?php foreach ($posts as $p): ?>
    <?= card($p, 'row', ['sizes' => '(max-width: 767px) 34vw, 220px', 'excerpt' => true]) ?>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
  <?php if ($page > 1 || count($posts) === 20): ?>
  <nav class="pager" aria-label="Author pages">
    <?php if ($page > 1): ?><a class="pager-btn" href="<?= e(site_link('author', ['slug' => (string) $author['slug'], 'page' => $page - 1])) ?>" rel="prev">‹ Newer</a><?php endif; ?>
    <span class="pager-n">Page <?= $page ?></span>
    <?php if (count($posts) === 20): ?><a class="pager-btn" href="<?= e(site_link('author', ['slug' => (string) $author['slug'], 'page' => $page + 1])) ?>" rel="next">Older ›</a><?php endif; ?>
  </nav>
  <?php endif; ?>
</section>
