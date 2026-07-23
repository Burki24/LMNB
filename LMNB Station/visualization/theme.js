(function () {
    'use strict';

    const LIGHT_CLASS = 'lmnb-theme-light';
    const DARK_CLASS = 'lmnb-theme-dark';
    const AUTO_CLASS = 'lmnb-theme-auto';
    const OBSERVED_ATTRIBUTES = ['class', 'style', 'data-theme', 'data-color-scheme', 'data-mode'];

    function lmnbNormalizedTheme(value) {
        if (typeof value !== 'string') {
            return null;
        }

        const normalized = value.trim().toLowerCase();
        return normalized === 'light' || normalized === 'dark' ? normalized : null;
    }

    function lmnbConfiguredTheme() {
        return lmnbNormalizedTheme(window.LMNB_THEME_MODE);
    }

    function lmnbColorComponents(value) {
        if (typeof value !== 'string') {
            return null;
        }

        const components = value.match(/[\d.]+/g);
        if (!components || components.length < 3) {
            return null;
        }

        const red = Number(components[0]);
        const green = Number(components[1]);
        const blue = Number(components[2]);
        if (![red, green, blue].every(Number.isFinite)) {
            return null;
        }

        return [red, green, blue];
    }

    function lmnbThemeFromContentColor() {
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

        const components = lmnbColorComponents(resolvedColor);
        if (components === null) {
            return null;
        }

        const luminance = (299 * components[0] + 587 * components[1] + 114 * components[2]) / 1000;

        // Symcon supplies its foreground color. Dark text belongs to the light
        // tile design, while light text belongs to the dark tile design.
        return {
            theme: luminance < 128 ? 'light' : 'dark',
            source: 'symcon-content-color',
            resolvedColor,
            luminance
        };
    }

    function lmnbDetectSymconTheme() {
        const configured = lmnbConfiguredTheme();
        if (configured !== null) {
            return {theme: configured, source: 'configuration'};
        }

        const contentColorTheme = lmnbThemeFromContentColor();
        if (contentColorTheme !== null) {
            return contentColorTheme;
        }

        // Symcon's design is independent from the operating-system or browser
        // preference. If --content-color is unavailable, keep the deterministic
        // light fallback instead of guessing from prefers-color-scheme.
        return {theme: 'light', source: 'safe-fallback'};
    }

    function lmnbApplySymconTheme(result) {
        const root = document.documentElement;
        const normalized = result && result.theme === 'dark' ? 'dark' : 'light';
        const automatic = !result || result.source !== 'configuration';

        root.classList.toggle(DARK_CLASS, normalized === 'dark');
        root.classList.toggle(LIGHT_CLASS, normalized === 'light');
        root.classList.toggle(AUTO_CLASS, automatic);
        root.style.colorScheme = normalized;
        root.dataset.lmnbTheme = normalized;
        root.dataset.lmnbThemeSource = result && typeof result.source === 'string'
            ? result.source
            : 'unknown';

        if (result && typeof result.resolvedColor === 'string') {
            root.dataset.lmnbContentColor = result.resolvedColor;
        } else {
            delete root.dataset.lmnbContentColor;
        }
    }

    function lmnbSynchronizeSymconTheme() {
        lmnbApplySymconTheme(lmnbDetectSymconTheme());
    }

    function lmnbObserveSymconTheme() {
        if (typeof MutationObserver === 'function') {
            const observer = new MutationObserver(() => {
                lmnbSynchronizeSymconTheme();
            });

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

            window.lmnbThemeObserver = observer;
        }

        for (const eventName of ['pageshow', 'focus']) {
            window.addEventListener(eventName, lmnbSynchronizeSymconTheme);
        }

        for (const delay of [0, 50, 250, 1000, 2500]) {
            window.setTimeout(lmnbSynchronizeSymconTheme, delay);
        }
    }

    window.lmnbSynchronizeSymconTheme = lmnbSynchronizeSymconTheme;

    const configured = lmnbConfiguredTheme();
    lmnbApplySymconTheme(
        configured !== null
            ? {theme: configured, source: 'configuration'}
            : {theme: 'light', source: 'initial-fallback'}
    );

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', () => {
            lmnbSynchronizeSymconTheme();
            lmnbObserveSymconTheme();
        }, {once: true});
    } else {
        lmnbSynchronizeSymconTheme();
        lmnbObserveSymconTheme();
    }
}());
