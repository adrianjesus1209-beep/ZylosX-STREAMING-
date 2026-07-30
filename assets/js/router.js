/**
 * ZylosX — Lightweight AJAX Router
 * Intercepts internal navigation so only the <main> area reloads
 * instead of the full page. Gives a fast, smooth SPA-like feel.
 */
(function () {
    'use strict';

    const MAIN = document.getElementById('main-content');
    const BAR = document.getElementById('top-progress-bar');

    // Pages that must always do a full reload (they have special <head> deps)
    const FULL_RELOAD_PAGES = ['profile', 'home', ''];

    // ─── Progress Bar helpers ─────────────────────────────────────────────────
    let barTimer = null;

    function barStart() {
        if (!BAR) return;
        clearTimeout(barTimer);
        BAR.style.display = 'block';
        BAR.style.opacity = '1';
        BAR.style.width = '0%';
        BAR.style.transition = 'width 0.15s ease';
        // Quickly jump to 30 % to show activity
        requestAnimationFrame(() => {
            BAR.style.width = '30%';
        });
    }

    function barProgress(pct) {
        if (!BAR) return;
        BAR.style.transition = 'width 0.2s ease';
        BAR.style.width = pct + '%';
    }

    function barDone() {
        if (!BAR) return;
        barProgress(100);
        barTimer = setTimeout(() => {
            BAR.style.opacity = '0';
            setTimeout(() => {
                BAR.style.width = '0%';
                BAR.style.display = 'none';
            }, 400);
        }, 250);
    }

    // ─── Main content fade helpers ────────────────────────────────────────────
    function fadeOut(el, duration) {
        return new Promise(resolve => {
            el.style.transition = `opacity ${duration}ms ease`;
            el.style.opacity = '0';
            setTimeout(resolve, duration);
        });
    }

    function fadeIn(el, duration) {
        el.style.transition = 'none';
        el.style.opacity = '0';
        el.classList.remove('ajax-ready');
        // Force reflow so the transition kicks in
        el.offsetHeight; // eslint-disable-line no-unused-expressions
        el.style.transition = `opacity ${duration}ms ease`;
        el.style.opacity = '1';
        // Add class so CSS knows it's an AJAX load (no slide animation)
        el.classList.add('ajax-ready');
    }

    // ─── Nav state sync ───────────────────────────────────────────────────────
    function syncNavActive(page) {
        // Remove .active from nav buttons
        document.querySelectorAll('.nav-btn').forEach(btn => {
            btn.classList.remove('active');
        });

        const map = {
            schedule: 'nav-horario',
            catalog: 'nav-catalogo',
        };

        if (map[page]) {
            const btn = document.getElementById(map[page]);
            if (btn) btn.classList.add('active');
        }
    }

    // ─── Re-runs page-specific init scripts ──────────────────────────────────
    function reinitPage(page) {
        // Swiper — only on home
        if (page === 'home' || page === '' || page === undefined) {
            if (window.swiperInit) window.swiperInit();
        }

        // Re-run any inline <script> tags that were injected into main
        if (!MAIN) return;
        MAIN.querySelectorAll('script').forEach(oldScript => {
            const newScript = document.createElement('script');
            if (oldScript.src) {
                newScript.src = oldScript.src;
            } else {
                newScript.textContent = oldScript.textContent;
            }
            oldScript.parentNode.replaceChild(newScript, oldScript);
        });
    }

    // ─── Core navigate function ───────────────────────────────────────────────
    let isNavigating = false;

    async function navigate(url, pushState = true) {
        if (isNavigating) return;

        // Parse the page param from the URL
        const urlObj = new URL(url, location.origin);
        const page = urlObj.searchParams.get('page') || 'home';

        // Some pages need full reload (e.g. profile loads Cropper.js in <head>)
        if (FULL_RELOAD_PAGES.includes(page)) {
            location.href = url;
            return;
        }

        isNavigating = true;
        barStart();

        // Fade out current content quickly
        if (MAIN) await fadeOut(MAIN, 100);

        barProgress(60);

        try {
            const resp = await fetch(url, {
                headers: { 'X-Requested-With': 'ZylosAjax' }
            });

            if (!resp.ok) throw new Error('HTTP ' + resp.status);

            const html = await resp.text();
            const parser = new DOMParser();
            const doc = parser.parseFromString(html, 'text/html');
            const newMain = doc.getElementById('main-content');

            if (!newMain) throw new Error('No main-content found');

            // Swap content
            if (MAIN) {
                MAIN.innerHTML = newMain.innerHTML;
            }

            // Update page title
            const newTitle = doc.querySelector('title');
            if (newTitle) document.title = newTitle.textContent;

            // Push URL to browser history
            if (pushState) {
                history.pushState({ url }, '', url);
            }

            // Sync nav active state
            syncNavActive(page);

            // Re-run page scripts
            reinitPage(page);

            // Scroll to top smoothly
            window.scrollTo({ top: 0, behavior: 'smooth' });

            barProgress(90);
            barDone();

            // Fade in new content
            if (MAIN) fadeIn(MAIN, 200);

        } catch (err) {
            // On any error, fall back to full navigation
            console.warn('[ZylosRouter] Ajax nav failed, falling back:', err);
            location.href = url;
        } finally {
            isNavigating = false;
        }
    }

    // ─── Click interceptor ────────────────────────────────────────────────────
    function shouldIntercept(anchor) {
        // Must be a real anchor with an href
        if (!anchor || !anchor.href) return false;
        // Same origin only
        if (anchor.origin !== location.origin) return false;
        // Must point to index.php or just the root
        const path = anchor.pathname;
        if (!path.endsWith('index.php') && path !== '/' && !path.endsWith('/ZylosX/')) return false;
        // Don't intercept targets like _blank
        if (anchor.target && anchor.target !== '_self') return false;
        // Don't intercept if it has data-no-ajax
        if (anchor.dataset.noAjax !== undefined) return false;
        // Don't intercept logout or admin
        const href = anchor.href;
        if (href.includes('logout') || href.includes('admin/')) return false;
        return true;
    }

    document.addEventListener('click', function (e) {
        // Find the nearest anchor
        const anchor = e.target.closest('a');
        if (!anchor) return;
        if (!shouldIntercept(anchor)) return;

        e.preventDefault();
        navigate(anchor.href);
    }, { passive: false });

    // Intercept onclick="location.href=..." style nav buttons
    // We patch the two main nav buttons to use navigate() instead
    function patchNavButton(id, url) {
        const btn = document.getElementById(id);
        if (!btn) return;
        btn.removeAttribute('onclick');
        btn.addEventListener('click', () => navigate(url));
    }

    document.addEventListener('DOMContentLoaded', () => {
        patchNavButton('nav-horario', 'index.php?page=schedule');
        patchNavButton('nav-catalogo', 'index.php?page=catalog');
    });

    // ─── Browser back/forward ─────────────────────────────────────────────────
    window.addEventListener('popstate', function (e) {
        const url = e.state && e.state.url ? e.state.url : location.href;

        // Check if the destination needs a full reload
        const urlObj = new URL(url, location.origin);
        const page = urlObj.searchParams.get('page') || 'home';

        if (FULL_RELOAD_PAGES.includes(page)) {
            // Use location.replace so it doesn't add a duplicate history entry
            location.replace(url);
            return;
        }

        navigate(url, false);
    });

    // Save initial state so back button works from any nav
    history.replaceState({ url: location.href }, '', location.href);

    // Expose for external use (e.g. search redirect)
    window.zylosNavigate = navigate;

})();
