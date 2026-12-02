export const quantity = (value) => Number(value || 0).toLocaleString('id-ID', { maximumFractionDigits: 4 });

export const inputQuantity = (value) => value == null ? '' : String(value).replace(/(\.\d*?)0+$/, '$1').replace(/\.$/, '');

export const isBlankCount = (value) => value === '' || value == null;

export const fillBlankCounts = (items, counts) => {
    const next = { ...counts };
    for (const item of items) {
        if (isBlankCount(next[item.id])) {
            // ponytail: copy the starting stock; comparisons still use the existing save calculation.
            next[item.id] = inputQuantity(item.system_stock_snapshot);
        }
    }
    return next;
};
