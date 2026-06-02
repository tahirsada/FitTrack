/**
 * ai_coach.js — AI Fitness Coach Page Logic
 */
let lastAiResponse = '';
let lastPrompt     = '';

/* ── Quick Prompt Chips ──────────────────────────────────── */
document.querySelectorAll('.prompt-chip').forEach(chip => {
    chip.addEventListener('click', () => {
        document.getElementById('aiPrompt').value = chip.dataset.prompt;
        document.getElementById('aiPrompt').focus();
    });
});

/* ── Clear ───────────────────────────────────────────────── */
document.getElementById('clearPrompt')?.addEventListener('click', () => {
    document.getElementById('aiPrompt').value = '';
    document.getElementById('aiResponseWrap').style.display = 'none';
    document.getElementById('aiResponseText').style.display = 'none';
    document.getElementById('aiActions').style.display = 'none!important';
    lastAiResponse = '';
});

/* ── Ask AI ──────────────────────────────────────────────── */
document.getElementById('askAiBtn')?.addEventListener('click', askAI);
document.getElementById('aiPrompt')?.addEventListener('keydown', e => {
    if (e.ctrlKey && e.key === 'Enter') askAI();
});

async function askAI() {
    const prompt = document.getElementById('aiPrompt').value.trim();
    if (!prompt) { Toast.show('Enter a prompt first.', 'info'); return; }

    lastPrompt = prompt;
    const btn  = document.getElementById('askAiBtn');
    const wrap = document.getElementById('aiResponseWrap');
    const typing = document.getElementById('aiTyping');
    const textEl = document.getElementById('aiResponseText');
    const actions = document.getElementById('aiActions');

    wrap.style.display  = 'block';
    typing.style.display = 'flex';
    textEl.style.display = 'none';
    actions.style.cssText = 'display:none!important';
    setLoading(btn, true, '');

    try {
        const res = await API.post('/gym/api/ai_coach.php', { prompt });

        typing.style.display = 'none';
        textEl.style.display = 'block';
        actions.style.cssText = '';

        if (res.mode === 'manual') {
            // No API key — show manual editor with prompt as guide
            textEl.innerHTML = `<div class="text-muted-ft fs-sm p-3 rounded-ft" style="background:var(--surface-2)">
                <i class="bi bi-info-circle me-1"></i>
                No API key configured. Use the manual editor below to write and save your plan.
                Your prompt: "<em>${prompt}</em>"
            </div>`;
            // Copy prompt to manual editor
            document.getElementById('planTitle').value   = prompt;
            document.getElementById('planContent').value = `# ${prompt}\n\n[Write your plan here]\n`;
            document.getElementById('manualPlanWrap')?.classList.remove('d-none');
            document.getElementById('aiActions').style.display = 'none!important';
            return;
        }

        if (!res.success) {
            textEl.innerHTML = `<div class="alert alert-danger">${res.error || 'An error occurred.'}</div>`;
            return;
        }

        // Render AI response with basic markdown → HTML
        lastAiResponse = res.response;
        textEl.innerHTML = markdownToHtml(res.response);

        // Pre-fill plan editor with AI response
        document.getElementById('planTitle').value   = prompt;
        document.getElementById('planContent').value = res.response;
        document.getElementById('manualPlanWrap')?.classList.remove('d-none');

        if (res.tokens) {
            document.getElementById('aiModelLabel').textContent =
                `${res.model} · ${res.tokens} tokens`;
        }

    } catch (err) {
        typing.style.display  = 'none';
        textEl.style.display  = 'block';
        textEl.innerHTML = `<div class="alert alert-danger">
            <i class="bi bi-exclamation-triangle me-1"></i>
            Failed to get a response. Check your API key and internet connection.
        </div>`;
    } finally {
        setLoading(btn, false, '🤖 Ask AI Coach');
    }
}

/* ── Basic Markdown Renderer ─────────────────────────────── */
function markdownToHtml(md) {
    return md
        .replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;')
        .replace(/^### (.+)$/gm, '<h5 style="color:var(--accent);margin-top:16px;margin-bottom:6px">$1</h5>')
        .replace(/^## (.+)$/gm,  '<h4 style="color:var(--primary);margin-top:20px;margin-bottom:8px">$1</h4>')
        .replace(/^# (.+)$/gm,   '<h3 style="color:var(--primary);margin-top:24px;margin-bottom:10px;font-size:1.1rem">$1</h3>')
        .replace(/\*\*(.+?)\*\*/g, '<strong style="color:var(--primary-light)">$1</strong>')
        .replace(/\*(.+?)\*/g,    '<em>$1</em>')
        .replace(/^- (.+)$/gm,   '<li>$1</li>')
        .replace(/(<li>[\s\S]*?<\/li>)/g, '<ul style="padding-left:20px;margin:8px 0">$1</ul>')
        .replace(/\n\n/g, '</p><p style="margin-bottom:8px">')
        .replace(/\n/g, '<br>');
}

/* ── Save Plan (AI response) ─────────────────────────────── */
document.getElementById('savePlanBtn')?.addEventListener('click', () => savePlan('ai'));
document.getElementById('savePlanManualBtn')?.addEventListener('click', () => savePlan('manual'));

async function savePlan(source) {
    const title   = document.getElementById('planTitle').value.trim()   || lastPrompt || 'My Plan';
    const content = document.getElementById('planContent').value.trim() || lastAiResponse;
    const type    = document.getElementById('planType').value;

    if (!content) { Toast.show('No plan content to save.', 'info'); return; }

    try {
        const res = await API.post('/gym/api/saved_plans.php', { title, content, type, source });
        if (res.success) {
            Toast.show('Plan saved! 📌');
            loadSavedPlans();
        }
    } catch {
        Toast.show('Failed to save.', 'error');
    }
}

/* ── Copy ────────────────────────────────────────────────── */
document.getElementById('copyPlanBtn')?.addEventListener('click', () => {
    const text = lastAiResponse || document.getElementById('planContent').value;
    if (!text) return;
    navigator.clipboard.writeText(text).then(() => Toast.show('Copied to clipboard!'));
});

/* ── Saved Plans ─────────────────────────────────────────── */
async function loadSavedPlans() {
    const el = document.getElementById('savedPlansList');
    try {
        const plans = await API.get('/gym/api/saved_plans.php');
        if (!plans || plans.length === 0) {
            el.innerHTML = `<div class="empty-state" style="padding:20px 0">
                <div class="empty-state-icon" style="font-size:2rem"><i class="bi bi-bookmark"></i></div>
                <p class="fs-sm" style="margin:0">No saved plans yet.</p>
            </div>`;
            return;
        }

        const typeIcons = { workout: '💪', diet: '🥗', general: '📋' };
        const sourceColors = { ai: 'badge-blue', manual: 'badge-gray' };

        el.innerHTML = plans.map(p => `
            <div class="mb-2 p-2 rounded-ft" style="background:var(--surface-2);cursor:pointer"
                 onclick="viewPlan(${p.id}, '${p.title.replace(/'/g,"\\'")}', ${JSON.stringify(p.content).replace(/"/g,'&quot;')})">
                <div class="d-flex align-items-start justify-content-between gap-2">
                    <div class="fs-sm fw-600 flex-1" style="line-height:1.3">
                        ${typeIcons[p.type]||'📋'} ${p.title}
                    </div>
                    <button class="btn btn-danger-soft btn-sm" style="padding:2px 6px;font-size:0.65rem"
                            onclick="event.stopPropagation();deletePlan(${p.id})">
                        <i class="bi bi-trash"></i>
                    </button>
                </div>
                <div class="d-flex align-items-center gap-2 mt-1">
                    <span class="badge-pill ${sourceColors[p.source]||'badge-gray'}" style="font-size:0.6rem">${p.source}</span>
                    <span class="fs-xs text-faint">${formatDate(p.created_at.split(' ')[0])}</span>
                </div>
            </div>`).join('');
    } catch {
        el.innerHTML = `<p class="text-muted-ft fs-sm">Failed to load plans.</p>`;
    }
}

function viewPlan(id, title, content) {
    document.getElementById('planDetailTitle').textContent   = title;
    document.getElementById('planDetailContent').textContent = content;
    new bootstrap.Modal(document.getElementById('planDetailModal')).show();
}

async function deletePlan(id) {
    if (!confirmDelete('Delete this saved plan?')) return;
    try {
        await API.delete('/gym/api/saved_plans.php', { id });
        Toast.show('Plan deleted.');
        loadSavedPlans();
    } catch { Toast.show('Failed.', 'error'); }
}

document.addEventListener('DOMContentLoaded', loadSavedPlans);
