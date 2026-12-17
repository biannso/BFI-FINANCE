<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Laporan Aset | BFI Finance</title>
    <link rel="stylesheet" href="{{ asset('css/operational.css') }}">
    <link rel="stylesheet" href="{{ asset('css/modules.css') }}">
</head>
<body class="operational-page manager-page">
    @include('partials.manager-sidebar', ['active' => 'assets'])
    <div class="workspace">
        @include('partials.manager-topbar')

        <main class="content asset-report-content">
            <div class="page-heading">
                <div>
                    <p class="eyebrow">PEMANTAUAN INVENTARIS</p>
                    <h1>Laporan Aset</h1>
                    <p class="page-subtitle">Daftar aset kantor beserta kondisi, lokasi, dan nilai perolehannya.</p>
                </div>
                <a class="button button-secondary" href="{{ route('manager.reports.assets.export', ['search' => $filters['search'], 'condition' => $filters['condition']]) }}">Unduh CSV</a>
            </div>

            <section class="summary-grid asset-summary-grid" aria-label="Ringkasan kondisi aset">
                <article class="summary-card">
                    <p>Total aset</p>
                    <strong>{{ $summary['total'] }}</strong>
                </article>
                <article class="summary-card summary-card-good">
                    <p>Kondisi baik</p>
                    <strong>{{ $summary['good'] }}</strong>
                </article>
                <article class="summary-card summary-card-repair">
                    <p>Perlu perbaikan</p>
                    <strong>{{ $summary['needs_repair'] }}</strong>
                </article>
                <article class="summary-card summary-card-damaged">
                    <p>Rusak</p>
                    <strong>{{ $summary['damaged'] }}</strong>
                </article>
            </section>

            <section class="panel asset-report-panel">
                <form method="GET" class="asset-filter-form" role="search">
                    <label class="field">
                        <span>Cari aset</span>
                        <input name="search" value="{{ $filters['search'] }}" placeholder="Kode, nama, atau lokasi">
                    </label>
                    <label class="field">
                        <span>Kondisi</span>
                        <select name="condition">
                            <option value="all" @selected($filters['condition'] === 'all')>Semua kondisi</option>
                            @foreach (['good' => 'Baik', 'needs_repair' => 'Perlu perbaikan', 'damaged' => 'Rusak', 'disposed' => 'Dihapus'] as $value => $label)
                                <option value="{{ $value }}" @selected($filters['condition'] === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </label>
                    <div class="asset-filter-actions">
                        <a class="button button-secondary" href="{{ route('manager.reports.assets') }}">Reset</a>
                        <button class="button button-primary" type="submit">Terapkan</button>
                    </div>
                </form>

                <div class="table-scroll">
                    <table class="data-table asset-report-table">
                        <thead>
                            <tr>
                                <th>Kode aset</th>
                                <th>Nama</th>
                                <th>Jumlah</th>
                                <th>Kategori</th>
                                <th>Lokasi</th>
                                <th>Kondisi</th>
                                <th>Tanggal perolehan</th>
                                <th>Nilai total</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($assets as $asset)
                                <tr>
                                    <td class="asset-code-cell">{{ $asset->asset_code }}</td>
                                    <td class="asset-name-cell">{{ $asset->name }}</td>
                                    <td>{{ number_format($asset->quantity, 0, ',', '.') }}</td>
                                    <td>{{ $asset->category ?: '—' }}</td>
                                    <td>{{ $asset->location ?: '—' }}</td>
                                    <td>
                                        <span class="asset-condition-badge asset-condition-{{ $asset->condition }}">
                                            {{ ['good' => 'Baik', 'needs_repair' => 'Perlu perbaikan', 'damaged' => 'Rusak', 'disposed' => 'Dihapus'][$asset->condition] }}
                                        </span>
                                    </td>
                                    <td>{{ $asset->acquired_on?->format('d M Y') ?: '—' }}</td>
                                    <td class="asset-value-cell">Rp {{ number_format((float) $asset->acquisition_value * $asset->quantity, 0, ',', '.') }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8">
                                        <div class="asset-empty-state">
                                            <strong>Tidak ada aset yang cocok</strong>
                                            <span>Coba ubah kata kunci atau pilih kondisi lain.</span>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($assets->hasPages())
                    <div class="pagination-wrap">{{ $assets->links() }}</div>
                @endif
            </section>
        </main>
    </div>
</body>
</html>
