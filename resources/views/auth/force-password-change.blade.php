<!doctype html>
<html lang="id">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Ganti Password | BFI Finance</title><link rel="stylesheet" href="{{ asset('css/operational.css') }}"></head>
<body class="password-change-page">
    <main class="password-change-card">
        <img src="{{ asset('images/logo-bfi.webp') }}" alt="BFI Finance" class="password-change-logo">
        <p class="eyebrow">KEAMANAN AKUN</p><h1>Ganti password sementara</h1>
        <p class="page-subtitle">Demi keamanan, buat password baru sebelum melanjutkan ke aplikasi.</p>
        @if ($errors->any())<div class="notice notice-error" role="alert"><span class="notice-icon">!</span><div><strong>Password belum dapat diperbarui.</strong><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div></div>@endif
        <form method="POST" action="{{ route('account.password.update') }}" class="password-change-form">
            @csrf @method('PUT')
            <label class="field"><span>Password sementara</span><input type="password" name="current_password" autocomplete="current-password" required></label>
            <label class="field"><span>Password baru</span><input type="password" name="password" minlength="10" autocomplete="new-password" required><small class="field-hint">Minimal 10 karakter, berisi huruf dan angka.</small></label>
            <label class="field"><span>Konfirmasi password baru</span><input type="password" name="password_confirmation" minlength="10" autocomplete="new-password" required></label>
            <button class="button button-primary" type="submit">Simpan Password Baru</button>
        </form>
        <form method="POST" action="{{ route('logout') }}" class="password-logout-form">@csrf<button type="submit">Keluar dari akun</button></form>
    </main>
</body>
</html>
