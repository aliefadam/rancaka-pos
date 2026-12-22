import assert from 'node:assert/strict';
import { heldLabels } from '../../resources/js/Pages/Tenant/Pos/heldLabels.mjs';

const now = new Date(2026, 11, 7, 21, 0);
const labels = heldLabels([
    { id: 115, created_at: new Date(2026, 11, 7, 20, 50).toISOString() },
    { id: 113, created_at: new Date(2026, 11, 7, 20, 34).toISOString() },
    { id: 90, created_at: new Date(2026, 11, 6, 9, 5).toISOString() },
], now);

assert.equal(labels.get(113), 'Ditahan 1 · 20.34');
assert.equal(labels.get(115), 'Ditahan 2 · 20.50');
assert.equal(labels.get(90), 'Ditahan 1 · 6 Des, 09.05', 'Hari lain memakai urutan sendiri dan menampilkan tanggal');
