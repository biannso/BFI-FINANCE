<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Dashboard Operational Staff | BFI Finance</title>
    <link rel="stylesheet" href="{{ asset('css/operational.css') }}">
</head>
<body class="operational-page support-page">
    @include('partials.operational-sidebar', ['active' => 'dashboard'])

    <div class="workspace">
        <header class="topbar">
            <button class="mobile-menu" type="button" aria-label="Buka menu" aria-controls="app-sidebar" aria-expanded="false">&#9776;</button>
            <div class="topbar-context"><span class="context-mark">&#8962;</span>{{ auth()->user()->company_name ?: 'Operasional Cabang' }}</div>
            <div class="topbar-actions">
                <div class="user-profile"><span class="avatar">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</span><span class="user-copy"><strong>{{ auth()->user()->name }}</strong><small>Operational Staff</small></span></div>
                <form method="POST" action="{{ route('logout') }}">@csrf<button class="logout-button" type="submit">Keluar</button></form>
            </div>
        </header>

        <main class="content">
            <div class="breadcrumbs"><span>Dashboard</span><span class="crumb-separator">/</span><strong>Ringkasan Operasional</strong></div>
            <div class="page-heading">
                <div><p class="eyebrow">RUANG KERJA OPERATIONAL STAFF</p><h1>Dashboard Ringkasan</h1><p class="page-subtitle">Pantau kebutuhan Operational Staff di cabang Anda, kelola data ATK, dan tindak lanjuti pengadaan.</p></div>
                <a class="button button-primary" href="{{ route('support.inspections.index') }}">Periksa Kebutuhan</a>
            </div>

            @if (session('status'))
                <div class="notice notice-success" role="status"><span class="notice-icon">&#10003;</span>{{ session('status') }}</div>
            @endif

            <section class="summary-grid" aria-label="Ringkasan pekerjaan Operational Staff">
                <article class="summary-card"><div class="summary-icon icon-blue">&#9635;</div><p>Kebutuhan Cabang</p><strong>{{ number_format($requestCount, 0, ',', '.') }}</strong><small>Pengajuan Operational Staff</small></article>
                <article class="summary-card"><div class="summary-icon icon-amber">&#9711;</div><p>Perlu Diperiksa</p><strong>{{ number_format($pendingCount, 0, ',', '.') }}</strong><small>Menunggu atau perlu diperiksa ulang</small></article>
                <article class="summary-card"><div class="summary-icon icon-green">&#9638;</div><p>Barang ATK Aktif</p><strong>{{ number_format($itemCount, 0, ',', '.') }}</strong><small>{{ number_format($lowStockCount, 0, ',', '.') }} barang pada stok minimum</small></article>
                <article class="summary-card"><div class="summary-icon icon-orange">&#8599;</div><p>Pengadaan Cabang</p><strong>{{ number_format($purchaseRequestCount, 0, ',', '.') }}</strong><small>Pengajuan pengadaan tercatat</small></article>
            </section>

            <section class="support-shortcuts" aria-label="Akses cepat">
                <a class="support-shortcut" href="{{ route('support.inspections.index') }}"><span class="shortcut-icon">&#9711;</span><span><strong>Pemeriksaan Kebutuhan</strong><small>Tinjau dan catat hasil pemeriksaan kebutuhan cabang</small></span><b aria-hidden="true">&#8594;</b></a>
                <a class="support-shortcut" href="{{ route('support.procurement.index') }}"><span class="shortcut-icon">&#8599;</span><span><strong>Pengajuan Pengadaan</strong><small>Lihat kebutuhan yang siap diajukan dan pengadaan terkirim</small></span><b aria-hidden="true">&#8594;</b></a>
                <a class="support-shortcut" href="{{ route('support.items.index') }}"><span class="shortcut-icon">&#9638;</span><span><strong>Data Barang ATK</strong><small>Kelola katalog barang dan status ketersediaan</small></span><b aria-hidden="true">&#8594;</b></a>
            </section>

            <section class="panel request-panel support-latest-panel">
                <div class="panel-heading"><div><h2>Kebutuhan Terbaru Cabang</h2><p>Kebutuhan dari Operational Staff yang perlu dipantau atau sudah diperiksa.</p></div><a class="text-link" href="{{ route('support.inspections.index') }}">Buka pemeriksaan <span>&#8594;</span></a></div>
                @if ($requests->isNotEmpty())
                    <div class="table-scroll"><table class="data-table support-inspection-table"><thead><tr><th>Nomor</th><th>Tanggal</th><th>Pengaju</th><th>Unit</th><th>Status Pemeriksaan</th><th>Status Manager</th><th>Aksi</th></tr></thead><tbody>
                        @foreach ($requests as $need)
                            <tr>
                                <td class="request-number">KB-{{ str_pad((string) $need->id, 5, '0', STR_PAD_LEFT) }}</td><td>{{ $need->created_at->format('d M Y') }}</td><td>{{ $need->user->name }}</td><td>{{ $need->department }}</td>
                                <td><span class="status-pill status-{{ $need->inspection_status }}">{{ ['pending' => 'Belum diperiksa', 'checked' => 'Sudah diperiksa', 'needs_revision' => 'Perlu revisi'][$need->inspection_status] ?? $need->inspection_status }}</span></td>
                                <td><span class="status-pill status-{{ $need->status }}">{{ ['submitted' => 'Menunggu', 'approved' => 'Disetujui', 'rejected' => 'Ditolak'][$need->status] ?? $need->status }}</span></td>
                                <td><a class="button button-small button-secondary" href="{{ route('support.inspections.show', $need) }}">{{ in_array($need->inspection_status, ['pending', 'needs_revision'], true) ? 'Periksa' : 'Detail' }}</a></td>
                            </tr>
                        @endforeach
                    </tbody></table></div>
                @else
                    <div class="empty-state"><span class="empty-icon">&#9711;</span><strong>Belum ada kebutuhan dari Operational Staff</strong><p>Kebutuhan cabang akan muncul di sini untuk diperiksa.</p></div>
                @endif
            </section>
        </main>
    </div>

    <script>
        const supportMenuButton = document.querySelector('.mobile-menu');
        const supportSidebar = document.getElementById('app-sidebar');
        supportMenuButton?.addEventListener('click', () => {
            const isOpen = supportSidebar.classList.toggle('sidebar-open');
            supportMenuButton.setAttribute('aria-expanded', String(isOpen));
        });
    </script>
</body>
</html>
