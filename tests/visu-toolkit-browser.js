// Optional offline check: node tests/visu-toolkit-browser.js with Playwright and Chromium.
'use strict';

const assert = require('node:assert/strict');
const { execFileSync } = require('node:child_process');
const { chromium } = require('playwright');
const pages = JSON.parse(execFileSync('php', ['tests/test_visu_toolkit.php', '--browser'], { encoding: 'utf8' }));

const history = '<section class="lmnb-history" id="lmnb-history-root">'
    + '<div class="lmnb-history-period-toolbar"><button class="lmnb-history-period-button active">24 h</button></div>'
    + '<div class="lmnb-history-period-compact"><select class="lmnb-history-period-select"><option>24 h</option></select></div>'
    + '<button class="lmnb-history-custom-apply">Apply</button>'
    + '<article class="lmnb-history-card"><svg height="1400" width="100%"><path class="lmnb-history-series-line" d="M0 5H200"/></svg></article></section>';
const station = '<section class="lmnb-info-card"><span class="lmnb-status-badge current">Current</span>'
    + '<span class="lmnb-period-badge">24 h</span><div style="height:1400px"></div></section>';
const overview = '<a class="lmnb-report-download" href="#csv">CSV</a>'
    + '<article class="lmnb-card lmnb-alert lmnb-warning" style="height:1400px"><span class="lmnb-badge">Warning</span></article>';

async function checkPage(browser, key, width) {
    const page = await browser.newPage({ viewport: { width, height: 380 } });
    page.setDefaultTimeout(3000);
    const errors = [];
    page.on('pageerror', e => errors.push(e.message));
    await page.route('**/*', route => route.abort());
    await page.setContent(pages[key]);
    const isHistory = key === 'tile' || key.startsWith('history');
    const isStation = key.startsWith('station');
    const ips = key.endsWith('1');
    const style = (selector, property) => page.locator(selector).first().evaluate(
        (element, prop) => getComputedStyle(element)[prop], property
    );
    if (isHistory) {
        await page.evaluate(html => window.handleMessage({ html }), history);
    } else {
        await page.locator(isStation ? '.lmnb-station-info' : '.lmnb-web').first()
            .evaluate((element, html) => { element.innerHTML = html; }, isStation ? station : overview);
    }
    await page.evaluate(() => new Promise(resolve => requestAnimationFrame(() => requestAnimationFrame(resolve))));
    const choice = isHistory ? (width > 760 ? '.lmnb-history-period-button' : '.lmnb-history-period-select')
        : (isStation ? '.lmnb-period-badge' : '.lmnb-report-download');
    assert(await page.locator(choice).isVisible(), key + ' visible selection');
    assert.equal(await style(choice, 'backgroundColor'), ips ? 'rgb(0, 205, 171)' : 'rgb(209, 246, 240)', key);
    assert.equal(await style(choice, 'color'), 'rgb(0, 0, 0)', key);
    const card = isHistory ? '.lmnb-history-card' : isStation ? '.lmnb-info-card' : '.lmnb-card';
    assert.equal(await style(card, 'borderTopLeftRadius'), '9px', key);
    if (isHistory) {
        assert.equal(await style('path', 'stroke'), 'rgb(0, 205, 171)');
        assert.equal(await style('.lmnb-history-custom-apply', 'color'), 'rgb(0, 0, 0)');
    } else if (isStation) {
        assert.equal(await style('.lmnb-status-badge', 'color'), 'rgb(17, 187, 102)');
    } else {
        assert.equal(await style('.lmnb-badge', 'color'), 'rgb(204, 153, 0)');
    }
    if (!isStation) {
        await page.keyboard.press('Tab');
        await page.locator(choice).focus();
        assert.equal(await style(choice, 'outlineColor'), 'rgb(0, 205, 171)');
        if (isHistory && !ips) {
            assert.notEqual(await style(choice, 'boxShadow'), 'none');
        } else {
            assert.notEqual(await style(choice, 'outlineStyle'), 'none');
        }
    }
    if (key === 'tile') {
        await page.evaluate(push => window.handleMessage(JSON.stringify(push)), pages.push);
        assert.equal(await style('path', 'stroke'), 'rgb(17, 34, 68)');
        assert.equal(await style(card, 'borderTopLeftRadius'), '14px');
        assert.equal(await style('.lmnb-history-custom-apply', 'color'), 'rgb(255, 255, 255)');
    }
    await page.evaluate(() => {
        window.scroller = document.querySelector('.lmnb-history-scroll') || document.scrollingElement;
        window.scroller.scrollTop = 0;
        window.wheelEvents = 0;
        window.addEventListener('wheel', () => window.wheelEvents++, { capture: true });
    });
    await page.mouse.move(width / 2, 245);
    await page.mouse.wheel(0, 260);
    await page.waitForFunction(() => window.wheelEvents > 0 && window.scroller.scrollTop > 0);
    await page.mouse.wheel(0, -600);
    await page.waitForFunction(() => window.wheelEvents > 1 && window.scroller.scrollTop === 0);
    assert.deepEqual(errors, []);
    await page.close();
}

(async () => {
    const browser = await chromium.launch({ headless: true });
    try {
        for (const key of Object.keys(pages).filter(k => k !== 'push')) {
            for (const width of [960, 360]) {
                await checkPage(browser, key, width);
                console.log(key, width, 'OK');
            }
        }
    } finally {
        await browser.close();
    }
})();
