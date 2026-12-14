// Motion Explainer (amd/src/explainer.js): every part draws its sample beat, numbers stay numbers, and nothing a
// beat says can become markup. Run with: node --test tests/explainer.test.cjs
'use strict';

const {test} = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');

const root = path.join(__dirname, '..');
const samples = JSON.parse(fs.readFileSync(path.join(__dirname, 'fixtures/explainer-samples.json'), 'utf8'));
const icons = JSON.parse(fs.readFileSync(path.join(root, 'schema/explainer-icons.json'), 'utf8'));

/**
 * The module's parts, loaded without a browser.
 *
 * @returns {Object} the PARTS table and a setter for the icon set
 */
const load = () => {
    let source = fs.readFileSync(path.join(root, 'amd/src/explainer.js'), 'utf8');
    source = source.replace(/^export const /gm, 'const ');
    source += '\nthis.PARTS = PARTS; this.setIcons = (i) => { icons = i; };';
    const context = {window: {matchMedia: () => ({matches: false})}, console};
    vm.createContext(context);
    vm.runInContext(source, context);
    context.setIcons(icons);
    return context;
};

test('every part draws its sample beat', () => {
    const {PARTS} = load();
    assert.equal(Object.keys(PARTS).length, 61);
    for (const [name, sample] of Object.entries(samples)) {
        assert.ok(PARTS[name], name);
        const html = PARTS[name].r(Object.assign({part: name}, sample));
        assert.ok(html.length > 40, name);
        assert.doesNotMatch(html, /undefined|NaN|\[object Object\]/, name);
    }
});

test('every part survives an empty beat', () => {
    const {PARTS} = load();
    for (const name of Object.keys(PARTS)) {
        assert.doesNotThrow(() => PARTS[name].r({part: name}), name);
    }
});

test('words are escaped, braces become the accent', () => {
    const {PARTS} = load();
    const html = PARTS.title.r({part: 'title', text: 'Hello <img src=x onerror=alert(1)> {world}', kicker: '"><b>'});
    assert.doesNotMatch(html, /<img|<b>/);
    assert.match(html, /&lt;img src=x onerror=alert\(1\)&gt;/);
    assert.match(html, /<mark class="">world<\/mark>/);
    const chat = PARTS.chat.r({part: 'chat', lines: [{who: '<script>', text: 'x', side: 'r'}]});
    assert.doesNotMatch(chat, /<script>/);
});

test('icons come only from the lesson icon set', () => {
    const {PARTS} = load();
    const html = PARTS.spotlight.r({part: 'spotlight', icon: 'javascript:alert(1)', label: 'x'});
    assert.ok(html.includes(icons.star[1]), 'unknown icons fall back to the star');
    assert.doesNotMatch(html, /javascript:/);
});

test('numbers count from zero to the value', () => {
    const {PARTS} = load();
    const html = PARTS.bignum.r({part: 'bignum', value: 4.25, suffix: '%'});
    assert.match(html, /data-to="4.25" data-dec="2"/);
    assert.match(html, />0\.00%</);
});
