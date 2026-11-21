(function () {
    'use strict';
    const script = document.currentScript;
    const loginUrls = {
        user: script?.dataset.loginUser || '/user/login',
        restaurant: script?.dataset.loginRestaurant || '/restaurant/login',
        admin: script?.dataset.loginAdmin || '/admin/login'
    };
    let redirecting = false;
    function section(url) {
        try {
            const parts = new URL(url || location.href, location.href).pathname.split('/').filter(Boolean);
            const role = parts[0] === 'account' ? parts[1] : parts[0];
            return role === 'admin' || role === 'restaurant' ? role : 'user';
        } catch (_) { return 'user'; }
    }
    function redirect(status, data, url, responseUrl) {
        if (![401, 419].includes(status) && !(status === 403 && data?.auth_required)) return false;
        if (redirecting) return true;
        const fallback = loginUrls[section(url)];
        let target = fallback;
        try {
            const candidate = new URL(data?.redirect || responseUrl || fallback, location.origin);
            if (candidate.origin === location.origin && /\/(?:user|restaurant|admin)\/login$/.test(candidate.pathname)) target = candidate.href;
        } catch (_) { /* Use the configured login page. */ }
        redirecting = true;
        location.assign(target);
        return true;
    }
    function feedback(status) {
        if (![0, 403, 404, 429].includes(status) && status < 500) return;
        let box = document.getElementById('request-feedback');
        if (!box) {
            box = document.createElement('div');
            box.id = 'request-feedback'; box.className = 'request-feedback'; box.setAttribute('role', 'alert');
            const text = document.createElement('span'); text.dataset.feedbackText = '1';
            const close = document.createElement('button'); close.type = 'button'; close.setAttribute('aria-label', 'বার্তা বন্ধ করুন'); close.textContent = '×';
            close.addEventListener('click', () => box.remove()); box.append(text, close); document.body.append(box);
        }
        box.querySelector('[data-feedback-text]').textContent = status === 429 ? 'অনুরোধ বেশি হয়েছে। কিছুক্ষণ পরে আবার চেষ্টা করুন।'
            : status === 403 ? 'এই কাজটি করার অনুমতি নেই। নিজের প্যানেল থেকে আবার চেষ্টা করুন।'
            : status === 0 ? 'সংযোগ পাওয়া যাচ্ছে না। ইন্টারনেট সংযোগ দেখে আবার চেষ্টা করুন।'
            : 'তথ্য আনা যাচ্ছে না। একটু পরে পেজটি আবার খুলুন।';
    }
    function handle(xhr, url) {
        if (!xhr || xhr.statusText === 'abort') return false;
        try { if (new URL(url || location.href, location.href).origin !== location.origin) return false; } catch (_) { return false; }
        if (redirect(xhr.status, xhr.responseJSON, url, xhr.getResponseHeader?.('X-Login-Url'))) return true;
        feedback(xhr.status); return false;
    }
    const $ = window.jQuery;
    function configureTables() {
        if ($?.fn?.dataTable?.ext) {
            $.fn.dataTable.ext.errMode = function (settings) {
                if (settings.jqXHR && settings.jqXHR.status !== 200) handle(settings.jqXHR, settings.ajax?.url || settings.sAjaxSource);
                else feedback(500);
            };
        }
    }
    if ($) {
        $.ajaxPrefilter(function (options) {
            configureTables();
            const previous = options.error;
            options.error = function (xhr, status, error) {
                if (handle(xhr, options.url)) return;
                if (typeof previous === 'function') previous.call(this, xhr, status, error);
                else if (Array.isArray(previous)) previous.forEach(fn => { if (typeof fn === 'function') fn.call(this, xhr, status, error); });
            };
        });
        $(document).on('ajaxError.khabarchaiSession', function (_, xhr, settings) { handle(xhr, settings?.url); });
        $(document).on('xhr.dt.khabarchaiSession', function (_, settings, json, xhr) {
            if (xhr && xhr.status >= 400) { handle(xhr, settings.ajax?.url || settings.sAjaxSource); return true; }
        });
        configureTables();
    }
    if (window.fetch) {
        const originalFetch = window.fetch.bind(window);
        window.fetch = function (input, options) {
            return originalFetch(input, options).then(async function (response) {
                const url = typeof input === 'string' || input instanceof URL ? String(input) : input.url;
                try {
                    if (new URL(url, location.href).origin !== location.origin) return response;
                    if (response.redirected && /\/(?:user|restaurant|admin)\/login(?:\?|$)/.test(response.url)) {
                        redirect(401, {redirect: response.url}, url);
                    }
                    if ([401, 403, 419].includes(response.status)) {
                        const data = await response.clone().json().catch(() => null);
                        redirect(response.status, data, url, response.headers.get('X-Login-Url'));
                    }
                } catch (_) { /* Preserve the caller's original response. */ }
                return response;
            });
        };
    }
    document.addEventListener('DOMContentLoaded', configureTables);
})();
