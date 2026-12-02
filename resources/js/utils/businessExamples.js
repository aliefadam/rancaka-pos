const neutral = {
    cartNote: 'Catatan untuk produk',
    productName: 'Isi nama produk',
    priceOption: 'Contoh: Diantar',
    materialName: 'Contoh: Botol kemasan',
    materialDescription: 'Kelola kemasan dan bahan yang digunakan (botol, label, dan lainnya).',
    extraCharge: 'Contoh: biaya layanan atau ongkir',
};

const examples = {
    retail: {
        ...neutral,
        cartNote: 'Catatan (contoh: warna biru)',
        productName: 'Contoh: Sisir',
        materialName: 'Contoh: Botol sampo',
    },
    food_beverage: {
        cartNote: 'Catatan (contoh: tidak pedas)',
        productName: 'Contoh: Nasi Kucing',
        priceOption: 'Contoh: Diantar',
        materialName: 'Contoh: Cup 16oz',
        materialDescription: 'Kelola kemasan dan bahan baku (cup, sedotan, dan lainnya).',
        extraCharge: 'Contoh: biaya layanan, bungkus, atau ongkir',
    },
    service: {
        ...neutral,
        productName: 'Contoh: Jasa perawatan',
        priceOption: 'Contoh: Layanan ke rumah',
        materialName: 'Contoh: Sampo hewan',
    },
    other: neutral,
};

export function businessExamples(businessType) {
    return Object.hasOwn(examples, businessType) ? examples[businessType] : neutral;
}
