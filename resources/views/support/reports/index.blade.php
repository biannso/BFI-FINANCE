<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Laporan Stok | BFI Finance</title>
    <link rel="stylesheet" href="{{ asset('css/operational.css') }}">
    <link rel="stylesheet" href="{{ asset('css/modules.css') }}">
</head>
<body class="operational-page">
    @include('partials.operational-sidebar', ['active' => 'reports'])

    <div class="workspace">
        <header class="topbar">
            <div class="topbar-context">{{ auth()->user()->company_name ?: 'Operasional Cabang' }}</div>
            <div class="topbar-actions"><div class="user-profile"><span class="avatar">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</span><span class="user-copy"><strong>{{ auth()->user()->name }}</strong><small>Operational Staff</small></span></div><form method="POST" action="{{ route('logout') }}">@csrf<button class="logout-button" type="submit">Keluar</button></form></div>
        </header>

        <main class="content stock-report-content">
            <div class="page-heading">
                <div>
                    <p class="eyebrow">RINGKASAN PERSEDIAAN</p>
                    <h1>Laporan Stok ATK</h1>
                    <p class="page-subtitle">Posisi persediaan dan batas minimum barang aktif.</p>
                </div>
            </div>

            <section class="panel stock-report-panel">
                <form method="GET" class="filter-panel stock-report-filter-panel" role="search">
                    <div class="filter-grid stock-report-filters">
                        <label class="field">
                            <span>Cari barang</span>
                            <input name="search" value="{{ $search }}" placeholder="Kode atau nama barang">
                        </label>
                        <div class="filter-actions">
                            <a class="button button-secondary" href="{{ route('operational.reports.index') }}">Reset</a>
                            <button class="button button-primary" type="submit">Cari barang</button>
                        </div>
                    </div>
                </form>

                <div class="table-scroll">
                    <table class="data-table stock-report-table">
                        <thead>
                            <tr>
                                <th>Kode</th>
                                <th>Nama barang</th>
                                <th>Kategori</th>
                                <th>Stok tersedia</th>
                                <th>Batas minimum</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($items as $item)
                                <tr>
                                    <td>{{ $item->code }}</td>
                                    <td>{{ $item->name }}</td>
                                    <td>{{ $item->category }}</td>
                                    <td>{{ number_format($item->stock, 0, ',', '.') }} {{ $item->unit }}</td>
                                    <td>{{ number_format($item->minimum_stock, 0, ',', '.') }} {{ $item->unit }}</td>
                                    <td>
                                        @php($stockStatus = $item->stock === 0 ? 'Habis' : ($item->stock <= $item->minimum_stock ? 'Stok rendah' : 'Tersedia'))
                                        <span class="stock-status-badge {{ $item->stock === 0 ? 'stock-status-empty' : ($item->stock <= $item->minimum_stock ? 'stock-status-low' : 'stock-status-available') }}">{{ $stockStatus }}</span>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="6">Tidak ada barang yang cocok dengan pencarian.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($items->hasPages())
                    <div class="pagination-wrap">{{ $items->links() }}</div>
                @endif
            </section>
        </main>
    </div>
</body>
</html>
