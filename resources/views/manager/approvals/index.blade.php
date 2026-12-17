<!doctype html>
<html lang="id">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Persetujuan Pengajuan | BFI Finance</title><link rel="stylesheet" href="{{ asset('css/operational.css') }}"><link rel="stylesheet" href="{{ asset('css/modules.css') }}"></head>
<body class="operational-page manager-page">
    @include('partials.manager-sidebar', ['active' => 'approvals'])
    <div class="workspace">
        @include('partials.manager-topbar')
        <main class="content">
            <div class="breadcrumbs"><span>Pengadaan</span><span class="crumb-separator">/</span><strong>Persetujuan Pengajuan</strong></div>
            <div class="page-heading"><div><p class="eyebrow">PENGELOLAAN PENGAJUAN</p><h1>Persetujuan Pengajuan</h1><p class="page-subtitle">Tinjau kebutuhan ATK dari Operational Staff dan berikan keputusan sesuai kewenangan Anda.</p></div></div>
            <div class="notice notice-info" role="status">Pengajuan pengadaan mandiri dari Operational Staff ditinjau di halaman <a href="{{ route('manager.procurements.index') }}">Persetujuan Pengadaan Mandiri</a>.</div>
            @if (session('status'))<div class="notice notice-success" role="status"><span class="notice-icon">✓</span>{{ session('status') }}</div>@endif
            <section class="approval-counts"><a class="approval-count {{ $filters['status'] === 'submitted' ? 'selected' : '' }}" href="{{ route('manager.approvals.index', ['status' => 'submitted', 'start_date' => $range['startDate'], 'end_date' => $range['endDate'], 'search' => $filters['search']]) }}"><span>Menunggu persetujuan</span><strong>{{ number_format($counts['submitted'], 0, ',', '.') }}</strong></a><a class="approval-count {{ $filters['status'] === 'approved' ? 'selected' : '' }}" href="{{ route('manager.approvals.index', ['status' => 'approved', 'start_date' => $range['startDate'], 'end_date' => $range['endDate'], 'search' => $filters['search']]) }}"><span>Disetujui</span><strong>{{ number_format($counts['approved'], 0, ',', '.') }}</strong></a><a class="approval-count {{ $filters['status'] === 'rejected' ? 'selected' : '' }}" href="{{ route('manager.approvals.index', ['status' => 'rejected', 'start_date' => $range['startDate'], 'end_date' => $range['endDate'], 'search' => $filters['search']]) }}"><span>Ditolak</span><strong>{{ number_format($counts['rejected'], 0, ',', '.') }}</strong></a></section>
            <form method="GET" action="{{ route('manager.approvals.index') }}" class="panel filter-panel">
                <div class="filter-panel-title"><div><h2>Filter Pengajuan</h2><p>Periode menggunakan tanggal pengajuan.</p></div></div>
                <div class="filter-grid approval-filter-grid">
                    <label class="field"><span>Cari pengajuan</span><input name="search" value="{{ $filters['search'] }}" placeholder="Nomor atau nama pengaju"></label>
                    <label class="field"><span>Tanggal awal</span><input type="date" name="start_date" value="{{ $range['startDate'] }}"></label>
                    <label class="field"><span>Tanggal akhir</span><input type="date" name="end_date" value="{{ $range['endDate'] }}"></label>
                    <label class="field"><span>Status</span><select name="status"><option value="submitted" @selected($filters['status'] === 'submitted')>Menunggu persetujuan</option><option value="approved" @selected($filters['status'] === 'approved')>Disetujui</option><option value="rejected" @selected($filters['status'] === 'rejected')>Ditolak</option><option value="all" @selected($filters['status'] === 'all')>Semua status</option></select></label>
                    <div class="filter-actions"><a class="button button-secondary" href="{{ route('manager.approvals.index') }}">Reset</a><button class="button button-primary" type="submit">Tampilkan</button></div>
                </div>
            </form>
            <section class="panel manager-recent-panel approvals-table-panel">
                <div class="panel-heading"><div><h2>Daftar Pengajuan</h2><p>{{ $requests->total() }} pengajuan sesuai filter.</p></div></div>
                @if ($requests->isNotEmpty())
                    <div class="table-scroll"><table class="data-table approvals-table"><thead><tr><th>Nomor Pengajuan</th><th>Tanggal Pengajuan</th><th>Nama Pengaju</th><th>Unit Asal</th><th>Tanggal Kebutuhan</th><th>Jumlah Barang</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
                        @foreach ($requests as $need)
                            <tr><td class="request-number">KBT-{{ $need->created_at->format('Y') }}-{{ str_pad((string) $need->id, 5, '0', STR_PAD_LEFT) }}</td><td>{{ $need->created_at->format('d M Y') }}</td><td>{{ $need->user->name }}</td><td>{{ $need->department }}</td><td>{{ $need->required_on->format('d M Y') }}</td><td>{{ $need->items->sum('quantity') }} unit · {{ $need->items->count() }} jenis</td><td><span class="status-pill status-{{ $need->status }}">{{ ['submitted' => 'Menunggu persetujuan', 'approved' => 'Disetujui', 'rejected' => 'Ditolak'][$need->status] ?? ucfirst($need->status) }}</span></td><td><a class="button button-small button-secondary" href="{{ route('manager.approvals.show', $need) }}">Tinjau</a></td></tr>
                        @endforeach
                    </tbody></table></div>
                    <div class="pagination-wrap">{{ $requests->links() }}</div>
                @else
                    <div class="empty-state manager-empty"><span class="empty-icon">☑</span><strong>Tidak ada pengajuan pada filter ini</strong><p>Coba ubah periode, kata kunci, atau status.</p></div>
                @endif
            </section>
        </main>
    </div>
</body>
</html>
