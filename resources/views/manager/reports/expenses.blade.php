<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Laporan Pengeluaran | BFI Finance</title>
    <link rel="stylesheet" href="{{ asset('css/operational.css') }}">
    <link rel="stylesheet" href="{{ asset('css/modules.css') }}">
</head>
<body class="operational-page manager-page">
    @include('partials.manager-sidebar', ['active' => 'expenses'])

    <div class="workspace">
        @include('partials.manager-topbar')

        <main class="content expense-report-content">
            <div class="page-heading">
                <div>
                    <p class="eyebrow">LAPORAN · OPERATIONAL MANAGER</p>
                    <h1>Laporan Pengeluaran</h1>
                    <p class="page-subtitle">Pengeluaran aktual dari barang yang telah diterima dan pembelian langsung.</p>
                </div>
                <a class="button button-secondary" href="{{ route('manager.reports.expenses.export', ['start_date' => $range['startDate'], 'end_date' => $range['endDate']]) }}">Unduh CSV</a>
            </div>

            <form method="GET" action="{{ route('manager.reports.expenses') }}" class="panel filter-panel expense-filter-panel">
                <div class="filter-grid expense-filter-grid">
                    <label class="field">
                        <span>Tanggal awal</span>
                        <input type="date" name="start_date" value="{{ $range['startDate'] }}">
                    </label>
                    <label class="field">
                        <span>Tanggal akhir</span>
                        <input type="date" name="end_date" value="{{ $range['endDate'] }}">
                    </label>
                    <div class="filter-actions">
                        <a class="button button-secondary" href="{{ route('manager.reports.expenses') }}">Reset</a>
                        <button class="button button-primary" type="submit">Terapkan</button>
                    </div>
                </div>
            </form>

            <section class="summary-grid expense-summary-grid" aria-label="Ringkasan pengeluaran">
                <article class="summary-card">
                    <p>Total aktual</p>
                    <strong>Rp {{ number_format($total, 0, ',', '.') }}</strong>
                </article>
                <article class="summary-card">
                    <p>Pengadaan rutin</p>
                    <strong>Rp {{ number_format($procurementTotal, 0, ',', '.') }}</strong>
                </article>
                <article class="summary-card">
                    <p>Pembelian langsung</p>
                    <strong>Rp {{ number_format($directTotal, 0, ',', '.') }}</strong>
                </article>
                <article class="summary-card">
                    <p>Transaksi</p>
                    <strong>{{ $transactionCount }}</strong>
                </article>
            </section>

            <section class="panel expense-history-panel">
                <div class="panel-heading">
                    <div>
                        <h2>Riwayat Pembelian Langsung</h2>
                        <p>Transaksi pada periode {{ \Illuminate\Support\Carbon::parse($range['startDate'])->translatedFormat('j F Y') }}–{{ \Illuminate\Support\Carbon::parse($range['endDate'])->translatedFormat('j F Y') }}</p>
                    </div>
                </div>

                <div class="table-scroll">
                    <table class="data-table expense-history-table">
                        <thead>
                            <tr>
                                <th>Tanggal</th>
                                <th>Nomor</th>
                                <th>Barang</th>
                                <th>Pencatat</th>
                                <th>Nilai</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($directPurchases as $purchase)
                                <tr>
                                    <td>{{ $purchase->purchased_on->format('d M Y') }}</td>
                                    <td class="asset-code-cell">{{ $purchase->purchase_number }}</td>
                                    <td>{{ $purchase->item_name }}</td>
                                    <td>{{ $purchase->creator->name }}</td>
                                    <td class="asset-value-cell">Rp {{ number_format((float) $purchase->total_amount, 0, ',', '.') }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5">
                                        <div class="asset-empty-state">
                                            <strong>Tidak ada pembelian langsung pada periode ini</strong>
                                            <span>Ubah rentang tanggal untuk melihat transaksi lain.</span>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        </main>
    </div>
</body>
</html>
