/**
 * Run: node --test tests/svgmotion_tryit.test.cjs
 * Try it (1.14.0) without a browser: sliders, switches, tap to find and put in order. No packages or network.
 */
const {test} = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');

const load = (name) => {
    let source = fs.readFileSync(path.resolve(__dirname, '../amd/src', name + '.js'), 'utf8');
    // The motion layer's imports (the cast) are not needed for its try-it helpers.
    source = source.replace(/^import .*$/gm, '');
    const names = [...source.matchAll(/export const (\w+)/g)].map((m) => m[1]);
    source = source.replace(/export const /g, 'const ') + '\n' + names.map((n) => `exports.${n} = ${n};`).join('\n');
    const module = {exports: {}};
    vm.runInThisContext(`(function(module,exports,Actors,Measured){${source}\n})`, {filename: name})(module, module.exports,
        {}, {});
    return module.exports;
};
const M = load('svgmotion');
const root = (def) => ({getAttribute: (n) => (n === 'data-vl-try' ? JSON.stringify(def) : null)});

test('sliders keep the 1.11.0 form, and a switch is 0 or 1 with its words', () => {
    const def = M.parseTry(root({controls: [
        {id: 'temp', label: 'Temperature', min: -5, max: 75, step: 1, value: 22, unit: '°C'},
        {id: 'iso', type: 'switch', label: 'Isolator', value: 7, off: 'Live', on: 'Isolated'},
        {id: 'third', min: 0, max: 1},
    ], rules: [{when: {iso: [1, 1]}, say: 'Safe to work.', tone: 'ok'}]}));
    assert.equal(def.kind, 'controls');
    assert.deepEqual(def.controls.map((c) => c.type), ['slider', 'switch']);
    assert.equal(def.controls[1].value, 0, 'A switch starts off unless it says 1.');
    assert.equal(def.controls[1].on, 'Isolated');
    assert.deepEqual(M.startValues(def), {temp: 22, iso: 0});
});

test('tap to find keeps 1 to 5 unique targets and counts "found"', () => {
    const targets = ['cord', 'spill', 'box', 'ladder', 'cable', 'extra'].map((id) => ({id, label: id, say: 'Found ' + id}));
    targets.splice(1, 0, {id: 'cord', label: 'twice'}, {id: '1bad'});
    const def = M.parseTry(root({find: {prompt: 'Tap the hazards', done: 'All found', targets},
        rules: [{when: {found: [5, null]}, say: 'Well spotted.', mood: 'happy'}]}));
    assert.equal(def.kind, 'find');
    assert.deepEqual(def.find.targets.map((t) => t.id), ['cord', 'spill', 'box', 'ladder', 'cable']);
    assert.deepEqual(M.startValues(def), {found: 0});
    assert.equal(def.rules.length, 1);
});

test('put in order needs 3 to 5 steps, never starts right, and counts steps in place from the first', () => {
    assert.equal(M.parseTry(root({order: {items: [{id: 'a'}, {id: 'b'}]}})), null, 'Two steps are not enough.');
    const items = ['stop', 'isolate', 'lock', 'tag', 'test'].map((id) => ({id, label: id}));
    const def = M.parseTry(root({order: {prompt: 'Lock out', items}}));
    assert.equal(def.kind, 'order');
    for (let n = 3; n <= 5; n++) {
        const list = def.order.items.slice(0, n);
        const mixed = M.shuffled(list);
        assert.equal(mixed.length, n);
        assert.ok(mixed.every((it, i) => it.id !== list[i].id), `no step starts in place (${n} steps)`);
        assert.equal(M.inPlace(mixed, list), 0);
        assert.equal(M.inPlace(list, list), n);
    }
    const partly = [items[0], items[1], items[3], items[2], items[4]];
    assert.equal(M.inPlace(partly, items), 2);
});

test('a definition with no kind, or broken JSON, gives no Try it', () => {
    assert.equal(M.parseTry(root({rules: []})), null);
    assert.equal(M.parseTry({getAttribute: () => '{oops'}), null);
    assert.equal(M.parseTry(root({find: {targets: []}})), null);
});
