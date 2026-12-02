import assert from 'node:assert/strict';
import { readFile } from 'node:fs/promises';

const listeners = new Map();
const events = new Map();
const reloads = [];
const refs = [];
let refIndex = 0;
let cleanup;
let mounted = false;
globalThis.window = {
    addEventListener: (name, handler) => listeners.set(name, handler),
    removeEventListener: (name, handler) => {
        assert.equal(listeners.get(name), handler);
        listeners.delete(name);
    },
};
globalThis.document = { visibilityState: 'visible', activeElement: null };
globalThis.focusTest = {
    router: {
        reload: (options) => reloads.push(options),
        on: (name, handler) => {
            events.set(name, handler);
            return () => events.delete(name);
        },
    },
    useRef: (value) => refs[refIndex++] ?? (refs[refIndex - 1] = { current: value }),
    useEffect: (effect) => {
        if (!mounted) { cleanup = effect(); mounted = true; }
    },
};
const source = (await readFile(new URL('../../resources/js/Hooks/useRefreshOnFocus.js', import.meta.url), 'utf8'))
    .replace("import { router } from '@inertiajs/react';", 'const { router } = globalThis.focusTest;')
    .replace("import { useEffect, useRef } from 'react';", 'const { useEffect, useRef } = globalThis.focusTest;');
const { default: useRefreshOnFocus } = await import(`data:text/javascript;base64,${Buffer.from(source).toString('base64')}`);
const render = (...args) => { refIndex = 0; useRefreshOnFocus(...args); };
const focus = () => listeners.get('focus')();

render(true, ['items']);
assert.equal(reloads.length, 0, 'No request on mount');
focus();
assert.deepEqual(reloads, [{ preserveScroll: true, only: ['items'] }]);
render(false, ['items']);
focus();
assert.equal(reloads.length, 1, 'Open forms/modal disable reload');
render(true, ['transactions', 'paymentSummary']);
document.visibilityState = 'hidden';
focus();
assert.equal(reloads.length, 1, 'Hidden pages do not reload');
document.visibilityState = 'visible';
document.activeElement = { matches: () => true };
focus();
assert.equal(reloads.length, 1, 'Focused inputs do not reload');
document.activeElement = null;
events.get('start')();
focus();
assert.equal(reloads.length, 1, 'Do not interrupt ongoing visits');
events.get('finish')();
focus();
assert.deepEqual(reloads.at(-1).only, ['transactions', 'paymentSummary'], 'Use current props');
render(true);
focus();
assert.deepEqual(reloads.at(-1), { preserveScroll: true });
cleanup();
assert.equal(listeners.size, 0);
assert.equal(events.size, 0);
delete globalThis.focusTest;
console.log('refresh-on-focus: passed');
