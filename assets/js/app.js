/* ================================================================
   School Management System — Main JavaScript
   BUGpairoj / AI Pairoj
   ================================================================ */

'use strict';

// ─── Modal ────────────────────────────────────────────────────────
function openModal(id) {
  document.getElementById(id)?.classList.add('open');
  document.body.style.overflow = 'hidden';
}
function closeModal(id) {
  document.getElementById(id)?.classList.remove('open');
  document.body.style.overflow = '';
}
// Close on overlay click
document.querySelectorAll('.modal-overlay').forEach(overlay => {
  overlay.addEventListener('click', function(e) {
    if (e.target === this) closeModal(this.id);
  });
});
// Close on Escape
document.addEventListener('keydown', e => {
  if (e.key === 'Escape') {
    document.querySelectorAll('.modal-overlay.open').forEach(m => {
      closeModal(m.id);
    });
  }
});

// ─── Tabs ─────────────────────────────────────────────────────────
function switchTab(tabId, groupClass = 'tab-group') {
  // Deactivate all tabs
  document.querySelectorAll('.tab-btn').forEach(btn => btn.classList.remove('active'));
  document.querySelectorAll('.tab-content').forEach(c => c.classList.remove('active'));
  // Activate selected
  document.querySelector(`[data-tab="${tabId}"]`)?.classList.add('active');
  document.getElementById(tabId)?.classList.add('active');
}
// Initialize tabs
document.querySelectorAll('.tab-btn').forEach(btn => {
  btn.addEventListener('click', () => switchTab(btn.dataset.tab));
});

// ─── Confirm Delete ───────────────────────────────────────────────
function confirmDelete(formId, name = 'รายการนี้') {
  if (confirm(`ยืนยันการลบ "${name}" ?\nการกระทำนี้ไม่สามารถย้อนกลับได้`)) {
    document.getElementById(formId)?.submit();
    return true;
  }
  return false;
}

// ─── Loading Button ───────────────────────────────────────────────
document.querySelectorAll('form').forEach(form => {
  form.addEventListener('submit', function() {
    const btn = this.querySelector('button[type="submit"]');
    if (btn && !btn.dataset.noloading) {
      btn.disabled = true;
      const original = btn.innerHTML;
      btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> กำลังบันทึก...';
      setTimeout(() => {
        btn.disabled = false;
        btn.innerHTML = original;
      }, 8000);
    }
  });
});

// ─── File Input Preview ────────────────────────────────────────────
function initFilePreview(inputId, previewId) {
  const input = document.getElementById(inputId);
  const preview = document.getElementById(previewId);
  if (!input || !preview) return;
  input.addEventListener('change', function() {
    const file = this.files[0];
    if (!file) return;
    if (!file.type.startsWith('image/')) {
      preview.style.display = 'none';
      return;
    }
    const reader = new FileReader();
    reader.onload = e => {
      preview.src = e.target.result;
      preview.style.display = 'block';
    };
    reader.readAsDataURL(file);
  });
}

// ─── Table Row Hover & Select ─────────────────────────────────────
function initSelectAll(checkAllId, checkClass) {
  const checkAll = document.getElementById(checkAllId);
  if (!checkAll) return;
  checkAll.addEventListener('change', function() {
    document.querySelectorAll('.' + checkClass).forEach(cb => {
      cb.checked = this.checked;
    });
  });
}

// ─── Search with debounce ─────────────────────────────────────────
function debounce(fn, delay = 350) {
  let t;
  return function(...args) {
    clearTimeout(t);
    t = setTimeout(() => fn.apply(this, args), delay);
  };
}

// ─── Copy to clipboard ────────────────────────────────────────────
function copyText(text) {
  navigator.clipboard.writeText(text).then(() => {
    showToast('คัดลอกแล้ว!', 'success');
  });
}

// ─── Toast notification ───────────────────────────────────────────
function showToast(message, type = 'success', duration = 3000) {
  const colors = {
    success: '#10b981',
    error:   '#ef4444',
    warning: '#f59e0b',
    info:    '#3b82f6',
  };
  const icons = {
    success: 'fa-check-circle',
    error:   'fa-times-circle',
    warning: 'fa-exclamation-triangle',
    info:    'fa-info-circle',
  };
  const toast = document.createElement('div');
  toast.style.cssText = `
    position:fixed; top:20px; right:20px; z-index:9999;
    background:#fff; border-left:4px solid ${colors[type]};
    color:#1e293b; padding:14px 18px; border-radius:12px;
    box-shadow:0 8px 24px rgba(0,0,0,0.15); display:flex; align-items:center;
    gap:10px; font-size:13.5px; font-family:'Noto Sans Thai',sans-serif;
    animation:slideIn 0.3s ease; max-width:320px;
  `;
  toast.innerHTML = `<i class="fas ${icons[type]}" style="color:${colors[type]}"></i> ${message}`;
  document.body.appendChild(toast);
  setTimeout(() => {
    toast.style.opacity = '0';
    toast.style.transform = 'translateX(20px)';
    toast.style.transition = '0.3s';
    setTimeout(() => toast.remove(), 300);
  }, duration);
}

// ─── AJAX helper ─────────────────────────────────────────────────
async function ajax(url, data = {}, method = 'POST') {
  const formData = new FormData();
  const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;
  if (csrfToken) formData.append('csrf_token', csrfToken);
  Object.entries(data).forEach(([k, v]) => formData.append(k, v));
  const res = await fetch(url, { method, body: method === 'GET' ? null : formData });
  return res.json();
}

// ─── Number input restrict ────────────────────────────────────────
document.querySelectorAll('input[type="number"]').forEach(input => {
  input.addEventListener('keypress', function(e) {
    const char = String.fromCharCode(e.charCode);
    if (!/[\d.]/.test(char)) e.preventDefault();
  });
});

// ─── Style injection for toast animation ─────────────────────────
const style = document.createElement('style');
style.textContent = `@keyframes slideIn { from { opacity:0; transform:translateX(20px); } to { opacity:1; transform:translateX(0); } }`;
document.head.appendChild(style);
