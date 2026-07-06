/**
 * workouts.js — Workout Tracker Page Logic
 */
let allWorkouts   = [];
let muscleChart   = null;
let wkVolumeChart = null;

async function loadWorkoutData() {
    try {
        const data = await API.get('/gym/api/workouts.php', { limit: 200 });
        allWorkouts = data;
        renderStats(data);
        renderMuscleChart(data);
        renderVolumeChart(data);
        renderTable(data);
    } catch (err) {
        Toast.show('Failed to load workouts.', 'error');
    }
}

/* ── Stats ────────────────────────────────────────────────── */
function renderStats(workouts) {
    const sessions = new Set(workouts.map(w => w.date)).size;
    const burned   = workouts.reduce((s, w) => s + parseInt(w.calories_burned || 0), 0);

    // This week
    const mon = new Date(); mon.setDate(mon.getDate() - (mon.getDay() || 7) + 1);
    const weekStart = mon.toISOString().split('T')[0];
    const thisWeek  = new Set(workouts.filter(w => w.date >= weekStart).map(w => w.date)).size;

    // Streak
    let streak = 0;
    const dates = [...new Set(workouts.map(w => w.date))].sort().reverse();
    let check = todayISO();
    for (const d of dates) {
        if (d === check) { streak++; check = new Date(new Date(check) - 86400000).toISOString().split('T')[0]; }
        else if (d < check) break;
    }

    document.getElementById('statSessions').textContent = sessions;
    document.getElementById('statBurned').textContent   = fmtNum(burned);
    document.getElementById('statWeek').textContent     = thisWeek;
    document.getElementById('statStreak').textContent   = streak;
}

/* ── Muscle Group Doughnut ──────────────────────────────── */
function renderMuscleChart(workouts) {
    const counts = {};
    workouts.forEach(w => { counts[w.muscle_group] = (counts[w.muscle_group] || 0) + 1; });

    if (muscleChart) muscleChart.destroy();
    const ctx = document.getElementById('muscleGroupChart');

    const colors = ['#22c55e','#3b82f6','#f59e0b','#ef4444','#a855f7','#06b6d4','#ec4899','#84cc16'];
    const labels = Object.keys(counts);
    const values = Object.values(counts);

    muscleChart = new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels,
            datasets: [{ data: values, backgroundColor: colors.slice(0, labels.length), borderWidth: 0, hoverOffset: 6 }]
        },
        options: {
            responsive: true, maintainAspectRatio: false,
            cutout: '65%',
            plugins: {
                legend: { position: 'right', labels: { boxWidth: 10, padding: 12 } }
            }
        }
    });
}

/* ── Weekly Volume Chart ─────────────────────────────────── */
function renderVolumeChart(workouts) {
    const weeks = [];
    for (let i = 7; i >= 0; i--) {
        const d = new Date(); d.setDate(d.getDate() - d.getDay() + 1 - i * 7);
        const start = d.toISOString().split('T')[0];
        const end = new Date(d); end.setDate(end.getDate() + 6);
        const endStr = end.toISOString().split('T')[0];
        const count = workouts.filter(w => w.date >= start && w.date <= endStr).length;
        weeks.push({ label: 'Wk ' + start.slice(5), count });
    }

    if (wkVolumeChart) wkVolumeChart.destroy();
    const ctx = document.getElementById('volumeChart');
    wkVolumeChart = new Chart(ctx, {
        type: 'bar',
        data: {
            labels: weeks.map(w => w.label),
            datasets: [{
                label: 'Exercises Logged',
                data: weeks.map(w => w.count),
                backgroundColor: 'rgba(34,197,94,0.7)',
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

/* ── Table Render ─────────────────────────────────────────── */
function renderTable(workouts) {
    const el = document.getElementById('workoutTableWrap');
    if (!workouts || workouts.length === 0) {
        el.innerHTML = emptyStateHTML('bi-activity', 'No workouts logged', 'Start by logging your first exercise!',
            `<a href="${ftUrl('/today.php')}" class="btn btn-primary btn-sm">Log Now</a>`);
        return;
    }

    const muscleColors = {
        chest:'blue', back:'green', legs:'orange', shoulders:'blue',
        arms:'green', core:'orange', cardio:'red', full_body:'blue', default:'gray'
    };

    el.innerHTML = `<div class="table-responsive"><table class="table mb-0">
        <thead><tr>
            <th>Date</th><th>Exercise</th><th>Group</th>
            <th>Sets</th><th>Reps</th><th>Weight</th><th>Duration</th><th>🔥</th><th>Notes</th><th></th>
        </tr></thead>
        <tbody>
        ${workouts.map(w => `<tr>
            <td class="fs-xs text-muted-ft">${formatDate(w.date)}</td>
            <td class="fw-600 fs-sm">${w.exercise_name}</td>
            <td><span class="badge-pill badge-${muscleColors[w.muscle_group]||'gray'}">${w.muscle_group}</span></td>
            <td class="fs-sm">${w.sets}</td>
            <td class="fs-sm">${w.reps}</td>
            <td class="fs-sm">${w.weight_kg > 0 ? w.weight_kg+'kg' : 'BW'}</td>
            <td class="fs-xs text-muted-ft">${w.duration_min}min</td>
            <td class="fs-xs text-muted-ft">${w.calories_burned}</td>
            <td class="fs-xs text-faint" style="max-width:150px;overflow:hidden;text-overflow:ellipsis">${w.notes||''}</td>
            <td>
                <button class="btn btn-danger-soft btn-sm" onclick="delWorkout(${w.id})">
                    <i class="bi bi-trash"></i>
                </button>
            </td>
        </tr>`).join('')}
        </tbody>
    </table></div>`;
}

/* ── Filters ─────────────────────────────────────────────── */
function applyFilters() {
    const search = document.getElementById('searchExercise').value.toLowerCase();
    const group  = document.getElementById('filterGroup').value;
    const date   = document.getElementById('filterDate').value;

    let filtered = allWorkouts.filter(w => {
        const matchSearch = !search || w.exercise_name.toLowerCase().includes(search);
        const matchGroup  = !group  || w.muscle_group === group;
        const matchDate   = !date   || w.date === date;
        return matchSearch && matchGroup && matchDate;
    });
    renderTable(filtered);
}

document.getElementById('searchExercise')?.addEventListener('input', applyFilters);
document.getElementById('filterGroup')?.addEventListener('change', applyFilters);
document.getElementById('filterDate')?.addEventListener('change', applyFilters);
document.getElementById('clearFilter')?.addEventListener('click', () => {
    document.getElementById('filterDate').value = '';
    document.getElementById('searchExercise').value = '';
    document.getElementById('filterGroup').value = '';
    renderTable(allWorkouts);
});

/* ── Add via Modal ───────────────────────────────────────── */
document.getElementById('saveWorkoutBtn')?.addEventListener('click', async () => {
    const form = document.getElementById('modalWorkoutForm');
    if (!form.checkValidity()) { form.reportValidity(); return; }
    const btn = document.getElementById('saveWorkoutBtn');
    const data = serializeForm(form);
    setLoading(btn, true);
    try {
        const res = await API.post('/gym/api/workouts.php', data);
        if (res.success) {
            Toast.show(`Exercise saved! ~${res.calories_burned} kcal burned 🔥`);
            bootstrap.Modal.getInstance(document.getElementById('addWorkoutModal'))?.hide();
            form.reset();
            form.querySelector('[name=date]').value = todayISO();
            loadWorkoutData();
        }
    } catch {
        Toast.show('Failed to save.', 'error');
    } finally {
        setLoading(btn, false, 'Save Exercise');
    }
});

async function delWorkout(id) {
    if (!confirmDelete('Delete this exercise?')) return;
    try {
        await API.delete('/gym/api/workouts.php', { id });
        Toast.show('Deleted.');
        allWorkouts = allWorkouts.filter(w => w.id != id);
        renderStats(allWorkouts);
        renderMuscleChart(allWorkouts);
        renderVolumeChart(allWorkouts);
        renderTable(allWorkouts);
    } catch {
        Toast.show('Failed to delete.', 'error');
    }
}

document.addEventListener('DOMContentLoaded', loadWorkoutData);
