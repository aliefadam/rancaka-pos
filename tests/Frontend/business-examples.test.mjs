import assert from 'node:assert/strict';
import { businessExamples } from '../../resources/js/utils/businessExamples.js';

const keys = ['cartNote', 'productName', 'priceOption', 'materialName', 'materialDescription', 'extraCharge'];

// Supported by SettingsController and the business-type selector; petshops use retail.
for (const type of ['retail', 'food_beverage', 'service', 'other']) {
    const examples = businessExamples(type);
    assert.deepEqual(Object.keys(examples).sort(), [...keys].sort());
    assert.ok(Object.values(examples).every((value) => typeof value === 'string' && value.length > 0));
}

assert.equal(businessExamples('food_beverage').productName, 'Contoh: Nasi Kucing');
assert.equal(businessExamples('food_beverage').materialName, 'Contoh: Cup 16oz');
assert.equal(businessExamples('retail').productName, 'Contoh: Sisir');

for (const type of ['retail', 'service', 'other', 'petshop', '', null, undefined, 'unknown', 'toString', '__proto__']) {
    assert.doesNotMatch(Object.values(businessExamples(type)).join(' '), /pedas|cup|sedotan|sterofoam|nasi|makanan|minuman|kopi/i);
}

for (const type of ['', null, undefined, 'unknown', 'petshop', 'toString', '__proto__']) {
    assert.deepEqual(businessExamples(type), businessExamples('other'));
}

console.log('Business examples: known types and neutral fallbacks passed.');
