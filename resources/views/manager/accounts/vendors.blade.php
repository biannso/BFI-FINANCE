<!doctype html>
<html lang="id">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Verifikasi Vendor | BFI Finance</title><link rel="stylesheet" href="{{ asset('css/operational.css') }}"></head>
<body class="operational-page manager-page">
    @include('partials.manager-sidebar', ['active' => 'vendors'])
    <div class="workspace">
        @include('partials.manager-topbar')
        <main class="content">
            <div class="breadcrumbs"><a href="{{ route('manager.accounts.index') }}">Hak Akses</a><span class="crumb-separator">/</span><strong>Verifikasi Vendor</strong></div>
            <div class="page-heading"><div><p class="eyebrow">HAK AKSES · AKUN EKSTERNAL</p><h1>Verifikasi Vendor</h1><p class="page-subtitle">Tinjau pendaftaran perusahaan Vendor sebelum akun dapat digunakan.</p></div><a class="button button-secondary" href="{{ route('manager.accounts.index') }}">Kembali ke Akun Pegawai</a></div>
            @if (session('status'))<div class="notice notice-success" role="status"><span class="notice-icon">✓</span>{{ session('status') }}</div>@endif
            @if ($errors->any())<div class="notice notice-error" role="alert"><span class="notice-icon">!</span><div><strong>Verifikasi belum dapat diselesaikan.</strong><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div></div>@endif
            <section class="vendor-review-summary"><span class="vendor-review-icon">♙</span><div><strong>{{ number_format($pendingVendorCount, 0, ',', '.') }} pendaftaran menunggu verifikasi</strong><p>Akun Vendor yang disetujui dapat login. Pendaftaran yang ditolak tetap tersimpan sebagai riwayat.</p></div></section>
            <section class="panel vendor-review-panel">
                <div class="panel-heading"><div><h2>Pendaftaran Vendor</h2><p>{{ $vendors->total() }} akun menunggu keputusan.</p></div></div>
                @if ($vendors->isNotEmpty())
                    <div class="table-scroll"><table class="data-table vendor-review-table"><thead><tr><th>Perusahaan</th><th>Username</th><th>Email</th><th>Tanggal Daftar</th><th>Status</th><th>Keputusan</th></tr></thead><tbody>
                        @foreach ($vendors as $vendor)
                            <tr><td class="account-name">{{ $vendor->company_name }}<small><span class="vendor-role-badge">VENDOR</span></small></td><td>{{ $vendor->username }}</td><td>{{ $vendor->email }}</td><td>{{ $vendor->created_at->format('d M Y, H:i') }}</td><td><span class="status-pill status-pending">Menunggu verifikasi</span></td><td><div class="vendor-decision-actions">
                                <form method="POST" action="{{ route('manager.accounts.vendors.review', $vendor) }}" onsubmit="return confirm('Setujui pendaftaran {{ $vendor->company_name }}?')">@csrf<input type="hidden" name="decision" value="approve"><button class="button button-small button-primary" type="submit">Setujui</button></form>
                                <details class="vendor-reject-details"><summary class="button button-small button-danger-outline">Tolak</summary><form method="POST" action="{{ route('manager.accounts.vendors.review', $vendor) }}">@csrf<input type="hidden" name="decision" value="reject"><label class="field"><span>Alasan penolakan <b>*</b></span><textarea name="review_note" rows="2" minlength="5" maxlength="1000" required placeholder="Jelaskan alasan penolakan"></textarea></label><button class="button button-danger" type="submit">Konfirmasi Penolakan</button></form></details>
                            </div></td></tr>
                        @endforeach
                    </tbody></table></div>
                    <div class="pagination-wrap">{{ $vendors->links() }}</div>
                @else
                    <div class="empty-state manager-empty"><span class="empty-icon">✓</span><strong>Tidak ada pendaftaran Vendor yang menunggu</strong><p>Pendaftaran baru akan muncul di halaman ini setelah Vendor mengirim formulir.</p></div>
                @endif
            </section>
        </main>
    </div>
</body>
</html>
