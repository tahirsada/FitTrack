/**
 * analytics.js — Progress Analytics Page Logic
 */
let calAnalyticsChart    = null;
let workoutAnalyticsChart = null;
let currentPeriod = 'weekly';

async function loadAnalytics(period) {
    currentPeriod = period;
    try {
        const data = await API.get('/gym/api/analytics.php', { period });
        renderRecommendations(data.recommendations || []);
        renderCharts(data);
        renderSummaryTable(data);
    } catch {
        Toast.show('Failed to load analytics.', 'error');
    }
}

/* ── Recommendations ─────────────────────────────────────── */
function renderRecommendations(recs) {
    const el = document.getElementById('recsList');
    if (!recs || recs.length === 0) {
        el.innerHTML = `<div class="alert alert-info">Log more data to receive personalized recommendations.</div>`;
        return;
    }

    const bgMap = {
        success: 'var(--primary-subtle)',
        warning: 'var(--warning-subtle)',
        info:    'var(--accent-subtle)',
        danger:  'var(--danger-subtle)',
    };
    const colorMap = {
        success: 'var(--primary)',
        warning: 'var(--warning)',
        info:    'var(--accent)',
        danger:  'var(--danger)',
    };

    el.innerHTML = recs.map(r => `
        <div class="d-flex align-items-start gap-3 p-3 rounded-ft"
             style="background:${bgMap[r.type]||bgMap.info}; border-left: 3px solid ${colorMap[r.type]||colorMap.info}">
            <i class="bi ${r.icon}" style="color:${colorMap[r.type]||colorMap.info};font-size:1.1rem;flex-shrink:0;margin-top:2px"></i>
            <span class="fs-sm">${r.text}</span>
        </div>`).join('');
}

/* ── Charts ──────────────────────────────────────────────── */
function renderCharts(data) {
    const rows = data.data || [];
    const labels = rows.map(r => r.label);

    document.getElementById('calChartTitle').textContent =
        currentPeriod === 'weekly' ? 'Weekly Avg Calories' : 'Monthly Avg Calories';
    document.getElementById('workoutChartTitle').textContent =
        currentPeriod === 'weekly' ? 'Workout Days / Week' : 'Workout Days / Month';

    // Calorie chart
    if (calAnalyticsChart) calAnalyticsChart.destroy();
    const target = data.profile?.calorie_target || 2000;
    calAnalyticsChart = new Chart(document.getElementById('analyticsCalChart'), {
        type: 'bar',
        data: {
            labels,
            datasets: [
                {
                    label: 'Avg Calories',
                    data: rows.map(r => r.avg_calories),
                    backgroundColor: rows.map(r =>
                        r.avg_calories > target + 200 ? 'rgba(239,68,68,0.7)' :
                        r.avg_calories < target - 200 ? 'rgba(245,158,11,0.7)' :
                        'rgba(34,197,94,0.7)'),
                    borderRadius: 6,
                },
                {
                    label: 'Target',
                    data: Array(rows.length).fill(target),
                    type: 'line',
                    borderColor: 'rgba(59,130,246,0.6)',
                    borderDash: [6,3],
                    pointRadius: 0,
                    fill: false,
                }
            ]
        },
        options: {
            responsive: true, maintainAspectRatio: false,
            plugins: { legend: { display: true, position: 'top', labels: { boxWidth: 10 } } },
            scales: {
                y: { grid: { color: 'rgba(255,255,255,0.05)' }, beginAtZero: false },
                x: { grid: { display: false } }
            }
        }
    });

    // Workout chart
    if (workoutAnalyticsChart) workoutAnalyticsChart.destroy();
    workoutAnalyticsChart = new Chart(document.getElementById('analyticsWorkoutChart'), {
        type: 'bar',
        data: {
            labels,
            datasets: [{
                label: 'Workout Days',
                data: rows.map(r => r.workout_days),
                backgroundColor: 'rgba(59,130,246,0.7)',
                borderRadius: 6,
            }]
        },
        options: {
            responsive: true, maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                y: { beginAtZero: true, ticks: { stepSize: 1 }, grid: { color: 'rgba(255,255,255,0.05)' } },
                x: { grid: { display: false } }
            }
        }
    });
}

/* ── Summary Table ───────────────────────────────────────── */
function renderSummaryTable(data) {
    const el   = document.getElementById('analyticsSummaryTable');
    const rows = data.data || [];

    if (rows.length === 0) {
        el.innerHTML = emptyStateHTML('bi-bar-chart', 'No data yet', 'Log workouts and meals to see analytics here.');
        return;
    }

    const isWeekly = currentPeriod === 'weekly';

    el.innerHTML = `<div class="table-responsive"><table class="table mb-0">
        <thead><tr>
            <th>${isWeekly ? 'Week' : 'Month'}</th>
            <th>Avg Calories</th>
            <th>Workout Days</th>
            ${isWeekly ? '<th>Cal Balance</th><th>Weight Change</th>' : '<th>Weight</th>'}
        </tr></thead>
        <tbody>
        ${rows.map(r => {
            const balColor = r.calorie_balance > 200 ? 'var(--danger)' :
                             r.calorie_balance < -200 ? 'var(--warning)' : 'var(--primary)';
            const balStr = r.calorie_balance !== undefined
                ? `<span style="color:${balColor};font-weight:700">${r.calorie_balance>=0?'+':''}${r.calorie_balance} kcal</span>`
                : '—';
            const wc = r.weight_change !== null && r.weight_change !== undefined
                ? `<span style="color:${r.weight_change>0?'var(--warning)':'var(--primary)'}">
                    ${r.weight_change>=0?'+':''}${r.weight_change} kg
                   </span>` : '—';

            return `<tr>
                <td class="fw-600 fs-sm">${r.label}</td>
                <td class="fs-sm">${r.avg_calories ? fmtNum(r.avg_calories) + ' kcal' : '—'}</td>
                <td>
                    <span class="badge-pill ${r.workout_days >= 5 ? 'badge-green' : r.workout_days >= 3 ? 'badge-blue' : 'badge-orange'}">
                        ${r.workout_days} days
                    </span>
                </td>
                ${isWeekly ? `<td>${balStr}</td><td>${wc}</td>` :
                    `<td class="fs-sm">${r.weight ? r.weight + ' kg' : '—'}</td>`}
            </tr>`;
        }).join('')}
        </tbody>
    </table></div>`;
}

/* ── Period Tabs ─────────────────────────────────────────── */
document.querySelectorAll('[data-period]').forEach(tab => {
    tab.addEventListener('click', () => {
        document.querySelectorAll('[data-period]').forEach(t => t.classList.remove('active'));
        tab.classList.add('active');
        loadAnalytics(tab.dataset.period);
    });
});

document.addEventListener('DOMContentLoaded', () => loadAnalytics('weekly'));
