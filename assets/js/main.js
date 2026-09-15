/**
 * ZestFlow - Core Frontend JavaScript Utilities
 */

document.addEventListener('DOMContentLoaded', () => {
  // 1. Auto-dismiss Flash Alerts after 6 seconds
  const flashAlerts = document.querySelectorAll('.alert');
  flashAlerts.forEach(alert => {
    setTimeout(() => {
      alert.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
      alert.style.opacity = '0';
      alert.style.transform = 'translateY(-10px)';
      setTimeout(() => alert.remove(), 500);
    }, 6000);
  });

  // 2. Mobile Nav Toggle
  const mobileToggleBtn = document.querySelector('.mobile-menu-toggle');
  const navMenu = document.querySelector('.nav-links');
  if (mobileToggleBtn && navMenu) {
    const closeMenu = () => {
      navMenu.classList.remove('active');
      mobileToggleBtn.classList.remove('active');
      mobileToggleBtn.setAttribute('aria-expanded', 'false');
    };

    mobileToggleBtn.addEventListener('click', () => {
      const isOpen = navMenu.classList.toggle('active');
      mobileToggleBtn.classList.toggle('active', isOpen);
      mobileToggleBtn.setAttribute('aria-expanded', String(isOpen));
    });

    // Close the menu after tapping a link, or on outside click
    navMenu.querySelectorAll('a').forEach(link => link.addEventListener('click', closeMenu));
    document.addEventListener('click', (e) => {
      if (!navMenu.classList.contains('active')) return;
      if (!navMenu.contains(e.target) && !mobileToggleBtn.contains(e.target)) closeMenu();
    });
  }

  // 3. Global Toast Notification Function
  window.showToast = function(message, type = 'info') {
    let container = document.getElementById('toast-container');
    if (!container) {
      container = document.createElement('div');
      container.id = 'toast-container';
      container.style.cssText = 'position: fixed; bottom: 20px; right: 20px; z-index: 9999; display: flex; flex-direction: column; gap: 10px; max-width: 350px;';
      document.body.appendChild(container);
    }

    const toast = document.createElement('div');
    toast.className = `alert alert-${type} animate-fade-in`;
    toast.style.cssText = 'box-shadow: 0 10px 25px rgba(0,0,0,0.5); border-radius: 8px; margin: 0;';
    toast.innerHTML = `
      <span class="alert-text">${message}</span>
      <button type="button" class="alert-close" onclick="this.parentElement.remove();">&times;</button>
    `;

    container.appendChild(toast);
    setTimeout(() => {
      toast.style.opacity = '0';
      setTimeout(() => toast.remove(), 400);
    }, 4000);
  };
});
