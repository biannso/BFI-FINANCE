<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Detail Pengadaan | BFI Finance</title>
    <link rel="stylesheet" href="{{ asset('css/operational.css') }}">
    <link rel="stylesheet" href="{{ asset('css/modules.css') }}">
</head>
<body class="operational-page manager-page">
    @include('partials.manager-sidebar', ['active' => 'procurement-approvals'])
    <div class="workspace">
        @include('partials.manager-topbar')
        <main class="content">
            <div class="page-heading manager-heading">
                <div>
                    <p class="eyebrow">DETAIL PENGADAAN MANDIRI</p>
                    <h1>{{ $purchaseRequest->procurement_number }}</h1>
                    <p class="page-subtitle">Diajukan oleh {{ $purchaseRequest->submitter->name }} untuk {{ $purchaseRequest->vendor_display_name }} &middot; {{ $purchaseRequest->created_at->format('d M Y') }}</p>
                </div>
                <a class="button button-secondary" href="{{ route('manager.procurements.index') }}">Kembali ke Persetujuan Pengadaan</a>
            </div>

            @if (session('status'))
                <div class="notice notice-success" role="status">{{ session('status') }}</div>
            @endif

            <section class="panel procurement-detail-panel">
                <div class="procurement-detail-status">
                    <div><span class="detail-label">STATUS PENGAJUAN</span></div>
                    <span class="status-pill status-{{ $purchaseRequest->status }}">{{ [
                        'submitted' => 'Menunggu Persetujuan',
                        'approved' => 'Disetujui',
                        'revision' => 'Perlu Revisi',
                        'rejected' => 'Ditolak',
                        'forwarded' => 'Menunggu Pengiriman',
                        'shipped' => 'Sedang Dikirim',
                        'arrived' => 'Pesanan Sampai',
                        'completed' => 'Selesai Diterima',
                    ][$purchaseRequest->status] ?? ucfirst($purchaseRequest->status) }}</span>
                </div>

                <div class="table-scroll procurement-items-scroll">
                    <table class="data-table">
                        <thead><tr><th>Barang</th><th>Jumlah</th><th>Harga Satuan</th><th>Subtotal</th></tr></thead>
                        <tbody>
                            @foreach ($purchaseRequest->items as $item)
                                <tr>
                                    <td>{{ $item->item_name }}</td>
                                    <td>{{ number_format($item->quantity, 0, ',', '.') }} {{ $item->unit }}</td>
                                    <td>Rp {{ number_format((float) $item->unit_price, 0, ',', '.') }}</td>
                                    <td>Rp {{ number_format((float) $item->subtotal, 0, ',', '.') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot><tr><th colspan="3">Total Pengadaan</th><th>Rp {{ number_format((float) $purchaseRequest->total_amount, 0, ',', '.') }}</th></tr></tfoot>
                    </table>
                </div>

                <dl class="procurement-detail-meta">
                    <div><dt>Vendor</dt><dd>{{ $purchaseRequest->vendor_display_name }}</dd></div>
                    <div><dt>Diajukan oleh</dt><dd>{{ $purchaseRequest->submitter->name }}</dd></div>
                    <div><dt>Tanggal pengajuan</dt><dd>{{ $purchaseRequest->created_at->format('d M Y, H:i') }}</dd></div>
                    <div><dt>Alasan pengadaan</dt><dd>{{ $purchaseRequest->request_reason ?: 'Tidak dicantumkan.' }}</dd></div>
                    <div><dt>Catatan</dt><dd>{{ $purchaseRequest->note ?: 'Tidak ada catatan tambahan.' }}</dd></div>
                    @if ($purchaseRequest->decision_note)
                        <div><dt>Catatan keputusan</dt><dd>{{ $purchaseRequest->decision_note }}</dd></div>
                    @endif
                </dl>

                @if ($purchaseRequest->status === 'submitted')
                    <form method="POST" action="{{ route('manager.procurements.decision', $purchaseRequest) }}" class="form-panel procurement-decision-form">
                        @csrf
                        <label for="comment">Catatan keputusan <span>(wajib untuk penolakan)</span></label>
                        <textarea id="comment" name="comment" rows="3" maxlength="1000" placeholder="Tambahkan alasan jika pengajuan ditolak">{{ old('comment') }}</textarea>
                        @error('comment')<small class="field-error">{{ $message }}</small>@enderror
                        @error('decision')<small class="field-error">{{ $message }}</small>@enderror
                        <div class="form-actions">
                            <button class="button button-primary" name="decision" value="approved" type="submit">Setujui Pengadaan</button>
                            <button class="button button-danger" name="decision" value="rejected" type="submit">Tolak Pengadaan</button>
                        </div>
                    </form>
                @elseif ($purchaseRequest->status === 'approved')
                    <div class="notice notice-info procurement-next-step">Pengajuan disetujui. Operational Staff dapat meneruskan pesanan ke vendor.</div>
                @endif
            </section>

            <section class="panel procurement-history-panel">
                <div class="panel-heading"><div><h2>Riwayat Keputusan</h2><p>Catatan persetujuan dan perubahan status pengadaan.</p></div></div>
                @forelse ($purchaseRequest->approvalHistory as $history)
                    <article class="procurement-history-entry">
                        <span class="status-pill status-{{ $history->decision }}">{{ ['approved' => 'Disetujui', 'rejected' => 'Ditolak', 'revision' => 'Perlu Revisi'][$history->decision] ?? ucfirst($history->decision) }}</span>
                        <div><strong>{{ $history->manager->name }}</strong><small>{{ $history->created_at->format('d M Y, H:i') }}</small></div>
                        @if ($history->comment)<p>{{ $history->comment }}</p>@endif
                    </article>
                @empty
                    <p class="procurement-history-empty">Belum ada keputusan.</p>
                @endforelse
            </section>
        </main>
    </div>
</body>
</html>
