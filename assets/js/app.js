'use strict';
document.addEventListener('DOMContentLoaded', () => {
  const sidebar = document.querySelector('#sidebar');
  const menuButton = document.querySelector('[data-toggle-sidebar]');
  const overlay = document.querySelector('[data-close-sidebar]');
  const close = () => { document.body.classList.remove('sidebar-open'); menuButton?.setAttribute('aria-expanded','false'); };
  menuButton?.addEventListener('click', () => {
    const isOpen = document.body.classList.toggle('sidebar-open');
    menuButton.setAttribute('aria-expanded', String(isOpen));
  });
  overlay?.addEventListener('click', close);
  sidebar?.querySelectorAll('a').forEach(a => a.addEventListener('click', close));
  document.querySelectorAll('[data-toggle-password]').forEach(btn => {
    btn.addEventListener('click', () => {
      const input = document.getElementById(btn.dataset.togglePassword);
      if (!input) return;
      const visible = input.type === 'password';
      input.type = visible ? 'text' : 'password';
      btn.setAttribute('aria-label', visible ? 'Hide password' : 'Show password');
    });
  });
  document.querySelectorAll('[data-dismiss-toast]').forEach(btn => btn.addEventListener('click', () => btn.closest('.toast')?.remove()));
  document.querySelectorAll('[data-confirm]').forEach(btn => btn.addEventListener('click', event => {
    if (!window.confirm(btn.dataset.confirm || 'Are you sure?')) event.preventDefault();
  }));
  document.querySelectorAll('form').forEach(form => {
    form.addEventListener('submit', e => {
      const submitter = e.submitter;
      if (!submitter || form.dataset.submitting || e.defaultPrevented) return;
      // Prevent accidental double submissions only after browser validation succeeded.
      if (!form.checkValidity()) return;
      form.dataset.submitting = '1';
      submitter.classList.add('is-submitting');
      submitter.setAttribute('aria-disabled', 'true');
    });
  });
});

