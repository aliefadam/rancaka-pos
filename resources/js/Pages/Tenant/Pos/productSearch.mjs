export function matchesProductSearch(product, search) {
    const query = search.trim();
    return !query || product.name.toLowerCase().includes(query.toLowerCase()) || product.barcode === query;
}

export function exactBarcodeProduct(products, search) {
    const query = search.trim();
    const matches = products.filter((product) => product.barcode && product.barcode === query);
    return matches.length === 1 ? matches[0] : null;
}
