<aside class="sidebar" id="manager-sidebar">
    <a class="sidebar-brand" href="{{ route('manager.dashboard') }}" aria-label="BFI Finance — Dashboard"><img src="{{ asset('images/logo-bfi.webp') }}" alt="BFI Finance"></a>
    <p class="app-name">Pengelolaan Asset dan Alat Tulis Kantor</p>
    <span class="brand-rule"></span>
    <p class="nav-heading">PENGELOLAAN</p>
    <nav class="side-nav" aria-label="Navigasi Operational Manager">
        <a class="nav-link {{ ($active ?? '') === 'dashboard' ? 'active' : '' }}" href="{{ route('manager.dashboard') }}"><span class="nav-icon">▦</span>Dashboard</a>
        <a class="nav-link {{ ($active ?? '') === 'approvals' ? 'active' : '' }}" href="{{ route('manager.approvals.index') }}"><span class="nav-icon">☑</span>Persetujuan Kebutuhan ATK</a>
        <a class="nav-link {{ ($active ?? '') === 'procurement-approvals' ? 'active' : '' }}" href="{{ route('manager.procurements.index') }}"><span class="nav-icon">▤</span>Persetujuan Pengadaan Mandiri</a>
        <a class="nav-link {{ ($active ?? '') === 'vendors' ? 'active' : '' }}" href="{{ route('manager.accounts.vendors') }}"><span class="nav-icon">♙</span>Verifikasi Vendor @if (($pendingVendors ?? 0) > 0)<span class="nav-badge">{{ $pendingVendors }}</span>@endif</a>
        <p class="nav-heading nav-heading-spaced">LAPORAN</p>
        <a class="nav-link {{ ($active ?? '') === 'procurement' ? 'active' : '' }}" href="{{ route('manager.reports.procurement') }}"><span class="nav-icon">▥</span>Laporan Pengadaan</a>
        <a class="nav-link {{ ($active ?? '') === 'expenses' ? 'active' : '' }}" href="{{ route('manager.reports.expenses') }}"><span class="nav-icon">▤</span>Laporan Pengeluaran</a>
        <a class="nav-link {{ ($active ?? '') === 'assets' ? 'active' : '' }}" href="{{ route('manager.reports.assets') }}"><span class="nav-icon">▣</span>Laporan Aset</a>
        <a class="nav-link {{ ($active ?? '') === 'direct-purchases' ? 'active' : '' }}" href="{{ route('manager.direct-purchases.index') }}"><span class="nav-icon">＋</span>Riwayat Pembelian Langsung</a>
        <a class="nav-link" href="{{ route('operational.activity.index') }}"><span class="nav-icon">↻</span>Riwayat Aktivitas</a>
    </nav>
    <div class="sidebar-bottom"><span>© 2026 PT BFI Finance Indonesia Tbk.</span><span><i></i>Khusus pengguna berwenang</span></div>
</aside>
