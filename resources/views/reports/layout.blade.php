<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>@yield('title')</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #182334; }
        h1 { font-size: 20px; margin-bottom: 8px; }
        h2 { font-size: 13px; margin-top: 22px; }
        p { margin: 4px 0; }
        table { border-collapse: collapse; width: 100%; margin-top: 12px; }
        th, td { padding: 7px; border-bottom: 1px solid #ddd; text-align: left; }
        th { background: #eef1f5; }
        .money { text-align: right; }
        tr { page-break-inside: avoid; }
    </style>
</head>
<body>
    <h1>@yield('title')</h1>
    <p><strong>{{ $store }}</strong></p>
    <p>Periode: {{ $props['periodLabel'] }}</p>
    <p>Toko yang dihitung: {{ $props['outletScope']['label'] }}</p>
    <p>Dicetak: {{ now()->locale('id')->translatedFormat('d M Y H:i') }}</p>
    @yield('content')
</body>
</html>
