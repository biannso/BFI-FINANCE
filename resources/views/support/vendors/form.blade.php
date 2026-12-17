<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $vendor->exists ? 'Edit' : 'Tambah' }} Vendor | BFI Finance</title>
    <link rel="stylesheet" href="{{ asset('css/operational.css') }}">
    <link rel="stylesheet" href="{{ asset('css/modules.css') }}">
</head>
<body class="operational-page">
    @include('partials.operational-sidebar', ['active' => 'vendors'])
    <div class="workspace">
        <header class="topbar"><button class="mobile-menu" type="button" aria-label="Buka menu" aria-controls="app-sidebar" aria-expanded="false">☰</button><div class="topbar-context"><span class="context-mark">⌂</span>{{ auth()->user()->company_name ?: 'Operasional Cabang' }}</div><div class="topbar-actions"><div class="user-profile"><span class="avatar">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</span><span class="user-copy"><strong>{{ auth()->user()->name }}</strong><small>Operational Staff</small></span></div><form method="POST" action="{{ route('logout') }}">@csrf<button class="logout-button" type="submit">Keluar</button></form></div></header>
        <main class="content">
            <div class="breadcrumbs"><a href="{{ route('support.vendors.index') }}">Data Vendor</a><span class="crumb-separator">/</span><strong>{{ $vendor->exists ? 'Edit Vendor' : 'Tambah Vendor' }}</strong></div>
            <div class="page-heading"><div><p class="eyebrow">MASTER DATA</p><h1>{{ $vendor->exists ? 'Edit Vendor' : 'Tambah Vendor' }}</h1><p class="page-subtitle">Kelola kontak vendor dan akses untuk masuk ke sistem pesanan.</p></div></div>

            @if ($errors->any())
                <div class="notice notice-error" role="alert"><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
            @endif

            <form method="POST" action="{{ $vendor->exists ? route('support.vendors.update', $vendor) : route('support.vendors.store') }}" class="panel form-panel vendor-form">
                @csrf
                @if ($vendor->exists) @method('PUT') @endif
                <section class="vendor-form-section">
                    <div class="vendor-form-heading"><span>01</span><div><h2>Informasi Vendor</h2><p>Data yang dipakai untuk kontak dan identifikasi pesanan.</p></div></div>
                    <div class="form-grid">
                        <label class="field"><span>Nama Vendor <b>*</b></span><input name="name" value="{{ old('name', $vendor->name) }}" maxlength="255" required></label>
                        <label class="field"><span>Nama Kontak</span><input name="contact_person" value="{{ old('contact_person', $vendor->contact_person) }}" maxlength="255"></label>
                        <label class="field"><span>Email untuk Login <b>*</b></span><input type="email" name="email" value="{{ old('email', $vendor->email) }}" maxlength="255" autocomplete="email" required><small>Email ini menjadi alamat login vendor.</small></label>
                        <label class="field"><span>Nomor Telepon</span><input name="phone" value="{{ old('phone', $vendor->phone) }}" maxlength="40" autocomplete="tel"></label>
                        <label class="field field-wide"><span>Alamat</span><textarea name="address" rows="3" maxlength="2000">{{ old('address', $vendor->address) }}</textarea></label>
                    </div>
                </section>

                <section class="vendor-form-section">
                    <div class="vendor-form-heading"><span>02</span><div><h2>Akun Login Vendor</h2><p>Vendor menggunakan email dan kata sandi ini untuk masuk ke halaman pesanan.</p></div></div>
                    @if ($hasLoginAccount)
                        <div class="vendor-account-existing"><strong>Akun login sudah terhubung</strong><span>{{ $vendor->user->email }} · Username: {{ $vendor->user->username }}</span><small>Gunakan tombol Reset Password di daftar vendor jika vendor lupa kata sandi.</small></div>
                        <label class="field vendor-username-field"><span>Username</span><input name="username" value="{{ old('username', $vendor->user->username) }}" minlength="3" maxlength="60" autocomplete="username" required></label>
                    @else
                        <div class="form-grid">
                            <label class="field"><span>Username <b>*</b></span><input name="username" value="{{ old('username') }}" minlength="3" maxlength="60" autocomplete="username" required><small>Huruf, angka, tanda hubung, dan garis bawah.</small></label>
                            <label class="field"><span>Kata Sandi Awal <b>*</b></span><input type="password" name="password" minlength="10" autocomplete="new-password" {{ $vendor->exists ? '' : 'required' }}><small>Minimal 10 karakter, berisi huruf dan angka.</small></label>
                            <label class="field"><span>Konfirmasi Kata Sandi <b>*</b></span><input type="password" name="password_confirmation" minlength="10" autocomplete="new-password" {{ $vendor->exists ? '' : 'required' }}></label>
                        </div>
                    @endif
                    @if ($hasLoginAccount)
                        <p class="vendor-password-hint">Perubahan data akun berlaku setelah disimpan. Kata sandi tidak dapat dilihat dari halaman ini.</p>
                    @else
                        <div class="notice notice-info vendor-account-notice"><span class="notice-icon">i</span>Akun vendor akan langsung aktif. Setelah login pertama, vendor wajib membuat kata sandi baru. Sampaikan kata sandi awal melalui saluran yang aman.</div>
                    @endif
                </section>

                <div class="form-footer"><a class="button button-secondary" href="{{ route('support.vendors.index') }}">Batal</a><button class="button button-primary" type="submit">{{ $vendor->exists ? 'Simpan Perubahan' : 'Simpan Vendor dan Akun' }}</button></div>
            </form>
        </main>
    </div>
    <script>const b=document.querySelector('.mobile-menu'),s=document.getElementById('app-sidebar');b?.addEventListener('click',()=>{const o=s.classList.toggle('sidebar-open');b.setAttribute('aria-expanded',String(o))});</script>
</body>
</html>
