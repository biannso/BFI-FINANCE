(() => {
    const dateInput = document.querySelector('input[type="date"]');
    dateInput?.addEventListener('click', () => {
        if (typeof dateInput.showPicker === 'function') {
            try {
                dateInput.showPicker();
            } catch (_) {
                // The browser already opened its native picker.
            }
        }
    });

    const list = document.getElementById('items-list');
    const addButton = document.getElementById('add-item');
    if (!list || !addButton) {
        return;
    }

    const countRows = () => {
        const rows = [...list.querySelectorAll('.item-row')];
        rows.forEach((row, index) => {
            row.querySelector('.row-number').textContent = index + 1;
            row.querySelector('input[name*="[item_name]"]').name = `items[${index}][item_name]`;
            row.querySelector('input[name*="[unit]"]').name = `items[${index}][unit]`;
            row.querySelector('input[type="number"]').name = `items[${index}][quantity]`;
            row.querySelector('input[name*="[note]"]').name = `items[${index}][note]`;
            row.querySelector('.remove-item').disabled = rows.length === 1;
        });
    };

    addButton.addEventListener('click', () => {
        const row = list.querySelector('.item-row').cloneNode(true);
        row.querySelector('input[name*="[item_name]"]').value = '';
        row.querySelector('input[name*="[unit]"]').value = '';
        row.querySelector('input[type="number"]').value = '1';
        row.querySelector('input[name*="[note]"]').value = '';
        list.append(row);
        countRows();
        row.querySelector('input[name*="[item_name]"]').focus();
    });

    list.addEventListener('click', (event) => {
        const removeButton = event.target.closest('.remove-item');
        if (removeButton && list.querySelectorAll('.item-row').length > 1) {
            removeButton.closest('.item-row').remove();
            countRows();
        }
    });

    countRows();
})();
