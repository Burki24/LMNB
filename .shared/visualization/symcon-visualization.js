(function () {
    'use strict';

    const API_NAME = 'SymconVisualization';
    const LIGHT_CLASS = 'sv-theme-light';
    const DARK_CLASS = 'sv-theme-dark';
    const AUTO_CLASS = 'sv-theme-auto';
    const OBSERVED_ATTRIBUTES = ['class', 'style', 'data-theme', 'data-color-scheme', 'data-mode'];

    function normalizedTheme(value) {
        if (typeof value !== 'string') {
            return null;
        }

        const normalized = value.trim().toLowerCase();
        return normalized === 'light' || normalized === 'dark' ? normalized : null;
    }

    function configuration() {
        const value = window.SYMC_VISUALIZATION_CONFIG;
        return value && typeof value === 'object' ? value : {};
    }

    function configuredTheme() {
        return normalizedTheme(configuration().theme);
    }

    function colorComponents(value) {
        if (typeof value !== 'string') {
            return null;
        }

        const components = value.match(/[\d.]+/g);
        if (!components || components.length < 3) {
            return null;
        }

        const values = components.slice(0, 3).map(Number);
        return values.every(Number.isFinite) ? values : null;
    }

    function themeFromContentColor() {
        if (!document.body) {
            return null;
        }

        const bodyStyle = getComputedStyle(document.body);
        const rootStyle = getComputedStyle(document.documentElement);
        const suppliedColor = bodyStyle.getPropertyValue('--content-color').trim()
            || rootStyle.getPropertyValue('--content-color').trim();

        if (suppliedColor === '') {
            return null;
        }

        const probe = document.createElement('span');
        probe.setAttribute('aria-hidden', 'true');
        probe.style.position = 'fixed';
        probe.style.width = '0';
        probe.style.height = '0';
        probe.style.overflow = 'hidden';
        probe.style.visibility = 'hidden';
        probe.style.pointerEvents = 'none';
        probe.style.color = 'var(--content-color)';
        document.body.appendChild(probe);

        const resolvedColor = getComputedStyle(probe).color;
        probe.remove();

        const components = colorComponents(resolvedColor);
        if (components === null) {
            return null;
        }

        const luminance = (299 * components[0] + 587 * components[1] + 114 * components[2]) / 1000;

        return {
            theme: luminance < 128 ? 'light' : 'dark',
            source: 'symcon-content-color',
            resolvedColor,
            luminance
        };
    }

    function detectTheme() {
        const configured = configuredTheme();
        if (configured !== null) {
            return {theme: configured, source: 'configuration'};
        }

        const detected = themeFromContentColor();
        if (detected !== null) {
            return detected;
        }

        // The Symcon design is independent from the browser or operating-system
        // preference. A deterministic light fallback is safer than guessing from
        // prefers-color-scheme inside an isolated Web Content frame.
        return {theme: 'light', source: 'safe-fallback'};
    }

    function applyTheme(result) {
        const root = document.documentElement;
        const theme = result && result.theme === 'dark' ? 'dark' : 'light';
        const automatic = !result || result.source !== 'configuration';

        root.classList.toggle(DARK_CLASS, theme === 'dark');
        root.classList.toggle(LIGHT_CLASS, theme === 'light');
        root.classList.toggle(AUTO_CLASS, automatic);
        root.style.colorScheme = theme;
        root.dataset.symconTheme = theme;
        root.dataset.symconThemeSource = result && typeof result.source === 'string'
            ? result.source
            : 'unknown';

        if (result && typeof result.resolvedColor === 'string') {
            root.dataset.symconContentColor = result.resolvedColor;
        } else {
            delete root.dataset.symconContentColor;
        }

        window.dispatchEvent(new CustomEvent('symcon-visualization-theme', {
            detail: {theme, source: root.dataset.symconThemeSource}
        }));

        return theme;
    }

    function refresh() {
        return applyTheme(detectTheme());
    }

    function observe() {
        if (typeof MutationObserver === 'function') {
            const observer = new MutationObserver(refresh);
            observer.observe(document.documentElement, {
                attributes: true,
                attributeFilter: OBSERVED_ATTRIBUTES
            });
            if (document.body) {
                observer.observe(document.body, {
                    attributes: true,
                    attributeFilter: OBSERVED_ATTRIBUTES
                });
            }
            window.symconVisualizationThemeObserver = observer;
        }

        for (const eventName of ['pageshow', 'focus']) {
            window.addEventListener(eventName, refresh);
        }

        for (const delay of [0, 50, 250, 1000, 2500]) {
            window.setTimeout(refresh, delay);
        }
    }

    const api = {
        version: '1.1.0',
        refresh,
        detectTheme,
        getTheme() {
            return document.documentElement.dataset.symconTheme || refresh();
        }
    };
    window[API_NAME] = api;

    const configured = configuredTheme();
    applyTheme(configured !== null
        ? {theme: configured, source: 'configuration'}
        : {theme: 'light', source: 'initial-fallback'});

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', () => {
            refresh();
            observe();
        }, {once: true});
    } else {
        refresh();
        observe();
    }
}());
