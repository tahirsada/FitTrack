/**
 * today.js — Today's Progress Form Logic
 */

/* ── Shared State ─────────────────────────────────────────── */
let logDate = document.getElementById('logDate')?.value || todayISO();
let lastWeight = null;
let profile = {};

/* ── Tab Switching ────────────────────────────────────────── */
document.querySelectorAll('.section-tab').forEach(tab => {
    tab.addEventListener('click', () => {
        const key = tab.dataset.tab;
        document.querySelectorAll('.section-tab').forEach(t => t.classList.remove('active'));
        document.querySelectorAll('.tab-pane').forEach(p => p.style.display = 'none');
        tab.classList.add('active');
        const pane = document.getElementById(`pane-${key}`);
        if (pane) {
            pane.style.display = 'block';
            pane.classList.remove('animate-fade-in');
            void pane.offsetWidth;
            pane.classList.add('animate-fade-in');
        }
    });
});

/* ── Date Change ──────────────────────────────────────────── */
document.getElementById('logDate')?.addEventListener('change', e => {
    logDate = e.target.value;
    loadWorkouts();
    loadDiet();
    loadWater();
    loadSupplements();
    loadNotes();
});

/* ══════════════════════════════════════════════════════════
   WORKOUT TAB
   ══════════════════════════════════════════════════════════ */
async function loadWorkouts() {
    try {
        const data = await API.get('/gym/api/workouts.php', { date: logDate });
        renderWorkoutList(data);
    } catch {}
}

function renderWorkoutList(workouts) {
    const el  = document.getElementById('workoutList');
    const badge = document.getElementById('calBurnedBadge');
    let totalBurned = 0;

    if (!workouts || workouts.length === 0) {
        el.innerHTML = `<div class="empty-state" style="padding:32px 0">
            <div class="empty-state-icon"><i class="bi bi-activity"></i></div>
            <h4>No exercises logged yet</h4>
            <p>Add your first exercise using the form on the left.</p>
        </div>`;
        badge.textContent = '0 kcal burned';
        return;
    }

    const muscleColors = {
        chest: 'blue', back: 'green', legs: 'orange', shoulders: 'blue',
        arms: 'green', core: 'orange', cardio: 'red', full_body: 'blue',
        hiit: 'red', yoga: 'green', default: 'gray'
    };

    el.innerHTML = `<div class="table-responsive"><table class="table mb-0">
        <thead><tr>
            <th>Exercise</th><th>Group</th><th>Sets×Reps</th><th>Weight</th><th>🔥</th><th></th>
        </tr></thead>
        <tbody>
        ${workouts.map(w => {
            totalBurned += parseInt(w.calories_burned || 0);
            return `<tr>
                <td class="fw-600 fs-sm">${w.exercise_name}</td>
                <td><span class="badge-pill badge-${muscleColors[w.muscle_group] || 'gray'}">${w.muscle_group}</span></td>
                <td class="fs-sm">${w.sets}×${w.reps}</td>
                <td class="fs-sm text-muted-ft">${w.weight_kg > 0 ? w.weight_kg + 'kg' : 'BW'}</td>
                <td class="fs-xs text-muted-ft">${w.calories_burned} kcal</td>
                <td>
                    <button class="btn btn-danger-soft btn-sm" onclick="deleteWorkout(${w.id})">
                        <i class="bi bi-trash"></i>
                    </button>
                </td>
            </tr>`;
        }).join('')}
        </tbody>
    </table></div>`;

    badge.textContent = `${totalBurned} kcal burned`;
}

// Calorie burn estimate
function updateBurnEstimate() {
    const group  = document.getElementById('muscleGroup')?.value || 'default';
    const durMin = parseInt(document.getElementById('durationMin')?.value) || 0;
    const weight = profile.weight_kg || 75;

    const mets = {
        cardio: 7, weights: 4, hiit: 8, yoga: 3, sports: 6, swimming: 6,
        walking: 3.5, cycling: 7.5, default: 4,
        chest: 4, back: 4, legs: 4, shoulders: 4, arms: 4, core: 3, full_body: 4,
    };
    const met   = mets[group] || 4;
    const kcal  = Math.round(met * weight * (durMin / 60));
    const el    = document.getElementById('burnEstimate');
    if (el) el.textContent = `🔥 Estimated burn: ~${kcal} kcal`;
}

document.getElementById('muscleGroup')?.addEventListener('change', updateBurnEstimate);
document.getElementById('durationMin')?.addEventListener('input', updateBurnEstimate);

document.getElementById('workoutForm')?.addEventListener('submit', async e => {
    e.preventDefault();
    const btn  = document.getElementById('workoutSubmitBtn');
    const data = serializeForm(e.target);
    data.date  = logDate;
    setLoading(btn, true);
    try {
        const res = await API.post('/gym/api/workouts.php', data);
        if (res.success) {
            Toast.show(`Exercise added! ~${res.calories_burned} kcal burned 🔥`);
            e.target.reset();
            e.target.querySelector('[name=sets]').value = 3;
            e.target.querySelector('[name=reps]').value = 10;
            e.target.querySelector('[name=duration_min]').value = 45;
            loadWorkouts();
            updateBurnEstimate();
        }
    } catch (err) {
        Toast.show('Failed to save exercise.', 'error');
    } finally {
        setLoading(btn, false, 'Add Exercise');
    }
});

async function deleteWorkout(id) {
    if (!confirmDelete('Remove this exercise?')) return;
    try {
        await API.delete('/gym/api/workouts.php', { id });
        Toast.show('Exercise removed.');
        loadWorkouts();
    } catch {
        Toast.show('Failed to delete.', 'error');
    }
}

/* ══════════════════════════════════════════════════════════
   DIET TAB
   ══════════════════════════════════════════════════════════ */
async function loadDiet() {
    try {
        const data = await API.get('/gym/api/diet.php', { date: logDate });
        renderMealList(data);
    } catch {}
}

function renderMealList(data) {
    const t = data.totals || {};
    document.getElementById('dietTotalCal').textContent     = Math.round(t.calories || 0);
    document.getElementById('dietTotalProtein').textContent = `${Math.round(t.protein_g || 0)}g`;
    document.getElementById('dietTotalCarbs').textContent   = `${Math.round(t.carbs_g || 0)}g`;
    document.getElementById('dietTotalFat').textContent     = `${Math.round(t.fat_g || 0)}g`;

    const el = document.getElementById('mealList');
    const entries = data.entries || [];

    if (entries.length === 0) {
        el.innerHTML = `<div class="empty-state" style="padding:24px 0">
            <div class="empty-state-icon"><i class="bi bi-egg-fried"></i></div>
            <h4>No meals logged yet</h4>
            <p>Track your first meal to see nutrition totals here.</p>
        </div>`;
        return;
    }

    const grouped = data.grouped || {};
    const mealIcons = {
        breakfast: '🌅', lunch: '☀️', dinner: '🌙', snack: '🍎',
        pre_workout: '⚡', post_workout: '💪'
    };

    el.innerHTML = Object.entries(grouped).map(([type, items]) => `
        <div class="mb-3">
            <div class="fs-xs fw-600 text-muted-ft text-uppercase mb-2" style="letter-spacing:0.5px">
                ${mealIcons[type] || '🍽️'} ${type.replace('_', ' ')}
            </div>
            ${items.map(item => `
            <div class="d-flex align-items-center justify-content-between py-2 border-bottom" style="border-color:var(--border)!important">
                <div>
                    <div class="fw-600 fs-sm">${item.food_name}</div>
                    <div class="fs-xs text-muted-ft">${item.quantity_g}g · P:${Math.round(item.protein_g)}g C:${Math.round(item.carbs_g)}g F:${Math.round(item.fat_g)}g</div>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <span class="fw-700 fs-sm text-primary">${Math.round(item.calories)} kcal</span>
                    <button class="btn btn-danger-soft btn-sm" onclick="deleteMeal(${item.id})">
                        <i class="bi bi-trash"></i>
                    </button>
                </div>
            </div>`).join('')}
        </div>
    `).join('');
}

document.getElementById('dietForm')?.addEventListener('submit', async e => {
    e.preventDefault();
    const btn  = document.getElementById('dietSubmitBtn');
    const data = serializeForm(e.target);
    data.date  = logDate;
    setLoading(btn, true);
    try {
        const res = await API.post('/gym/api/diet.php', data);
        if (res.success) {
            Toast.show('Food logged! 🥗');
            e.target.reset();
            loadDiet();
        }
    } catch {
        Toast.show('Failed to log food.', 'error');
    } finally {
        setLoading(btn, false, '+ Log Food');
    }
});

async function deleteMeal(id) {
    if (!confirmDelete('Remove this food entry?')) return;
    try {
        await API.delete('/gym/api/diet.php', { id });
        Toast.show('Meal entry removed.');
        loadDiet();
    } catch {
        Toast.show('Failed to delete.', 'error');
    }
}

/* ══════════════════════════════════════════════════════════
   BODY TAB
   ══════════════════════════════════════════════════════════ */
document.getElementById('bodyWeight')?.addEventListener('input', e => {
    const val  = parseFloat(e.target.value);
    const el   = document.getElementById('weightChange');
    if (!el) return;
    if (lastWeight && val) {
        const diff = (val - lastWeight).toFixed(1);
        const sign = diff >= 0 ? '+' : '';
        el.textContent = `Change from last log: ${sign}${diff} kg (was ${lastWeight} kg)`;
        el.style.color = diff > 0 ? 'var(--warning)' : 'var(--primary)';
    } else {
        el.textContent = lastWeight ? `Last logged: ${lastWeight} kg` : 'Enter weight to see change from last log';
        el.style.color = '';
    }
});

document.getElementById('bodyForm')?.addEventListener('submit', async e => {
    e.preventDefault();
    const btn  = document.getElementById('bodySubmitBtn');
    const data = serializeForm(e.target);
    data.date  = logDate;
    setLoading(btn, true);

    const promises = [];

    // Weight log
    if (data.weight_kg && parseFloat(data.weight_kg) > 0) {
        promises.push(API.post('/gym/api/weight.php', {
            date: logDate, weight_kg: data.weight_kg, notes: data.notes
        }));
    }

    // Measurements — only if any field filled
    const hasMeasurements = ['waist_cm','chest_cm','arms_cm','thighs_cm','hips_cm','shoulders_cm']
        .some(k => data[k] && parseFloat(data[k]) > 0);
    if (hasMeasurements) {
        promises.push(API.post('/gym/api/measurements.php', { ...data, date: logDate }));
    }

    try {
        await Promise.all(promises);
        Toast.show('Body stats saved! ⚖️');
        e.target.reset();
        loadLastWeight();
    } catch {
        Toast.show('Failed to save body stats.', 'error');
    } finally {
        setLoading(btn, false, '💾 Save Body Stats');
    }
});

async function loadLastWeight() {
    try {
        const data = await API.get('/gym/api/weight.php', { limit: 1 });
        if (data.logs && data.logs.length > 0) {
            lastWeight = parseFloat(data.logs[0].weight_kg);
            const el = document.getElementById('weightChange');
            if (el) el.textContent = `Last logged: ${lastWeight} kg`;
        }
    } catch {}
}

/* ══════════════════════════════════════════════════════════
   WATER TAB
   ══════════════════════════════════════════════════════════ */
async function loadWater() {
    try {
        const data = await API.get('/gym/api/water.php', { date: logDate });
        renderWaterUI(data);
    } catch {}
}

function renderWaterUI(data) {
    const total = parseFloat(data.total || 0);
    const goal  = 3.0;
    const pct   = Math.min((total / goal) * 100, 100);

    document.getElementById('waterTotal').textContent = `${total.toFixed(2)} L`;
    document.getElementById('waterProgressBar').style.width = `${pct}%`;

    const el = document.getElementById('waterEntries');
    const entries = data.entries || [];
    if (entries.length === 0) {
        el.innerHTML = `<p class="text-muted-ft fs-sm text-center">No entries yet today.</p>`;
        return;
    }
    el.innerHTML = `<div class="fs-xs fw-600 text-muted-ft text-uppercase mb-2" style="letter-spacing:0.5px">Today's Entries</div>
    ${entries.map(e => `
        <div class="d-flex justify-content-between align-items-center py-2 border-bottom" style="border-color:var(--border)!important">
            <span class="fs-sm"><i class="bi bi-droplet-fill me-1" style="color:var(--accent)"></i>${e.amount_liters} L</span>
            <button class="btn btn-danger-soft btn-sm" onclick="deleteWater(${e.id})">
                <i class="bi bi-trash"></i>
            </button>
        </div>`).join('')}`;
}

async function addWater(amount) {
    try {
        await API.post('/gym/api/water.php', { date: logDate, amount_liters: amount });
        Toast.show(`${amount}L logged! 💧`);
        loadWater();
    } catch {
        Toast.show('Failed to log water.', 'error');
    }
}

document.querySelectorAll('.quick-water').forEach(btn => {
    btn.addEventListener('click', () => addWater(parseFloat(btn.dataset.amount)));
});

document.getElementById('waterForm')?.addEventListener('submit', async e => {
    e.preventDefault();
    const data = serializeForm(e.target);
    await addWater(parseFloat(data.amount_liters));
    e.target.reset();
});

async function deleteWater(id) {
    if (!confirmDelete('Remove this water entry?')) return;
    await API.delete('/gym/api/water.php', { id });
    loadWater();
}

/* ══════════════════════════════════════════════════════════
   SUPPLEMENTS TAB
   ══════════════════════════════════════════════════════════ */
async function loadSupplements() {
    try {
        const data = await API.get('/gym/api/supplements.php', { date: logDate });
        renderSuppList(data);
    } catch {}
}

function renderSuppList(supps) {
    const el = document.getElementById('suppList');
    if (!supps || supps.length === 0) {
        el.innerHTML = `<div class="empty-state" style="padding:20px 0">
            <div class="empty-state-icon" style="font-size:2rem"><i class="bi bi-capsule"></i></div>
            <p class="fs-sm" style="margin:0">No supplements logged today.</p>
        </div>`;
        return;
    }
    el.innerHTML = supps.map(s => `
        <div class="d-flex justify-content-between align-items-center py-2 border-bottom" style="border-color:var(--border)!important">
            <span class="supplement-chip checked">
                <i class="bi bi-check-circle-fill"></i> ${s.name}
            </span>
            <button class="btn btn-danger-soft btn-sm" onclick="deleteSupp(${s.id})">
                <i class="bi bi-trash"></i>
            </button>
        </div>`).join('');
}

document.getElementById('suppForm')?.addEventListener('submit', async e => {
    e.preventDefault();
    const data = serializeForm(e.target);
    data.date  = logDate;
    try {
        await API.post('/gym/api/supplements.php', data);
        Toast.show(`${data.name} logged! 💊`);
        e.target.reset();
        loadSupplements();
    } catch {
        Toast.show('Failed to log supplement.', 'error');
    }
});

document.querySelectorAll('.supplement-chip').forEach(chip => {
    chip.addEventListener('click', async () => {
        const name = chip.dataset.name;
        try {
            await API.post('/gym/api/supplements.php', { date: logDate, name, taken: 1 });
            Toast.show(`${name} marked as taken! 💊`);
            chip.classList.add('checked');
            chip.querySelector('i').className = 'bi bi-check-circle-fill';
            loadSupplements();
        } catch {
            Toast.show('Failed.', 'error');
        }
    });
});

async function deleteSupp(id) {
    if (!confirmDelete('Remove supplement?')) return;
    await API.delete('/gym/api/supplements.php', { id });
    Toast.show('Removed.');
    loadSupplements();
}

/* ══════════════════════════════════════════════════════════
   NOTES TAB
   ══════════════════════════════════════════════════════════ */
async function loadNotes() {
    try {
        const data = await API.get('/gym/api/analytics.php', { period: 'notes', date: logDate });
    } catch {}

    // Simple: fetch from a notes endpoint — we'll query progress_notes directly
    // For now show a placeholder (will be wired to progress_notes table below)
    const el = document.getElementById('notesList');
    if (!el) return;
    // Attempt fetch
    try {
        const res = await fetch(ftUrl(`/api/notes.php?date=${logDate}`));
        if (res.ok) {
            const notes = await res.json();
            renderNotes(notes);
        }
    } catch {}
}

function renderNotes(notes) {
    const el = document.getElementById('notesList');
    if (!el) return;
    if (!notes || notes.length === 0) return;
    el.innerHTML = `<div class="divider"></div>
    <div class="fs-xs fw-600 text-muted-ft text-uppercase mb-2" style="letter-spacing:0.5px">Previous Notes</div>
    ${notes.map(n => `
        <div class="card mb-2" style="border-radius:var(--radius)">
            <div class="card-body" style="padding:12px 16px">
                <div class="fs-xs text-muted-ft mb-1">${formatDate(n.date)}</div>
                <p class="fs-sm mb-0">${n.note}</p>
            </div>
        </div>`).join('')}`;
}

document.getElementById('noteForm')?.addEventListener('submit', async e => {
    e.preventDefault();
    const btn  = document.getElementById('noteSubmitBtn');
    const data = serializeForm(e.target);
    data.date  = logDate;
    setLoading(btn, true);
    try {
        const res = await API.post('/gym/api/notes.php', data);
        if (res.success) {
            Toast.show('Note saved! 📝');
            e.target.reset();
            loadNotes();
        }
    } catch {
        Toast.show('Failed to save note.', 'error');
    } finally {
        setLoading(btn, false, '💾 Save Note');
    }
});

/* ── Init ─────────────────────────────────────────────────── */
document.addEventListener('DOMContentLoaded', async () => {
    // Load profile for calorie estimations
    try {
        profile = await API.get('/gym/api/profile.php');
    } catch {}

    loadLastWeight();
    loadWorkouts();
    loadDiet();
    loadWater();
    loadSupplements();
    loadNotes();
    updateBurnEstimate();
});
