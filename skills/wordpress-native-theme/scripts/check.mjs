// Looks at the pages of a site in a real browser, signed out, and only reads (§13.8).
//
//   npm i playwright-core            once, in the project
//   node check.mjs http://127.0.0.1:9400/ / /about/ /journal/ /missing/=404 [--shots folder]
//
// Every path on a phone, a tablet and a desktop: status, PHP messages, left-over placeholders, script errors, missing files,
// requests to other hosts, width, headings, small controls. Uses the installed Chrome. Exit code 1 when something is wrong.
import { createRequire } from 'module';
import fs from 'fs';
import path from 'path';

const { chromium } = createRequire(path.join(process.cwd(), 'x.js'))('playwright-core');
const args = process.argv.slice(2);
const at = args.indexOf('--shots');
const shots = at < 0 ? '' : args.splice(at, 2)[1];
const [base, ...given] = args;
// Git Bash turns /about/ into C:/Program Files/Git/about/
const paths = given.map((x) => '/' + x.replace(/^[A-Za-z]:\/.*?\/Git(?=\/)/, '').replace(/^\/+/, ''));
if (!/^https?:\/\//.test(base || '')) {
  console.log('node check.mjs <site address> <path> [<path>=404 …] [--shots folder]');
  process.exit(1);
}
if (shots) fs.mkdirSync(shots, { recursive: true });
const site = base.replace(/\/+$/, '');
const browser = await chromium.launch({ channel: 'chrome' });
let bad = 0;

const look = async (width, entry) => {
  const [where, wanted] = [entry.replace(/=\d+$/, ''), Number(/=(\d+)$/.exec(entry)?.[1] || 200)];
  const context = await browser.newContext({ viewport: { width, height: width < 500 ? 800 : 900 }, isMobile: width < 500, hasTouch: width < 500 });
  const page = await context.newPage();
  const found = [];
  page.on('pageerror', (e) => found.push('script error: ' + e.message));
  page.on('response', (r) => r.status() >= 400 && r.url() !== page.url() && r.request().resourceType() !== 'document' && found.push(r.status() + ' ' + r.url()));
  page.on('request', (r) => /^https?:/.test(r.url()) && new URL(r.url()).host !== new URL(site).host && found.push('request to another host: ' + r.url()));
  const answer = await page.goto(site + where, { waitUntil: 'load' });
  if (answer.status() !== wanted) found.push('status ' + answer.status() + ', expected ' + wanted);
  const source = await answer.text();
  for (const m of source.match(/(?:Warning|Notice|Deprecated|Fatal error)<\/b>:.{0,140}|\{\{[A-Z]{2,4}_[^}]*\}\}|\bxx_[a-z]+/g) || []) found.push('in the page: ' + m);
  await page.evaluate(async () => {
    for (let y = 0; y < document.documentElement.scrollHeight; y += innerHeight) {
      scrollTo({ top: y, behavior: 'instant' });
      await new Promise((r) => setTimeout(r, 60));
    }
    scrollTo({ top: 0, behavior: 'instant' });
    await document.fonts.ready;
  });
  await page.waitForTimeout(400);
  found.push(...await page.evaluate(() => {
    const out = [];
    const name = (e) => (e.innerText || e.getAttribute('aria-label') || e.name || e.className || e.tagName).toString().trim().slice(0, 40);
    if (document.documentElement.scrollWidth > innerWidth + 1) {
      const e = [...document.body.querySelectorAll('*')].find((x) => x.getBoundingClientRect().right > innerWidth + 1);
      out.push('wider than the screen: ' + (e ? e.tagName.toLowerCase() + '.' + e.className : '?'));
    }
    const h1 = document.querySelectorAll('h1').length;
    if (h1 !== 1) out.push(h1 + ' h1 headings');
    if (!document.title) out.push('no title');
    for (const i of document.images) if (i.currentSrc && i.complete && !i.naturalWidth) out.push('broken picture: ' + i.currentSrc);
    for (const e of document.querySelectorAll('header a, nav a, button, input, select, textarea')) {
      const r = e.getBoundingClientRect();
      if (e.checkVisibility() && r.width > 1 && r.bottom > 0 && !e.closest('[aria-hidden=true], p, article') && !['checkbox', 'radio', 'hidden'].includes(e.type) && r.height < 43.5) out.push('control lower than 44 px: ' + name(e) + ' (' + Math.round(r.height) + ')');
    }
    return out;
  }));
  if (shots) await page.screenshot({ path: path.join(shots, (where.replace(/[^\w-]+/g, '-').replace(/^-|-$/g, '') || 'home') + '-' + width + '.png'), fullPage: true, animations: 'disabled' });
  await context.close();
  const lines = [...new Set(found)];
  if (lines.length) bad++;
  console.log((lines.length ? 'LOOK ' : 'ok   ') + width + ' ' + where + lines.slice(0, 8).map((x) => '\n       ' + x).join(''));
};

const jobs = (paths.length ? paths : ['/']).flatMap((p) => [360, 820, 1440].map((w) => [w, p]));
await Promise.all([0, 1, 2].map(async () => {
  while (jobs.length) await look(...jobs.shift());
}));
await browser.close();
process.exit(bad ? 1 : 0);
