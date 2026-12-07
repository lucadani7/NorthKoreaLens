#!/usr/bin/env node
/**
 * Accessibility checks that need no browser:
 *
 *  1. Colour contrast (WCAG 2.2) of the colour pairs the site is built from, in light and dark
 *     mode. Text needs 4.5:1 (AA), icons and focus outlines 3:1. A background that is a
 *     gradient is checked at every stop, and a layer with opacity is mixed with what is under it.
 *     Values come from the real sources: resources/css/app.css and Tailwind's palette.
 *  2. A few mistakes that are easy to see in the code: an image without alt text, a link that opens a
 *     new tab without rel, an outline removed without a visible focus style in its place.
 *
 * Run: pnpm run check:a11y            (only problems)
 *      pnpm run check:a11y -- --all   (every pair, with its ratio)
 *
 * The list of pairs below is kept by hand: when a colour in the ribbon or the page changes, change it
 * here too. It is not a replacement for trying the site with a keyboard and a screen reader.
 */
import { readFileSync, readdirSync } from 'node:fs';
import { join, relative } from 'node:path';

const root = new URL('..', import.meta.url).pathname;
const showAll = process.argv.includes('--all');

// ───────────────────────────── colours ─────────────────────────────

const css = readFileSync(join(root, 'resources/css/app.css'), 'utf8');
const palette = readFileSync(
    join(root, 'node_modules/tailwindcss/theme.css'),
    'utf8',
);

/** The declarations of a block that starts with the given selector, e.g. ":root" or ".dark". */
function block(selector) {
    const start = css.indexOf(`${selector} {`);

    if (start === -1) {
        throw new Error(`No ${selector} block in app.css`);
    }

    return css.slice(start, css.indexOf('\n}', start));
}

const variables = { light: block(':root'), dark: block('.dark') };

function declared(source, name) {
    const match = source.match(new RegExp(`${name}:\\s*([^;]+);`));

    return match ? match[1].trim() : null;
}

const toLinear = (c) =>
    c <= 0.04045 ? c / 12.92 : ((c + 0.055) / 1.055) ** 2.4;
const toSrgb = (c) =>
    c <= 0.0031308 ? c * 12.92 : 1.055 * c ** (1 / 2.4) - 0.055;
const clamp = (c) => Math.min(1, Math.max(0, c));

/** [r, g, b] in 0..1, gamma-encoded like the browser mixes them. */
function oklch(value) {
    const [, l, c, h] =
        value.match(/oklch\(\s*([\d.]+%?)\s+([\d.]+)\s+([\d.]+)?/) ?? [];
    const lightness = l.endsWith('%') ? parseFloat(l) / 100 : parseFloat(l);
    const hue = (parseFloat(h ?? '0') * Math.PI) / 180;
    const a = parseFloat(c) * Math.cos(hue);
    const b = parseFloat(c) * Math.sin(hue);
    const l_ = (lightness + 0.3963377774 * a + 0.2158037573 * b) ** 3;
    const m_ = (lightness - 0.1055613458 * a - 0.0638541728 * b) ** 3;
    const s_ = (lightness - 0.0894841775 * a - 1.291485548 * b) ** 3;

    return [
        4.0767416621 * l_ - 3.3077115913 * m_ + 0.2309699292 * s_,
        -1.2684380046 * l_ + 2.6097574011 * m_ - 0.3413193965 * s_,
        -0.0041960863 * l_ - 0.7034186147 * m_ + 1.707614701 * s_,
    ].map((v) => toSrgb(clamp(v)));
}

function hex(value) {
    const digits = value.slice(1);
    const full =
        digits.length === 3 ? [...digits].map((d) => d + d).join('') : digits;

    return [0, 2, 4].map((i) => parseInt(full.slice(i, i + 2), 16) / 255);
}

/**
 * "#15428b", "white", "tw:teal-700" (Tailwind palette), "nk:blue" (--color-nk-blue),
 * "var:muted-foreground" (the theme variable of the current mode). A "/60" at the end is an opacity.
 * Gives [r, g, b, alpha].
 */
function colour(spec, mode) {
    const [name, opacity] = spec.split('/');
    const alpha = opacity === undefined ? 1 : parseFloat(opacity) / 100;
    let value;

    if (name.startsWith('#')) {
        value = name;
    } else if (name === 'white') {
        value = '#ffffff';
    } else if (name.startsWith('tw:')) {
        value = declared(palette, `--color-${name.slice(3)}`);
    } else if (name.startsWith('nk:')) {
        value = declared(css, `--color-nk-${name.slice(3)}`);
    } else if (name.startsWith('var:')) {
        value = declared(variables[mode], `--${name.slice(4)}`);
    }

    if (!value) {
        throw new Error(`Unknown colour "${spec}"`);
    }

    return [...(value.startsWith('#') ? hex(value) : oklch(value)), alpha];
}

const mix = ([r, g, b, a], [br, bg, bb]) => [
    r * a + br * (1 - a),
    g * a + bg * (1 - a),
    b * a + bb * (1 - a),
];

/**
 * What the background looks like at each point worth checking. A background is a spec, or a list of specs
 * (the stops of a gradient), or { layer, over } for a layer with opacity on top of another background.
 */
function stops(background, mode) {
    if (typeof background === 'string') {
        return [colour(background, mode).slice(0, 3)];
    }

    if (Array.isArray(background)) {
        return background.flatMap((item) => stops(item, mode));
    }

    return stops(background.over, mode).map((under) =>
        mix(colour(background.layer, mode), under),
    );
}

const luminance = ([r, g, b]) =>
    0.2126 * toLinear(r) + 0.7152 * toLinear(g) + 0.0722 * toLinear(b);

function ratio(a, b) {
    const [light, dark] = [luminance(a), luminance(b)].sort((x, y) => y - x);

    return (light + 0.05) / (dark + 0.05);
}

// ───────────────────────────── the pairs ─────────────────────────────

const TEXT = 4.5;
const GRAPHIC = 3;

const pairs = [];
const add = (mode, name, source, foreground, background, min = TEXT) =>
    pairs.push({ mode, name, source, foreground, background, min });

// The ribbon: strip, tabs and buttons.
const strip = {
    light: ['#e9f1fc', '#d7e5f8', '#c2d6f0'],
    dark: ['#23467d', '#1b3a6b', '#152e57'],
};
const tabs = {
    light: {
        page: 'tw:slate-100',
        hover: '#e3edfa',
        open: ['#f4f8fe', '#e3edfa'],
    },
    dark: {
        page: 'tw:slate-950',
        hover: '#1b3a6b',
        open: ['#2b5290', '#23467d'],
    },
};
const tabText = {
    blue: { light: '#15428b', dark: '#e4eefc' },
    red: { light: 'nk:red-dark', dark: 'tw:red-200' },
    teal: { light: 'tw:teal-700', dark: 'tw:teal-300' },
};
const icon = {
    blue: { light: 'nk:blue', dark: 'tw:sky-300' },
    red: { light: 'nk:red-dark', dark: 'tw:red-300' },
    teal: tabText.teal,
};

for (const mode of ['light', 'dark']) {
    for (const [tone, colours] of Object.entries(tabText)) {
        for (const [state, background] of Object.entries(tabs[mode])) {
            add(
                mode,
                `Tab "${tone}" text, ${state}`,
                'section-ribbon.tsx (TEXT, tabClass)',
                colours[mode],
                background,
            );
        }

        add(
            mode,
            `Icon "${tone}" on the strip`,
            'section-ribbon.tsx (ICON)',
            icon[tone][mode],
            strip[mode],
            GRAPHIC,
        );
    }

    add(
        mode,
        'Button label on the strip',
        'ribbon-styles.ts',
        mode === 'light' ? '#15428b' : '#e4eefc',
        strip[mode],
    );
    add(
        mode,
        'Group name under the buttons',
        'section-ribbon.tsx',
        mode === 'light' ? '#274b8a' : '#b9cff0',
        strip[mode],
    );
    add(
        mode,
        'Focus outline on the strip',
        'ribbon-styles.ts (outline-nk-blue)',
        mode === 'light' ? 'nk:blue' : 'tw:sky-300',
        strip[mode],
        GRAPHIC,
    );
    add(
        mode,
        'Focus outline on the tabs bar',
        'section-ribbon.tsx (outline-nk-blue)',
        mode === 'light' ? 'nk:blue' : 'tw:sky-300',
        tabs[mode].page,
        GRAPHIC,
    );
}

// Buttons: current (amber) and under the pointer.
add('light', 'Button label, current', 'ribbon-styles.ts', '#15428b', [
    'tw:amber-100',
    'tw:amber-300',
]);
add('light', 'Button label, under the pointer', 'ribbon-styles.ts', '#15428b', [
    'tw:amber-50',
    'tw:amber-200',
]);
add(
    'dark',
    'Button label, current',
    'ribbon-styles.ts',
    '#e4eefc',
    { layer: 'tw:amber-900/60', over: strip.dark },
    TEXT,
);
add(
    'dark',
    'Button label, current (lower end)',
    'ribbon-styles.ts',
    '#e4eefc',
    { layer: 'tw:amber-800/70', over: strip.dark },
    TEXT,
);
add(
    'dark',
    'Button label, under the pointer',
    'ribbon-styles.ts',
    '#e4eefc',
    { layer: 'tw:amber-900/40', over: strip.dark },
    TEXT,
);
add(
    'dark',
    'Button label, under the pointer (lower end)',
    'ribbon-styles.ts',
    '#e4eefc',
    { layer: 'tw:amber-800/50', over: strip.dark },
    TEXT,
);

// The counter of days on the ribbon.
add('light', 'Counter under the pointer', 'launch-badge.tsx', '#15428b', {
    layer: 'white/60',
    over: strip.light,
});
add(
    'dark',
    'Counter under the pointer',
    'launch-badge.tsx',
    '#e4eefc',
    '#2b5290',
);

// The page.
for (const mode of ['light', 'dark']) {
    add(
        mode,
        'Text',
        'app.css (--foreground)',
        'var:foreground',
        'var:background',
    );
    add(
        mode,
        'Secondary text',
        'app.css (--muted-foreground)',
        'var:muted-foreground',
        'var:background',
    );
    add(
        mode,
        'Secondary text on a muted surface',
        'app.css (--muted-foreground)',
        'var:muted-foreground',
        'var:muted',
    );
    add(
        mode,
        'Text on a card',
        'app.css (--card-foreground)',
        'var:card-foreground',
        'var:card',
    );
}
add('light', 'Link', 'app.css (text-nk-blue)', 'nk:blue', 'var:background');
add(
    'dark',
    'Link',
    'app.css (dark:text-sky-300)',
    'tw:sky-300',
    'var:background',
);
add(
    'light',
    'Dark blue text',
    'app.css (text-nk-blue-dark)',
    'nk:blue-dark',
    'var:background',
);
add(
    'light',
    'Footer links',
    'public-layout.tsx',
    'nk:blue-dark',
    'var:background',
);
add(
    'light',
    'Footer text',
    'public-layout.tsx (text-slate-600)',
    'tw:slate-600',
    'var:background',
);
add(
    'dark',
    'Footer text',
    'public-layout.tsx (dark:text-slate-400)',
    'tw:slate-400',
    'var:background',
);

// The header.
for (const mode of ['light', 'dark']) {
    add(mode, 'Header text', 'site-header.tsx', 'white', 'nk:blue');
    add(
        mode,
        'Menu button (icon)',
        'site-header.tsx (bg-white/15)',
        'white',
        { layer: 'white/15', over: ['nk:blue'] },
        GRAPHIC,
    );
    add(mode, 'Search button', 'site-header.tsx', 'nk:blue', 'white');
}

// Notices.
add('light', 'Notice', 'warning-colors.ts', 'tw:amber-950', 'tw:amber-100');
add('dark', 'Notice', 'warning-colors.ts', 'tw:amber-100', 'tw:amber-950');
add(
    'light',
    'Notice icon',
    'warning-colors.ts',
    'tw:amber-700',
    'tw:amber-100',
    GRAPHIC,
);
add(
    'dark',
    'Notice icon',
    'warning-colors.ts',
    'tw:amber-300',
    'tw:amber-950',
    GRAPHIC,
);

const results = pairs.map((pair) => {
    const against = stops(pair.background, pair.mode);
    const foreground = colour(pair.foreground, pair.mode);
    const worst = Math.min(
        ...against.map((under) => ratio(mix(foreground, under), under)),
    );

    return { ...pair, worst, passes: worst >= pair.min };
});

// ───────────────────────────── the code ─────────────────────────────

const SKIP = [
    'resources/js/routes',
    'resources/js/actions',
    'resources/js/wayfinder',
    'resources/js/generated',
    'resources/js/components/ui',
];

function sources(directory) {
    return readdirSync(directory, { withFileTypes: true }).flatMap((entry) => {
        const path = join(directory, entry.name);
        const short = relative(root, path);

        if (SKIP.some((skipped) => short.startsWith(skipped))) {
            return [];
        }

        if (entry.isDirectory()) {
            return sources(path);
        }

        return short.endsWith('.tsx') ? [short] : [];
    });
}

const line = (text, index) => text.slice(0, index).split('\n').length;
const problems = [];

for (const file of sources(join(root, 'resources/js'))) {
    const text = readFileSync(join(root, file), 'utf8');

    for (const match of text.matchAll(/<img\b[^>]*>/gs)) {
        if (!/\balt=/.test(match[0]) && !/\{\s*\.\.\./.test(match[0])) {
            problems.push({
                file,
                line: line(text, match.index),
                message:
                    'Image without alt text (use alt="" when it only decorates).',
            });
        }
    }

    for (const match of text.matchAll(
        /<(?:a|Link)\b[^>]*target="_blank"[^>]*>/gs,
    )) {
        if (!/\brel=/.test(match[0])) {
            problems.push({
                file,
                line: line(text, match.index),
                message: 'target="_blank" without rel="noopener noreferrer".',
            });
        }
    }

    for (const match of text.matchAll(
        /(['"`])((?:(?!\1)[^\n])*?\boutline-none\b(?:(?!\1)[^\n])*?)\1/g,
    )) {
        if (
            !/focus-visible:|focus:ring|focus:outline-(?!none)/.test(match[2])
        ) {
            problems.push({
                file,
                line: line(text, match.index),
                message:
                    'outline-none without a visible focus style (focus-visible:ring or outline).',
            });
        }
    }
}

// ───────────────────────────── the report ─────────────────────────────

const failed = results.filter((result) => !result.passes);
const fixed = (n) => n.toFixed(2).padStart(5);

for (const result of showAll ? results : failed) {
    const mark = result.passes ? 'ok  ' : 'FAIL';

    console.log(
        `${mark} ${result.mode.padEnd(5)} ${fixed(result.worst)} (needs ${result.min})  ${result.name}  [${result.source}]`,
    );
}

for (const problem of problems) {
    console.log(
        `FAIL code  ${problem.file}:${problem.line}  ${problem.message}`,
    );
}

console.log(
    `\nContrast: ${results.length - failed.length} of ${results.length} pairs pass. Code: ${problems.length === 0 ? 'no problems found' : `${problems.length} problem(s)`}.`,
);

process.exit(failed.length + problems.length === 0 ? 0 : 1);
