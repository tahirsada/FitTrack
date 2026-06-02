/**
 * weight.js — Weight & Measurements Tracker Logic
 */
let weightHistChart = null;
let radarChart = null;
let allWeights = [];
let allMeasures = [];

async function loadWeightData(limit = 30) {
    try {
        const [wData, mData] = await Promise.all([
            API.get('/gym/api/weight.php', { limit: limit || 200 }),
            API.get('/gym/api/measurements.php', { limit: 20 }),
        ]);
        allWeights  = wData.logs || [];
        allMeasures = mData;

        renderWeightStats(wData);
        renderWeightChart(allWeights);
        renderWeightTable(allWeights);
        renderRadarChart(allMeasures);
        renderMeasureTable(allMeasures);
    } catch {
        Toast.show('Failed to load data.', 'error');
    }
}

function renderWeightStats(data) {
    const logs = data.logs || [];
    if (logs.length === 0) return;
    const sorted  = [...logs].sort((a, b) => a.date.localeCompare(b.date));
    const start   = parseFloat(sorted[0].weight_kg);
    const current = parseFloat(sorted[sorted.length - 1].weight_kg);
    const change  = parseFloat((current - start).toFixed(1));

    document.getElementById('wStart').textContent   = fmt(start);
    document.getElementById('wCurrent').textContent = fmt(current);
    document.getElementById('wCount').textContent   = logs.length;

    const changeEl = document.getElementById('wChange');
    changeEl.textContent = `${change >= 0 ? '+' : ''}${change}`;
    changeEl.style.color = change > 0 ? 'var(--warning)' : 'var(--primary)';
}

function renderWeightChart(logs) {
    const canvas = document.getElementById('weightHistChart');
    const empty  = document.getElementById('weightHistEmpty');

    if (!logs || logs.length === 0) {
        canvas.style.display = 'none';
        empty.style.display  = 'block';
        return;
    }
    canvas.style.display = 'block';
    empty.style.display  = 'none';

    const sorted = [...logs].sort((a,b) => a.date.localeCompare(b.date));

    if (weightHistChart) weightHistChart.destroy();
    weightHistChart = new Chart(canvas, {
        type: 'line',
        data: {
            labels: sorted.map(r => formatDateShort(r.date)),
            datasets: [{
                label: 'Weight (kg)',
                data: sorted.map(r => parseFloat(r.weight_kg)),
                borderColor: '#22c55e',
                backgroundColor: 'rgba(34,197,94,0.08)',
                fill: true,
                tension: 0.4,
                pointBackgroundColor: '#22c55e',
                pointRadius: 4,
                pointHoverRadius: 7,
            }]
        },
        options: {
            responsive: true, maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                y: { grid: { color: 'rgba(255,255,255,0.05)' }, ticks: { callback: v => `${v}kg` } },
                x: { grid: { display: false } }
            }
        }
    });
}

function renderRadarChart(measures) {
    const el    = document.getElementById('measureRadar');
    const empty = document.getElementById('radarEmpty');

    if (!measures || measures.length === 0) {
        el.style.display   = 'none';
        empty.style.display = 'block';
        return;
    }
    el.style.display   = 'block';
    empty.style.display = 'none';

    // Use latest two measurements for comparison
    const latest = measures[0];
    const prev   = measures[1];

    const fields = ['waist_cm','chest_cm','arms_cm','thighs_cm','hips_cm','shoulders_cm'];
    const labels = ['Waist','Chest','Arms','Thighs','Hips','Shoulders'];

    if (radarChart) radarChart.destroy();
    radarChart = new Chart(el, {
        type: 'radar',
        data: {
            labels,
            datasets: [
                {
                    label: `Latest (${formatDateShort(latest.date)})`,
                    data: fields.map(f => parseFloat(latest[f] || 0)),
                    borderColor: '#22c55e',
                    backgroundColor: 'rgba(34,197,94,0.15)',
                    pointBackgroundColor: '#22c55e',
                },
                ...(prev ? [{
                    label: `Prev (${formatDateShort(prev.date)})`,
                    data: fields.map(f => parseFloat(prev[f] || 0)),
                    borderColor: 'rgba(59,130,246,0.6)',
                    backgroundColor: 'rgba(59,130,246,0.05)',
                    pointBackgroundColor: '#3b82f6',
                    borderDash: [4,3],
                }] : [])
            ]
        },
        options: {
            responsive: true, maintainAspectRatio: false,
            plugins: { legend: { position: 'bottom', labels: { boxWidth: 10 } } },
            scales: { r: { grid: { color: 'rgba(255,255,255,0.08)' }, pointLabels: { color: '#94a3b8', font: { size: 11 } } } }
        }
    });
}

function renderWeightTable(logs) {
    const el = document.getElementById('weightLogTable');
    if (!logs || logs.length === 0) {
        el.innerHTML = emptyStateHTML('bi-graph-up','No weight logged','Tap "Log Weight" to add your first entry.');
        return;
    }

    const sorted = [...logs].sort((a,b) => b.date.localeCompare(a.date));
    el.innerHTML = `<div class="table-responsive"><table class="table mb-0">
        <thead><tr><th>Date</th><th>Weight</th><th>Change</th><th>Notes</th><th></th></tr></thead>
        <tbody>
        ${sorted.map((row, i) => {
            const prev = sorted[i+1];
            const diff = prev ? parseFloat((row.weight_kg - prev.weight_kg).toFixed(1)) : null;
            const diffStr = diff !== null
                ? `<span style="color:${diff>0?'var(--warning)':'var(--primary)'}">${diff>=0?'+':''}${diff}kg</span>`
                : '—';
            return `<tr>
                <td class="fw-600 fs-sm">${formatDate(row.date)}</td>
                <td class="fw-700 text-primary">${fmt(row.weight_kg)} kg</td>
                <td>${diffStr}</td>
                <td class="fs-xs text-muted-ft">${row.notes || ''}</td>
                <td><button class="btn btn-danger-soft btn-sm" onclick="deleteWeight(${row.id})"><i class="bi bi-trash"></i></button></td>
            </tr>`;
        }).join('')}
        </tbody>
    </table></div>`;
}

function renderMeasureTable(measures) {
    const el = document.getElementById('measureTable');
    if (!measures || measures.length === 0) {
        el.innerHTML = emptyStateHTML('bi-rulers','No measurements yet','Track your body measurements to see progress.');
        return;
    }

    el.innerHTML = `<div class="table-responsive"><table class="table mb-0">
        <thead><tr><th>Date</th><th>Waist</th><th>Chest</th><th>Arms</th><th>Thighs</th><th>Hips</th><th>Shoulders</th><th></th></tr></thead>
        <tbody>
        ${measures.map(r => `<tr>
            <td class="fw-600 fs-sm">${formatDate(r.date)}</td>
            <td class="fs-sm">${r.waist_cm ? r.waist_cm+'cm' : '—'}</td>
            <td class="fs-sm">${r.chest_cm ? r.chest_cm+'cm' : '—'}</td>
            <td class="fs-sm">${r.arms_cm ? r.arms_cm+'cm' : '—'}</td>
            <td class="fs-sm">${r.thighs_cm ? r.thighs_cm+'cm' : '—'}</td>
            <td class="fs-sm">${r.hips_cm ? r.hips_cm+'cm' : '—'}</td>
            <td class="fs-sm">${r.shoulders_cm ? r.shoulders_cm+'cm' : '—'}</td>
            <td><button class="btn btn-danger-soft btn-sm" onclick="deleteMeasure(${r.id})"><i class="bi bi-trash"></i></button></td>
        </tr>`).join('')}
        </tbody>
    </table></div>`;
}

/* ── Period switch ───────────────────────────────────────── */
function setWeightPeriod(days, btn) {
    document.querySelectorAll('.section-tabs .section-tab').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
    const data = days > 0
        ? allWeights.filter(r => r.date >= date('Y-m-d', strtotime(`-${days} days`)))
        : allWeights;
    const cutoff = days > 0
        ? new Date(Date.now() - days * 86400000).toISOString().split('T')[0]
        : null;
    const filtered = cutoff ? allWeights.filter(r => r.date >= cutoff) : allWeights;
    renderWeightChart(filtered);
}

/* ── Modals ──────────────────────────────────────────────── */
document.getElementById('saveWeightBtn')?.addEventListener('click', async () => {
    const form = document.getElementById('weightForm');
    if (!form.checkValidity()) { form.reportValidity(); return; }
    const btn  = document.getElementById('saveWeightBtn');
    setLoading(btn, true);
    try {
        const res = await API.post('/gym/api/weight.php', serializeForm(form));
        if (res.success) {
            Toast.show('Weight logged! ⚖️');
            bootstrap.Modal.getInstance(document.getElementById('addWeightModal'))?.hide();
            form.reset();
            form.querySelector('[name=date]').value = todayISO();
            loadWeightData();
        }
    } catch { Toast.show('Failed.', 'error'); }
    finally { setLoading(btn, false, 'Save'); }
});

document.getElementById('saveMeasureBtn')?.addEventListener('click', async () => {
    const form = document.getElementById('measureForm');
    const btn  = document.getElementById('saveMeasureBtn');
    setLoading(btn, true);
    try {
        const res = await API.post('/gym/api/measurements.php', serializeForm(form));
        if (res.success) {
            Toast.show('Measurements saved! 📏');
            bootstrap.Modal.getInstance(document.getElementById('addMeasureModal'))?.hide();
            form.reset();
            form.querySelector('[name=date]').value = todayISO();
            loadWeightData();
        }
    } catch { Toast.show('Failed.', 'error'); }
    finally { setLoading(btn, false, 'Save'); }
});

async function deleteWeight(id) {
    if (!confirmDelete('Delete this weight entry?')) return;
    await API.delete('/gym/api/weight.php', { id });
    Toast.show('Deleted.');
    loadWeightData();
}

async function deleteMeasure(id) {
    if (!confirmDelete('Delete these measurements?')) return;
    await API.delete('/gym/api/measurements.php', { id });
    Toast.show('Deleted.');
    loadWeightData();
}

document.addEventListener('DOMContentLoaded', loadWeightData);
