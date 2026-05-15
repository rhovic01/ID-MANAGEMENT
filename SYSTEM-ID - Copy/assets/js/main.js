/* ================================================================
   GRANBY COLLEGES – ID SYSTEM v3.0 | main.js
   ================================================================ */

// ── Dark Mode ──────────────────────────────────────────────────
(function () {
  const stored = localStorage.getItem('gcTheme') || 'light';
  document.documentElement.setAttribute('data-bs-theme', stored);
  updateDarkBtn(stored);
})();

function toggleDark() {
  const curr = document.documentElement.getAttribute('data-bs-theme') === 'dark' ? 'light' : 'dark';
  document.documentElement.setAttribute('data-bs-theme', curr);
  localStorage.setItem('gcTheme', curr);
  updateDarkBtn(curr);
}

function updateDarkBtn(theme) {
  document.querySelectorAll('.dark-toggle').forEach(btn => {
    const ico = btn.querySelector('i');
    if (ico) ico.className = theme === 'dark' ? 'bi bi-sun-fill' : 'bi bi-moon-fill';
  });
}

// ── Sidebar toggle (mobile) ────────────────────────────────────
function toggleSidebar() {
  const sb = document.getElementById('sidebar');
  const ov = document.getElementById('sidebarOverlay');
  if (!sb) return;
  sb.classList.toggle('open');
  if (ov) ov.classList.toggle('show');
}

document.addEventListener('DOMContentLoaded', () => {
  const ov = document.getElementById('sidebarOverlay');
  if (ov) ov.addEventListener('click', () => {
    document.getElementById('sidebar')?.classList.remove('open');
    ov.classList.remove('show');
  });

  // Auto-dismiss alerts
  document.querySelectorAll('[data-auto-dismiss]').forEach(el => {
    setTimeout(() => { el.style.opacity = '0'; setTimeout(() => el.remove(), 400); }, 4000);
    el.style.transition = 'opacity .4s';
  });

  // Bootstrap tooltips
  if (typeof bootstrap !== 'undefined') {
    document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(el => new bootstrap.Tooltip(el));
  }
});

// ── AJAX Helper ────────────────────────────────────────────────
async function ajaxPost(url, data) {
  const fd = data instanceof FormData ? data : (() => { const f = new FormData(); Object.entries(data).forEach(([k,v]) => f.append(k,v)); return f; })();
  const r = await fetch(url, { method: 'POST', body: fd });
  return r.json();
}

async function ajaxGet(url) {
  const r = await fetch(url);
  return r.json();
}

// ── Toast / Alert ──────────────────────────────────────────────
function showToast(msg, type = 'success') {
  const wrap = document.getElementById('toastContainer') || (() => {
    const d = document.createElement('div');
    d.id = 'toastContainer';
    d.style.cssText = 'position:fixed;top:20px;right:20px;z-index:9999;display:flex;flex-direction:column;gap:8px;';
    document.body.appendChild(d);
    return d;
  })();

  const icons = { success: 'bi-check-circle-fill', danger: 'bi-x-circle-fill', warning: 'bi-exclamation-triangle-fill', info: 'bi-info-circle-fill' };
  const t = document.createElement('div');
  t.className = `alert alert-${type} d-flex align-items-center gap-2 shadow-lg fade-up`;
  t.style.cssText = 'min-width:280px;max-width:380px;padding:14px 18px;font-size:13.5px;font-weight:500;border-radius:12px;';
  t.innerHTML = `<i class="bi ${icons[type] || icons.info}"></i><span>${msg}</span>`;
  wrap.appendChild(t);
  setTimeout(() => { t.style.opacity = '0'; t.style.transition = 'opacity .3s'; setTimeout(() => t.remove(), 350); }, 3500);
}

// ── Copy to clipboard ──────────────────────────────────────────
function copyText(text, btn) {
  navigator.clipboard.writeText(text).then(() => {
    const orig = btn.innerHTML;
    btn.innerHTML = '<i class="bi bi-check-lg"></i> Copied!';
    setTimeout(() => btn.innerHTML = orig, 2000);
  });
}

// ── Confirm dialog wrapper ─────────────────────────────────────
function gcConfirm(msg, callback) {
  if (window.confirm(msg)) callback();
}

// ── Real-time stat refresh ─────────────────────────────────────
let statRefreshTimer = null;
function startStatRefresh(url, interval = 30000) {
  if (statRefreshTimer) clearInterval(statRefreshTimer);
  statRefreshTimer = setInterval(async () => {
    try {
      const data = await ajaxGet(url);
      if (!data) return;
      Object.entries(data).forEach(([key, val]) => {
        const el = document.getElementById('stat-' + key);
        if (el && el.textContent !== String(val)) {
          el.textContent = val;
          el.parentElement.classList.add('pulse-once');
          setTimeout(() => el.parentElement.classList.remove('pulse-once'), 600);
        }
      });
    } catch (e) {}
  }, interval);
}
