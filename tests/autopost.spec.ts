import { test, expect, type TestInfo } from './fixtures';
import { execFileSync } from 'node:child_process';
import { mkdirSync, writeFileSync } from 'node:fs';
import { join } from 'node:path';
import { users, sql, login, inLine, serverInfo } from './admin-helpers';

// Task B25 (owner, 2026-12-01): automatic posting. The server's daily job (scripts/autopost/run-daily.sh) asks the
// importer (app/cli/import-articles.php) whether it is on, runs the news bot, then imports with --auto. Here: the
// on/off switch and "stories per category" in Admin -> Settings (values really saved, the importer's --check reads
// them), --auto doing nothing while off, the address guard (a page on this machine is never fetched), and the last
// run's report on the Settings page. Fetching real publishers' pages needs the internet; that part is checked by
// hand against a copy of the database (PROJECT_LOG.md, 2026-12-01). The settings are shared by the whole test copy,
// so every test here runs in line ('autopost').

/** Run the importer on the test copy. */
function importer(info: TestInfo, args: string[]): { code: number; out: string } {
  const s = serverInfo(info);
  const cli = join(s.backend ?? s.docroot, 'app', 'cli', 'import-articles.php');
  try {
    const out = execFileSync(process.env.PHP_BIN || 'php', [...s.ext, cli, ...args], {
      env: { ...process.env, GAP_CONFIG: s.config, GAP_PUBLIC_DIR: s.docroot }, stdio: ['ignore', 'pipe', 'pipe'],
    });
    return { code: 0, out: out.toString() };
  } catch (e: any) {
    return { code: e.status ?? 1, out: `${e.stdout ?? ''}${e.stderr ?? ''}` };
  }
}

const setting = (info: TestInfo, name: string) => sql(info, 'SELECT value FROM settings WHERE name = ?', name)[0]?.value;

/** A one-article list in the news bot's website format. */
function list(info: TestInfo, url: string, title: string, categories: string[] = ['land', 'europe']): string {
  const dir = join(info.outputDir, 'autopost');
  mkdirSync(dir, { recursive: true });
  const file = join(dir, 'site-articles.json');
  writeFileSync(file, JSON.stringify({ generated: new Date().toISOString(), per_category: 2, articles: [
    { title, url, source: 'Test Wire', published: new Date().toISOString(), categories },
  ] }));
  return file;
}

async function saveAutopost(page: import('@playwright/test').Page, on: boolean, per: number) {
  await page.goto('/admin/settings');
  await page.locator('html[data-ui="ready"]').waitFor();
  const card = page.locator('#autopost');
  await card.scrollIntoViewIfNeeded();
  await expect(card.locator('h2')).toHaveText('Automatic posting');
  await card.locator('input[name="autopost_enabled"]').setChecked(on);
  await card.locator('#ap-per').fill(String(per));
  await card.locator('button[type="submit"]').click();
  await expect(page.locator('.a-flash')).toHaveText(on ? 'Automatic posting is on.'
    : 'Automatic posting is off. The daily job will add nothing until you turn it on again.');
}

test('Admin -> Settings turns automatic posting on and off; the importer reads it', async ({ page }, info) => {
  test.setTimeout(300_000); // the autopost tests of all 9 projects take turns (inLine), so most of this is waiting
  await login(page, users.admin);
  await inLine(info, 'autopost', async () => {
    await saveAutopost(page, false, 3);
    expect(setting(info, 'autopost_enabled')).toBe('0');
    expect(setting(info, 'autopost_per_category')).toBe('3');
    await expect(page.locator('input[name="autopost_enabled"]')).not.toBeChecked();
    await expect(page.locator('#ap-per')).toHaveValue('3');
    const off = importer(info, ['--check']);
    expect(off.code, off.out).toBe(3);
    expect(off.out.trim()).toBe('off');
    // --auto while off: nothing done, no run report written.
    const before = setting(info, 'autopost_last') ?? '';
    const idle = importer(info, [list(info, 'https://example.com/never-fetched', 'Never fetched story headline'), '--auto']);
    expect(idle.code, idle.out).toBe(0);
    expect(idle.out).toContain('Automatic posting is off');
    expect(setting(info, 'autopost_last') ?? '').toBe(before);

    await saveAutopost(page, true, 2);
    expect(setting(info, 'autopost_enabled')).toBe('1');
    expect(setting(info, 'autopost_per_category')).toBe('2');
    const on = importer(info, ['--check']);
    expect(on.code, on.out).toBe(0);
    expect(on.out.trim()).toBe('on 2');
    // Out-of-range numbers are kept within 1-10 by the server too (the browser's box already stops at 10, so the
    // form is sent directly here).
    const html = await (await page.request.get('/admin/settings')).text();
    const token = /name="_csrf" value="([^"]+)"/.exec(html)![1];
    const res = await page.request.post('/admin/settings', { form: { _csrf: token, action: 'autopost', autopost_enabled: '1', autopost_per_category: '99' } });
    expect(res.status()).toBe(200);
    expect(setting(info, 'autopost_per_category')).toBe('10');
    await saveAutopost(page, true, 2);
  });
});

test('the daily import never fetches a page on this machine, and its report shows in Settings', async ({ page }, info) => {
  test.setTimeout(300_000); // the autopost tests of all 9 projects take turns (inLine), so most of this is waiting
  await login(page, users.admin);
  await inLine(info, 'autopost', async () => {
    await saveAutopost(page, true, 2);
    // The report adds up over the day (2026-12-01), and every project runs this test: start from a fresh day.
    sql(info, "DELETE FROM settings WHERE name = 'autopost_day'");
    const title = `Local address story ${info.project.name} ${Date.now().toString(36)}`;
    const port = new URL(info.project.use.baseURL as string).port;
    const run = importer(info, [list(info, `http://127.0.0.1:${port}/`, title), '--auto']);
    expect(run.code, run.out).toBe(0);
    expect(run.out).toContain('Added: 0.');
    expect(run.out).toContain(`page not loaded (HTTP 0): http://127.0.0.1:${port}/`);
    expect(Number(sql(info, 'SELECT COUNT(*) AS n FROM posts WHERE title = ?', title)[0].n)).toBe(0);
    const last = JSON.parse(setting(info, 'autopost_last'));
    expect(last).toMatchObject({ listed: 1, added: 0, skipped: 0, problem_count: 1 });
    expect(Number(sql(info, "SELECT COUNT(*) AS n FROM audit_log WHERE action = 'autopost.run'")[0].n)).toBeGreaterThan(0);

    await page.goto('/admin/settings');
    await page.locator('html[data-ui="ready"]').waitFor();
    await expect(page.locator('.autopost-last')).toContainText('0 added, 0 already here, 1 problem.');
    await page.locator('.autopost-problems summary').click();
    await expect(page.locator('.autopost-problems li')).toContainText(`127.0.0.1:${port}`);
  });
});

test('breaking news has its own 4 a day, apart from the 2 per category; the day is the Pacific date', async ({ page }, info) => {
  // Owner, 2026-12-03: the daily run (07:00 Pacific) starts scripts/autopost/run-breaking.sh, which asks --need breaking,
  // then imports with --auto --breaking (each story ticked "Breaking news"). Its count never uses up a category's own
  // stories of the day. The day is the Los Angeles date; a count saved under the old Bangkok day starts over.
  test.setTimeout(300_000); // the autopost tests of all 9 projects take turns (inLine), so most of this is waiting
  await login(page, users.admin);
  await inLine(info, 'autopost', async () => {
    await saveAutopost(page, true, 2);
    const before = setting(info, 'autopost_day') ?? '';
    const today = new Intl.DateTimeFormat('en-CA', { timeZone: 'America/Los_Angeles' }).format(new Date());
    const day = (breaking: number, tz = 'America/Los_Angeles') => JSON.stringify({ date: today, tz, counts: { land: 2 }, breaking, added: 2 + breaking,
      stories: [], problems: [], problem_count: 0, skipped: 0 });
    try {
      sql(info, "DELETE FROM settings WHERE name = 'autopost_day'");
      expect(importer(info, ['--need', 'breaking'])).toEqual({ code: 0, out: '4\n' });

      sql(info, "INSERT INTO settings (name, value) VALUES ('autopost_day', ?)", day(4));
      expect(importer(info, ['--need', 'breaking'])).toEqual({ code: 3, out: 'full\n' });
      expect(importer(info, ['--need', 'land'])).toEqual({ code: 3, out: 'full\n' });
      expect(importer(info, ['--need', 'air'])).toEqual({ code: 0, out: '2\n' }); // breaking news took none of Air's

      sql(info, "UPDATE settings SET value = ? WHERE name = 'autopost_day'", day(4, '')); // saved before (Bangkok day)
      expect(importer(info, ['--need', 'land'])).toEqual({ code: 0, out: '2\n' });
      expect(importer(info, ['--need', 'breaking'])).toEqual({ code: 0, out: '4\n' });

      sql(info, "UPDATE settings SET value = ? WHERE name = 'autopost_day'", day(1));
      expect(importer(info, ['--need', 'breaking'])).toEqual({ code: 0, out: '3\n' });
      const title = `Breaking local story ${info.project.name} ${Date.now().toString(36)}`;
      const port = new URL(info.project.use.baseURL as string).port;
      const run = importer(info, [list(info, `http://127.0.0.1:${port}/`, title), '--auto', '--breaking']);
      expect(run.code, run.out).toBe(0);
      expect(run.out).toContain('breaking news: 3 more today');
      expect(run.out).toContain('Added: 0.');
      expect(Number(sql(info, 'SELECT COUNT(*) AS n FROM posts WHERE title = ?', title)[0].n)).toBe(0);
      const saved = JSON.parse(setting(info, 'autopost_day'));
      expect(saved).toMatchObject({ date: today, tz: 'America/Los_Angeles', breaking: 1, counts: { land: 2 } });
      // Owner, 2026-12-04 (task B27): a breaking story the bot lists with no category goes to Breaking news; it is
      // never refused for having no category (the address guard still keeps this local page out).
      const none = importer(info, [list(info, `http://127.0.0.1:${port}/none`, `${title} none`, []), '--auto', '--breaking']);
      expect(none.code, none.out).toBe(0);
      expect(none.out).not.toContain('no category for');
      expect(none.out).toContain('Added: 0.');
    } finally {
      sql(info, "DELETE FROM settings WHERE name = 'autopost_day'");
      if (before !== '') sql(info, "INSERT INTO settings (name, value) VALUES ('autopost_day', ?)", before);
    }
  });
});
