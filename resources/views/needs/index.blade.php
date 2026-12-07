<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Riwayat Kebutuhan ATK | BFI Finance</title>
    <link rel="stylesheet" href="{{ asset('css/operational.css') }}">
</head>
<body class="operational-page">
    @include('partials.operational-sidebar', ['active' => 'needs'])
    <div class="workspace">
        <header class="topbar">
            <button class="mobile-menu" type="button" aria-label="Buka menu" aria-expanded="false" aria-controls="app-sidebar">☰</button>
            <div class="topbar-context"><span class="context-mark">⌂</span><span>{{ auth()->user()->company_name ?: 'Operasional Cabang' }}</span></div>
            <div class="topbar-actions"><div class="user-profile"><span class="avatar">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</span><span class="user-copy"><strong>{{ auth()->user()->name }}</strong><small>{{ auth()->user()->role === 'support_staff' ? 'Support Staff' : 'Operational Staff' }}</small></span></div><form method="POST" action="{{ route('logout') }}">@csrf<button class="logout-button" type="submit">Keluar</button></form></div>
        </header>
        <main class="content">
            <div class="breadcrumbs"><a href="{{ route('dashboard') }}">Dashboard</a><span class="crumb-separator">/</span><strong>Kebutuhan ATK</strong></div>
            <div class="page-heading"><div><p class="eyebrow">PENGELOLAAN KEBUTUHAN</p><h1>Riwayat Kebutuhan ATK</h1><p class="page-subtitle">Lihat kebutuhan ATK yang pernah Anda catat.</p></div><a class="button button-primary" href="{{ route('needs.create') }}"><span class="button-plus">＋</span>Catat Kebutuhan</a></div>
            @if (session('status'))<div class="notice notice-success" role="status"><span class="notice-icon">✓</span>{{ session('status') }}</div>@endif
            <section class="panel history-panel">
                <div class="panel-heading"><div><h2>Daftar Kebutuhan</h2><p>{{ $requests->total() }} catatan kebutuhan</p></div></div>
                @if ($requests->isNotEmpty())
                    <div class="table-scroll"><table class="data-table"><thead><tr><th>Nomor</th><th>Unit Asal</th><th>Tanggal Dicatat</th><th>Tanggal Dibutuhkan</th><th>Jumlah Barang</th><th>Status</th></tr></thead><tbody>
                        @foreach ($requests as $need)
                            <tr><td class="request-number"><a href="{{ route('needs.show', $need) }}">KB-{{ str_pad((string) $need->id, 5, '0', STR_PAD_LEFT) }}</a></td><td>{{ $need->department }}</td><td>{{ $need->created_at->format('d M Y') }}</td><td>{{ $need->required_on->format('d M Y') }}</td><td>{{ $need->items->sum('quantity') }} unit · {{ $need->items->count() }} jenis</td><td><span class="status-pill status-{{ $need->status }}">{{ $need->status === 'submitted' ? 'Menunggu pemeriksaan' : ucfirst($need->status) }}</span></td></tr>
                        @endforeach
                    </tbody></table></div>
                    <div class="pagination-wrap">{{ $requests->links() }}</div>
                @else
                    <div class="empty-state"><span class="empty-icon">▤</span><strong>Belum ada riwayat kebutuhan</strong><p>Catatan yang Anda kirim akan ditampilkan di sini.</p><a class="button button-primary" href="{{ route('needs.create') }}">Catat Kebutuhan ATK</a></div>
                @endif
            </section>
        </main>
    </div>
    <script>
        const menuButton = document.querySelector('.mobile-menu');
        const sidebar = document.getElementById('app-sidebar');
        menuButton?.addEventListener('click', () => {
            const isOpen = sidebar.classList.toggle('sidebar-open');
            menuButton.setAttribute('aria-expanded', String(isOpen));
        });
    </script>
</body>
</html>
