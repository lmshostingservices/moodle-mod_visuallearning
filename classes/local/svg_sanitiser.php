<?php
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

namespace mod_visuallearning\local;

/**
 * Makes an AI-written animated SVG safe to place inside a Moodle page.
 *
 * Only drawing, text, gradient, filter and animation elements are kept, and only attributes that cannot run code or
 * load anything: no scripts, event handlers, foreign objects, images, links or external references of any kind
 * (every href and url() must point inside the SVG). Animations that would change a link or a handler are removed.
 *
 * The result is also scoped, so it cannot affect the rest of the page: the root gets the given id, every id inside
 * is prefixed with it, and every CSS rule and keyframes name in its style sheet is limited to it. The player switches
 * the stages by setting the root's class to stage-1, stage-2, stage-3 or stage-all.
 *
 * @package    mod_visuallearning
 * @copyright  2026 LMS Hosting Services
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class svg_sanitiser {
    /** @var int Largest SVG accepted (bytes). */
    public const MAX_BYTES = 300000;

    /** @var string SVG namespace. */
    protected const NS = 'http://www.w3.org/2000/svg';

    /** @var string XLink namespace. */
    protected const XLINK = 'http://www.w3.org/1999/xlink';

    /** @var string[] Elements kept. */
    public const ELEMENTS = ['svg', 'g', 'defs', 'symbol', 'use', 'title', 'desc', 'style', 'path', 'rect', 'circle',
        'ellipse', 'line', 'polyline', 'polygon', 'text', 'tspan', 'textPath', 'linearGradient', 'radialGradient', 'stop',
        'clipPath', 'mask', 'pattern', 'marker', 'filter', 'feDropShadow', 'feGaussianBlur', 'feOffset', 'feFlood',
        'feComposite', 'feMerge', 'feMergeNode', 'feBlend', 'feColorMatrix', 'feMorphology', 'feTurbulence',
        'feDisplacementMap', 'feComponentTransfer', 'feFuncA', 'feFuncR', 'feFuncG', 'feFuncB', 'animate',
        'animateTransform', 'animateMotion', 'mpath', 'set'];

    /** @var string[] Animation elements, whose target attribute is checked. */
    protected const ANIMATIONS = ['animate', 'animateTransform', 'animateMotion', 'set'];

    /** @var string[] Attributes that refer to ids by a space-separated list. */
    protected const IDLISTS = ['aria-labelledby', 'aria-describedby'];

    /**
     * Cleans and scopes an SVG.
     *
     * @param string $svg the SVG text (an XML declaration and surrounding whitespace are allowed; markdown fences too)
     * @param string $scope id for the root (letters, digits and hyphens, starting with a letter)
     * @return string|null the clean SVG, or null when it is not a usable SVG
     */
    public static function clean(string $svg, string $scope): ?string {
        if (!preg_match('/^[a-z][a-z0-9-]{0,40}$/i', $scope)) {
            throw new \coding_exception('Bad SVG scope');
        }
        $svg = trim($svg);
        // A model sometimes wraps its answer in a code fence; take what is inside.
        // phpcs:ignore moodle.Strings.ForbiddenStrings.Found -- Markdown code fences, not shell backticks.
        if (preg_match('/^```[a-z]*\s*(.*?)\s*```$/is', $svg, $m)) {
            $svg = trim($m[1]);
        }
        if ($svg === '' || strlen($svg) > self::MAX_BYTES) {
            return null;
        }
        // No document type: entities could expand or load other files.
        if (stripos($svg, '<!DOCTYPE') !== false || stripos($svg, '<!ENTITY') !== false) {
            return null;
        }
        $start = stripos($svg, '<svg');
        if ($start === false) {
            return null;
        }
        $svg = substr($svg, $start);
        $doc = new \DOMDocument();
        $previous = libxml_use_internal_errors(true);
        $ok = $doc->loadXML($svg, LIBXML_NONET | LIBXML_COMPACT);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        $root = $ok ? $doc->documentElement : null;
        if (!$root || $root->localName !== 'svg' || $root->namespaceURI !== self::NS) {
            return null;
        }
        $viewbox = preg_split('/[\s,]+/', trim((string)$root->getAttribute('viewBox')));
        if (
            count($viewbox) !== 4 || !is_numeric($viewbox[2]) || !is_numeric($viewbox[3]) || $viewbox[2] <= 0
                || $viewbox[3] <= 0
        ) {
            return null;
        }

        self::clean_node($root);

        // Scope the ids, and every reference to them.
        $ids = [];
        $xpath = new \DOMXPath($doc);
        foreach ($xpath->query('//*[@id]') as $el) {
            $old = (string)$el->getAttribute('id');
            if ($el === $root || !preg_match('/^[A-Za-z_][A-Za-z0-9_.:-]*$/', $old)) {
                $el->removeAttribute('id');
                continue;
            }
            $ids[$old] = $scope . '-' . $old;
            $el->setAttribute('id', $ids[$old]);
        }
        foreach ($xpath->query('//*') as $el) {
            foreach (iterator_to_array($el->attributes) as $attr) {
                $name = $attr->nodeName;
                $value = (string)$attr->nodeValue;
                if ($name === 'href' || $name === 'xlink:href') {
                    $target = substr($value, 1);
                    if (!isset($ids[$target])) {
                        $el->removeAttributeNode($attr);
                        continue;
                    }
                    $el->removeAttributeNode($attr);
                    $el->setAttribute('href', '#' . $ids[$target]);
                } else if (in_array($name, self::IDLISTS, true)) {
                    $list = array_filter(array_map(fn($id) => $ids[$id] ?? null, preg_split('/\s+/', trim($value))));
                    $el->setAttribute($name, implode(' ', $list));
                } else if ($name === 'begin' || $name === 'end') {
                    $el->setAttribute($name, preg_replace_callback(
                        '/(?<![\w.-])([A-Za-z_][\w-]*)\.(begin|end|repeat)/',
                        fn($m) => isset($ids[$m[1]]) ? $ids[$m[1]] . '.' . $m[2] : $m[0],
                        $value
                    ));
                } else if (str_contains($value, 'url(')) {
                    $el->setAttribute($name, self::scope_urls($value, $ids));
                }
            }
        }

        // Scope the style sheet.
        $keyframes = [];
        foreach ($xpath->query('//*[local-name()="style"]') as $style) {
            if (preg_match_all('/@(?:-webkit-)?keyframes\s+([A-Za-z_][\w-]*)/', $style->textContent, $m)) {
                foreach ($m[1] as $name) {
                    $keyframes[$name] = $scope . '-' . $name;
                }
            }
        }
        foreach ($xpath->query('//*[local-name()="style"]') as $style) {
            $css = self::clean_css($style->textContent);
            $css = self::scope_urls($css, $ids);
            $css = self::rename_keyframes($css, $keyframes);
            $css = self::scope_css($css, $scope);
            while ($style->firstChild) {
                $style->removeChild($style->firstChild);
            }
            $style->appendChild($doc->createTextNode($css));
        }
        foreach ($xpath->query('//*[@style]') as $el) {
            $inline = self::rename_keyframes(
                self::scope_urls(self::clean_css((string)$el->getAttribute('style')), $ids),
                $keyframes
            );
            $el->setAttribute('style', $inline);
        }

        self::limit_complexity($xpath);

        // The svg-2 try-it definition is rebuilt from the fields the player reads, or dropped.
        if ($root->hasAttribute('data-vl-try')) {
            $try = self::clean_try((string)$root->getAttribute('data-vl-try'));
            if ($try === null) {
                $root->removeAttribute('data-vl-try');
            } else {
                $root->setAttribute('data-vl-try', $try);
            }
        }

        $root->setAttribute('id', $scope);
        $classes = preg_split('/\s+/', trim((string)$root->getAttribute('class')));
        if (!preg_grep('/^stage-/', $classes)) {
            $classes[] = 'stage-all';
        }
        $root->setAttribute('class', trim(implode(' ', $classes)));
        $root->removeAttribute('width');
        $root->removeAttribute('height');
        if (!$root->hasAttribute('role')) {
            $root->setAttribute('role', 'img');
        }
        $out = $doc->saveXML($root);
        return $out !== false && strlen($out) <= self::MAX_BYTES ? $out : null;
    }

    /** @var int At most this many people in one scene (more always looks crowded and confusing). */
    public const MAX_PEOPLE = 2;
    /** @var int At most this many poses a person takes in one stage (one simple action per stage, plus a return). */
    public const MAX_POSES = 2;
    /** @var int At most this many sound effects in one stage. */
    public const MAX_SFX = 4;
    /** @var string[] Measured motions the player knows (mod_visuallearning/svgmeasured). */
    public const MOTIONS = ['golf-swing', 'golf-strike', 'golf-chip', 'golf-putt', 'golf-address'];
    /** @var string[] Sound effects the player makes (mod_visuallearning/sounds). */
    public const SFX = ['strike', 'chip', 'putt', 'land', 'roll', 'cup', 'cheer', 'pop', 'swoosh', 'chime', 'clack', 'sparkle'];

    /**
     * Keeps a scene simple enough to look right (1.13.0): two people at most, one simple action per stage, only
     * measured motions, and a few known sounds. Anything beyond the limits is removed, never guessed at.
     *
     * @param \DOMXPath $xpath
     */
    protected static function limit_complexity(\DOMXPath $xpath): void {
        $people = 0;
        foreach (iterator_to_array($xpath->query('//*[@data-vl-actor]')) as $el) {
            if (++$people > self::MAX_PEOPLE) {
                $el->parentNode->removeChild($el);
                continue;
            }
            for ($n = 0; $n <= 3; $n++) {
                $pose = 'data-vl-pose-' . $n;
                if ($el->hasAttribute($pose)) {
                    $list = preg_split('/\s+/', trim((string)$el->getAttribute($pose)));
                    $el->setAttribute($pose, implode(' ', array_slice($list, 0, self::MAX_POSES)));
                }
                $motion = 'data-vl-motion-' . $n;
                if ($el->hasAttribute($motion) && !in_array(trim((string)$el->getAttribute($motion)), self::MOTIONS, true)) {
                    $el->removeAttribute($motion);
                }
            }
        }
        foreach (iterator_to_array($xpath->query('//*[@data-vl-sfx-1 or @data-vl-sfx-2 or @data-vl-sfx-3]')) as $el) {
            for ($n = 1; $n <= 3; $n++) {
                $attr = 'data-vl-sfx-' . $n;
                if (!$el->hasAttribute($attr)) {
                    continue;
                }
                $keep = [];
                foreach (preg_split('/\s+/', trim((string)$el->getAttribute($attr))) as $word) {
                    if (preg_match('/^([a-z]+)@(\d{1,2}(?:\.\d{1,3})?)(s?)$/', $word, $m) && in_array($m[1], self::SFX, true)) {
                        $keep[] = $word;
                    }
                }
                $keep = array_slice($keep, 0, self::MAX_SFX);
                if ($keep) {
                    $el->setAttribute($attr, implode(' ', $keep));
                } else {
                    $el->removeAttribute($attr);
                }
            }
        }
    }

    /** @var int At most this many shapes to find, or steps to order, in one try-it step. */
    public const MAX_TRY_ITEMS = 5;

    /**
     * The try-it definition, rebuilt with only the fields and sizes the player uses.
     *
     * One of four kinds (1.14.0; "steps" 1.15.0; "order" retired in 1.14.1 but still cleaned):
     * - {"controls": [{id, type: slider|switch, label, min, max, step, value, unit, off, on}] (1 or 2), "rules"};
     * - {"find": {"prompt", "done", "targets": [{id, label, say}] (1-5)}, "rules"}: shapes tagged data-vl-find="id";
     * - {"order": {"prompt", "done", "wrong", "items": [{id, label, card?}] (3-5, in the right order; card 1-3)}, "rules"}.
     * - {"steps": {"prompt", "done", "items": [{id, label, card?, say, early}] (2-5, in the right order)}, "rules"}: shapes
     *   tagged data-vl-step="id"; the learner's values are "steps" (done), "early" (a step tapped too soon) and each id.
     * Rules: [{"when": {id: [lo|null, hi|null]}, "say", "mood", "tone": ok|warn|bad}] (at most 8); a find step's rules
     * may use "found" and each target id, an order step's "order", and a steps step's "steps", "early" and each id.
     *
     * @param string $json
     * @return string|null JSON, or null when nothing usable is left
     */
    public static function clean_try(string $json): ?string {
        $raw = json_decode(html_entity_decode($json, ENT_QUOTES | ENT_HTML5), true);
        if (!is_array($raw)) {
            return null;
        }
        $text = fn($v, int $max) => is_string($v) ? \core_text::substr(trim(strip_tags($v)), 0, $max) : '';
        $idok = fn($v) => preg_match('/^[a-z][a-z0-9]{0,15}$/i', (string)$v) === 1;
        $out = [];
        $ids = [];
        if (is_array($raw['controls'] ?? null)) {
            $controls = [];
            foreach ($raw['controls'] as $c) {
                if (count($controls) === 2) {
                    break;
                }
                if (!is_array($c) || !$idok($c['id'] ?? '')) {
                    continue;
                }
                if (($c['type'] ?? '') === 'switch') {
                    $controls[] = ['id' => (string)$c['id'], 'type' => 'switch', 'label' => $text($c['label'] ?? '', 40),
                        'min' => 0, 'max' => 1, 'step' => 1, 'value' => (int)(($c['value'] ?? 0) == 1),
                        'off' => $text($c['off'] ?? '', 16), 'on' => $text($c['on'] ?? '', 16)];
                    continue;
                }
                if (!is_numeric($c['min'] ?? null) || !is_numeric($c['max'] ?? null) || $c['max'] <= $c['min']) {
                    continue;
                }
                $min = (float)$c['min'];
                $max = (float)$c['max'];
                $step = is_numeric($c['step'] ?? null) && $c['step'] > 0 ? (float)$c['step'] : ($max - $min) / 100;
                $value = is_numeric($c['value'] ?? null) ? max($min, min($max, (float)$c['value'])) : $min;
                $controls[] = ['id' => (string)$c['id'], 'type' => 'slider', 'label' => $text($c['label'] ?? '', 40),
                    'min' => $min, 'max' => $max, 'step' => $step, 'value' => $value, 'unit' => $text($c['unit'] ?? '', 8)];
            }
            if (!$controls) {
                return null;
            }
            $out['controls'] = $controls;
            $ids = array_column($controls, 'id');
        } else if (is_array($raw['find'] ?? null) && is_array($raw['find']['targets'] ?? null)) {
            $targets = [];
            foreach ($raw['find']['targets'] as $t) {
                if (count($targets) === self::MAX_TRY_ITEMS) {
                    break;
                }
                if (is_array($t) && $idok($t['id'] ?? '') && !isset($targets[(string)$t['id']])) {
                    $targets[(string)$t['id']] = ['id' => (string)$t['id'], 'label' => $text($t['label'] ?? '', 40),
                        'say' => $text($t['say'] ?? '', 160)];
                }
            }
            if (!$targets) {
                return null;
            }
            $out['find'] = ['prompt' => $text($raw['find']['prompt'] ?? '', 80), 'done' => $text($raw['find']['done'] ?? '', 160),
                'targets' => array_values($targets)];
            $ids = array_merge(['found'], array_keys($targets));
        } else if (is_array($raw['order'] ?? null) && is_array($raw['order']['items'] ?? null)) {
            $items = [];
            foreach ($raw['order']['items'] as $t) {
                if (count($items) === self::MAX_TRY_ITEMS) {
                    break;
                }
                if (is_array($t) && $idok($t['id'] ?? '') && !isset($items[(string)$t['id']])) {
                    $item = ['id' => (string)$t['id'], 'label' => $text($t['label'] ?? '', 40)];
                    // Optional: the card (1-3) the step is taught on.
                    $card = $t['card'] ?? null;
                    if (is_int($card) && $card >= 1 && $card <= 3) {
                        $item['card'] = $card;
                    }
                    $items[(string)$t['id']] = $item;
                }
            }
            if (count($items) < 3) {
                return null;
            }
            $out['order'] = ['prompt' => $text($raw['order']['prompt'] ?? '', 80),
                'done' => $text($raw['order']['done'] ?? '', 160), 'wrong' => $text($raw['order']['wrong'] ?? '', 160),
                'items' => array_values($items)];
            $ids = ['order'];
        } else if (is_array($raw['steps'] ?? null) && is_array($raw['steps']['items'] ?? null)) {
            $items = [];
            foreach ($raw['steps']['items'] as $t) {
                if (count($items) === self::MAX_TRY_ITEMS) {
                    break;
                }
                $id = (string)($t['id'] ?? '');
                if (!is_array($t) || !$idok($id) || isset($items[$id]) || in_array($id, ['steps', 'early'], true)) {
                    continue;
                }
                $item = ['id' => $id, 'label' => $text($t['label'] ?? '', 40), 'say' => $text($t['say'] ?? '', 160),
                    'early' => $text($t['early'] ?? '', 160)];
                $card = $t['card'] ?? null;
                if (is_int($card) && $card >= 1 && $card <= 3) {
                    $item['card'] = $card;
                }
                $items[$id] = $item;
            }
            if (count($items) < 2) {
                return null;
            }
            $out['steps'] = ['prompt' => $text($raw['steps']['prompt'] ?? '', 80),
                'done' => $text($raw['steps']['done'] ?? '', 160), 'items' => array_values($items)];
            $ids = array_merge(['steps', 'early'], array_keys($items));
        } else {
            return null;
        }
        $rules = [];
        foreach (array_slice(is_array($raw['rules'] ?? null) ? $raw['rules'] : [], 0, 8) as $r) {
            if (!is_array($r) || !is_array($r['when'] ?? null) || !$r['when']) {
                continue;
            }
            $when = [];
            foreach ($r['when'] as $id => $range) {
                if (!in_array((string)$id, $ids, true) || !is_array($range) || count($range) !== 2) {
                    continue 2;
                }
                $range = array_values($range);
                foreach ($range as $end) {
                    if ($end !== null && !is_numeric($end)) {
                        continue 3;
                    }
                }
                $when[(string)$id] = [$range[0] === null ? null : (float)$range[0], $range[1] === null ? null : (float)$range[1]];
            }
            $tone = in_array($r['tone'] ?? '', ['ok', 'warn', 'bad'], true) ? $r['tone'] : 'ok';
            $rules[] = ['when' => $when, 'say' => $text($r['say'] ?? '', 160),
                'mood' => preg_match('/^[a-z]{1,16}$/', (string)($r['mood'] ?? '')) ? (string)$r['mood'] : '', 'tone' => $tone];
        }
        $out['rules'] = $rules;
        return json_encode($out, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    /**
     * The try-it definition of a stored scene, decoded, or null when it has none.
     *
     * @param string $svg a cleaned scene
     * @return array|null
     */
    public static function try_of(string $svg): ?array {
        $root = self::root_of($svg);
        if ($root === null || !$root->hasAttribute('data-vl-try')) {
            return null;
        }
        $clean = self::clean_try((string)$root->getAttribute('data-vl-try'));
        return $clean === null ? null : json_decode($clean, true);
    }

    /**
     * The root element of a stored scene, or null when it is not an SVG.
     *
     * @param string $svg
     * @return \DOMElement|null
     */
    protected static function root_of(string $svg): ?\DOMElement {
        $doc = new \DOMDocument();
        $old = libxml_use_internal_errors(true);
        $ok = $doc->loadXML($svg, LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($old);
        return $ok && $doc->documentElement && $doc->documentElement->localName === 'svg' ? $doc->documentElement : null;
    }

    /**
     * A stored scene without its try-it step (a teacher took it off the page). Everything else is kept exactly.
     *
     * @param string $svg a cleaned scene
     * @return string|null the scene, or null when it is not a usable SVG
     */
    public static function without_try(string $svg): ?string {
        $root = self::root_of($svg);
        if ($root === null) {
            return null;
        }
        $root->removeAttribute('data-vl-try');
        $out = $root->ownerDocument->saveXML($root);
        return $out === false ? null : $out;
    }

    /**
     * Removes what is not allowed below (and on) one element.
     *
     * @param \DOMElement $el
     */
    protected static function clean_node(\DOMElement $el): void {
        foreach (iterator_to_array($el->attributes) as $attr) {
            if (!self::attribute_allowed($el, $attr)) {
                $el->removeAttributeNode($attr);
            }
        }
        foreach (iterator_to_array($el->childNodes) as $child) {
            if ($child instanceof \DOMElement) {
                $keep = $child->namespaceURI === self::NS && in_array($child->localName, self::ELEMENTS, true);
                if ($keep && in_array($child->localName, self::ANIMATIONS, true)) {
                    $target = strtolower(trim((string)$child->getAttribute('attributeName')));
                    $keep = !in_array($target, ['href', 'xlink:href', 'style', 'class', 'id'], true)
                        && !str_starts_with($target, 'on');
                }
                if ($keep) {
                    self::clean_node($child);
                } else {
                    $el->removeChild($child);
                }
            } else if ($child instanceof \DOMText || $child instanceof \DOMCdataSection) {
                if ($child instanceof \DOMCdataSection) {
                    $el->replaceChild($el->ownerDocument->createTextNode($child->data), $child);
                }
            } else {
                // Comments, processing instructions and the rest.
                $el->removeChild($child);
            }
        }
    }

    /**
     * Whether an attribute may stay.
     *
     * @param \DOMElement $el
     * @param \DOMAttr $attr
     * @return bool
     */
    protected static function attribute_allowed(\DOMElement $el, \DOMAttr $attr): bool {
        $name = $attr->nodeName;
        $local = strtolower($attr->localName);
        $value = (string)$attr->nodeValue;
        if ($attr->namespaceURI !== null && $attr->namespaceURI !== self::XLINK) {
            return $name === 'xml:space';
        }
        if ($attr->namespaceURI === self::XLINK && $local !== 'href') {
            return false;
        }
        if (str_starts_with($local, 'on')) {
            return false;
        }
        if (!preg_match('/^[a-zA-Z][a-zA-Z0-9:_-]*$/', $name)) {
            return false;
        }
        $flat = strtolower(preg_replace('/[\s\x00-\x1f]+/', '', html_entity_decode($value, ENT_QUOTES | ENT_HTML5)));
        foreach (['javascript:', 'vbscript:', 'data:', 'expression(', '<script'] as $bad) {
            if (str_contains($flat, $bad)) {
                return false;
            }
        }
        if ($local === 'href') {
            return preg_match('/^#[A-Za-z_][A-Za-z0-9_.:-]*$/', trim($value)) === 1;
        }
        if (str_contains($flat, 'url(') && preg_match('/url\(\s*[\'"]?(?!#)/i', $value)) {
            return false;
        }
        return strlen($value) <= 20000;
    }

    /**
     * Removes anything from CSS that could load or run something.
     *
     * @param string $css
     * @return string
     */
    public static function clean_css(string $css): string {
        $css = preg_replace('~/\*.*?\*/~s', '', $css);
        $css = str_replace('<', '', $css);
        // At-rules other than keyframes and media are dropped with their block or statement.
        $css = preg_replace('/@(?!(?:-webkit-)?keyframes\b|media\b)[a-z-]+[^;{]*(;|\{[^{}]*(\{[^{}]*\}[^{}]*)*\})/i', '', $css);
        // Any url() that does not point inside the SVG, and old IE script hooks.
        $css = preg_replace('/url\(\s*[\'"]?(?!#)[^)]*\)/i', 'none', $css);
        $css = preg_replace('/(expression|javascript|vbscript|behavior|-moz-binding)\s*[:(]/i', 'x-blocked(', $css);
        return trim($css);
    }

    /**
     * Points url(#id) references at the scoped ids (others become none).
     *
     * @param string $text
     * @param array $ids old id => new id
     * @return string
     */
    protected static function scope_urls(string $text, array $ids): string {
        return preg_replace_callback('/url\(\s*[\'"]?#([^\'")\s]+)[\'"]?\s*\)/', fn($m) => isset($ids[$m[1]])
            ? 'url(#' . $ids[$m[1]] . ')' : 'none', $text);
    }

    /**
     * Renames keyframes and their uses.
     *
     * @param string $css
     * @param array $names old => new
     * @return string
     */
    protected static function rename_keyframes(string $css, array $names): string {
        if (!$names) {
            return $css;
        }
        $css = preg_replace_callback(
            '/@((?:-webkit-)?keyframes)\s+([A-Za-z_][\w-]*)/',
            fn($m) => '@' . $m[1] . ' ' . ($names[$m[2]] ?? $m[2]),
            $css
        );
        return preg_replace_callback('/(animation(?:-name)?\s*:)([^;}]*)/i', function ($m) use ($names) {
            return $m[1] . preg_replace_callback(
                '/(?<![\w-])([A-Za-z_][\w-]*)(?![\w-])/',
                fn($w) => $names[$w[1]] ?? $w[1],
                $m[2]
            );
        }, $css);
    }

    /**
     * Limits every rule of a style sheet to the SVG with this id. Selectors that start with a stage class
     * (".stage-1 .x") are about the root itself and become "#scope.stage-1 .x".
     *
     * @param string $css
     * @param string $scope
     * @return string
     */
    public static function scope_css(string $css, string $scope): string {
        $out = '';
        $len = strlen($css);
        $i = 0;
        while ($i < $len) {
            $open = strpos($css, '{', $i);
            if ($open === false) {
                break;
            }
            $prelude = trim(substr($css, $i, $open - $i));
            // The matching closing brace.
            $depth = 0;
            for ($j = $open; $j < $len; $j++) {
                if ($css[$j] === '{') {
                    $depth++;
                } else if ($css[$j] === '}') {
                    $depth--;
                    if ($depth === 0) {
                        break;
                    }
                }
            }
            $body = substr($css, $open + 1, max(0, $j - $open - 1));
            $i = $j + 1;
            if ($prelude === '') {
                continue;
            }
            if (preg_match('/^@(-webkit-)?keyframes\b/i', $prelude)) {
                $out .= $prelude . '{' . $body . "}\n";
            } else if (preg_match('/^@media\b/i', $prelude)) {
                $out .= $prelude . '{' . self::scope_css($body, $scope) . "}\n";
            } else if ($prelude[0] !== '@') {
                $selectors = [];
                foreach (explode(',', $prelude) as $sel) {
                    $sel = trim($sel);
                    if ($sel === '') {
                        continue;
                    }
                    if (preg_match('/^(svg|:root)\b/i', $sel)) {
                        $sel = preg_replace('/^(svg|:root)/i', '#' . $scope, $sel);
                    } else if (preg_match('/^\.stage-[\w-]+/', $sel)) {
                        $sel = '#' . $scope . $sel;
                    } else {
                        $sel = '#' . $scope . ' ' . $sel;
                    }
                    $selectors[] = $sel;
                }
                if ($selectors) {
                    $out .= implode(',', $selectors) . '{' . $body . "}\n";
                }
            }
        }
        return trim($out);
    }
}
