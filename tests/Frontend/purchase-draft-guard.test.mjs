import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { shouldWarnAboutPurchaseDraft } from '../../resources/js/Pages/Tenant/Purchases/purchaseDraftGuard.mjs';

const visit = {};

assert.equal(
    shouldWarnAboutPurchaseDraft({ isDirty: false, processing: false, saved: false }),
    false,
);
assert.equal(
    shouldWarnAboutPurchaseDraft({ isDirty: true, processing: false, saved: false }),
    true,
);
assert.equal(
    shouldWarnAboutPurchaseDraft({ isDirty: false, processing: true, saved: false }),
    true,
);
assert.equal(
    shouldWarnAboutPurchaseDraft({ isDirty: true, processing: true, saved: false }, visit, visit),
    false,
);
assert.equal(
    shouldWarnAboutPurchaseDraft({ isDirty: true, processing: false, saved: false }, {}, visit),
    true,
);
assert.equal(
    shouldWarnAboutPurchaseDraft({ isDirty: true, processing: false, saved: true }),
    false,
);

const createPage = readFileSync(
    new URL('../../resources/js/Pages/Tenant/Purchases/Create.jsx', import.meta.url),
    'utf8',
);
assert.match(createPage, /<ConfirmDialog/);
assert.doesNotMatch(createPage, /window\.confirm/);
assert.match(createPage, /beforeunload/);

console.log('purchase draft guard checks passed');
