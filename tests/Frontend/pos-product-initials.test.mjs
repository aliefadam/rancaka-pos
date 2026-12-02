import assert from 'node:assert/strict';
import { uniqueProductInitials } from '../../resources/js/Pages/Tenant/Pos/productInitials.mjs';

const products = [
    { id: 4, name: 'Kopi Susu', image_url: null },
    { id: 2, name: 'Kopi Susu', image_url: null },
    { id: 3, name: 'Kopi Sari', image_url: null },
    { id: 1, name: 'Kopi Susu', image_url: '/foto.jpg' },
    { id: 5, name: '!!!', image_url: null },
    { id: 6, name: '!!!', image_url: null },
    { id: 7, name: 'Kopi Susu', image_url: null },
];

const labels = uniqueProductInitials(products);
assert.equal(labels.has(1), false);
assert.equal(labels.get(2), 'KS');
assert.equal(labels.get(3), 'KSO');
assert.equal(labels.get(4), 'KSOP');
assert.equal(labels.get(7), 'KSOP-7');
assert.equal(labels.get(5), 'PR');
assert.equal(labels.get(6), 'PR-6');
assert.equal(new Set(labels.values()).size, labels.size);
assert.deepEqual([...uniqueProductInitials([...products].reverse())], [...labels]);
assert.equal(uniqueProductInitials(products.filter((product) => product.id === 4)).get(4), 'KS');
