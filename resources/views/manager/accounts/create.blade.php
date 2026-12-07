<!doctype html>
<html lang="id">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Tambah Akun Pegawai | BFI Finance</title><link rel="stylesheet" href="{{ asset('css/operational.css') }}"></head>
<body class="operational-page manager-page">
    @include('partials.manager-sidebar', ['active' => 'access'])
    <div class="workspace">
        @include('partials.manager-topbar')
        <main class="content">
            <div class="breadcrumbs"><a href="{{ route('manager.accounts.index') }}">Manajemen Akun</a><span class="crumb-separator">/</span><strong>Tambah Akun</strong></div>
            <div class="page-heading"><div><p class="eyebrow">HAK AKSES · MANAJEMEN AKUN</p><h1>Tambah Akun Pegawai</h1><p class="page-subtitle">Masukkan identitas pegawai dan tetapkan satu role sesuai tanggung jawabnya.</p></div></div>
            @if ($errors->any())<div class="notice notice-error" role="alert"><span class="notice-icon">!</span><div><strong>Periksa kembali data yang diisi.</strong><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div></div>@endif
            <form class="panel employee-form" method="POST" action="{{ route('manager.accounts.store') }}">
                @csrf
                <section class="employee-form-section"><div class="section-heading"><span class="section-index">01</span><div><h2>Identitas Pegawai</h2><p>Gunakan username dan email yang belum terdaftar.</p></div></div>
                    <div class="form-fields employee-fields">
                        <label class="field"><span>Nama Lengkap <b>*</b></span><input name="name" value="{{ old('name') }}" maxlength="255" placeholder="Masukkan nama lengkap pegawai" required></label>
                        <label class="field"><span>Username <b>*</b></span><input name="username" value="{{ old('username') }}" minlength="3" maxlength="60" placeholder="Contoh: nama.pegawai" required>@error('username')<small class="field-error">{{ $message }}</small>@enderror</label>
                        <label class="field"><span>Email Pegawai <b>*</b></span><input type="email" name="email" value="{{ old('email') }}" maxlength="255" placeholder="nama@bfi.co.id" required>@error('email')<small class="field-error">{{ $message }}</small>@enderror</label>
                        <label class="field"><span>Cabang <b>*</b></span><input name="company_name" value="{{ old('company_name', auth()->user()->company_name) }}" maxlength="255" placeholder="Pilih atau masukkan nama cabang" required></label>
                    </div>
                </section>
                <section class="employee-form-section"><div class="section-heading"><span class="section-index">02</span><div><h2>Role Pegawai</h2><p>Pilih satu role sesuai tanggung jawab pegawai.</p></div></div>
                    <div class="role-choice-grid">
                        @foreach ($roles as $role)
                            <label class="role-choice"><input type="radio" name="role" value="{{ $role }}" @checked(old('role') === $role) required><span class="role-choice-content"><strong>{{ ['support_staff' => 'Support Staff', 'operational_staff' => 'Operational Staff', 'operation_manager' => 'Operational Manager'][$role] }}</strong><small>{{ ['support_staff' => 'Mengelola kebutuhan ATK sesuai kewenangannya.', 'operational_staff' => 'Mencatat kebutuhan dan mengelola aktivitas operasional.', 'operation_manager' => 'Mengelola pegawai, menyetujui pengajuan, dan memantau laporan.'][$role] }}</small></span></label>
                        @endforeach
                    </div>
                    <p class="form-inline-note">Role Vendor tidak tersedia pada formulir pegawai internal. Akun Vendor menggunakan alur pendaftaran terpisah.</p>
                </section>
                <section class="employee-form-section"><div class="section-heading"><span class="section-index">03</span><div><h2>Kata Sandi Awal</h2><p>Pegawai akan diminta mengganti kata sandi setelah login pertama.</p></div></div>
                    <div class="form-fields employee-fields"><label class="field"><span>Kata Sandi Awal <b>*</b></span><input type="password" name="password" minlength="10" autocomplete="new-password" placeholder="Minimal 10 karakter, huruf dan angka" required>@error('password')<small class="field-error">{{ $message }}</small>@enderror</label><label class="field"><span>Konfirmasi Kata Sandi <b>*</b></span><input type="password" name="password_confirmation" minlength="10" autocomplete="new-password" placeholder="Ulangi kata sandi awal" required></label></div>
                </section>
                <div class="form-footer"><p><b>*</b> Wajib diisi</p><div><a class="button button-secondary" href="{{ route('manager.accounts.index') }}">Batal</a><button class="button button-primary" type="submit">Buat Akun Pegawai</button></div></div>
            </form>
        </main>
    </div>
</body>
</html>
