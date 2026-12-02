export function uniqueProductInitials(products) {
    const labels = new Map();
    const used = new Set();
    const withoutImages = products.filter((product) => !product.image_url);
    withoutImages.sort((a, b) => a.id - b.id);

    for (const { id, name } of withoutImages) {
        const words = (name.normalize('NFC').toUpperCase().match(/[\p{L}\p{N}]+/gu) ?? []).map((word) => [...word]);
        let label = words.slice(0, 2).map(([first]) => first).join('') || 'PR';
        const following = words.flatMap((word, index) => word.slice(index < 2 ? 1 : 0));

        for (const letter of following.slice(0, 2)) {
            if (!used.has(label)) break;
            label += letter;
        }

        // ponytail: Keep initials short; the unique product ID breaks remaining ties.
        if (used.has(label)) label = `${label}-${id}`;

        used.add(label);
        labels.set(id, label);
    }

    return labels;
}
