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
    }
}

function lmnbInitializeHistoryScroll(container) {
    if (!container || container.dataset.lmnbScrollIsolation === 'true') {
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

function lmnbSelectHistoryPreset(preset) {
    const root = document.getElementById('lmnb-history-root');
    if (!root || root.classList.contains('is-loading')) {
        return;
    }

    lmnbSetHistoryLoading(true);

    try {
        requestAction('SelectHistoryPreset', preset);
    } catch (error) {
        lmnbSetHistoryLoading(false);
    }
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

    try {
        requestAction('ApplyCustomHistoryRange', JSON.stringify(payload));
    } catch (error) {
        lmnbSetHistoryLoading(false);
    }
}
