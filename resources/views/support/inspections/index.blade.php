<!doctype html>
<html lang="id">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Pemeriksaan Kebutuhan | BFI Finance</title><link rel="stylesheet" href="{{ asset('css/operational.css') }}"></head>
<body class="operational-page support-page">
@include('partials.operational-sidebar', ['active' => 'inspection'])
<div class="workspace">
    <header class="topbar"><button class="mobile-menu" type="button" aria-label="Buka menu" aria-controls="app-sidebar" aria-expanded="false">&#9776;</button><div class="topbar-context">{{ auth()->user()->company_name ?: 'Operasional Cabang' }}</div><div class="topbar-actions"><div class="user-profile"><span class="avatar">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</span><span class="user-copy"><strong>{{ auth()->user()->name }}</strong><small>Operational Staff</small></span></div><form method="POST" action="{{ route('logout') }}">@csrf<button class="logout-button" type="submit">Keluar</button></form></div></header>
    <main class="content">
        <div class="breadcrumbs"><a href="{{ route('dashboard') }}">Kebutuhan ATK</a><span class="crumb-separator">/</span><strong>Pemeriksaan Kebutuhan</strong></div>
        <div class="page-heading"><div><h1>Pemeriksaan Kebutuhan ATK</h1><p class="page-subtitle">Periksa kebutuhan setiap unit sebelum digunakan untuk menyusun pengajuan pengadaan.</p></div></div>
        @if (session('status'))<div class="notice notice-success" role="status">{{ session('status') }}</div>@endif
        @if ($errors->any())<div class="notice notice-error"><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
        <section class="panel support-inspection-panel">
            <nav class="inspection-tabs" aria-label="Status pemeriksaan">
                @foreach (['pending' => 'Belum Diperiksa', 'needs_revision' => 'Perlu Klarifikasi', 'checked' => 'Sudah Diperiksa'] as $status => $label)
                    <a class="inspection-tab {{ $activeStatus === $status ? 'active' : '' }}" href="{{ route('support.inspections.index', array_filter(['status' => $status, 'search' => $search, 'department' => $department, 'period' => $period])) }}">{{ $label }} <span>{{ $counts[$status] ?? 0 }}</span></a>
                @endforeach
            </nav>
            <form method="GET" class="inspection-filters">
                <input type="hidden" name="status" value="{{ $activeStatus }}">
                <label class="field inspection-search"><span>Cari kebutuhan</span><input type="search" name="search" value="{{ $search }}" placeholder="Cari nomor kebutuhan atau nama pencatat"></label>
                <label class="field"><span>Unit asal</span><select name="department"><option value="">Semua unit</option>@foreach ($departments as $unit)<option value="{{ $unit }}" @selected($department === $unit)>{{ $unit }}</option>@endforeach</select></label>
                <label class="field"><span>Periode pencatatan</span><input type="month" name="period" value="{{ $period }}"></label>
                <button class="button button-primary" type="submit">Tampilkan</button><a class="button button-secondary" href="{{ route('support.inspections.index', ['status' => $activeStatus]) }}">Reset</a>
            </form>
            <div class="table-scroll"><table class="data-table support-inspection-table"><thead><tr><th>Nomor kebutuhan</th><th>Tanggal pencatatan</th><th>Nama pencatat</th><th>Unit asal</th><th>Tanggal kebutuhan</th><th>Jumlah jenis barang</th><th>Status pemeriksaan</th><th>Aksi</th></tr></thead><tbody>
                @forelse ($requests as $need)
                    <tr><td class="request-number">KBT-{{ $need->created_at->format('Y') }}-{{ str_pad((string) $need->id, 5, '0', STR_PAD_LEFT) }}</td><td>{{ $need->created_at->format('d M Y') }}</td><td>{{ $need->user->name }}</td><td>{{ $need->department }}</td><td>{{ $need->required_on->format('d M Y') }}</td><td>{{ $need->items->count() }} jenis</td><td><span class="status-pill status-{{ $need->inspection_status }}">{{ ['pending' => 'Belum Diperiksa', 'needs_revision' => 'Perlu Klarifikasi', 'checked' => 'Sudah Diperiksa'][$need->inspection_status] ?? $need->inspection_status }}</span></td><td><a class="button button-small button-secondary" href="{{ route('support.inspections.show', $need) }}">{{ $activeStatus === 'pending' ? 'Periksa' : 'Lihat Detail' }}</a></td></tr>
                @empty
                    <tr><td colspan="8"><div class="empty-state"><strong>Tidak ada kebutuhan pada status ini</strong><p>Coba ubah filter atau pilih tab status lain.</p></div></td></tr>
                @endforelse
            </tbody></table></div>
            <div class="pagination-wrap">{{ $requests->links() }}</div>
        </section>
    </main>
</div>
<script>const b=document.querySelector('.mobile-menu'),s=document.getElementById('app-sidebar');b?.addEventListener('click',()=>{const o=s.classList.toggle('sidebar-open');b.setAttribute('aria-expanded',String(o))});</script>
</body></html>
