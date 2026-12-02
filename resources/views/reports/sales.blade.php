@extends('reports.layout')
@section('title', 'Laporan Penjualan')
@section('content')
    <h2>Ringkasan</h2>
    <table>
        <tr><th>Omzet</th><td class="money">Rp {{ number_format($props['summary']['revenue'], 0, ',', '.') }}</td></tr>
        <tr><th>Transaksi selesai</th><td class="money">{{ number_format($props['summary']['transactionCount'], 0, ',', '.') }}</td></tr>
        <tr><th>Rata-rata per transaksi</th><td class="money">Rp {{ number_format($props['summary']['average'], 0, ',', '.') }}</td></tr>
    </table>
    <h2>Cara pembayaran</h2>
    <table>
        <thead><tr><th>Cara pembayaran</th><th class="money">Transaksi</th><th class="money">Omzet</th></tr></thead>
        <tbody>
        @foreach ($props['paymentMethods'] as $row)
            <tr><td>{{ $row['label'] }}</td><td class="money">{{ number_format($row['transactions'], 0, ',', '.') }}</td><td class="money">Rp {{ number_format($row['revenue'], 0, ',', '.') }}</td></tr>
        @endforeach
        </tbody>
    </table>
    <h2>Produk terlaris</h2>
    <table>
        <thead><tr><th>Produk</th><th class="money">Terjual</th><th class="money">Omzet</th></tr></thead>
        <tbody>
        @forelse ($props['topProducts'] as $row)
            <tr><td>{{ $row['name'] }}</td><td class="money">{{ number_format($row['sold'], 0, ',', '.') }}</td><td class="money">Rp {{ number_format($row['revenue'], 0, ',', '.') }}</td></tr>
        @empty
            <tr><td colspan="3">Belum ada produk terjual pada periode ini.</td></tr>
        @endforelse
        </tbody>
    </table>
    <h2>Penjualan per waktu</h2>
    <table>
        <thead><tr><th>Waktu</th><th class="money">Transaksi</th><th class="money">Omzet</th></tr></thead>
        <tbody>
        @forelse (collect($props['chart'])->filter(fn ($row) => $props['granularity'] !== 'hourly' || $row['transactions'] > 0) as $row)
            <tr><td>{{ $row['label'] }}</td><td class="money">{{ number_format($row['transactions'], 0, ',', '.') }}</td><td class="money">Rp {{ number_format($row['revenue'], 0, ',', '.') }}</td></tr>
        @empty
            <tr><td colspan="3">Belum ada transaksi pada periode ini.</td></tr>
        @endforelse
        </tbody>
    </table>
@endsection
