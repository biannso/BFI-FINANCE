<!doctype html>
<html lang="id">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Laporan Pengadaan | BFI Finance</title><link rel="stylesheet" href="{{ asset('css/operational.css') }}"><link rel="stylesheet" href="{{ asset('css/modules.css') }}"></head>
<body class="operational-page manager-page">
    @include('partials.manager-sidebar', ['active' => 'procurement'])
    <div class="workspace">
        @include('partials.manager-topbar')
        <main class="content">
            <div class="breadcrumbs"><span>Laporan</span><span class="crumb-separator">/</span><strong>Laporan Pengadaan</strong></div>
            <div class="page-heading"><div><p class="eyebrow">LAPORAN · OPERATIONAL MANAGER</p><h1>Laporan Pengadaan</h1><p class="page-subtitle">Tinjau kebutuhan yang diajukan dan status persetujuannya berdasarkan periode.</p></div></div>
            <form method="GET" action="{{ route('manager.reports.procurement') }}" class="panel filter-panel">
                <div class="filter-panel-title"><div><h2>Filter Laporan</h2><p>Periode mengacu pada tanggal pengajuan. Estimasi biaya belum tersedia pada data kebutuhan.</p></div></div>
                <div class="filter-grid report-filter-grid">
                    <label class="field"><span>Tanggal awal pengajuan</span><input type="date" name="start_date" value="{{ $range['startDate'] }}"></label>
                    <label class="field"><span>Tanggal akhir pengajuan</span><input type="date" name="end_date" value="{{ $range['endDate'] }}"></label>
                    <label class="field"><span>Status persetujuan</span><select name="status"><option value="all" @selected($filters['status'] === 'all')>Semua status</option><option value="submitted" @selected($filters['status'] === 'submitted')>Menunggu persetujuan</option><option value="approved" @selected($filters['status'] === 'approved')>Disetujui</option><option value="rejected" @selected($filters['status'] === 'rejected')>Ditolak</option></select></label>
                    <label class="field"><span>Cari pengajuan atau pengaju</span><input name="search" value="{{ $filters['search'] }}" placeholder="Nomor atau nama pengaju"></label>
                    <div class="filter-actions"><a class="button button-secondary" href="{{ route('manager.reports.procurement') }}">Reset</a><button class="button button-primary" type="submit">Tampilkan Laporan</button></div>
                </div>
            </form>
            <section class="report-results">
                <div class="report-title-row"><div><h2>Hasil Laporan</h2><p>{{ \Illuminate\Support\Carbon::parse($range['startDate'])->translatedFormat('j F Y') }} – {{ \Illuminate\Support\Carbon::parse($range['endDate'])->translatedFormat('j F Y') }} · {{ $summary['total'] }} pengajuan</p></div><a class="button button-secondary" href="{{ route('manager.reports.procurement.export', array_merge(['start_date' => $range['startDate'], 'end_date' => $range['endDate']], $filters)) }}">Unduh CSV <span>↓</span></a></div>
                <div class="summary-grid report-summary-grid">
                    <article class="summary-card"><p>Total Pengajuan</p><strong>{{ number_format($summary['total'], 0, ',', '.') }}</strong><small>Setiap pengajuan dihitung satu kali</small></article>
                    <article class="summary-card"><p>Menunggu Persetujuan</p><strong>{{ number_format($summary['submitted'], 0, ',', '.') }}</strong><small>Belum diputuskan</small></article>
                    <article class="summary-card"><p>Disetujui</p><strong>{{ number_format($summary['approved'], 0, ',', '.') }}</strong><small>Siap ditindaklanjuti</small></article>
                    <article class="summary-card"><p>Ditolak</p><strong>{{ number_format($summary['rejected'], 0, ',', '.') }}</strong><small>Memiliki keputusan manager</small></article>
                </div>
                <article class="panel manager-recent-panel report-table-panel">
                    <div class="panel-heading"><div><h2>Daftar Pengajuan</h2><p>Rincian barang dan status terbaru pada filter aktif.</p></div></div>
                    @if ($requests->isNotEmpty())
                        <div class="table-scroll"><table class="data-table approvals-table"><thead><tr><th>Nomor</th><th>Tanggal</th><th>Nama Pengaju</th><th>Unit Asal</th><th>Barang</th><th>Jumlah</th><th>Status</th><th></th></tr></thead><tbody>
                            @foreach ($requests as $need)
                                <tr><td class="request-number">KBT-{{ $need->created_at->format('Y') }}-{{ str_pad((string) $need->id, 5, '0', STR_PAD_LEFT) }}</td><td>{{ $need->created_at->format('d M Y') }}</td><td>{{ $need->user->name }}</td><td>{{ $need->department }}</td><td>{{ $need->items->pluck('item_name')->take(2)->implode(', ') }}{{ $need->items->count() > 2 ? ' +' . ($need->items->count() - 2) . ' lainnya' : '' }}</td><td>{{ $need->items->sum('quantity') }} unit</td><td><span class="status-pill status-{{ $need->status }}">{{ ['submitted' => 'Menunggu persetujuan', 'approved' => 'Disetujui', 'rejected' => 'Ditolak'][$need->status] ?? ucfirst($need->status) }}</span></td><td><a class="text-link" href="{{ route('manager.approvals.show', $need) }}">Detail</a></td></tr>
                            @endforeach
                        </tbody></table></div>
                        <div class="pagination-wrap">{{ $requests->links() }}</div>
                    @else
                        <div class="empty-state manager-empty"><span class="empty-icon">▥</span><strong>Tidak ada pengajuan pada filter ini</strong><p>Ubah periode atau filter untuk melihat hasil lainnya.</p></div>
                    @endif
                </article>
                <p class="report-disclosure">Laporan ini merangkum kebutuhan ATK dan keputusan persetujuan. Nilai estimasi atau pengeluaran aktual belum tersimpan di aplikasi, sehingga tidak dijumlahkan.</p>
            </section>
        </main>
    </div>
</body>
</html>
