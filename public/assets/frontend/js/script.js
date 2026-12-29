document.documentElement.classList.add('js');

const menu = document.querySelector('.menu-toggle');
const nav = document.querySelector('.nav');
const desktopMq = matchMedia('(min-width: 54.01rem)');

function setMenu(open) {
  if (!menu || !nav) return;
  menu.setAttribute('aria-expanded', String(open));
  menu.setAttribute('aria-label', open ? 'Close menu' : 'Open menu');
  nav.classList.toggle('is-open', open);
  if (!open) {
    nav.querySelectorAll('details[open]').forEach((d) => { d.open = false; });
  }
}

function animateDetailsToggle(details, shouldOpen, onDone) {
  const panel = details.querySelector(':scope > .dropdown, :scope > .dropdown-sub, :scope > div');
  if (!panel || matchMedia('(prefers-reduced-motion: reduce)').matches) {
    details.open = shouldOpen;
    if (onDone) onDone();
    return;
  }

  panel.style.overflow = 'hidden';
  if (shouldOpen) {
    details.open = true;
    const targetH = panel.scrollHeight;
    panel.style.height = '0px';
    panel.style.opacity = '0';
    panel.style.transition = 'height 240ms ease, opacity 200ms ease';
    requestAnimationFrame(() => {
      panel.style.height = targetH + 'px';
      panel.style.opacity = '1';
    });
    panel.addEventListener('transitionend', function handler(e) {
      if (e.propertyName !== 'height') return;
      panel.removeEventListener('transitionend', handler);
      panel.style.height = '';
      panel.style.overflow = '';
      panel.style.transition = '';
      panel.style.opacity = '';
      if (onDone) onDone();
    });
  } else {
    const startH = panel.scrollHeight;
    panel.style.height = startH + 'px';
    panel.style.opacity = '1';
    panel.style.transition = 'height 220ms ease, opacity 180ms ease';
    requestAnimationFrame(() => {
      panel.style.height = '0px';
      panel.style.opacity = '0';
    });
    panel.addEventListener('transitionend', function handler(e) {
      if (e.propertyName !== 'height') return;
      panel.removeEventListener('transitionend', handler);
      details.open = false;
      panel.style.height = '';
      panel.style.overflow = '';
      panel.style.transition = '';
      panel.style.opacity = '';
      if (onDone) onDone();
    });
  }
}

if (menu && nav) {
  menu.addEventListener('click', () => {
    setMenu(menu.getAttribute('aria-expanded') === 'false');
  });

  nav.addEventListener('click', (event) => {
    const summary = event.target.closest('summary');
    if (summary && nav.contains(summary)) {
      const details = summary.parentElement;
      if (desktopMq.matches) return;
      event.preventDefault();
      const willOpen = !details.open;
      if (willOpen && details.parentElement) {
        details.parentElement.querySelectorAll(':scope > details[open]').forEach((sibling) => {
          if (sibling !== details) animateDetailsToggle(sibling, false);
        });
      }
      animateDetailsToggle(details, willOpen);
      return;
    }

    if (event.target.closest('a') && menu.getAttribute('aria-expanded') === 'true') {
      setMenu(false);
    }
  });

  // Desktop hover-to-open for multi-level submenus
  nav.querySelectorAll('details').forEach((details) => {
    let closeTimer = null;
    details.addEventListener('mouseenter', () => {
      if (!desktopMq.matches) return;
      clearTimeout(closeTimer);
      if (details.parentElement) {
        details.parentElement.querySelectorAll(':scope > details[open]').forEach((s) => {
          if (s !== details) s.open = false;
        });
      }
      details.open = true;
    });
    details.addEventListener('mouseleave', () => {
      if (!desktopMq.matches) return;
      closeTimer = setTimeout(() => { details.open = false; }, 120);
    });
  });

  document.addEventListener('keydown', (event) => {
    if (event.key !== 'Escape') return;
    const openDetails = [...nav.querySelectorAll('details[open]')].pop();
    if (openDetails) {
      openDetails.open = false;
      openDetails.querySelector('summary')?.focus();
    } else if (nav.classList.contains('is-open')) {
      setMenu(false);
      menu.focus();
    }
  });

  document.addEventListener('click', (event) => {
    if (!nav.contains(event.target)) {
      nav.querySelectorAll('details[open]').forEach((d) => { d.open = false; });
    }
    if (!nav.contains(event.target) && !menu.contains(event.target)) setMenu(false);
  });

  matchMedia('(max-width: 54rem)').addEventListener('change', () => setMenu(false));
}

// Smooth FAQ Accordion
document.querySelectorAll('.faq').forEach((faqGroup) => {
  faqGroup.addEventListener('click', (event) => {
    const summary = event.target.closest('summary');
    if (!summary || !faqGroup.contains(summary)) return;
    const details = summary.parentElement;
    if (!details || details.tagName !== 'DETAILS') return;

    event.preventDefault();
    const willOpen = !details.open;
    if (willOpen) {
      faqGroup.querySelectorAll('details[open]').forEach((other) => {
        if (other !== details) animateDetailsToggle(other, false);
      });
    }
    animateDetailsToggle(details, willOpen);
  });
});

// Get in Touch 2-Column Popup Modal
(() => {
  const backdrop = document.getElementById('enquiryPopupBackdrop');
  const closeBtn = document.getElementById('enquiryPopupClose');
  const form = document.getElementById('enquiryPopupForm');
  const submitBtn = document.getElementById('enquiryPopupSubmit');
  const alertBox = document.getElementById('enquiryPopupAlert');
  if (!backdrop || !form) return;

  const openPopup = () => {
    backdrop.hidden = false;
    backdrop.setAttribute('aria-hidden', 'false');
    document.body.style.overflow = 'hidden';
  };
  const closePopup = () => {
    backdrop.hidden = true;
    backdrop.setAttribute('aria-hidden', 'true');
    document.body.style.overflow = '';
  };

  document.addEventListener('click', (e) => {
    const trigger = e.target.closest('[data-enquiry-popup]');
    if (!trigger) return;
    e.preventDefault();
    openPopup();
  });

  closeBtn?.addEventListener('click', closePopup);
  backdrop.addEventListener('click', (e) => {
    if (e.target === backdrop) closePopup();
  });
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape' && !backdrop.hidden) closePopup();
  });

  const setFieldError = (targetForm, field, message) => {
    const errEl = targetForm.querySelector(`[data-error-for="${field.name}"]`);
    const wrap = field.closest('.enquiry-input-wrap');
    const hasErr = Boolean(message);
    field.classList.toggle('is-invalid', hasErr);
    if (wrap) wrap.classList.toggle('has-error', hasErr);
    if (errEl) errEl.textContent = message || '';
  };

  const validateField = (field) => {
    const val = field.value.trim();
    const label = field.dataset.label || 'This field';
    let msg = '';
    if (field.required && !val) {
      msg = `${label} is required`;
    } else if (field.type === 'email' && val && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(val)) {
      msg = 'Please enter a valid email address';
    }
    setFieldError(form, field, msg);
    return !msg;
  };

  const fields = Array.from(form.querySelectorAll('input[required], select[required], textarea[required]'));
  fields.forEach((f) => {
    f.addEventListener('input', () => validateField(f));
    f.addEventListener('change', () => validateField(f));
  });

  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    const allValid = fields.map(validateField).every(Boolean);
    if (!allValid) return;

    const labelSpan = submitBtn.querySelector('.submit-label');
    const spinSpan = submitBtn.querySelector('.submit-spinner');
    submitBtn.disabled = true;
    if (labelSpan) labelSpan.hidden = true;
    if (spinSpan) spinSpan.hidden = false;
    alertBox.hidden = true;

    try {
      const res = await fetch(form.action, {
        method: 'POST',
        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        body: new FormData(form),
      });
      const data = await res.json();
      if (res.ok && data.success) {
        alertBox.className = 'enquiry-popup-alert';
        alertBox.textContent = data.message || 'Thank you! Your enquiry has been received.';
        alertBox.hidden = false;
        form.reset();
        fields.forEach((f) => setFieldError(form, f, ''));
      } else {
        alertBox.className = 'enquiry-popup-alert is-error';
        alertBox.textContent = data.message || 'Please check the highlighted fields.';
        alertBox.hidden = false;
        if (data.errors) {
          Object.entries(data.errors).forEach(([k, msgs]) => {
            const input = form.elements.namedItem(k);
            if (input) setFieldError(form, input, Array.isArray(msgs) ? msgs[0] : msgs);
          });
        }
      }
    } catch {
      alertBox.className = 'enquiry-popup-alert is-error';
      alertBox.textContent = 'Network error. Please try again.';
      alertBox.hidden = false;
    } finally {
      submitBtn.disabled = false;
      if (labelSpan) labelSpan.hidden = false;
      if (spinSpan) spinSpan.hidden = true;
    }
  });
})();

if ('IntersectionObserver' in window && !matchMedia('(prefers-reduced-motion: reduce)').matches) {
  const observer = new IntersectionObserver((entries) => {
    entries.forEach(({ target, isIntersecting }) => {
      if (!isIntersecting) return;
      target.classList.add('reveal');
      observer.unobserve(target);
    });
  }, { threshold: 0.12 });

  document.querySelectorAll('[data-reveal]').forEach((element) => observer.observe(element));
}

const form = document.querySelector('#enquiry-form');
if (form) {
  const status = document.querySelector('#form-status');
  const submit = form.querySelector('button[type="submit"]');
  const service = new URLSearchParams(location.search).get('service');
  const select = form.elements.namedItem('service');
  const endpoint = form.dataset.endpoint.trim();

  if ([...select.options].some((option) => option.value === service)) {
    select.value = service;
  }
  document.querySelector('#form-note').hidden = Boolean(endpoint);
  if (endpoint) {
    document.querySelector('#enquiry-title').textContent = 'Send an enquiry.';
  } else {
    submit.textContent = 'Check enquiry';
  }

  function updateStatus(message, error = false) {
    status.classList.toggle('error', error);
    status.textContent = message;
  }

  const setContactFieldError = (field, message) => {
    const errEl = form.querySelector(`[data-error-for="${field.name}"]`);
    const wrap = field.closest('.enquiry-input-wrap');
    const hasErr = Boolean(message);
    field.classList.toggle('is-invalid', hasErr);
    if (wrap) wrap.classList.toggle('has-error', hasErr);
    if (errEl) errEl.textContent = message || '';
  };

  const validateContactField = (field) => {
    const val = field.value.trim();
    const label = field.dataset.label || 'This field';
    let msg = '';
    if (field.required && !val) {
      msg = `${label} is required`;
    } else if (field.type === 'email' && val && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(val)) {
      msg = 'Please enter a valid email address';
    }
    setContactFieldError(field, msg);
    return !msg;
  };

  const contactRequiredFields = Array.from(form.querySelectorAll('input[required], select[required], textarea[required]'));
  contactRequiredFields.forEach((f) => {
    f.addEventListener('input', () => validateContactField(f));
    f.addEventListener('change', () => validateContactField(f));
  });

  form.addEventListener('submit', async (event) => {
    event.preventDefault();
    const allValid = contactRequiredFields.map(validateContactField).every(Boolean);
    if (!allValid) {
      const firstInvalid = contactRequiredFields.find((f) => f.classList.contains('is-invalid'));
      firstInvalid?.focus();
      return;
    }

    const fields = Object.fromEntries(new FormData(form));

    if (!endpoint) {
      updateStatus('Your enquiry is ready. Please call 0402 933 561 to discuss it with our team.');
      return;
    }

    submit.disabled = true;
    updateStatus('Sending your enquiry…');

    try {
      const response = await fetch(endpoint, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
        body: JSON.stringify(fields),
      });
      const data = await response.json().catch(() => ({}));
      if (!response.ok) {
        if (data.errors) {
          Object.entries(data.errors).forEach(([k, msgs]) => {
            const input = form.elements.namedItem(k);
            if (input) setContactFieldError(input, Array.isArray(msgs) ? msgs[0] : msgs);
          });
        }
        throw new Error(data.message || 'Enquiry delivery failed');
      }
      form.reset();
      contactRequiredFields.forEach((f) => setContactFieldError(f, ''));
      updateStatus('Thank you. Your enquiry has been sent.');
    } catch {
      updateStatus('Your enquiry could not be sent. Please try again or call 0402 933 561.', true);
    } finally {
      submit.disabled = false;
    }
  });
}
