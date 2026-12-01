/**
 * Run: node --test tests/svgactors.test.cjs
 * The svg-3 cast without a browser: poses, grounding, looks and effects. No packages or network.
 */
const {test} = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');

const load = (name) => {
    let source = fs.readFileSync(path.resolve(__dirname, '../amd/src', name + '.js'), 'utf8');
    const names = [...source.matchAll(/export const (\w+)/g)].map((m) => m[1]);
    source = source.replace(/export const /g, 'const ') + '\n' + names.map((n) => `exports.${n} = ${n};`).join('\n');
    const module = {exports: {}};
    vm.runInThisContext(`(function(module,exports){${source}\n})`, {filename: name})(module, module.exports);
    return module.exports;
};
const A = load('svgactors');
const {poseAt, lowest, parseLook, poseList, fxMarkup, figureMarkup} = A.internals;

test('a standing figure stands on its feet: hips 96 above the ground', () => {
    assert.ok(Math.abs(lowest(poseAt('stand', 0)) - 96) < 1.5);
});

test('every pose is grounded at a sensible height and keeps its joints in range', () => {
    const names = Object.keys(A.POSES).concat(['walk', 'run', 'scrub', 'compress', 'nod', 'gesture']);
    for (const name of names) {
        for (const ph of [0, 0.25, 0.5, 0.75]) {
            const p = poseAt(name, ph);
            const low = lowest(p);
            assert.ok(low > 10 && low < 110, `${name} hips ${low}`);
            for (const j of ['kneeF', 'knF', 'knB']) {
                if (j in p) {
                    assert.ok(p[j] >= -5 && p[j] <= 150, `${name} ${j} ${p[j]}`);
                }
            }
            assert.ok(['open', 'grip', 'point'].includes(p.hand), name);
        }
    }
    assert.ok(lowest(poseAt('kneel', 0)) < lowest(poseAt('stand', 0)) - 20);
    assert.ok(lowest(poseAt('fall', 0)) < 40, 'lying down');
});

test('moving poses repeat; compressions run at their own rate', () => {
    const a = poseAt('walk', 0);
    const b = poseAt('walk', 1);
    for (const k of Object.keys(a)) {
        assert.ok(typeof a[k] === 'string' ? a[k] === b[k] : Math.abs(a[k] - b[k]) < 1e-9, k);
    }
    const c = (u) => poseAt('compress', u * 5).spine;
    // Twelve compressions a stage: a full cycle every 1/12 of the stage.
    assert.ok(Math.abs(c(0) - c(1 / 12)) < 1e-6);
    assert.ok(Math.abs(c(0) - c(1 / 48)) > 3);
});

test('looks only take known values and safe colours', () => {
    const look = parseLook('skin:4 hair:hijab top:#0d9488 bottom:red hat:url(x) hold:clipboard hold:bomb add:gloves');
    assert.equal(look.skin, 4);
    assert.equal(look.hair, 'hijab');
    assert.equal(look.top, '#0d9488');
    assert.equal(look.bottom, undefined);
    assert.equal(look.hat, undefined);
    assert.equal(look.hold, 'clipboard');
    assert.deepEqual(look.add, ['gloves']);
    assert.deepEqual(poseList('walk dance slip'), ['walk', 'slip']);
});

test('every role draws a complete figure with joints, hands and faces, and nothing that loads or runs', () => {
    for (const [name, role] of Object.entries(A.ROLES)) {
        const svg = figureMarkup({...role, extras: role.extras, hold: 'clipboard'});
        for (const j of ['root', 'spine', 'spine2', 'head', 'shF', 'shB', 'elF', 'elB', 'hipF', 'hipB', 'knF', 'knB']) {
            assert.ok(svg.includes(`data-vl-j="${j}"`), `${name} ${j}`);
        }
        assert.equal((svg.match(/data-vl-hand="point"/g) || []).length, 2, name);
        assert.doesNotMatch(svg, /<script|on\w+=|href=|url\(|javascript:/i, name);
    }
});

test('effects are plain shapes', () => {
    for (const kind of ['sparks', 'smoke', 'steam', 'drips', 'fire']) {
        const m = fxMarkup(kind, 6);
        assert.ok(m.length > 50, kind);
        assert.doesNotMatch(m, /<script|on\w+=|href=|url\(/i, kind);
    }
});
