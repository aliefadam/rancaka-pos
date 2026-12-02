@extends('reports.layout')
@section('title', 'Laporan Untung-Rugi')
@section('content')
    <h2>Ringkasan</h2>
    <table>
        <tr><th>Uang masuk</th><td class="money">{{ $props['summary']['revenue'] }}</td></tr>
        <tr><th>Belanja stok terjual</th><td class="money">{{ $props['summary']['costOfGoodsSold'] }}</td></tr>
        <tr><th>Untung kotor</th><td class="money">{{ $props['summary']['grossProfit'] }}</td></tr>
        <tr><th>Biaya</th><td class="money">{{ $props['summary']['operatingExpenses'] }}</td></tr>
        <tr><th>Untung bersih</th><td class="money">{{ $props['summary']['netProfit'] }}</td></tr>
        <tr><th>Pembayaran ke pemasok</th><td class="money">{{ $props['summary']['supplierPayments'] }}</td></tr>
        <tr><th>Transaksi selesai</th><td class="money">{{ number_format($props['summary']['transactionCount'], 0, ',', '.') }}</td></tr>
    </table>
    <h2>Rincian per {{ strtolower($props['chartMeta']['granularityLabel']) }}</h2>
    <table>
        <thead><tr><th>Waktu</th><th class="money">Uang masuk</th><th class="money">Biaya</th><th class="money">Untung bersih</th></tr></thead>
        <tbody>
        @forelse (collect($props['chart'])->filter(fn ($row) => $props['chartMeta']['granularityLabel'] !== 'Jam' || $row['transactions'] > 0 || $row['expenses'] != 0) as $row)
            <tr><td>{{ $row['fullLabel'] }}</td><td class="money">Rp {{ number_format($row['revenue'], 0, ',', '.') }}</td><td class="money">Rp {{ number_format($row['operatingExpenses'], 0, ',', '.') }}</td><td class="money">{{ $row['netProfit'] < 0 ? '-' : '' }}Rp {{ number_format(abs($row['netProfit']), 0, ',', '.') }}</td></tr>
        @empty
            <tr><td colspan="4">Belum ada transaksi pada periode ini.</td></tr>
        @endforelse
        </tbody>
    </table>
@endsection
