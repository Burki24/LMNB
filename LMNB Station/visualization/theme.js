(function () {
    'use strict';

    const LIGHT_CLASS = 'lmnb-theme-light';
    const DARK_CLASS = 'lmnb-theme-dark';
    const THEME_ATTRIBUTES = ['class', 'style', 'data-theme', 'data-color-scheme', 'data-mode'];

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

    function lmnbParseCssColor(value) {
        if (typeof value !== 'string') {
            return null;
        }

        const match = value.trim().match(/^rgba?\(\s*([\d.]+)[,\s]+([\d.]+)[,\s]+([\d.]+)(?:\s*[,/]\s*([\d.]+))?\s*\)$/i);
        if (!match) {
            return null;
        }

        return {
            red: Math.min(255, Math.max(0, Number.parseFloat(match[1]))),
            green: Math.min(255, Math.max(0, Number.parseFloat(match[2]))),
            blue: Math.min(255, Math.max(0, Number.parseFloat(match[3]))),
            alpha: match[4] === undefined ? 1 : Math.min(1, Math.max(0, Number.parseFloat(match[4])))
        };
    }

    function lmnbRelativeLuminance(color) {
        const channel = (value) => {
            const normalized = value / 255;
            return normalized <= 0.04045
                ? normalized / 12.92
                : Math.pow((normalized + 0.055) / 1.055, 2.4);
        };

        return (0.2126 * channel(color.red))
            + (0.7152 * channel(color.green))
            + (0.0722 * channel(color.blue));
    }

    function lmnbThemeFromToken(value) {
        if (typeof value !== 'string' || value.trim() === '') {
            return null;
        }

        const normalized = value.toLowerCase();
        if (/(^|[\s_-])(dark|dunkel|night)(?=$|[\s_-])/.test(normalized)) {
            return 'dark';
        }
        if (/(^|[\s_-])(light|hell|day)(?=$|[\s_-])/.test(normalized)) {
            return 'light';
        }

        return null;
    }

    function lmnbExplicitThemeFromElement(element) {
        if (!element || typeof element.getAttribute !== 'function') {
            return null;
        }

        for (const attribute of ['data-theme', 'data-color-scheme', 'data-mode', 'class']) {
            const theme = lmnbThemeFromToken(element.getAttribute(attribute));
            if (theme !== null) {
                return theme;
            }
        }

        return null;
    }

    function lmnbThemeFromBackground(style) {
        if (!style) {
            return null;
        }

        const background = lmnbParseCssColor(style.backgroundColor);
        if (background === null || background.alpha < 0.18) {
            return null;
        }

        return lmnbRelativeLuminance(background) >= 0.5 ? 'light' : 'dark';
    }

    function lmnbThemeFromForeground(style) {
        if (!style) {
            return null;
        }

        const foreground = lmnbParseCssColor(style.color);
        if (foreground === null || foreground.alpha < 0.5) {
            return null;
        }

        const luminance = lmnbRelativeLuminance(foreground);
        if (luminance <= 0.35) {
            return 'light';
        }
        if (luminance >= 0.65) {
            return 'dark';
        }

        return null;
    }

    function lmnbComputedStyle(element, view) {
        if (!element || !view) {
            return null;
        }

        try {
            return view.getComputedStyle(element);
        } catch (error) {
            return null;
        }
    }

    function lmnbParentThemeContext() {
        try {
            const frame = window.frameElement;
            if (!frame || !frame.ownerDocument) {
                return null;
            }

            const parentDocument = frame.ownerDocument;
            const parentView = parentDocument.defaultView || window.parent;
            const ancestors = [];
            let current = frame.parentElement;

            for (let depth = 0; current && depth < 14; depth += 1) {
                ancestors.push(current);
                current = current.parentElement;
            }

            return {
                document: parentDocument,
                view: parentView,
                ancestors
            };
        } catch (error) {
            return null;
        }
    }

    function lmnbThemeFromParentRoot(context) {
        const roots = [context.document.documentElement, context.document.body].filter(Boolean);

        // A global theme marker is more reliable than classes or colors on an
        // individual WebContent wrapper. The latter may describe the embedded
        // content and not the selected Symcon design.
        for (const root of roots) {
            const explicit = lmnbExplicitThemeFromElement(root);
            if (explicit !== null) {
                return {theme: explicit, source: 'parent-root-marker'};
            }
        }

        // The page canvas is the most stable visual indicator of the selected
        // Symcon design. Check it before nearby tile wrappers whose foreground
        // color can be optimized independently from the global design.
        for (const root of [context.document.body, context.document.documentElement].filter(Boolean)) {
            const style = lmnbComputedStyle(root, context.view);
            const background = lmnbThemeFromBackground(style);
            if (background !== null) {
                return {theme: background, source: 'parent-root-background'};
            }
        }

        for (const root of roots) {
            const style = lmnbComputedStyle(root, context.view);
            const foreground = lmnbThemeFromForeground(style);
            if (foreground !== null) {
                return {theme: foreground, source: 'parent-root-foreground'};
            }
        }

        return null;
    }

    function lmnbThemeFromTileAncestors(context) {
        for (const element of context.ancestors) {
            const explicit = lmnbExplicitThemeFromElement(element);
            if (explicit !== null) {
                return {theme: explicit, source: 'tile-marker'};
            }
        }

        for (const element of context.ancestors) {
            const background = lmnbThemeFromBackground(lmnbComputedStyle(element, context.view));
            if (background !== null) {
                return {theme: background, source: 'tile-background'};
            }
        }

        return null;
    }

    function lmnbDetectSymconTheme() {
        const configured = lmnbConfiguredTheme();
        if (configured !== null) {
            return {theme: configured, source: 'configuration'};
        }

        const context = lmnbParentThemeContext();
        if (context !== null) {
            const rootTheme = lmnbThemeFromParentRoot(context);
            if (rootTheme !== null) {
                return rootTheme;
            }

            const tileTheme = lmnbThemeFromTileAncestors(context);
            if (tileTheme !== null) {
                return tileTheme;
            }
        }

        // Symcon's tile design is independent from the operating-system or
        // browser color preference. Falling back to prefers-color-scheme can
        // therefore select dark while Symcon itself is configured as light.
        // Use the light design as deterministic fallback; the module setting
        // can explicitly force dark if a client isolates the parent context.
        return {theme: 'light', source: 'safe-fallback'};
    }

    function lmnbApplySymconTheme(result) {
        const root = document.documentElement;
        const normalized = result && result.theme === 'dark' ? 'dark' : 'light';

        root.classList.toggle(DARK_CLASS, normalized === 'dark');
        root.classList.toggle(LIGHT_CLASS, normalized === 'light');
        root.dataset.lmnbTheme = normalized;
        root.dataset.lmnbThemeSource = result && typeof result.source === 'string'
            ? result.source
            : 'unknown';
    }

    function lmnbSynchronizeSymconTheme() {
        lmnbApplySymconTheme(lmnbDetectSymconTheme());
    }

    function lmnbObserveSymconTheme() {
        const context = lmnbParentThemeContext();
        if (context !== null && typeof MutationObserver === 'function') {
            const observer = new MutationObserver(() => {
                lmnbSynchronizeSymconTheme();
            });

            const observed = new Set();
            const elements = [context.document.documentElement, context.document.body, ...context.ancestors];
            for (const element of elements) {
                if (!element || observed.has(element)) {
                    continue;
                }
                observed.add(element);
                observer.observe(element, {attributes: true, attributeFilter: THEME_ATTRIBUTES});
            }
            window.lmnbThemeObserver = observer;
        }

        for (const delay of [0, 100, 500, 1500]) {
            window.setTimeout(lmnbSynchronizeSymconTheme, delay);
        }
    }

    window.lmnbSynchronizeSymconTheme = lmnbSynchronizeSymconTheme;
    lmnbSynchronizeSymconTheme();

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', lmnbObserveSymconTheme, {once: true});
    } else {
        lmnbObserveSymconTheme();
    }
}());
