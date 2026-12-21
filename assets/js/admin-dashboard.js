const form = document.getElementById('filter-form');
const charts = {};

function table(id, rows, keys) {
    const body = document.getElementById(id);
    body.replaceChildren(...rows.map(row => {
        const tr = document.createElement('tr');
        keys.forEach(key => {
            const td = document.createElement('td');
            td.textContent = row[key];   // textContent prevents XSS
            tr.append(td);
        });
        return tr;
    }));
}

function chart(id, type, title, rows) {
    if (!window.Chart) return;
    if (charts[id]) charts[id].destroy();
    charts[id] = new Chart(document.getElementById(id), {
        type,
        data: { labels: rows.map(r => r.label), datasets: [{ label: title, data: rows.map(r => r.value),
            backgroundColor: ['#c8242c', '#ffc600', '#5c1a1b', '#2a2829', '#e07a5f', '#8a6d3b'] }] },
        options: { maintainAspectRatio: false }
    });
}

async function load() {
    const alertBox = document.getElementById('alert');
    alertBox.textContent = '';
    try {
        const res = await fetch('../api/dashboard_data.php?' + new URLSearchParams(new FormData(form)));
        const data = await res.json();
        if (!data.ok) throw new Error(data.error);
        for (const [key, value] of Object.entries(data.kpis)) document.getElementById(key).textContent = value;
        chart('chart-time', 'line', 'Sales over time', data.time);
        chart('chart-category', 'bar', 'Sales by category', data.category);
        chart('chart-status', 'doughnut', 'Orders by status', data.status);
        table('sellers', data.sellers, ['full_name', 'units', 'sales']);
        table('transactions', data.transactions, ['order_id', 'full_name', 'total', 'status', 'created_at']);
        table('members-list', data.members, ['full_name', 'email', 'contact_no']);
    } catch (error) {
        alertBox.textContent = 'Unable to load the dashboard. ' + error.message;
    }
}

form.addEventListener('submit', event => { event.preventDefault(); load(); });
load();
