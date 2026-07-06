/**
 * diet.js — Diet Tracker Page Logic
 */
let dietChart = null;
let profile   = {};

async function loadDietPage(date) {
    try {
        const data = await API.get('/gym/api/diet.php', { date });
        renderDietStats(data);
        renderDietMeals(data);
    } catch {
        Toast.show('Failed to load diet data.', 'error');
    }
    loadDietChart();
}

function renderDietStats(data) {
    const t = data.totals || {};
    const cal     = Math.round(t.calories  || 0);
    const protein = Math.round(t.protein_g || 0);
    const carbs   = Math.round(t.carbs_g   || 0);
    const fat     = Math.round(t.fat_g     || 0);

    document.getElementById('dCalories').textContent = cal;
    document.getElementById('dProtein').textContent  = protein + 'g';
    document.getElementById('dCarbs').textContent    = carbs + 'g';
    document.getElementById('dFat').textContent      = fat + 'g';

    const calTarget  = profile.calorie_target   || 2000;
    const protTarget = profile.protein_target_g || 150;
    const carbTarget = profile.carb_target_g    || 250;
    const fatTarget  = profile.fat_target_g     || 65;

    document.getElementById('calPctBar').style.width    = `${Math.min((cal/calTarget)*100,110)}%`;
    document.getElementById('calPctLabel').textContent  = `${cal} / ${calTarget} kcal`;
    document.getElementById('protPctBar').style.width   = `${Math.min((protein/protTarget)*100,100)}%`;
    document.getElementById('protPctLabel').textContent = `${protein} / ${protTarget}g`;
    document.getElementById('carbPctBar').style.width   = `${Math.min((carbs/carbTarget)*100,100)}%`;
    document.getElementById('carbPctLabel').textContent = `${carbs} / ${carbTarget}g`;
    document.getElementById('fatPctBar').style.width    = `${Math.min((fat/fatTarget)*100,100)}%`;
    document.getElementById('fatPctLabel').textContent  = `${fat} / ${fatTarget}g`;

    // Over target indicator
    if (cal > calTarget + 100) {
        document.getElementById('calPctBar').className = 'progress-bar red';
    } else {
        document.getElementById('calPctBar').className = 'progress-bar';
    }
}

function renderDietMeals(data) {
    const el = document.getElementById('dietMealList');
    const entries = data.entries || [];

    if (entries.length === 0) {
        el.innerHTML = emptyStateHTML('bi-egg-fried', 'No meals logged',
            'Use the Log Food button to start tracking.',
            `<button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addFoodModal">Log Food</button>`);
        return;
    }

    const mealIcons = {
        breakfast:'🌅', lunch:'☀️', dinner:'🌙', snack:'🍎',
        pre_workout:'⚡', post_workout:'💪'
    };
    const grouped = data.grouped || {};

    el.innerHTML = Object.entries(grouped).map(([type, items]) => {
        const typeTotal = items.reduce((s,i) => s + parseFloat(i.calories||0), 0);
        return `
        <div class="mb-4">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <div class="fs-sm fw-700">
                    ${mealIcons[type] || '🍽️'} ${type.replace('_',' ').replace(/\b\w/g,c=>c.toUpperCase())}
                </div>
                <span class="badge-pill badge-green">${Math.round(typeTotal)} kcal</span>
            </div>
            ${items.map(item => `
            <div class="d-flex align-items-center justify-content-between py-2 rounded-ft px-3 mb-1"
                 style="background:var(--surface-2)">
                <div>
                    <div class="fw-600 fs-sm">${item.food_name}</div>
                    <div class="fs-xs text-muted-ft">
                        ${item.quantity_g}g &nbsp;·&nbsp;
                        P:<b>${Math.round(item.protein_g)}g</b> &nbsp;
                        C:<b>${Math.round(item.carbs_g)}g</b> &nbsp;
                        F:<b>${Math.round(item.fat_g)}g</b>
                    </div>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <span class="fw-700 text-primary fs-sm">${Math.round(item.calories)}</span>
                    <button class="btn btn-danger-soft btn-sm" onclick="deleteDietEntry(${item.id})">
                        <i class="bi bi-trash"></i>
                    </button>
                </div>
            </div>`).join('')}
        </div>`;
    }).join('<div class="divider"></div>');
}

async function loadDietChart() {
    try {
        const [dietData, workoutData] = await Promise.all([
            API.get('/gym/api/analytics.php', { period: 'weekly' }),
            API.get('/gym/api/workouts.php', { limit: 100 }),
        ]);

        // Build 14-day calorie data
        const labels = [], consumed = [], target = profile.calorie_target || 2000;
        for (let i = 13; i >= 0; i--) {
            const d = new Date(); d.setDate(d.getDate() - i);
            labels.push(formatDateShort(d.toISOString().split('T')[0]));
        }

        // Use dashboard-style per-day calorie data
        const calResp = await API.get('/api/dashboard.php', {});
        const trend = calResp.charts?.calorie_trend || [];

        const dayMap = {};
        trend.forEach(r => { dayMap[r.date] = Math.round(r.consumed || 0); });

        const vals = [];
        for (let i = 13; i >= 0; i--) {
            const d = new Date(); d.setDate(d.getDate() - i);
            const iso = d.toISOString().split('T')[0];
            vals.push(dayMap[iso] || 0);
        }

        if (dietChart) dietChart.destroy();
        const ctx = document.getElementById('dietCalChart');
        dietChart = new Chart(ctx, {
            type: 'line',
            data: {
                labels,
                datasets: [
                    {
                        label: 'Calories Consumed',
                        data: vals,
                        borderColor: '#22c55e',
                        backgroundColor: 'rgba(34,197,94,0.1)',
                        fill: true,
                        tension: 0.4,
                        pointRadius: 4,
                    },
                    {
                        label: 'Target',
                        data: Array(14).fill(target),
                        borderColor: 'rgba(59,130,246,0.5)',
                        borderDash: [6, 3],
                        borderWidth: 2,
                        pointRadius: 0,
                        fill: false,
                    }
                ]
            },
            options: {
                responsive: true, maintainAspectRatio: false,
                plugins: { legend: { display: true, position: 'top', labels: { boxWidth: 10 } } },
                scales: {
                    y: { beginAtZero: false, grid: { color: 'rgba(255,255,255,0.05)' } },
                    x: { grid: { display: false } }
                }
            }
        });
    } catch (err) {
        console.error('Chart error', err);
    }
}

/* ── Modal Save ──────────────────────────────────────────── */
document.getElementById('saveFoodBtn')?.addEventListener('click', async () => {
    const form = document.getElementById('modalFoodForm');
    if (!form.checkValidity()) { form.reportValidity(); return; }
    const btn  = document.getElementById('saveFoodBtn');
    const data = serializeForm(form);
    setLoading(btn, true);
    try {
        const res = await API.post('/gym/api/diet.php', data);
        if (res.success) {
            Toast.show('Food logged! 🥗');
            bootstrap.Modal.getInstance(document.getElementById('addFoodModal'))?.hide();
            form.reset();
            form.querySelector('[name=date]').value = document.getElementById('dietDate').value;
            loadDietPage(document.getElementById('dietDate').value);
        }
    } catch {
        Toast.show('Failed to log.', 'error');
    } finally {
        setLoading(btn, false, 'Log Food');
    }
});

async function deleteDietEntry(id) {
    if (!confirmDelete('Remove this food entry?')) return;
    try {
        await API.delete('/gym/api/diet.php', { id });
        Toast.show('Removed.');
        loadDietPage(document.getElementById('dietDate').value);
    } catch {
        Toast.show('Failed.', 'error');
    }
}

/* ── Date sync ───────────────────────────────────────────── */
document.getElementById('dietDate')?.addEventListener('change', e => {
    document.getElementById('foodDate').value = e.target.value;
    loadDietPage(e.target.value);
});

document.addEventListener('DOMContentLoaded', async () => {
    try { profile = await API.get('/gym/api/profile.php'); } catch {}
    const date = document.getElementById('dietDate').value || todayISO();
    loadDietPage(date);
});
