<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Dashboard Operasional | BFI Finance</title>
    <link rel="stylesheet" href="{{ asset('css/operational.css') }}">
</head>
<body class="operational-page">
    @include('partials.operational-sidebar', ['active' => 'dashboard'])

    <div class="workspace">
        <header class="topbar">
            <button class="mobile-menu" type="button" aria-label="Buka menu" aria-expanded="false" aria-controls="app-sidebar">☰</button>
            <div class="topbar-context"><span class="context-mark">⌂</span><span>{{ auth()->user()->company_name ?: 'Operasional Cabang' }}</span></div>
            <div class="topbar-actions">
                <div class="user-profile">
                    <span class="avatar">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</span>
                    <span class="user-copy"><strong>{{ auth()->user()->name }}</strong><small>Operational Staff</small></span>
                </div>
                <form method="POST" action="{{ route('logout') }}">@csrf<button class="logout-button" type="submit">Keluar</button></form>
            </div>
        </header>

        <main class="content">
            <div class="breadcrumbs"><span>Dashboard</span><span class="crumb-separator">/</span><strong>Ringkasan Operasional</strong></div>
            <div class="page-heading">
                <div><p class="eyebrow">RUANG KERJA OPERATIONAL STAFF</p><h1>Dashboard Ringkasan</h1><p class="page-subtitle">Pantau kebutuhan ATK dan tindak lanjut operasional cabang Anda.</p></div>
                <a class="button button-primary" href="{{ route('needs.create') }}"><span class="button-plus">＋</span>Catat Kebutuhan</a>
            </div>

            @if (session('status'))
                <div class="notice notice-success" role="status"><span class="notice-icon">✓</span>{{ session('status') }}</div>
            @endif

            <section class="summary-grid" aria-label="Ringkasan kebutuhan ATK">
                <article class="summary-card"><div class="summary-icon icon-blue">▤</div><p>Total Kebutuhan</p><strong>{{ number_format($requestCount, 0, ',', '.') }}</strong><small>Seluruh kebutuhan yang dicatat</small></article>
                <article class="summary-card"><div class="summary-icon icon-amber">◷</div><p>Menunggu Pemeriksaan</p><strong>{{ number_format($pendingCount, 0, ',', '.') }}</strong><small>Perlu ditinjau oleh tim terkait</small></article>
                <article class="summary-card"><div class="summary-icon icon-green">▧</div><p>Rincian Barang</p><strong>{{ number_format($itemCount, 0, ',', '.') }}</strong><small>Total baris barang yang diajukan</small></article>
                <article class="summary-card summary-card-action"><div class="summary-icon icon-orange">＋</div><p>Mulai kebutuhan baru</p><strong class="action-title">Catat ATK</strong><small>Isi barang, jumlah, dan tanggal kebutuhan</small><a href="{{ route('needs.create') }}" aria-label="Catat kebutuhan ATK">Buat catatan <span>→</span></a></article>
            </section>

            <section class="content-grid">
                <article class="panel request-panel">
                    <div class="panel-heading"><div><h2>Kebutuhan Terbaru</h2><p>Daftar kebutuhan ATK yang terakhir Anda kirim.</p></div><a class="text-link" href="{{ route('needs.index') }}">Lihat semua <span>→</span></a></div>
                    @if ($requests->isNotEmpty())
                        <div class="table-scroll"><table class="data-table"><thead><tr><th>Nomor</th><th>Unit Asal</th><th>Tanggal Dibutuhkan</th><th>Barang</th><th>Status</th></tr></thead><tbody>
                            @foreach ($requests as $need)
                                <tr><td class="request-number">KB-{{ str_pad((string) $need->id, 5, '0', STR_PAD_LEFT) }}</td><td>{{ $need->department }}</td><td>{{ $need->required_on->format('d M Y') }}</td><td>{{ $need->items->sum('quantity') }} unit</td><td><span class="status-pill status-{{ $need->status }}">{{ $need->status === 'submitted' ? 'Menunggu pemeriksaan' : ucfirst($need->status) }}</span></td></tr>
                            @endforeach
                        </tbody></table></div>
                    @else
                        <div class="empty-state"><span class="empty-icon">▤</span><strong>Belum ada kebutuhan ATK</strong><p>Kebutuhan yang Anda catat akan muncul di sini.</p><a class="button button-secondary" href="{{ route('needs.create') }}">Catat kebutuhan pertama</a></div>
                    @endif
                </article>

                <article class="panel followup-panel">
                    <div class="panel-heading"><div><h2>Alur Kerja</h2><p>Langkah pengelolaan kebutuhan Anda.</p></div></div>
                    <ol class="workflow-list">
                        <li class="workflow-step done"><span class="step-number">1</span><div><strong>Catat kebutuhan ATK</strong><small>Isi rincian barang dan tanggal kebutuhan.</small></div></li>
                        <li class="workflow-step {{ $pendingCount > 0 ? 'current' : '' }}"><span class="step-number">2</span><div><strong>Pemeriksaan kebutuhan</strong><small>{{ $pendingCount > 0 ? 'Pengajuan Anda sedang menunggu pemeriksaan.' : 'Kebutuhan akan ditinjau setelah dikirim.' }}</small></div></li>
                        <li class="workflow-step"><span class="step-number">3</span><div><strong>Pengajuan pengadaan</strong><small>Pengadaan dilanjutkan setelah kebutuhan diperiksa.</small></div></li>
                    </ol>
                    <div class="workflow-note"><span>i</span><p>Periksa jumlah dan tanggal kebutuhan sebelum mengirim. Riwayat pengajuan tersedia di menu Kebutuhan ATK.</p></div>
                </article>
            </section>

            <p class="page-footnote">Ringkasan ini hanya menampilkan kebutuhan yang dicatat oleh akun Anda.</p>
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
