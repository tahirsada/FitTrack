/**
 * app.js — Global Application JavaScript
 * ----------------------------------------
 * Handles: dark/light mode, sidebar toggle, date display, toast notifications,
 * shared API helpers, and global utilities.
 */

/* ── Theme Management ─────────────────────────────────────── */
const Theme = (() => {
    const KEY  = 'fittrack_theme';
    const html = document.documentElement;
    const btn  = document.getElementById('themeToggle');
    const icon = document.getElementById('themeIcon');

    function apply(theme) {
        html.setAttribute('data-theme', theme);
        localStorage.setItem(KEY, theme);
        if (icon) {
            icon.className = theme === 'dark'
                ? 'bi bi-moon-stars-fill'
                : 'bi bi-sun-fill';
        }
    }

    function toggle() {
        const current = html.getAttribute('data-theme') || 'dark';
        apply(current === 'dark' ? 'light' : 'dark');
    }

    function init() {
        const saved = localStorage.getItem(KEY) || 'dark';
        apply(saved);
        if (btn) btn.addEventListener('click', toggle);
    }

    return { init, apply, toggle };
})();

/* ── Sidebar ─────────────────────────────────────────────── */
const Sidebar = (() => {
    const sidebar  = document.getElementById('sidebar');
    const overlay  = document.getElementById('sidebarOverlay');
    const toggleBtn = document.getElementById('sidebarToggle');

    function open() {
        sidebar?.classList.add('open');
        overlay?.classList.add('active');
        document.body.style.overflow = 'hidden';
    }

    function close() {
        sidebar?.classList.remove('open');
        overlay?.classList.remove('active');
        document.body.style.overflow = '';
    }

    function init() {
        toggleBtn?.addEventListener('click', () => {
            sidebar?.classList.contains('open') ? close() : open();
        });
        overlay?.addEventListener('click', close);

        // Close on nav click (mobile)
        document.querySelectorAll('.nav-item').forEach(item => {
            item.addEventListener('click', () => {
                if (window.innerWidth < 992) close();
            });
        });
    }

    return { init, open, close };
})();

/* ── Date Display ─────────────────────────────────────────── */
function initDateDisplay() {
    const now = new Date();
    const opts = { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' };
    const dateStr = now.toLocaleDateString('en-US', opts);

    const topbarDate   = document.getElementById('topbarDate');
    const sidebarDate  = document.getElementById('sidebarDate');

    if (topbarDate)  topbarDate.textContent  = dateStr;
    if (sidebarDate) sidebarDate.textContent = dateStr;
}

/* ── Toast Notifications ─────────────────────────────────── */
const Toast = (() => {
    let stack = null;

    function getStack() {
        if (!stack) {
            stack = document.getElementById('toastStack');
            if (!stack) {
                stack = document.createElement('div');
                stack.id = 'toastStack';
                document.body.appendChild(stack);
            }
        }
        return stack;
    }

    function show(message, type = 'success', duration = 3500) {
        const s    = getStack();
        const item = document.createElement('div');
        item.className = `toast-item ${type}`;

        const icons = { success: 'bi-check-circle-fill', error: 'bi-x-circle-fill', info: 'bi-info-circle-fill' };
        const colors = { success: 'var(--primary)', error: 'var(--danger)', info: 'var(--accent)' };

        item.innerHTML = `
            <i class="bi ${icons[type] || 'bi-info-circle-fill'}" style="color:${colors[type] || colors.info};font-size:1rem;flex-shrink:0"></i>
            <span style="flex:1">${message}</span>
            <button onclick="this.parentElement.remove()" style="background:none;border:none;color:var(--text-faint);cursor:pointer;padding:0;font-size:1rem;">
                <i class="bi bi-x"></i>
            </button>
        `;
        s.appendChild(item);

        setTimeout(() => {
            item.style.animation = 'fadeOut 0.3s ease forwards';
            setTimeout(() => item.remove(), 300);
        }, duration);
    }

    return { show };
})();

/* ── API Helpers ─────────────────────────────────────────── */
const API = {
    /**
     * GET request to a PHP API endpoint.
     * @param {string} url — e.g. '/gym/api/dashboard.php'
     * @param {object} params — query params
     */
    async get(url, params = {}) {
        const qs = new URLSearchParams(params).toString();
        const fullUrl = qs ? `${url}?${qs}` : url;
        const res = await fetch(fullUrl);
        if (!res.ok) throw new Error(`HTTP ${res.status}`);
        return res.json();
    },

    /**
     * POST JSON to a PHP API endpoint.
     */
    async post(url, data = {}) {
        const res = await fetch(url, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(data),
        });
        if (!res.ok) throw new Error(`HTTP ${res.status}`);
        return res.json();
    },

    /**
     * DELETE request.
     */
    async delete(url, data = {}) {
        const res = await fetch(url, {
            method: 'DELETE',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(data),
        });
        if (!res.ok) throw new Error(`HTTP ${res.status}`);
        return res.json();
    },

    /**
     * PUT request.
     */
    async put(url, data = {}) {
        const res = await fetch(url, {
            method: 'PUT',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(data),
        });
        if (!res.ok) throw new Error(`HTTP ${res.status}`);
        return res.json();
    }
};

/* ── Chart Defaults ──────────────────────────────────────── */
function applyChartDefaults() {
    if (typeof Chart === 'undefined') return;

    const isDark = document.documentElement.getAttribute('data-theme') === 'dark';
    const gridColor  = isDark ? 'rgba(255,255,255,0.05)' : 'rgba(0,0,0,0.06)';
    const labelColor = isDark ? '#94a3b8' : '#64748b';

    Chart.defaults.color            = labelColor;
    Chart.defaults.borderColor      = gridColor;
    Chart.defaults.font.family      = 'Inter, sans-serif';
    Chart.defaults.font.size        = 12;
    Chart.defaults.plugins.legend.labels.color = labelColor;
    Chart.defaults.plugins.tooltip.backgroundColor = isDark ? '#1e293b' : '#fff';
    Chart.defaults.plugins.tooltip.titleColor       = isDark ? '#e2e8f0' : '#1e293b';
    Chart.defaults.plugins.tooltip.bodyColor        = isDark ? '#94a3b8' : '#64748b';
    Chart.defaults.plugins.tooltip.borderColor      = gridColor;
    Chart.defaults.plugins.tooltip.borderWidth      = 1;
    Chart.defaults.plugins.tooltip.padding          = 10;
    Chart.defaults.plugins.tooltip.cornerRadius     = 8;
    Chart.defaults.plugins.tooltip.displayColors    = false;
}

/* ── Number Formatters ───────────────────────────────────── */
function fmt(n, decimals = 1) {
    if (n == null || isNaN(n)) return '—';
    return parseFloat(n).toFixed(decimals);
}

function fmtNum(n) {
    if (n == null || isNaN(n)) return '—';
    return Math.round(n).toLocaleString();
}

/* ── Date Helpers ─────────────────────────────────────────── */
function todayISO() {
    return new Date().toISOString().split('T')[0];
}

function formatDate(iso) {
    if (!iso) return '';
    const d = new Date(iso + 'T00:00:00');
    return d.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });
}

function formatDateShort(iso) {
    if (!iso) return '';
    const d = new Date(iso + 'T00:00:00');
    return d.toLocaleDateString('en-US', { month: 'short', day: 'numeric' });
}

/* ── Confirm Dialog ──────────────────────────────────────── */
function confirmDelete(msg = 'Delete this entry?') {
    return window.confirm(msg);
}

/* ── Form Serializer ─────────────────────────────────────── */
function serializeForm(form) {
    const data = {};
    new FormData(form).forEach((val, key) => {
        data[key] = val;
    });
    return data;
}

/* ── Loading Button ──────────────────────────────────────── */
function setLoading(btn, loading, text = 'Save') {
    if (loading) {
        btn.disabled = true;
        btn.innerHTML = `<span class="spinner-border spinner-border-sm me-1"></span> Saving…`;
    } else {
        btn.disabled = false;
        btn.textContent = text;
    }
}

/* ── Empty State HTML ────────────────────────────────────── */
function emptyStateHTML(icon, title, msg, actionHtml = '') {
    return `
        <div class="empty-state animate-fade-in">
            <div class="empty-state-icon"><i class="bi ${icon}"></i></div>
            <h4>${title}</h4>
            <p>${msg}</p>
            ${actionHtml}
        </div>`;
}

/* ── Init ─────────────────────────────────────────────────── */
document.addEventListener('DOMContentLoaded', () => {
    Theme.init();
    Sidebar.init();
    initDateDisplay();
    applyChartDefaults();

    // Re-apply chart defaults on theme change
    document.getElementById('themeToggle')?.addEventListener('click', () => {
        setTimeout(applyChartDefaults, 50);
    });
});
