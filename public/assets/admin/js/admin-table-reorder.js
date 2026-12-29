(function () {
    let draggingRow = null;
    let draggingTbody = null;
    let hasReordered = false;
    let persistedForDrag = false;

    document.addEventListener('dragstart', function (e) {
        const handle = e.target.closest('.cms-row-drag-handle');
        if (!handle) {
            if (e.target.closest('tr[data-row-id]')) {
                const row = e.target.closest('tr[data-row-id]');
                if (row && row.closest('tbody[data-reorder-url]') && e.target === row) {
                    e.preventDefault();
                }
            }
            return;
        }
        const row = handle.closest('tr[data-row-id]');
        const tbody = row?.closest('tbody[data-reorder-url]');
        if (!row || !tbody) return;

        draggingRow = row;
        draggingTbody = tbody;
        hasReordered = false;
        persistedForDrag = false;
        row.classList.add('table-active');
        if (e.dataTransfer) {
            e.dataTransfer.effectAllowed = 'move';
            e.dataTransfer.setData('text/plain', row.dataset.rowId || '');
        }
    });

    document.addEventListener('dragover', function (e) {
        if (!draggingRow || !draggingTbody) return;
        e.preventDefault();
        if (e.dataTransfer) {
            e.dataTransfer.dropEffect = 'move';
        }
        const targetRow = e.target.closest('tr[data-row-id]');
        if (!targetRow || targetRow.closest('tbody') !== draggingTbody || targetRow === draggingRow) return;

        const rect = targetRow.getBoundingClientRect();
        const after = (e.clientY - rect.top) > (rect.height / 2);
        if (after) {
            if (targetRow.nextElementSibling !== draggingRow) {
                targetRow.after(draggingRow);
                hasReordered = true;
            }
        } else {
            if (targetRow.previousElementSibling !== draggingRow) {
                targetRow.before(draggingRow);
                hasReordered = true;
            }
        }
    });

    document.addEventListener('drop', function (e) {
        if (!draggingRow || !draggingTbody) return;
        e.preventDefault();
        persistedForDrag = true;
        persistOrder(draggingTbody);
    });

    document.addEventListener('dragend', function () {
        const tbodyToSave = (hasReordered && !persistedForDrag) ? draggingTbody : null;
        if (draggingRow) {
            draggingRow.classList.remove('table-active');
        }
        draggingRow = null;
        draggingTbody = null;
        hasReordered = false;
        persistedForDrag = false;

        if (tbodyToSave) {
            persistOrder(tbodyToSave);
        }
    });

    async function persistOrder(tbody) {
        const url = tbody.dataset.reorderUrl;
        if (!url) return;
        const ids = Array.from(tbody.querySelectorAll('tr[data-row-id]'))
            .map(tr => Number(tr.dataset.rowId))
            .filter(id => id > 0);
        if (ids.length === 0) return;

        const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        try {
            const res = await fetch(url, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrf,
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify({ ids }),
            });
            if (res.ok) {
                if (typeof window.showToast === 'function') {
                    window.showToast('Order saved.', 'success');
                }
            } else {
                const errText = await res.text();
                console.error('Reorder failed:', res.status, errText);
                if (typeof window.showToast === 'function') {
                    window.showToast('Failed to save order.', 'danger');
                }
            }
        } catch (err) {
            console.error('Reorder failed:', err);
        }
    }
})();
