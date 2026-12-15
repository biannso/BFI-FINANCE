<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Catat Kebutuhan ATK | BFI Finance</title>
    <link rel="stylesheet" href="{{ asset('css/operational.css') }}">
</head>
<body class="operational-page">
    @include('partials.operational-sidebar', ['active' => 'needs'])
    <div class="workspace">
        <header class="topbar">
            <button class="mobile-menu" type="button" aria-label="Buka menu" aria-expanded="false" aria-controls="app-sidebar">&#9776;</button>
            <div class="topbar-context"><span class="context-mark">&#8962;</span><span>{{ auth()->user()->company_name ?: 'Operasional Cabang' }}</span></div>
            <div class="topbar-actions"><div class="user-profile"><span class="avatar">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</span><span class="user-copy"><strong>{{ auth()->user()->name }}</strong><small>{{ auth()->user()->role === 'support_staff' ? 'Support Staff' : 'Operational Staff' }}</small></span></div><form method="POST" action="{{ route('logout') }}">@csrf<button class="logout-button" type="submit">Keluar</button></form></div>
        </header>
        <main class="content">
            <div class="breadcrumbs"><a href="{{ route('dashboard') }}">Dashboard</a><span class="crumb-separator">/</span><a href="{{ route('needs.index') }}">Kebutuhan ATK</a><span class="crumb-separator">/</span><strong>Catat Kebutuhan</strong></div>
            <div class="page-heading page-heading-form"><div><p class="eyebrow">PENGELOLAAN KEBUTUHAN</p><h1>Catat Kebutuhan ATK</h1><p class="page-subtitle">Ajukan kebutuhan alat tulis kantor untuk unit kerja Anda.</p></div></div>
            @if ($errors->any())
                <div class="notice notice-error" role="alert"><span class="notice-icon">!</span><div><strong>Periksa kembali data yang diisi.</strong><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div></div>
            @endif
            <form class="panel need-form" method="POST" action="{{ route('needs.store') }}" id="needs-form">
                @csrf
                <section class="form-section">
                    <div class="section-heading"><span class="section-index">01</span><div><h2>Informasi Kebutuhan</h2><p>Isi unit asal dan waktu kebutuhan barang.</p></div></div>
                    <div class="form-fields form-fields-top">
                        <label class="field"><span>Unit asal <b>*</b></span><select name="department" required><option value="">Pilih unit kerja</option>@foreach (['Collection', 'Finance', 'Human Resources', 'Operations', 'Risk Management', 'IT'] as $department)<option value="{{ $department }}" @selected(old('department') === $department)>{{ $department }}</option>@endforeach</select>@error('department')<small class="field-error">{{ $message }}</small>@enderror</label>
                        <label class="field"><span>Tanggal kebutuhan <b>*</b></span><input type="date" name="required_on" min="{{ now()->toDateString() }}" value="{{ old('required_on', now()->toDateString()) }}" required>@error('required_on')<small class="field-error">{{ $message }}</small>@enderror</label>
                        <label class="field field-wide"><span>Alasan kebutuhan <b>*</b></span><textarea name="reason" rows="3" maxlength="2000" placeholder="Jelaskan keperluan penggunaan ATK." required>{{ old('reason') }}</textarea><small class="field-hint">Jelaskan kegiatan atau kebutuhan operasional yang melatarbelakangi pengajuan.</small>@error('reason')<small class="field-error">{{ $message }}</small>@enderror</label>
                    </div>
                </section>

                <section class="form-section items-section">
                    <div class="section-heading section-heading-items"><span class="section-index">02</span><div><h2>Rincian Barang</h2><p>Pilih barang dan masukkan jumlah yang dibutuhkan.</p></div><button type="button" class="button button-secondary" id="add-item"><span class="button-plus">&#65291;</span>Tambah Barang</button></div>
                    <div class="table-scroll form-table-scroll"><table class="data-table item-entry-table"><thead><tr><th class="number-col">No.</th><th>Barang ATK <b>*</b></th><th>Satuan</th><th>Jumlah <b>*</b></th><th>Catatan (opsional)</th><th class="action-col">Aksi</th></tr></thead><tbody id="items-list">
                        @foreach (old('items', [['atk_item_id' => '', 'quantity' => 1, 'note' => '']]) as $index => $item)
                            <tr class="item-row"><td class="row-number">{{ $loop->iteration }}</td><td><select class="item-select" name="items[{{ $index }}][atk_item_id]" required><option value="">Cari dan pilih barang</option>@foreach ($catalog as $option)<option value="{{ $option->id }}" @selected(($item['atk_item_id'] ?? '') == $option->id)>{{ $option->name }}</option>@endforeach</select></td><td><span class="unit-label">{{ $catalog->firstWhere('id', (int) ($item['atk_item_id'] ?? 0))?->unit ?? '&#8212;' }}</span></td><td><input type="number" name="items[{{ $index }}][quantity]" min="1" max="10000" value="{{ $item['quantity'] ?? 1 }}" required></td><td><input type="text" name="items[{{ $index }}][note]" maxlength="255" placeholder="Contoh: administrasi harian" value="{{ $item['note'] ?? '' }}"></td><td><button class="remove-item" type="button" aria-label="Hapus barang"><svg aria-hidden="true" viewBox="0 0 24 24" fill="none"><path d="M4 7h16M10 11v6m4-6v6M5.5 7l1 14h11l1-14M9 7V4h6v3" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg></button></td></tr>
                        @endforeach
                    </tbody></table></div>
                    @error('items')<small class="field-error items-error">{{ $message }}</small>@enderror
                    <div class="table-note"><span>i</span> Barang dan satuan mengikuti katalog yang tersedia. Kebutuhan akan dikirim untuk pemeriksaan setelah disimpan.</div>
                </section>

                <div class="form-footer"><p><b>*</b> Wajib diisi</p><div><a class="button button-secondary" href="{{ route('needs.index') }}">Batal</a><button class="button button-primary" type="submit">Kirim Kebutuhan <span>&#8594;</span></button></div></div>
            </form>
        </main>
    </div>
    <script>
        const catalog = @json($catalog->mapWithKeys(fn ($item) => [$item->id => ['name' => $item->name, 'unit' => $item->unit]]));
        const list = document.getElementById('items-list');
        const countRows = () => {
            [...list.querySelectorAll('.item-row')].forEach((row, index) => {
                row.querySelector('.row-number').textContent = index + 1;
                row.querySelector('.item-select').name = `items[${index}][atk_item_id]`;
                row.querySelector('input[type="number"]').name = `items[${index}][quantity]`;
                row.querySelector('input[type="text"]').name = `items[${index}][note]`;
                row.querySelector('.remove-item').disabled = list.querySelectorAll('.item-row').length === 1;
            });
        };
        const updateUnit = (select) => {
            select.closest('tr').querySelector('.unit-label').textContent = catalog[select.value]?.unit || '\u2014';
            if (catalog[select.value]) select.options[select.selectedIndex].textContent = catalog[select.value].name;
        };
        document.getElementById('add-item').addEventListener('click', () => {
            const row = list.querySelector('.item-row').cloneNode(true);
            row.querySelector('.item-select').value = '';
            row.querySelector('input[type="number"]').value = '1';
            row.querySelector('input[type="text"]').value = '';
            row.querySelector('.unit-label').textContent = '\u2014';
            list.appendChild(row);
            countRows();
            row.querySelector('.item-select').focus();
        });
        list.addEventListener('click', (event) => {
            const removeButton = event.target.closest('.remove-item');
            if (removeButton && list.querySelectorAll('.item-row').length > 1) {
                removeButton.closest('.item-row').remove();
                countRows();
            }
        });
        list.addEventListener('change', (event) => {
            if (event.target.matches('.item-select')) updateUnit(event.target);
        });
        countRows();

        const menuButton = document.querySelector('.mobile-menu');
        const sidebar = document.getElementById('app-sidebar');
        menuButton?.addEventListener('click', () => {
            const isOpen = sidebar.classList.toggle('sidebar-open');
            menuButton.setAttribute('aria-expanded', String(isOpen));
        });
    </script>
</body>
</html>
