(() => {

    const dateInput = document.querySelector('input[type="date"]');
    dateInput?.addEventListener('click', () => {
        if (typeof dateInput.showPicker === 'function') {
            try { dateInput.showPicker(); } catch (_) { /* Browser already opened the native picker. */ }
        }
    });
    const list = document.getElementById('items-list');
    const count = document.getElementById('item-count');
    const form = document.getElementById('needs-form');
    const message = document.getElementById('form-message');
    if (!list) return;

    const units = { 'Kertas A4': 'Rim', Pulpen: 'Buah', 'Map Folder': 'Buah', Stapler: 'Buah' };
    const refreshRows = () => {
        [...list.rows].forEach((row, index) => { row.querySelector('.row-number').textContent = index + 1; });
        count.textContent = `${list.rows.length} barang`;
    };

    document.getElementById('add-item').addEventListener('click', () => {
        const row = document.createElement('tr');
        row.innerHTML = '<td class="row-number"></td><td><select class="item-select"><option value="">Cari dan pilih barang</option><option>Kertas A4</option><option>Pulpen</option><option>Map Folder</option><option>Stapler</option></select></td><td><input class="unit" value="—" readonly></td><td><input type="number" min="1" value="1" required></td><td><input placeholder="Tambahkan catatan"></td><td><button type="button" class="remove-item" aria-label="Hapus barang"><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M4 7h16M10 11v6m4-6v6M5.5 7l1 14h11l1-14M9 7V4h6v3" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg></button></td>';
        list.append(row);
        refreshRows();
    });

    list.addEventListener('click', (event) => {
        if (event.target.closest('.remove-item') && list.rows.length > 1) {
            event.target.closest('tr').remove();
            refreshRows();
        }
    });

    list.addEventListener('change', (event) => {
        if (event.target.matches('.item-select')) {
            event.target.closest('tr').querySelector('.unit').value = units[event.target.value] || '—';
        }
    });

    form.addEventListener('submit', (event) => {
        event.preventDefault();
        message.textContent = 'Form sudah lengkap dan siap disimpan.';
    });
})();
