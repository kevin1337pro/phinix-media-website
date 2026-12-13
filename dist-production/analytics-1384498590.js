(() => {
    'use strict';
    const panel = document.querySelector('[data-phinix-analytics]');
    const id = panel?.dataset.phinixAnalytics;
    if (!/^G-[A-Z0-9]{6,16}$/.test(id) ||
        !['https://www.phinix.media', 'https://phinix.media'].includes(location.origin)) return;

    const container = panel.dataset.analyticsContainer;
    if (container && !/^GTM-[A-Z0-9]{6,16}$/.test(container)) return;
    const settings = document.querySelector('[data-analytics-settings]');
    const accept = document.querySelector('[data-analytics-accept]');
    const reject = document.querySelector('[data-analytics-reject]');
    if (!settings || !accept || !reject) return;

    const key = 'phinix.analytics.v2.' + id + '.' + (container || id);
    const duration = 180 * 86400;
    let active = false;
    let fromSettings = false;

    function choice() {
        try {
            const saved = JSON.parse(localStorage.getItem(key));
            if (saved && saved.until > Date.now() && typeof saved.allowed === 'boolean') {
                return saved.allowed;
            }
            if (saved) localStorage.removeItem(key);
        } catch { /* Without storage we ask again on the next page. */ }
        return null;
    }

    function start() {
        if (active) return;
        active = true;
        window.dataLayer = window.dataLayer || [];
        function gtag() { window.dataLayer.push(arguments); }
        window.gtag = gtag;
        gtag('consent', 'default', {
            ad_storage: 'denied', ad_user_data: 'denied',
            ad_personalization: 'denied', analytics_storage: 'denied'
        });
        gtag('consent', 'update', { analytics_storage: 'granted' });
        let referrer = '';
        try {
            const url = new URL(document.referrer);
            if (['https:', 'http:'].includes(url.protocol)) referrer = url.origin;
        } catch { /* Direct visit. */ }
        // Set parameters before the single Google tag initializes its linked destination.
        gtag('set', {
            allow_google_signals: false,
            allow_ad_personalization_signals: false,
            cookie_expires: duration, cookie_update: false,
            page_location: location.origin + location.pathname,
            page_referrer: referrer
        });
        gtag('js', new Date());
        const tag = document.createElement('script');
        tag.async = true;
        tag.src = 'https://www.googletagmanager.com/gtm.js?id=' + (container || id);
        document.head.appendChild(tag);
    }

    function stop() {
        if (!active) return;
        active = false;
        window['ga-disable-' + id] = true;
        window.gtag('consent', 'update', { analytics_storage: 'denied' });
        for (const name of ['_ga', '_ga_' + id.slice(2)]) {
            for (const domain of ['', '; Domain=phinix.media', '; Domain=' + location.hostname]) {
                document.cookie = name + '=; Max-Age=0; Path=/; Secure' + domain;
            }
        }
        // Unload the previously authorized Google script and its event handlers.
        location.reload();
    }

    function display(visible) {
        panel.hidden = !visible;
        settings.setAttribute('aria-expanded', String(visible));
        reject.textContent = active ? 'Widerrufen' : 'Ablehnen';
        accept.textContent = active ? 'Beibehalten' : 'Zustimmen';
    }

    function decide(allowed) {
        try {
            localStorage.setItem(key, JSON.stringify({ allowed, until: Date.now() + duration * 1000 }));
        } catch {
            // Do not leave an earlier opt-in in place if replacing it exceeds storage limits.
            try { localStorage.removeItem(key); } catch { /* Storage is unavailable. */ }
        }
        if (allowed) start();
        else stop();
        display(false);
        if (fromSettings) settings.focus();
        fromSettings = false;
    }

    settings.hidden = false;
    settings.addEventListener('click', () => {
        fromSettings = true;
        display(true);
        panel.focus();
    });
    accept.addEventListener('click', () => decide(true));
    reject.addEventListener('click', () => decide(false));
    window.addEventListener('storage', event => {
        if (event.key !== key && event.key !== null) return;
        const saved = choice();
        if (saved !== true) stop();
        display(saved === null);
    });
    window.addEventListener('pageshow', event => {
        if (event.persisted && active && choice() !== true) stop();
    });

    document.addEventListener('click', event => {
        if (!active) return;
        const link = event.target.closest?.('a[href]');
        if (!link) return;
        let method;
        if (link.protocol === 'tel:') method = 'phone';
        if (link.protocol === 'mailto:') method = 'email';
        if (link.protocol === 'https:' && link.hostname === 'wa.me') method = 'whatsapp';
        if (method) window.gtag('event', 'contact_click', { method, send_to: id });
    }, true);

    const saved = choice();
    if (saved === true) start();
    display(saved === null && location.pathname !== '/datenschutz/');
})();
