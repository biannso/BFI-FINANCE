<!doctype html>
<html lang="id">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Password Sementara | BFI Finance</title><link rel="stylesheet" href="{{ asset('css/operational.css') }}"></head>
<body class="operational-page manager-page">
    @include('partials.manager-sidebar', ['active' => 'access'])
    <div class="workspace">
        @include('partials.manager-topbar')
        <main class="content">
            <div class="breadcrumbs"><a href="{{ route('manager.accounts.index') }}">Hak Akses</a><span class="crumb-separator">/</span><strong>Password Sementara</strong></div>
            <section class="panel temporary-password-panel">
                <span class="temporary-success-icon">✓</span><p class="eyebrow">RESET PASSWORD BERHASIL</p><h1>Password sementara dibuat</h1>
                <p class="temporary-intro">Kredensial sementara untuk <strong>{{ $employee->name }}</strong> hanya ditampilkan pada halaman ini. Sampaikan melalui saluran yang aman.</p>
                <div class="temporary-password-box"><span>Password sementara</span><div><code id="temporary-password">{{ $temporaryPassword }}</code><button id="copy-password" type="button" class="button button-secondary">Salin</button></div></div>
                <div class="notice notice-info"><span class="notice-icon">i</span>Pegawai wajib mengganti password setelah login berikutnya. Akun: {{ $employee->email }}.</div>
                <div class="temporary-actions">
                    @if ($isOwnAccount)
                        <a class="button button-primary" href="{{ route('account.password.change') }}">Ganti Password Sekarang <span>→</span></a>
                    @else
                        <a class="button button-primary" href="{{ route('manager.accounts.index') }}">Selesai</a>
                    @endif
                </div>
            </section>
        </main>
    </div>
    <script>
        document.getElementById('copy-password')?.addEventListener('click', async (event) => {
            const password = document.getElementById('temporary-password').textContent.trim();
            try {
                await navigator.clipboard.writeText(password);
                event.currentTarget.textContent = 'Tersalin';
            } catch {
                const range = document.createRange();
                range.selectNodeContents(document.getElementById('temporary-password'));
                window.getSelection().removeAllRanges();
                window.getSelection().addRange(range);
                event.currentTarget.textContent = 'Pilih password';
            }
        });
    </script>
</body>
</html>
