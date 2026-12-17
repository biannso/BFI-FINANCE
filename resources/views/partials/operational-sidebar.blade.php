<aside class="sidebar" id="app-sidebar">
    <a class="sidebar-brand" href="{{ auth()->user()->role === 'support_staff' ? route('dashboard.role', ['role' => 'support']) : route('dashboard') }}" aria-label="BFI Finance"><img src="{{ asset('images/logo-bfi.webp') }}" alt="BFI Finance"></a>
    <p class="app-name">Pengelolaan Asset dan Alat Tulis Kantor</p><span class="brand-rule"></span>
    @if (auth()->user()->role === 'support_staff')
        <p class="nav-heading">KEBUTUHAN ATK</p>
        <nav class="side-nav" aria-label="Navigasi Support Staff">
            <a class="nav-link {{ ($active ?? '') === 'dashboard' ? 'active' : '' }}" href="{{ route('dashboard.role', ['role' => 'support']) }}"><span class="nav-icon">&#9635;</span>Dashboard</a>
            <a class="nav-link {{ ($active ?? '') === 'needs' ? 'active' : '' }}" href="{{ route('needs.create') }}"><span class="nav-icon">&#128203;</span>Catat Kebutuhan ATK</a>
            <a class="nav-link submenu-link {{ ($active ?? '') === 'history' ? 'active' : '' }}" href="{{ route('needs.index') }}"><span class="nav-icon">&#128196;</span>Kebutuhan Saya</a>
        </nav>
    @else
        <p class="nav-heading">PENGELOLAAN</p>
        <nav class="side-nav" aria-label="Navigasi Operational Staff">
            <a class="nav-link {{ ($active ?? '') === 'dashboard' ? 'active' : '' }}" href="{{ route('dashboard') }}"><span class="nav-icon">&#9635;</span>Dashboard</a>
            <a class="nav-link {{ ($active ?? '') === 'inspection' ? 'active' : '' }}" href="{{ route('support.inspections.index') }}"><span class="nav-icon">&#128196;</span>Pemeriksaan Kebutuhan ATK</a>
            <a class="nav-link {{ ($active ?? '') === 'procurement' ? 'active' : '' }}" href="{{ route('operational.procurement.index') }}"><span class="nav-icon">&#128203;</span>Pengajuan Pengadaan</a>
            <a class="nav-link {{ ($active ?? '') === 'items' ? 'active' : '' }}" href="{{ route('support.items.index') }}"><span class="nav-icon">&#9638;</span>Data Barang ATK</a>
            <a class="nav-link {{ ($active ?? '') === 'receipts' ? 'active' : '' }}" href="{{ route('operational.receipts.index') }}"><span class="nav-icon">&#10003;</span>Penerimaan Barang</a>
            <a class="nav-link {{ ($active ?? '') === 'stock' ? 'active' : '' }}" href="{{ route('operational.stock.index') }}"><span class="nav-icon">&#8644;</span>Mutasi Stok</a>
            <a class="nav-link {{ ($active ?? '') === 'assets' ? 'active' : '' }}" href="{{ route('operational.assets.index') }}"><span class="nav-icon">&#9634;</span>Data Aset Kantor</a>
            <a class="nav-link {{ ($active ?? '') === 'vendors' ? 'active' : '' }}" href="{{ route('support.vendors.index') }}"><span class="nav-icon">&#9741;</span>Data Vendor</a>
            <a class="nav-link {{ ($active ?? '') === 'direct-purchases' ? 'active' : '' }}" href="{{ route('operational.direct-purchases.index') }}"><span class="nav-icon">&#10133;</span>Pembelian Langsung</a>
            <a class="nav-link {{ ($active ?? '') === 'reports' ? 'active' : '' }}" href="{{ route('operational.reports.index') }}"><span class="nav-icon">&#9636;</span>Laporan Stok</a>
            <a class="nav-link {{ ($active ?? '') === 'activity' ? 'active' : '' }}" href="{{ route('operational.activity.index') }}"><span class="nav-icon">&#8635;</span>Riwayat Aktivitas</a>
        </nav>
    @endif
    <div class="sidebar-bottom"><span>&copy; 2026 PT BFI Finance Indonesia Tbk.</span><span><i></i>Khusus pengguna berwenang</span></div>
</aside>
