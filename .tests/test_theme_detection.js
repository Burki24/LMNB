#!/usr/bin/env node
'use strict';

const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');

const root = path.resolve(__dirname, '..');
const themeScript = fs.readFileSync(
    path.join(root, '.shared', 'visualization', 'symcon-visualization.js'),
    'utf8'
);
const themeStylesheet = fs.readFileSync(
    path.join(root, '.shared', 'visualization', 'symcon-visualization.css'),
    'utf8'
);

assert.equal(themeStylesheet.includes('--sv-page-background: var(--card-color'), false);
assert.equal(themeStylesheet.includes('--sv-page-background: #ffffff'), true);
assert.equal(themeStylesheet.includes('--sv-page-background: #101317'), true);

function classList() {
    const classes = new Set();
    return {
        toggle(name, force) {
            if (force) classes.add(name); else classes.delete(name);
        },
        contains(name) {
            return classes.has(name);
        }
    };
}

function executeTheme({suppliedColor = '#000000', resolvedColor = 'rgb(0, 0, 0)', configuredTheme = 'auto'}) {
    const documentElement = {classList: classList(), style: {}, dataset: {}};
    const body = {classList: classList(), style: {}, dataset: {}, appendChild() {}};
    const document = {
        readyState: 'complete',
        documentElement,
        body,
        createElement() {
            return {style: {}, setAttribute() {}, remove() {}};
        },
        addEventListener() {}
    };
    const windowObject = {
        SYMC_VISUALIZATION_CONFIG: {theme: configuredTheme},
        addEventListener() {},
        dispatchEvent() {},
        setTimeout(callback) {
            callback();
            return 1;
        }
    };
    const context = {
        document,
        CustomEvent: class {
            constructor(name, options) {
                this.type = name;
                this.detail = options ? options.detail : undefined;
            }
        },
        MutationObserver: class { observe() {} },
        getComputedStyle(element) {
            if (element === body || element === documentElement) {
                return {
                    color: resolvedColor,
                    getPropertyValue(name) {
                        return name === '--content-color' ? suppliedColor : '';
                    }
                };
            }
            return {color: resolvedColor, getPropertyValue() { return ''; }};
        },
        window: windowObject
    };
    windowObject.window = windowObject;
    windowObject.document = document;

    vm.runInNewContext(themeScript, context, {filename: 'symcon-visualization.js'});
    return {root: documentElement, api: windowObject.SymconVisualization};
}

let result = executeTheme({suppliedColor: '#18202f', resolvedColor: 'rgb(24, 32, 47)'});
assert.equal(result.root.dataset.symconTheme, 'light');
assert.equal(result.root.dataset.symconThemeSource, 'symcon-content-color');
assert.equal(result.root.style.colorScheme, 'light');
assert.equal(result.root.classList.contains('sv-theme-light'), true);
assert.equal(result.root.classList.contains('sv-theme-auto'), true);
assert.equal(result.api.getTheme(), 'light');

result = executeTheme({suppliedColor: '#f3f6fb', resolvedColor: 'rgb(243, 246, 251)'});
assert.equal(result.root.dataset.symconTheme, 'dark');
assert.equal(result.root.dataset.symconThemeSource, 'symcon-content-color');
assert.equal(result.root.classList.contains('sv-theme-dark'), true);
assert.equal(result.root.classList.contains('sv-theme-auto'), true);

result = executeTheme({suppliedColor: '', resolvedColor: 'rgb(243, 246, 251)'});
assert.equal(result.root.dataset.symconTheme, 'light');
assert.equal(result.root.dataset.symconThemeSource, 'safe-fallback');

result = executeTheme({
    suppliedColor: '#18202f',
    resolvedColor: 'rgb(24, 32, 47)',
    configuredTheme: 'dark'
});
assert.equal(result.root.dataset.symconTheme, 'dark');
assert.equal(result.root.dataset.symconThemeSource, 'configuration');
assert.equal(result.root.classList.contains('sv-theme-auto'), false);

console.log('Shared visualization theme regression tests passed');
