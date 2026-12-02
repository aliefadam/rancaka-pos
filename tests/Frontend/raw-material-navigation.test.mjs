import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';

const layout = readFileSync(new URL('../../resources/js/Layouts/AdminLayout.jsx', import.meta.url), 'utf8');
const stock = readFileSync(new URL('../../resources/js/Pages/Tenant/Stock/StockPage.jsx', import.meta.url), 'utf8');

assert.match(layout, /name: "Bahan baku",\s*tabs: \[/);
assert.match(layout, /name: "Data bahan", href: "tenant\.raw-materials\.index", activePattern: "tenant\.raw-materials\.\*", permission: "raw-materials\.view"/);
assert.match(layout, /name: "Stok bahan", href: "tenant\.stock\.raw-materials\.index", activePattern: "tenant\.stock\.raw-materials\.\*", permission: "stock-raw-materials\.view"/);
assert.match(layout, /const tabs = child\.tabs\.filter\(canOpen\)/);
assert.match(layout, /if \(item\.tabs\) return item\.tabs\.some\(itemIsActive\)/);
assert.match(layout, /aria-label="Navigasi bahan baku"/);
assert.doesNotMatch(stock, /aria-label="Jenis stok"/);
assert.match(stock, /\{ label: 'Bahan baku' \}[\s\S]*\{ label: 'Stok bahan' \}/);
assert.match(stock, /\{ label: 'Stok' \}[\s\S]*\{ label: 'Stok produk' \}/);

// Execute the actual layout filtering without mounting React.
const definition = layout.slice(layout.indexOf('const tenantNavigation = '), layout.indexOf('const itemIsActive = '));
const filtering = layout.slice(layout.indexOf('            const permissions = auth.permissions'), layout.indexOf('            return [{ group: "Menu Utama", items }];'));
const navigationFor = new Function('auth', 'user', 'page', 'route', `${definition}\n${filtering}\nreturn items;`);
const routes = () => ({ has: () => true });
for (const [permissions, expected] of [
    [[], []],
    [['raw-materials.view'], ['tenant.raw-materials.index']],
    [['stock-raw-materials.view'], ['tenant.stock.raw-materials.index']],
    [['raw-materials.view', 'stock-raw-materials.view'], ['tenant.raw-materials.index', 'tenant.stock.raw-materials.index']],
]) {
    const navigation = navigationFor({ permissions }, { role: 'employee' }, { props: { tenant_ui: { mode: 'complete' } } }, routes);
    const materials = navigation.flatMap((item) => item.children ?? []).filter((item) => item.name === 'Bahan baku');
    assert.equal(materials.length, expected.length ? 1 : 0);
    if (expected.length) {
        assert.equal(materials[0].href, expected[0]);
        assert.deepEqual(materials[0].tabs.map((tab) => tab.href), expected);
        assert.deepEqual(materials[0].tabs.map((tab) => tab.activePattern), expected.map((href) => href.replace(/\.index$/, '.*')));
    }
}
console.log('Bahan baku uses one permission-filtered navigation location.');
