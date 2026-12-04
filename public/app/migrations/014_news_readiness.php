<?php
declare(strict_types=1);

// Owner, 2026-12-04 (tasks B26, B27, F27, F28):
// - F27: the header menu's "Geopolitics" (the Global news category; the server's menu had this label) says "Global News".
// - B27: a "Breaking news" category (/breaking): a story ticked Breaking news with no other category gets it as its
//   main category, so the admin and the bot can post breaking news without choosing a category.
// - F28: views per story per day and per tag page per day, for the Trending row (what readers read the most).
// - B26: posts.source_url, the original article of a story imported from another publisher (Settings decides how
//   Google treats those stories); filled from the "Originally published by …" line the importer writes.
return function (PDO $db, string $driver): void {
    $db->exec("UPDATE menu_items SET label = 'Global News'
                WHERE type = 'category' AND target = 'global-news' AND LOWER(label) IN ('geopolitics', 'global news')");

    $has = $db->prepare('SELECT id FROM categories WHERE slug = ?');
    $has->execute(['breaking']);
    if ($has->fetchColumn() === false) {
        $pos = (int) $db->query('SELECT COALESCE(MAX(position), 0) FROM categories')->fetchColumn();
        $db->prepare('INSERT INTO categories (parent_id, name, slug, position, created_at) VALUES (NULL, ?, ?, ?, ?)')
            ->execute(['Breaking news', 'breaking', $pos + 1, gmdate('Y-m-d H:i:s')]);
    }

    $o = table_opts($driver);
    $db->exec("CREATE TABLE post_views_daily (
        post_id INT NOT NULL,
        day VARCHAR(10) NOT NULL,
        views INT NOT NULL DEFAULT 0,
        PRIMARY KEY (post_id, day)
    )$o");
    $db->exec('CREATE INDEX post_views_daily_day ON post_views_daily (day)');
    $db->exec("CREATE TABLE tag_views_daily (
        tag_id INT NOT NULL,
        day VARCHAR(10) NOT NULL,
        views INT NOT NULL DEFAULT 0,
        PRIMARY KEY (tag_id, day)
    )$o");
    $db->exec('CREATE INDEX tag_views_daily_day ON tag_views_daily (day)');

    $db->exec("ALTER TABLE posts ADD COLUMN source_url VARCHAR(1000) NOT NULL DEFAULT ''");
    $set = $db->prepare('UPDATE posts SET source_url = ? WHERE id = ?');
    $rows = $db->query("SELECT id, body FROM posts WHERE body LIKE '%Originally published by %'")->fetchAll(PDO::FETCH_ASSOC);
    foreach ($rows as $r) {
        if (preg_match('~<p>Originally published by [^<]*<a href="(https?://[^"]+)"~u', (string) $r['body'], $m) === 1) {
            $set->execute([html_entity_decode($m[1], ENT_QUOTES | ENT_HTML5, 'UTF-8'), (int) $r['id']]);
        }
    }
};
