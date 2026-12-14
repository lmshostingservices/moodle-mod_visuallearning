// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * Motion Explainer: kinetic-infographic beats drawn by the lesson itself, one beat per card.
 *
 * The AI writes no drawing and no code: each beat names one part from a fixed library and fills a few fields of plain
 * text and numbers (checked on the server by \mod_visuallearning\local\explainer). The part is drawn on a 1600 x 900
 * stage that scales to the picture area, and plays while its card is read.
 *
 * @module     mod_visuallearning/explainer
 * @copyright  2026 LMS Hosting Services
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

const WIDTH = 1600;
const REDUCED = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

/** @type {Object} icon key => [viewBox, path], sent with the lesson (only the icons it uses) */
let icons = {};

const esc = (s) => String(s === undefined || s === null ? '' : s).replace(/[&<>"']/g,
    (c) => ({'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'})[c]);

/**
 * Escaped text, with words in {braces} in the accent colour.
 *
 * @param {string} s
 * @param {string} cls extra class for the marked words
 * @returns {string}
 */
const hl = (s, cls = '') => esc(s).replace(/\{(.+?)\}/g, `<mark class="${cls}">$1</mark>`);
const plain = (s) => String(s === undefined || s === null ? '' : s).replace(/[{}]/g, '');
const dl = (t) => `--d:${Number(t).toFixed(2)}s;`;
const TONES = {good: 'var(--good)', bad: 'var(--bad)', neutral: 'var(--neu)', two: 'var(--two)', ink: 'var(--ink)',
    warning: 'var(--warn)'};
const tone = (t) => TONES[t] || 'var(--acc)';
const list = (v) => (Array.isArray(v) ? v : []);
const num = (v, d = 0) => (Number.isFinite(Number(v)) ? Number(v) : d);

/**
 * A heading line.
 *
 * @param {string} text
 * @param {number} delay
 * @param {string} cls
 * @returns {string}
 */
const head = (text, delay = 0, cls = '') => (text ? `<div class="h ${cls} u" style="${dl(delay)}">${hl(text)}</div>` : '');

/**
 * An icon from the lesson's icon set.
 *
 * @param {string} name
 * @param {string} cls
 * @returns {string}
 */
const ic = (name, cls = '') => {
    const f = icons[name] || icons.star || ['0 0 24 24', ''];
    return `<svg class="ic ${cls}" viewBox="${esc(f[0])}" aria-hidden="true" focusable="false">`
        + `<path fill="currentColor" d="${esc(f[1])}"/></svg>`;
};

/**
 * A number that counts up when the beat plays.
 *
 * @param {number} to
 * @param {Object} o prefix, suffix, delay, class, decimals
 * @returns {string}
 */
const count = (to, o = {}) => {
    const value = num(to);
    const dec = o.dec !== undefined ? o.dec : (String(value).split('.')[1] || '').length;
    const pre = esc(o.pre || '');
    const suf = esc(o.suf || '');
    return `<b class="cnt ${o.cls || ''}" data-to="${value}" data-dec="${dec}" data-pre="${pre}" data-suf="${suf}"`
        + ` data-d="${num(o.d)}">${pre}${(0).toFixed(dec)}${suf}</b>`;
};

/**
 * A row of people icons.
 *
 * @param {number} n
 * @param {string} t tone
 * @param {number} d0 first delay
 * @param {number} step
 * @returns {string}
 */
const people = (n, t, d0, step = 0.07) => Array.from({length: n},
    (_, i) => `<i class="pp p glow" style="${dl(d0 + i * step)}color:${tone(t)}">${ic('person')}</i>`).join('');

const PIECES = ['var(--acc)', 'var(--two)', 'var(--good)', 'var(--warn)', 'var(--neu)', '#6f42c1'];

/**
 * The parts: each draws one beat. "min" is the shortest time (ms) the beat needs to play out.
 */
const PARTS = {
    title: {
        r: (b) => (b.kicker ? `<span class="pill u">${esc(b.kicker)}</span>` : '') + head(b.text, 0.15, 'xl')
            + (b.sub ? `<div class="sub u" style="${dl(0.6)}">${hl(b.sub)}</div>` : ''),
    },
    spotlight: {
        r: (b) => `<div class="spot xc p" style="--c:${tone(b.tone)}"><i></i><i></i>${ic(b.icon)}</div>`
            + head(b.label, 0.5) + (b.text ? `<div class="sub u" style="${dl(0.8)}">${hl(b.text)}</div>` : ''),
    },
    quote: {
        r: (b) => `<div class="qm p">“</div><div class="h q u" style="${dl(0.3)}">${hl(b.text)}</div>`
            + `<div class="who u" style="${dl(0.9)}"><b>${esc(b.who)}</b>${b.role ? ' · ' + esc(b.role) : ''}</div>`,
    },
    headline: {
        r: (b) => head(b.title) + `<div class="news xc u" style="${dl(0.35)}"><div class="src">`
            + `<span class="logo">${esc(String(b.source || '?').charAt(0))}</span>`
            + `<div><b>${esc(b.source)}</b><small>${esc(b.date)}</small></div></div>`
            + `<div class="paper">${hl(b.text, 'sw')}</div></div>`,
    },
    chips: {
        r: (b) => head(b.title) + '<div class="chips">'
            + list(b.items).map((x, i) => `<span class="chip p" style="${dl(0.6 + i * 0.22)}">${hl(x)}</span>`).join('')
            + '</div>',
    },
    mystery: {
        min: 5600,
        r: (b) => head(b.title) + `<div class="mys xc u" style="${dl(0.4)}"><div class="ml">${esc(b.label)}</div>`
            + `<div class="mv"><span class="val">${esc(b.reveal)}</span><span class="q">?</span></div></div>`,
    },
    scenario: {
        min: 5600,
        r: (b) => head(b.title) + `<div class="scen xc u" style="${dl(0.3)}">`
            + `<span class="sic p" style="${dl(0.6)}">${ic(b.icon || 'home')}</span><div>`
            + `<div class="slab">${hl(b.label)}</div>`
            + list(b.rows).map((r, i) => `<div class="kv u" style="${dl(1 + i * 0.6)}"><small>${esc(r.k)}</small>`
                + `<b>${esc(r.v)}</b></div>`).join('')
            + (b.result ? `<div class="kv res p" style="${dl(1.4 + list(b.rows).length * 0.6)}">`
                + `<small>${esc(b.result.k)}</small><b>${esc(b.result.v)}</b></div>` : '')
            + '</div></div>',
    },
    definition: {
        r: (b) => `<div class="def xc u" style="${dl(0.2)}"><div class="dt2">${esc(b.term)}</div>`
            + (b.kind ? `<div class="dk">${esc(b.kind)}</div>` : '')
            + `<i class="ul gx" style="${dl(0.7)}"></i><div class="dm2 u" style="${dl(1)}">${hl(b.meaning)}</div>`
            + (b.example ? `<div class="dx u" style="${dl(1.6)}">“${esc(b.example)}”</div>` : '') + '</div>',
    },
    myth: {
        min: 6000,
        r: (b) => head(b.title) + '<div class="myth">'
            + `<div class="mrow2 m1 xc u" style="${dl(0.3)}"><span class="mtag" style="background:var(--bad)">`
            + `${esc(b.mythlabel || 'Myth')}</span><span class="mtx">${hl(b.myth)}`
            + `<i class="strike gx" style="${dl(1.6)}"></i></span></div>`
            + `<div class="mrow2 xc u" style="${dl(2.3)}"><span class="mtag" style="background:var(--good)">`
            + `${esc(b.factlabel || 'Fact')}</span><span class="mtx">${hl(b.fact)}</span></div></div>`,
    },
    typewriter: {
        min: (b) => String(b.text).split(' ').length * 200 + 3200,
        r: (b) => {
            let inside = false;
            const words = String(b.text).split(' ');
            const html = words.map((t, i) => {
                if (t.includes('{')) {
                    inside = true;
                }
                const accent = inside;
                if (t.includes('}')) {
                    inside = false;
                }
                return `<span class="tw u ${accent ? 'acc' : ''}" style="${dl(0.2 + i * 0.2)}">${esc(plain(t))}</span>`;
            }).join(' ');
            return `<div class="h xl twr">${html}</div>`
                + (b.sub ? `<div class="sub u" style="${dl(0.5 + words.length * 0.2)}">${hl(b.sub)}</div>` : '');
        },
    },
    callout: {
        r: (b) => {
            const c = tone({danger: 'bad', success: 'good', info: 'two'}[b.tone] || 'warning');
            const icon = b.icon || {danger: 'ban', info: 'info', success: 'ok'}[b.tone] || 'warn';
            return `<div class="call xc u" style="--c:${c};${dl(0.2)}"><span class="spot p" style="--c:${c};${dl(0.4)}">`
                + `<i></i><i></i>${ic(icon)}</span><div>${head(b.title, 0.7, 'left')}`
                + `<div class="sub left u" style="${dl(1.1)}">${hl(b.text)}</div></div></div>`;
        },
    },
    crowd: {
        min: 5600,
        r: (b) => {
            const n = Math.max(1, Math.min(30, num(b.count, 6)));
            const labeltone = b.flip ? b.fliptone : b.tone;
            return head(b.title) + `<div class="crowd ${n > 14 ? 'sm' : ''}">${people(n, b.tone, 0.3)}</div>`
                + (b.label ? `<div class="tagl u" style="${dl(0.6 + n * 0.07)}background:${tone(labeltone)}">`
                    + `${hl(b.label)}</div>` : '');
        },
        a: (el, b, later) => {
            if (!b.flip) {
                return;
            }
            el.querySelectorAll('.pp').forEach((p, i) => {
                if (i < num(b.flip)) {
                    later(1500 + i * 240, () => {
                        p.style.color = tone(b.fliptone || 'good');
                    });
                }
            });
        },
    },
    split: {
        r: (b) => head(b.title) + '<div class="split">' + [b.left || {}, b.right || {}].map((g, k) =>
            `<div class="grp"><div class="crowd sm">${people(Math.min(8, num(g.count, 6)), g.tone, 0.4 + k * 0.6)}</div>`
            + `<div class="tagl u" style="${dl(1 + k * 0.6)}background:${tone(g.tone)}">${hl(g.label)}</div></div>`)
            .join(`<div class="vs p" style="${dl(0.8)}">vs</div>`) + '</div>',
    },
    chat: {
        min: (b) => list(b.lines).length * 1300 + 2600,
        r: (b) => head(b.title) + '<div class="chat">' + list(b.lines).map((l, i) => {
            const right = l.side === 'r';
            return `<div class="ln ${right ? 'r' : ''} u" style="${dl(0.3 + i * 1.2)}">`
                + `<span class="av" style="background:${right ? 'var(--acc)' : 'var(--two)'}">`
                + `${esc(String(l.who || '?').charAt(0))}</span><div class="bub xc"><small>${esc(l.who)}</small>`
                + `${hl(l.text)}</div></div>`;
        }).join('') + '</div>',
    },
    network: {
        min: 5200,
        r: (b) => {
            const n = Math.max(3, Math.min(8, num(b.count, 6)));
            const pts = Array.from({length: n}, (_, i) => {
                const a = -Math.PI / 2 + i * 2 * Math.PI / n;
                return [550 + 430 * Math.cos(a), 300 + 230 * Math.sin(a)];
            });
            const spokes = pts.map((p, i) => `<line x1="550" y1="300" x2="${p[0]}" y2="${p[1]}" pathLength="1"`
                + ` class="dr" style="${dl(0.6 + i * 0.15)}"/>`).join('');
            const rim = pts.map((p, i) => {
                const q = pts[(i + 1) % n];
                return `<line class="lk dr" x1="${p[0]}" y1="${p[1]}" x2="${q[0]}" y2="${q[1]}" pathLength="1"`
                    + ` style="${dl(1.8 + i * 0.15)}"/>`;
            }).join('');
            const nodes = pts.map((p, i) => `<div class="nd xc p" style="left:${p[0]}px;top:${p[1]}px;`
                + `${dl(0.9 + i * 0.15)}">${ic('person')}</div>`).join('');
            return head(b.title) + `<div class="net"><svg viewBox="0 0 1100 600">${spokes}${rim}</svg>`
                + `<div class="nc p" style="${dl(0.2)}">${hl(b.center)}</div>${nodes}</div>`;
        },
    },
    venn: {
        r: (b) => head(b.title) + `<div class="venn"><div class="vc a">${hl(b.a)}</div><div class="vc b">${hl(b.b)}</div>`
            + `<div class="vm p" style="${dl(1.4)}">${hl(b.middle)}</div></div>`,
    },
    groups: {
        r: (b) => {
            const l = b.left || {};
            const r = b.right || {};
            return head(b.title) + `<div class="gbx"><div class="gb xc u" style="--c:${tone(l.tone)};${dl(0.4)}">`
                + `<span class="gl2">${hl(l.label)}</span><div class="crowd sm">`
                + `${people(Math.min(9, num(l.count, 6)), l.tone, 0.7, 0.1)}</div></div>`
                + `<div class="gb xc u" style="--c:${tone(r.tone)};${dl(1.4)}"><span class="gl2">${hl(r.label)}</span>`
                + `<span class="solo p" style="${dl(1.8)}">${ic(r.icon || 'person')}</span></div></div>`;
        },
    },
    persona: {
        r: (b) => `<div class="per xc u" style="${dl(0.2)}"><span class="pa p" style="${dl(0.4)}">`
            + `${ic(b.icon || 'person')}</span><div class="pi"><b>${esc(b.name)}</b><small>${esc(b.role)}</small>`
            + `<div class="pq u" style="${dl(0.9)}">“${hl(b.quote)}”</div>`
            + (list(b.needs).length ? '<div class="pch">' + list(b.needs).map((x, i) =>
                `<span class="p" style="${dl(1.5 + i * 0.2)}">${hl(x)}</span>`).join('') + '</div>' : '')
            + '</div></div>',
    },
    org: {
        r: (b) => {
            const kids = list(b.children).slice(0, 4);
            const xs = kids.map((_, i) => 1300 * (i + 0.5) / Math.max(1, kids.length));
            const node = (o, x, y, d, top) => `<div class="on2 xc p" style="left:${x}px;top:${y}px;${dl(d)}">`
                + `<span class="oa">${ic(o.icon || (top ? 'boss' : 'person'))}</span><b>${hl(o.label)}</b>`
                + (o.role ? `<small>${esc(o.role)}</small>` : '') + '</div>';
            const lines = xs.map((x, i) => `<path d="M650 232 V282 H${x} V330" pathLength="1" class="dr"`
                + ` style="${dl(0.6 + i * 0.15)}"/>`).join('');
            return head(b.title) + `<div class="org"><svg viewBox="0 0 1300 560">${lines}</svg>`
                + node(b.top || {}, 650, 0, 0.2, true) + kids.map((c, i) => node(c, xs[i], 330, 1.1 + i * 0.2)).join('')
                + '</div>';
        },
    },
    bignum: {
        r: (b) => {
            const o = {pre: b.prefix, suf: b.suffix};
            const range = list(b.range);
            const places = (v) => (String(num(v)).split('.')[1] || '').length;
            const dec = Math.max(places(range[0]), places(range[1]));
            const value = range.length === 2
                ? count(range[0], {...o, d: 0.5, dec}) + '<span class="dash">–</span>'
                    + count(range[1], {...o, d: 0.9, cls: 'acc', dec})
                : count(b.value, {...o, d: 0.5, cls: 'acc'});
            return (b.label ? `<div class="sub u" style="${dl(0.2)}">${hl(b.label)}</div>` : '')
                + `<div class="num u" style="${dl(0.35)}">${value}</div>`
                + (b.delta ? `<span class="delta p" style="${dl(2)}">${esc(b.delta)}</span>` : '');
        },
    },
    stats: {
        r: (b) => head(b.title) + '<div class="stats">' + list(b.items).slice(0, 4).map((s, i) =>
            `<div class="stat xc u" style="${dl(0.4 + i * 0.25)}">`
            + `${count(s.value, {pre: s.prefix, suf: s.suffix, d: 0.6 + i * 0.25})}<span>${hl(s.label)}</span></div>`)
            .join('') + '</div>',
    },
    bars: {
        min: (b) => list(b.items).length * 900 + 3600,
        r: (b) => {
            const items = list(b.items).slice(0, 5);
            const values = items.map((x) => num(x.value));
            const mx = Math.max(...values, 0);
            const mn = Math.min(...values, 0);
            const bars = items.map((x, i) => {
                const h = mx === mn ? 70 : 28 + (num(x.value) - mn * 0.9) / (mx - mn * 0.9) * 50;
                const st = 0.5 + i * 0.9;
                return `<div class="bar" style="color:${tone(x.tone)}">`
                    + `<div class="bv u" style="${dl(st + 0.6)}">${esc(x.display !== undefined ? x.display : x.value)}</div>`
                    + `<div class="bb gy" style="height:${h}%;${dl(st)}"></div>`
                    + `<div class="bl u" style="${dl(st + 0.3)}">${hl(x.label)}`
                    + (x.note ? `<small>${esc(x.note)}</small>` : '') + '</div></div>';
            }).join('');
            return head(b.title) + `<div class="bars">${bars}</div>`
                + (b.source ? `<div class="srcl f" style="${dl(1)}">${esc(b.source)}</div>` : '');
        },
    },
    line: {
        min: 5000,
        r: (b) => {
            const p = list(b.points).map((v) => num(v)).slice(0, 24);
            if (p.length < 2) {
                return head(b.title);
            }
            const w = 1240;
            const h = 420;
            const mx = Math.max(...p);
            const mn = Math.min(...p);
            const xs = (i) => 30 + i * (w - 60) / (p.length - 1);
            const ys = (v) => 30 + (mx - v) / ((mx - mn) || 1) * (h - 90);
            const pts = p.map((v, i) => `${xs(i)},${ys(v)}`).join(' ');
            const last = p.length - 1;
            const mark = b.mark && Number.isInteger(b.mark.i) && b.mark.i >= 0 && b.mark.i < last ? b.mark : null;
            const after = mark ? `<polyline points="${p.slice(mark.i).map((v, j) => `${xs(j + mark.i)},${ys(v)}`).join(' ')}"`
                + ` class="ln2 bad dr" pathLength="1" style="${dl(2)}animation-duration:1.2s"/>`
                + `<circle class="p mkdot" style="${dl(1.2)}" cx="${xs(mark.i)}" cy="${ys(p[mark.i])}" r="14"/>` : '';
            const labels = list(b.labels).slice(0, p.length).map((t, i) =>
                `<text class="xt" x="${xs(i)}" y="${h + 42}" text-anchor="middle">${esc(t)}</text>`).join('');
            const pos = (i) => `left:${xs(i) / w * 100}%;top:${ys(p[i]) / (h + 50) * 100}%;`;
            return head(b.title) + `<div class="lc u" style="${dl(0.2)}"><svg viewBox="0 0 ${w} ${h + 50}">`
                + `<line x1="0" x2="${w}" y1="${h}" y2="${h}" class="base2"/>`
                + `<path class="area f" style="${dl(1.4)}" d="M${xs(0)},${h} L${pts.replace(/ /g, ' L')} L${xs(last)},${h}Z"/>`
                + `<polyline points="${pts}" class="ln2 dr" pathLength="1" style="${dl(0.5)}animation-duration:1.6s"/>`
                + after + labels + `<circle class="pulse" cx="${xs(last)}" cy="${ys(p[last])}" r="16"/>`
                + `<circle class="pt p" style="${dl(2)}" cx="${xs(last)}" cy="${ys(p[last])}" r="14"/></svg>`
                + (b.note ? `<div class="lnote p" style="${pos(last)}${dl(2.2)}">${esc(b.note)}</div>` : '')
                + (mark ? `<div class="mk p" style="${pos(mark.i)}${dl(1.3)}">${esc(mark.label)}</div>` : '') + '</div>';
        },
    },
    donut: {
        r: (b) => {
            const v = Math.max(0, Math.min(100, num(b.value)));
            return `<div class="donut"><div class="dw p"><svg viewBox="0 0 400 400">`
                + '<circle cx="200" cy="200" r="160" class="trk2"/>'
                + `<circle class="arc" cx="200" cy="200" r="160" pathLength="100" style="--o:${100 - v}"/></svg>`
                + `${count(v, {suf: '%', d: 0.5})}</div>${head(b.label, 0.6, 'left')}</div>`;
        },
    },
    gauge: {
        r: (b) => {
            const v = Math.max(0, Math.min(100, num(b.value)));
            let c = 'var(--good)';
            if (v > 66) {
                c = 'var(--bad)';
            } else if (v > 33) {
                c = 'var(--acc)';
            }
            const arc = 'M60 350 A290 290 0 0 1 640 350';
            return head(b.label) + `<div class="gauge u" style="${dl(0.2)}"><svg viewBox="0 0 700 390">`
                + `<path d="${arc}" class="trk3"/><path class="arc" d="${arc}" pathLength="100"`
                + ` style="--o:${100 - v};stroke:${c}"/><g class="ndl" style="--r:${-90 + v * 1.8}deg">`
                + '<line x1="350" y1="350" x2="350" y2="140"/><circle cx="350" cy="350" r="22"/></g></svg>'
                + `<span class="gl lo">${esc(b.low)}</span><span class="gl hi">${esc(b.high)}</span></div>`;
        },
    },
    meter: {
        r: (b) => head(b.title) + '<div class="meter">' + list(b.items).slice(0, 5).map((m, i) => {
            const v = Math.max(0, Math.min(100, num(m.value)));
            return `<div class="mrow u" style="${dl(0.3 + i * 0.3)}"><span>${hl(m.label)}</span><div class="trk">`
                + `<div class="fill gx" style="width:${v}%;${dl(0.5 + i * 0.3)}background:${tone(m.tone)}"></div></div>`
                + `${count(v, {suf: '%', d: 0.5 + i * 0.3})}</div>`;
        }).join('') + '</div>',
    },
    trend: {
        r: (b) => {
            const up = b.dir !== 'down';
            const c = up ? 'var(--good)' : 'var(--bad)';
            return `<div class="trend"><svg viewBox="0 0 560 360" class="${up ? '' : 'flip'}">`
                + `<path d="M30 320 L190 200 L290 260 L520 50" stroke="${c}" pathLength="1" class="dr"`
                + ` style="${dl(0.3)}animation-duration:1.2s"/><path d="M420 50 H520 V150" stroke="${c}" pathLength="1"`
                + ` class="dr" style="${dl(1.4)}animation-duration:.4s"/></svg><div>`
                + `<div class="sub left u" style="${dl(0.3)}">${hl(b.label)}</div>`
                + `<div class="num sm" style="color:${c}">${count(b.value, {pre: b.prefix, suf: b.suffix, d: 0.6})}</div>`
                + (b.note ? `<div class="sub left small u" style="${dl(1.2)}">${hl(b.note)}</div>` : '') + '</div></div>';
        },
    },
    funnel: {
        r: (b) => {
            const items = list(b.items).slice(0, 5);
            return head(b.title) + '<div class="fun">' + items.map((x, i) =>
                `<div class="fr dn" style="width:${100 - i * (55 / Math.max(1, items.length - 1))}%;${dl(0.4 + i * 0.5)}`
                + `background:color-mix(in srgb,var(--acc) ${100 - i * 22}%,var(--ink))">${hl(x.label)} `
                + `${count(x.value, {d: 0.6 + i * 0.5})}</div>`).join('') + '</div>';
        },
    },
    statcards: {
        r: (b) => {
            const items = list(b.items).slice(0, 4);
            return head(b.title) + `<div class="scards" style="grid-template-columns:repeat(${items.length},1fr)">`
                + items.map((c, i) => `<div class="sc xc u" style="--c:${tone(c.tone)};${dl(0.4 + i * 0.45)}">`
                    + `<span class="sl">${hl(c.label)}</span><span class="si p" style="${dl(0.6 + i * 0.45)}">`
                    + `${ic(c.icon || 'star')}</span><span class="sv p ${String(c.value).length > 7 ? 'long' : ''}"`
                    + ` style="${dl(0.8 + i * 0.45)}">${esc(c.value)}</span>`
                    + (c.text ? `<span class="st2">${hl(c.text)}</span>` : '') + '</div>').join('')
                + '</div>' + (b.source ? `<div class="srcl f" style="${dl(1.5)}">${esc(b.source)}</div>` : '');
        },
    },
    waffle: {
        min: 5200,
        r: (b) => {
            const v = Math.max(0, Math.min(100, Math.round(num(b.value))));
            const cells = Array.from({length: 100}, (_, i) => (i < v
                ? `<i class="on" style="${dl(0.5 + i * 0.02)}"></i>` : '<i></i>')).join('');
            return head(b.title) + `<div class="wfr"><div class="waf">${cells}</div><div class="wft">`
                + `${count(v, {d: 0.5, cls: 'acc'})}<div class="sub left u" style="${dl(0.8)}">${hl(b.label)}</div></div></div>`;
        },
    },
    vsnum: {
        r: (b) => {
            const box = (x, d, acc) => `<div class="vnb u" style="${dl(d)}"><div class="sub">${hl(x.label)}</div>`
                + `${count(x.value, {pre: x.prefix, suf: x.suffix, d: d + 0.2, cls: acc ? 'acc' : ''})}</div>`;
            return head(b.title) + `<div class="vn">${box(b.left || {}, 0.3)}<span class="vna p" style="${dl(1.2)}">`
                + `${ic('arrowr')}</span>${box(b.right || {}, 1.5, true)}</div>`;
        },
    },
    stacked: {
        min: (b) => list(b.items).length * 500 + 3000,
        r: (b) => {
            const items = list(b.items).slice(0, 6);
            const sum = items.reduce((a, x) => a + Math.max(0, num(x.value)), 0) || 1;
            return head(b.title) + '<div class="sb2">' + items.map((x, i) =>
                `<div class="seg2" style="flex:${Math.max(0.01, num(x.value))} 1 0">`
                + `<div class="sbar gx" style="${dl(0.4 + i * 0.45)}background:${PIECES[i % 6]}">`
                + `${Math.round(num(x.value) / sum * 100)}%</div><div class="slab2 u" style="${dl(0.6 + i * 0.45)}">`
                + `<i style="background:${PIECES[i % 6]}"></i>${hl(x.label)}</div></div>`).join('') + '</div>';
        },
    },
    ranking: {
        min: (b) => list(b.items).length * 400 + 3000,
        r: (b) => {
            const items = list(b.items).slice(0, 6).sort((a, c) => num(c.value) - num(a.value));
            const mx = Math.max(...items.map((x) => num(x.value)), 1);
            return head(b.title) + '<div class="rk">' + items.map((x, i) =>
                `<div class="rr u" style="${dl(0.3 + i * 0.35)}"><b>${i + 1}</b><span>${hl(x.label)}</span>`
                + `<div class="rt"><div class="rf gx ${i ? 'later' : ''}" style="width:${num(x.value) / mx * 100}%;`
                + `${dl(0.45 + i * 0.35)}"></div></div>`
                + `<em>${esc(x.display !== undefined ? x.display : num(x.value) + '%')}</em></div>`).join('') + '</div>';
        },
    },
    piles: {
        min: (b) => list(b.items).reduce((a, x) => a + Math.min(12, num(x.count, 1)), 0) * 80 + 3200,
        r: (b) => {
            let t = 0.3;
            const stacks = list(b.items).slice(0, 5).map((x) => {
                const coins = Array.from({length: Math.max(1, Math.min(12, num(x.count, 1)))}, () => {
                    t += 0.08;
                    return `<i class="coin dn" style="${dl(t)}"></i>`;
                }).join('');
                return `<div class="pl2"><b class="p" style="${dl(t + 0.2)}">${esc(x.display)}</b>`
                    + `<div class="stk">${coins}</div><span>${hl(x.label)}</span></div>`;
            }).join('');
            return head(b.title) + `<div class="pls">${stacks}</div>`
                + (b.note ? `<div class="srcl f" style="${dl(1)}">${esc(b.note)}</div>` : '');
        },
    },
    versus: {
        r: (b) => head(b.title) + '<div class="vsr">' + [b.left || {}, b.right || {}].map((c, k) =>
            `<div class="vcard xc u" style="--c:${tone(c.tone)};${dl(0.4 + k * 0.5)}"><div class="vl">${hl(c.label)}</div>`
            + `<div class="vi">${ic(c.icon || 'star')}</div>` + (c.text ? `<p>${hl(c.text)}</p>` : '')
            + (c.verdict === 'yes' || c.verdict === 'no' ? `<span class="ver p" style="${dl(1.9 + k * 0.4)}">`
                + `${ic(c.verdict === 'yes' ? 'check' : 'x')}</span>` : '') + '</div>')
            .join(`<div class="or p" style="${dl(0.8)}">${esc(b.or || 'or')}</div>`) + '</div>',
    },
    balance: {
        r: (b) => {
            const t = {left: -10, right: 10}[b.tilt] || 0;
            const pan = (p, x, d) => `<div class="pan" style="left:${x}px"><div class="str"></div>`
                + `<div class="pl xc p" style="--c:${tone(p.tone)};${dl(d)}">${ic(p.icon || 'star')}${hl(p.label)}</div></div>`;
            return head(b.title) + `<div class="bal" style="--t:${t}deg"><div class="fulc"></div>`
                + `<div class="beam u" style="${dl(0.2)}">${pan(b.left || {}, 0, 0.5)}${pan(b.right || {}, 900, 0.7)}</div></div>`;
        },
    },
    proscons: {
        min: (b) => (list(b.pros).length + list(b.cons).length) * 500 + 3200,
        r: (b) => {
            const col = (items, cls, icon, d0, label) => `<div><h3 class="u ${cls}" style="${dl(0.3)}">${esc(label)}</h3><ul>`
                + list(items).slice(0, 4).map((x, i) => `<li class="u" style="${dl(d0 + i * 0.5)}">`
                    + `<span class="k ${cls}">${ic(icon)}</span>${hl(x)}</li>`).join('') + '</ul></div>';
            return head(b.title) + '<div class="pc">' + col(b.pros, 'good', 'check', 0.6, b.proslabel || 'Pros')
                + col(b.cons, 'bad', 'x', 0.85, b.conslabel || 'Cons') + '</div>';
        },
    },
    matrix: {
        r: (b) => {
            const pick = Math.max(0, Math.min(3, num(b.pick)));
            const pos = [[25, 38], [75, 38], [25, 88], [75, 88]][pick];
            return head(b.title) + `<div class="mx u" style="${dl(0.3)}">`
                + list(b.quads).slice(0, 4).map((q, i) => `<div class="mq ${i === pick ? 'pk' : ''}">${hl(q)}</div>`).join('')
                + `<span class="ax x">${esc(b.x)}</span><span class="ax y">${esc(b.y)}</span>`
                + `<i class="mdot" style="left:${pos[0]}%;top:${pos[1]}%"></i></div>`;
        },
        a: (el, b, later) => later(2300, () => {
            const q = el.querySelector('.mq.pk');
            if (q) {
                q.classList.add('on');
            }
        }),
    },
    tag: {
        r: (b) => head(b.title) + '<div class="tagw"><svg viewBox="0 0 220 200">'
            + `<path d="M10 10 C60 80 120 150 190 175" pathLength="1" class="dr" style="${dl(0.1)}"/></svg>`
            + `<div class="tagp" style="--c:${tone(b.tone || 'ink')}">${esc(b.text)}</div></div>`
            + (b.sub ? `<div class="sub u" style="${dl(1.2)}">${hl(b.sub)}</div>` : ''),
    },
    transfer: {
        r: (b) => {
            const party = (p, x, k) => `<div class="xp p" style="left:${x}px;--c:${tone(p.tone)};${dl(0.3 + k * 0.3)}">`
                + `<span class="av2">${ic(p.icon || 'person')}</span>${hl(p.label)}</div>`;
            return head(b.title) + '<div class="xfer"><svg viewBox="0 0 1200 260">'
                + `<line x1="270" y1="130" x2="930" y2="130" class="f" style="${dl(0.9)}"/></svg>`
                + party(b.from || {}, 0, 0) + party(b.to || {}, 940, 1)
                + `<span class="xi">${ic((b.item && b.item.icon) || 'dollar')}</span>`
                + `<div class="xv p" style="${dl(2.6)}">${esc(b.value)}</div></div>`;
        },
    },
    beforeafter: {
        min: 5600,
        r: (b) => {
            const side = (x, cls) => `<div class="bap ${cls}"><div class="bai"><span class="pill">${esc(x.label)}</span>`
                + `<span class="bic">${ic(x.icon || 'star')}</span><b>${hl(x.text)}</b></div></div>`;
            return head(b.title) + `<div class="ba xc u" style="${dl(0.2)}">${side(b.before || {}, 'b4')}`
                + `${side(b.after || {}, 'af')}<i class="bah"></i></div>`;
        },
    },
    table: {
        min: (b) => list(b.rows).length * 500 + 3000,
        r: (b) => {
            const cols = list(b.cols).slice(0, 4);
            const cell = (v, d) => {
                if (v === true || v === false) {
                    return `<span class="tk ${v ? 'yes' : 'no'} p" style="${dl(d)}">${ic(v ? 'check' : 'x')}</span>`;
                }
                return `<span class="u" style="${dl(d)}">${hl(v)}</span>`;
            };
            return head(b.title) + `<div class="tbl xc u" style="${dl(0.2)}grid-template-columns:1.5fr repeat(${cols.length},1fr)">`
                + '<span class="th"></span>' + cols.map((c) => `<span class="th">${hl(c)}</span>`).join('')
                + list(b.rows).slice(0, 5).map((r, i) => `<span class="tl2 u" style="${dl(0.5 + i * 0.5)}">${hl(r.label)}</span>`
                    + cols.map((c, j) => `<span class="tc">${cell(list(r.cells)[j], 0.7 + i * 0.5 + j * 0.1)}</span>`).join(''))
                    .join('') + '</div>';
        },
    },
    spectrum: {
        r: (b) => head(b.title) + `<div class="spec u" style="${dl(0.2)}"><div class="sbar3 ${b.scale === 'risk' ? 'risk' : ''}">`
            + `</div><div class="smk" style="left:${Math.max(0, Math.min(100, num(b.value, 50)))}%">`
            + `<span class="sbub">${hl(b.label)}</span></div><div class="sends"><span>${hl(b.left)}</span>`
            + (b.middle ? `<span>${hl(b.middle)}</span>` : '') + `<span>${hl(b.right)}</span></div></div>`,
    },
    gap: {
        r: (b) => {
            const now = b.now || {};
            const goal = b.goal || {};
            return head(b.title) + `<div class="gp"><div class="gc xc u" style="${dl(0.3)}">`
                + `<span class="pill quiet">${esc(now.label)}</span><b>${hl(now.text)}</b></div>`
                + `<svg viewBox="0 0 360 300"><path d="M10 270 C120 270 200 60 340 60" pathLength="1" class="dr"`
                + ` style="${dl(1)}"/><path d="M310 30 L345 60 L310 90" pathLength="1" class="dr"`
                + ` style="${dl(1.8)}animation-duration:.3s"/></svg>`
                + `<div class="gc gg xc u" style="${dl(1.9)}"><span class="pill">${esc(goal.label)}</span>`
                + `<b>${hl(goal.text)}</b></div>`
                + (b.gap ? `<div class="gpl p" style="${dl(2.3)}">${hl(b.gap)}</div>` : '') + '</div>';
        },
    },
    flow: {
        min: (b) => list(b.steps).length * 800 + 3000,
        r: (b) => head(b.title) + '<div class="flow">' + list(b.steps).slice(0, 5).map((s, i) =>
            (i ? `<svg class="arr" viewBox="0 0 90 40"><path d="M6 20H80M66 7l14 13-14 13" pathLength="1" class="dr"`
                + ` style="${dl(0.4 + i * 0.8)}animation-duration:.5s"/></svg>` : '')
            + `<div class="fn p" style="${dl(0.5 + i * 0.8 + (i ? 0.3 : 0))}"><span class="fc">${ic(s.icon || 'star')}</span>`
            + `<b>${hl(s.label)}</b></div>`).join('') + '</div>',
    },
    timeline: {
        min: (b) => list(b.items).length * 550 + 3200,
        r: (b) => {
            const items = list(b.items).slice(0, 6);
            return head(b.title) + `<div class="tl"><div class="tline gx" style="${dl(0.3)}"></div>`
                + items.map((it, i) => `<div class="tp ${i % 2 ? 'lo' : ''}" style="left:${(i + 0.5) / items.length * 100}%">`
                    + `<i class="dot p" style="${dl(0.7 + i * 0.55)}"></i><div class="tt u" style="${dl(0.85 + i * 0.55)}">`
                    + `<b>${esc(it.when)}</b><span>${hl(it.label)}</span></div></div>`).join('') + '</div>';
        },
    },
    cycle: {
        r: (b) => {
            const steps = list(b.steps).slice(0, 6);
            return head(b.title) + '<div class="cyc"><svg viewBox="0 0 760 700"><circle cx="380" cy="350" r="300"'
                + ` pathLength="1" class="dr" style="${dl(0.2)}animation-duration:1.4s"/></svg><div class="orb"><i></i></div>`
                + steps.map((s, i) => {
                    const a = -Math.PI / 2 + i * 2 * Math.PI / steps.length;
                    return `<div class="cn xc p" style="left:${380 + 300 * Math.cos(a)}px;top:${350 + 300 * Math.sin(a)}px;`
                        + `${dl(0.6 + i * 0.35)}"><small>${i + 1}</small>${hl(s)}</div>`;
                }).join('') + `<div class="cmid u" style="${dl(0.4)}">${hl(b.center)}</div></div>`;
        },
    },
    stairs: {
        min: (b) => list(b.steps).length * 600 + 3000,
        r: (b) => {
            const steps = list(b.steps).slice(0, 5);
            const n = steps.length;
            return head(b.title) + '<div class="stairs">' + steps.map((s, i) => '<div class="st">'
                + (i === n - 1 ? `<span class="flag p" style="${dl(0.8 + n * 0.6)}">${ic('flag')}</span>` : '')
                + `<span class="u" style="${dl(0.7 + i * 0.6)}">${hl(s)}</span><div class="sb gy" style="height:${80 + i * 75}px;`
                + `${dl(0.4 + i * 0.6)}opacity:${(0.4 + 0.6 * (i + 1) / n).toFixed(2)}"></div></div>`).join('') + '</div>';
        },
    },
    domino: {
        min: (b) => list(b.items).length * 480 + 3600,
        r: (b) => head(b.title) + '<div class="dom">' + list(b.items).slice(0, 6).map((s, i) =>
            `<div class="dm"><div class="dt" style="${dl(1.2 + i * 0.42)}">${i + 1}</div>`
            + `<span class="f" style="${dl(1.4 + i * 0.42)}">${hl(s)}</span></div>`).join('') + '</div>',
    },
    checklist: {
        min: (b) => list(b.items).length * 700 + 2800,
        r: (b) => head(b.title) + '<div class="ckl">' + list(b.items).slice(0, 5).map((t, i) =>
            `<div class="ck xc u" style="${dl(0.4 + i * 0.7)}"><span class="box"><svg class="ic" viewBox="0 0 24 24">`
            + `<path d="M5 12.5l4.5 4.5L19 7" pathLength="1" class="dr" style="${dl(0.7 + i * 0.7)}"/></svg></span>`
            + `${hl(t)}</div>`).join('') + '</div>',
    },
    steps: {
        min: (b) => list(b.items).length * 700 + 2800,
        r: (b) => head(b.title) + `<div class="nst"><i class="nline" style="${dl(0.3)}"></i>`
            + list(b.items).slice(0, 5).map((t, i) => `<div class="ns"><span class="nn p" style="${dl(0.4 + i * 0.7)}">`
                + `${i + 1}</span><span class="u" style="${dl(0.55 + i * 0.7)}">${hl(t)}</span></div>`).join('') + '</div>',
    },
    calendar: {
        r: (b) => `<div class="calr"><div class="cal fl" style="${dl(0.2)}"><div class="cm">${esc(b.month)}</div>`
            + `<div class="cd">${esc(b.day)}</div><div class="cw">${esc(b.weekday)}</div></div><div>`
            + head(b.title, 0.7, 'left') + (b.note ? `<div class="sub left u" style="${dl(1.1)}">${hl(b.note)}</div>` : '')
            + '</div></div>',
    },
    roadmap: {
        min: (b) => list(b.items).length * 500 + 3500,
        r: (b) => {
            const d = 'M40 440 C330 440 260 130 560 130 S 840 420 1040 380 S 1250 150 1270 100';
            return head(b.title) + `<div class="road"><svg viewBox="0 0 1300 560"><path class="rp dr" d="${d}"`
                + ` pathLength="1" style="${dl(0.2)}animation-duration:1.6s"/><path class="rc f" d="${d}" style="${dl(1.6)}"/>`
                + '</svg>' + list(b.items).slice(0, 5).map((x, i) => `<div class="rpin"><span class="pinI p"`
                    + ` style="${dl(1.2 + i * 0.45)}">${ic('pin')}</span><div class="rpl xc u" style="${dl(1.35 + i * 0.45)}">`
                    + `<b>${esc(x.when)}</b><span>${hl(x.label)}</span></div></div>`).join('') + '</div>';
        },
        a: (el) => {
            const p = el.querySelector('.rp');
            const pins = el.querySelectorAll('.rpin');
            if (!p || !p.getTotalLength || !pins.length) {
                return;
            }
            const total = p.getTotalLength();
            pins.forEach((pin, i) => {
                const q = p.getPointAtLength(total * (i + 0.5) / pins.length);
                pin.style.left = q.x + 'px';
                pin.style.top = q.y + 'px';
            });
        },
    },
    gears: {
        r: (b) => {
            const at = [[415, 300, 300, 9, ''], [645, 230, 210, 6.3, 'rev'], [855, 320, 260, 7.8, '']];
            const colours = ['var(--acc)', 'var(--two)', 'var(--neu)'];
            return head(b.title) + '<div class="gear">' + list(b.items).slice(0, 3).map((x, i) => {
                const [cx, cy, size, speed, rev] = at[i];
                return `<div class="gw p" style="left:${cx - size / 2}px;top:${cy - size / 2}px;width:${size}px;`
                    + `height:${size}px;${dl(0.3 + i * 0.3)}"><span class="gi ${rev}" style="color:${colours[i]};`
                    + `animation-duration:${speed}s">${ic('gear')}</span><b class="gl3 ${i === 1 ? 'top' : ''}">${hl(x)}</b></div>`;
            }).join('') + '</div>';
        },
    },
    decision: {
        min: 5200,
        r: (b) => {
            const yes = b.yes || {};
            const no = b.no || {};
            return '<div class="dtree"><svg viewBox="0 0 1300 620">'
                + `<path d="M650 200 V270 H330 V360" pathLength="1" class="dr" style="${dl(0.8)}"/>`
                + `<path d="M650 200 V270 H970 V360" pathLength="1" class="dr" style="${dl(1.2)}"/></svg>`
                + `<div class="dq xc p" style="${dl(0.2)}">${ic('question', 'dqi')}<span>${hl(b.question)}</span></div>`
                + `<span class="yn p" style="left:470px;${dl(1.3)}">${esc(b.yeslabel || 'Yes')}</span>`
                + `<span class="yn p" style="left:830px;${dl(1.7)}">${esc(b.nolabel || 'No')}</span>`
                + [[yes, 330, 1.6], [no, 970, 2]].map(([o, x, d]) => `<div class="dout xc u" style="left:${x}px;`
                    + `--c:${tone(o.tone)};${dl(d)}">${hl(o.label)}</div>`).join('') + '</div>';
        },
    },
    bullseye: {
        r: (b) => {
            const rings = [190, 150, 110, 70, 30].map((r, i) =>
                `<circle cx="200" cy="200" r="${r}" class="${i % 2 ? 'w' : 'c'}"/>`).join('');
            return `<div class="bull"><div class="bt p" style="${dl(0.2)}"><svg viewBox="0 0 400 400">${rings}</svg>`
                + '<span class="arw"><svg viewBox="0 0 330 40"><path d="M6 20H300" class="sh"/><path d="M0 20 L24 7 L24 33Z"'
                + ' class="hd"/><path d="M282 20 L322 3 M282 20 L322 37 M300 20 L330 7 M300 20 L330 33" class="fe"/></svg>'
                + `</span><i class="hit"></i></div><div>${head(b.label, 0.9, 'left')}`
                + (b.sub ? `<div class="sub left u" style="${dl(1.3)}">${hl(b.sub)}</div>` : '') + '</div></div>';
        },
    },
    stack: {
        r: (b) => {
            const layers = list(b.layers).slice(0, 5);
            return head(b.title) + '<div class="pyr">' + layers.map((l, i) =>
                `<div class="lay dn" style="width:${340 + i * 200}px;${dl(0.4 + (layers.length - 1 - i) * 0.45)}`
                + `background:color-mix(in srgb,var(--acc) ${100 - i * 18}%,var(--ink))">${hl(l)}</div>`).join('') + '</div>';
        },
    },
    cards: {
        r: (b) => {
            const items = list(b.items).slice(0, 4);
            return head(b.title) + `<div class="cards" style="grid-template-columns:repeat(${items.length},1fr)">`
                + items.map((c, i) => `<div class="cd3 xc p" style="${dl(0.5 + i * 0.3)}"><span class="ci">`
                    + `${ic(c.icon || 'star')}</span><b>${hl(c.label)}</b>` + (c.text ? `<span class="t">${hl(c.text)}</span>` : '')
                    + '</div>').join('') + '</div>';
        },
    },
    iceberg: {
        min: 5600,
        r: (b) => head(b.title) + `<div class="ice"><div class="bergw u" style="${dl(0.2)}"><div class="berg"></div></div>`
            + '<div class="sea"></div><div class="ab">' + list(b.above).slice(0, 2).map((x, i) =>
                `<span class="chip2 p" style="${dl(0.7 + i * 0.2)}">${hl(x)}</span>`).join('')
            + '</div><div class="bl2">' + list(b.below).slice(0, 5).map((x, i) =>
                `<span class="chip2 u" style="${dl(1.4 + i * 0.35)}">${hl(x)}</span>`).join('') + '</div></div>',
    },
    pillars: {
        r: (b) => {
            const items = list(b.items).slice(0, 5);
            return head(b.title) + `<div class="pil"><div class="roof dn" style="${dl(0.6 + items.length * 0.25)}">`
                + `${hl(b.roof)}</div><div class="cols">` + items.map((x, i) =>
                `<div class="pcol gy" style="${dl(0.3 + i * 0.25)}"><span>${hl(x)}</span></div>`).join('')
                + `</div><div class="base u" style="${dl(0.1)}"></div></div>`;
        },
    },
    puzzle: {
        r: (b) => head(b.title) + '<div class="pz">' + list(b.items).slice(0, 4).map((x, i) =>
            `<div class="pc2 q${i}" style="${dl(0.3 + i * 0.3)}"><span>${hl(x)}</span></div>`).join('') + '</div>',
    },
};

/** The parts the player can draw (the server checks beats against the same list). */
export const partNames = () => Object.keys(PARTS);

/**
 * How long a beat needs to play out, in ms.
 *
 * @param {Object} beat
 * @returns {number}
 */
const minimum = (beat) => {
    const part = PARTS[beat.part];
    if (!part || !part.min) {
        return 4200;
    }
    return typeof part.min === 'function' ? part.min(beat) : part.min;
};

/**
 * Draw a page's Motion Explainer into the picture area.
 *
 * @param {HTMLElement} box the picture area
 * @param {Object} spec {type: 'explainer', beats: [three beats], accent, onaccent, second, stage, icons, label}
 * @param {Object} opts the player's options (label, onReplay, strings)
 * @returns {Object|null} the controller the player drives, or null when there is nothing to draw
 */
export const render = (box, spec, opts = {}) => {
    const beats = list(spec && spec.beats).filter((b) => b && PARTS[b.part]);
    if (!beats.length) {
        return null;
    }
    icons = (spec && spec.icons) || {};
    let timers = [];
    let current = 0;
    const later = (ms, fn) => {
        timers.push(window.setTimeout(fn, REDUCED ? 0 : ms));
    };
    const clear = () => {
        timers.forEach((t) => window.clearTimeout(t));
        timers = [];
    };

    const root = document.createElement('div');
    root.className = 'vl-explainer';
    root.dataset.stage = ['white', 'tint', 'mist', 'night'].includes(spec.stage) ? spec.stage : 'white';
    root.setAttribute('role', 'img');
    root.setAttribute('aria-label', opts.label || '');
    root.style.setProperty('--acc', spec.accent || '#0f6cbf');
    root.style.setProperty('--onacc', spec.onaccent || '#ffffff');
    root.style.setProperty('--two', spec.second || '#008196');
    root.innerHTML = '<div class="vlx-cv"><div class="vlx-scene"></div></div>';
    box.classList.add('is-explainer');
    box.appendChild(root);
    const strings = opts.strings || {};
    if (opts.onReplay && strings.replay) {
        // After the page has been read: play the page again from the first card.
        const again = document.createElement('button');
        again.type = 'button';
        again.className = 'btn btn-secondary vlx-replay';
        again.textContent = strings.replay;
        again.addEventListener('click', () => opts.onReplay());
        root.appendChild(again);
    }
    const canvas = root.querySelector('.vlx-cv');

    const fit = () => {
        const w = root.clientWidth;
        if (w) {
            canvas.style.transform = `scale(${w / WIDTH})`;
        }
    };
    const observer = window.ResizeObserver ? new window.ResizeObserver(fit) : null;
    if (observer) {
        observer.observe(root);
    }
    fit();

    const counters = (scene, instant) => {
        scene.querySelectorAll('.cnt').forEach((c) => {
            const to = Number(c.dataset.to);
            const dec = Number(c.dataset.dec);
            const set = (v) => {
                c.textContent = c.dataset.pre + v.toFixed(dec) + c.dataset.suf;
            };
            if (instant || REDUCED) {
                set(to);
                return;
            }
            later(Number(c.dataset.d) * 1000, () => {
                const start = window.performance.now();
                const step = (now) => {
                    const k = Math.min(1, (now - start) / 1200);
                    set(to * (1 - Math.pow(1 - k, 3)));
                    if (k < 1 && c.isConnected) {
                        window.requestAnimationFrame(step);
                    }
                };
                window.requestAnimationFrame(step);
            });
        });
    };

    /**
     * Draw beat n (1-3). Played: its motion runs; finished: it shows as it ends.
     *
     * @param {number} n
     * @param {boolean} play
     */
    const draw = (n, play) => {
        clear();
        current = Math.max(1, Math.min(beats.length, n));
        const beat = beats[current - 1];
        const old = root.querySelector('.vlx-scene');
        const scene = document.createElement('div');
        scene.className = 'vlx-scene' + (play ? '' : ' is-done');
        try {
            scene.innerHTML = PARTS[beat.part].r(beat);
        } catch (e) {
            scene.innerHTML = '';
        }
        old.replaceWith(scene);
        if (PARTS[beat.part].a) {
            PARTS[beat.part].a(scene, beat, play ? later : (ms, fn) => fn());
        }
        counters(scene, !play);
    };

    return {
        stage: (n) => draw(n, true),
        // Card 0 is the start of the page: the first beat, still.
        finish: (n) => draw(Math.max(1, n || 0), false),
        retime: () => null,
        finishStage: () => null,
        narrated: () => {
            root.classList.add('is-narrated');
        },
        replay: () => draw(current, true),
        minimum: (n) => minimum(beats[Math.max(0, Math.min(beats.length, n) - 1)] || {}),
        destroy: () => {
            clear();
            if (observer) {
                observer.disconnect();
            }
            root.remove();
            box.classList.remove('is-explainer');
        },
    };
};
