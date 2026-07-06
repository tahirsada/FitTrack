/**
 * dashboard.js — Dashboard Charts & Data Loading
 */

let weightChart, calChart, consistencyChart, macrosChart;
const WATER_GOAL = 3.0;

/* ── Main: Load Dashboard ─────────────────────────────────── */
async function loadDashboard(date) {
    document.getElementById('dashLoading').style.display = 'block';
    document.getElementById('dashContent').style.display = 'none';

    try {
        const data = await API.get('/gym/api/dashboard.php', { date });
        renderDashboard(data);
    } catch (err) {
        Toast.show('Failed to load dashboard data.', 'error');
        console.error(err);
    } finally {
        document.getElementById('dashLoading').style.display = 'none';
        document.getElementById('dashContent').style.display = 'block';
    }
}

/* ── Render All Dashboard Sections ───────────────────────── */
function renderDashboard(d) {
    renderStats(d);
    renderCalorieBalance(d);
    renderWeekly(d);
    renderWater(d);
    renderCharts(d.charts, d.today);
    renderGoals(d.active_goals, d.profile);
    renderRecentWorkouts(d.recent_workouts);
}

/* ── Stats Row ───────────────────────────────────────────── */
function renderStats(d) {
    const w = d.weight;
    const t = d.today;

    // Weight change
    if (w.current) {
        const changeStr = w.change !== null
            ? `${w.change >= 0 ? '+' : ''}${fmt(w.change)} kg`
            : '—';
        document.getElementById('weightChange').textContent = `${fmt(w.current)} kg`;
        document.getElementById('weightSub').textContent =
            w.change !== null ? `${changeStr} from start` : 'First reading';
    } else {
        document.getElementById('weightChange').textContent = '—';
        document.getElementById('weightSub').textContent = 'No weight logged yet';
    }

    // Calories
    document.getElementById('calConsumed').textContent = fmtNum(t.consumed);
    document.getElementById('calSub').textContent = `of ${fmtNum(t.target)} kcal target`;

    // Streak
    document.getElementById('streakVal').textContent = d.weekly.streak;
    document.getElementById('streakSub').textContent = d.weekly.streak === 1 ? 'day in a row' : 'days in a row';

    // Water
    document.getElementById('waterVal').textContent = fmt(t.water_liters);
    document.getElementById('waterSub').textContent =
        t.water_liters >= WATER_GOAL ? '🎉 Goal reached!' : `of ${WATER_GOAL}L goal`;
}

/* ── Calorie Balance ─────────────────────────────────────── */
function renderCalorieBalance(d) {
    const t = d.today;

    document.getElementById('cicoConsumed').textContent  = fmtNum(t.consumed);
    document.getElementById('cicoBurned').textContent    = fmtNum(t.burned);
    document.getElementById('cicoNet').textContent       = fmtNum(t.net);
    document.getElementById('cicoRemaining').textContent = fmtNum(t.remaining);

    // Progress bar
    const pct = t.target > 0 ? Math.min((t.consumed / t.target) * 100, 110) : 0;
    document.getElementById('calProgressBar').style.width = `${pct}%`;
    document.getElementById('calProgressLabel').textContent =
        `${fmtNum(t.consumed)} / ${fmtNum(t.target)} kcal`;

    // Badge
    const badge = document.getElementById('calorieBadge');
    if (t.vs_target > 200) {
        badge.textContent = 'Over Target';
        badge.className = 'badge-pill badge-red';
        document.getElementById('calProgressBar').className = 'progress-bar red';
    } else if (t.vs_target < -100) {
        badge.textContent = 'Under Target';
        badge.className = 'badge-pill badge-orange';
    } else {
        badge.textContent = 'On Track ✓';
        badge.className = 'badge-pill badge-green';
    }

    // Macros
    document.getElementById('macroProtein').textContent = `${fmt(t.protein, 0)} g`;
    document.getElementById('macroCarbs').textContent   = `${fmt(t.carbs, 0)} g`;
    document.getElementById('macroFat').textContent     = `${fmt(t.fat, 0)} g`;

    // Macro progress bars (rough targets: protein 30%, carbs 45%, fat 25% of kcal)
    const proteinTarget = (d.profile.protein_target_g || 150);
    document.getElementById('proteinBar').style.width =
        `${Math.min((t.protein / proteinTarget) * 100, 100)}%`;
    document.getElementById('carbsBar').style.width =
        `${Math.min((t.carbs / 250) * 100, 100)}%`;
    document.getElementById('fatBar').style.width =
        `${Math.min((t.fat / 65) * 100, 100)}%`;
}

/* ── Weekly Ring & Streak ────────────────────────────────── */
function renderWeekly(d) {
    const w = d.weekly;
    const goal = w.workouts_goal;
    const done = w.workouts_done;
    const pct  = Math.min(done / goal, 1);

    // SVG ring
    const circumference = 2 * Math.PI * 26; // r=26
    const offset = circumference * (1 - pct);
    const ring = document.getElementById('weekRingFill');
    if (ring) {
        ring.style.strokeDashoffset = offset;
        ring.style.strokeDasharray  = circumference;
    }

    document.getElementById('weekRingText').textContent     = `${done}/${goal}`;
    document.getElementById('weekWorkoutText').textContent  = `${done} of ${goal} workouts`;
    document.getElementById('weekWorkoutBar').style.width   = `${pct * 100}%`;
    document.getElementById('streakBadgeText').textContent  =
        `${w.streak} day${w.streak !== 1 ? 's' : ''} streak`;
}

/* ── Water Bubbles ───────────────────────────────────────── */
function renderWater(d) {
    const liters = d.today.water_liters;
    const goal   = WATER_GOAL;

    document.getElementById('waterDisplay').textContent = `${fmt(liters)} L`;
    document.getElementById('waterBar').style.width =
        `${Math.min((liters / goal) * 100, 100)}%`;

    // 8 bubbles × 375ml = 3L
    const bubbles = document.getElementById('waterBubbles');
    const filled  = Math.round((liters / goal) * 8);
    bubbles.innerHTML = '';
    for (let i = 0; i < 8; i++) {
        const b = document.createElement('div');
        b.className = `water-bubble ${i < filled ? 'filled' : ''}`;
        b.title = `${((i + 1) * 0.375).toFixed(2)}L`;
        b.innerHTML = '<i class="bi bi-droplet-fill"></i>';
        bubbles.appendChild(b);
    }
}

/* ── Charts ──────────────────────────────────────────────── */
function renderCharts(charts, today) {
    renderWeightChart(charts.weight_history);
    renderCalorieChart(charts.calorie_trend, today);
    renderConsistencyChart(charts.workout_consistency);
    renderMacrosChart(today);
}

function renderWeightChart(data) {
    const ctx  = document.getElementById('weightChart');
    const wrap = document.getElementById('weightChartWrap');
    const empty = document.getElementById('weightChartEmpty');

    if (!data || data.length === 0) {
        wrap.style.display  = 'none';
        empty.style.display = 'block';
        return;
    }
    wrap.style.display  = 'block';
    empty.style.display = 'none';

    if (weightChart) weightChart.destroy();
    weightChart = new Chart(ctx, {
        type: 'line',
        data: {
            labels: data.map(r => formatDateShort(r.date)),
            datasets: [{
                label: 'Weight (kg)',
                data: data.map(r => parseFloat(r.weight_kg)),
                borderColor: '#22c55e',
                backgroundColor: 'rgba(34,197,94,0.1)',
                fill: true,
                tension: 0.4,
                pointBackgroundColor: '#22c55e',
                pointRadius: 4,
                pointHoverRadius: 6,
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                y: {
                    grid: { color: 'rgba(255,255,255,0.05)' },
                    ticks: { callback: v => `${v}kg` }
                },
                x: { grid: { display: false } }
            }
        }
    });
}

function renderCalorieChart(data, today) {
    const ctx  = document.getElementById('calChart');
    const wrap = document.getElementById('calChartWrap');
    const empty = document.getElementById('calChartEmpty');

    if (!data || data.length === 0) {
        wrap.style.display  = 'none';
        empty.style.display = 'block';
        return;
    }
    wrap.style.display  = 'block';
    empty.style.display = 'none';

    if (calChart) calChart.destroy();
    calChart = new Chart(ctx, {
        type: 'bar',
        data: {
            labels: data.map(r => formatDateShort(r.date)),
            datasets: [
                {
                    label: 'Consumed',
                    data: data.map(r => Math.round(r.consumed)),
                    backgroundColor: 'rgba(34,197,94,0.7)',
                    borderRadius: 4,
                },
                {
                    label: 'Burned',
                    data: data.map(r => Math.round(r.burned)),
                    backgroundColor: 'rgba(239,68,68,0.6)',
                    borderRadius: 4,
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: true,
                    position: 'top',
                    labels: { boxWidth: 10, padding: 16 }
                }
            },
            scales: {
                y: {
                    grid: { color: 'rgba(255,255,255,0.05)' },
                    ticks: { callback: v => `${v}` }
                },
                x: { grid: { display: false } }
            }
        }
    });
}

function renderConsistencyChart(data) {
    const ctx = document.getElementById('consistencyChart');
    if (consistencyChart) consistencyChart.destroy();

    // Build last 14 days labels
    const labels = [];
    const counts = [];
    for (let i = 13; i >= 0; i--) {
        const d = new Date();
        d.setDate(d.getDate() - i);
        const iso = d.toISOString().split('T')[0];
        labels.push(formatDateShort(iso));
        const row = (data || []).find(r => r.date === iso);
        counts.push(row ? parseInt(row.count) : 0);
    }

    consistencyChart = new Chart(ctx, {
        type: 'bar',
        data: {
            labels,
            datasets: [{
                label: 'Exercises',
                data: counts,
                backgroundColor: counts.map(c =>
                    c > 0 ? 'rgba(59,130,246,0.7)' : 'rgba(59,130,246,0.15)'),
                borderRadius: 6,
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: { stepSize: 1 },
                    grid: { color: 'rgba(255,255,255,0.05)' }
                },
                x: { grid: { display: false } }
            }
        }
    });
}

function renderMacrosChart(today) {
    const ctx    = document.getElementById('macrosChart');
    const legend = document.getElementById('macroLegend');
    const empty  = document.getElementById('macroEmpty');
    const area   = document.getElementById('macroChartArea');

    const p = today.protein || 0;
    const c = today.carbs   || 0;
    const f = today.fat     || 0;
    const total = p + c + f;

    if (total === 0) {
        area.style.display  = 'none';
        empty.style.display = 'block';
        return;
    }
    area.style.display  = 'flex';
    empty.style.display = 'none';

    if (macrosChart) macrosChart.destroy();
    macrosChart = new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: ['Protein', 'Carbs', 'Fat'],
            datasets: [{
                data: [p, c, f],
                backgroundColor: ['#22c55e', '#3b82f6', '#f59e0b'],
                borderWidth: 0,
                hoverOffset: 6,
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: { callbacks: { label: ctx => ` ${ctx.raw}g (${Math.round((ctx.raw/total)*100)}%)` } }
            },
            cutout: '70%',
        }
    });

    // Custom legend
    const items = [
        { label: 'Protein', val: `${Math.round(p)}g`, color: '#22c55e', pct: Math.round((p/total)*100) },
        { label: 'Carbs',   val: `${Math.round(c)}g`, color: '#3b82f6', pct: Math.round((c/total)*100) },
        { label: 'Fat',     val: `${Math.round(f)}g`, color: '#f59e0b', pct: Math.round((f/total)*100) },
    ];
    legend.innerHTML = items.map(i => `
        <div class="d-flex align-items-center justify-content-between mb-2">
            <div class="d-flex align-items-center gap-2">
                <span style="width:10px;height:10px;border-radius:50%;background:${i.color};display:inline-block"></span>
                <span class="fs-sm text-muted-ft">${i.label}</span>
            </div>
            <div class="text-end">
                <span class="fw-700 fs-sm">${i.val}</span>
                <span class="text-faint fs-xs ms-1">${i.pct}%</span>
            </div>
        </div>
    `).join('');
}

/* ── Goals List ──────────────────────────────────────────── */
function renderGoals(goals, profile) {
    const el = document.getElementById('goalsListDash');
    if (!goals || goals.length === 0) {
        el.innerHTML = `
            <div class="empty-state" style="padding:24px 0">
                <div class="empty-state-icon" style="font-size:2rem"><i class="bi bi-trophy"></i></div>
                <p style="margin:0" class="fs-sm">No active goals. <a href="${ftUrl('/goals.php')}">Set one!</a></p>
            </div>`;
        return;
    }

    el.innerHTML = goals.map(g => {
        const pct = g.target_value > 0
            ? Math.min(Math.round((g.current_value / g.target_value) * 100), 100)
            : 0;
        const deadline = g.deadline ? `Due: ${formatDate(g.deadline)}` : '';
        return `
        <div class="mb-3">
            <div class="d-flex justify-content-between align-items-start mb-1">
                <span class="fw-600 fs-sm">${g.title}</span>
                <span class="fs-xs text-muted-ft">${pct}%</span>
            </div>
            <div class="progress" style="height:6px">
                <div class="progress-bar" style="width:${pct}%"></div>
            </div>
            <div class="d-flex justify-content-between mt-1">
                <span class="fs-xs text-muted-ft">${g.current_value} / ${g.target_value} ${g.unit}</span>
                <span class="fs-xs text-faint">${deadline}</span>
            </div>
        </div>`;
    }).join('<div class="divider" style="margin:10px 0"></div>');
}

/* ── Recent Workouts ─────────────────────────────────────── */
function renderRecentWorkouts(workouts) {
    const el = document.getElementById('recentWorkoutsDash');
    if (!workouts || workouts.length === 0) {
        el.innerHTML = `
            <div class="empty-state" style="padding:24px 0">
                <div class="empty-state-icon" style="font-size:2rem"><i class="bi bi-person-walking"></i></div>
                <p style="margin:0" class="fs-sm">No workouts yet. <a href="${ftUrl('/today.php')}">Log one!</a></p>
            </div>`;
        return;
    }

    const muscleColors = {
        chest: 'blue', back: 'green', legs: 'orange', shoulders: 'blue',
        arms: 'green', core: 'orange', cardio: 'red', full_body: 'blue', default: 'gray'
    };

    el.innerHTML = `<div class="table-responsive"><table class="table mb-0">
        <thead><tr>
            <th>Exercise</th><th>Group</th><th>Sets×Reps</th><th>Date</th>
        </tr></thead>
        <tbody>
        ${workouts.map(w => `
            <tr>
                <td class="fw-600 fs-sm">${w.exercise_name}</td>
                <td><span class="badge-pill badge-${muscleColors[w.muscle_group] || 'gray'}">${w.muscle_group}</span></td>
                <td class="fs-sm text-muted-ft">${w.sets}×${w.reps}${w.weight_kg > 0 ? ` @ ${w.weight_kg}kg` : ''}</td>
                <td class="fs-xs text-faint">${formatDateShort(w.date)}</td>
            </tr>
        `).join('')}
        </tbody>
    </table></div>`;
}

/* ── Init ─────────────────────────────────────────────────── */
document.addEventListener('DOMContentLoaded', () => {
    const datePicker = document.getElementById('dashDate');
    loadDashboard(datePicker.value || todayISO());

    datePicker?.addEventListener('change', () => {
        loadDashboard(datePicker.value);
    });
});
