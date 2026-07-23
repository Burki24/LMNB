(function () {
    'use strict';

    const LIGHT_CLASS = 'lmnb-theme-light';
    const DARK_CLASS = 'lmnb-theme-dark';
    const THEME_ATTRIBUTES = ['class', 'style', 'data-theme', 'data-color-scheme', 'data-mode'];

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

    function lmnbThemeFromComputedStyle(style) {
        if (!style) {
            return null;
        }

        const background = lmnbParseCssColor(style.backgroundColor);
        if (background !== null && background.alpha >= 0.18) {
            const luminance = lmnbRelativeLuminance(background);
            if (luminance >= 0.58) {
                return 'light';
            }
            if (luminance <= 0.42) {
                return 'dark';
            }
        }

        const foreground = lmnbParseCssColor(style.color);
        if (foreground !== null && foreground.alpha >= 0.5) {
            const luminance = lmnbRelativeLuminance(foreground);
            if (luminance <= 0.35) {
                return 'light';
            }
            if (luminance >= 0.65) {
                return 'dark';
            }
        }

        const explicitScheme = lmnbThemeFromToken(style.colorScheme);
        if (explicitScheme !== null && style.colorScheme.trim().split(/\s+/).length === 1) {
            return explicitScheme;
        }

        return null;
    }

    function lmnbThemeFromElement(element, view) {
        if (!element || !view) {
            return null;
        }

        for (const attribute of ['data-theme', 'data-color-scheme', 'data-mode', 'class']) {
            const theme = lmnbThemeFromToken(element.getAttribute && element.getAttribute(attribute));
            if (theme !== null) {
                return theme;
            }
        }

        try {
            return lmnbThemeFromComputedStyle(view.getComputedStyle(element));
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
            const elements = [];
            let current = frame.parentElement;

            for (let depth = 0; current && depth < 10; depth += 1) {
                elements.push(current);
                current = current.parentElement;
            }

            if (parentDocument.body) {
                elements.push(parentDocument.body);
            }
            if (parentDocument.documentElement) {
                elements.push(parentDocument.documentElement);
            }

            return {document: parentDocument, view: parentView, elements};
        } catch (error) {
            return null;
        }
    }

    function lmnbDetectSymconTheme() {
        const context = lmnbParentThemeContext();
        if (context !== null) {
            for (const element of context.elements) {
                const theme = lmnbThemeFromElement(element, context.view);
                if (theme !== null) {
                    return theme;
                }
            }
        } else if (window.frameElement === null) {
            const currentElements = [];
            const visualizationRoot = document.getElementById('lmnb-history-container')
                || document.querySelector('.lmnb-station-info');
            let current = visualizationRoot ? visualizationRoot.parentElement : null;

            for (let depth = 0; current && depth < 10; depth += 1) {
                currentElements.push(current);
                current = current.parentElement;
            }

            currentElements.push(document.body, document.documentElement);
            for (const element of currentElements) {
                const theme = lmnbThemeFromElement(element, window);
                if (theme !== null) {
                    return theme;
                }
            }
        }

        return window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches
            ? 'dark'
            : 'light';
    }

    function lmnbApplySymconTheme(theme) {
        const root = document.documentElement;
        const normalized = theme === 'dark' ? 'dark' : 'light';

        root.classList.toggle(DARK_CLASS, normalized === 'dark');
        root.classList.toggle(LIGHT_CLASS, normalized === 'light');
        root.dataset.lmnbTheme = normalized;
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
            for (const element of context.elements) {
                if (!element || observed.has(element)) {
                    continue;
                }
                observed.add(element);
                observer.observe(element, {attributes: true, attributeFilter: THEME_ATTRIBUTES});
            }
            window.lmnbThemeObserver = observer;
        }

        if (window.matchMedia) {
            const media = window.matchMedia('(prefers-color-scheme: dark)');
            const listener = () => lmnbSynchronizeSymconTheme();
            if (typeof media.addEventListener === 'function') {
                media.addEventListener('change', listener);
            } else if (typeof media.addListener === 'function') {
                media.addListener(listener);
            }
            window.lmnbThemeMedia = media;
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
