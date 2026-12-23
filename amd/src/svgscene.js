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
 * AI-drawn animated SVG scenes: one SVG per page with a stage per card (cleaned and scoped on the server by
 * \mod_visuallearning\local\svg_sanitiser).
 *
 * The player switches the stage by the root's class (stage-1, stage-2, stage-3, stage-all) and runs the scene's
 * clock itself: at a slow teaching pace while a card is read, at normal speed when a card is tapped or the whole
 * animation is replayed after the page has been heard.
 *
 * @module     mod_visuallearning/svgscene
 * @copyright  2026 LMS Hosting Services
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import * as Motion from 'mod_visuallearning/svgmotion';

/**
 * Keep every label inside its card, pill or panel, and inside the plate. An AI-drawn scene sometimes sizes a card
 * for shorter text than it holds ("Oxygen-poor blood" running past its legend card). Each text that overflows the
 * smallest shape behind it first widens that shape when there is free room beside it on the plate, then is
 * scaled down slightly, and only as a last resort condensed to fit. Works in screen pixels, so transforms,
 * text-anchor and the scene's scale do not matter. Texts hidden at the moment (zero size) are fitted later.
 *
 * @param {SVGSVGElement} svg
 * @param {boolean} canGrow widen or move cards to fit (svg-1); svg-2 scenes are laid out exactly, so text only shrinks
 */
export const fitText = (svg, canGrow = true) => {
    const box = (el) => el.getBoundingClientRect();
    const plateBox = box(svg);
    if (!plateBox.width) {
        return;
    }
    const scale = plateBox.width / ((svg.viewBox && svg.viewBox.baseVal && svg.viewBox.baseVal.width) || plateBox.width);
    // Shapes faded right out (an svg-2 step not shown now) neither hold nor block a label.
    const shown = (el) => {
        for (let n = el; n && n !== svg; n = n.parentNode) {
            if (n.style && n.style.opacity === '0') {
                return false;
            }
        }
        return true;
    };
    const plateArea = plateBox.width * plateBox.height;
    const zoomed = !!svg.dataset.vlBaseView && svg.getAttribute('viewBox') !== svg.dataset.vlBaseView;
    // Shapes that can hold text: filled rects smaller than the plate (cards, pills, panels, legends).
    const shapes = Array.from(svg.querySelectorAll('rect')).map((el) => ({el, b: box(el)}))
        .filter(({el, b}) => b.width > 4 && b.height > 4 && b.width * b.height < plateArea * 0.6
            && getComputedStyle(el).fill !== 'none' && shown(el));
    const texts = Array.from(svg.querySelectorAll('text')).filter(shown);
    // Everything painted, in painting order (document order), with its box.
    const painted = Array.from(svg.querySelectorAll('rect, circle, ellipse, path, polygon, use'))
        .filter((el) => !el.closest('defs, clipPath, mask, pattern, marker, symbol'))
        .map((el) => ({el, b: box(el)}))
        .filter(({el, b}) => b.width > 2 && b.height > 2 && b.width * b.height < plateArea * 0.6 && shown(el));
    // Safe to run again at any time: a text that fits is left alone, and a smaller size is always worked out from
    // the text's own size (so the player refits once its fonts are in, and as stages show more).
    // The house style's padding: about 12-14px between a label's text and the end of its card or pill.
    const pad = (t) => Math.max(10 * scale, parseFloat(getComputedStyle(t).fontSize) * scale * 0.9);
    // eslint-disable-next-line complexity -- One branch per SVG scene feature; kept together with its sanitiser rules.
    texts.forEach((t) => {
        let tb = box(t);
        if (!tb.width || !tb.height) {
            return;
        }
        const cy = tb.top + tb.height / 2;
        // The shape painted last under the text's start (a card or pill, or an organ or part drawn over a vessel):
        // only a card or pill there can hold the label, so a vessel under an organ's name never counts as its card.
        const px = tb.left + Math.min(8, tb.width / 2);
        const under = painted.filter(({b}) => px > b.left && px < b.right && cy > b.top && cy < b.bottom).pop();
        // The smallest shape behind the text: it holds the text's middle line and overlaps it sideways.
        let holder = null;
        shapes.forEach((s) => {
            const b = s.b;
            const overlap = Math.min(tb.right, b.right) - Math.max(tb.left, b.left);
            if (cy > b.top && cy < b.bottom && overlap > Math.min(tb.width, b.width) * 0.6 && tb.left > b.left - 2
                    && tb.height < b.height + 4
                    && (!under || under.el === s.el)
                    && (!holder || b.width * b.height < holder.b.width * holder.b.height)) {
                holder = s;
            }
        });
        // While the camera is zoomed in, a free-standing label (a title) running past the plate edge is only off-screen
        // for now: never squeeze it, or it stays condensed after the camera pulls back (1.14.0 fix).
        if (!holder && zoomed) {
            return;
        }
        const p = pad(t);
        const anchor = getComputedStyle(t).textAnchor || t.getAttribute('text-anchor') || 'start';
        const limitL = (holder ? holder.b.left : plateBox.left) + (holder ? p : 2);
        const limitR = (holder ? holder.b.right : plateBox.right) - (holder ? p : 2);
        const overR = tb.right - limitR;
        const overL = limitL - tb.left;
        if (overR <= 0.5 && overL <= 0.5) {
            return;
        }
        if (holder && anchor === 'middle' && canGrow) {
            // A centred label (a pill): widen it evenly on both sides when there is room.
            const grow = Math.max(overR, overL) * 2 + 1;
            const wanted = {left: holder.b.left - grow / 2, right: holder.b.right + grow / 2, top: holder.b.top,
                bottom: holder.b.bottom};
            const free = wanted.left > plateBox.left + 8 * scale && wanted.right < plateBox.right - 8 * scale
                && !shapes.some((s) => s !== holder && s.b.left < wanted.right && s.b.right > wanted.left
                    && s.b.top < wanted.bottom && s.b.bottom > wanted.top
                    && !(s.b.left >= holder.b.left - 1 && s.b.right <= holder.b.right + 1));
            if (free) {
                const ctm = holder.el.getScreenCTM();
                const unit = ctm ? Math.hypot(ctm.a, ctm.b) : scale;
                holder.el.setAttribute('x', String(holder.el.x.baseVal.value - grow / 2 / unit));
                holder.el.setAttribute('width', String(holder.el.width.baseVal.value + grow / unit));
                holder.b = box(holder.el);
                return;
            }
        }
        if (holder && anchor !== 'middle' && overR > 0 && overL <= 0.5 && canGrow) {
            // Widen the card to the right when nothing else is in the way and it stays on the plate.
            const grow = overR + 1;
            const wanted = {left: holder.b.right, right: holder.b.right + grow, top: holder.b.top, bottom: holder.b.bottom};
            const blocked = wanted.right > plateBox.right - 8 * scale || shapes.some((s) => s !== holder
                && s.b.left < wanted.right && s.b.right > wanted.left && s.b.top < wanted.bottom && s.b.bottom > wanted.top
                && !(s.b.left >= holder.b.left && s.b.right <= holder.b.right));
            // No room on the right (a legend at the plate's edge): move the card and what is in it to the left.
            const left = {left: holder.b.left - grow, right: holder.b.left, top: holder.b.top, bottom: holder.b.bottom};
            const blockedLeft = left.left < plateBox.left + 8 * scale || shapes.some((s) => s !== holder
                && s.b.left < left.right && s.b.right > left.left && s.b.top < left.bottom && s.b.bottom > left.top
                && !(s.b.left >= holder.b.left - 1 && s.b.right <= holder.b.right + 1));
            if (blocked && !blockedLeft) {
                const inside = (el) => {
                    const b = box(el);
                    return b.width > 0 && b.left >= holder.b.left - 1 && b.right <= holder.b.right + grow + 1
                        && b.top >= holder.b.top - 1 && b.bottom <= holder.b.bottom + 1;
                };
                const moving = new Set([holder.el]);
                shapes.forEach((s) => {
                    if (Math.abs(s.b.left - holder.b.left) < 1 && Math.abs(s.b.top - holder.b.top) < 1) {
                        moving.add(s.el);
                    }
                });
                svg.querySelectorAll('text, circle, ellipse, line, path, use, rect').forEach((el) => {
                    if (!moving.has(el) && !el.closest('defs') && inside(el)) {
                        moving.add(el);
                    }
                });
                moving.forEach((el) => {
                    const ctm = el.getScreenCTM();
                    const unit = ctm ? Math.hypot(ctm.a, ctm.b) : scale;
                    const old = el.getAttribute('transform') || '';
                    el.setAttribute('transform', ('translate(' + (-grow / unit).toFixed(2) + ' 0) ' + old).trim());
                    if (el.tagName.toLowerCase() === 'rect' && (el === holder.el || shapes.some((s) => s.el === el))) {
                        el.setAttribute('width', String(el.width.baseVal.value + grow / unit));
                    }
                });
                shapes.forEach((s) => {
                    s.b = box(s.el);
                });
                return;
            }
            if (!blocked) {
                const el = holder.el;
                const ctm = el.getScreenCTM();
                const unit = ctm ? Math.hypot(ctm.a, ctm.b) : scale;
                el.setAttribute('width', String(el.width.baseVal.value + grow / unit));
                holder.b = box(el);
                // Rects drawn with it as one card (its shadow layer, an outline) grow the same.
                shapes.forEach((s) => {
                    if (s !== holder && Math.abs(s.b.left - holder.b.left) < 1 && Math.abs(s.b.top - holder.b.top) < 1
                            && Math.abs(s.b.bottom - holder.b.bottom) < 1) {
                        s.el.setAttribute('width', String(el.width.baseVal.value));
                        s.b = box(s.el);
                    }
                });
                return;
            }
        }
        // Scale the text down (at most to 78%), then condense whatever still does not fit.
        if (!t.dataset.vlSize) {
            t.dataset.vlSize = getComputedStyle(t).fontSize;
        }
        const size = parseFloat(t.dataset.vlSize);
        if (t.dataset.vlSized) {
            t.style.fontSize = t.dataset.vlSize;
        }
        t.removeAttribute('textLength');
        tb = box(t);
        let room = limitR - limitL;
        if (anchor === 'start') {
            room = limitR - Math.max(tb.left, limitL);
        } else if (anchor === 'end') {
            room = Math.min(tb.right, limitR) - limitL;
        }
        // Never below 12px (the Moodle Design System minimum, 1.13.0): a label that still does not fit is condensed
        // instead of being made too small to read.
        const factor = Math.max(0.78, size > 0 ? Math.min(1, 12 / size) : 0.78, Math.min(1, room / tb.width));
        t.style.fontSize = (size * factor).toFixed(2) + 'px';
        t.dataset.vlSized = '1';
        tb = box(t);
        const still = Math.max(tb.right - limitR, limitL - tb.left);
        if (still > 0.5) {
            const ctm = t.getScreenCTM();
            const unit = ctm ? Math.hypot(ctm.a, ctm.b) : scale;
            t.setAttribute('textLength', String(Math.max(1, (tb.width - still - 1) / unit)));
            t.setAttribute('lengthAdjust', 'spacingAndGlyphs');
        }
    });
};

/** Speed while a card is read, by the lesson's animation pacing. */
const PACE = {slow: 0.4, normal: 0.5, fast: 0.7};

/**
 * The teaching-pace factor for a lesson.
 *
 * @param {Object} options
 * @returns {number}
 */
const slowOf = (options) => PACE[options.pacing] || PACE.normal;

/**
 * Draw a scene into a container.
 *
 * @param {HTMLElement} container emptied and filled with the SVG
 * @param {Object} spec {type: 'svg_scene', svg: string}
 * @param {Object} options {label, pacing, strings: {normal}}
 * @returns {Object|null} controller, or null when the SVG cannot be shown
 */
// eslint-disable-next-line complexity -- Sets up one scene: options, gates and controls share local state.
export const render = (container, spec, options = {}) => {
    if (!spec || typeof spec.svg !== 'string' || spec.svg.indexOf('<svg') !== 0) {
        return null;
    }
    const parsed = new DOMParser().parseFromString(spec.svg, 'image/svg+xml');
    const source = parsed.documentElement;
    if (!source || source.nodeName.toLowerCase() !== 'svg' || parsed.querySelector('parsererror')) {
        return null;
    }
    const svg = document.importNode(source, true);
    container.innerHTML = '';
    container.classList.add('is-svgscene');
    svg.classList.add('vl-svgscene');
    svg.setAttribute('preserveAspectRatio', 'xMidYMid meet');
    if (options.label && !svg.getAttribute('aria-labelledby')) {
        svg.setAttribute('aria-label', options.label);
    }
    container.appendChild(svg);
    // Fit the labels once the scene has its size and the player's fonts are in (and again as stages show more).
    // svg-2 scenes (data-vl-* tags) are laid out exactly and their shapes move: never widen or shift them.
    const exact = /\sdata-vl-/.test(spec.svg);
    const refit = () => window.requestAnimationFrame(() => fitText(svg, !exact));
    refit();
    if (document.fonts && document.fonts.load) {
        // The scene's text uses the player's fonts, which may still be loading: fit again once they are in.
        Promise.all(['700 13px "VL Sans"', '800 13px "VL Sans"', '700 22px "VL Hand"']
            .map((font) => document.fonts.load(font).catch(() => null))).then(refit).catch(() => null);
    }
    window.setTimeout(refit, 800);

    const reduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    // The scene's own view, before any camera move (so the label fitter knows when the camera is zoomed in).
    svg.dataset.vlBaseView = svg.getAttribute('viewBox') || '';
    // An svg-2 scene: its tagged shapes are moved here, timed exactly to each card's clip.
    const motion = Motion.attach(svg, {reduced, allowComplex: !!options.allowComplex, onSfx: options.onSfx});
    if (motion) {
        // Lay the scene out at once (before the first label fit), so hidden steps are known to be hidden.
        motion.render(1, 1);
    }
    const stageSeconds = Number(svg.getAttribute('data-stage-seconds')) || 6;
    // A scene timed in real seconds (1.13.0: data-vl-secs, measured motions) needs whole stages at normal speed, or a
    // ball still rolling at 3.2 s would never reach the cup.
    const realTime = !!svg.querySelector('[data-vl-secs],[data-vl-motion-1],[data-vl-motion-2],[data-vl-motion-3]');
    const NORMAL_STAGE_MS = realTime ? Math.max(4000, stageSeconds * 1000) : 3200;
    const m = {stage: 1, elapsed: 0, length: stageSeconds * 1000 / slowOf(options), mode: 'still', all: false};
    // A scene that teaches a real rhythm (CPR compressions, a heartbeat) asks never to be slowed down.
    const slow = svg.getAttribute('data-realtime') === 'true' ? 1 : (PACE[options.pacing] || PACE.normal);
    let rate = slow;
    let paused = false;
    let clock = 0;
    let last = performance.now();
    let frame = 0;
    let live = true;
    const smil = typeof svg.pauseAnimations === 'function';
    if (smil) {
        svg.pauseAnimations();
    }

    /** Apply the speed to CSS animations inside the scene. */
    const applyRate = () => {
        if (typeof svg.getAnimations !== 'function') {
            return;
        }
        svg.getAnimations({subtree: true}).forEach((a) => {
            if (reduced || paused) {
                a.pause();
            } else {
                a.playbackRate = rate;
                if (a.playState === 'paused') {
                    a.play();
                }
            }
        });
    };

    /**
     * The scene's own clock, so its speed can change smoothly.
     * @param {number} now
     */
    const tick = (now) => {
        if (!live) {
            return;
        }
        if (!svg.isConnected) {
            live = false;
            return;
        }
        const dt = Math.min(0.25, (now - last) / 1000);
        last = now;
        if (!paused && !reduced) {
            clock += dt * rate;
            if (smil) {
                svg.setCurrentTime(clock);
            }
        }
        if (motion) {
            if (!paused && m.mode !== 'still' && !motion.trying) {
                m.elapsed = Math.min(m.length, m.elapsed + dt * 1000);
                if (m.all && m.elapsed >= m.length && m.stage < 3) {
                    m.stage++;
                    m.elapsed = 0;
                }
            }
            if (!motion.trying) {
                motion.render(m.stage, m.mode === 'still' ? 1 : m.elapsed / m.length, m.length,
                    m.mode === 'narrate' || m.mode === 'normal');
                syncScrub();
            } else {
                motion.idle(now);
            }
        }
        frame = window.requestAnimationFrame(tick);
    };
    if (reduced && smil) {
        // A still frame part-way through, where most scenes show their parts.
        svg.setCurrentTime(2);
    }
    frame = window.requestAnimationFrame(tick);

    /** The "play at normal speed" button, shown once the page has been heard. */
    let button = null;
    if (options.strings && options.strings.normal) {
        // Its own row under the scene (room kept for it), so it never covers what the scene shows.
        const bar = document.createElement('div');
        bar.className = 'vl-svgscene-bar';
        button = document.createElement('button');
        button.type = 'button';
        // An MDS secondary button with a play icon (1.14.0: was a custom dark pill).
        button.className = 'vl-svgscene-normal mds-btn btn btn-secondary mds-btn--size-md';
        // Visible from the start but disabled until the page has been heard, so learners can see it is coming.
        button.disabled = true;
        const playIcon = document.createElement('i');
        playIcon.className = 'fa-solid fa-play';
        playIcon.setAttribute('aria-hidden', 'true');
        const playLabel = document.createElement('span');
        playLabel.textContent = options.strings.normal;
        button.append(playIcon, playLabel);
        bar.appendChild(button);
        container.appendChild(bar);
    }

    // Svg-2: once the page has been heard, learners can scrub through the animation and try it themselves.
    let scrub = null;
    let tryButton = null;
    let tryPanel = null;
    let tryBar = null;
    let verdict = null;
    // The learner's try-it values, whether they opened it and worked it through, and the tap-to-find targets switch.
    let values = {};
    const tryState = {open: false, done: false};
    let setTargets = () => null;
    // Sliders and switches: the outcomes the learner has seen (two different ones means it was worked through).
    const seenVerdicts = new Set();
    const strings = options.strings || {};
    /** Keep the scrub bar where the animation is. */
    const syncScrub = () => {
        if (scrub && document.activeElement !== scrub) {
            scrub.value = String(Math.round(((m.stage - 1) + (m.mode === 'still' ? 1 : m.elapsed / m.length)) * 100));
        }
    };
    if (motion) {
        const bar = container.querySelector('.vl-svgscene-bar') || container.appendChild(document.createElement('div'));
        bar.classList.add('vl-svgscene-bar');
        scrub = document.createElement('input');
        scrub.type = 'range';
        scrub.min = '0';
        scrub.max = '300';
        scrub.step = '1';
        scrub.className = 'vl-svgscene-scrub';
        scrub.hidden = true;
        scrub.setAttribute('aria-label', strings.scrub || 'Move through the animation');
        scrub.addEventListener('input', (e) => {
            e.stopPropagation();
            const v = Number(scrub.value) / 100;
            leaveTry();
            m.all = false;
            m.mode = 'scrub';
            m.stage = Math.min(3, Math.floor(v) + 1);
            m.length = NORMAL_STAGE_MS;
            m.elapsed = (v - (m.stage - 1)) * m.length;
            paused = true;
        });
        bar.insertBefore(scrub, bar.firstChild);
        if (motion.tryDef && tryUsable(motion.tryDef)) {
            buildTry(bar);
        }
    }

    /**
     * Whether a try-it definition can be shown: its types are ticked for the lesson, and a tap-to-find step has at least one
     * of its shapes in the scene.
     *
     * @param {Object} def
     * @returns {boolean}
     */
    function tryUsable(def) {
        // The lesson's Animation type: every Try it type this step uses must be ticked (all, when not given).
        if (Array.isArray(options.tryTypes)) {
            const types = def.kind === 'controls' ? def.controls.map((c) => c.type) : [def.kind];
            if (!types.every((t) => options.tryTypes.includes(t))) {
                return false;
            }
        }
        if (def.kind === 'order') {
            // Retired in 1.14.1 (an ordering question, not something the scene does): plays as watch only.
            return false;
        }
        if (def.kind === 'find') {
            return def.find.targets.some((t) => svg.querySelector('[data-vl-find="' + t.id + '"]'));
        }
        if (def.kind === 'steps') {
            return def.steps.items.every((t) => svg.querySelector('[data-vl-step="' + t.id + '"]'));
        }
        return true;
    }

    /**
     * A page-unique id for a control (several scenes can be on one page).
     *
     * @param {string} base
     * @returns {string}
     */
    function uid(base) {
        return base + '-' + Math.random().toString(36).slice(2, 8);
    }

    /**
     * Fill in "{found} of {total}" style strings.
     *
     * @param {string} text
     * @param {Object} a
     * @returns {string}
     */
    function fill(text, a) {
        return String(text || '').replace(/\{(\w+)\}/g, (m, k) => (k in a ? String(a[k]) : m));
    }

    /**
     * Tell the player the learner opened Try it ("open") or worked it through ("done"), once each.
     *
     * @param {string} what
     */
    function report(what) {
        if (tryState[what]) {
            return;
        }
        tryState[what] = true;
        if (typeof options.onTry === 'function') {
            options.onTry(what, motion.tryDef.kind);
        }
    }

    /**
     * A Font Awesome icon (decorative: the button or control around it has the words).
     *
     * @param {string} name e.g. fa-hand-pointer
     * @returns {HTMLElement}
     */
    function icon(name) {
        const i = document.createElement('i');
        i.className = 'fa-solid ' + name;
        i.setAttribute('aria-hidden', 'true');
        return i;
    }

    /**
     * The Try it button as an MDS button: outline-primary to open Try it, secondary to go back to the animation.
     *
     * @param {boolean} on Try it is open
     */
    function setTryButton(on) {
        tryButton.className = 'vl-svgscene-try mds-btn btn mds-btn--size-md ' + (on ? 'btn-secondary' : 'btn-outline-primary');
        const label = document.createElement('span');
        label.textContent = on ? (strings.tryitdone || 'Back to the animation') : (strings.tryit || 'Try it');
        tryButton.replaceChildren(icon(on ? 'fa-rotate-left' : 'fa-hand-pointer'), label);
        tryButton.setAttribute('aria-pressed', on ? 'true' : 'false');
    }

    /**
     * Build the try-it button and its panel (sliders and switches, tap to find, or put in order).
     *
     * @param {HTMLElement} bar
     */
    function buildTry(bar) {
        const def = motion.tryDef;
        tryBar = bar;
        values = Motion.startValues(def);
        tryButton = document.createElement('button');
        tryButton.type = 'button';
        tryButton.disabled = true;
        tryButton.dataset.kind = def.kind;
        setTryButton(false);
        bar.appendChild(tryButton);
        tryPanel = document.createElement('div');
        tryPanel.className = 'vl-svgscene-trypanel is-' + def.kind;
        tryPanel.hidden = true;
        // Clicks inside Try it belong to it: they never open the picture full screen.
        tryPanel.addEventListener('click', (e) => e.stopPropagation());
        if (def.kind === 'controls') {
            buildControls(def);
        } else if (def.kind === 'find') {
            buildFind(def);
        } else if (def.kind === 'steps') {
            buildSteps(def);
        } else {
            buildOrder(def);
        }
        // The outcome message: a compact MDS alert, its tone set from the rule (ok, warn, bad).
        verdict = document.createElement('div');
        verdict.className = 'vl-svgscene-verdict mds-alert alert';
        verdict.setAttribute('aria-live', 'polite');
        tryPanel.appendChild(verdict);
        // The panel floats over the bottom of the scene (svg-2 keeps that strip clear in try it), so the page's
        // fixed-height slide never has to grow.
        const stageBox = document.createElement('div');
        stageBox.className = 'vl-svgscene-stage';
        svg.parentNode.insertBefore(stageBox, svg);
        stageBox.appendChild(svg);
        stageBox.appendChild(tryPanel);
        stageBox.addEventListener('click', (e) => {
            if (motion.trying) {
                e.stopPropagation();
            }
        });
        tryButton.addEventListener('click', (e) => {
            e.stopPropagation();
            if (motion.trying) {
                leaveTry();
            } else {
                paused = true;
                motion.setTry(values);
                // A small scene (a phone) has no room for a panel over it: the panel goes under it, inside the figure.
                stageBox.classList.toggle('is-stacked', stageBox.clientWidth < 480);
                tryPanel.hidden = false;
                svg.classList.add('is-trying');
                markTrying(true);
                setTryButton(true);
                setTargets(true);
                showVerdict();
                if (def.kind === 'controls') {
                    const rule = motion.verdict();
                    seenVerdicts.add(rule ? rule.say : '');
                }
                report('open');
                refit();
            }
        });
    }

    /**
     * Sliders and on/off switches; working it through means seeing two different outcomes.
     *
     * @param {Object} def
     */
    function buildControls(def) {
        const changed = () => {
            motion.setTry(values);
            showVerdict();
            const rule = motion.verdict();
            seenVerdicts.add(rule ? rule.say : '');
            if (seenVerdicts.size >= 2 || !def.rules.length) {
                report('done');
            }
        };
        def.controls.forEach((c, n) => {
            const id = uid('vl-try-' + c.id + n);
            const row = document.createElement('div');
            row.className = 'vl-svgscene-tryrow is-' + c.type;
            const name = document.createElement('label');
            name.className = 'vl-svgscene-tryname';
            name.htmlFor = id;
            name.textContent = c.label;
            if (c.type === 'switch') {
                // MDS Switch: a real checkbox with role switch; the label names the setting and never changes, and the
                // state is shown beside it.
                const wrap = document.createElement('span');
                wrap.className = 'mds-switch vl-svgscene-switch';
                const input = document.createElement('input');
                input.type = 'checkbox';
                input.id = id;
                input.className = 'mds-switch-input';
                input.setAttribute('role', 'switch');
                const control = document.createElement('span');
                control.className = 'mds-switch-control';
                control.setAttribute('aria-hidden', 'true');
                control.append(document.createElement('span'), document.createElement('span'));
                control.children[0].className = 'mds-switch-track';
                control.children[1].className = 'mds-switch-thumb';
                const word = document.createElement('span');
                word.className = 'vl-svgscene-switchword';
                word.id = id + '-state';
                input.setAttribute('aria-describedby', word.id);
                const show = () => {
                    const on = values[c.id] === 1;
                    input.checked = on;
                    word.textContent = on ? (c.on || strings.switchon || 'On') : (c.off || strings.switchoff || 'Off');
                    word.dataset.on = on ? '1' : '0';
                };
                show();
                // The whole switch toggles it, wherever the theme puts the (invisible) checkbox.
                wrap.addEventListener('click', (e) => {
                    if (e.target !== input) {
                        e.preventDefault();
                        input.click();
                    }
                });
                input.addEventListener('change', (e) => {
                    e.stopPropagation();
                    values[c.id] = input.checked ? 1 : 0;
                    show();
                    changed();
                });
                wrap.append(input, control);
                row.append(name, wrap, word);
            } else {
                const input = document.createElement('input');
                input.type = 'range';
                input.id = id;
                input.className = 'form-range vl-svgscene-range';
                input.min = String(c.min);
                input.max = String(c.max);
                input.step = String(c.step);
                input.value = String(c.value);
                const out = document.createElement('output');
                out.htmlFor = id;
                out.className = 'mds-badge badge mds-badge--primary mds-badge--subtle vl-svgscene-value';
                const show = () => {
                    out.textContent = Number(input.value).toLocaleString() + (c.unit ? ' ' + c.unit : '');
                };
                show();
                input.addEventListener('input', (e) => {
                    e.stopPropagation();
                    values[c.id] = Number(input.value);
                    show();
                    changed();
                });
                row.append(name, input, out);
            }
            tryPanel.appendChild(row);
        });
    }

    /**
     * Ring a found shape or a done step, in the scene's own units (whatever transforms it sits under).
     *
     * @param {Element} el
     */
    function ringOf(el) {
        let b;
        try {
            const bb = el.getBBox();
            const m = svg.getScreenCTM().inverse().multiply(el.getScreenCTM());
            const pts = [[bb.x, bb.y], [bb.x + bb.width, bb.y], [bb.x, bb.y + bb.height], [bb.x + bb.width, bb.y + bb.height]]
                .map(([x, y]) => [m.a * x + m.c * y + m.e, m.b * x + m.d * y + m.f]);
            const xs = pts.map((p) => p[0]);
            const ys = pts.map((p) => p[1]);
            const x0 = Math.min(...xs);
            const y0 = Math.min(...ys);
            b = {x: x0, y: y0, w: Math.max(...xs) - x0, h: Math.max(...ys) - y0};
        } catch (e) {
            return;
        }
        const r = document.createElementNS('http://www.w3.org/2000/svg', 'rect');
        r.setAttribute('class', 'vl-find-ring');
        r.setAttribute('x', String(b.x - 5));
        r.setAttribute('y', String(b.y - 5));
        r.setAttribute('width', String(b.w + 10));
        r.setAttribute('height', String(b.h + 10));
        r.setAttribute('rx', '8');
        r.setAttribute('fill', 'none');
        // MDS success green (green-500).
        r.setAttribute('stroke', '#357a32');
        r.setAttribute('stroke-width', '3');
        r.setAttribute('pointer-events', 'none');
        svg.appendChild(r);
    }

    /**
     * Make scene shapes tappable while Try it is open (or plain again when it closes).
     *
     * @param {Object[]} targets [{el, label}]
     * @param {boolean} on
     */
    function tappable(targets, on) {
        targets.forEach((x) => {
            x.el.classList.toggle('vl-find-target', on);
            if (on) {
                x.el.setAttribute('tabindex', '0');
                x.el.setAttribute('role', 'button');
                x.el.setAttribute('aria-label', x.label);
            } else {
                x.el.removeAttribute('tabindex');
                x.el.removeAttribute('role');
                x.el.removeAttribute('aria-label');
            }
        });
    }

    /**
     * Call pick(x) when a target shape is clicked or activated from the keyboard, while Try it is open.
     *
     * @param {Object[]} targets [{el}]
     * @param {Function} pick
     */
    function onTap(targets, pick) {
        targets.forEach((x) => {
            x.el.addEventListener('click', (e) => {
                if (motion.trying) {
                    e.stopPropagation();
                    pick(x);
                }
            });
            x.el.addEventListener('keydown', (e) => {
                if (motion.trying && (e.key === 'Enter' || e.key === ' ')) {
                    e.preventDefault();
                    e.stopPropagation();
                    pick(x);
                }
            });
        });
    }

    /**
     * Tap to find: the scene's tagged shapes become buttons while Try it is open.
     *
     * @param {Object} def
     */
    function buildFind(def) {
        const head = document.createElement('p');
        head.className = 'vl-svgscene-tryprompt';
        const prompt = document.createElement('span');
        prompt.textContent = def.find.prompt;
        const count = document.createElement('span');
        count.className = 'vl-svgscene-trycount mds-badge badge mds-badge--primary mds-badge--subtle mds-badge--pill rounded-pill';
        head.append(prompt, count);
        tryPanel.appendChild(head);
        const found = new Set();
        const targets = def.find.targets.map((t) => ({t, label: t.label, el: svg.querySelector('[data-vl-find="' + t.id + '"]')}))
            .filter((x) => x.el);
        const total = targets.length;
        const showCount = () => {
            count.textContent = fill(strings.findprogress || '{found} of {total} found', {found: found.size, total});
        };
        showCount();
        const pick = (x) => {
            if (!motion.trying || found.has(x.t.id)) {
                return;
            }
            found.add(x.t.id);
            x.el.classList.add('is-found');
            x.el.setAttribute('aria-pressed', 'true');
            ringOf(x.el);
            // 1.15.0: each find is its own value too, so the scene can react to it (data-vl-when="link:1..").
            values[x.t.id] = 1;
            values.found = found.size;
            motion.setTry(values);
            showCount();
            if (found.size >= total) {
                const rule = motion.verdict();
                verdict.textContent = def.find.done || (rule && rule.say) || strings.finddone || '';
                verdict.dataset.tone = 'ok';
                report('done');
            } else {
                verdict.textContent = x.t.say;
                verdict.dataset.tone = 'ok';
            }
        };
        onTap(targets, pick);
        setTargets = (on) => tappable(targets, on);
    }

    /**
     * Do the steps (1.15.0): carry out a procedure on the scene itself. The next step plays its part of the scene; a step
     * tapped too soon plays its consequence for a moment ("early"), says why, and nothing is lost. Done steps fill a strip
     * with the card that taught each one.
     *
     * @param {Object} def
     */
    function buildSteps(def) {
        const items = def.steps.items;
        const head = document.createElement('div');
        head.className = 'vl-svgscene-tryprompt';
        const prompt = document.createElement('span');
        prompt.textContent = def.steps.prompt;
        const count = document.createElement('span');
        count.className = 'vl-svgscene-trycount mds-badge badge mds-badge--primary mds-badge--subtle mds-badge--pill rounded-pill';
        head.append(prompt, count);
        // The strip: the steps done so far, each with the card that taught it (nothing shows the order in advance).
        const strip = document.createElement('ol');
        strip.className = 'vl-svgscene-order vl-svgscene-steps';
        strip.dataset.count = String(items.length);
        strip.setAttribute('aria-label', strings.stepsdone || 'Steps done');
        tryPanel.append(head, strip);
        const targets = items.map((t, i) => ({t, i, label: t.label, el: svg.querySelector('[data-vl-step="' + t.id + '"]')}));
        let done = 0;
        let earlyTimer = 0;
        const draw = () => {
            count.textContent = fill(strings.stepsprogress || '{done} of {total} done', {done, total: items.length});
            strip.innerHTML = '';
            strip.hidden = done === 0;
            items.slice(0, done).forEach((it, i) => {
                const li = document.createElement('li');
                li.className = 'vl-svgscene-step is-right';
                const box = document.createElement('span');
                box.className = 'vl-svgscene-steplabel';
                const num = document.createElement('span');
                num.className = 'vl-svgscene-stepnum mds-badge badge mds-badge--primary mds-badge--pill rounded-pill';
                num.textContent = String(i + 1);
                const label = document.createElement('span');
                label.className = 'vl-svgscene-steptext';
                label.textContent = it.label;
                box.append(num, label);
                if (it.card) {
                    const card = document.createElement('span');
                    card.className = 'vl-svgscene-stepcard mds-badge badge mds-badge--success mds-badge--subtle';
                    card.textContent = fill(strings.ordercard || 'Card {n}', {n: it.card});
                    box.appendChild(card);
                }
                li.appendChild(box);
                strip.appendChild(li);
            });
        };
        const say = (text, tone) => {
            verdict.textContent = text;
            verdict.dataset.tone = tone;
        };
        const pick = (x) => {
            if (x.i < done) {
                return;
            }
            window.clearTimeout(earlyTimer);
            if (x.i === done) {
                done++;
                values.steps = done;
                values.early = 0;
                values[x.t.id] = 1;
                motion.setTry(values);
                // The scene's own reaction is the feedback (no ring: a done step's shape may change or go).
                x.el.classList.add('is-found');
                draw();
                if (done >= items.length) {
                    say(def.steps.done || x.t.say || strings.stepsalldone || '', 'ok');
                    report('done');
                } else {
                    say(x.t.say, 'ok');
                }
                return;
            }
            // Too soon: the scene plays what would happen, then settles back.
            values.early = x.i + 1;
            motion.setTry(values);
            say(x.t.early || strings.stepsearly || '', 'warn');
            earlyTimer = window.setTimeout(() => {
                values.early = 0;
                if (motion.trying) {
                    motion.setTry(values);
                }
            }, 2600);
        };
        onTap(targets, pick);
        setTargets = (on) => tappable(targets, on);
        draw();
        window.queueMicrotask(() => say(strings.stepshint || '', 'info'));
    }

    /**
     * Put in order (retired in 1.14.1, kept so a stored definition still parses): tap two steps to swap them, then
     * check.
     *
     * @param {Object} def
     */
    function buildOrder(def) {
        const items = def.order.items;
        let arranged = Motion.shuffled(items);
        let picked = -1;
        // One header row: the prompt, and the Check button beside it (1.14.1: was a row of its own).
        const head = document.createElement('div');
        head.className = 'vl-svgscene-tryprompt';
        const prompt = document.createElement('span');
        prompt.textContent = def.order.prompt;
        const check = document.createElement('button');
        check.type = 'button';
        check.className = 'vl-svgscene-check mds-btn btn btn-primary mds-btn--size-sm';
        check.append(icon('fa-check'), document.createElement('span'));
        check.lastChild.textContent = strings.ordercheck || 'Check';
        head.append(prompt, check);
        // How to move the steps: shown in the message line until the learner checks (no extra row), and it describes
        // the list for screen readers.
        const hintText = strings.orderhint || '';
        const list = document.createElement('ol');
        list.className = 'vl-svgscene-order';
        list.dataset.count = String(items.length);
        const hintId = 'vl-orderhint-' + Math.random().toString(36).slice(2);
        list.setAttribute('aria-describedby', hintId);
        const showHint = () => {
            verdict.id = hintId;
            verdict.textContent = hintText;
            verdict.dataset.tone = 'info';
        };
        const draw = (focusIndex) => {
            list.innerHTML = '';
            arranged.forEach((it, i) => {
                const li = document.createElement('li');
                li.className = 'vl-svgscene-step' + (i === picked ? ' is-picked' : '');
                // The whole chip is one button: tap one step, then another, to swap them (keyboard: Enter on each).
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'vl-svgscene-steplabel';
                btn.setAttribute('aria-pressed', i === picked ? 'true' : 'false');
                const num = document.createElement('span');
                num.className = 'vl-svgscene-stepnum mds-badge badge mds-badge--primary mds-badge--pill rounded-pill';
                num.textContent = String(i + 1);
                const label = document.createElement('span');
                label.className = 'vl-svgscene-steptext';
                label.textContent = it.label;
                btn.append(num, label);
                // Which card the step comes from, shown once the step is in its right place.
                if (it.card) {
                    const card = document.createElement('span');
                    card.className = 'vl-svgscene-stepcard mds-badge badge mds-badge--success mds-badge--subtle';
                    card.textContent = fill(strings.ordercard || 'Card {n}', {n: it.card});
                    btn.appendChild(card);
                }
                btn.addEventListener('click', () => {
                    if (picked < 0) {
                        picked = i;
                    } else if (picked === i) {
                        picked = -1;
                    } else {
                        [arranged[picked], arranged[i]] = [arranged[i], arranged[picked]];
                        picked = -1;
                    }
                    showHint();
                    draw(i);
                });
                li.appendChild(btn);
                list.appendChild(li);
            });
            if (focusIndex !== undefined && list.children[focusIndex]) {
                list.children[focusIndex].querySelector('.vl-svgscene-steplabel').focus();
            }
        };
        check.addEventListener('click', () => {
            const n = Motion.inPlace(arranged, items);
            values.order = n;
            motion.setTry(values);
            picked = -1;
            draw();
            Array.from(list.children).forEach((li, i) => {
                li.classList.add(arranged[i].id === items[i].id ? 'is-right' : 'is-wrong');
            });
            verdict.removeAttribute('id');
            if (n >= items.length) {
                verdict.textContent = def.order.done || strings.orderdone || '';
                verdict.dataset.tone = 'ok';
                report('done');
            } else {
                const rule = motion.verdict();
                verdict.textContent = (rule && rule.say) || def.order.wrong
                    || fill(strings.orderright || '{right} of {total} in the right place', {right: n, total: items.length});
                verdict.dataset.tone = 'warn';
            }
        });
        draw();
        tryPanel.append(head, list);
        // The message line is added after this (buildTry); show the hint in it as soon as it exists.
        window.queueMicrotask(showHint);
    }

    /** The try-it rule's message, if one matches (sliders and switches; the others write their own). */
    function showVerdict() {
        if (!verdict || !motion.tryDef || motion.tryDef.kind !== 'controls') {
            return;
        }
        const rule = motion.verdict();
        verdict.textContent = rule ? rule.say : '';
        verdict.dataset.tone = rule ? rule.tone : '';
    }

    /**
     * Mark the bar and the page picture while Try it is open: the bar then shows only "Back to the animation" (the scrub
     * bar and normal speed do nothing there), and the picture's magnifier steps aside so it never meets the panel.
     *
     * @param {boolean} on
     */
    function markTrying(on) {
        if (tryBar) {
            tryBar.classList.toggle('is-trying', on);
            // Inline, so no theme rule on buttons can bring them back while Try it is open.
            tryBar.querySelectorAll('.vl-svgscene-scrub, .vl-svgscene-normal').forEach((el) => {
                el.style.display = on ? 'none' : '';
            });
        }
        const figure = svg.closest('.vl-zoomable');
        if (figure) {
            figure.classList.toggle('vl-is-trying', on);
        }
    }

    /** Back from the try-it step to the animation (what the learner did is kept for their next visit to it). */
    function leaveTry() {
        if (motion && motion.trying) {
            motion.setTry(null);
        }
        if (tryPanel) {
            tryPanel.hidden = true;
            svg.classList.remove('is-trying');
            markTrying(false);
            setTargets(false);
            setTryButton(false);
        }
    }
    /**
     * Start a stage of the svg-2 motion.
     *
     * @param {number} stage 1-3
     * @param {number} length ms
     * @param {string} mode narrate, normal or still
     */
    const startMotion = (stage, length, mode) => {
        leaveTry();
        m.stage = stage;
        m.length = Math.max(400, length);
        m.elapsed = mode === 'still' ? m.length : 0;
        m.mode = mode;
        m.all = false;
    };

    /**
     * Show one stage.
     *
     * @param {string} name 1, 2, 3 or all
     * @param {number} speed
     */
    const show = (name, speed) => {
        const keep = Array.from(svg.classList).filter((c) => c.indexOf('stage-') !== 0);
        svg.setAttribute('class', keep.concat('stage-' + name).join(' '));
        rate = speed;
        // Changing classes can start CSS animations: give them the speed too.
        window.requestAnimationFrame(applyRate);
        applyRate();
        refit();
    };

    const controller = {
        svg,
        motion,
        /**
         * The card's stage, played slowly while its clip is read.
         *
         * @param {number} card 1-3
         * @param {number} ms the clip's length when known (an svg-2 stage lasts exactly as long)
         */
        stage(card, ms) {
            if (button) {
                button.disabled = true;
            }
            if (tryButton) {
                tryButton.disabled = true;
            }
            const n = Math.max(1, Math.min(3, card));
            show(String(n), slow);
            if (motion) {
                paused = false;
                startMotion(n, ms || stageSeconds * 1000 / slow, 'narrate');
            }
        },
        /**
         * The card's stage at normal speed (a card tapped, or the page shown without narration).
         *
         * @param {number} card 0-3 (0: the first stage, before narration starts)
         */
        finish(card) {
            show(String(Math.max(1, Math.min(3, card || 1))), card ? 1 : slow);
            if (motion) {
                // Before narration: stage 1 complete, as a still preview. A tapped card: its stage at normal speed.
                paused = false;
                startMotion(Math.max(1, Math.min(3, card || 1)), NORMAL_STAGE_MS, card ? 'normal' : 'still');
            }
        },
        /**
         * The clip length is known: an svg-2 stage lasts exactly as long as it.
         *
         * @param {number} ms
         */
        retime(ms) {
            if (motion && m.mode === 'narrate' && ms > 0) {
                m.length = ms;
            }
        },
        /** A clip ended: an svg-2 stage lands on its final frame. */
        finishStage() {
            if (motion && m.mode === 'narrate') {
                m.elapsed = m.length;
            }
        },
        /**
         * Pause or resume with the narration.
         *
         * @param {boolean} on
         */
        pause(on) {
            paused = !!on;
            applyRate();
        },
        /** The whole page has been read: offer the full animation at normal speed. */
        narrated() {
            if (button) {
                button.hidden = false;
                button.disabled = false;
            }
            if (scrub) {
                scrub.hidden = false;
            }
            if (tryButton) {
                tryButton.hidden = false;
                tryButton.disabled = false;
            }
        },
        /** The whole animation at normal speed. */
        playAll() {
            if (button) {
                button.hidden = true;
            }
            paused = false;
            show('all', 1);
            if (motion) {
                startMotion(1, NORMAL_STAGE_MS, 'normal');
                m.all = true;
            }
        },
        /**
         * Show an svg-2 scene at a stage and a point in it, held there (the scrub bar, captures and tests).
         *
         * @param {number} card 1-3
         * @param {number} progress 0-1
         */
        seek(card, progress) {
            if (motion) {
                leaveTry();
                m.all = false;
                m.mode = 'scrub';
                m.stage = Math.max(1, Math.min(3, card));
                m.length = NORMAL_STAGE_MS;
                m.elapsed = Math.max(0, Math.min(1, progress)) * m.length;
                paused = true;
            }
        },
        /** Stop and remove. */
        destroy() {
            live = false;
            window.cancelAnimationFrame(frame);
            container.innerHTML = '';
            container.classList.remove('is-svgscene');
        },
    };
    if (button) {
        button.addEventListener('click', (e) => {
            e.stopPropagation();
            controller.playAll();
        });
    }
    show('1', slow);
    return controller;
};
