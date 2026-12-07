<!doctype html>
<html lang="id">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Edit Akun Pegawai | BFI Finance</title><link rel="stylesheet" href="{{ asset('css/operational.css') }}"></head>
<body class="operational-page manager-page">
    @include('partials.manager-sidebar', ['active' => 'access'])
    <div class="workspace">
        @include('partials.manager-topbar')
        <main class="content">
            <div class="breadcrumbs"><a href="{{ route('manager.accounts.index') }}">Manajemen Akun</a><span class="crumb-separator">/</span><strong>Edit Akun</strong></div>
            <div class="page-heading"><div><p class="eyebrow">HAK AKSES · MANAJEMEN AKUN</p><h1>Edit Akun Pegawai</h1><p class="page-subtitle">Perbarui identitas, role, dan status akun pegawai.</p></div></div>
            @if ($errors->any())<div class="notice notice-error" role="alert"><span class="notice-icon">!</span><div><strong>Periksa kembali perubahan akun.</strong><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div></div>@endif
            <div class="panel employee-form">
            <form method="POST" action="{{ route('manager.accounts.update', $employee) }}">
                @csrf @method('PUT')
                <section class="employee-form-section"><div class="section-heading"><span class="section-index">01</span><div><h2>Identitas Pegawai</h2><p>Perubahan username atau email yang sudah digunakan akan ditolak.</p></div></div>
                    <div class="form-fields employee-fields">
                        <label class="field"><span>Nama Lengkap <b>*</b></span><input name="name" value="{{ old('name', $employee->name) }}" maxlength="255" required></label>
                        <label class="field"><span>Username <b>*</b></span><input name="username" value="{{ old('username', $employee->username) }}" minlength="3" maxlength="60" required></label>
                        <label class="field"><span>Email Pegawai <b>*</b></span><input type="email" name="email" value="{{ old('email', $employee->email) }}" maxlength="255" required></label>
                        <label class="field"><span>Cabang <b>*</b></span><input name="company_name" value="{{ old('company_name', $employee->company_name) }}" maxlength="255" required></label>
                    </div>
                </section>
                <section class="employee-form-section"><div class="section-heading"><span class="section-index">02</span><div><h2>Role Pegawai</h2><p>Role saat ini: {{ ['support_staff' => 'Support Staff', 'operational_staff' => 'Operational Staff', 'operation_manager' => 'Operational Manager'][$employee->role] }}. Pilih satu role.</p></div></div>
                    <div class="role-choice-grid">
                        @foreach ($roles as $role)
                            <label class="role-choice"><input type="radio" name="role" value="{{ $role }}" @checked(old('role', $employee->role) === $role) required><span class="role-choice-content"><strong>{{ ['support_staff' => 'Support Staff', 'operational_staff' => 'Operational Staff', 'operation_manager' => 'Operational Manager'][$role] }}</strong><small>{{ ['support_staff' => 'Mengelola kebutuhan ATK sesuai kewenangannya.', 'operational_staff' => 'Mencatat kebutuhan dan mengelola aktivitas operasional.', 'operation_manager' => 'Mengelola pegawai, menyetujui pengajuan, dan memantau laporan.'][$role] }}</small></span></label>
                        @endforeach
                    </div>
                </section>
                <section class="employee-form-section account-status-section"><div class="section-heading"><span class="section-index">03</span><div><h2>Status Akun</h2><p>Status saat ini: <strong>{{ $employee->status === 'active' ? 'Aktif · Pegawai dapat login ke sistem.' : 'Nonaktif · Pegawai tidak dapat login ke sistem.' }}</strong></p></div></div>
                    <p class="form-inline-note">Untuk mengubah status, gunakan aksi di bawah. Akun yang dinonaktifkan tidak dapat login; riwayat pengajuan dan aktivitas tetap tersimpan.</p>
                </section>
                <div class="form-footer"><p><b>*</b> Wajib diisi</p><div><a class="button button-secondary" href="{{ route('manager.accounts.index') }}">Batal</a><button class="button button-primary" type="submit">Simpan Perubahan</button></div></div>
            </form>
            <div class="account-edit-actions account-edit-actions-outside">
                @if ($employee->status === 'active')
                    <form method="POST" action="{{ route('manager.accounts.status', $employee) }}" onsubmit="return confirm('Nonaktifkan akun {{ $employee->name }}? Sesi login aktif akan dicabut.')">@csrf<input type="hidden" name="action" value="deactivate"><button class="button button-danger-outline" type="submit">Nonaktifkan Akun</button></form>
                    <form method="POST" action="{{ route('manager.accounts.password.reset', $employee) }}" onsubmit="return confirm('Buat kata sandi sementara baru untuk {{ $employee->name }}? Sesi login pegawai akan dicabut.')">@csrf<button class="button button-secondary" type="submit">Reset Password</button></form>
                @elseif ($employee->status === 'inactive')
                    <form method="POST" action="{{ route('manager.accounts.status', $employee) }}" onsubmit="return confirm('Aktifkan kembali akun {{ $employee->name }}?')">@csrf<input type="hidden" name="action" value="activate"><button class="button button-secondary" type="submit">Aktifkan Akun</button></form>
                @endif
            </div>
            </div>
        </main>
    </div>
</body>
</html>
