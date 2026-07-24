// Doctor's Office Management System – Main JS

document.addEventListener('DOMContentLoaded', () => {
  // Password toggle functionality
  document.querySelectorAll('.password-toggle').forEach(btn => {
    btn.addEventListener('click', function() {
      const input = document.getElementById(this.dataset.target);
      if (input) {
        if (input.type === 'password') {
          input.type = 'text';
          this.innerHTML = '<i class="fa fa-eye-slash"></i>';
        } else {
          input.type = 'password';
          this.innerHTML = '<i class="fa fa-eye"></i>';
        }
      }
    });
  });

  // Initialize toast container if not exists
  if (!document.getElementById('toastContainer')) {
    const container = document.createElement('div');
    container.id = 'toastContainer';
    container.style.cssText = 'position: fixed; top: 20px; right: 20px; z-index: 9999; display: flex; flex-direction: column; gap: 10px;';
    document.body.appendChild(container);
  }

  // Initialize loading overlay if not exists
  if (!document.getElementById('loadingOverlay')) {
    const overlay = document.createElement('div');
    overlay.id = 'loadingOverlay';
    overlay.style.cssText = 'position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(255,255,255,0.8); z-index: 9998; display: none; justify-content: center; align-items: center;';
    overlay.innerHTML = '<div class="spinner-border text-primary" role="status" style="width: 3rem; height: 3rem;"><span class="visually-hidden">Loading...</span></div>';
    document.body.appendChild(overlay);
  }

  // Auto-delete old flash messages after 5 seconds
  document.querySelectorAll('.alert-dismissible').forEach(alert => {
    setTimeout(() => {
      const bsAlert = bootstrap.Alert?.getInstance(alert);
      if (bsAlert) bsAlert.close();
      else alert.remove();
    }, 5000);
  });
});

// =========== GLOBAL TOAST NOTIFICATION SYSTEM ===========

/**
 * Show a toast notification
 * @param {string} type - 'success', 'error', 'warning', 'info'
 * @param {string} message - Message to display
 * @param {number} duration - Auto-dismiss time in ms (default: 4000)
 */
function showToast(type, message, duration = 4000) {
  const container = document.getElementById('toastContainer');
  if (!container) return;

  const icons = {
    success: 'fa-check-circle',
    error: 'fa-exclamation-circle',
    warning: 'fa-exclamation-triangle',
    info: 'fa-info-circle'
  };

  const bgClasses = {
    success: 'bg-success text-white',
    error: 'bg-danger text-white',
    warning: 'bg-warning text-dark',
    info: 'bg-info text-dark'
  };

  const toast = document.createElement('div');
  toast.className = `toast align-items-center border-0 ${bgClasses[type] || 'bg-info text-dark'}`;
  toast.setAttribute('role', 'alert');
  toast.setAttribute('aria-live', 'assertive');
  toast.setAttribute('aria-atomic', 'true');
  toast.style.minWidth = '300px';
  toast.style.maxWidth = '450px';
  toast.style.boxShadow = '0 4px 12px rgba(0,0,0,0.15)';
  toast.style.opacity = '0';
  toast.style.transition = 'opacity 0.3s ease';

  toast.innerHTML = `
    <div class="toast-body d-flex align-items-center justify-content-between">
      <div>
        <i class="fa ${icons[type] || icons.info} me-2"></i>
        <span>${message.replace(/\n/g, '<br>')}</span>
      </div>
      <button type="button" class="btn-close btn-close-white ms-3" data-bs-dismiss="toast" aria-label="Close"></button>
    </div>
  `;

  container.appendChild(toast);

  // Trigger reflow for transition
  toast.offsetHeight;
  toast.style.opacity = '1';

  // Auto dismiss
  if (duration > 0) {
    setTimeout(() => {
      toast.style.opacity = '0';
      setTimeout(() => toast.remove(), 300);
    }, duration);
  }

  // Close button
  toast.querySelector('.btn-close').addEventListener('click', () => {
    toast.style.opacity = '0';
    setTimeout(() => toast.remove(), 300);
  });
}

// =========== GLOBAL LOADING STATES ===========

/**
 * Show loading overlay
 */
function showLoading() {
  const overlay = document.getElementById('loadingOverlay');
  if (overlay) overlay.style.display = 'flex';
}

/**
 * Hide loading overlay
 */
function hideLoading() {
  const overlay = document.getElementById('loadingOverlay');
  if (overlay) overlay.style.display = 'none';
}

/**
 * Show loading on a specific element
 * @param {HTMLElement} element - Element to show loading on
 */
function showElementLoading(element) {
  if (!element) return;
  element.style.position = 'relative';
  element.style.pointerEvents = 'none';
  element.style.opacity = '0.7';
  const spinner = document.createElement('div');
  spinner.className = 'spinner-border spinner-border-sm text-primary ms-2';
  spinner.setAttribute('role', 'status');
  element.appendChild(spinner);
}

/**
 * Hide loading on a specific element
 * @param {HTMLElement} element - Element to hide loading from
 */
function hideElementLoading(element) {
  if (!element) return;
  element.style.position = '';
  element.style.pointerEvents = '';
  element.style.opacity = '';
  const spinner = element.querySelector('.spinner-border');
  if (spinner) spinner.remove();
}




