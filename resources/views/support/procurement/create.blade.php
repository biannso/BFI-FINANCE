<!doctype html>
<html lang="id">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Buat Pesanan Pengadaan | BFI Finance</title><link rel="stylesheet" href="{{ asset('css/operational.css') }}"><link rel="stylesheet" href="{{ asset('css/modules.css') }}"></head>
<body class="operational-page support-page">
    @include('partials.operational-sidebar', ['active' => 'procurement'])
    <div class="workspace"><header class="topbar"><button class="mobile-menu" type="button" aria-label="Buka menu" aria-controls="app-sidebar" aria-expanded="false">☰</button><div class="topbar-context"><span class="context-mark">⌂</span>{{ auth()->user()->company_name ?: 'Operasional Cabang' }}</div><div class="topbar-actions"><div class="user-profile"><span class="avatar">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</span><span class="user-copy"><strong>{{ auth()->user()->name }}</strong><small>Operational Staff</small></span></div><form method="POST" action="{{ route('logout') }}">@csrf<button class="logout-button" type="submit">Keluar</button></form></div></header>
        <main class="content"><div class="breadcrumbs"><a href="{{ route('support.procurement.index') }}">Pengajuan Pengadaan</a><span class="crumb-separator">/</span><strong>Buat Pesanan</strong></div><div class="page-heading"><div><p class="eyebrow">PENGADAAN RUTIN</p><h1>Buat Pesanan Pengadaan</h1><p class="page-subtitle">Pilih satu vendor dan isi harga untuk setiap barang. Pesanan hanya dapat diteruskan setelah kebutuhan disetujui Manager.</p></div></div>
            @if ($errors->any())<div class="notice notice-error" role="alert"><strong>Pesanan belum dapat dikirim.</strong><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
            <form method="POST" action="{{ route('support.procurement.store', $needRequest) }}" class="panel form-panel">@csrf
                <div class="detail-heading"><div><span class="eyebrow">KEBUTUHAN YANG DISETUJUI</span><h2>KB-{{ str_pad((string) $needRequest->id, 5, '0', STR_PAD_LEFT) }}</h2></div><span class="status-pill status-approved">Disetujui Manager</span></div>
                <div class="detail-grid"><div><span>Pengaju</span><strong>{{ $needRequest->user->name }}</strong></div><div><span>Unit</span><strong>{{ $needRequest->department }}</strong></div><div><span>Tanggal kebutuhan</span><strong>{{ $needRequest->required_on->format('d M Y') }}</strong></div><div class="detail-wide"><span>Alasan</span><strong>{{ $needRequest->reason }}</strong></div></div>
                <label class="field"><span>Vendor <b>*</b></span><select name="vendor_id" required><option value="">Pilih vendor</option>@foreach ($vendors as $vendor)<option value="{{ $vendor->id }}" @selected((string) old('vendor_id') === (string) $vendor->id)>{{ $vendor->name }}</option>@endforeach</select>@if ($vendors->isEmpty())<small>Belum ada vendor aktif. Tambahkan vendor terlebih dahulu di menu Data Vendor.</small>@endif</label>
                <div class="table-scroll"><table class="data-table"><thead><tr><th>Barang</th><th>Kode</th><th>Jumlah</th><th>Satuan</th><th>Stok Saat Ini</th><th>Harga Satuan (Rp) <b>*</b></th><th>Subtotal</th></tr></thead><tbody>
                    @foreach ($needRequest->items as $item)<tr data-quantity="{{ $item->quantity }}"><td>{{ $item->item_name }}</td><td>{{ $item->atkItem?->code ?? '—' }}</td><td>{{ number_format($item->quantity, 0, ',', '.') }}</td><td>{{ $item->unit }}</td><td>{{ $item->atkItem?->stock ?? '—' }}</td><td><input class="unit-price" type="number" name="prices[{{ $item->id }}]" min="0" max="999999999999.99" step="0.01" value="{{ old('prices.'.$item->id) }}" required aria-label="Harga satuan {{ $item->item_name }}"></td><td class="line-total">Rp 0</td></tr>@endforeach
                </tbody><tfoot><tr><th colspan="6">Total Pengadaan</th><th id="procurement-total">Rp 0</th></tr></tfoot></table></div>
                <label class="field"><span>Catatan pengadaan</span><textarea name="note" rows="3" maxlength="1000" placeholder="Catatan untuk vendor atau tim pengadaan (opsional)">{{ old('note') }}</textarea></label>
                <div class="form-footer"><p>Pengajuan dikirim untuk persetujuan Manager sebelum dapat diteruskan ke vendor.</p><div><a class="button button-secondary" href="{{ route('support.procurement.index') }}">Batal</a><button class="button button-secondary" type="submit" name="submit_action" value="draft" @disabled($vendors->isEmpty())>Simpan Draft</button><button class="button button-primary" type="submit" name="submit_action" value="submit" @disabled($vendors->isEmpty())>Kirim untuk Persetujuan</button></div></div>
            </form>
        </main>
    </div>
    <script>
        const formatRupiah = value => `Rp ${new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 }).format(value || 0)}`;
        const updateTotals = () => {
            let total = 0;
            document.querySelectorAll('tbody tr[data-quantity]').forEach(row => {
                const price = Number(row.querySelector('.unit-price').value || 0);
                const subtotal = price * Number(row.dataset.quantity);
                total += subtotal;
                row.querySelector('.line-total').textContent = formatRupiah(subtotal);
            });
            document.getElementById('procurement-total').textContent = formatRupiah(total);
        };
        document.querySelectorAll('.unit-price').forEach(input => input.addEventListener('input', updateTotals));
        updateTotals();
        const menuButton = document.querySelector('.mobile-menu');
        const sidebar = document.getElementById('app-sidebar');
        menuButton?.addEventListener('click', () => { const isOpen = sidebar.classList.toggle('sidebar-open'); menuButton.setAttribute('aria-expanded', String(isOpen)); });
    </script>
</body></html>
