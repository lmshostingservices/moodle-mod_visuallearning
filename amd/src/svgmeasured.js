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
 * Measured people for svg-3 scenes (1.13.0): figures whose motion was measured from reference images, not guessed.
 *
 * A motion is a set of keyframes of 19 body points (from a pose model run over 5-10 reference images, median taken),
 * in units of the person's height, with depth. The figure is drawn from those points in the flat house style, so the
 * hips, chest and head really turn. Motions play at REAL speed: a stage's progress is turned into seconds with the
 * stage's length, so a swing takes the same time however long the narration is.
 *
 * Complexity tiers keep scenes believable: tier 1 is objects only, tier 2 simple person actions (stand, a compact
 * strike, a chip, a putt), tier 3 complex full-body motion (a full golf swing). Tier 3 is swapped for its tier 2
 * fallback unless the site allows complex motion.
 *
 * <g data-vl-actor="golfer" data-vl-motion-1="golf-strike" data-vl-motion-at-1="0.3" data-vl-pos-1="120 470"/>
 *
 * @module     mod_visuallearning/svgmeasured
 * @copyright  2026 LMS Hosting Services
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

const clamp = (x, a = 0, b = 1) => Math.max(a, Math.min(b, x));
const ease = (x) => (x < 0.5 ? 2 * x * x : 1 - Math.pow(-2 * x + 2, 2) / 2);
const nums = (s) => String(s || '').trim().split(/[\s,]+/).filter((v) => v !== '').map(Number)
    .filter((n) => Number.isFinite(n));
const NS = 'http://www.w3.org/2000/svg';

/** Measured motion library (golf set measured from 8 face-on and 8 down-the-line reference frames). */
export const LIBRARY = {
    joints: [
        'nose', 'lear', 'rear', 'ls', 'rs', 'le', 're', 'lw', 'rw', 'lh', 'rh', 'lk', 'rk', 'la', 'ra', 'lhe', 'rhe',
        'lt', 'rt',
    ],
    ball: [-0.043, 0.093],
    motions: {
        'golf-swing': {
        contact: 0.6,
            tier: 3,
            fallback: 'golf-strike',
            secs: 1.7,
            interp: 'spline',
            lag: 4,
            prop: 'club',
            plant: {
                lead: [0.86, 0.96, 0.6],
                trail: [0.56, 0.66, 1],
            },
            keys: [
                {
                    t: 0,
                    j: [
                        [-0.177, -1.027, -0.44], [-0.146, -1.074, -0.326], [-0.24, -1.067, -0.342],
                        [-0.064, -0.965, -0.22], [-0.316, -0.921, -0.275], [-0.075, -0.744, -0.191],
                        [-0.258, -0.708, -0.243], [-0.111, -0.567, -0.235], [-0.184, -0.524, -0.274],
                        [-0.122, -0.601, 0.01], [-0.265, -0.596, -0.009], [-0.06, -0.327, -0.09],
                        [-0.35, -0.321, -0.077], [0.0, 0.0, -0.024], [-0.425, -0.053, -0.004],
                        [0.001, 0.034, -0.027], [-0.418, -0.016, -0.005], [-0.057, 0.087, -0.151],
                        [-0.466, 0.055, -0.133],
                    ],
                    a: 86.1,
                    l: 0.664,
                },
                {
                    t: 0.16,
                    j: [
                        [-0.218, -1.035, -0.377], [-0.184, -1.055, -0.264], [-0.259, -1.062, -0.279],
                        [-0.125, -0.927, -0.184], [-0.346, -0.955, -0.182], [-0.172, -0.793, -0.128],
                        [-0.414, -0.771, -0.085], [-0.297, -0.66, -0.133], [-0.495, -0.602, -0.092],
                        [-0.141, -0.577, 0.012], [-0.292, -0.571, -0.01], [-0.061, -0.299, -0.058],
                        [-0.37, -0.3, -0.051], [0.0, 0.0, -0.006], [-0.44, 0.009, 0.019], [-0.018, 0.056, -0.009],
                        [-0.423, 0.058, 0.019], [0.105, 0.032, -0.11], [-0.527, 0.062, -0.097],
                    ],
                    a: 256.1,
                    l: 0.748,
                },
                {
                    t: 0.27,
                    j: [
                        [-0.272, -1.043, -0.103], [-0.204, -1.052, -0.014], [-0.29, -1.079, 0.001],
                        [-0.161, -0.942, -0.043], [-0.355, -0.964, 0.075], [-0.278, -0.87, -0.138],
                        [-0.483, -0.887, 0.038], [-0.41, -0.893, -0.202], [-0.626, -0.893, -0.143],
                        [-0.167, -0.581, -0.013], [-0.31, -0.587, 0.014], [-0.078, -0.296, -0.114],
                        [-0.379, -0.325, -0.087], [0.0, 0.0, -0.146], [-0.447, -0.017, -0.099],
                        [-0.018, 0.059, -0.156], [-0.436, 0.041, -0.106], [0.024, 0.068, -0.255],
                        [-0.553, 0.019, -0.205],
                    ],
                    a: 255.1,
                    l: 0.333,
                },
                {
                    t: 0.4,
                    j: [
                        [-0.265, -0.968, -0.123], [-0.213, -1.006, -0.041], [-0.29, -1.006, -0.01],
                        [-0.143, -0.939, -0.039], [-0.325, -0.941, 0.034], [-0.33, -0.997, -0.112],
                        [-0.366, -1.032, -0.02], [-0.354, -1.119, -0.08], [-0.374, -1.13, -0.073],
                        [-0.13, -0.568, -0.011], [-0.267, -0.56, 0.012], [-0.052, -0.289, -0.081],
                        [-0.361, -0.305, -0.098], [0.0, 0.0, -0.058], [-0.417, 0.005, -0.076],
                        [-0.016, 0.045, -0.063], [-0.397, 0.05, -0.082], [0.065, 0.069, -0.172],
                        [-0.453, 0.084, -0.197],
                    ],
                    a: 360.6,
                    l: 0.77,
                },
                {
                    t: 0.52,
                    j: [
                        [-0.256, -0.945, -0.213], [-0.186, -0.979, -0.207], [-0.259, -0.977, -0.11],
                        [-0.08, -0.878, -0.209], [-0.271, -0.871, -0.028], [-0.266, -0.774, -0.283],
                        [-0.344, -0.725, 0.007], [-0.465, -0.79, -0.316], [-0.489, -0.769, -0.102],
                        [-0.069, -0.525, -0.009], [-0.223, -0.53, 0.01], [0.028, -0.274, -0.177],
                        [-0.31, -0.282, -0.111], [0.0, 0.0, -0.094], [-0.421, -0.035, -0.058],
                        [-0.014, 0.035, -0.094], [-0.423, -0.015, -0.056], [0.012, 0.093, -0.208],
                        [-0.449, 0.085, -0.163],
                    ],
                    a: 305.5,
                    l: 0.613,
                },
                {
                    t: 0.6,
                    j: [
                        [-0.257, -0.946, -0.179], [-0.218, -1.014, -0.119], [-0.282, -0.988, -0.089],
                        [-0.097, -0.983, -0.069], [-0.304, -0.902, -0.045], [-0.036, -0.778, -0.075],
                        [-0.213, -0.713, -0.018], [-0.034, -0.597, -0.138], [-0.074, -0.559, -0.062],
                        [-0.079, -0.588, -0.015], [-0.203, -0.59, 0.016], [-0.012, -0.3, -0.068],
                        [-0.291, -0.305, -0.012], [0.0, 0.0, -0.023], [-0.361, -0.02, 0.058],
                        [-0.033, 0.038, -0.025], [-0.3, 0.007, 0.061], [0.041, 0.08, -0.124],
                        [-0.363, 0.057, -0.044],
                    ],
                    a: 88.9,
                    l: 0.718,
                },
                {
                    t: 0.67,
                    j: [
                        [-0.249, -0.957, -0.178], [-0.225, -1.014, -0.1], [-0.294, -0.971, -0.089],
                        [-0.122, -1.0, -0.05], [-0.297, -0.893, -0.055], [-0.004, -0.846, -0.131],
                        [-0.166, -0.768, -0.084], [0.11, -0.707, -0.279], [0.085, -0.707, -0.131],
                        [-0.056, -0.575, -0.001], [-0.178, -0.563, 0.002], [-0.054, -0.278, -0.028],
                        [-0.28, -0.29, -0.053], [0.0, 0.0, 0.018], [-0.386, 0.003, 0.007], [-0.006, 0.015, 0.015],
                        [-0.332, 0.055, 0.008], [0.0, 0.092, -0.106], [-0.35, 0.078, -0.122],
                    ],
                    a: 12.3,
                    l: 0.7,
                },
                {
                    t: 0.77,
                    j: [
                        [-0.143, -1.061, -0.11], [-0.134, -1.096, -0.048], [-0.179, -1.073, -0.052],
                        [-0.075, -1.029, -0.018], [-0.22, -0.968, -0.036], [-0.095, -0.962, -0.083],
                        [-0.24, -0.887, -0.084], [-0.071, -0.937, -0.162], [-0.092, -0.932, -0.142],
                        [-0.043, -0.605, 0.033], [-0.113, -0.597, -0.032], [-0.049, -0.295, 0.019],
                        [-0.186, -0.297, -0.06], [0.0, 0.0, 0.052], [-0.364, -0.023, -0.014], [-0.015, 0.035, 0.048],
                        [-0.357, 0.02, -0.014], [0.056, 0.076, -0.036], [-0.332, 0.062, -0.109],
                    ],
                    a: -80,
                    l: 0.62,
                },
                {
                    t: 0.9,
                    j: [
                        [-0.038, -1.166, -0.041], [-0.044, -1.177, 0.004], [-0.064, -1.175, -0.016],
                        [-0.029, -1.059, 0.015], [-0.142, -1.043, -0.016], [-0.186, -1.079, -0.035],
                        [-0.315, -1.006, -0.084], [-0.252, -1.167, -0.046], [-0.268, -1.158, -0.153],
                        [-0.029, -0.634, 0.067], [-0.048, -0.631, -0.066], [-0.043, -0.312, 0.067],
                        [-0.093, -0.304, -0.067], [0.0, 0.0, 0.086], [-0.342, -0.05, -0.036], [-0.024, 0.056, 0.08],
                        [-0.382, -0.015, -0.036], [0.112, 0.06, 0.035], [-0.313, 0.046, -0.096],
                    ],
                    a: 13.2,
                    l: 0.7,
                },
            ],
        },
        'golf-strike': {
        contact: 0.72,
            tier: 2,
            secs: 1.2,
            interp: 'ease',
            prop: 'club',
            plant: {
                lead: [1, 1, 0],
                trail: [0.75, 0.95, 0.62],
            },
            keys: [
                {
                    t: 0,
                    j: [
                        [-0.177, -1.027, -0.44], [-0.146, -1.074, -0.326], [-0.24, -1.067, -0.342],
                        [-0.064, -0.965, -0.22], [-0.316, -0.921, -0.275], [-0.075, -0.744, -0.191],
                        [-0.258, -0.708, -0.243], [-0.111, -0.567, -0.235], [-0.184, -0.524, -0.274],
                        [-0.122, -0.601, 0.01], [-0.265, -0.596, -0.009], [-0.06, -0.327, -0.09],
                        [-0.35, -0.321, -0.077], [0.0, 0.0, -0.024], [-0.425, -0.053, -0.004],
                        [0.001, 0.034, -0.027], [-0.418, -0.016, -0.005], [-0.057, 0.087, -0.151],
                        [-0.466, 0.055, -0.133],
                    ],
                    a: 86.1,
                    l: 0.664,
                },
                {
                    t: 0.5,
                    j: [
                        [-0.202, -1.032, -0.401], [-0.17, -1.062, -0.288], [-0.252, -1.064, -0.303],
                        [-0.102, -0.941, -0.198], [-0.335, -0.942, -0.217], [-0.135, -0.774, -0.152],
                        [-0.355, -0.747, -0.145], [-0.226, -0.625, -0.172], [-0.377, -0.572, -0.161],
                        [-0.134, -0.586, 0.011], [-0.282, -0.581, -0.01], [-0.061, -0.31, -0.07],
                        [-0.362, -0.308, -0.061], [0.0, 0.0, -0.013], [-0.434, -0.015, 0.01],
                        [-0.011, 0.048, -0.016], [-0.421, 0.03, 0.01], [0.043, 0.053, -0.126],
                        [-0.504, 0.059, -0.111],
                    ],
                    a: 191.5,
                    l: 0.716,
                },
                {
                    t: 0.72,
                    j: [
                        [-0.257, -0.946, -0.179], [-0.218, -1.014, -0.119], [-0.282, -0.988, -0.089],
                        [-0.097, -0.983, -0.069], [-0.304, -0.902, -0.045], [-0.036, -0.778, -0.075],
                        [-0.213, -0.713, -0.018], [-0.034, -0.597, -0.138], [-0.074, -0.559, -0.062],
                        [-0.079, -0.588, -0.015], [-0.203, -0.59, 0.016], [-0.012, -0.3, -0.068],
                        [-0.291, -0.305, -0.012], [0.0, 0.0, -0.023], [-0.361, -0.02, 0.058],
                        [-0.033, 0.038, -0.025], [-0.3, 0.007, 0.061], [0.041, 0.08, -0.124],
                        [-0.363, 0.057, -0.044],
                    ],
                    a: 88.9,
                    l: 0.718,
                },
                {
                    t: 1,
                    j: [
                        [-0.251, -0.954, -0.178], [-0.223, -1.014, -0.105], [-0.291, -0.975, -0.089],
                        [-0.116, -0.996, -0.055], [-0.299, -0.895, -0.052], [-0.012, -0.829, -0.117],
                        [-0.178, -0.754, -0.067], [0.073, -0.679, -0.243], [0.044, -0.669, -0.113],
                        [-0.062, -0.578, -0.005], [-0.184, -0.57, 0.006], [-0.043, -0.284, -0.038],
                        [-0.283, -0.294, -0.043], [0.0, 0.0, 0.008], [-0.38, -0.003, 0.02], [-0.013, 0.021, 0.005],
                        [-0.324, 0.043, 0.022], [0.01, 0.089, -0.111], [-0.353, 0.073, -0.102],
                    ],
                    a: 31.9,
                    l: 0.705,
                },
            ],
        },
        'golf-chip': {
        contact: 0.75,
            tier: 2,
            secs: 1.1,
            interp: 'ease',
            prop: 'club',
            plant: {
                lead: [1, 1, 0],
                trail: [0.75, 0.95, 0.22],
            },
            keys: [
                {
                    t: 0,
                    j: [
                        [-0.177, -1.027, -0.44], [-0.146, -1.074, -0.326], [-0.24, -1.067, -0.342],
                        [-0.064, -0.965, -0.22], [-0.316, -0.921, -0.275], [-0.075, -0.744, -0.191],
                        [-0.258, -0.708, -0.243], [-0.111, -0.567, -0.235], [-0.184, -0.524, -0.274],
                        [-0.122, -0.601, 0.01], [-0.265, -0.596, -0.009], [-0.06, -0.327, -0.09],
                        [-0.35, -0.321, -0.077], [0.0, 0.0, -0.024], [-0.425, -0.053, -0.004], [0.001, 0.034, -0.027],
                        [-0.418, -0.016, -0.005], [-0.057, 0.087, -0.151], [-0.466, 0.055, -0.133],
                    ],
                    a: 86.1,
                    l: 0.664,
                },
                {
                    t: 0.5,
                    j: [
                        [-0.186, -1.029, -0.426], [-0.154, -1.07, -0.312], [-0.244, -1.066, -0.328],
                        [-0.077, -0.957, -0.212], [-0.323, -0.928, -0.255], [-0.096, -0.755, -0.177],
                        [-0.292, -0.722, -0.208], [-0.152, -0.587, -0.213], [-0.252, -0.541, -0.234],
                        [-0.126, -0.596, 0.01], [-0.271, -0.591, -0.009], [-0.06, -0.321, -0.083],
                        [-0.354, -0.316, -0.071], [0.0, 0.0, -0.02], [-0.428, -0.039, 0.001], [-0.003, 0.039, -0.023],
                        [-0.419, 0.0, 0.0], [-0.021, 0.075, -0.142], [-0.479, 0.057, -0.125],
                    ],
                    a: 123.5,
                    l: 0.682,
                },
                {
                    t: 0.75,
                    j: [
                        [-0.257, -0.946, -0.179], [-0.218, -1.014, -0.119], [-0.282, -0.988, -0.089],
                        [-0.097, -0.983, -0.069], [-0.304, -0.902, -0.045], [-0.036, -0.778, -0.075],
                        [-0.213, -0.713, -0.018], [-0.034, -0.597, -0.138], [-0.074, -0.559, -0.062],
                        [-0.079, -0.588, -0.015], [-0.203, -0.59, 0.016], [-0.012, -0.3, -0.068],
                        [-0.291, -0.305, -0.012], [0.0, 0.0, -0.023], [-0.361, -0.02, 0.058], [-0.033, 0.038, -0.025],
                        [-0.3, 0.007, 0.061], [0.041, 0.08, -0.124], [-0.363, 0.057, -0.044],
                    ],
                    a: 88.9,
                    l: 0.718,
                },
                {
                    t: 1,
                    j: [
                        [-0.255, -0.949, -0.179], [-0.22, -1.014, -0.114], [-0.285, -0.984, -0.089],
                        [-0.104, -0.987, -0.064], [-0.302, -0.9, -0.048], [-0.028, -0.796, -0.09],
                        [-0.201, -0.728, -0.035], [0.004, -0.626, -0.175], [-0.032, -0.598, -0.08],
                        [-0.073, -0.585, -0.011], [-0.196, -0.583, 0.012], [-0.023, -0.294, -0.057],
                        [-0.288, -0.301, -0.023], [0.0, 0.0, -0.012], [-0.368, -0.014, 0.045], [-0.026, 0.032, -0.014],
                        [-0.308, 0.02, 0.047], [0.03, 0.083, -0.119], [-0.36, 0.063, -0.065],
                    ],
                    a: 68.7,
                    l: 0.713,
                },
            ],
        },
        'golf-putt': {
        contact: 0.75,
            tier: 2,
            secs: 1.2,
            interp: 'ease',
            prop: 'club',
            plant: {
                lead: [1, 1, 0],
                trail: [0.75, 0.95, 0.035],
            },
            keys: [
                {
                    t: 0,
                    j: [
                        [-0.177, -1.027, -0.44], [-0.146, -1.074, -0.326], [-0.24, -1.067, -0.342],
                        [-0.064, -0.965, -0.22], [-0.316, -0.921, -0.275], [-0.075, -0.744, -0.191],
                        [-0.258, -0.708, -0.243], [-0.111, -0.567, -0.235], [-0.184, -0.524, -0.274],
                        [-0.122, -0.601, 0.01], [-0.265, -0.596, -0.009], [-0.06, -0.327, -0.09],
                        [-0.35, -0.321, -0.077], [0.0, 0.0, -0.024], [-0.425, -0.053, -0.004], [0.001, 0.034, -0.027],
                        [-0.418, -0.016, -0.005], [-0.057, 0.087, -0.151], [-0.466, 0.055, -0.133],
                    ],
                    a: 86.1,
                    l: 0.664,
                },
                {
                    t: 0.5,
                    j: [
                        [-0.178, -1.027, -0.438], [-0.147, -1.073, -0.324], [-0.241, -1.067, -0.34],
                        [-0.066, -0.964, -0.219], [-0.317, -0.922, -0.272], [-0.078, -0.746, -0.189],
                        [-0.263, -0.71, -0.237], [-0.118, -0.57, -0.231], [-0.195, -0.527, -0.268],
                        [-0.123, -0.6, 0.01], [-0.266, -0.595, -0.009], [-0.06, -0.326, -0.089],
                        [-0.351, -0.32, -0.076], [0.0, 0.0, -0.023], [-0.426, -0.051, -0.003], [0.0, 0.035, -0.026],
                        [-0.418, -0.013, -0.004], [-0.051, 0.085, -0.15], [-0.468, 0.055, -0.132],
                    ],
                    a: 92.0,
                    l: 0.667,
                },
                {
                    t: 0.75,
                    j: [
                        [-0.257, -0.946, -0.179], [-0.218, -1.014, -0.119], [-0.282, -0.988, -0.089],
                        [-0.097, -0.983, -0.069], [-0.304, -0.902, -0.045], [-0.036, -0.778, -0.075],
                        [-0.213, -0.713, -0.018], [-0.034, -0.597, -0.138], [-0.074, -0.559, -0.062],
                        [-0.079, -0.588, -0.015], [-0.203, -0.59, 0.016], [-0.012, -0.3, -0.068],
                        [-0.291, -0.305, -0.012], [0.0, 0.0, -0.023], [-0.361, -0.02, 0.058], [-0.033, 0.038, -0.025],
                        [-0.3, 0.007, 0.061], [0.041, 0.08, -0.124], [-0.363, 0.057, -0.044],
                    ],
                    a: 88.9,
                    l: 0.718,
                },
                {
                    t: 1,
                    j: [
                        [-0.257, -0.946, -0.179], [-0.218, -1.014, -0.118], [-0.283, -0.987, -0.089],
                        [-0.098, -0.984, -0.068], [-0.304, -0.902, -0.045], [-0.035, -0.781, -0.077],
                        [-0.211, -0.715, -0.021], [-0.028, -0.602, -0.144], [-0.067, -0.565, -0.065],
                        [-0.078, -0.587, -0.014], [-0.202, -0.589, 0.015], [-0.014, -0.299, -0.066],
                        [-0.291, -0.304, -0.014], [0.0, 0.0, -0.021], [-0.362, -0.019, 0.056], [-0.032, 0.037, -0.023],
                        [-0.301, 0.009, 0.059], [0.039, 0.081, -0.123], [-0.362, 0.058, -0.047],
                    ],
                    a: 85.7,
                    l: 0.717,
                },
            ],
        },
        'golf-address': {
            tier: 2,
            secs: 0.1,
            interp: 'ease',
            prop: 'club',
            plant: {
                lead: [1, 1, 0],
                trail: [1, 1, 0],
            },
            keys: [
                {
                    t: 0,
                    j: [
                        [-0.177, -1.027, -0.44], [-0.146, -1.074, -0.326], [-0.24, -1.067, -0.342],
                        [-0.064, -0.965, -0.22], [-0.316, -0.921, -0.275], [-0.075, -0.744, -0.191],
                        [-0.258, -0.708, -0.243], [-0.111, -0.567, -0.235], [-0.184, -0.524, -0.274],
                        [-0.122, -0.601, 0.01], [-0.265, -0.596, -0.009], [-0.06, -0.327, -0.09],
                        [-0.35, -0.321, -0.077], [0.0, 0.0, -0.024], [-0.425, -0.053, -0.004],
                        [0.001, 0.034, -0.027], [-0.418, -0.016, -0.005], [-0.057, 0.087, -0.151],
                        [-0.466, 0.055, -0.133],
                    ],
                    a: 86.1,
                    l: 0.664,
                },
                {
                    t: 1,
                    j: [
                        [-0.177, -1.027, -0.44], [-0.146, -1.074, -0.326], [-0.24, -1.067, -0.342],
                        [-0.064, -0.965, -0.22], [-0.316, -0.921, -0.275], [-0.075, -0.744, -0.191],
                        [-0.258, -0.708, -0.243], [-0.111, -0.567, -0.235], [-0.184, -0.524, -0.274],
                        [-0.122, -0.601, 0.01], [-0.265, -0.596, -0.009], [-0.06, -0.327, -0.09],
                        [-0.35, -0.321, -0.077], [0.0, 0.0, -0.024], [-0.425, -0.053, -0.004],
                        [0.001, 0.034, -0.027], [-0.418, -0.016, -0.005], [-0.057, 0.087, -0.151],
                        [-0.466, 0.055, -0.133],
                    ],
                    a: 86.1,
                    l: 0.664,
                },
            ],
        },
    },
};

/** The body points, in the order every keyframe lists them. */
const JN = LIBRARY.joints;
/** Seconds into a motion at which it makes contact (impact), for timing the object it hits. */
export const IMPACT = {};
Object.keys(LIBRARY.motions).forEach((name) => {
    const m = LIBRARY.motions[name];
    IMPACT[name] = m.contact ? +(m.contact * m.secs).toFixed(3) : null;
});

/** Looks: clothing colours by role (people drawn from measurements share the svg-3 roles' palette). */
export const LOOKS = {
    golfer: {top: '#1d3b6e', topShade: '#162c52', bottom: '#ced4da', bottomShade: '#b3bac1', shoe: '#ffffff', cap: '#ffffff',
        glove: '#ffffff', skin: ['#d49a72', '#b97f58']},
    person: {top: '#0f6cbf', topShade: '#0c5699', bottom: '#495057', bottomShade: '#343a40', shoe: '#f8f9fa', cap: null,
        glove: null, skin: ['#d49a72', '#b97f58']},
};
const SKINS = [['#f6d7c3', '#e3b9a1'], ['#eec1a0', '#d9a37f'], ['#d9a27a', '#c08560'], ['#b97a52', '#9e633f'],
    ['#8d5636', '#744429'], ['#5e3a24', '#4a2c1a']];

/**
 * The motion actually played: tier 3 motions fall back unless complex motion is allowed.
 *
 * @param {string} name
 * @param {boolean} allowComplex
 * @returns {string|null}
 */
export const resolveMotion = (name, allowComplex) => {
    let n = LIBRARY.motions[name] ? name : null;
    // Follow fallbacks (at most a few steps) while the motion is too complex for this lesson.
    for (let i = 0; i < 4; i++) {
        const m = n ? LIBRARY.motions[n] : null;
        if (!m || m.tier < 3 || allowComplex || !m.fallback) {
            break;
        }
        n = m.fallback;
    }
    return n;
};

const key = (k) => {
    const o = {};
    JN.forEach((n, i) => {
        o[n] = k.j[i];
    });
    o.ang = k.a;
    o.len = k.l;
    return o;
};
const cr = (p0, p1, p2, p3, t) => {
    const t2 = t * t;
    const t3 = t2 * t;
    return 0.5 * ((2 * p1) + (-p0 + p2) * t + (2 * p0 - 5 * p1 + 4 * p2 - p3) * t2 + (-p0 + 3 * p1 - 3 * p2 + p3) * t3);
};

/**
 * The body at a point of a motion (t 0-1 of the motion), with foot planting.
 *
 * @param {string} name
 * @param {number} t
 * @returns {Object} joints {nose: [x, y, z], ...}, ang, len
 */
export const frameAt = (name, t) => {
    const m = LIBRARY.motions[name];
    const K = m.keys;
    t = clamp(t);
    const last = K[K.length - 1].t;
    const tc = Math.min(t, last);
    let i = 0;
    while (i < K.length - 2 && tc > K[i + 1].t) {
        i++;
    }
    const u = (tc - K[i].t) / Math.max(1e-6, K[i + 1].t - K[i].t);
    const A = key(K[Math.max(0, i - 1)]);
    const B = key(K[i]);
    const C = key(K[i + 1]);
    const D = key(K[Math.min(K.length - 1, i + 2)]);
    const o = {};
    const spline = m.interp === 'spline';
    // The club accelerates into contact and slows after it: never ease to a stop at the ball.
    const into = K[i + 1].t === m.contact;
    const after = K[i].t === m.contact;
    // Splines carry their own speed; the club accelerates into contact and slows after it; the rest eases.
    let ue = ease(u);
    if (spline) {
        ue = u;
    } else if (into) {
        ue = 1 - Math.cos(u * Math.PI / 2);
    } else if (after) {
        ue = Math.sin(u * Math.PI / 2);
    }
    JN.forEach((n) => {
        o[n] = B[n].map((v, k) => (spline ? cr(A[n][k], v, C[n][k], D[n][k], u) : v + (C[n][k] - v) * ue));
    });
    // Lag: the club is released late into impact.
    const ua = spline && i === m.lag ? Math.pow(u, 2.4) : ue;
    o.ang = B.ang + (C.ang - B.ang) * ua;
    o.len = B.len + (C.len - B.len) * ue;
    // Feet stay where they were set; [from, to, how much it may lift after "from"].
    const A0 = key(K[0]);
    const pin = (names, w) => names.forEach((n) => {
        o[n] = o[n].map((v, k) => (k < 2 ? A0[n][k] + (v - A0[n][k]) * (1 - w) : v));
    });
    const pl = m.plant || {};
    if (pl.lead) {
        pin(['la', 'lhe', 'lt'], 1 - clamp((t - pl.lead[0]) / Math.max(0.01, pl.lead[1] - pl.lead[0])) * pl.lead[2]);
    }
    if (pl.trail) {
        pin(['ra', 'rhe', 'rt'], 1 - clamp((t - pl.trail[0]) / Math.max(0.01, pl.trail[1] - pl.trail[0])) * pl.trail[2]);
    }
    return o;
};

/**
 * Where the held prop's tip (the club head) is, in figure units.
 *
 * @param {Object} f frame
 * @returns {number[]}
 */
export const propTip = (f) => {
    const g = [(f.lw[0] + f.rw[0]) / 2, (f.lw[1] + f.rw[1]) / 2];
    const a = f.ang * Math.PI / 180;
    const ux = Math.cos(a);
    const uy = Math.sin(a);
    let len = f.len;
    if (uy > 0.5) {
        len = Math.min(len, (0.095 - g[1]) / uy);
    }
    return [g[0] + ux * len, g[1] + uy * len];
};

const pt = (v) => v[0].toFixed(4) + ' ' + v[1].toFixed(4);
const mid = (a, b, k = 0.5) => [a[0] + (b[0] - a[0]) * k, a[1] + (b[1] - a[1]) * k];
const mk = (tag, attrs, parent) => {
    const e = document.createElementNS(NS, tag);
    Object.keys(attrs).forEach((k) => e.setAttribute(k, attrs[k]));
    if (parent) {
        parent.appendChild(e);
    }
    return e;
};

/**
 * Draw a measured figure into a group and return its draw(frame) function.
 *
 * @param {SVGGElement} root
 * @param {Object} look
 * @returns {Function}
 */
const figure = (root, look) => {
    const layer = mk('g', {}, root);
    const line = (c, w) => mk('path', {'fill': 'none', 'stroke': c, 'stroke-width': w, 'stroke-linecap': 'round',
        'stroke-linejoin': 'round'});
    const shape = (c) => mk('path', {fill: c});
    const p = {
        legR: [line(look.bottomShade, 0.085), line(look.bottomShade, 0.07)],
        legL: [line(look.bottom, 0.085), line(look.bottom, 0.07)],
        shoeR: shape('#e9ecef'), shoeL: shape(look.shoe), seat: shape(look.bottom), torso: shape(look.top),
        shade: shape(look.topShade), belt: line('#f8f9fa', 0.022), collar: line('#dee2e6', 0.008),
        neck: line(look.skin[1], 0.045),
        armR: [line(look.skin[0], 0.042), line(look.skin[0], 0.038), line(look.top, 0.058)],
        armL: [line(look.skin[0], 0.042), line(look.skin[0], 0.038), line(look.top, 0.058)],
        handR: mk('circle', {r: 0.026, fill: look.skin[0]}),
        handL: mk('circle', {'r': 0.028, 'fill': look.glove || look.skin[0], 'stroke': '#ced4da', 'stroke-width': 0.004}),
        head: mk('g', {}), prop: mk('g', {}),
    };
    mk('ellipse', {rx: 0.058, ry: 0.068, fill: look.skin[0]}, p.head);
    const ear = mk('ellipse', {rx: 0.012, ry: 0.018, fill: look.skin[1]}, p.head);
    if (look.cap) {
        mk('path', {'d': 'M-.062 -.012 C-.064 -.094 .064 -.094 .062 -.012Z', 'fill': look.cap, 'stroke': '#dee2e6',
            'stroke-width': 0.004}, p.head);
    }
    const brim = look.cap ? mk('path', {'fill': '#f1f3f5', 'stroke': '#dee2e6', 'stroke-width': 0.004}, p.head) : null;
    const shaft = line('#8f959e', 0.011);
    const grip = line('#1d2125', 0.022);
    const head = shape('#343a40');
    p.prop.append(shaft, grip, head);
    return (f, withProp) => {
        const joint = (n) => f[n];
        p.legL[0].setAttribute('d', `M${pt(joint('lh'))} L${pt(joint('lk'))}`);
        p.legL[1].setAttribute('d', `M${pt(joint('lk'))} L${pt(joint('la'))}`);
        p.legR[0].setAttribute('d', `M${pt(joint('rh'))} L${pt(joint('rk'))}`);
        p.legR[1].setAttribute('d', `M${pt(joint('rk'))} L${pt(joint('ra'))}`);
        const shoe = (he, to, an) => {
            const h = joint(he);
            const t = joint(to);
            const dx = t[0] - h[0];
            const dy = t[1] - h[1];
            const L = Math.hypot(dx, dy) || 1;
            const nx = -dy / L * 0.032;
            const ny = dx / L * 0.032;
            const top = mid(joint(an), t, 0.35);
            return `M${pt([h[0] - dx * 0.15, h[1] - dy * 0.15])} Q${pt([h[0] + nx * 1.4, h[1] + ny * 1.4 - 0.03])} `
                + `${pt([top[0], top[1] - 0.012])} Q${pt([t[0] + dx * 0.25, t[1] + dy * 0.25 - 0.02])} `
                + `${pt([t[0] + dx * 0.18, t[1] + dy * 0.18 + 0.012])} L${pt([h[0] - dx * 0.12, h[1] - dy * 0.12 + 0.014])}Z`;
        };
        p.shoeL.setAttribute('d', shoe('lhe', 'lt', 'la'));
        p.shoeR.setAttribute('d', shoe('rhe', 'rt', 'ra'));
        const ls = joint('ls');
        const rs = joint('rs');
        const lh = joint('lh');
        const rh = joint('rh');
        const sw = Math.hypot(ls[0] - rs[0], ls[1] - rs[1]);
        const widen = Math.max(0.02, 0.07 - sw * 0.12);
        const side = (a, b, d) => (a[0] > b[0] ? d : -d);
        const sL = [ls[0] + side(ls, rs, 0.02), ls[1] - 0.01];
        const sR = [rs[0] + side(rs, ls, 0.02), rs[1] - 0.01];
        const hL = [lh[0] + side(lh, rh, widen * 0.4), lh[1]];
        const hR = [rh[0] + side(rh, lh, widen * 0.4), rh[1]];
        const sm = mid(ls, rs);
        const hm = mid(lh, rh);
        const bulge = (a, b, s) => {
            const q = mid(a, b);
            return [q[0] + s, q[1]];
        };
        p.torso.setAttribute('d', `M${pt(sR)} Q${pt([sm[0], sm[1] - 0.04])} ${pt(sL)} Q${pt(bulge(sL, hL, side(sL, sR, 0.025)))} `
            + `${pt([hL[0], hL[1] + 0.01])} L${pt([hR[0], hR[1] + 0.01])} Q${pt(bulge(sR, hR, side(sR, sL, 0.025)))} ${pt(sR)}Z`);
        // The back shows darker as the chest turns away (depth from the measurement).
        const turn = clamp(Math.abs(ls[2] - rs[2]) * 2.2);
        const far = ls[2] > rs[2] ? [sL, hL] : [sR, hR];
        p.shade.setAttribute('d', `M${pt(far[0])} L${pt(mid(sm, far[0], 0.35))} L${pt(mid(hm, far[1], 0.4))} L${pt(far[1])}Z`);
        p.shade.style.opacity = String(0.25 + 0.5 * turn);
        p.seat.setAttribute('d', `M${pt([hR[0], hR[1] - 0.02])} L${pt([hL[0], hL[1] - 0.02])} L${pt(mid(hL, joint('lk'), 0.22))} `
            + `L${pt(mid(hR, joint('rk'), 0.22))}Z`);
        p.belt.setAttribute('d', `M${pt([hR[0], hR[1] - 0.008])} L${pt([hL[0], hL[1] - 0.008])}`);
        const em = mid(joint('lear'), joint('rear'));
        const nose = joint('nose');
        const hc = [em[0] * 0.6 + nose[0] * 0.4, Math.min(em[1], nose[1]) - 0.015];
        const look2 = clamp((nose[0] - em[0]) / 0.05, -1, 1);
        p.neck.setAttribute('d', `M${pt([sm[0], sm[1] - 0.01])} L${pt([hc[0], hc[1] + 0.05])}`);
        p.collar.setAttribute('d', `M${pt([sm[0] - 0.025, sm[1] - 0.012])} L${pt([sm[0], sm[1] + 0.012])} `
            + `L${pt([sm[0] + 0.025, sm[1] - 0.012])}`);
        p.head.setAttribute('transform', `translate(${hc[0].toFixed(4)} ${hc[1].toFixed(4)})`);
        ear.setAttribute('cx', (-look2 * 0.04).toFixed(4));
        ear.style.opacity = Math.abs(look2) > 0.25 ? '1' : '0';
        if (brim) {
            const bx = look2 * 0.05;
            brim.setAttribute('d', `M${(-0.05 + bx * 0.4).toFixed(4)} -.012 Q${(bx * 1.4).toFixed(4)} .012 `
                + `${(0.05 + bx * 0.4).toFixed(4)} -.012 Q${bx.toFixed(4)} -.002 ${(-0.05 + bx * 0.4).toFixed(4)} -.012Z`);
        }
        const arm = (A, s, e, w) => {
            A[0].setAttribute('d', `M${pt(joint(s))} L${pt(joint(e))}`);
            A[1].setAttribute('d', `M${pt(joint(e))} L${pt(joint(w))}`);
            A[2].setAttribute('d', `M${pt(joint(s))} L${pt(mid(joint(s), joint(e), 0.42))}`);
        };
        arm(p.armL, 'ls', 'le', 'lw');
        arm(p.armR, 'rs', 're', 'rw');
        const gc = mid(joint('lw'), joint('rw'));
        const a = f.ang * Math.PI / 180;
        const ux = Math.cos(a);
        const uy = Math.sin(a);
        p.handL.setAttribute('cx', gc[0] - ux * 0.018);
        p.handL.setAttribute('cy', gc[1] - uy * 0.018);
        p.handR.setAttribute('cx', gc[0] + ux * 0.03);
        p.handR.setAttribute('cy', gc[1] + uy * 0.03);
        const tip = propTip(f);
        p.prop.style.display = withProp ? '' : 'none';
        shaft.setAttribute('d', `M${pt([gc[0] - ux * 0.05, gc[1] - uy * 0.05])} L${pt(tip)}`);
        grip.setAttribute('d', `M${pt([gc[0] - ux * 0.05, gc[1] - uy * 0.05])} L${pt([gc[0] + ux * 0.05, gc[1] + uy * 0.05])}`);
        const nx = -uy;
        const ny = ux;
        const k = 0.045;
        // The club head: heel, toe and face, from the shaft's tip and direction.
        const at = (n, u) => [tip[0] + nx * n + ux * u, tip[1] + ny * n + uy * u];
        const heel = at(0, -0.01);
        const toe = at(-k, 0.012);
        const curve = at(-k * 1.25, 0.045);
        const face = at(-k * 0.5, 0.045);
        const sole = at(0.015, 0.02);
        head.setAttribute('d', `M${pt(heel)} L${pt(toe)} Q${pt(curve)} ${pt(face)} L${pt(sole)}Z`);
        // Depth order from the measured z (furthest first); legs always under the body.
        const z = (n) => f[n][2];
        const groups = [
            [(z('ls') + z('rs') + z('lh') + z('rh')) / 4 + 0.02, [p.seat, p.torso, p.shade, p.belt, p.neck, p.collar, p.head]],
            [(z('rs') + z('re') + z('rw')) / 3, [p.armR[0], p.armR[1], p.armR[2], p.handR]],
            [(z('ls') + z('le') + z('lw')) / 3 - 0.01, [p.armL[0], p.armL[1], p.armL[2], p.handL]],
            [(f.ang > 200 && f.ang < 400) || f.ang < -40 || (f.ang > 0 && f.ang < 40 && gc[1] < -1) ? 0.5 : -0.5, [p.prop]],
        ];
        groups.sort((x, y) => y[0] - x[0]);
        [p.legR[0], p.legR[1], p.shoeR, p.legL[0], p.legL[1], p.shoeL].forEach((e) => layer.appendChild(e));
        groups.forEach(([, els]) => els.forEach((e) => layer.appendChild(e)));
        return tip;
    };
};

/**
 * Build the measured people of a scene.
 *
 * @param {SVGSVGElement} svg
 * @param {Object} options {allowComplex}
 * @returns {Object[]} cast members {g, render(stage, progress, trying, ms), idle(), probe()}
 */
export const buildMeasured = (svg, options = {}) => Array.from(svg.querySelectorAll('[data-vl-actor]'))
    .filter((g) => [0, 1, 2, 3].some((n) => g.hasAttribute('data-vl-motion-' + n))).map((g) => {
        const look = Object.assign({}, LOOKS[g.getAttribute('data-vl-actor')] || LOOKS.person);
        const lk = String(g.getAttribute('data-vl-look') || '');
        const skin = /skin:(\d)/.exec(lk);
        if (skin && SKINS[+skin[1] - 1]) {
            look.skin = SKINS[+skin[1] - 1];
        }
        const pos = [];
        for (let n = 0; n <= 3; n++) {
            const v = nums(g.getAttribute('data-vl-pos-' + n));
            pos.push(v.length === 2 ? v : null);
        }
        pos[0] = pos[0] || pos[1] || [400, 480];
        for (let n = 1; n <= 3; n++) {
            pos[n] = pos[n] || pos[n - 1];
        }
        const motions = [0, 1, 2, 3].map((n) => resolveMotion(String(g.getAttribute('data-vl-motion-' + n) || '').trim(),
            !!options.allowComplex));
        const starts = [0, 1, 2, 3].map((n) => {
            const v = Number(g.getAttribute('data-vl-motion-at-' + n));
            return Number.isFinite(v) && v >= 0 ? v : 0.3;
        });
        const flip = g.getAttribute('data-vl-face') === 'left' ? -1 : 1;
        const scale = Number(g.getAttribute('data-vl-scale')) > 0 ? Math.min(3, Number(g.getAttribute('data-vl-scale'))) : 1;
        // A standing figure is about 210 scene units tall at scale 1 (as the svg-3 cast), 1.2 figure units.
        const U = 175 * scale;
        g.innerHTML = '';
        const body = mk('g', {'data-vl-body': '1'}, g);
        mk('ellipse', {'cx': -0.2, 'cy': 0.1, 'rx': 0.36, 'ry': 0.035, 'fill': '#000', 'opacity': 0.16}, body);
        const draw = figure(body, look);
        let tip = [0, 0];
        let at = pos[0];
        const render = (s, u, trying, ms) => {
            const stageMs = ms > 0 ? ms : 4000;
            s = trying ? 3 : s;
            u = trying ? 1 : u;
            // The newest motion that has started by now, with its time in seconds.
            let name = motions[0] || null;
            let t = 1;
            for (let n = 1; n <= s; n++) {
                if (!motions[n]) {
                    continue;
                }
                const secs = (n < s ? 99 : u * stageMs / 1000) - starts[n];
                if (secs >= 0 || !name) {
                    name = motions[n];
                    t = secs >= 0 ? secs / LIBRARY.motions[motions[n]].secs : 0;
                }
            }
            name = name || 'golf-address';
            const f = frameAt(name, t);
            at = pos[s];
            const fade = s >= 1 && pos[s] !== pos[s - 1] ? clamp(u * stageMs / 250) : 1;
            g.style.opacity = String(fade);
            g.setAttribute('transform', `translate(${at[0]} ${(at[1] - 0.1 * U).toFixed(2)}) scale(${(flip * U).toFixed(2)} `
                + `${U.toFixed(2)})`);
            tip = draw(f, LIBRARY.motions[name].prop === 'club');
        };
        const probe = () => [at[0] + flip * tip[0] * U, at[1] - 0.1 * U + tip[1] * U];
        return {g, render, idle: () => null, probe};
    });
