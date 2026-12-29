<script>
function toggleTableCheckboxes(master, tableSelector) {
    document.querySelectorAll(`${tableSelector} tbody .row-check`).forEach(cb => {
        if (cb.closest('tr').style.display !== 'none') {
            cb.checked = master.checked;
        }
    });
}

function filterLocalTable(input, tableSelector) {
    const q = (input.value || '').trim().toLowerCase();
    document.querySelectorAll(`${tableSelector} tbody tr`).forEach(tr => {
        if (!tr.dataset.rowId && tr.querySelector('td[colspan]')) return;
        const text = (tr.textContent || '').toLowerCase();
        tr.style.display = (!q || text.includes(q)) ? '' : 'none';
    });
}

async function applyTableBulk(selectId, tableSelector) {
    const action = document.getElementById(selectId)?.value;
    if (!action) return;
    const checked = Array.from(document.querySelectorAll(`${tableSelector} tbody .row-check:checked`));
    if (!checked.length) return;

    const formClass = action === 'restore'
        ? '.bulk-restore-form'
        : (action === 'force_delete' ? '.bulk-force-delete-form' : '.bulk-trash-form');

    for (const cb of checked) {
        const form = cb.closest('tr')?.querySelector(formClass);
        if (!form) continue;
        await fetch(form.action, {
            method: 'POST',
            body: new FormData(form),
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
        });
    }
    window.location.reload();
}

document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('.col-toggle').forEach(cb => {
        cb.addEventListener('change', () => {
            const table = cb.dataset.table;
            const col = cb.dataset.col;
            document.querySelectorAll(`${table} [data-col="${col}"]`).forEach(cell => {
                cell.style.display = cb.checked ? '' : 'none';
            });
        });
    });
});
</script>
