<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Detail Pembelian Langsung | BFI Finance</title>
    <link rel="stylesheet" href="{{ asset('css/operational.css') }}">
    <link rel="stylesheet" href="{{ asset('css/modules.css') }}">
</head>
<body class="operational-page {{ auth()->user()->role === 'operation_manager' ? 'manager-page' : '' }}">
@if (auth()->user()->role === 'operation_manager')
    @include('partials.manager-sidebar', ['active' => 'direct-purchases'])
@else
    @include('partials.operational-sidebar', ['active' => 'direct-purchases'])
@endif
<div class="workspace">
    @if (auth()->user()->role === 'operation_manager')
        @include('partials.manager-topbar')
    @else
        <header class="topbar">
            <button class="mobile-menu" type="button" aria-label="Buka menu" aria-controls="app-sidebar" aria-expanded="false">&#9776;</button>
            <div class="topbar-context"><span class="context-mark">&#8962;</span>{{ auth()->user()->company_name ?: 'Operasional Cabang' }}</div>
            <div class="topbar-actions">
                <div class="user-profile"><span class="avatar">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</span><span class="user-copy"><strong>{{ auth()->user()->name }}</strong><small>Operational Staff</small></span></div>
                <form method="POST" action="{{ route('logout') }}">@csrf<button class="logout-button" type="submit">Keluar</button></form>
            </div>
        </header>
    @endif
    <main class="content">
        <div class="breadcrumbs"><a href="{{ route(auth()->user()->role === 'operation_manager' ? 'manager.direct-purchases.index' : 'operational.direct-purchases.index') }}">Pembelian Langsung</a><span class="crumb-separator">/</span><strong>Detail Transaksi</strong></div>
        <div class="page-heading">
            <div><p class="eyebrow">DETAIL PEMBELIAN</p><h1>{{ $directPurchase->purchase_number }}</h1><p class="page-subtitle">Transaksi dicatat oleh {{ $directPurchase->creator->name }}.</p></div>
            <a class="button button-secondary" href="{{ route(auth()->user()->role === 'operation_manager' ? 'manager.direct-purchases.index' : 'operational.direct-purchases.index') }}">Kembali</a>
        </div>
        @if (session('status'))<div class="notice notice-success" role="status">{{ session('status') }}</div>@endif
        <section class="panel detail-panel">
            <div class="detail-grid">
                <div><span>Barang</span><strong>{{ $directPurchase->item_name }}</strong></div>
                <div><span>Jenis</span><strong>{{ $directPurchase->item_type === 'asset' ? 'Aset' : 'ATK' }}</strong></div>
                <div><span>Tanggal Pembelian</span><strong>{{ $directPurchase->purchased_on->format('d M Y') }}</strong></div>
                <div><span>Penjual</span><strong>{{ $directPurchase->seller_name }}</strong></div>
                <div><span>Jumlah</span><strong>{{ $directPurchase->quantity }} {{ $directPurchase->unit }}</strong></div>
                <div><span>Harga Satuan</span><strong>Rp {{ number_format((float) $directPurchase->unit_price, 0, ',', '.') }}</strong></div>
                <div><span>Total Aktual</span><strong>Rp {{ number_format((float) $directPurchase->total_amount, 0, ',', '.') }}</strong></div>
                <div><span>Dampak Inventaris</span><strong>{{ $directPurchase->item_type === 'asset' ? $directPurchase->assets_count.' aset dicatat' : 'Stok '.$directPurchase->item?->name.' bertambah' }}</strong></div>
                <div class="detail-wide"><span>Catatan</span><p>{{ $directPurchase->note ?: 'Tidak ada catatan.' }}</p></div>
            </div>
            @if ($directPurchase->evidence_path)
                <a class="button button-secondary" href="{{ route(auth()->user()->role === 'operation_manager' ? 'manager.direct-purchases.evidence' : 'operational.direct-purchases.evidence', $directPurchase) }}">Unduh Bukti Pembelian</a>
            @else
                <p class="page-footnote">Bukti pembelian tidak dilampirkan.</p>
            @endif
        </section>
    </main>
</div>
@if (auth()->user()->role !== 'operation_manager')
    <script>
        const menuButton = document.querySelector('.mobile-menu');
        const sidebar = document.getElementById('app-sidebar');
        menuButton?.addEventListener('click', () => {
            const isOpen = sidebar.classList.toggle('sidebar-open');
            menuButton.setAttribute('aria-expanded', String(isOpen));
        });
    </script>
@endif
</body>
</html>