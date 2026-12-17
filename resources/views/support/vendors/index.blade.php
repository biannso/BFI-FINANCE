<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Data Vendor | BFI Finance</title>
    <link rel="stylesheet" href="{{ asset('css/operational.css') }}">
    <link rel="stylesheet" href="{{ asset('css/modules.css') }}">
</head>
<body class="operational-page">
    @include('partials.operational-sidebar', ['active' => 'vendors'])
    <div class="workspace">
        <header class="topbar">
            <button class="mobile-menu" type="button" aria-label="Buka menu" aria-controls="app-sidebar" aria-expanded="false">☰</button>
            <div class="topbar-context"><span class="context-mark">⌂</span>{{ auth()->user()->company_name ?: 'Operasional Cabang' }}</div>
            <div class="topbar-actions"><div class="user-profile"><span class="avatar">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</span><span class="user-copy"><strong>{{ auth()->user()->name }}</strong><small>Operational Staff</small></span></div><form method="POST" action="{{ route('logout') }}">@csrf<button class="logout-button" type="submit">Keluar</button></form></div>
        </header>
        <main class="content">
            <div class="breadcrumbs"><span>Pengelolaan</span><span class="crumb-separator">/</span><strong>Data Vendor</strong></div>
            <div class="page-heading"><div><p class="eyebrow">MASTER DATA</p><h1>Data Vendor</h1><p class="page-subtitle">Kelola vendor, akun login, dan akses pesanan pengadaan.</p></div><a class="button button-primary" href="{{ route('support.vendors.create') }}">Tambah Vendor</a></div>
            <div class="notice notice-info" role="note">Menghapus vendor mencabut akses loginnya. Riwayat transaksi tetap menyimpan nama vendor. Vendor dengan pesanan yang belum selesai harus diselesaikan atau dibatalkan sebelum dapat dihapus.</div>

            @if (session('status'))<div class="notice notice-success" role="status">{{ session('status') }}</div>@endif
            @if ($errors->any())<div class="notice notice-error" role="alert"><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif

            <form method="GET" action="{{ route('support.vendors.index') }}" class="panel filter-panel vendor-filter-panel">
                <div class="filter-grid">
                    <label class="field"><span>Cari vendor</span><input name="search" value="{{ $filters['search'] }}" placeholder="Nama, kode, email, atau username"></label>
                    <label class="field"><span>Status</span><select name="status"><option value="all" @selected($filters['status'] === 'all')>Semua vendor aktif/nonaktif</option><option value="active" @selected($filters['status'] === 'active')>Aktif</option><option value="pending" @selected($filters['status'] === 'pending')>Menunggu verifikasi</option><option value="inactive" @selected($filters['status'] === 'inactive')>Tidak aktif</option></select></label>
                    <div class="filter-actions"><a class="button button-secondary" href="{{ route('support.vendors.index') }}">Reset</a><button class="button button-primary" type="submit">Terapkan</button></div>
                </div>
            </form>

            <section class="panel request-panel vendor-list-panel">
                <div class="panel-heading"><div><h2>Daftar Vendor</h2><p>{{ number_format($vendors->total(), 0, ',', '.') }} vendor sesuai filter. Daftar ditampilkan 15 per halaman.</p></div></div>
                @if ($vendors->isNotEmpty())
                    <div class="table-scroll"><table class="data-table vendor-table"><thead><tr><th>Kode Vendor</th><th>Nama Vendor</th><th>Kontak</th><th>Email Login</th><th>Username</th><th>Telepon</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
                        @foreach ($vendors as $vendor)
                            <tr>
                                <td class="request-number">{{ $vendor->vendor_code }}</td>
                                <td>{{ $vendor->name }}</td>
                                <td>{{ $vendor->contact_person ?: '—' }}</td>
                                <td>{{ $vendor->user?->email ?: $vendor->email ?: 'Belum ada akun' }}</td>
                                <td>{{ $vendor->user?->username ?: '—' }}</td>
                                <td>{{ $vendor->phone ?: '—' }}</td>
                                <td><span class="status-pill status-{{ $vendor->status }}">{{ ['active' => 'Aktif', 'pending' => 'Menunggu verifikasi', 'inactive' => 'Tidak aktif'][$vendor->status] ?? $vendor->status }}</span></td>
                                <td><div class="vendor-actions">
                                        <a class="button button-small button-secondary" href="{{ route('support.vendors.edit', $vendor) }}">Edit</a>
                                        @if ($vendor->status === 'active' && $vendor->user?->status === 'active')
                                            <form method="POST" action="{{ route('support.vendors.reset-password', $vendor) }}" onsubmit="return confirm('Buat kata sandi sementara baru untuk vendor ini?')">@csrf<button class="button button-small button-secondary" type="submit">Reset Password</button></form>
                                        @endif
                                        @if (in_array($vendor->status, ['active', 'inactive'], true))
                                            <form method="POST" action="{{ route('support.vendors.toggle-status', $vendor) }}" onsubmit="return confirm('{{ $vendor->status === 'active' ? 'Nonaktifkan' : 'Aktifkan' }} vendor ini?')">@csrf<button class="button button-small {{ $vendor->status === 'active' ? 'button-danger-outline' : 'button-primary' }}" type="submit">{{ $vendor->status === 'active' ? 'Nonaktifkan' : 'Aktifkan' }}</button></form>
                                        @endif
                                        <form method="POST" action="{{ route('support.vendors.destroy', $vendor) }}" onsubmit="return confirm('Hapus permanen vendor {{ addslashes($vendor->name) }}? Akses login dicabut dan histori transaksi tetap disimpan.')">@csrf @method('DELETE')<button class="button button-small button-danger-outline" type="submit" aria-label="Hapus {{ $vendor->name }}">Hapus</button></form>
                                </div></td>
                            </tr>
                        @endforeach
                    </tbody></table></div>
                    <div class="pagination-wrap">{{ $vendors->links() }}</div>
                @else
                    <div class="empty-state"><strong>Belum ada data vendor</strong><p>Tambahkan vendor untuk membuat akun login dan menerima pesanan.</p></div>
                @endif
            </section>
        </main>
    </div>
    <script>const b=document.querySelector('.mobile-menu'),s=document.getElementById('app-sidebar');b?.addEventListener('click',()=>{const o=s.classList.toggle('sidebar-open');b.setAttribute('aria-expanded',String(o))});</script>
</body>
</html>
