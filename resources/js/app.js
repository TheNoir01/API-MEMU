import './bootstrap';

function updateClock() {
    const clock = document.querySelector('#live-clock');
    if (!clock) return;
    clock.textContent = new Intl.DateTimeFormat('id-ID', {
        timeZone: 'Asia/Jakarta',
        hour: '2-digit',
        minute: '2-digit',
        second: '2-digit',
        hour12: false,
    }).format(new Date()) + ' WIB';
}
updateClock();
setInterval(updateClock, 1000);

async function refreshInventory(form) {
    const params = new URLSearchParams(new FormData(form));
    const response = await fetch('/api/inventory?' + params.toString(), {
        headers: { 'Accept': 'application/json' },
    });
    if (!response.ok) return;
    const data = await response.json();
    document.querySelector('#updated-at').textContent = data.updated_at + ' WIB';
    document.querySelector('#in-docs').textContent = data.kpi.in_docs;
    document.querySelector('#out-docs').textContent = data.kpi.out_docs;
    document.querySelector('#in-qty').textContent = Number(data.kpi.in_qty).toFixed(2);
    document.querySelector('#out-qty').textContent = Number(data.kpi.out_qty).toFixed(2);
    document.querySelector('#sku-count').textContent = data.kpi.sku;
    document.querySelector('#balance').textContent = Number(data.kpi.balance).toFixed(2);
    document.querySelector('#summary-count').textContent = data.inventory.length;

    const body = document.querySelector('#inventory-body');
    if (body) {
        body.innerHTML = data.inventory.length ? data.inventory.map(row => `
            <tr><td>${row.company ?? ''}</td><td>${row.code ?? ''}</td>
            <td>${row.name ?? ''}${row.specification ? `<small>${row.specification}</small>` : ''}</td>
            <td>${row.unit ?? ''}</td><td>${Number(row.in).toFixed(2)}</td>
            <td>${Number(row.out).toFixed(2)}</td><td>${Number(row.return).toFixed(2)}</td>
            <td class="font-bold">${Number(row.balance).toFixed(2)}</td>
            <td>${row.last_activity ?? ''}</td></tr>`).join('') :
            '<tr><td colspan="9" class="empty-row">Belum ada data mutasi IT Inventory untuk proyek ini.</td></tr>';
    }
}

const filterForm = document.querySelector('#inventory-filter');
if (filterForm) {
    filterForm.addEventListener('submit', event => {
        event.preventDefault();
        refreshInventory(filterForm);
    });
    filterForm.addEventListener('reset', () => setTimeout(() => refreshInventory(filterForm), 0));
    const autoRefresh = document.querySelector('#auto-refresh');
    setInterval(() => {
        if (autoRefresh?.checked) refreshInventory(filterForm);
    }, 30000);
}
