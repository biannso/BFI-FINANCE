<aside class="sidebar" id="app-sidebar">
    <a class="sidebar-brand" href="{{ route('vendor.dashboard') }}" aria-label="BFI Finance"><img src="{{ asset('images/logo-bfi.webp') }}" alt="BFI Finance"></a>
    <p class="app-name">Portal Vendor BFI Finance</p>
    <span class="brand-rule"></span>
    <p class="nav-heading">PESANAN</p>
    <nav class="side-nav" aria-label="Navigasi Vendor">
        <a class="nav-link {{ ($active ?? '') === 'dashboard' ? 'active' : '' }}" href="{{ route('vendor.dashboard') }}"><span class="nav-icon">&#9635;</span>Dashboard Vendor</a>
        <a class="nav-link {{ ($active ?? '') === 'orders' ? 'active' : '' }}" href="{{ route('vendor.orders.index') }}"><span class="nav-icon">&#128203;</span>Daftar Pesanan</a>
    </nav>
    <div class="sidebar-bottom"><span>&copy; 2026 PT BFI Finance Indonesia Tbk.</span><span><i></i>Pesanan untuk akun vendor ini</span></div>
</aside>
