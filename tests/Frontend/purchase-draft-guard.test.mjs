import assert from 'node:assert/strict';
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

console.log('purchase draft guard checks passed');
