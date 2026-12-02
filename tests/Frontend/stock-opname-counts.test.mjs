import assert from 'node:assert/strict';
import test from 'node:test';

import { fillBlankCounts, inputQuantity, quantity } from '../../resources/js/Pages/Tenant/StockOpnames/counts.mjs';

test('quantity display uses Indonesian decimals without trailing zeros', () => {
    assert.equal(quantity('5.0000'), '5');
    assert.equal(quantity('2.5000'), '2,5');
    assert.equal(inputQuantity('2.5000'), '2.5');
});

test('bulk fill copies system quantity only into blank editable values', () => {
    const items = [
        { id: 1, system_stock_snapshot: '2.5000' },
        { id: 2, system_stock_snapshot: '8.0000' },
        { id: 3, system_stock_snapshot: '3.0000' },
    ];
    const original = { 1: '', 2: '7', 3: null };

    assert.deepEqual(fillBlankCounts(items, original), { 1: '2.5', 2: '7', 3: '3' });
    assert.deepEqual(original, { 1: '', 2: '7', 3: null });
});
