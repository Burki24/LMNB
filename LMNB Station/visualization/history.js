const lmnbVisualization = window.SYMC_VISUALIZATION && typeof window.SYMC_VISUALIZATION === 'object'
    ? window.SYMC_VISUALIZATION
    : {contractVersion: 0, mode: 'symcon', state: null, runtime: null, translations: {}};
const lmnbHistoryRuntime = lmnbVisualization.runtime && typeof lmnbVisualization.runtime === 'object'
    ? lmnbVisualization.runtime
    : {};
const lmnbHistoryTranslations = lmnbVisualization.translations && typeof lmnbVisualization.translations === 'object'
    ? lmnbVisualization.translations
    : {};
const lmnbHistoryMode = lmnbVisualization.mode === 'ipsview' ? 'webhook' : 'sdk';
const lmnbHistoryWebhook = typeof lmnbHistoryRuntime.hookUrl === 'string' ? lmnbHistoryRuntime.hookUrl : '';
const lmnbHistoryCsvWebhook = typeof lmnbHistoryRuntime.csvUrl === 'string' ? lmnbHistoryRuntime.csvUrl : '';
const lmnbHistoryRequestError = typeof lmnbHistoryTranslations.requestError === 'string'
    ? lmnbHistoryTranslations.requestError
    : 'The history request could not be sent.';

// A missing design restores the original LMNB corner sizes, including after a live update.
window.addEventListener('visu-toolkit-design', event => {
    document.documentElement.classList.toggle('lmnb-design-radius', Number.isInteger(event.detail?.borderRadius));
});

function handleMessage(message) {
    let data = message;

    if (typeof message === 'string') {
        try {
            data = JSON.parse(message);
        } catch (error) {
            return;
        }
    }

    if (!data || typeof data.html !== 'string') {
        return;
    }

    if (window.lmnbHistoryLoadingTimer) {
        clearTimeout(window.lmnbHistoryLoadingTimer);
        window.lmnbHistoryLoadingTimer = null;
    }

    const container = document.getElementById('lmnb-history-container');
    if (container) {
        lmnbInitializeHistoryScroll(container);
        container.innerHTML = data.html;
        window.requestAnimationFrame(() => {
            lmnbUpdateHistoryResponsiveState(container);
            if (window.SymconVisualization && typeof window.SymconVisualization.refresh === 'function') {
                window.SymconVisualization.refresh();
            }
        });
    }
}

function lmnbUpdateHistoryResponsiveState(container) {
    if (!container) {
        return;
    }

    const width = Math.max(container.clientWidth, 0);
    const height = Math.max(container.clientHeight, 0);

    container.classList.toggle('lmnb-width-compact', width <= 760);
    container.classList.toggle('lmnb-width-narrow', width <= 560);
    container.classList.toggle('lmnb-width-tiny', width <= 390);
    container.classList.toggle('lmnb-height-compact', height > 0 && height <= 360);
}

function lmnbInitializeHistoryScroll(container) {
    if (!container) {
        return;
    }

    lmnbUpdateHistoryResponsiveState(container);

    if (container.dataset.lmnbResizeObserver !== 'true') {
        container.dataset.lmnbResizeObserver = 'true';

        if (typeof ResizeObserver === 'function') {
            const observer = new ResizeObserver(() => {
                lmnbUpdateHistoryResponsiveState(container);
            });
            observer.observe(container);
            window.lmnbHistoryResizeObserver = observer;
        } else {
            window.addEventListener('resize', () => {
                lmnbUpdateHistoryResponsiveState(container);
            }, {passive: true});
        }
    }

    if (container.dataset.lmnbScrollIsolation === 'true') {
        return;
    }

    container.dataset.lmnbScrollIsolation = 'true';

    const canScroll = (deltaY) => {
        const maxScrollTop = Math.max(container.scrollHeight - container.clientHeight, 0);

        if (deltaY < 0) {
            return container.scrollTop > 0;
        }

        if (deltaY > 0) {
            return container.scrollTop < maxScrollTop - 1;
        }

        return false;
    };

    container.addEventListener('wheel', (event) => {
        let deltaY = event.deltaY;

        if (event.deltaMode === WheelEvent.DOM_DELTA_LINE) {
            deltaY *= 16;
        } else if (event.deltaMode === WheelEvent.DOM_DELTA_PAGE) {
            deltaY *= Math.max(container.clientHeight, 1);
        }

        if (!canScroll(deltaY)) {
            return;
        }

        event.preventDefault();
        event.stopPropagation();
        container.scrollTop += deltaY;
    }, {capture: true, passive: false});

    let lastTouchY = null;

    container.addEventListener('touchstart', (event) => {
        lastTouchY = event.touches.length === 1 ? event.touches[0].clientY : null;
    }, {capture: true, passive: true});

    container.addEventListener('touchmove', (event) => {
        if (lastTouchY === null || event.touches.length !== 1) {
            return;
        }

        const currentTouchY = event.touches[0].clientY;
        const deltaY = lastTouchY - currentTouchY;
        lastTouchY = currentTouchY;

        if (!canScroll(deltaY)) {
            return;
        }

        event.preventDefault();
        event.stopPropagation();
        container.scrollTop += deltaY;
    }, {capture: true, passive: false});

    const resetTouch = () => {
        lastTouchY = null;
    };

    container.addEventListener('touchend', resetTouch, {capture: true, passive: true});
    container.addEventListener('touchcancel', resetTouch, {capture: true, passive: true});
}

function lmnbSetHistoryLoading(loading) {
    const root = document.getElementById('lmnb-history-root');
    if (!root) {
        return null;
    }

    root.classList.toggle('is-loading', loading);
    root.querySelectorAll('button, select, input').forEach((element) => {
        element.disabled = loading;
    });

    if (window.lmnbHistoryLoadingTimer) {
        clearTimeout(window.lmnbHistoryLoadingTimer);
        window.lmnbHistoryLoadingTimer = null;
    }

    if (loading) {
        window.lmnbHistoryLoadingTimer = setTimeout(() => {
            lmnbSetHistoryLoading(false);
        }, 30000);
    }

    return root;
}

function lmnbResolveHistoryHookUrl(path) {
    const bases = [document.baseURI, document.referrer, window.location.href];

    for (const base of bases) {
        if (typeof base !== 'string' || base === '') {
            continue;
        }

        try {
            const url = new URL(path, base);
            if (url.protocol === 'http:' || url.protocol === 'https:') {
                return url.toString();
            }
        } catch (error) {
            // Try the next browser-provided base URL.
        }
    }

    return path;
}

async function lmnbDispatchHistoryAction(action, value) {
    if (lmnbHistoryMode === 'webhook') {
        if (lmnbHistoryWebhook === '') {
            throw new Error('History WebHook is not configured.');
        }

        const hookUrl = lmnbResolveHistoryHookUrl(lmnbHistoryWebhook);
        const response = await fetch(hookUrl, {
            method: 'POST',
            mode: 'cors',
            credentials: 'omit',
            cache: 'no-store',
            referrerPolicy: 'no-referrer',
            headers: {
                // text/plain keeps the request CORS-safelisted and avoids a
                // preflight from Symcon's isolated web-content iframe.
                'Content-Type': 'text/plain;charset=UTF-8',
                'Accept': 'application/json'
            },
            body: JSON.stringify({action, value})
        });

        let data = null;
        try {
            data = await response.json();
        } catch (error) {
            data = null;
        }

        if (data && typeof data.html === 'string') {
            handleMessage(data);
        }

        if (!response.ok && (!data || typeof data.html !== 'string')) {
            throw new Error(`History request failed with HTTP ${response.status}.`);
        }
        return;
    }

    if (typeof requestAction !== 'function') {
        throw new Error('requestAction is unavailable.');
    }

    requestAction(action, value);
}

function lmnbDownloadHistoryCsv() {
    if (lmnbHistoryCsvWebhook === '') {
        lmnbShowHistoryClientError();
        return;
    }

    const csvUrl = lmnbResolveHistoryHookUrl(lmnbHistoryCsvWebhook);
    const anchor = document.createElement('a');
    anchor.href = csvUrl;
    anchor.rel = 'noopener';
    anchor.style.display = 'none';
    document.body.appendChild(anchor);
    anchor.click();
    anchor.remove();
}

function lmnbShowHistoryClientError() {
    lmnbSetHistoryLoading(false);

    const root = document.getElementById('lmnb-history-root');
    if (!root) {
        return;
    }

    let notice = root.querySelector('.lmnb-history-notice[data-client-error="true"]');
    if (!notice) {
        notice = document.createElement('div');
        notice.className = 'lmnb-history-notice';
        notice.dataset.clientError = 'true';
        notice.setAttribute('role', 'status');
        const header = root.querySelector('.lmnb-history-header');
        if (header) {
            header.insertAdjacentElement('afterend', notice);
        } else {
            root.prepend(notice);
        }
    }

    notice.textContent = lmnbHistoryRequestError;
}

function lmnbSelectHistoryPreset(preset) {
    const root = document.getElementById('lmnb-history-root');
    if (!root || root.classList.contains('is-loading')) {
        return;
    }

    lmnbSetHistoryLoading(true);

    lmnbDispatchHistoryAction('SelectHistoryPreset', preset).catch((error) => {
        console.error('LMNB history request failed:', error);
        lmnbShowHistoryClientError();
    });
}

function lmnbApplyCustomHistoryRange(event) {
    event.preventDefault();

    const root = document.getElementById('lmnb-history-root');
    if (!root || root.classList.contains('is-loading')) {
        return;
    }

    const startDate = document.getElementById('lmnb-history-custom-start-date');
    const startHour = document.getElementById('lmnb-history-custom-start-hour');
    const endDate = document.getElementById('lmnb-history-custom-end-date');
    const endHour = document.getElementById('lmnb-history-custom-end-hour');
    const period = document.getElementById('lmnb-history-custom-period');

    if (!startDate || !startHour || !endDate || !endHour || !period || !startDate.value || !endDate.value) {
        return;
    }

    const payload = {
        startDate: startDate.value,
        startHour: Number.parseInt(startHour.value, 10),
        endDate: endDate.value,
        endHour: Number.parseInt(endHour.value, 10),
        period: period.value
    };

    const start = new Date(`${payload.startDate}T${String(payload.startHour).padStart(2, '0')}:00:00`);
    const end = new Date(`${payload.endDate}T${String(payload.endHour).padStart(2, '0')}:00:00`);
    if (!Number.isFinite(start.getTime()) || !Number.isFinite(end.getTime())) {
        return;
    }

    lmnbSetHistoryLoading(true);

    lmnbDispatchHistoryAction('ApplyCustomHistoryRange', JSON.stringify(payload)).catch((error) => {
        console.error('LMNB history request failed:', error);
        lmnbShowHistoryClientError();
    });
}


(() => {
    const container = document.getElementById('lmnb-history-container');
    lmnbInitializeHistoryScroll(container);
    if (lmnbVisualization.state) {
        handleMessage(lmnbVisualization.state);
    }
})();
