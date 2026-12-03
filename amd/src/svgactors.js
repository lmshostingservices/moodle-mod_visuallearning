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
 * The svg-3 cast of AI-drawn scenes: rigged people, held props, moving parts of objects and small effects.
 *
 * Claude never draws a person. It places an empty <g data-vl-actor="nurse" ...> and says where it stands and which
 * poses it takes while each card is read; this module draws a professionally proportioned, rigged figure there and
 * moves its joints. Objects from the LMS Labs asset library arrive already drawn, with named parts that move between
 * 0 and 1 (data-vl-set-N). Effects (sparks, smoke, steam, drips, fire, flow) are drawn here too.
 *
 * Every state is a pure function of (stage, progress), like the rest of svg-2, so a stage can be scrubbed exactly.
 *
 * @module     mod_visuallearning/svgactors
 * @copyright  2026 LMS Hosting Services
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

const clamp = (x, a = 0, b = 1) => Math.max(a, Math.min(b, x));
const ease = (x) => (x < 0.5 ? 2 * x * x : 1 - Math.pow(-2 * x + 2, 2) / 2);
const lerp = (a, b, u) => a + (b - a) * u;
const rad = (d) => d * Math.PI / 180;
const nums = (s) => String(s || '').trim().split(/[\s,]+/).filter((v) => v !== '').map(Number)
    .filter((n) => Number.isFinite(n));
const safeColour = (c) => (/^#[0-9a-f]{3,8}$/i.test(String(c || '').trim()) ? String(c).trim() : null);

/** Skin tones 1 (lightest) to 6 (deepest), with their shadow tone. */
const SKIN = [['#f6d7c3', '#e3b9a1'], ['#eec1a0', '#d9a37f'], ['#d9a27a', '#c08560'], ['#b97a52', '#9e633f'],
    ['#8d5636', '#744429'], ['#5e3a24', '#4a2c1a']];

/** Body sizes (all in figure units; the hips are at 0,0, a standing figure is 210 tall). */
const B = {thigh: 44, shin: 42, upper: 31, fore: 28, hipH: 96};

/**
 * Who people can be. Each role is a complete look; data-vl-look changes any part of it.
 * top/bottom/shoe: clothing colours; sleeve: long or short; extras: layers drawn over the body.
 */
export const ROLES = {
    worker: {top: '#334155', bottom: '#1e293b', shoe: '#3f2a1d', sleeve: 'long', extras: ['hivis', 'hardhat'], hat: '#facc15',
        hair: 'short', skin: 3},
    miner: {top: '#1e3a8a', bottom: '#1e293b', shoe: '#3f2a1d', sleeve: 'long', extras: ['hivis', 'hardhat', 'lamp'],
        hat: '#f8fafc', hair: 'short', skin: 4},
    electrician: {top: '#1d4ed8', bottom: '#1e293b', shoe: '#3f2a1d', sleeve: 'long', extras: ['hivis', 'hardhat', 'gloves'],
        hat: '#f8fafc', glove: '#f59e0b', hair: 'crop', skin: 2},
    nurse: {top: '#0d9488', bottom: '#0f766e', shoe: '#f8fafc', sleeve: 'short', extras: ['vneck', 'stethoscope', 'lanyard'],
        hair: 'bun', skin: 5},
    doctor: {top: '#e0f2fe', bottom: '#334155', shoe: '#1f2937', sleeve: 'long', extras: ['coat', 'stethoscope'], hair: 'short',
        skin: 2},
    paramedic: {top: '#166534', bottom: '#14532d', shoe: '#111827', sleeve: 'short', extras: ['stripes', 'gloves'],
        glove: '#60a5fa', hair: 'crop', skin: 3},
    chef: {top: '#f8fafc', bottom: '#1f2937', shoe: '#111827', sleeve: 'long', extras: ['chefcoat', 'toque', 'apron'],
        apron: '#334155', hair: 'short', skin: 6},
    office: {top: '#f1f5f9', bottom: '#334155', shoe: '#1f2937', sleeve: 'long', extras: ['collar', 'tie', 'lanyard'],
        tie: '#be123c', hair: 'side', skin: 1},
    teacher: {top: '#7c3aed', bottom: '#334155', shoe: '#1f2937', sleeve: 'long', extras: ['collar'], hair: 'long', skin: 3},
    student: {top: '#f97316', bottom: '#1e40af', shoe: '#f8fafc', sleeve: 'short', extras: ['backpack'], hair: 'curly',
        skin: 5},
    scientist: {top: '#a5b4fc', bottom: '#334155', shoe: '#1f2937', sleeve: 'long', extras: ['coat', 'goggles', 'gloves'],
        glove: '#7dd3fc', hair: 'pony', skin: 2},
    welder: {top: '#1e3a8a', bottom: '#1e293b', shoe: '#3f2a1d', sleeve: 'long', extras: ['leathers', 'weldmask', 'gloves'],
        glove: '#92400e', hair: 'short', skin: 3},
    beekeeper: {top: '#f8fafc', bottom: '#f1f5f9', shoe: '#f8fafc', sleeve: 'long', extras: ['beesuit', 'veil', 'gloves'],
        glove: '#fef3c7', hair: 'short', skin: 4},
    cleaner: {top: '#0ea5e9', bottom: '#1e293b', shoe: '#1f2937', sleeve: 'short', extras: ['apron', 'gloves'],
        apron: '#0369a1', glove: '#facc15', hair: 'hijab', hairColour: '#7c3aed', skin: 3},
    farmer: {top: '#b91c1c', bottom: '#1e3a8a', shoe: '#3f2a1d', sleeve: 'long', extras: ['check', 'akubra'], hat: '#a16207',
        hair: 'short', skin: 2},
    retail: {top: '#16a34a', bottom: '#1f2937', shoe: '#1f2937', sleeve: 'short', extras: ['apron', 'lanyard'],
        apron: '#166534', hair: 'long', skin: 4},
    golfer: {top: '#1d3b6e', bottom: '#ced4da', shoe: '#ffffff', sleeve: 'short', extras: ['collar', 'gloves'], glove: '#ffffff',
        hair: 'short', skin: 3},
    person: {top: '#2563eb', bottom: '#334155', shoe: '#1f2937', sleeve: 'short', extras: [], hair: 'short', skin: 3},
};

/** Default hair colour for each skin tone (the scene can set any). */
const HAIR = ['#8a5a2b', '#3b2416', '#2a1a10', '#1c130d', '#141010', '#0d0a09'];

/**
 * Poses, as joint angles in degrees. sh = shoulder (forward raise; 180 is overhead), el = elbow bend, hip = thigh
 * forward, kn = knee bend, F = the near (front) limb, B = the far one, spine = lean of the upper body, head = nod,
 * lean = the whole body (negative leans back). hand: open, grip or point.
 */
export const POSES = {
    stand: {shF: 6, shB: -6, elF: 12, elB: 12},
    talk: {shF: 40, elF: 70, shB: -4, elB: 18, hand: 'open'},
    present: {shF: 70, elF: 20, shB: -4, elB: 14, hand: 'open'},
    point: {shF: 80, elF: 4, shB: -4, elB: 14, hand: 'point'},
    wave: {shF: 150, elF: 40, shB: -4, elB: 14, hand: 'open'},
    think: {shF: 18, elF: 145, shB: 30, elB: 100, head: -6, hand: 'grip'},
    reach: {shF: 165, shB: 150, elF: 6, elB: 10, head: -18, hand: 'open'},
    carry: {shF: 38, shB: 38, elF: 68, elB: 68, spine: -3, hand: 'grip'},
    lift: {hipF: 80, hipB: 74, knF: 100, knB: 104, spine: 28, shF: 58, shB: 54, elF: 24, elB: 24, hand: 'grip'},
    bend: {hipF: 8, hipB: 6, knF: 4, knB: 4, spine: 78, shF: 80, shB: 76, elF: 6, elB: 6, head: -10, hand: 'grip'},
    crouch: {hipF: 104, hipB: 96, knF: 140, knB: 140, spine: 32, shF: 46, shB: 40, elF: 50, elB: 50, hand: 'open'},
    kneel: {hipF: 88, knF: 88, hipB: -4, knB: 94, spine: 6, shF: 30, shB: 20, elF: 40, elB: 40, hand: 'open'},
    cpr: {hipF: 0, knF: 92, hipB: 0, knB: 92, lean: 0, spine: 42, shF: 52, shB: 48, elF: 0, elB: 0, head: 8, hand: 'grip'},
    inspect: {spine: 22, head: 18, shF: 55, elF: 62, shB: 20, elB: 40, hipF: 6, hand: 'grip'},
    push: {spine: 20, hipF: 26, knF: 16, hipB: -22, knB: 6, shF: 86, shB: 84, elF: 22, elB: 22, hand: 'open'},
    pull: {lean: -12, spine: -6, hipF: 22, knF: 22, hipB: -6, shF: 72, shB: 70, elF: 8, elB: 8, hand: 'grip'},
    climb: {hipF: 62, knF: 84, hipB: 2, knB: 8, shF: 150, shB: 120, elF: 20, elB: 30, head: -10, hand: 'grip'},
    sit: {hipF: 88, hipB: 84, knF: 86, knB: 82, spine: -4, shF: 20, shB: 14, elF: 60, elB: 60, hand: 'open'},
    weld: {hipF: 62, knF: 72, hipB: 18, knB: 46, spine: 24, head: 14, shF: 56, elF: 52, shB: 44, elB: 62, hand: 'grip'},
    slip: {hipF: 72, knF: 8, hipB: 38, knB: 34, lean: -38, spine: -6, shF: 130, shB: 150, elF: 28, elB: 30, head: -14,
        hand: 'open', air: 1},
    fall: {lean: -90, hipF: 14, knF: 24, hipB: 8, knB: 10, spine: 0, shF: 150, shB: 30, elF: 20, elB: 30, head: -6,
        hand: 'open'},
    hurt: {hipF: 90, knF: 92, hipB: 86, knB: 90, spine: 18, shF: 24, elF: 120, shB: 50, elB: 100, head: 14, hand: 'grip'},
    stop: {shF: 92, elF: 30, shB: -4, elB: 14, hand: 'open'},
    shrug: {shF: 30, elF: 100, shB: 30, elB: 100, head: -6, hand: 'open'},
    cheer: {shF: 160, shB: 160, elF: 20, elB: 20, head: -10, hand: 'grip'},
    type: {hipF: 88, hipB: 84, knF: 86, knB: 82, spine: 8, shF: 44, shB: 40, elF: 70, elB: 70, head: 10, hand: 'open'},
};

/** Poses that move in a cycle while they are held. */
const CYCLES = {
    walk: (ph) => {
        const t = 2 * Math.PI * ph;
        const a = Math.sin(t);
        return {hipF: 24 * a, hipB: -24 * a, knF: 6 + 30 * Math.max(0, Math.cos(t)), knB: 6 + 30 * Math.max(0, -Math.cos(t)),
            shF: -20 * a, shB: 20 * a, elF: 16 + 8 * Math.max(0, -a), elB: 16 + 8 * Math.max(0, a), spine: 3, hand: 'open'};
    },
    run: (ph) => {
        const t = 2 * Math.PI * ph;
        const a = Math.sin(t);
        return {hipF: 46 * a + 10, hipB: -46 * a + 10, knF: 20 + 70 * Math.max(0, Math.cos(t)),
            knB: 20 + 70 * Math.max(0, -Math.cos(t)), shF: -40 * a, shB: 40 * a, elF: 88, elB: 88, spine: 14, hand: 'grip',
            air: 1};
    },
    scrub: (ph) => {
        const a = Math.sin(2 * Math.PI * ph);
        return {spine: 18, head: 14, shF: 62 + 14 * a, elF: 40 - 16 * a, shB: 30, elB: 50, hand: 'grip'};
    },
    compress: (ph) => {
        const a = 0.5 + 0.5 * Math.sin(2 * Math.PI * ph);
        return {...POSES.cpr, spine: 42 + 7 * a, shF: 52 - 4 * a, shB: 48 - 4 * a};
    },
    nod: (ph) => ({...POSES.talk, head: 8 * Math.sin(2 * Math.PI * ph)}),
    gesture: (ph) => {
        const a = Math.sin(2 * Math.PI * ph);
        return {shF: 50 + 16 * a, elF: 60 - 20 * a, shB: 10, elB: 30 + 20 * a, hand: 'open'};
    },
};
/** Poses a figure cannot walk in: while it holds one of these it stays where it is (or slides, falling). */
const NOWALK = ['slip', 'fall', 'kneel', 'sit', 'crouch', 'cpr', 'compress', 'climb', 'hurt', 'type', 'weld', 'lift', 'bend'];
/** Cycles per stage of each moving pose (compress: about 110 a minute over a card). */
export const CYCLE_RATE = {walk: 5, run: 7, scrub: 6, compress: 12, nod: 4, gesture: 3};
const JOINTS = ['shF', 'shB', 'elF', 'elB', 'hipF', 'hipB', 'knF', 'knB', 'spine', 'head', 'lean'];
/** Rest angle of each joint when a pose leaves it out. */
const REST = {shF: 6, shB: -6, elF: 12, elB: 12, hipF: 0, hipB: 0, knF: 0, knB: 0, spine: 0, head: 0, lean: 0};

/**
 * Joint angles of a named pose at a cycle phase.
 *
 * @param {string} name
 * @param {number} ph 0-1
 * @returns {Object}
 */
const poseAt = (name, ph) => {
    const p = CYCLES[name] ? CYCLES[name](ph * (CYCLE_RATE[name] || 5) / 5) : (POSES[name] || POSES.stand);
    const out = {hand: p.hand || 'open', air: p.air || 0};
    JOINTS.forEach((j) => {
        out[j] = Number.isFinite(p[j]) ? p[j] : REST[j];
    });
    return out;
};

/**
 * The parts of a held prop, drawn in hand coordinates (the hand's centre is 0,0; the arm runs up, the fingers down).
 */
const PROPS = {
    clipboard: '<g transform="rotate(-90)"><rect x="-4" y="-14" width="22" height="29" rx="2.5" fill="#a16207"/>'
        + '<rect x="-1" y="-10" width="16" height="22" rx="1" fill="#fff"/><rect x="3" y="-16" width="8" height="5" rx="1.5" '
        + 'fill="#64748b"/><path d="M2-5h10M2 0h10M2 5h7" stroke="#94a3b8" stroke-width="1.6"/></g>',
    phone: '<rect x="-4" y="-2" width="9" height="16" rx="2" fill="#0f172a"/><rect x="-3" y="0" width="7" height="11" rx="1" '
        + 'fill="#38bdf8"/>',
    tablet: '<g transform="rotate(-90)"><rect x="-6" y="-13" width="20" height="27" rx="3" fill="#0f172a"/>'
        + '<rect x="-4" y="-11" width="16" height="22" rx="1.5" fill="#bae6fd"/></g>',
    spanner: '<path d="M0 0v26" stroke="#94a3b8" stroke-width="5" stroke-linecap="round"/><path d="M-6 26a7 7 0 1 0 12 0l-3 '
        + '4h-6z" fill="#94a3b8"/>',
    torch: '<rect x="-3.5" y="-4" width="7" height="22" rx="2" fill="#334155"/><rect x="-5" y="16" width="10" height="6" '
        + 'rx="1.5" fill="#64748b"/><path d="M-5 22L-14 46H14L5 22z" fill="#fde68a" opacity=".45"/>',
    cup: '<path d="M-6-2h13l-2 15h-9z" fill="#f8fafc" stroke="#cbd5e1"/><path d="M7 2a4 4 0 0 1 0 7" stroke="#cbd5e1" '
        + 'stroke-width="2" fill="none"/>',
    box: '<g data-vl-upright="1"><rect x="-4" y="-22" width="44" height="34" rx="2" fill="#c08a4b"/><path d="M-4-12h44" '
        + 'stroke="#a16d33" stroke-width="2"/><rect x="12" y="-22" width="12" height="34" fill="#d9a066" opacity=".6"/></g>',
    hose: '<rect x="-3.5" y="-3" width="7" height="16" rx="2" fill="#dc2626"/><path d="M0 13v8" stroke="#334155" '
        + 'stroke-width="4"/><path d="M0 2C-20 10-26 30-30 60" stroke="#b91c1c" stroke-width="5" fill="none"/>',
    pen: '<path d="M0-2v18" stroke="#1d4ed8" stroke-width="3" stroke-linecap="round"/>',
    torchwelder: '<rect x="-3" y="-4" width="6" height="18" rx="2" fill="#334155"/><path d="M0 14l6 12" stroke="#94a3b8" '
        + 'stroke-width="3.5" stroke-linecap="round"/>',
    smoker: '<rect x="-6" y="0" width="13" height="20" rx="3" fill="#94a3b8"/><path d="M-6 0q7-9 13 0z" fill="#64748b"/>'
        + '<path d="M1-6v-6" stroke="#64748b" stroke-width="3"/>',
    frame: '<g data-vl-upright="1"><rect x="-2" y="-30" width="46" height="34" rx="2" fill="#a16207"/><rect x="2" y="-26" '
        + 'width="38" height="26" fill="#fbbf24"/><path d="M6-22h30M6-17h30M6-12h30M6-7h30" stroke="#d97706" '
        + 'stroke-width="1.4"/></g>',
    mop: '<g data-vl-upright="1"><path d="M0-40V84" stroke="#a16207" stroke-width="3.5"/><path d="M-14 84h28l5 12h-38z" '
        + 'fill="#cbd5e1"/><path d="M-12 96v4M-4 96v4M4 96v4M12 96v4" stroke="#94a3b8" stroke-width="2"/></g>',
};

/**
 * A hand in hand coordinates: the wrist is at 0,-6 and the fingers point down (+y), the thumb forward (+x).
 *
 * @param {string} c fill
 * @returns {string}
 */
const handMarkup = (c) => '<g data-vl-hand="open"><path d="M-5.5-6h10l1.6 9.5c.4 3-1 6.6-4.8 7.2-3.6.5-6.4-1.6-7.1-4.8z" '
    + `fill="${c}"/><path d="M3.6-3.4l4.7 3.6c1.4 1.1 1.2 3.1-.4 3.6l-4.9-1.8z" fill="${c}"/></g>`
    + `<g data-vl-hand="grip" style="opacity:0"><circle cx="0" cy="1" r="6.4" fill="${c}"/>`
    + `<path d="M3-3.5l4 2.8c1.2.9 1 2.6-.5 2.9l-4.2-.6z" fill="${c}"/></g>`
    + `<g data-vl-hand="point" style="opacity:0"><circle cx="0" cy="0" r="6" fill="${c}"/>`
    + `<rect x="-2.2" y="1" width="4.4" height="13" rx="2.2" fill="${c}"/></g>`;

/**
 * Faces for the moods, drawn on a head centred at 0,0 that looks to +x.
 *
 * @param {Object} k colours
 * @returns {string}
 */
const faceMarkup = (k) => {
    const eye = (x) => `<ellipse cx="${x}" cy="-2" rx="2.3" ry="2.9" fill="#1f2937"/>`
        + `<circle cx="${x + 0.8}" cy="-3" r=".8" fill="#fff"/>`;
    const eyes = `<g data-vl-blink>${eye(-1)}${eye(9)}</g>`;
    const brows = (l, r) => `<path d="${l}" stroke="${k.hairc}" stroke-width="2" stroke-linecap="round" fill="none"/>`
        + `<path d="${r}" stroke="${k.hairc}" stroke-width="2" stroke-linecap="round" fill="none"/>`;
    const mouth = (d, fill) => `<path d="${d}" ${fill ? `fill="${fill}"` : 'fill="none"'} stroke="#7f1d1d" `
        + 'stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/>';
    return `${eyes}<ellipse cx="13" cy="5" rx="3" ry="1.8" fill="#f87171" opacity=".28"/>`
        + `<g data-vl-mood="happy">${brows('M-4-8q3-2 6-.5', 'M6-8.5q3-1.6 6 .2')}${mouth('M1 7q4 4.6 8.6 0', '#fff')}</g>`
        + `<g data-vl-mood="neutral" style="opacity:0">${brows('M-4-8h6', 'M6-8h6')}${mouth('M2 8.4h6.4')}</g>`
        + `<g data-vl-mood="talk" style="opacity:0">${brows('M-4-8.5q3-2 6-.5', 'M6-9q3-1.6 6 .2')}`
        + '<ellipse cx="5.4" cy="8" rx="3.4" ry="2.6" fill="#7f1d1d"/></g>'
        + `<g data-vl-mood="worried" style="opacity:0">${brows('M-4-7l6-2.4', 'M6-9.4l6 2.4')}`
        + `${mouth('M1.6 9.4q3.6-2.8 7.4 0')}</g>`
        + `<g data-vl-mood="alarmed" style="opacity:0">${brows('M-4-10q3-2.6 6-1', 'M6-11q3-1.8 6 .6')}`
        + '<ellipse cx="5.4" cy="8.4" rx="3" ry="3.8" fill="#7f1d1d"/></g>'
        + `<g data-vl-mood="pain" style="opacity:0">${brows('M-4-6l6-3', 'M6-9l6 3')}`
        + mouth('M1 9l2-2 2 2 2-2 2 2', null) + '</g>'
        + `<g data-vl-mood="focus" style="opacity:0">${brows('M-4-7.5l6 1', 'M6-6.5l6-1')}${mouth('M3 8.4h4.6')}</g>`;
};

/**
 * Hair styles, drawn over a head of radius 17 centred at 0,0 looking to +x. back: behind the head; front: over it.
 */
const HAIRSTYLES = {
    "short": {front: 'M-16-2C-18-16-8-24 3-23c10 0 16 6 15 13-6-4-14-5-21-2l-4 10c-3 0-7-2-9-0z'},
    crop: {front: 'M-15-4C-16-15-8-21 3-21c9 0 14 4 14 9-6-2-13-2-19 0l-4 9c-3 0-7-1-9-1z'},
    side: {front: 'M-16-2C-18-17-6-25 6-23c8 1 14 8 13 14C10-15 2-12-4-14l-3 12c-3 0-7-1-9 0z'},
    curly: {front: 'M-17 0c-4-6-2-13 3-16-1-6 6-10 11-8 4-4 11-3 14 1 6 0 10 5 8 10 3 3 2 7-1 9-5-6-13-7-20-4l-4 9c-3 0-8-'
        + '1-11 0z'},
    "long": {back: 'M-17-4C-20 8-19 24-12 30H6C2 22 2 10 4 0z',
        front: 'M-16-2C-18-17-6-25 6-23c8 1 14 8 13 15-8-6-16-6-22-3l-4 12c-3 0-6-1-9 0z'},
    bun: {back: 'M-24-14a8 8 0 1 0 12-8z', front: 'M-16-2C-18-16-8-23 3-22c9 0 15 6 15 12-7-4-14-4-21-1l-4 10c-3 0-6-1-9 0z'},
    pony: {back: 'M-14-8c-12 4-14 18-8 30 3-8 6-15 12-20z',
        front: 'M-16-2C-18-16-8-23 3-22c9 0 15 6 15 12-7-4-14-4-21-1l-4 10c-3 0-6-1-9 0z'},
    hijab: {back: 'M-19 0c-2-14 6-24 20-24 12 0 20 9 19 20v6c-2 12-8 22-18 28h-14c-6-6-8-16-7-30z',
        front: 'M-15-6c2-10 9-15 19-15 9 0 16 6 16 14l-3 0C14-13 8-16 2-15-6-14-10-10-11-4z', wrap: 1},
    bald: {front: ''},
};

/**
 * The markup of one rigged figure. Joint groups carry data-vl-j and are posed by setting their transform.
 *
 * @param {Object} look
 * @returns {string}
 */
// eslint-disable-next-line complexity -- One branch per costume part; a figure reads best kept in one place.
const figureMarkup = (look) => {
    const has = (x) => look.extras.includes(x);
    const sk = SKIN[clamp(Math.round(look.skin) - 1, 0, 5)];
    const k = {skin: sk[0], skin2: sk[1], hairc: look.hairColour || HAIR[clamp(Math.round(look.skin) - 1, 0, 5)]};
    const suit = has('beesuit');
    const top = look.top;
    const bottom = suit ? '#f1f5f9' : look.bottom;
    const handC = has('gloves') ? (look.glove || '#64748b') : k.skin;
    // A coat or leathers cover the top; otherwise the top shows.
    let upperC = top;
    if (has('coat')) {
        upperC = '#f8fafc';
    } else if (has('leathers')) {
        upperC = '#92400e';
    }
    const covered = look.sleeve === 'long' || suit || has('coat') || has('chefcoat') || has('leathers');
    const foreC = covered ? upperC : k.skin;
    const line = (x1, y1, x2, y2, w, c, extra = '') => `<path d="M${x1} ${y1}L${x2} ${y2}" stroke="${c}" `
        + `stroke-width="${w}" stroke-linecap="round"${extra}/>`;
    const shoe = `<path d="M-8-3h12c9 1 15 5 15 11v2h-27z" fill="${look.shoe}"/>`
        + '<path d="M-8 8h27v2h-27z" fill="#000" opacity=".22"/>';
    const leg = (side) => `<g transform="translate(${side === 'F' ? 5 : -6} 0)"><g data-vl-j="hip${side}">`
        + `<g>${line(0, 0, 0, B.thigh, 19, bottom)}</g>`
        + `<g data-vl-j="kn${side}" transform="translate(0 ${B.thigh})">${line(0, 0, 0, B.shin, 15, bottom)}`
        + `<g transform="translate(0 ${B.shin})">${shoe}</g></g></g></g>`;
    const arm = (side) => `<g data-vl-j="sh${side}">${line(0, 0, 0, B.upper, 14, upperC)}`
        + `${look.sleeve === 'short' && !has('coat') ? line(0, B.upper - 6, 0, B.upper, 14, top) : ''}`
        + `<g data-vl-j="el${side}" transform="translate(0 ${B.upper})">${line(0, 0, 0, B.fore, 11.5, foreC)}`
        + `${has('gloves') ? line(0, B.fore - 6, 0, B.fore, 11.5, handC) : ''}`
        + `<g data-vl-j="hand${side}" transform="translate(0 ${B.fore + 6})">${handMarkup(handC)}`
        + `${side === 'F' && look.hold ? `<g data-vl-held>${PROPS[look.hold] || ''}</g>` : ''}</g></g></g>`;
    // The torso, from the hips (0,0) to the shoulders (0,-62); it looks to +x, so its chest is to the right.
    const body = 'M-17 4C-20-18-22-44-17-57c5-9 25-10 32-2 6 11 7 35 4 59z';
    let torso = `<path d="${body}" fill="${top}"/>`;
    torso += `<path d="M-17 4c0-8 2-12 2-12h31l2 12z" fill="${bottom}"/>`;
    if (has('check')) {
        torso += `<path d="M-12-50h24M-14-36h28M-15-22h29M-14-8h28M-6-60v60M4-60v60" stroke="#000" stroke-opacity=".22" `
            + 'stroke-width="3"/>';
    }
    if (has('coat')) {
        torso = `<path d="M-18 30C-21 0-22-44-17-57c5-9 25-10 32-2 7 12 8 50 5 89z" fill="#f8fafc" stroke="#e2e8f0"/>`
            + `<path d="M0-58l3 18 4-18z" fill="${top}"/><path d="M3-40v66" stroke="#e2e8f0" stroke-width="1.4"/>`
            + '<rect x="6" y="-22" width="7" height="8" rx="1" fill="#e2e8f0"/>';
    }
    if (has('chefcoat')) {
        torso += '<circle cx="7" cy="-46" r="1.6" fill="#94a3b8"/><circle cx="7" cy="-34" r="1.6" fill="#94a3b8"/>'
            + '<circle cx="-1" cy="-46" r="1.6" fill="#94a3b8"/><circle cx="-1" cy="-34" r="1.6" fill="#94a3b8"/>'
            + '<path d="M-8-60h18v5h-18z" fill="#e2e8f0"/>';
    }
    if (has('leathers')) {
        torso = `<path d="${body}" fill="#92400e"/><path d="M-8-52h20v54h-20z" fill="#78350f"/>`
            + `<path d="M-14 4c0-8 2-12 2-12h26l2 12z" fill="${bottom}"/>`;
    }
    if (has('beesuit')) {
        torso = `<path d="${body}" fill="#f8fafc" stroke="#e2e8f0"/><path d="M2-58v58" stroke="#cbd5e1" stroke-width="1.6"/>`;
    }
    if (has('hivis')) {
        torso += '<path d="M-17-55c5-7 25-7 31 0 4 12 5 38 4 55h-35c-2-18-4-40 0-55z" fill="#f97316"/>'
            + '<path d="M-19-30h36M-19-16h37" stroke="#e5e7eb" stroke-width="4.5"/><path d="M-7-58v18M6-58v18" '
            + 'stroke="#e5e7eb" stroke-width="4"/>';
    }
    if (has('stripes')) {
        torso += '<path d="M-19-24h36" stroke="#facc15" stroke-width="4"/><path d="M-19-17h36" stroke="#e5e7eb" '
            + 'stroke-width="2.5"/>';
    }
    if (has('vneck')) {
        torso += `<path d="M-2-60l5 12 5-12z" fill="${k.skin}"/><rect x="5" y="-40" width="8" height="8" rx="1" `
            + 'fill="#0f766e"/>';
    }
    if (has('collar')) {
        torso += `<path d="M-6-60l7 9 7-9z" fill="${look.top === '#f1f5f9' ? '#fff' : '#f8fafc'}"/>`;
    }
    if (has('tie')) {
        torso += `<path d="M0-54h4l1.6 3-1.6 30-2 4-2-4-1.6-30z" fill="${look.tie || '#be123c'}"/>`;
    }
    if (has('apron')) {
        torso += `<path d="M-6-52h16l3 70h-22z" fill="${look.apron || '#334155'}"/><path d="M-6-52l-6 26M10-52l6 26" `
            + `stroke="${look.apron || '#334155'}" stroke-width="2"/>`;
    }
    if (has('stethoscope')) {
        torso += '<path d="M-6-58c-2 14 2 24 8 26 6-2 10-12 8-26" stroke="#334155" stroke-width="2" fill="none"/>'
            + '<circle cx="2" cy="-30" r="3" fill="#94a3b8" stroke="#334155" stroke-width="1.4"/>';
    }
    if (has('lanyard')) {
        torso += '<path d="M-4-58l6 22 6-22" stroke="#2563eb" stroke-width="1.6" fill="none"/><rect x="-1" y="-38" '
            + 'width="7" height="10" rx="1" fill="#fff" stroke="#cbd5e1"/>';
    }
    const backpack = has('backpack') ? '<rect x="-26" y="-58" width="16" height="40" rx="6" fill="#1d4ed8"/>' : '';
    // Head: centred at 0,0, radius 17, joined to the neck at (2,-62) by the head joint (0,18 below its centre).
    const hs = HAIRSTYLES[look.hair] || HAIRSTYLES.short;
    const hairBack = hs.back ? `<path d="${hs.back}" fill="${look.hair === 'hijab' ? (look.hairColour || '#7c3aed') : k.hairc}"/>`
        : '';
    const hairFront = hs.front ? `<path d="${hs.front}" fill="${look.hair === 'hijab' ? (look.hairColour || '#7c3aed')
        : k.hairc}"/>` : '';
    let hat = '';
    if (has('hardhat')) {
        hat = `<path d="M-17-6C-17-22-6-28 4-28 14-28 20-20 20-8z" fill="${look.hat || '#facc15'}"/>`
            + `<path d="M-18-7h40c2 0 2 4 0 4h-40z" fill="${look.hat || '#facc15'}"/><path d="M-17-6C-17-22-6-28 4-28" `
            + 'stroke="#fff" stroke-opacity=".5" stroke-width="2" fill="none"/>'
            + '<path d="M1-28v20" stroke="#000" stroke-opacity=".12" stroke-width="3"/>';
        if (has('lamp')) {
            hat += '<rect x="14" y="-19" width="8" height="8" rx="2" fill="#334155"/><circle cx="22" cy="-15" r="3" '
                + 'fill="#fde68a"/>';
        }
    }
    if (has('toque')) {
        hat = '<path d="M-14-12h28v-10h-28z" fill="#f8fafc" stroke="#e2e8f0"/><path d="M-16-20c-6-12 4-22 12-16 2-8 14-8 '
            + '16 0 8-6 18 4 12 16z" fill="#f8fafc" stroke="#e2e8f0"/>';
    }
    if (has('akubra')) {
        hat = `<path d="M-24-8c8-3 40-3 48 0-6 3-42 3-48 0z" fill="${look.hat || '#a16207'}"/>`
            + `<path d="M-13-8c0-10 4-16 14-16s14 6 14 16z" fill="${look.hat || '#a16207'}"/><path d="M-13-12h28" `
            + 'stroke="#451a03" stroke-width="3"/>';
    }
    if (has('veil')) {
        hat = '<path d="M-26-10c8-4 46-4 54 0-6 4-46 4-54 0z" fill="#fef3c7"/><path d="M-13-10c0-10 4-16 14-16s14 6 14 '
            + '16z" fill="#fef3c7"/><path d="M-22-8L-24 26H26L24-8z" fill="#111827" opacity=".42"/>'
            + '<path d="M-22-2H24M-23 6H25M-23 14H25M-24 22H26" stroke="#000" stroke-opacity=".25"/>';
    }
    const goggles = has('goggles') ? '<rect x="-5" y="-7" width="19" height="9" rx="4.5" fill="#bae6fd" stroke="#0369a1" '
        + 'stroke-width="2" opacity=".85"/>' : '';
    const mask = has('weldmask') ? '<path d="M-6-20h24c4 0 6 6 6 14v12c0 8-4 14-10 16H-4c-4-3-5-10-5-18z" fill="#1f2937"/>'
        + '<rect x="6" y="-6" width="14" height="7" rx="1" fill="#16a34a" opacity=".85"/>' : '';
    const head = `<g data-vl-j="head" transform="translate(2 -62)"><g transform="translate(3 -19)">${hairBack}`
        + `<circle cx="-14" cy="2" r="4.5" fill="${k.skin2}"/><circle cx="0" cy="0" r="17" fill="${k.skin}"/>`
        + `<path d="M15 -2q4 3 1 6" stroke="${k.skin2}" stroke-width="2" fill="none" stroke-linecap="round"/>`
        + `${mask ? '' : faceMarkup(k)}${hairFront}${goggles}${mask}${hat}</g></g>`;
    const neck = `<rect x="-3" y="-70" width="10" height="12" rx="3" fill="${k.skin2}"/>`;
    const suitHead = has('beesuit') ? '<circle cx="5" cy="-81" r="20" fill="#f8fafc" opacity=".0"/>' : '';
    return `<g data-vl-j="root"><g data-vl-far style="filter:brightness(.8)">${leg('B')}</g>`
        + `<g data-vl-j="spine">${backpack}<g data-vl-far style="filter:brightness(.8)"><g transform="translate(-8 -55)">`
        + `${arm('B')}</g></g>${neck}${torso}</g>${leg('F')}`
        + `<g data-vl-j="spine2">${head}${suitHead}<g transform="translate(7 -55)">${arm('F')}</g></g></g>`;
};

/**
 * Parse "skin:3 hair:bun top:#0d9488" into look overrides.
 *
 * @param {string} text
 * @returns {Object}
 */
const parseLook = (text) => {
    const out = {};
    String(text || '').trim().split(/\s+/).forEach((pair) => {
        const m = pair.match(/^([a-z]+):(.+)$/i);
        if (!m) {
            return;
        }
        const key = m[1].toLowerCase();
        const v = m[2];
        if (key === 'skin' && /^[1-6]$/.test(v)) {
            out.skin = Number(v);
        } else if (key === 'hair' && HAIRSTYLES[v]) {
            out.hair = v;
        } else if (['top', 'bottom', 'shoe', 'hat', 'glove', 'apron', 'tie'].includes(key) && safeColour(v)) {
            out[key] = safeColour(v);
        } else if (key === 'haircolour' && safeColour(v)) {
            out.hairColour = safeColour(v);
        } else if (key === 'sleeve' && /^(long|short)$/.test(v)) {
            out.sleeve = v;
        } else if (key === 'hold' && PROPS[v]) {
            out.hold = v;
        } else if (key === 'add') {
            out.add = v.split(',');
        } else if (key === 'remove') {
            out.remove = v.split(',');
        }
    });
    return out;
};

/**
 * Where the ground-contact points of a pose sit, relative to the hips, in figure units (y down).
 *
 * @param {Object} p pose
 * @returns {number} the y of the lowest point
 */
const lowest = (p) => {
    const L = rad(p.lean);
    const rot = (x, y, a) => [x * Math.cos(a) - y * Math.sin(a), x * Math.sin(a) + y * Math.cos(a)];
    const pts = [];
    ['F', 'B'].forEach((s) => {
        const h = rad(-p['hip' + s]);
        const hx = s === 'F' ? 5 : -6;
        const k0 = rot(0, B.thigh, h);
        const knee = [k0[0] + hx, k0[1]];
        const k2 = h + rad(p['kn' + s]);
        const ankle = rot(0, B.shin, k2);
        const ax = knee[0] + ankle[0];
        const ay = knee[1] + ankle[1];
        // The sole (10 below the ankle, along the shin) and the toe (18 forward).
        const sole = rot(0, 10, k2);
        const toe = rot(18, 10, k2);
        pts.push([knee[0], knee[1], 7], [ax + sole[0], ay + sole[1], 0], [ax + toe[0], ay + toe[1], 0]);
    });
    const sp = rad(p.spine);
    const shoulder = rot(0, -58, sp);
    const head = rot(5, -81, sp);
    pts.push([0, 0, 14], [shoulder[0], shoulder[1], 10], [head[0], head[1], 17]);
    let low = -Infinity;
    pts.forEach(([x, y, r]) => {
        const w = rot(x, y, L);
        low = Math.max(low, w[1] + r);
    });
    return low;
};

/**
 * Parse "walk slip fall" into the stage's pose list.
 *
 * @param {string} text
 * @returns {string[]}
 */
const poseList = (text) => String(text || '').trim().split(/\s+/).filter((n) => POSES[n] || CYCLES[n]);

/**
 * Build the cast of a scene: every data-vl-actor becomes a rigged figure.
 *
 * @param {SVGSVGElement} svg
 * @returns {Object[]} actors, each with render(s, u, trying) and idle(now)
 */
export const buildActors = (svg) => Array.from(svg.querySelectorAll('[data-vl-actor]'))
    // People with a measured motion (data-vl-motion-N) are drawn by mod_visuallearning/svgmeasured.
    .filter((g) => ![0, 1, 2, 3].some((n) => g.hasAttribute('data-vl-motion-' + n)))
    // eslint-disable-next-line complexity -- Reads every optional actor attribute once, in one place.
    .map((g) => {
    const role = ROLES[g.getAttribute('data-vl-actor')] || ROLES.person;
    const over = parseLook(g.getAttribute('data-vl-look'));
    const look = {...role, ...over, extras: role.extras.filter((x) => !(over.remove || []).includes(x))
        .concat((over.add || []).filter((x) => /^[a-z]+$/.test(x)))};
    if (g.hasAttribute('data-vl-hold') && PROPS[g.getAttribute('data-vl-hold')]) {
        look.hold = g.getAttribute('data-vl-hold');
    }
    g.innerHTML = `<g data-vl-body>${figureMarkup(look)}</g>`;
    const j = {};
    g.querySelectorAll('[data-vl-j]').forEach((el) => {
        j[el.getAttribute('data-vl-j')] = el;
    });
    const pos = [];
    for (let n = 0; n <= 3; n++) {
        const v = nums(g.getAttribute('data-vl-pos-' + n));
        pos.push(v.length === 2 ? v : null);
    }
    pos[1] = pos[1] || pos[0] || [400, 480];
    pos[0] = pos[0] || pos[1];
    for (let n = 2; n <= 3; n++) {
        pos[n] = pos[n] || pos[n - 1];
    }
    const faces = [];
    for (let n = 0; n <= 3; n++) {
        const f = g.getAttribute('data-vl-face-' + n) || (n === 0 ? g.getAttribute('data-vl-face') : null);
        faces.push(f === 'left' || f === 'right' ? f : null);
    }
    faces[0] = faces[0] || 'right';
    for (let n = 1; n <= 3; n++) {
        faces[n] = faces[n] || faces[n - 1];
    }
    const poses = [0, 1, 2, 3].map((n) => poseList(g.getAttribute('data-vl-pose-' + n)));
    if (!poses[0].length) {
        poses[0] = ['stand'];
    }
    const moods = [0, 1, 2, 3].map((n) => String(g.getAttribute('data-vl-mood-' + n) || '').trim().split(/\s+/)
        .filter(Boolean));
    // Empty entries ("; ; 210 470") keep their share of the stage without pointing.
    const points = [null, 1, 2, 3].map((n) => {
        const raw = String(g.getAttribute('data-vl-point-' + n) || '').trim();
        return n && raw ? raw.split(';').map(nums).map((v) => (v.length === 2 ? v : null)) : [];
    });
    const at = nums(g.getAttribute('data-vl-at'));
    const travel = at.length === 2 && at[1] > at[0] ? at.map((v) => clamp(v)) : [0, 0.5];
    const scale = Number(g.getAttribute('data-vl-scale')) > 0 ? Math.min(3, Number(g.getAttribute('data-vl-scale'))) : 1;
    const moodEls = Array.from(g.querySelectorAll('[data-vl-mood]'));
    const hands = Array.from(j.handF.querySelectorAll(':scope > [data-vl-hand]'))
        .concat(Array.from(j.handB.querySelectorAll(':scope > [data-vl-hand]')));
    const upright = g.querySelector('[data-vl-held] [data-vl-upright]');
    const uprightAt = upright ? upright.getAttribute('transform') || '' : '';
    const blink = g.querySelector('[data-vl-blink]');
    const tryPos = nums(g.getAttribute('data-vl-pos-try'));
    const tryPose = poseList(g.getAttribute('data-vl-pose-try'));
    const STRIDE = 58;

    /**
     * The pose at a point in a stage.
     *
     * @param {string[]} list
     * @param {string[]} before the pose list of the stage before (its last pose blends in)
     * @param {number} u
     * @param {number} ph cycle phase
     * @returns {Object}
     */
    const poseIn = (list, before, u, ph) => {
        const prev = before[before.length - 1] || 'stand';
        if (!list.length) {
            return poseAt(prev, ph);
        }
        const n = list.length;
        const i = Math.min(n - 1, Math.floor(u * n));
        const from = i ? list[i - 1] : prev;
        const local = u * n - i;
        const k = ease(clamp(local / 0.35));
        const a = poseAt(from, ph);
        const b = poseAt(list[i], ph);
        const out = {hand: k > 0.5 ? b.hand : a.hand, air: lerp(a.air, b.air, k)};
        JOINTS.forEach((jn) => {
            out[jn] = lerp(a[jn], b[jn], k);
        });
        return out;
    };

    // eslint-disable-next-line complexity -- One frame of every actor: pose, position, walk and prop in step.
    const render = (s, u, trying) => {
        let p;
        let x;
        let y;
        let face;
        if (trying) {
            const pp = tryPos.length === 2 ? tryPos : pos[3];
            x = pp[0];
            y = pp[1];
            face = faces[3];
            p = poseAt(tryPose[0] || (poses[3][poses[3].length - 1] || 'stand'), 0);
        } else {
            const k = ease(clamp((u - travel[0]) / Math.max(0.01, travel[1] - travel[0])));
            const a = pos[s - 1];
            const b = pos[s];
            x = lerp(a[0], b[0], k);
            y = lerp(a[1], b[1], k);
            face = faces[s];
            const moving = Math.hypot(b[0] - a[0], b[1] - a[1]) > 2 && u > travel[0] && u < travel[1];
            const dist = Math.hypot(x - a[0], y - a[1]) / scale;
            const list = poses[s];
            const before = s > 1 && poses[s - 1].length ? poses[s - 1] : poses[0];
            const current = list.length ? list[Math.min(list.length - 1, Math.floor(u * list.length))] : 'stand';
            if (moving && !NOWALK.includes(current)) {
                const gait = list.includes('run') ? 'run' : 'walk';
                const ph = dist / (gait === 'run' ? STRIDE * 1.8 : STRIDE);
                // Start and stop the stride smoothly.
                const fade = clamp(Math.min((u - travel[0]) / 0.06, (travel[1] - u) / 0.06));
                const walk = poseAt(gait, ph);
                const still = poseAt('stand', 0);
                p = {hand: walk.hand, air: walk.air * fade};
                JOINTS.forEach((jn) => {
                    p[jn] = lerp(still[jn], walk[jn], fade);
                });
                // Walking while doing something else (carrying, reading, holding a hose): the arms, back and head
                // keep that pose and only the legs walk.
                const held = poseIn(list.filter((n) => !/^(stand|walk|run)$/.test(n)), [], u, 0);
                if (list.some((n) => !/^(stand|walk|run)$/.test(n))) {
                    ['shF', 'shB', 'elF', 'elB', 'head'].forEach((jn) => {
                        p[jn] = held[jn];
                    });
                    p.spine = Math.min(held.spine, 25);
                    p.hand = held.hand;
                }
                if (dx(a, b) !== 0) {
                    face = dx(a, b) > 0 ? 'right' : 'left';
                }
            } else {
                p = poseIn(list, before, u, u * 5);
            }
        }
        const flip = face === 'left' ? -1 : 1;
        // Point the near arm at the stage's targets, in turn.
        if (!trying && points[s].length) {
            const ts = points[s];
            ts.forEach((t, i) => {
                if (!t) {
                    return;
                }
                const a = i / ts.length + 0.04;
                const b = (i + 1) / ts.length - 0.04;
                const on = ease(clamp(clamp((u - a) / 0.08) - clamp((u - b) / 0.06)));
                if (on <= 0) {
                    return;
                }
                const sx = x + flip * (3 + Math.sin(rad(p.spine)) * 58) * scale;
                const sy = y - (B.hipH + Math.cos(rad(p.spine)) * 58) * scale;
                const ang = Math.atan2(t[1] - sy, flip * (t[0] - sx)) * 180 / Math.PI;
                // Shoulder angle that makes a straight arm aim at the target: 0 is down (90 deg in atan2 terms).
                const want = 90 + ang - p.spine - p.lean;
                p.shF = lerp(p.shF, clamp(want, -40, 200), on);
                p.elF = lerp(p.elF, 4, on);
                if (on > 0.5) {
                    p.hand = 'point';
                }
            });
        }
        // Lift the body so that its lowest point stands on the ground (unless the pose is in the air).
        const low = lowest(p);
        const ground = -low + (p.air ? -8 * p.air : 0);
        g.setAttribute('transform', `translate(${x.toFixed(1)} ${y.toFixed(1)}) scale(${(flip * scale).toFixed(3)} `
            + `${scale.toFixed(3)})`);
        j.root.setAttribute('transform', `translate(0 ${ground.toFixed(2)}) rotate(${p.lean.toFixed(2)})`);
        const sp = `rotate(${p.spine.toFixed(2)})`;
        j.spine.setAttribute('transform', sp);
        j.spine2.setAttribute('transform', sp);
        j.head.setAttribute('transform', `translate(2 -62) rotate(${p.head.toFixed(2)})`);
        ['F', 'B'].forEach((sd) => {
            j['sh' + sd].setAttribute('transform', `rotate(${(-p['sh' + sd]).toFixed(2)})`);
            j['el' + sd].setAttribute('transform', `translate(0 ${B.upper}) rotate(${(-p['el' + sd]).toFixed(2)})`);
            j['hip' + sd].setAttribute('transform', `rotate(${(-p['hip' + sd]).toFixed(2)})`);
            j['kn' + sd].setAttribute('transform', `translate(0 ${B.thigh}) rotate(${p['kn' + sd].toFixed(2)})`);
        });
        hands.forEach((h) => {
            h.style.opacity = h.getAttribute('data-vl-hand') === p.hand ? '' : '0';
        });
        if (upright) {
            const total = p.lean + p.spine - p.shF - p.elF;
            upright.setAttribute('transform', `rotate(${(-total).toFixed(2)}) ${uprightAt}`.trim());
        }
        let mood;
        if (trying) {
            mood = '';
        } else {
            const list = moods[s].length ? moods[s] : moods[0];
            mood = list.length ? list[Math.min(list.length - 1, Math.floor(u * list.length))] : '';
            if (mood === 'talk' && Math.floor(u * 40) % 3 === 2) {
                mood = 'neutral';
            }
        }
        setMood(mood);
    };
    const dx = (a, b) => b[0] - a[0];
    const setMood = (mood) => {
        if (!moodEls.length) {
            return;
        }
        if (!moodEls.some((m) => m.getAttribute('data-vl-mood') === mood)) {
            mood = 'happy';
        }
        moodEls.forEach((m) => {
            m.style.opacity = m.getAttribute('data-vl-mood') === mood ? '' : '0';
        });
    };
    const blinkSeed = Math.random() * 3000;
    const idle = (now) => {
        if (blink) {
            const t = (now + blinkSeed) % 3600;
            blink.setAttribute('transform', t < 130 ? 'translate(0 -2) scale(1 .12) translate(0 2)' : '');
        }
    };
    return {g, render, idle, setMood};
});

/**
 * Moving parts of library objects: <g data-vl-part="forks" data-vl-slide="0 0 0 -90"> or
 * data-vl-rotate="cx cy a0 a1", set between 0 and 1 by data-vl-set-N="forks:1 mast:.5" on the object.
 *
 * @param {SVGSVGElement} svg
 * @returns {Object[]}
 */
export const buildParts = (svg) => Array.from(svg.querySelectorAll('[data-vl-set-0],[data-vl-set-1],[data-vl-set-2],'
    + '[data-vl-set-3]')).map((obj) => {
    const parts = {};
    obj.querySelectorAll('[data-vl-part]').forEach((el) => {
        const name = el.getAttribute('data-vl-part');
        const slide = nums(el.getAttribute('data-vl-slide'));
        const rotate = nums(el.getAttribute('data-vl-rotate'));
        (parts[name] = parts[name] || []).push({el, base: el.getAttribute('transform') || '',
            slide: slide.length === 4 ? slide : null, rotate: rotate.length === 4 ? rotate : null});
    });
    const sets = [0, 1, 2, 3].map((n) => {
        const out = {};
        String(obj.getAttribute('data-vl-set-' + n) || '').trim().split(/\s+/).forEach((pair) => {
            const m = pair.match(/^([a-z][a-z0-9-]{0,30}):(~?)(-?[\d.]+)$/i);
            if (m && parts[m[1]]) {
                out[m[1]] = m[2] ? {pulse: clamp(Number(m[3]), -1, 4)} : clamp(Number(m[3]), -1, 4);
            }
        });
        return out;
    });
    const at = nums(obj.getAttribute('data-vl-at'));
    const w = at.length === 2 && at[1] > at[0] ? at.map((v) => clamp(v)) : [0, 0.7];
    const valueAt = (name, s, u) => {
        let v = 0;
        for (let n = 0; n <= 3; n++) {
            if (name in sets[n]) {
                const target = sets[n][name];
                if (typeof target === 'object') {
                    // A pulse (CPR compressions, a pump): rest and target in turn, in step with the compress pose.
                    if (n === s) {
                        return target.pulse * (0.5 + 0.5 * Math.sin(2 * Math.PI * u * CYCLE_RATE.compress));
                    }
                    continue;
                }
                if (n === 0 || n < s) {
                    v = target;
                } else if (n === s) {
                    v = lerp(v, target, ease(clamp((u - w[0]) / (w[1] - w[0]))));
                }
            }
        }
        return v;
    };
    const render = (s, u, trying) => {
        if (trying) {
            s = 3;
            u = 1;
        }
        Object.keys(parts).forEach((name) => {
            const v = valueAt(name, s, u);
            parts[name].forEach((pt) => {
                let t = '';
                if (pt.slide) {
                    const tx = lerp(pt.slide[0], pt.slide[2], v).toFixed(2);
                    t = `translate(${tx} ${lerp(pt.slide[1], pt.slide[3], v).toFixed(2)})`;
                } else if (pt.rotate) {
                    const [cx, cy, a0, a1] = pt.rotate;
                    t = `rotate(${lerp(a0, a1, v).toFixed(2)} ${cx} ${cy})`;
                }
                pt.el.setAttribute('transform', (t + ' ' + pt.base).trim());
            });
        });
    };
    return {render, idle: () => null};
});

/** Effects: CSS-animated particles that loop while they are visible. */
const FX_CSS = '@keyframes vlfx-rise{0%{transform:translate(0,0) scale(.4);opacity:0}15%{opacity:.75}100%{'
    + 'transform:translate(var(--dx),-70px) scale(1.6);opacity:0}}'
    + '@keyframes vlfx-spark{0%{transform:translate(0,0);opacity:1}100%{transform:translate(var(--dx),var(--dy));opacity:0}}'
    + '@keyframes vlfx-drip{0%{transform:translate(0,0) scale(.5);opacity:0}10%{opacity:1;transform:translate(0,0) scale(1)}'
    + '100%{transform:translate(0,var(--dy));opacity:.9}}'
    + '@keyframes vlfx-flick{0%,100%{transform:scale(1,1)}50%{transform:scale(.88,1.14)}}'
    + '@keyframes vlfx-flow{to{stroke-dashoffset:-40}}'
    + '[data-vl-fx] *{transform-box:fill-box;transform-origin:50% 100%}';

/**
 * The markup of an effect, drawn around 0,0 (its source).
 *
 * @param {string} kind
 * @param {number} n
 * @returns {string}
 */
const fxMarkup = (kind, n) => {
    let out = '';
    const r = (i, k) => {
        const v = Math.sin(i * 12.9898 + k * 78.233) * 43758.5453;
        return v - Math.floor(v);
    };
    if (kind === 'smoke' || kind === 'steam') {
        const c = kind === 'smoke' ? '#64748b' : '#e2e8f0';
        for (let i = 0; i < n; i++) {
            out += `<circle cx="${(r(i, 1) * 10 - 5).toFixed(1)}" cy="0" r="${(8 + r(i, 2) * 6).toFixed(1)}" fill="${c}" `
                + `style="--dx:${(r(i, 3) * 40 - 14).toFixed(0)}px;animation:vlfx-rise ${(2.2 + r(i, 4)).toFixed(2)}s `
                + `${(i * 2.4 / n).toFixed(2)}s infinite ease-out;opacity:0"/>`;
        }
    } else if (kind === 'sparks') {
        for (let i = 0; i < n * 2; i++) {
            const a = rad(200 + r(i, 1) * 140);
            const d = 30 + r(i, 2) * 50;
            out += `<circle r="${(1.4 + r(i, 3) * 1.6).toFixed(1)}" fill="${r(i, 4) > 0.5 ? '#fde047' : '#fb923c'}" `
                + `style="--dx:${(Math.cos(a) * d).toFixed(0)}px;--dy:${(-Math.sin(a) * d + 20).toFixed(0)}px;animation:`
                + `vlfx-spark ${(0.5 + r(i, 5) * 0.5).toFixed(2)}s ${(r(i, 6) * 0.6).toFixed(2)}s infinite ease-out"/>`;
        }
        out += '<circle r="7" fill="#fff" opacity=".9"/><circle r="14" fill="#a5f3fc" opacity=".45"/>';
    } else if (kind === 'drips') {
        for (let i = 0; i < n; i++) {
            out += `<path d="M0-5c3 4 4 6 4 8a4 4 0 0 1-8 0c0-2 1-4 4-8z" fill="#38bdf8" transform="translate(${(i * 7 - n * 3)
                .toFixed(0)} 0)" style="--dy:60px;animation:vlfx-drip 1.4s ${(i * 0.45).toFixed(2)}s infinite ease-in"/>`;
        }
    } else if (kind === 'fire') {
        out = '<path d="M-22 0c-6-20 8-26 4-46 14 10 16 22 14 30 4-6 4-14 2-22 14 12 22 26 20 38z" fill="#f97316" '
            + 'style="animation:vlfx-flick .5s infinite"/><path d="M-12 0c-2-12 6-16 4-28 10 8 12 16 10 22 3-4 3-8 2-12 6 6 10 '
            + '12 8 18z" fill="#fde047" style="animation:vlfx-flick .4s .1s infinite"/>';
    } else if (kind === 'flow') {
        out = '';
    }
    return out;
};

/**
 * Build the effects of a scene: <g data-vl-fx="sparks" transform="translate(x y)">.
 *
 * @param {SVGSVGElement} svg
 */
export const buildEffects = (svg) => {
    const list = Array.from(svg.querySelectorAll('[data-vl-fx]'));
    if (!list.length) {
        return;
    }
    const style = document.createElementNS('http://www.w3.org/2000/svg', 'style');
    style.textContent = FX_CSS;
    svg.insertBefore(style, svg.firstChild);
    list.forEach((g) => {
        const kind = g.getAttribute('data-vl-fx');
        if (kind === 'flow') {
            // A flow is a stroked path the scene drew: it gets moving dashes.
            g.querySelectorAll('path,line,polyline').forEach((p) => {
                p.style.strokeDasharray = '10 10';
                p.style.animation = 'vlfx-flow 1s linear infinite';
            });
            return;
        }
        const n = clamp(Math.round(Number(g.getAttribute('data-vl-amount')) || 6), 2, 14);
        g.innerHTML = fxMarkup(kind, n);
    });
};

/** Pure helpers, for the plugin's unit tests. */
export const internals = {poseAt, lowest, parseLook, poseList, fxMarkup, figureMarkup};
