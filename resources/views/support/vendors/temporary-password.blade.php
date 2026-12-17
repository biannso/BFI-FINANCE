<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Kredensial Vendor | BFI Finance</title>
    <link rel="stylesheet" href="{{ asset('css/operational.css') }}">
    <link rel="stylesheet" href="{{ asset('css/modules.css') }}">
</head>
<body class="operational-page">
    @include('partials.operational-sidebar', ['active' => 'vendors'])
    <div class="workspace">
        <header class="topbar"><button class="mobile-menu" type="button" aria-label="Buka menu" aria-controls="app-sidebar" aria-expanded="false">☰</button><div class="topbar-context">{{ auth()->user()->company_name ?: 'Operasional Cabang' }}</div><div class="topbar-actions"><div class="user-profile"><span class="avatar">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</span><span class="user-copy"><strong>{{ auth()->user()->name }}</strong><small>Operational Staff</small></span></div><form method="POST" action="{{ route('logout') }}">@csrf<button class="logout-button" type="submit">Keluar</button></form></div></header>
        <main class="content">
            <div class="breadcrumbs"><a href="{{ route('support.vendors.index') }}">Data Vendor</a><span class="crumb-separator">/</span><strong>Kredensial Vendor</strong></div>
            <section class="panel temporary-password-panel">
                <span class="temporary-success-icon">✓</span>
                <p class="eyebrow">{{ $credentialAction === 'reset' ? 'RESET PASSWORD BERHASIL' : 'AKUN VENDOR SIAP DIGUNAKAN' }}</p>
                <h1>{{ $credentialAction === 'reset' ? 'Kata sandi sementara dibuat' : 'Akun vendor berhasil dibuat' }}</h1>
                <p class="temporary-intro">Kredensial untuk <strong>{{ $vendor->name }}</strong> hanya ditampilkan pada halaman ini. Sampaikan melalui saluran yang aman.</p>
                <div class="temporary-password-box"><span>Email login</span><div><code>{{ $vendor->user?->email ?? $vendor->email }}</code></div><span>Username</span><div><code>{{ $vendor->user?->username }}</code></div><span>Kata sandi sementara</span><div><code id="temporary-password">{{ $temporaryPassword }}</code><button id="copy-password" type="button" class="button button-secondary">Salin</button></div></div>
                <div class="notice notice-info"><span class="notice-icon">i</span>Vendor wajib mengganti kata sandi setelah login berikutnya. Halaman ini tidak dapat dibuka kembali setelah sesi berakhir.</div>
                <div class="temporary-actions"><a class="button button-primary" href="{{ route('support.vendors.index') }}">Kembali ke Data Vendor</a></div>
            </section>
        </main>
    </div>
    <script>const b=document.querySelector('.mobile-menu'),s=document.getElementById('app-sidebar');b?.addEventListener('click',()=>{const o=s.classList.toggle('sidebar-open');b.setAttribute('aria-expanded',String(o))});document.getElementById('copy-password')?.addEventListener('click',async event=>{const password=document.getElementById('temporary-password').textContent.trim();try{await navigator.clipboard.writeText(password);event.currentTarget.textContent='Tersalin'}catch{const range=document.createRange();range.selectNodeContents(document.getElementById('temporary-password'));window.getSelection().removeAllRanges();window.getSelection().addRange(range);event.currentTarget.textContent='Pilih kata sandi'}});</script>
</body>
</html>
