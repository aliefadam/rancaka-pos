import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import colors from 'tailwindcss/colors.js';

const source = (page) => readFileSync(new URL(`../../resources/js/Pages/Tenant/${page}`, import.meta.url), 'utf8');
const luminance = (hex) => {
    const rgb = hex.slice(1).match(/../g).map((value) => parseInt(value, 16) / 255)
        .map((value) => value <= 0.04045 ? value / 12.92 : ((value + 0.055) / 1.055) ** 2.4);
    return rgb[0] * 0.2126 + rgb[1] * 0.7152 + rgb[2] * 0.0722;
};
const check = (foreground, background) => {
    const values = [luminance(foreground), luminance(background)].sort((a, b) => b - a);
    assert.ok((values[0] + 0.05) / (values[1] + 0.05) >= 4.5, `${foreground} on ${background}`);
};

const expenses = source('Expenses/Index.jsx');
for (const color of ['amber', 'blue', 'cyan', 'emerald', 'indigo']) {
    assert.ok(expenses.includes(`bg-${color}-100 text-${color}-900 dark:!bg-${color}-950 dark:!text-${color}-200`));
    check(colors[color][900], colors[color][100]);
    check(colors[color][200], colors[color][950]);
}
const payables = source('Payables/Index.jsx');
for (const color of ['emerald', 'amber', 'orange', 'rose']) {
    assert.ok(payables.includes(`bg-${color}-50 text-${color}-900 dark:bg-${color}-950 dark:text-${color}-200`));
    check(colors[color][900], colors[color][50]);
    check(colors[color][200], colors[color][950]);
}
assert.doesNotMatch(payables, /opacity-(60|70)/);
for (const color of ['indigo', 'amber']) {
    check(colors.slate[700], colors[color][100]);
    check(colors.slate[300], colors[color][950]);
}
// Existing BBK-01 cost box: explanatory text and editable/locked values.
for (const color of ['emerald', 'amber']) check(colors.slate[700], colors[color][50]);
check(colors.slate[300], colors.slate[900]);
check(colors.slate[800], colors.slate[200]);
check(colors.slate[200], colors.slate[800]);
console.log('Card/label palette contrast meets 4.5:1 in light and dark modes.');
