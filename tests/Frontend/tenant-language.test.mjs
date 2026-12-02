import assert from 'node:assert/strict';
import { readFile, readdir } from 'node:fs/promises';
import test from 'node:test';
import { parse } from '@babel/parser';

const pages = new URL('../../resources/js/Pages/Tenant/', import.meta.url);
const sharedStorePages = ['Version/Index.jsx', 'Account/Edit.jsx']
    .map((file) => new URL(`../../resources/js/Pages/${file}`, import.meta.url));
const banned = /\b(?:breakdown|aging|valuasi\s+(?:stok|persediaan)|tenant|outstanding|void|auto\s+cetak)\b|\bcth\.|^\s*export(?:\s|$)/i;
const visibleProp = /^(?:aria-label|alt|header|label|message|note|placeholder|title)$/;

// ponytail: checks static JSX copy, not values supplied by the server or rendered via variables.
function checkCopy(node, file, visible = false) {
    if (!node || typeof node !== 'object') return;
    if (Array.isArray(node)) {
        for (const child of node) checkCopy(child, file);
    } else if (node.type === 'JSXText' || node.type === 'TemplateElement' && visible || node.type === 'StringLiteral' && (visible || /^Valuasi\s/i.test(node.value))) {
        const text = node.type === 'TemplateElement' ? node.value.cooked : node.value;
        if (text) assert.doesNotMatch(text, banned, `${file}:${node.loc.start.line}: ${text.trim()}`);
    } else if (node.type === 'JSXAttribute' || node.type === 'ObjectProperty') {
        checkCopy(node.value, file, visibleProp.test(node.name?.name ?? node.key?.name ?? node.key?.value));
    } else if (node.type === 'JSXExpressionContainer') {
        checkCopy(node.expression, file, visible);
    } else if (node.type === 'JSXElement' || node.type === 'JSXFragment') {
        checkCopy(node.openingElement, file);
        for (const child of node.children) checkCopy(child, file, true);
    } else if (visible && node.type === 'ConditionalExpression') {
        checkCopy(node.consequent, file, true);
        checkCopy(node.alternate, file, true);
    } else if (visible && node.type === 'LogicalExpression') {
        checkCopy(node.right, file, true);
    } else if (visible && node.type === 'TemplateLiteral') {
        for (const part of node.quasis) checkCopy(part, file, true);
    } else if (node.type) {
        for (const child of Object.values(node)) checkCopy(child, file);
    }
}

test('teks halaman toko tidak memakai sisa istilah Inggris BHS-02', async () => {
    const files = await readdir(pages, { recursive: true });
    const storePages = files.filter((name) => name.endsWith('.jsx'))
        .map((file) => new URL(file.replaceAll('\\', '/'), pages));
    for (const file of [...storePages, ...sharedStorePages]) {
        const source = await readFile(file, 'utf8');
        checkCopy(parse(source, { sourceType: 'module', plugins: ['jsx'] }), file.pathname);
    }
});
