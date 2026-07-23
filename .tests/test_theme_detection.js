#!/usr/bin/env node
'use strict';

const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');

const root = path.resolve(__dirname, '..');
const themeScript = fs.readFileSync(
    path.join(root, 'LMNB Station', 'visualization', 'theme.js'),
    'utf8'
);

function classList() {
    const classes = new Set();
    return {
        toggle(name, force) {
            if (force) {
                classes.add(name);
            } else {
                classes.delete(name);
            }
        },
        contains(name) {
            return classes.has(name);
        }
    };
}

function executeTheme({suppliedColor = '#000000', resolvedColor = 'rgb(0, 0, 0)', configuredTheme = null}) {
    const documentElement = {classList: classList(), style: {}, dataset: {}};
    const body = {
        classList: classList(),
        style: {},
        dataset: {},
        appendChild() {}
    };

    const document = {
        readyState: 'complete',
        documentElement,
        body,
        createElement() {
            return {
                style: {},
                setAttribute() {},
                remove() {}
            };
        },
        addEventListener() {}
    };

    const context = {
        document,
        MutationObserver: class {
            observe() {}
        },
        getComputedStyle(element) {
            if (element === body || element === documentElement) {
                return {
                    color: resolvedColor,
                    getPropertyValue(name) {
                        return name === '--content-color' ? suppliedColor : '';
                    }
                };
            }

            return {
                color: resolvedColor,
                getPropertyValue() {
                    return '';
                }
            };
        },
        window: {
            LMNB_THEME_MODE: configuredTheme,
            addEventListener() {},
            setTimeout(callback) {
                callback();
                return 1;
            }
        }
    };
    context.window.window = context.window;
    context.window.document = document;

    vm.runInNewContext(themeScript, context, {filename: 'theme.js'});
    return documentElement;
}

let result = executeTheme({suppliedColor: '#18202f', resolvedColor: 'rgb(24, 32, 47)'});
assert.equal(result.dataset.lmnbTheme, 'light');
assert.equal(result.dataset.lmnbThemeSource, 'symcon-content-color');
assert.equal(result.style.colorScheme, 'light');
assert.equal(result.classList.contains('lmnb-theme-light'), true);
assert.equal(result.classList.contains('lmnb-theme-auto'), true);

result = executeTheme({suppliedColor: '#f3f6fb', resolvedColor: 'rgb(243, 246, 251)'});
assert.equal(result.dataset.lmnbTheme, 'dark');
assert.equal(result.dataset.lmnbThemeSource, 'symcon-content-color');
assert.equal(result.style.colorScheme, 'dark');
assert.equal(result.classList.contains('lmnb-theme-dark'), true);
assert.equal(result.classList.contains('lmnb-theme-auto'), true);

result = executeTheme({suppliedColor: '', resolvedColor: 'rgb(243, 246, 251)'});
assert.equal(result.dataset.lmnbTheme, 'light');
assert.equal(result.dataset.lmnbThemeSource, 'safe-fallback');
assert.equal(result.classList.contains('lmnb-theme-auto'), true);

result = executeTheme({
    suppliedColor: '#18202f',
    resolvedColor: 'rgb(24, 32, 47)',
    configuredTheme: 'dark'
});
assert.equal(result.dataset.lmnbTheme, 'dark');
assert.equal(result.dataset.lmnbThemeSource, 'configuration');
assert.equal(result.classList.contains('lmnb-theme-auto'), false);

console.log('Theme detection regression tests passed');
