document.addEventListener('DOMContentLoaded', () => {
  // 1. Mobile sidebar toggle
  const toggleBtn = document.getElementById('sidebarToggleBtn');
  const sidebar = document.getElementById('afSidebar');
  const backdrop = document.getElementById('afSidebarBackdrop');

  if (toggleBtn && sidebar && backdrop) {
    const closeSidebar = () => {
      sidebar.classList.remove('show');
      backdrop.classList.remove('show');
    };
    toggleBtn.addEventListener('click', () => {
      sidebar.classList.toggle('show');
      backdrop.classList.toggle('show');
    });
    backdrop.addEventListener('click', closeSidebar);
  }

  // 2. Auto-show Bootstrap Toasts
  document.querySelectorAll('.toast.af-auto-toast').forEach((toastEl) => {
    if (window.bootstrap && bootstrap.Toast) {
      const toast = new bootstrap.Toast(toastEl, { delay: 5000 });
      toast.show();
    }
  });

  // 3. Loading state pada form submit
  document.querySelectorAll('form[data-loading]').forEach((form) => {
    form.addEventListener('submit', () => {
      const btn = form.querySelector('button[type="submit"]');
      if (btn && !btn.dataset.submitted) {
        btn.dataset.submitted = 'true';
        const originalText = btn.innerHTML;
        btn.dataset.originalHtml = originalText;
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>Memproses...';
      }
    });
  });

  // 4. Quick nominal preset buttons
  document.querySelectorAll('[data-nominal-preset]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const targetId = btn.getAttribute('data-target') || 'amountInput';
      const input = document.getElementById(targetId);
      if (input) {
        input.value = btn.getAttribute('data-nominal-preset');
        input.dispatchEvent(new Event('input'));
      }
    });
  });
});

function showToastMessage(type, message) {
  const container = document.getElementById('afToastContainer');
  if (!container || !window.bootstrap) return;

  const colorMap = {
    success: 'text-bg-success',
    danger: 'text-bg-danger',
    warning: 'text-bg-warning',
    info: 'text-bg-primary'
  };
  const cls = colorMap[type] || 'text-bg-dark';

  const wrapper = document.createElement('div');
  wrapper.className = `toast align-items-center ${cls} border-0 shadow`;
  wrapper.setAttribute('role', 'alert');
  wrapper.innerHTML = `
    <div class="d-flex">
      <div class="toast-body">${escapeHtml(message)}</div>
      <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Tutup"></button>
    </div>
  `;
  container.appendChild(wrapper);
  const toast = new bootstrap.Toast(wrapper, { delay: 4500 });
  toast.show();
  wrapper.addEventListener('hidden.bs.toast', () => wrapper.remove());
}

function escapeHtml(str) {
  const div = document.createElement('div');
  div.textContent = str;
  return div.innerHTML;
}
