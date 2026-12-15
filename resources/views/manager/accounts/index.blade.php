<!doctype html>
<html lang="id">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Hak Akses | BFI Finance</title><link rel="stylesheet" href="{{ asset('css/operational.css') }}"><link rel="stylesheet" href="{{ asset('css/modules.css') }}"></head>
<body class="operational-page manager-page">
    @include('partials.manager-sidebar', ['active' => 'access'])
    <div class="workspace">
        @include('partials.manager-topbar')
        <main class="content">
            <div class="breadcrumbs"><span>Manajemen Akun</span><span class="crumb-separator">/</span><strong>Daftar Akun</strong></div>
            <div class="page-heading"><div><p class="eyebrow">HAK AKSES</p><h1>Manajemen Akun Pegawai</h1><p class="page-subtitle">Kelola akun pegawai internal dan tetapkan role sesuai tanggung jawabnya.</p></div><div class="account-heading-actions"><a class="button button-secondary" href="{{ route('manager.accounts.vendors') }}">Verifikasi Vendor @if ($pendingVendorCount > 0)<span class="vendor-pending-count">{{ $pendingVendorCount }}</span>@endif</a><a class="button button-primary" href="{{ route('manager.accounts.create') }}"><span class="button-plus">＋</span>Tambah Akun Pegawai</a></div></div>
            @if (session('status'))<div class="notice notice-success" role="status"><span class="notice-icon">✓</span>{{ session('status') }}</div>@endif
            @if ($errors->any())<div class="notice notice-error" role="alert"><span class="notice-icon">!</span><div><strong>Aksi akun belum dapat diselesaikan.</strong><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div></div>@endif
            <section class="summary-grid account-summary-grid">
                <article class="summary-card"><p>Total Akun</p><strong>{{ number_format($totalAccounts, 0, ',', '.') }}</strong><small>Pegawai internal <a class="vendor-summary-link" href="{{ route('manager.accounts.vendors') }}">+ {{ number_format($pendingVendorCount, 0, ',', '.') }} Vendor menunggu</a></small></article>
                <article class="summary-card"><p>Support Staff</p><strong>{{ number_format($roleCounts['support_staff'], 0, ',', '.') }}</strong><small>Akun internal</small></article>
                <article class="summary-card"><p>Operational Staff</p><strong>{{ number_format($roleCounts['operational_staff'], 0, ',', '.') }}</strong><small>Akun internal</small></article>
                <article class="summary-card"><p>Operational Manager</p><strong>{{ number_format($roleCounts['operation_manager'], 0, ',', '.') }}</strong><small>Akun internal</small></article>
            </section>
            <form method="GET" action="{{ route('manager.accounts.index') }}" class="panel account-filter-panel">
                <label class="account-search"><span aria-hidden="true">⌕</span><input type="search" name="search" value="{{ $filters['search'] }}" placeholder="Cari nama, username, atau email"></label>
                <label class="field"><span class="sr-only">Filter role</span><select name="role"><option value="all" @selected($filters['role'] === 'all')>Semua Role</option><option value="support_staff" @selected($filters['role'] === 'support_staff')>Support Staff</option><option value="operational_staff" @selected($filters['role'] === 'operational_staff')>Operational Staff</option><option value="operation_manager" @selected($filters['role'] === 'operation_manager')>Operational Manager</option></select></label>
                <label class="field"><span class="sr-only">Filter status</span><select name="status"><option value="all" @selected($filters['status'] === 'all')>Semua Status</option><option value="active" @selected($filters['status'] === 'active')>Aktif</option><option value="inactive" @selected($filters['status'] === 'inactive')>Nonaktif</option><option value="pending" @selected($filters['status'] === 'pending')>Menunggu verifikasi</option><option value="suspended" @selected($filters['status'] === 'suspended')>Ditangguhkan</option></select></label>
                <div class="filter-actions"><a class="button button-secondary" href="{{ route('manager.accounts.index') }}">Reset</a><button class="button button-primary" type="submit">Terapkan</button></div>
            </form>
            <section class="panel account-table-panel">
                <div class="panel-heading"><div><h2>Daftar Akun Pegawai</h2><p>{{ $employees->total() }} akun ditemukan sesuai filter.</p></div></div>
                @if ($employees->isNotEmpty())
                    <div class="table-scroll"><table class="data-table account-table"><thead><tr><th>Nama Pegawai</th><th>Username</th><th>Email</th><th>Cabang</th><th>Role</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
                        @foreach ($employees as $employee)
                            <tr>
                                <td class="account-name">{{ $employee->name }}@if ($employee->id === auth()->id())<small>Akun Anda</small>@endif</td>
                                <td>{{ $employee->username }}</td><td>{{ $employee->email }}</td><td>{{ $employee->company_name ?: '—' }}</td>
                                <td><span class="role-pill role-{{ $employee->role }}">{{ ['support_staff' => 'Support Staff', 'operational_staff' => 'Operational Staff', 'operation_manager' => 'Operational Manager'][$employee->role] ?? $employee->role }}</span></td>
                                <td><span class="status-pill status-{{ $employee->status }}">{{ ['active' => 'Aktif', 'inactive' => 'Nonaktif', 'pending' => 'Menunggu', 'suspended' => 'Ditangguhkan'][$employee->status] ?? ucfirst($employee->status) }}</span>@if ($employee->password_reset_required)<small class="reset-required-label">Wajib ganti kata sandi</small>@endif</td>
                                <td><div class="account-actions"><a class="button button-small button-secondary" href="{{ route('manager.accounts.edit', $employee) }}">Edit</a>
                                    @if ($employee->status === 'active')
                                        <form method="POST" action="{{ route('manager.accounts.status', $employee) }}" onsubmit="return confirm('Nonaktifkan akun {{ $employee->name }}? Pegawai tidak dapat login dan sesi aktifnya dicabut.')">@csrf<input type="hidden" name="action" value="deactivate"><button class="button button-small button-danger-outline" type="submit">Nonaktifkan</button></form>
                                    @elseif ($employee->status === 'inactive')
                                        <form method="POST" action="{{ route('manager.accounts.status', $employee) }}" onsubmit="return confirm('Aktifkan kembali akun {{ $employee->name }}?')">@csrf<input type="hidden" name="action" value="activate"><button class="button button-small button-secondary" type="submit">Aktifkan</button></form>
                                    @endif
                                </div></td>
                            </tr>
                        @endforeach
                    </tbody></table></div>
                    <div class="pagination-wrap">{{ $employees->links() }}</div>
                @else
                    <div class="empty-state manager-empty"><span class="empty-icon">♙</span><strong>Tidak ada akun pegawai yang cocok</strong><p>Ubah filter atau buat akun pegawai baru.</p></div>
                @endif
                <p class="account-table-note">Akun Vendor memiliki pendaftaran dan verifikasi tersendiri. <a href="{{ route('manager.accounts.vendors') }}">Tinjau pendaftaran Vendor yang menunggu.</a> Penghapusan permanen tidak disediakan agar riwayat aktivitas tetap tersimpan.</p>
            </section>
            <section class="panel account-activity-panel">
                <div class="panel-heading"><div><h2>Riwayat Aktivitas Akun</h2><p>Perubahan akun dicatat untuk menjaga jejak audit.</p></div></div>
                @if ($activities->isNotEmpty())
                    <div class="table-scroll"><table class="data-table account-activity-table"><thead><tr><th>Waktu</th><th>Aksi</th><th>Akun Pegawai</th><th>Dilakukan Oleh</th><th>Perubahan</th></tr></thead><tbody>
                        @foreach ($activities as $activity)
                            <tr><td>{{ $activity->created_at->format('d M Y, H:i') }}</td><td>{{ ['created' => 'Akun dibuat', 'updated' => 'Data diperbarui', 'activated' => 'Akun diaktifkan', 'deactivated' => 'Akun dinonaktifkan', 'password_reset' => 'Password direset'][$activity->action] ?? $activity->action }}</td><td>{{ $activity->targetUser->name }} <small>{{ $activity->targetUser->username }}</small></td><td>{{ $activity->manager->name }}</td><td>@if (is_array($activity->changes)) @foreach ($activity->changes as $field => $change)<span class="audit-change">{{ str_replace('_', ' ', ucfirst($field)) }}@if (is_array($change) && array_key_exists('before', $change)) · {{ $change['before'] ?: '—' }} → {{ $change['after'] ?: '—' }}@else · {{ is_scalar($change) ? $change : 'Diperbarui' }}@endif</span>@endforeach @endif</td></tr>
                        @endforeach
                    </tbody></table></div>
                @else
                    <div class="empty-state audit-empty"><span class="empty-icon">◷</span><strong>Belum ada aktivitas akun</strong><p>Perubahan akun yang dibuat melalui Hak Akses akan dicatat di sini.</p></div>
                @endif
            </section>
        </main>
    </div>
</body>
</html>
