// ═══════════════════════════════════════
//  ElectroLab Pro — Shared Dashboard JS
// ═══════════════════════════════════════

// ─── DROPDOWN TOGGLE ───────────────────
function toggleDropdown(id) {
  const el = document.getElementById(id);
  document.querySelectorAll('.notif-dropdown,.profile-dropdown').forEach(d => {
    if (d.id !== id) d.classList.remove('open');
  });
  el.classList.toggle('open');
}

document.addEventListener('click', function(e) {
  if (!e.target.closest('#notifBtn') && !e.target.closest('#notifDrop') &&
      !e.target.closest('#profileBtn') && !e.target.closest('#profileDrop')) {
    document.querySelectorAll('.notif-dropdown,.profile-dropdown').forEach(d => d.classList.remove('open'));
  }
});

// ─── MODALS ───────────────────────────
function openModal(id) { document.getElementById(id).classList.add('open'); }
function closeModal(id) { document.getElementById(id).classList.remove('open'); }

document.addEventListener('keydown', e => {
  if (e.key === 'Escape') document.querySelectorAll('.modal-overlay.open').forEach(m => m.classList.remove('open'));
});

document.querySelectorAll('.modal-overlay').forEach(m => {
  m.addEventListener('click', e => { if (e.target === m) m.classList.remove('open'); });
});

// ─── TOAST ────────────────────────────
function showToast(msg, type = 'success') {
  const icons = { success: 'fa-check-circle', danger: 'fa-times-circle', info: 'fa-info-circle', warning: 'fa-exclamation-triangle' };
  const container = document.getElementById('toastContainer') || (() => {
    const c = document.createElement('div'); c.id = 'toastContainer'; c.className = 'toast-container';
    document.body.appendChild(c); return c;
  })();
  const toast = document.createElement('div');
  toast.className = `toast toast-${type}`;
  toast.innerHTML = `<i class="fas ${icons[type] || 'fa-info-circle'}"></i> ${msg}`;
  container.appendChild(toast);
  setTimeout(() => { toast.style.animation = 'none'; toast.style.opacity = '0'; toast.style.transform = 'translateX(20px)'; toast.style.transition = '0.3s'; setTimeout(() => toast.remove(), 300); }, 3500);
}

// ─── MARK NOTIFICATION READ ────────────
function markRead(id) {
  fetch('../api.php?action=mark_notif_read&id=' + id)
    .then(r => r.json())
    .then(d => { if (d.success) location.reload(); });
}

// ─── CONFIRM LOGOUT ───────────────────
function confirmLogout() {
  if (confirm('Are you sure you want to sign out?')) {
    window.location.href = '../logout.php';
  }
}

// ─── DELETE CONFIRM ───────────────────
function confirmDelete(url, msg = 'Are you sure you want to delete this?') {
  if (confirm(msg)) window.location.href = url;
}

// ─── SEARCH FILTER (live table filter) ─
function setupLiveSearch(inputId, tableId) {
  const input = document.getElementById(inputId);
  const table = document.getElementById(tableId);
  if (!input || !table) return;
  input.addEventListener('input', function() {
    const query = this.value.toLowerCase();
    table.querySelectorAll('tbody tr').forEach(row => {
      row.style.display = row.textContent.toLowerCase().includes(query) ? '' : 'none';
    });
  });
}

// ─── AUTO-DISMISS ALERTS ─────────────
setTimeout(() => {
  document.querySelectorAll('.alert').forEach(a => {
    a.style.transition = '0.5s'; a.style.opacity = '0'; a.style.height = '0';
    a.style.padding = '0'; setTimeout(() => a.remove(), 500);
  });
}, 4000);

// ─── SHOW PHP TOAST MESSAGES ─────────
document.addEventListener('DOMContentLoaded', () => {
  const urlParams = new URLSearchParams(window.location.search);
  if (urlParams.get('success')) showToast(decodeURIComponent(urlParams.get('success')), 'success');
  if (urlParams.get('error')) showToast(decodeURIComponent(urlParams.get('error')), 'danger');
});