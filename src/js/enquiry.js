/**
 * Contact / tour-request form. Submits to the enquiry REST route with the
 * nonce header, shows per-field validation errors from the server (and a
 * quick client-side pass), and announces the result.
 */

export function initEnquiry() {
  const form = document.getElementById('enquiry-form');
  if (!form) return;

  const endpoint = form.getAttribute('data-endpoint');
  const nonce = form.getAttribute('data-nonce');
  const statusEl = document.getElementById('enquiry-status');
  const submitBtn = form.querySelector('[type="submit"]');

  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    clearErrors();
    statusEl.textContent = '';

    const payload = {
      name: form.name.value.trim(),
      email: form.email.value.trim(),
      message: form.message.value.trim(),
      unit: Number(form.unit.value) || 0,
    };

    // Client-side first pass (server validates again authoritatively).
    const localErrors = validate(payload);
    if (Object.keys(localErrors).length) {
      showErrors(localErrors);
      return;
    }

    submitBtn.disabled = true;
    try {
      const res = await fetch(endpoint, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-WP-Nonce': nonce,
        },
        body: JSON.stringify(payload),
      });
      const data = await res.json();

      if (res.ok && data.ok) {
        form.reset();
        statusEl.className = 'enquiry-form__status is-success';
        statusEl.textContent = data.message || 'Thanks! We’ll be in touch shortly.';
      } else if (data.errors) {
        showErrors(data.errors);
      } else {
        statusEl.className = 'enquiry-form__status is-error';
        statusEl.textContent = data.message || 'Something went wrong. Please try again.';
      }
    } catch (err) {
      statusEl.className = 'enquiry-form__status is-error';
      statusEl.textContent = 'Could not send your request. Please try again.';
    } finally {
      submitBtn.disabled = false;
    }
  });

  function validate(p) {
    const errs = {};
    if (!p.name) errs.name = 'Please enter your name.';
    if (!p.email) errs.email = 'Please enter your email.';
    else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(p.email)) errs.email = 'Please enter a valid email address.';
    if (!p.message) errs.message = 'Please enter a message.';
    else if (p.message.length < 10) errs.message = 'Message must be at least 10 characters.';
    return errs;
  }

  function showErrors(errors) {
    let firstField = null;
    Object.entries(errors).forEach(([field, msg]) => {
      const el = document.getElementById(`err-${field}`);
      const input = form.querySelector(`[name="${field}"]`);
      if (el) el.textContent = msg;
      if (input) {
        input.setAttribute('aria-invalid', 'true');
        if (!firstField) firstField = input;
      }
    });
    if (firstField) firstField.focus();
  }

  function clearErrors() {
    form.querySelectorAll('.field__error').forEach((p) => (p.textContent = ''));
    form.querySelectorAll('[aria-invalid]').forEach((i) => i.removeAttribute('aria-invalid'));
    statusEl.className = 'enquiry-form__status';
  }
}
