const openLmnbVisualization = window.SYMC_VISUALIZATION && typeof window.SYMC_VISUALIZATION === 'object'
    ? window.SYMC_VISUALIZATION
    : {contractVersion: 0, mode: 'symcon', state: null, runtime: null, translations: {}};
const openLmnbHistoryRuntime = openLmnbVisualization.runtime && typeof openLmnbVisualization.runtime === 'object'
    ? openLmnbVisualization.runtime
    : {};
const openLmnbHistoryTranslations = openLmnbVisualization.translations && typeof openLmnbVisualization.translations === 'object'
    ? openLmnbVisualization.translations
    : {};
const openLmnbHistoryMode = openLmnbVisualization.mode === 'ipsview' ? 'webhook' : 'sdk';
const openLmnbHistoryWebhook = typeof openLmnbHistoryRuntime.hookUrl === 'string' ? openLmnbHistoryRuntime.hookUrl : '';
const openLmnbHistoryCsvWebhook = typeof openLmnbHistoryRuntime.csvUrl === 'string' ? openLmnbHistoryRuntime.csvUrl : '';
const openLmnbHistoryRequestError = typeof openLmnbHistoryTranslations.requestError === 'string'
    ? openLmnbHistoryTranslations.requestError
    : 'The history request could not be sent.';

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

    if (window.openLmnbHistoryLoadingTimer) {
        clearTimeout(window.openLmnbHistoryLoadingTimer);
        window.openLmnbHistoryLoadingTimer = null;
    }

    const container = document.getElementById('openlmnb-history-container');
    if (container) {
        openLmnbInitializeHistoryScroll(container);
        container.innerHTML = data.html;
        window.requestAnimationFrame(() => {
            openLmnbUpdateHistoryResponsiveState(container);
            if (window.SymconVisualization && typeof window.SymconVisualization.refresh === 'function') {
                window.SymconVisualization.refresh();
            }
        });
    }
}

function openLmnbUpdateHistoryResponsiveState(container) {
    if (!container) {
        return;
    }

    const width = Math.max(container.clientWidth, 0);
    const height = Math.max(container.clientHeight, 0);

    container.classList.toggle('openlmnb-width-compact', width <= 760);
    container.classList.toggle('openlmnb-width-narrow', width <= 560);
    container.classList.toggle('openlmnb-width-tiny', width <= 390);
    container.classList.toggle('openlmnb-height-compact', height > 0 && height <= 360);
}

function openLmnbInitializeHistoryScroll(container) {
    if (!container) {
        return;
    }

    openLmnbUpdateHistoryResponsiveState(container);

    if (container.dataset.openLmnbResizeObserver !== 'true') {
        container.dataset.openLmnbResizeObserver = 'true';

        if (typeof ResizeObserver === 'function') {
            const observer = new ResizeObserver(() => {
                openLmnbUpdateHistoryResponsiveState(container);
            });
            observer.observe(container);
            window.openLmnbHistoryResizeObserver = observer;
        } else {
            window.addEventListener('resize', () => {
                openLmnbUpdateHistoryResponsiveState(container);
            }, {passive: true});
        }
    }

    if (container.dataset.openLmnbScrollIsolation === 'true') {
        return;
    }

    container.dataset.openLmnbScrollIsolation = 'true';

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

function openLmnbSetHistoryLoading(loading) {
    const root = document.getElementById('openlmnb-history-root');
    if (!root) {
        return null;
    }

    root.classList.toggle('is-loading', loading);
    root.querySelectorAll('button, select, input').forEach((element) => {
        element.disabled = loading;
    });

    if (window.openLmnbHistoryLoadingTimer) {
        clearTimeout(window.openLmnbHistoryLoadingTimer);
        window.openLmnbHistoryLoadingTimer = null;
    }

    if (loading) {
        window.openLmnbHistoryLoadingTimer = setTimeout(() => {
            openLmnbSetHistoryLoading(false);
        }, 30000);
    }

    return root;
}

function openLmnbResolveHistoryHookUrl(path) {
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

async function openLmnbDispatchHistoryAction(action, value) {
    if (openLmnbHistoryMode === 'webhook') {
        if (openLmnbHistoryWebhook === '') {
            throw new Error('History WebHook is not configured.');
        }

        const hookUrl = openLmnbResolveHistoryHookUrl(openLmnbHistoryWebhook);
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

function openLmnbDownloadHistoryCsv() {
    if (openLmnbHistoryCsvWebhook === '') {
        openLmnbShowHistoryClientError();
        return;
    }

    const csvUrl = openLmnbResolveHistoryHookUrl(openLmnbHistoryCsvWebhook);
    const anchor = document.createElement('a');
    anchor.href = csvUrl;
    anchor.rel = 'noopener';
    anchor.style.display = 'none';
    document.body.appendChild(anchor);
    anchor.click();
    anchor.remove();
}

function openLmnbShowHistoryClientError() {
    openLmnbSetHistoryLoading(false);

    const root = document.getElementById('openlmnb-history-root');
    if (!root) {
        return;
    }

    let notice = root.querySelector('.openlmnb-history-notice[data-client-error="true"]');
    if (!notice) {
        notice = document.createElement('div');
        notice.className = 'openlmnb-history-notice';
        notice.dataset.clientError = 'true';
        notice.setAttribute('role', 'status');
        const header = root.querySelector('.openlmnb-history-header');
        if (header) {
            header.insertAdjacentElement('afterend', notice);
        } else {
            root.prepend(notice);
        }
    }

    notice.textContent = openLmnbHistoryRequestError;
}

function openLmnbSelectHistoryPreset(preset) {
    const root = document.getElementById('openlmnb-history-root');
    if (!root || root.classList.contains('is-loading')) {
        return;
    }

    openLmnbSetHistoryLoading(true);

    openLmnbDispatchHistoryAction('SelectHistoryPreset', preset).catch((error) => {
        console.error('OpenLMNB history request failed:', error);
        openLmnbShowHistoryClientError();
    });
}

function openLmnbApplyCustomHistoryRange(event) {
    event.preventDefault();

    const root = document.getElementById('openlmnb-history-root');
    if (!root || root.classList.contains('is-loading')) {
        return;
    }

    const startDate = document.getElementById('openlmnb-history-custom-start-date');
    const startHour = document.getElementById('openlmnb-history-custom-start-hour');
    const endDate = document.getElementById('openlmnb-history-custom-end-date');
    const endHour = document.getElementById('openlmnb-history-custom-end-hour');
    const period = document.getElementById('openlmnb-history-custom-period');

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

    openLmnbSetHistoryLoading(true);

    openLmnbDispatchHistoryAction('ApplyCustomHistoryRange', JSON.stringify(payload)).catch((error) => {
        console.error('OpenLMNB history request failed:', error);
        openLmnbShowHistoryClientError();
    });
}


(() => {
    const container = document.getElementById('openlmnb-history-container');
    openLmnbInitializeHistoryScroll(container);
    if (openLmnbVisualization.state) {
        handleMessage(openLmnbVisualization.state);
    }
})();
