<!doctype html>
<html lang="id">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Detail Pengajuan | BFI Finance</title><link rel="stylesheet" href="{{ asset('css/operational.css') }}"><link rel="stylesheet" href="{{ asset('css/modules.css') }}"></head>
<body class="operational-page manager-page">
    @include('partials.manager-sidebar', ['active' => 'approvals'])
    <div class="workspace">
        @include('partials.manager-topbar')
        <main class="content">
            <div class="breadcrumbs"><a href="{{ route('manager.approvals.index') }}">Persetujuan Pengajuan</a><span class="crumb-separator">/</span><strong>Detail Pengajuan</strong></div>
            <div class="page-heading"><div><p class="eyebrow">TINJAU PENGAJUAN</p><h1>Detail Pengajuan</h1><p class="page-subtitle">Periksa rincian kebutuhan sebelum memberikan keputusan.</p></div><a class="button button-secondary" href="{{ route('manager.approvals.index') }}">← Kembali</a></div>
            @if (session('status'))<div class="notice notice-success" role="status"><span class="notice-icon">✓</span>{{ session('status') }}</div>@endif
            @if ($errors->any())<div class="notice notice-error" role="alert"><span class="notice-icon">!</span><div><strong>Keputusan belum dapat disimpan.</strong><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div></div>@endif
            <section class="panel detail-panel">
                <div class="detail-heading"><div><span class="eyebrow">NOMOR PENGAJUAN</span><h2>KBT-{{ $needRequest->created_at->format('Y') }}-{{ str_pad((string) $needRequest->id, 5, '0', STR_PAD_LEFT) }}</h2></div><span class="status-pill status-{{ $needRequest->status }}">{{ ['submitted' => 'Menunggu persetujuan', 'approved' => 'Disetujui', 'rejected' => 'Ditolak'][$needRequest->status] ?? ucfirst($needRequest->status) }}</span></div>
                <div class="detail-grid">
                    <div><span>Nama pengaju</span><strong>{{ $needRequest->user->name }}</strong></div><div><span>Role pengaju</span><strong>Operational Staff</strong></div>
                    <div><span>Unit asal</span><strong>{{ $needRequest->department }}</strong></div><div><span>Cabang</span><strong>{{ $needRequest->user->company_name ?: '—' }}</strong></div>
                    <div><span>Tanggal pengajuan</span><strong>{{ $needRequest->created_at->format('d M Y, H:i') }}</strong></div><div><span>Tanggal kebutuhan</span><strong>{{ $needRequest->required_on->format('d M Y') }}</strong></div>
                    <div class="detail-wide"><span>Alasan kebutuhan</span><p>{{ $needRequest->reason }}</p></div>
                </div>
            </section>
            <section class="panel manager-recent-panel detail-items-panel">
                <div class="panel-heading"><div><h2>Rincian Barang</h2><p>Barang dan jumlah hanya-baca. Keputusan berlaku untuk seluruh pengajuan.</p></div></div>
                <div class="table-scroll"><table class="data-table"><thead><tr><th>No.</th><th>Nama Barang</th><th>Jumlah</th><th>Satuan</th><th>Catatan</th></tr></thead><tbody>
                    @foreach ($needRequest->items as $item)<tr><td>{{ $loop->iteration }}</td><td class="request-number">{{ $item->item_name }}</td><td>{{ number_format($item->quantity, 0, ',', '.') }}</td><td>{{ $item->unit }}</td><td>{{ $item->note ?: '—' }}</td></tr>@endforeach
                </tbody><tfoot><tr><th colspan="2">Total unit</th><th>{{ number_format($needRequest->items->sum('quantity'), 0, ',', '.') }}</th><th colspan="2">{{ $needRequest->items->count() }} jenis barang</th></tr></tfoot></table></div>
            </section>
            @if ($needRequest->status === 'submitted')
                <section class="panel decision-panel">
                    <div><h2>Keputusan Pengajuan</h2><p>Setujui seluruh kebutuhan atau tolak dengan alasan yang jelas.</p></div>
                    <form method="POST" action="{{ route('manager.approvals.approve', $needRequest) }}" class="decision-form">@csrf<label class="field"><span>Catatan persetujuan (opsional)</span><textarea name="manager_note" rows="2" maxlength="1000" placeholder="Tambahkan catatan untuk pengaju"></textarea></label><button class="button button-primary" type="submit" onclick="return confirm('Setujui seluruh pengajuan ini?')">Setujui Pengajuan</button></form>
                    <form method="POST" action="{{ route('manager.approvals.reject', $needRequest) }}" class="decision-form reject-form">@csrf<label class="field"><span>Alasan penolakan <b>*</b></span><textarea name="manager_note" rows="2" minlength="5" maxlength="1000" required placeholder="Jelaskan alasan pengajuan ditolak"></textarea></label><button class="button button-danger" type="submit" onclick="return confirm('Tolak seluruh pengajuan ini?')">Tolak Pengajuan</button></form>
                </section>
            @else
                <section class="panel decision-result"><div><span class="eyebrow">KEPUTUSAN MANAGER</span><h2>{{ $needRequest->status === 'approved' ? 'Pengajuan disetujui' : 'Pengajuan ditolak' }}</h2><p>{{ $needRequest->reviewed_at?->format('d M Y, H:i') }}@if ($needRequest->reviewer) · {{ $needRequest->reviewer->name }}@endif</p></div><div class="decision-note"><span>Catatan</span><p>{{ $needRequest->manager_note ?: 'Tidak ada catatan.' }}</p></div></section>
            @endif
        </main>
    </div>
</body>
</html>
