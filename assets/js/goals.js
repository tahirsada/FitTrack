/**
 * goals.js — Goals Page Logic
 */
let allGoals    = [];
let activeStatus = 'active';

async function loadGoals() {
    try {
        allGoals = await API.get('/gym/api/goals.php');
        renderGoals();
    } catch {
        Toast.show('Failed to load goals.', 'error');
    }
}

function renderGoals() {
    const el = document.getElementById('goalsGrid');
    const filtered = activeStatus === 'all'
        ? allGoals
        : allGoals.filter(g => g.status === activeStatus);

    if (filtered.length === 0) {
        el.innerHTML = `<div class="col-12">${emptyStateHTML(
            'bi-trophy', 'No goals here',
            activeStatus === 'active' ? 'Set your first goal to start tracking!' : 'No goals in this category.',
            activeStatus === 'active' ? `<button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addGoalModal">Set Goal</button>` : ''
        )}</div>`;
        return;
    }

    el.innerHTML = filtered.map(g => {
        const pct  = g.target_value > 0
            ? Math.min(Math.round((g.current_value / g.target_value) * 100), 100)
            : 0;
        const circ = 2 * Math.PI * 26;
        const off  = circ * (1 - pct / 100);

        const daysLeft = g.deadline
            ? Math.ceil((new Date(g.deadline) - new Date()) / 86400000)
            : null;
        const deadlineStr = g.deadline
            ? (daysLeft > 0 ? `${daysLeft} days left` : daysLeft === 0 ? 'Due today!' : 'Overdue')
            : '';
        const deadlineColor = daysLeft !== null && daysLeft <= 7 ? 'var(--warning)' : 'var(--text-muted)';

        const statusColors = {
            active: 'badge-green', achieved: 'badge-blue', abandoned: 'badge-gray'
        };
        const statusIcons = {
            active: 'bi-circle-fill', achieved: 'bi-trophy-fill', abandoned: 'bi-x-circle-fill'
        };

        return `
        <div class="col-12 col-md-6 col-lg-4">
            <div class="goal-card h-100">
                <div class="d-flex align-items-start gap-3">
                    <div class="goal-progress-ring">
                        <svg width="64" height="64" viewBox="0 0 64 64">
                            <circle cx="32" cy="32" r="26" fill="none" stroke="var(--surface-2)" stroke-width="6"/>
                            <circle cx="32" cy="32" r="26" fill="none"
                                stroke="${g.status==='achieved'?'#3b82f6':g.status==='abandoned'?'#475569':'#22c55e'}"
                                stroke-width="6"
                                stroke-dasharray="${circ}"
                                stroke-dashoffset="${off}"
                                stroke-linecap="round"
                                style="transform:rotate(-90deg);transform-origin:center"/>
                        </svg>
                        <div class="ring-text">${pct}%</div>
                    </div>
                    <div class="flex-1 min-width-0">
                        <div class="fw-700 fs-sm mb-1" style="line-height:1.3">${g.title}</div>
                        <span class="badge-pill ${statusColors[g.status] || 'badge-gray'} mb-2" style="font-size:0.65rem">
                            <i class="bi ${statusIcons[g.status] || 'bi-circle'}"></i>
                            ${g.status}
                        </span>
                        ${g.notes ? `<p class="text-muted-ft fs-xs mb-0 mt-1" style="line-height:1.4">${g.notes}</p>` : ''}
                    </div>
                </div>

                <div class="mt-3">
                    <div class="d-flex justify-content-between mb-1">
                        <span class="fs-xs text-muted-ft">Progress</span>
                        <span class="fs-xs fw-600">${g.current_value} / ${g.target_value} ${g.unit}</span>
                    </div>
                    <div class="progress" style="height:6px">
                        <div class="progress-bar ${g.status==='achieved'?'blue':''}" style="width:${pct}%"></div>
                    </div>
                    ${deadlineStr ? `<div class="fs-xs mt-1" style="color:${deadlineColor}">
                        <i class="bi bi-clock"></i> ${deadlineStr}
                        (${formatDate(g.deadline)})
                    </div>` : ''}
                </div>

                <div class="d-flex gap-2 mt-3">
                    <button class="btn btn-ghost btn-sm flex-1"
                            onclick="openUpdateModal(${JSON.stringify(g).replace(/"/g,'&quot;')})">
                        <i class="bi bi-pencil-fill me-1"></i> Update
                    </button>
                    <button class="btn btn-danger-soft btn-sm" onclick="deleteGoal(${g.id})">
                        <i class="bi bi-trash"></i>
                    </button>
                </div>
            </div>
        </div>`;
    }).join('');
}

/* ── Status Tabs ─────────────────────────────────────────── */
document.querySelectorAll('[data-gstatus]').forEach(tab => {
    tab.addEventListener('click', () => {
        document.querySelectorAll('[data-gstatus]').forEach(t => t.classList.remove('active'));
        tab.classList.add('active');
        activeStatus = tab.dataset.gstatus;
        renderGoals();
    });
});

/* ── Add Goal ────────────────────────────────────────────── */
document.getElementById('saveGoalBtn')?.addEventListener('click', async () => {
    const form = document.getElementById('goalForm');
    if (!form.checkValidity()) { form.reportValidity(); return; }
    const btn  = document.getElementById('saveGoalBtn');
    setLoading(btn, true);
    try {
        const res = await API.post('/gym/api/goals.php', serializeForm(form));
        if (res.success) {
            Toast.show('Goal set! 🏆');
            bootstrap.Modal.getInstance(document.getElementById('addGoalModal'))?.hide();
            form.reset();
            loadGoals();
        }
    } catch { Toast.show('Failed.', 'error'); }
    finally { setLoading(btn, false, 'Save Goal'); }
});

/* ── Update Progress ─────────────────────────────────────── */
function openUpdateModal(goal) {
    document.getElementById('updateGoalId').value    = goal.id;
    document.getElementById('updateGoalValue').value = goal.current_value;
    document.getElementById('updateGoalStatus').value = goal.status;
    document.getElementById('updateGoalTitle').textContent = goal.title;
    new bootstrap.Modal(document.getElementById('updateGoalModal')).show();
}

document.getElementById('saveProgressBtn')?.addEventListener('click', async () => {
    const id      = document.getElementById('updateGoalId').value;
    const val     = parseFloat(document.getElementById('updateGoalValue').value);
    const status  = document.getElementById('updateGoalStatus').value;
    const goal    = allGoals.find(g => g.id == id);
    if (!goal) return;

    const btn = document.getElementById('saveProgressBtn');
    setLoading(btn, true);
    try {
        await API.put('/gym/api/goals.php', { ...goal, id, current_value: val, status });
        Toast.show(status === 'achieved' ? '🏆 Goal achieved! Congratulations!' : 'Progress updated!');
        bootstrap.Modal.getInstance(document.getElementById('updateGoalModal'))?.hide();
        loadGoals();
    } catch { Toast.show('Failed.', 'error'); }
    finally { setLoading(btn, false, 'Update'); }
});

/* ── Delete ──────────────────────────────────────────────── */
async function deleteGoal(id) {
    if (!confirmDelete('Delete this goal?')) return;
    try {
        await API.delete('/gym/api/goals.php', { id });
        Toast.show('Goal deleted.');
        loadGoals();
    } catch { Toast.show('Failed.', 'error'); }
}

document.addEventListener('DOMContentLoaded', loadGoals);
