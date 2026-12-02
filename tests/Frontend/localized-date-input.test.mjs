import assert from 'node:assert/strict';
import { readFileSync, readdirSync, statSync } from 'node:fs';
import { join } from 'node:path';

const walk = (directory) => readdirSync(directory).flatMap((name) => {
    const path = join(directory, name);
    return statSync(path).isDirectory() ? walk(path) : [path];
});

const tenantFiles = walk('resources/js/Pages/Tenant').filter((path) => /\.jsx?$/.test(path));
const sharedTenantFiles = ['resources/js/Components/ReportPeriodPicker.jsx'];
const rawDateInputs = [...tenantFiles, ...sharedTenantFiles].filter((path) => /type=["']date["']/.test(readFileSync(path, 'utf8')));

assert.deepEqual(rawDateInputs, [], `Raw tenant date inputs found:\n${rawDateInputs.join('\n')}`);

const component = readFileSync('resources/js/Components/LocalizedDateInput.jsx', 'utf8');
assert.match(component, /if \(!nextDisplayValue\) \{\s*onChange\(''\)/, 'Clearing must emit an empty ISO value');
assert.match(component, /nextValue >= min/);
assert.match(component, /nextValue <= max/);
assert.match(component, /type="date"[\s\S]*disabled=\{disabled\}/, 'Hidden picker must honor disabled');

console.log('LocalizedDateInput tenant audit passed.');
