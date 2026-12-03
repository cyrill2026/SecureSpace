/* SecureSpace presentation enhancements. No API requests, authentication changes, or form rewrites. */
(() => {
  'use strict';
  const initialize = () => {
    const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const finePointer = window.matchMedia('(hover: hover) and (pointer: fine)').matches;

    // Staggered entrances: visibility is never hidden without a working observer.
    if (!reduced && 'IntersectionObserver' in window) {
      const targets = document.querySelectorAll(
        '.facility-card, .metric, .featured-head, .stats-strip, .callout'
      );
      const observer = new IntersectionObserver(entries => {
        for (const entry of entries) {
          if (!entry.isIntersecting) continue;
          entry.target.classList.add('ss-visible');
          observer.unobserve(entry.target);
        }
      }, { threshold: 0.06, rootMargin: '0px 0px 45px 0px' });
      targets.forEach((element, index) => {
        element.classList.add('ss-reveal');
        element.style.transitionDelay = `${Math.min(index % 4, 3) * 60}ms`;
        observer.observe(element);
      });
    }

    // Pointer highlights update only on hovered panels and are batched per frame.
    if (finePointer && !reduced) {
      document.querySelectorAll('.facility-card, .register-panel, .metric').forEach(panel => {
        panel.classList.add('ss-spotlight');
        let frame = 0;
        let x = 0;
        let y = 0;
        panel.addEventListener('pointermove', event => {
          const rect = panel.getBoundingClientRect();
          x = event.clientX - rect.left;
          y = event.clientY - rect.top;
          if (frame) return;
          frame = requestAnimationFrame(() => {
            panel.style.setProperty('--ss-mouse-x', `${x}px`);
            panel.style.setProperty('--ss-mouse-y', `${y}px`);
            frame = 0;
          });
        }, { passive: true });
      });
      const hero = document.querySelector('.hero-mock');
      const visual = hero?.closest('.hero-visual');
      if (hero && visual) {
        let raf = 0;
        visual.addEventListener('pointermove', event => {
          if (raf) return;
          raf = requestAnimationFrame(() => {
            const box = visual.getBoundingClientRect();
            const rx = ((event.clientY - box.top) / box.height - .5) * -5;
            const ry = ((event.clientX - box.left) / box.width - .5) * 6;
            hero.style.transform = `perspective(900px) rotateX(${rx.toFixed(2)}deg) rotateY(${ry.toFixed(2)}deg) rotateZ(2deg)`;
            raf = 0;
          });
        }, { passive: true });
        visual.addEventListener('pointerleave', () => { hero.style.transform = ''; });
      }
    }

    // A single real OTP input retains its original name, pattern, and server validation.
    const otp = document.getElementById('otp-code');
    if (otp) {
      otp.addEventListener('input', () => {
        const digits = otp.value.replace(/\D/g, '').slice(0, 6);
        if (otp.value !== digits) otp.value = digits;
        otp.classList.toggle('otp-complete', digits.length === 6);
      });
    }

    // Progressive-enhancement visibility toggles for registration passwords.
    document.querySelectorAll('.register-panel input[type="password"]').forEach(input => {
      const host = document.createElement('div');
      host.className = 'register-password-wrap';
      input.parentNode.insertBefore(host, input);
      host.appendChild(input);
      const button = document.createElement('button');
      button.type = 'button';
      button.className = 'register-password-toggle';
      button.setAttribute('aria-label', 'Show password');
      button.textContent = 'Show';
      button.addEventListener('click', () => {
        const show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        button.textContent = show ? 'Hide' : 'Show';
        button.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
      });
      host.appendChild(button);
    });
  };
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', initialize, { once: true });
  else initialize();
})();
