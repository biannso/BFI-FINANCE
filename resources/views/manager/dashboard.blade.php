<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Dashboard Manager | BFI Finance</title><link rel="stylesheet" href="{{ asset('css/operational.css') }}">
</head>
<body class="operational-page manager-page">
    @include('partials.manager-sidebar', ['active' => 'dashboard'])
    <div class="workspace">
        @include('partials.manager-topbar')
        <main class="content">
            <div class="breadcrumbs"><span>Dashboard</span><span class="crumb-separator">/</span><strong>Ringkasan Operasional</strong></div>
            <div class="page-heading manager-heading">
                <div><p class="eyebrow">RUANG KERJA OPERATIONAL MANAGER</p><h1>Dashboard Ringkasan</h1><p class="page-subtitle">Pantau pengajuan dan tindak lanjut operasional {{ auth()->user()->company_name ?: 'cabang Anda' }}.</p></div>
                <form method="GET" action="{{ route('manager.dashboard') }}" class="period-filter"><label>Dari <input type="date" name="start_date" value="{{ $range['startDate'] }}"></label><label>Sampai <input type="date" name="end_date" value="{{ $range['endDate'] }}"></label><button class="button button-primary" type="submit">Terapkan</button></form>
            </div>
            <div class="summary-grid manager-summary-grid">
                <article class="summary-card"><div class="summary-icon icon-blue">▤</div><p>Total Pengajuan</p><strong>{{ number_format($requestCount, 0, ',', '.') }}</strong><small>Dalam periode terpilih</small></article>
                <article class="summary-card"><div class="summary-icon icon-amber">Rp</div><p>Pengeluaran Aktual</p><strong>Rp {{ number_format($totalExpense, 0, ',', '.') }}</strong><small>{{ number_format($expenseTransactionCount, 0, ',', '.') }} transaksi dalam periode</small></article>
                <article class="summary-card"><div class="summary-icon icon-green">▧</div><p>Total Aset Kantor</p><strong>{{ number_format($assetTotal, 0, ',', '.') }}</strong><small>Unit aset di cabang</small></article>
                <article class="summary-card"><div class="summary-icon icon-orange">!</div><p>Aset Perlu Perhatian</p><strong>{{ number_format($assetsNeedingAttention, 0, ',', '.') }}</strong><small>Unit perlu perbaikan atau rusak</small></article>
            </div>
            <section class="manager-panels">
                <article class="panel manager-panel">
                    <div class="panel-heading"><div><h2>Status Pengajuan</h2><p>Status pengajuan pada periode yang dipilih.</p></div><a class="text-link" href="{{ route('manager.approvals.index') }}">Buka persetujuan <span>→</span></a></div>
                    <div class="manager-stat-list"><div><span>Menunggu persetujuan</span><strong>{{ number_format($pendingCount, 0, ',', '.') }}</strong></div><div><span>Disetujui</span><strong>{{ number_format($approvedCount, 0, ',', '.') }}</strong></div><div><span>Ditolak</span><strong>{{ number_format($rejectedCount, 0, ',', '.') }}</strong></div></div>
                    <p class="panel-footnote">Setiap kebutuhan dihitung satu kali, termasuk yang memuat beberapa jenis barang.</p>
                </article>
                <article class="panel manager-panel data-availability-panel">
                    <div class="panel-heading"><div><h2>Komposisi Pengeluaran</h2><p>Nilai aktual tercatat, bukan estimasi pengajuan.</p></div></div>
                    <div class="manager-stat-list"><div><span>Pengadaan rutin</span><strong>Rp {{ number_format($routineExpense, 0, ',', '.') }}</strong></div><div><span>Pembelian langsung</span><strong>Rp {{ number_format($directExpense, 0, ',', '.') }}</strong></div><div><span>Total pengeluaran</span><strong>Rp {{ number_format($totalExpense, 0, ',', '.') }}</strong></div></div>
                    <p class="panel-footnote">Pengeluaran dihitung dari barang yang sudah diterima dan pembelian langsung pada periode terpilih.</p>
                    <a class="text-link" href="{{ route('manager.reports.expenses') }}">Lihat laporan pengeluaran <span>→</span></a>
                </article>
                <article class="panel manager-panel data-availability-panel">
                    <div class="panel-heading"><div><h2>Kondisi Aset Kantor</h2><p>Ringkasan kondisi aset cabang.</p></div></div>
                    <div class="manager-stat-list"><div><span>Kondisi baik</span><strong>{{ number_format((int) $assetConditions->get('good', 0), 0, ',', '.') }}</strong></div><div><span>Perlu perbaikan</span><strong>{{ number_format((int) $assetConditions->get('needs_repair', 0), 0, ',', '.') }}</strong></div><div><span>Rusak</span><strong>{{ number_format((int) $assetConditions->get('damaged', 0), 0, ',', '.') }}</strong></div><div><span>Afkir</span><strong>{{ number_format((int) $assetConditions->get('disposed', 0), 0, ',', '.') }}</strong></div></div>
                    <p class="panel-footnote">Data kondisi aset tidak mengikuti filter periode pengajuan.</p>
                </article>
                <article class="panel manager-panel data-availability-panel followup-manager-panel">
                    <div class="panel-heading"><div><h2>Perlu Tindak Lanjut</h2><p>Kondisi terbaru pengajuan pada cabang.</p></div></div>
                    <div class="availability-row"><span>Menunggu keputusan Manager</span><strong>{{ number_format($pendingCount, 0, ',', '.') }} pengajuan</strong></div>
                    <p class="panel-footnote">Periksa kebutuhan dan rinciannya sebelum memberikan keputusan.</p>
                    <a class="button button-primary" href="{{ route('manager.approvals.index') }}">Buka Persetujuan Pengajuan</a>
                </article>
            </section>
            <section class="panel manager-recent-panel">
                <div class="panel-heading"><div><h2>Pengajuan Terbaru</h2><p>Pengajuan dari Operational Staff di cabang yang sama.</p></div><a class="text-link" href="{{ route('manager.approvals.index') }}">Lihat semua <span>→</span></a></div>
                @if ($requests->isNotEmpty())
                    <div class="table-scroll"><table class="data-table"><thead><tr><th>Nomor Pengajuan</th><th>Tanggal</th><th>Nama Pengaju</th><th>Unit Asal</th><th>Jumlah Barang</th><th>Status</th><th></th></tr></thead><tbody>
                        @foreach ($requests as $need)
                            <tr><td class="request-number">KBT-{{ $need->created_at->format('Y') }}-{{ str_pad((string) $need->id, 5, '0', STR_PAD_LEFT) }}</td><td>{{ $need->created_at->format('d M Y') }}</td><td>{{ $need->user->name }}</td><td>{{ $need->department }}</td><td>{{ $need->items->sum('quantity') }} unit</td><td><span class="status-pill status-{{ $need->status }}">{{ ['submitted' => 'Menunggu persetujuan', 'approved' => 'Disetujui', 'rejected' => 'Ditolak'][$need->status] ?? ucfirst($need->status) }}</span></td><td><a class="text-link" href="{{ route('manager.approvals.show', $need) }}">Detail</a></td></tr>
                        @endforeach
                    </tbody></table></div>
                @else
                    <div class="empty-state manager-empty"><span class="empty-icon">▤</span><strong>Belum ada pengajuan pada periode ini</strong><p>Pengajuan Operational Staff akan tampil setelah dikirim.</p></div>
                @endif
            </section>
            <p class="page-footnote">Ringkasan menampilkan data pengajuan pada {{ auth()->user()->company_name ?: 'cabang Anda' }}.</p>
        </main>
    </div>
</body>
</html>
