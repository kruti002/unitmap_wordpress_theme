/**
 * Tour-request / enquiry forms. Supports multiple forms on a page
 * (e.g. the Contact page and an embedded form on a unit detail page).
 *
 * Each form carries data-enquiry-form, data-endpoint, data-nonce.
 * Error <p>s carry data-error="<field>"; the status <p> carries data-status.
 * aria-describedby is wired up per instance so ids stay unique.
 */

let instanceSeq = 0;

export function initEnquiry() {
  const forms = document.querySelectorAll('[data-enquiry-form]');
  forms.forEach((form) => setupForm(form));
}

function setupForm(form) {
  const endpoint = form.getAttribute('data-endpoint');
  const nonce = form.getAttribute('data-nonce');
  const statusEl = form.querySelector('[data-status]');
  const submitBtn = form.querySelector('[type="submit"]');
  const uid = `enq-${(instanceSeq += 1)}`;

  // Associate each input with its error node for screen readers.
  form.querySelectorAll('[data-error]').forEach((errEl) => {
    const field = errEl.getAttribute('data-error');
    const input = form.querySelector(`[name="${field}"]`);
    const errId = `${uid}-err-${field}`;
    errEl.id = errId;
    if (input) input.setAttribute('aria-describedby', errId);
  });

  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    clearErrors();
    statusEl.textContent = '';
    statusEl.className = 'enquiry-form__status';

    const payload = {
      name: form.name.value.trim(),
      email: form.email.value.trim(),
      message: form.message.value.trim(),
      unit: Number(form.unit.value) || 0,
    };

    const localErrors = validate(payload);
    if (Object.keys(localErrors).length) {
      showErrors(localErrors);
      return;
    }

    submitBtn.disabled = true;
    try {
      const res = await fetch(endpoint, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': nonce },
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
      const errEl = form.querySelector(`[data-error="${field}"]`);
      const input = form.querySelector(`[name="${field}"]`);
      if (errEl) errEl.textContent = msg;
      if (input) {
        input.setAttribute('aria-invalid', 'true');
        if (!firstField) firstField = input;
      }
    });
    if (firstField) firstField.focus();
  }

  function clearErrors() {
    form.querySelectorAll('[data-error]').forEach((p) => (p.textContent = ''));
    form.querySelectorAll('[aria-invalid]').forEach((i) => i.removeAttribute('aria-invalid'));
  }
}
