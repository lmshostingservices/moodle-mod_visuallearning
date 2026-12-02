/**
 * Run: node --test tests/svgmeasured.test.cjs
 * Measured people (1.13.0) without a browser: the motion gate (no stretching bones, planted feet, no frame jumps, the
 * club never through the ground), contact timing for the realism gate, and the complexity fallback.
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
const M = load('svgmeasured');
const D = (a, b) => Math.hypot(a[0] - b[0], a[1] - b[1]);
const BONES = [['ls', 'le'], ['le', 'lw'], ['rs', 're'], ['re', 'rw'], ['lh', 'lk'], ['lk', 'la'], ['rh', 'rk'], ['rk', 'ra']];

for (const name of Object.keys(M.LIBRARY.motions)) {
    test(`${name}: passes the motion gate`, () => {
        const longest = BONES.map(([a, b]) => Math.max(...M.LIBRARY.motions[name].keys.map((k) => {
            const f = M.frameAt(name, k.t);
            return D(f[a], f[b]);
        })));
        const start = M.frameAt(name, 0);
        let prev = null;
        for (let i = 0; i <= 400; i++) {
            const t = i / 400;
            const f = M.frameAt(name, t);
            BONES.forEach(([a, b], k) => assert.ok(D(f[a], f[b]) <= longest[k] * 1.08, `${name} bone ${a}-${b} stretches at ${t}`));
            const plant = M.LIBRARY.motions[name].plant || {};
            if (plant.lead && t < plant.lead[0]) {
                assert.ok(D(f.la, start.la) < 1e-9, `${name} lead foot slides at ${t}`);
            }
            if (plant.trail && t < plant.trail[0]) {
                assert.ok(D(f.ra, start.ra) < 1e-9, `${name} trail foot slides at ${t}`);
            }
            assert.ok(M.propTip(f)[1] <= 0.1 + 0.005, `${name} club goes through the ground at ${t}`);
            if (prev) {
                const jump = Math.max(...M.LIBRARY.joints.map((n) => D(f[n], prev[n])));
                assert.ok(jump <= 0.05, `${name} jumps ${jump.toFixed(3)} at ${t}`);
            }
            prev = f;
        }
    });
}

test('contact times are measured from the motion (the ball must start moving exactly then)', () => {
    assert.equal(M.IMPACT['golf-strike'], 0.864);
    assert.equal(M.IMPACT['golf-swing'], 1.02);
    assert.equal(M.IMPACT['golf-chip'], 0.825);
    assert.equal(M.IMPACT['golf-putt'], 0.9);
});

test('the club head reaches the ball at contact and moves faster just before it than at the top', () => {
    for (const name of ['golf-strike', 'golf-chip', 'golf-putt']) {
        const m = M.LIBRARY.motions[name];
        const tc = M.IMPACT[name] / m.secs;
        const at = M.propTip(M.frameAt(name, tc));
        const ball = M.LIBRARY.ball;
        assert.ok(Math.abs(at[0] - ball[0]) < 0.06, `${name} misses the ball: ${at[0].toFixed(3)} vs ${ball[0]}`);
        // The club is at (or near) its fastest at contact, never slowing to a stop at the ball.
        const speed = (t) => D(M.propTip(M.frameAt(name, t - 0.005)), M.propTip(M.frameAt(name, t)));
        let top = 0;
        for (let t = 0.1; t <= tc; t += 0.005) {
            top = Math.max(top, speed(t));
        }
        assert.ok(speed(tc) >= top * 0.8, `${name} club slows into the ball: ${speed(tc)} vs ${top}`);
    }
});

test('complex motion falls back to its simple version unless allowed', () => {
    assert.equal(M.resolveMotion('golf-swing', false), 'golf-strike');
    assert.equal(M.resolveMotion('golf-swing', true), 'golf-swing');
    assert.equal(M.resolveMotion('golf-putt', false), 'golf-putt');
    assert.equal(M.resolveMotion('moonwalk', true), null);
});
