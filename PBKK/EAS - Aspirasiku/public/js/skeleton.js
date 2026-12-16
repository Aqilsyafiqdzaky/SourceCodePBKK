(() => {
    const root = document.documentElement;
    const prefersReducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    let revealed = false;

    const revealContent = () => {
        if (revealed) {
            root.classList.remove('is-skeleton-loading');
            return;
        }
        revealed = true;
        root.classList.remove('is-skeleton-loading');
        const content = document.querySelector('[data-page-content]');
        if (content && !prefersReducedMotion) {
            content.classList.add('is-revealed');
        }
    };

    if (root.classList.contains('is-skeleton-loading')) {
        const delay = prefersReducedMotion ? 0 : 260;
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', () => window.setTimeout(revealContent, delay), { once: true });
        } else {
            window.setTimeout(revealContent, delay);
        }
        window.setTimeout(revealContent, 1200);
    }

    window.addEventListener('pageshow', () => {
        root.classList.remove('is-skeleton-loading');
    });

    const showSkeletonForNavigation = () => {
        if (prefersReducedMotion || !document.querySelector('[data-page-skeleton]')) {
            return;
        }
        revealed = false;
        const content = document.querySelector('[data-page-content]');
        if (content) {
            content.classList.remove('is-revealed');
        }
        root.classList.add('is-skeleton-loading');
    };

    document.addEventListener('click', (event) => {
        if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
            return;
        }
        const link = event.target.closest('a[href]');
        if (!link) {
            return;
        }
        const rawHref = link.getAttribute('href') || '';
        if (
            rawHref.startsWith('#') ||
            rawHref.startsWith('mailto:') ||
            rawHref.startsWith('tel:') ||
            link.hasAttribute('download') ||
            (link.target && link.target !== '_self')
        ) {
            return;
        }

        let targetUrl;
        try {
            targetUrl = new URL(link.href, window.location.origin);
        } catch {
            return;
        }

        if (targetUrl.origin !== window.location.origin) {
            return;
        }
        if (targetUrl.pathname.startsWith('/bukti/') || targetUrl.pathname.startsWith('/riwayat-bukti/')) {
            return;
        }
        if (targetUrl.pathname === window.location.pathname && targetUrl.search === window.location.search && targetUrl.hash) {
            return;
        }

        showSkeletonForNavigation();
    });

    document.addEventListener('submit', (event) => {
        if (event.defaultPrevented) {
            return;
        }
        const form = event.target;
        if (!(form instanceof HTMLFormElement)) {
            return;
        }
        if ((form.method || 'get').toLowerCase() === 'get') {
            showSkeletonForNavigation();
        }
    });
})();
