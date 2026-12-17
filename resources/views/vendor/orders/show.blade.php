<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Detail Pesanan | BFI Finance</title>
    <link rel="stylesheet" href="{{ asset('css/operational.css') }}">
    <link rel="stylesheet" href="{{ asset('css/modules.css') }}">
</head>
<body class="operational-page">
    @include('partials.vendor-sidebar', ['active' => 'orders'])
    <div class="workspace">
        <header class="topbar">
            <div class="topbar-context"><span class="context-mark">&#8962;</span>Portal Vendor</div>
            <div class="topbar-actions">
                <div class="user-profile"><span class="avatar">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</span><span class="user-copy"><strong>{{ auth()->user()->name }}</strong><small>Vendor</small></span></div>
                <form method="POST" action="{{ route('logout') }}">@csrf<button class="logout-button" type="submit">Keluar</button></form>
            </div>
        </header>
        <main class="content">
            <div class="breadcrumbs"><a href="{{ route('vendor.orders.index') }}">Daftar Pesanan</a><span class="crumb-separator">/</span><strong>Detail Pesanan</strong></div>
            <div class="page-heading">
                <div>
                    <p class="eyebrow">DETAIL PESANAN</p>
                    <h1>{{ $purchaseRequest->procurement_number ?: 'PNG-'.str_pad((string) $purchaseRequest->id, 5, '0', STR_PAD_LEFT) }}</h1>
                    <p class="page-subtitle">Informasi pesanan yang ditugaskan kepada {{ $purchaseRequest->vendor_display_name }}.</p>
                </div>
                <a class="button button-secondary" href="{{ route('vendor.orders.index') }}">Kembali</a>
            </div>

            <section class="panel detail-panel vendor-order-detail">
                @if (session('status'))<div class="notice notice-success" role="status">{{ session('status') }}</div>@endif
                <div class="detail-heading vendor-order-status">
                    <div><span class="eyebrow">STATUS PESANAN</span><h2>{{ ['forwarded' => 'Menunggu pengiriman', 'shipped' => 'Sedang dikirim', 'arrived' => 'Pesanan sampai', 'completed' => 'Selesai diterima'][$purchaseRequest->status] ?? $purchaseRequest->status }}</h2></div>
                    <span class="status-pill status-{{ $purchaseRequest->status }}">{{ ['forwarded' => 'Perlu dikirim', 'shipped' => 'Dalam pengiriman', 'arrived' => 'Menunggu penerimaan', 'completed' => 'Selesai'][$purchaseRequest->status] ?? ucfirst($purchaseRequest->status) }}</span>
                </div>

                <div class="detail-grid vendor-order-meta">
                    <div><span>Vendor</span><strong>{{ $purchaseRequest->vendor_display_name }}</strong></div>
                    <div><span>Asal pengajuan</span><strong>{{ $purchaseRequest->need_request_id ? 'KB-'.str_pad((string) $purchaseRequest->need_request_id, 5, '0', STR_PAD_LEFT) : 'Pengajuan Operational' }}</strong></div>
                    <div><span>Tanggal pesanan</span><strong>{{ $purchaseRequest->forwarded_at?->format('d M Y, H:i') ?? $purchaseRequest->created_at->format('d M Y') }}</strong></div>
                    <div><span>Unit asal</span><strong>{{ $purchaseRequest->needRequest?->department ?? auth()->user()->company_name ?? '—' }}</strong></div>
                    <div class="detail-wide"><span>Catatan</span><p>{{ $purchaseRequest->note ?: 'Tidak ada catatan.' }}</p></div>
                </div>

                @if ($purchaseRequest->status === 'forwarded')
                    <div class="vendor-order-action"><div><strong>Pesanan siap dikirim?</strong><span>Konfirmasi setelah barang diserahkan untuk pengiriman ke cabang.</span></div><form method="POST" action="{{ route('vendor.orders.ship', $purchaseRequest) }}" onsubmit="return confirm('Tandai pesanan ini sedang dikirim ke cabang?')">@csrf<button class="button button-primary" type="submit">Kirim Pesanan</button></form></div>
                @elseif ($purchaseRequest->status === 'shipped')
                    <div class="vendor-order-action"><div><strong>Barang sudah sampai di cabang?</strong><span>Konfirmasi ini akan memberi tahu Operational Staff untuk mencatat penerimaan.</span></div><form method="POST" action="{{ route('vendor.orders.arrive', $purchaseRequest) }}">@csrf<button class="button button-primary" type="submit">Pesanan Sampai</button></form></div>
                @elseif ($purchaseRequest->status === 'arrived')
                    <div class="notice notice-success vendor-order-complete" role="status">Pesanan sudah ditandai sampai. Operational Staff akan mencatat penerimaan barang.</div>
                @elseif ($purchaseRequest->status === 'completed')
                    <div class="notice notice-info vendor-order-complete" role="status">Pesanan ini sudah selesai diterima oleh Operational Staff.</div>
                @endif

                <section class="vendor-order-items">
                    <div class="vendor-order-items-heading"><h2>Rincian Barang</h2><span>{{ $purchaseRequest->items->count() }} jenis barang</span></div>
                    <div class="table-scroll"><table class="data-table"><thead><tr><th>No.</th><th>Barang</th><th>Jumlah</th><th>Satuan</th><th>Harga Satuan</th><th>Subtotal</th></tr></thead><tbody>
                        @foreach ($purchaseRequest->items as $item)
                            <tr><td>{{ $loop->iteration }}</td><td>{{ $item->item_name }}</td><td>{{ number_format($item->quantity, 0, ',', '.') }}</td><td>{{ $item->unit }}</td><td>Rp {{ number_format((float) $item->unit_price, 0, ',', '.') }}</td><td>Rp {{ number_format((float) $item->subtotal, 0, ',', '.') }}</td></tr>
                        @endforeach
                    </tbody><tfoot><tr><th colspan="5">Total Pesanan</th><th>Rp {{ number_format((float) $purchaseRequest->total_amount, 0, ',', '.') }}</th></tr></tfoot></table></div>
                </section>
            </section>
        </main>
    </div>
</body>
</html>