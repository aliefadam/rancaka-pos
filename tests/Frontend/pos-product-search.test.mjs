import assert from 'node:assert/strict';
import { exactBarcodeProduct, matchesProductSearch } from '../../resources/js/Pages/Tenant/Pos/productSearch.mjs';

const product = { name: 'Kopi Susu', barcode: '00ABC' };
const nameMatch = { name: 'Promo 00ABC', barcode: null };
assert.equal(matchesProductSearch(product, ' susu '), true);
assert.equal(matchesProductSearch(product, ' 00ABC '), true);
assert.equal(matchesProductSearch(product, '00AB'), false);
assert.equal(matchesProductSearch(product, '00abc'), false);
assert.equal(exactBarcodeProduct([product, nameMatch], '00ABC'), product);
assert.equal(exactBarcodeProduct([product, nameMatch], 'Kopi'), null);
assert.equal(exactBarcodeProduct([product, { ...product }], '00ABC'), null);
