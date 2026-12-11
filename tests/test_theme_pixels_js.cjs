'use strict';
// The theme's Meta pixel and Clarity in a real browser (inc/consent.php, bl_theme_pixels_markup, with assets/js/consent.js):
// a saved choice decides; without one, Europe stays revoked and a visitor outside the banner's regions is granted once the
// country is known; unconfirmed defaults load nothing before a choice.
// Run: node tests/test_theme_pixels_js.cjs   (Playwright and Chromium: PLAYWRIGHT_BROWSERS_PATH or CHROMIUM=/path/to/chromium)
const http = require('node:http');
const { readFileSync } = require('node:fs');
const { execFileSync } = require('node:child_process');
const path = require('node:path');
const assert = require('node:assert/strict');
const { chromium } = require(process.env.PLAYWRIGHT_MODULE || 'playwright');

const root = path.join(__dirname, '..');
const markup = (confirmed, pasted = false) => execFileSync('php', ['-r', `require ${JSON.stringify(path.join(__dirname, 'fixtures/wp-memory.php'))}; require ${JSON.stringify(path.join(root, 'inc/wp-tracking.php'))};
  $GLOBALS['options']['bl_content_tracking'] = ['grouped' => '1', 'google_tag' => 'G-ABC1234XYZ', 'google_regional' => '${confirmed ? '1' : ''}', 'meta_pixel' => '1234567890', 'clarity' => 'abcd1234ef'${pasted ? ", 'ads_footer' => '<script>x()</script>'" : ''}];
  echo bl_theme_pixels_markup();`]).toString();
const pages = { confirmed: markup(true), unconfirmed: markup(false), everyone: markup(true, true) };
const banner = (regions) => `<section data-bl-consent-banner data-categories="analytics,advertising"${regions ? ' data-regions="FR,DE,GB,CH"' : ''} hidden>`
  + '<button data-bl-consent="close" hidden>x</button><h2 id="bl-consent-title" tabindex="-1">Cookies</h2>'
  + '<div class="bl-consent-choices" hidden><input type="checkbox" name="analytics"><input type="checkbox" name="advertising"></div>'
  + '<button data-bl-consent="reject">Reject</button><button data-bl-consent="accept">Accept</button><button data-bl-consent="save" hidden>Save</button><button data-bl-consent="choose">Choose</button></section>';
const server = http.createServer((request, response) => {
  const url = new URL(request.url, 'http://x');
  if (url.pathname.startsWith('/assets/')) {
    response.writeHead(200, { 'content-type': 'text/javascript' });
    response.end(readFileSync(path.join(root, url.pathname)));
    return;
  }
  const mode = url.searchParams.get('mode') || 'confirmed';
  response.writeHead(200, { 'content-type': 'text/html' });
  response.end(`<!doctype html><title>t</title><script></script>${pages[mode]}${banner(mode === 'confirmed')}<a id="wa" href="https://wa.me/8615852499415">WhatsApp</a>`
    + '<script type="module">import { initializeConsent } from "/assets/js/consent.js"; import { initializeContactClicks } from "/assets/js/contact-clicks.js"; initializeConsent(); initializeContactClicks(); window.ready = true;</script>');
});

(async () => {
  await new Promise((resolve) => server.listen(0, '127.0.0.1', resolve));
  const origin = `http://127.0.0.1:${server.address().port}`;
  const browser = await chromium.launch(process.env.CHROMIUM ? { executablePath: process.env.CHROMIUM } : { executablePath: '/opt/pw-browsers/chromium' });
  // Returns the calls queued for the pixel and Clarity (their real scripts are not loaded, so the stubs keep every call).
  const visit = async ({ timezoneId = 'America/New_York', country = 'US', cookie = null, mode = 'confirmed', click = false } = {}) => {
    const context = await browser.newContext({ timezoneId });
    await context.route(/connect\.facebook\.net|clarity\.ms/, (route) => route.fulfill({ status: 200, body: '' }));
    await context.route('https://public-api.wordpress.com/geo/', (route) => route.fulfill({ status: 200, contentType: 'application/json', body: JSON.stringify({ country_short: country }) }));
    if (cookie) await context.addCookies([{ name: 'bl_consent', value: encodeURIComponent(JSON.stringify({ v: 1, ...cookie })), url: origin }]);
    const page = await context.newPage();
    await page.goto(`${origin}/?mode=${mode}`);
    await page.waitForFunction(() => window.ready === true);
    await page.waitForTimeout(300);
    if (click) { await page.evaluate(() => document.getElementById('wa').addEventListener('click', (event) => event.preventDefault())); await page.click('#wa'); }
    const calls = await page.evaluate(() => ({
      fbq: window.fbq ? window.fbq.queue.map((args) => [...args]) : null,
      clarity: window.clarity ? (window.clarity.q || []).map((args) => [...args]) : null,
      pending: sessionStorage.getItem('bl_meta_pending'),
    }));
    await context.close();
    return calls;
  };
  const consent = (calls) => calls.fbq.filter((args) => args[0] === 'consent').map((args) => args[1]);
  const clarity = (calls) => calls.clarity.filter((args) => args[0] === 'consentv2').map((args) => args[1]);
  try {
    // Outside Europe, no choice: revoked while the country is unknown, granted once it is.
    let calls = await visit();
    assert.deepEqual(consent(calls), ['revoke', 'grant']);
    assert.deepEqual(clarity(calls), [{ ad_Storage: 'granted', analytics_Storage: 'granted' }]);
    assert.ok(calls.fbq.some((args) => args[0] === 'init' && args[1] === '1234567890'));
    // A country on the list stays revoked, and Clarity keeps its own default.
    calls = await visit({ country: 'FR' });
    assert.deepEqual(consent(calls), ['revoke']);
    assert.deepEqual(clarity(calls), []);
    // A European time zone stays revoked whatever the country.
    calls = await visit({ timezoneId: 'Europe/Paris', country: 'US' });
    assert.deepEqual(consent(calls), ['revoke']);
    // A saved choice decides from the start.
    calls = await visit({ timezoneId: 'Europe/Paris', cookie: { analytics: false, advertising: true } });
    assert.deepEqual(consent(calls), ['grant']);
    assert.deepEqual(clarity(calls), [{ ad_Storage: 'granted', analytics_Storage: 'denied' }]);
    calls = await visit({ cookie: { analytics: true, advertising: false } });
    assert.deepEqual(consent(calls), ['revoke']);
    // A WhatsApp click is one Contact event.
    calls = await visit({ click: true });
    assert.deepEqual(calls.fbq.filter((args) => args[0] === 'track').map((args) => args[1]), ['PageView', 'Contact']);
    // Granted in place, the pixel sends what it held: nothing is kept for a later page.
    assert.equal(calls.pending, null);
    // Accepting reloads the page: the grant is left to the reloaded page, so the held PageView is not released first and
    // sent again after the reload.
    {
      const context = await browser.newContext({ timezoneId: 'Europe/Paris' });
      await context.route(/connect\.facebook\.net|clarity\.ms/, (route) => route.fulfill({ status: 200, body: '' }));
      await context.route('https://public-api.wordpress.com/geo/', (route) => route.fulfill({ status: 200, contentType: 'application/json', body: '{"country_short":"FR"}' }));
      const page = await context.newPage();
      await page.goto(`${origin}/?mode=confirmed`);
      await page.waitForFunction(() => window.ready === true);
      await page.waitForSelector('[data-bl-consent-banner]:not([hidden])');
      // A WhatsApp click before the choice: the revoked pixel holds the Contact, and it is kept for the visit.
      await page.evaluate(() => document.getElementById('wa').addEventListener('click', (event) => event.preventDefault()));
      await page.click('#wa');
      assert.deepEqual(JSON.parse(await page.evaluate(() => sessionStorage.getItem('bl_meta_pending'))).map((entry) => entry.slice(0, 2)), [['Contact', { content_name: 'whatsapp_click' }]]);
      await page.evaluate(() => {
        const real = window.fbq;
        window.fbq = function (...args) { sessionStorage.setItem('fbq_log', JSON.stringify([...JSON.parse(sessionStorage.getItem('fbq_log') || '[]'), args])); return real.apply(this, args); };
      });
      await Promise.all([page.waitForNavigation(), page.click('[data-bl-consent="accept"]')]);
      await page.waitForFunction(() => window.ready === true);
      const before = await page.evaluate(() => JSON.parse(sessionStorage.getItem('fbq_log') || '[]'));
      assert.deepEqual(before, [], 'pixel told before the reload: ' + JSON.stringify(before));
      assert.deepEqual(await page.evaluate(() => window.fbq.queue.filter((args) => args[0] === 'consent').map((args) => args[1])), ['grant']);
      // The reloaded page starts granted and reports the held Contact once, after its single PageView.
      assert.deepEqual(await page.evaluate(() => window.fbq.queue.filter((args) => args[0] === 'track').map((args) => args[1])), ['PageView', 'Contact']);
      assert.equal(await page.evaluate(() => sessionStorage.getItem('bl_meta_pending')), null);
      await page.reload();
      await page.waitForFunction(() => window.ready === true);
      assert.deepEqual(await page.evaluate(() => window.fbq.queue.filter((args) => args[0] === 'track').map((args) => args[1])), ['PageView']);
      // Withdrawing advertising revokes at once, before the reload.
      await page.evaluate(() => {
        sessionStorage.removeItem('fbq_log');
        const real = window.fbq;
        window.fbq = function (...args) { sessionStorage.setItem('fbq_log', JSON.stringify([...JSON.parse(sessionStorage.getItem('fbq_log') || '[]'), args])); return real.apply(this, args); };
      });
      await Promise.all([page.waitForNavigation(), page.evaluate(() => { document.querySelector('[data-bl-consent="reject"]').click(); })]);
      await page.waitForFunction(() => window.ready === true);
      assert.deepEqual(await page.evaluate(() => JSON.parse(sessionStorage.getItem('fbq_log') || '[]')), [['consent', 'revoke']]);
      // Refused: a Contact from now on is never kept, so accepting later cannot send it.
      await page.evaluate(() => document.getElementById('wa').addEventListener('click', (event) => event.preventDefault()));
      await page.click('#wa');
      assert.equal(await page.evaluate(() => sessionStorage.getItem('bl_meta_pending')), null);
      await Promise.all([page.waitForNavigation(), page.evaluate(() => { document.querySelector('[data-bl-consent="accept"]').click(); })]);
      await page.waitForFunction(() => window.ready === true);
      assert.deepEqual(await page.evaluate(() => window.fbq.queue.filter((args) => args[0] === 'track').map((args) => args[1])), ['PageView']);
      await context.close();
    }
    // A Contact on a page left before the country was known is kept, and the next page reports it once that page is granted.
    {
      const context = await browser.newContext({ timezoneId: 'America/New_York' });
      await context.route(/connect\.facebook\.net|clarity\.ms/, (route) => route.fulfill({ status: 200, body: '' }));
      let slow = true;
      await context.route('https://public-api.wordpress.com/geo/', async (route) => {
        if (slow) await new Promise((resolve) => setTimeout(resolve, 3000));
        await route.fulfill({ status: 200, contentType: 'application/json', body: '{"country_short":"US"}' }).catch(() => {});
      });
      const page = await context.newPage();
      await page.goto(`${origin}/?mode=confirmed`);
      await page.waitForFunction(() => window.ready === true);
      await page.evaluate(() => document.getElementById('wa').addEventListener('click', (event) => event.preventDefault()));
      await page.click('#wa');
      assert.equal(JSON.parse(await page.evaluate(() => sessionStorage.getItem('bl_meta_pending'))).length, 1);
      slow = false;
      await page.goto(`${origin}/?mode=confirmed&next=1`);
      await page.waitForFunction(() => window.ready === true);
      await page.waitForFunction(() => window.blMetaGranted === true);
      assert.deepEqual(await page.evaluate(() => window.fbq.queue.filter((args) => args[0] === 'track').map((args) => args[1])), ['PageView', 'Contact']);
      assert.equal(await page.evaluate(() => sessionStorage.getItem('bl_meta_pending')), null);
      await context.close();
    }
    // A banner that asks everyone (no region list): Clarity is denied until a choice, wherever the visitor is.
    calls = await visit({ mode: 'everyone' });
    assert.deepEqual(consent(calls), ['revoke']);
    assert.deepEqual(clarity(calls), [{ ad_Storage: 'denied', analytics_Storage: 'denied' }]);
    // Unconfirmed defaults: nothing before a choice, then only the agreed category's tag.
    calls = await visit({ mode: 'unconfirmed' });
    assert.equal(calls.fbq, null);
    assert.equal(calls.clarity, null);
    calls = await visit({ mode: 'unconfirmed', cookie: { analytics: true, advertising: false } });
    assert.equal(calls.fbq, null);
    assert.deepEqual(clarity(calls), [{ ad_Storage: 'denied', analytics_Storage: 'granted' }]);
    console.log('ok');
  } finally {
    await browser.close();
    server.close();
  }
})().catch((error) => { console.error(error); process.exit(1); });
