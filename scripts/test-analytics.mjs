// Run with node scripts/test-analytics.mjs. Script tags are recorded, never fetched.
import assert from 'node:assert/strict';
import { cpSync, mkdtempSync, readFileSync, readdirSync, rmSync, writeFileSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join } from 'node:path';
import { fileURLToPath } from 'node:url';
import { execFileSync } from 'node:child_process';
import { test } from 'node:test';
import { Script } from 'node:vm';

const source = new URL('../docker/analytics/analytics.js', import.meta.url);
const script = new Script(readFileSync(source, 'utf8'), { filename: 'analytics.js' });
const id = 'G-TEST012345';
const production = 'https://www.phinix.media/';

function element() {
    const listeners = {};
    return {
        hidden: true,
        setAttribute(name, value) { this[name] = value; },
        addEventListener(type, handler) { (listeners[type] ??= []).push(handler); },
        emit(type, event) {
            for (const handler of listeners[type] ?? []) handler(event);
        },
        click(target = this) { this.emit('click', { target }); },
        focus() {},
    };
}

function visit({ url = production, measurementId = id, container = 'GTM-TEST0123', saved = new Map(), blocked = false } = {}) {
    const panel = element(), accept = element(), reject = element(), settings = element();
    panel.dataset = { phinixAnalytics: measurementId, analyticsContainer: container };
    const elements = {
        '[data-phinix-analytics]': panel,
        '[data-analytics-accept]': accept,
        '[data-analytics-reject]': reject,
        '[data-analytics-settings]': settings,
    };
    const scripts = [], cookieWrites = [];
    const location = new URL(url);
    location.reload = () => { location.reloaded = true; };
    const document = {
        ...element(),
        referrer: 'https://other.example/?private=1',
        querySelector: selector => elements[selector],
        createElement: element,
        head: { appendChild: tag => scripts.push(tag) },
        set cookie(value) { cookieWrites.push(value); },
    };
    const window = { ...element(), location, document, URL };
    window.window = window;
    Object.defineProperty(window, 'localStorage', {
        get() {
            if (blocked) throw new Error('Storage disabled');
            return {
                getItem: key => saved.get(key) ?? null,
                setItem: (key, value) => saved.set(key, value),
                removeItem: key => saved.delete(key),
            };
        },
    });
    script.runInNewContext(window, { timeout: 1000 });
    function link(href) {
        const anchor = new URL(href);
        document.click({ closest: selector => selector === 'a[href]' ? anchor : null });
    }
    const calls = type => Array.from(window.dataLayer ?? []).filter(entry => entry[0] === type);
    return { window, scripts, cookieWrites, panel, accept, reject, settings, saved, link, calls };
}

function checkTag(page, expected = 'GTM-TEST0123') {
    assert.equal(page.scripts.length, 1);
    const src = new URL(page.scripts[0].src);
    assert.equal(src.origin + src.pathname, 'https://www.googletagmanager.com/gtm.js');
    assert.equal(src.searchParams.get('id'), expected);
    assert.equal(page.calls('config').length, 0);
    assert.deepEqual(Array.from(page.window.dataLayer, item => item[0]).slice(0, 4),
        ['consent', 'consent', 'set', 'js']);
    assert.equal(page.calls('js').length, 1);
}

test('No requests or events before consent, after refusal, or on revisiting', () => {
    const page = visit();
    assert.equal(page.panel.hidden, false);
    assert.equal(page.scripts.length, 0);
    page.link('tel:+4912345678');
    page.reject.click();
    page.link('mailto:private@example.org');
    assert.equal(page.calls('event').length, 0);
    assert.equal(page.scripts.length, 0);
    const next = visit({ saved: page.saved });
    assert.equal(next.panel.hidden, true);
    assert.equal(next.scripts.length, 0);
    next.settings.click();
    assert.equal(next.panel.hidden, false);
    next.accept.click();
    checkTag(next);
});

test('Consent persists and the tag is configured only once per page', () => {
    const page = visit({ url: 'https://phinix.media/' });
    page.accept.click();
    assert.equal(page.panel.hidden, true);
    page.settings.click();
    page.accept.click();
    checkTag(page);
    const next = visit({ saved: page.saved, url: 'https://phinix.media/news/' });
    assert.equal(next.panel.hidden, true);
    checkTag(next);
});

test('Only analytics is granted and private URL components are omitted', () => {
    const page = visit({ url: production + 'news/?private=1#private' });
    page.accept.click();
    checkTag(page);
    const [initial, updated] = page.calls('consent');
    assert.equal(initial[1], 'default');
    assert.equal(initial[2].analytics_storage, 'denied');
    assert.equal(updated[1], 'update');
    assert.equal(updated[2].analytics_storage, 'granted');
    for (const key of ['ad_storage', 'ad_user_data', 'ad_personalization']) {
        assert.equal(initial[2][key], 'denied');
        assert.equal(updated[2][key] ?? initial[2][key], 'denied');
    }
    const config = page.calls('set')[0][1];
    assert.equal(config.allow_google_signals, false);
    assert.equal(config.allow_ad_personalization_signals, false);
    assert.equal(config.page_location, production + 'news/');
    assert.equal(config.page_referrer, 'https://other.example');
});

test('Contact clicks report only a method and stop on withdrawal', () => {
    const page = visit();
    page.accept.click();
    page.link('tel:+4912345678');
    page.link('mailto:private@example.org?subject=private');
    page.link('https://wa.me/4912345678?text=private');
    page.link('https://wa.me.example.org/');
    page.link(production + 'news/');
    const events = page.calls('event').map(entry => [entry[1], { ...entry[2] }]);
    assert.deepEqual(events, ['phone', 'email', 'whatsapp'].map(method => ['contact_click', { method, send_to: id }]));
    page.settings.click();
    page.reject.click();
    page.link('tel:+4912345678');
    assert.equal(page.calls('event').length, 3);
    assert.equal(page.window['ga-disable-' + id], true);
    assert.equal(page.window.location.reloaded, true);
    assert.equal(page.calls('consent').at(-1)[2].analytics_storage, 'denied');
    assert.ok(page.cookieWrites.some(item => item.startsWith('_ga=')));
    assert.ok(page.cookieWrites.some(item => item.startsWith('_ga_TEST012345=')));
    assert.ok(page.cookieWrites.every(item => /^_ga(_TEST012345)?=; Max-Age=0;/.test(item)));
    assert.equal(visit({ saved: page.saved }).scripts.length, 0);
});

test('Preview, lookalike domains, HTTP and invalid IDs cannot load Google', () => {
    const page = visit();
    page.accept.click();
    for (const options of [
        { url: 'https://example.chatgpt.site/' },
        { url: 'https://phinix.media.example.org/' },
        { url: 'http://www.phinix.media/' },
        { measurementId: '' },
        { measurementId: 'G-123456&test=bad' },
        { container: 'GTM-ab&other' },
    ]) {
        const next = visit({ ...options, saved: new Map(page.saved) });
        next.accept.click();
        assert.equal(next.scripts.length, 0);
        assert.equal(next.panel.hidden, true);
    }
});

test('The Google-only variant still loads a single tag after consent', () => {
    const page = visit({ container: '' });
    assert.equal(page.scripts.length, 0);
    page.accept.click();
    checkTag(page, id);
});

test('Blocked local storage never implies consent', () => {
    const page = visit({ blocked: true });
    assert.equal(page.scripts.length, 0);
    page.reject.click();
    assert.equal(page.scripts.length, 0);
});

test('Withdrawals in other tabs and expired consent on history restoration stop tracking', () => {
    const page = visit();
    page.accept.click();
    const other = visit({ saved: page.saved });
    const [key] = page.saved.keys();
    other.settings.click();
    other.reject.click();
    page.window.emit('storage', { key });
    assert.equal(page.window['ga-disable-' + id], true);
    const restored = visit();
    restored.accept.click();
    restored.saved.set(key, JSON.stringify({ allowed: true, until: Date.now() - 1 }));
    restored.window.emit('pageshow', { persisted: true });
    assert.equal(restored.window['ga-disable-' + id], true);
    assert.equal(visit({ saved: restored.saved }).scripts.length, 0);
});

test('Production build is opt-in and fails closed if the privacy text changes', t => {
    const dir = mkdtempSync(join(tmpdir(), 'phinix-analytics-'));
    t.after(() => rmSync(dir, { recursive: true, force: true }));
    const exportDir = new URL('../dist-production/', import.meta.url);
    const installer = fileURLToPath(new URL('../docker/analytics/install.sh', import.meta.url));
    const build = (value, container = 'GTM-TEST0123') => execFileSync('sh', [installer, dir], {
        env: { ...process.env, PHINIX_GA4_ID: value, PHINIX_GTM_ID: container }, stdio: 'pipe'
    });
    const read = path => readFileSync(join(dir, path), 'utf8');
    cpSync(exportDir, dir, { recursive: true });
    const home = read('index.html');
    build('');
    assert.equal(read('index.html'), home);
    assert.throws(() => build('G-1234567">'));
    assert.throws(() => build(id, 'GTM-TEST0123&bad'));
    build(id);
    for (const path of ['index.html', 'datenschutz/index.html', 'digital-signage/index.html']) {
        const html = read(path);
        assert.equal(html.split('data-phinix-analytics="' + id + '"').length, 2);
        assert.match(html, /data-analytics-settings/);
        assert.match(html, /data-analytics-container="GTM-TEST0123"/);
        assert.doesNotMatch(html, /googletagmanager|google-analytics\.com/);
        const assets = [...html.matchAll(/(?:src|href)="\/(analytics-\d+\.(?:css|js))"/g)];
        assert.equal(assets.length, 2);
        for (const [, asset] of assets) assert.ok(read(asset).length > 0);
    }
    assert.doesNotMatch(read('404.html'), /data-phinix-analytics/);
    assert.match(read('datenschutz/index.html'), /id="statistik"/);
    assert.doesNotMatch(read('datenschutz/index.html'), /keine Analyse-/);
    cpSync(exportDir, dir, { recursive: true });
    writeFileSync(join(dir, 'datenschutz/index.html'), home);
    assert.throws(() => build(id));
});

test('A clean main checkout measures each public content page once after consent', t => {
    const dir = mkdtempSync(join(tmpdir(), 'phinix-main-'));
    t.after(() => rmSync(dir, { recursive: true, force: true }));
    const repo = fileURLToPath(new URL('../', import.meta.url));
    const read = path => readFileSync(join(repo, path), 'utf8');
    const args = Object.fromEntries([...read('Dockerfile').matchAll(/^ARG (PHINIX_G[A-Z0-9_]+)="([^"]+)"$/gm)]
        .map(([, key, value]) => [key, value]));
    assert.match(args.PHINIX_GA4_ID, /^G-[A-Z0-9]+$/);
    assert.match(args.PHINIX_GTM_ID, /^GTM-[A-Z0-9]+$/);
    for (const [key, value] of Object.entries(args)) {
        assert.ok(read('docker-compose.yml').includes(key + ': "${' + key + '-' + value + '}"'));
    }
    cpSync(join(repo, 'dist-production'), dir, { recursive: true });
    execFileSync('sh', [join(repo, 'docker/analytics/install.sh'), dir], { env: { ...process.env, ...args } });
    for (const file of readdirSync(dir, { recursive: true }).filter(path => path.endsWith('.html'))) {
        const html = readFileSync(join(dir, file), 'utf8');
        const shouldMeasure = file !== '404.html' && !html.includes('http-equiv="refresh"');
        const count = marker => html.split(marker).length - 1;
        assert.equal(count('data-phinix-analytics="' + args.PHINIX_GA4_ID + '"'), Number(shouldMeasure), file);
        assert.equal(count('data-analytics-container="' + args.PHINIX_GTM_ID + '"'), Number(shouldMeasure), file);
        assert.equal(count('data-analytics-settings'), Number(shouldMeasure), file);
        assert.equal(count('name="business-profile-verification"'), Number(file === 'index.html'), file);
        assert.doesNotMatch(html, /googletagmanager\.com|google-analytics\.com/);
    }
    assert.doesNotMatch(read('dist/index.html'), /data-phinix-analytics|business-profile-verification/);
});
