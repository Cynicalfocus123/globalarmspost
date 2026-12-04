<?php
declare(strict_types=1);
/** @var int $terms */
/** @var int $docs */
/** @var array{files: int, bytes: int} $stats */
/** @var array<string, mixed>|null $autopost */

// Settings (task F17): the site (name, tagline, about text, site address, time zone, stories per category page),
// the trending tags row, the page cache, and the search index tools. Every save clears the page cache.
$kb = $stats['bytes'] > 0 ? max(1, (int) round($stats['bytes'] / 1024)) : 0;
$tz = setting('timezone', 'UTC');
?>
<div class="a-head"><h1>Settings</h1></div>

<form method="post" action="/admin/settings" class="a-form site-form">
  <?= csrf_field() ?>
  <input type="hidden" name="action" value="site">
  <section class="a-card">
    <h2 class="a-h">Site</h2>
    <label for="s-name">Site name</label><input id="s-name" name="site_name" maxlength="120" required value="<?= e(setting('site_name', 'Global Arms Post')) ?>">
    <label for="s-tagline">Tagline (the description search engines show for pages without their own)</label><input id="s-tagline" name="tagline" maxlength="200" value="<?= e(setting('tagline')) ?>">
    <label for="s-about">About text (a short description of the site)</label><textarea id="s-about" name="about" rows="2" maxlength="600"><?= e(setting('about')) ?></textarea>
    <label for="s-url">Site address (for share links, the sitemap and search engines)</label><input id="s-url" name="site_url" type="url" inputmode="url" maxlength="200" placeholder="https://globalarmspost.com" value="<?= e(setting('site_url')) ?>" aria-describedby="s-url-help">
    <span class="a-small" id="s-url-help">Empty = the address the visitor used. Set it on the real site.</span>
    <label for="s-tz">Time zone (dates on the site and in the admin)</label>
    <select id="s-tz" name="timezone"><?php foreach (DateTimeZone::listIdentifiers() as $zone): ?><option value="<?= e($zone) ?>"<?= $zone === $tz ? ' selected' : '' ?>><?= e($zone) ?></option><?php endforeach; ?></select>
    <label for="s-per">Stories per category page</label><input id="s-per" name="category_per_page" type="number" inputmode="numeric" min="5" max="50" value="<?= e(setting('category_per_page', '20')) ?>">
    <h3 class="a-h3">Copyright line (under the footer)</h3>
    <label for="s-copy-name">Name (shown in red)</label><input id="s-copy-name" name="copyright_name" maxlength="80" value="<?= e(setting('copyright_name', 'GlobalArmsPost')) ?>">
    <label for="s-copy-from">First year</label><input id="s-copy-from" name="copyright_from" type="number" inputmode="numeric" min="1990" max="2100" value="<?= e(setting('copyright_from', '2024')) ?>">
    <h3 class="a-h3">Social links (icons in the footer; leave empty for no icon)</h3>
    <?php foreach (social_networks() as $key => $label): ?>
    <label for="s-social-<?= e($key) ?>"><?= e($label) ?> address</label><input id="s-social-<?= e($key) ?>" name="social_<?= e($key) ?>" type="url" inputmode="url" maxlength="300" placeholder="https://" value="<?= e(setting('social_' . $key)) ?>">
    <?php endforeach; ?>
    <button class="a-btn" type="submit">Save site settings</button>
  </section>
</form>

<form method="post" action="/admin/settings" class="a-form">
  <?= csrf_field() ?>
  <input type="hidden" name="action" value="save">
  <section class="a-card">
    <h2 class="a-h">Trending tags</h2>
    <p class="a-small">The row of topic chips under the header: the topics readers clicked and read the most (views of their stories and of the topic's page; search engines are not counted). With no views yet the row is hidden.</p>
    <label class="a-check"><input type="checkbox" name="trending_tags" value="1"<?= setting('trending_tags', '1') === '1' ? ' checked' : '' ?>> Show the trending tags row</label>
    <div class="a-row wrap">
      <label class="a-lbl" for="tt-count">How many tags</label>
      <input id="tt-count" name="trending_tags_count" type="number" inputmode="numeric" min="1" max="20" value="<?= e(setting('trending_tags_count', '8')) ?>">
      <label class="a-lbl" for="tt-days">From the last (days)</label>
      <input id="tt-days" name="trending_tags_days" type="number" inputmode="numeric" min="1" max="365" value="<?= e(setting('trending_tags_days', '14')) ?>">
    </div>
  </section>

  <section class="a-card">
    <h2 class="a-h">Page cache</h2>
    <p class="a-small">Public pages are saved as files and served from there. A page expires at the next
      scheduled story's time (so scheduled stories appear exactly on time) or after the time below, and every
      save in the admin clears the cache.</p>
    <label class="a-check"><input type="checkbox" name="cache_enabled" value="1"<?= setting('cache_enabled', '1') === '1' ? ' checked' : '' ?>> Use the page cache</label>
    <label class="a-lbl" for="cache-ttl">Longest time a page may be cached (seconds)</label>
    <input id="cache-ttl" name="cache_ttl" type="number" inputmode="numeric" min="15" max="3600" value="<?= e(setting('cache_ttl', '300')) ?>">
    <p class="a-small cache-stats"><?= (int) $stats['files'] ?> pages cached, <?= $kb ?> KB. Admin pages, API answers and POSTs are never cached.</p>
  </section>

  <section class="a-card" id="google">
    <h2 class="a-h">Stories from other publishers in Google</h2>
    <p class="a-small">Stories the importer or the news bot brought in from other sites (<?= (int) (q_one("SELECT COUNT(*) AS n FROM posts WHERE source_url <> '' AND status <> 'trash'")['n'] ?? 0) ?> now).
      Google News lists the original article, not copies, and many copies can make Google trust the whole site less.
      Your own stories are never changed by this.</p>
    <?php $ig = imported_in_google(); ?>
    <label class="a-check"><input type="radio" name="imported_in_google" value="index"<?= $ig === 'index' ? ' checked' : '' ?>> List them in Google like my own stories</label>
    <label class="a-check"><input type="radio" name="imported_in_google" value="noindex"<?= $ig === 'noindex' ? ' checked' : '' ?>> Keep them out of Google (noindex); readers still see them here</label>
    <label class="a-check"><input type="radio" name="imported_in_google" value="original"<?= $ig === 'original' ? ' checked' : '' ?>> Show the original article as the main version (canonical link to the publisher)</label>
  </section>

  <button class="a-btn" type="submit">Save settings</button>
</form>

<form method="post" action="/admin/settings" class="a-form autopost-form">
  <?= csrf_field() ?>
  <input type="hidden" name="action" value="autopost">
  <section class="a-card" id="autopost">
    <h2 class="a-h">Automatic posting</h2>
    <p class="a-small">Every day at 7:00 (Pacific time) the news bot on the server finds the newest defense
      articles from the last 5 days, at least the number below for every category, and publishes them here, with the publisher's name in the credits line and a link to the original.
      It also posts 4 of the day's top stories with "Breaking news" ticked (the homepage's top section).
      Turn it off here to stop it; nothing else needs to change.</p>
    <label class="a-check"><input type="checkbox" name="autopost_enabled" value="1"<?= setting('autopost_enabled', '1') === '1' ? ' checked' : '' ?>> Post new stories automatically every day</label>
    <label class="a-lbl" for="ap-per">Stories per category each day</label>
    <input id="ap-per" name="autopost_per_category" type="number" inputmode="numeric" min="1" max="10" value="<?= e(setting('autopost_per_category', '2')) ?>">
    <h3 class="a-h3">Last run</h3>
    <?php if ($autopost === null): ?>
    <p class="a-mute autopost-last">No run yet.</p>
    <?php else: ?>
    <p class="a-small autopost-last"><?= e(fmt_full((string) ($autopost['at'] ?? ''))) ?>:
      <?= (int) ($autopost['added'] ?? 0) ?> added, <?= (int) ($autopost['skipped'] ?? 0) ?> already here,
      <?= (int) ($autopost['problem_count'] ?? 0) ?> problem<?= (int) ($autopost['problem_count'] ?? 0) === 1 ? '' : 's' ?>.</p>
    <?php if (!empty($autopost['stories']) && is_array($autopost['stories'])): ?>
    <ul class="a-list autopost-stories">
      <?php foreach ($autopost['stories'] as $st): ?>
      <li><span class="a-pill"><?= e((string) ($st['category'] ?? '')) ?></span><a href="/admin/stories/<?= (int) ($st['id'] ?? 0) ?>"><?= e((string) ($st['title'] ?? '')) ?></a></li>
      <?php endforeach; ?>
    </ul>
    <?php endif; ?>
    <?php if (!empty($autopost['problems']) && is_array($autopost['problems'])): ?>
    <details class="autopost-problems"><summary class="a-small">Problems (articles that could not be added)</summary>
      <ul class="a-small"><?php foreach ($autopost['problems'] as $pr): ?><li><?= e((string) $pr) ?></li><?php endforeach; ?></ul>
    </details>
    <?php endif; ?>
    <?php endif; ?>
    <button class="a-btn" type="submit">Save automatic posting</button>
  </section>
</form>

<section class="a-card">
  <h2 class="a-h">Search index</h2>
  <p class="a-small"><?= (int) $docs ?> stories indexed, <?= (int) $terms ?> words in the vocabulary. The index is
    updated on every save; rebuilding is only needed after importing stories or changing many names.</p>
  <form method="post" action="/admin/settings" class="a-row">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="rebuild">
    <button class="a-btn2" type="submit">Rebuild search index</button>
  </form>
</section>

<section class="a-card">
  <h2 class="a-h">Clear the page cache</h2>
  <p class="a-small">Every save already does this. Use it when a page looks out of date.</p>
  <form method="post" action="/admin/settings">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="cache">
    <button class="a-btn2" type="submit">Clear the page cache</button>
  </form>
</section>
