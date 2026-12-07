<!doctype html>
<html lang="id">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Dashboard Vendor | BFI Finance</title><link rel="stylesheet" href="{{ asset('css/operational.css') }}"></head>
<body class="operational-page">
    @include('partials.vendor-sidebar', ['active' => 'dashboard'])
    <div class="workspace">
        <header class="topbar"><div class="topbar-context"><span class="context-mark">&#8962;</span>Portal Vendor</div><div class="topbar-actions"><div class="user-profile"><span class="avatar">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</span><span class="user-copy"><strong>{{ auth()->user()->name }}</strong><small>Vendor</small></span></div><form method="POST" action="{{ route('logout') }}">@csrf<button class="logout-button" type="submit">Keluar</button></form></div></header>
        <main class="content">
            <div class="breadcrumbs"><span>Vendor</span><span class="crumb-separator">/</span><strong>Dashboard</strong></div>
            <div class="page-heading"><div><p class="eyebrow">RUANG KERJA VENDOR</p><h1>Dashboard Vendor</h1><p class="page-subtitle">Lihat pesanan pengadaan yang ditujukan kepada perusahaan Anda.</p></div><a class="button button-primary" href="{{ route('vendor.orders.index') }}">Lihat Pesanan</a></div>
            <section class="summary-grid"><article class="summary-card"><div class="summary-icon icon-blue">&#128203;</div><p>Total Pesanan</p><strong>{{ number_format($orderCount, 0, ',', '.') }}</strong><small>Pesanan yang diteruskan kepada Anda</small></article><article class="summary-card"><div class="summary-icon icon-green">Rp</div><p>Nilai Pesanan</p><strong>Rp {{ number_format((float) $totalValue, 0, ',', '.') }}</strong><small>Total nilai pesanan yang ditampilkan</small></article></section>
            <section class="panel request-panel"><div class="panel-heading"><div><h2>Pesanan Terbaru</h2><p>Pesanan hanya dapat dilihat oleh vendor yang ditugaskan.</p></div><a class="text-link" href="{{ route('vendor.orders.index') }}">Lihat semua <span>&#8594;</span></a></div>
                @if ($orders->isNotEmpty())<div class="table-scroll"><table class="data-table"><thead><tr><th>Nomor Pesanan</th><th>Tanggal</th><th>Unit</th><th>Jenis Barang</th><th>Total</th><th>Status</th><th></th></tr></thead><tbody>@foreach ($orders as $order)<tr><td class="request-number">{{ $order->procurement_number ?: 'PNG-'.str_pad((string) $order->id, 5, '0', STR_PAD_LEFT) }}</td><td>{{ $order->created_at->format('d M Y') }}</td><td>{{ $order->needRequest?->department ?? '—' }}</td><td>{{ $order->items->count() }}</td><td>Rp {{ number_format((float) $order->total_amount, 0, ',', '.') }}</td><td><span class="status-pill status-{{ $order->status }}">{{ $order->status === 'completed' ? 'Selesai diterima' : 'Diteruskan ke Vendor' }}</span></td><td><a class="text-link" href="{{ route('vendor.orders.show', $order) }}">Detail</a></td></tr>@endforeach</tbody></table></div><div class="pagination-wrap">{{ $orders->links() }}</div>@else<div class="empty-state"><span class="empty-icon">&#128203;</span><strong>Belum ada pesanan</strong><p>Pesanan yang diteruskan ke akun vendor Anda akan muncul di sini.</p></div>@endif
            </section>
        </main>
    </div>
</body></html>
