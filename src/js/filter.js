/**
 * REST-driven filtering with vanilla JS. Reads the filter bar, calls
 * /wp-json/unitmap/v1/units, then repaints the unit list and the map
 * without a page reload.
 */

import { updateMap } from './map.js';

const DEBOUNCE_MS = 250;

export function initFilter() {
  const form = document.getElementById('unit-filter');
  if (!form) return;

  const grid = document.getElementById('unit-grid');
  const empty = document.getElementById('unit-empty');
  const count = document.getElementById('unit-count');
  const status = document.getElementById('filter-status');

  const restUrl =
    (window.UnitMapData && window.UnitMapData.restUrl) ||
    document.body.getAttribute('data-rest-url');

  if (!restUrl) return;

  let timer;
  const onChange = () => {
    clearTimeout(timer);
    timer = setTimeout(() => applyFilters(), DEBOUNCE_MS);
  };

  form.addEventListener('input', onChange);
  form.addEventListener('change', onChange);
  form.addEventListener('reset', () => setTimeout(() => applyFilters(), 0));

  // Restore filter state from the URL on load, then run once.
  hydrateFromUrl();
  // Respond to browser back/forward.
  window.addEventListener('popstate', () => {
    hydrateFromUrl();
    applyFilters({ pushState: false });
  });
  applyFilters({ pushState: false });

  // Build the query params from the current form state.
  function buildParams() {
    const data = new FormData(form);
    const params = new URLSearchParams();

    const beds = data.get('beds');
    const baths = data.get('baths');
    const maxRent = data.get('max_rent');
    const availableAfter = data.get('available_after');
    const sort = data.get('sort');
    const availableNow = data.get('available_now');

    if (beds) params.set('beds', beds);
    if (baths) params.set('baths', baths);
    if (maxRent) params.set('max_rent', maxRent);
    if (availableAfter) params.set('available_after', availableAfter.replace(/-/g, ''));
    if (sort) params.set('sort', sort);
    if (availableNow) params.set('available_now', '1');

    return params;
  }

  // Set form controls from the current URL's query string.
  function hydrateFromUrl() {
    const q = new URLSearchParams(window.location.search);
    setValue('beds', q.get('beds'));
    setValue('baths', q.get('baths'));
    setValue('max_rent', q.get('max_rent'));
    setValue('sort', q.get('sort'));
    const after = q.get('available_after');
    if (after && /^\d{8}$/.test(after)) {
      setValue('available_after', `${after.slice(0, 4)}-${after.slice(4, 6)}-${after.slice(6, 8)}`);
    } else {
      setValue('available_after', '');
    }
    const now = form.querySelector('[name="available_now"]');
    if (now) now.checked = q.get('available_now') === '1';
  }

  function setValue(name, value) {
    const el = form.querySelector(`[name="${name}"]`);
    if (el) el.value = value || '';
  }

  async function applyFilters({ pushState = true } = {}) {
    const params = buildParams();
    const url = params.toString() ? `${restUrl}?${params}` : restUrl;

    // Reflect filters in the page URL (shareable, back-button aware).
    if (pushState) {
      const qs = params.toString();
      const newUrl = qs ? `${window.location.pathname}?${qs}` : window.location.pathname;
      window.history.pushState(null, '', newUrl);
    }

    try {
      const res = await fetch(url, { headers: { Accept: 'application/json' } });
      if (!res.ok) throw new Error(`HTTP ${res.status}`);
      const payload = await res.json();
      render(payload.units || []);
    } catch (err) {
      if (status) status.textContent = 'Could not load units. Please try again.';
    }
  }

  function render(units) {
    if (count) count.textContent = `(${units.length})`;
    if (status) status.textContent = `${units.length} unit${units.length === 1 ? '' : 's'} match.`;

    if (grid) {
      grid.innerHTML = units.map(cardHtml).join('');
    }
    if (empty) empty.hidden = units.length !== 0;

    updateMap(units.map((u) => u.id));
  }

  function cardHtml(unit) {
    const sqft = Number(unit.square_feet).toLocaleString();
    const bedsText = Number(unit.beds) === 0 ? 'Studio' : `${unit.beds} bed`;
    const rent = unit.rent_display || `$${Number(unit.rent).toLocaleString()}`;
    const floor = unit.floor_name
      ? `<p class="unit-card__floor">${icon('floor')} ${esc(unit.floor_name)}</p>`
      : '';
    const perSqft = unit.per_sqft
      ? `<p class="unit-card__persqft">$${unit.per_sqft}/sq ft</p>`
      : '';
    return `
      <article class="unit-card" data-unit-id="${unit.id}" data-availability="${esc(unit.availability)}">
        <div class="unit-card__top">
          <h3 class="unit-card__title">
            <a class="unit-card__link" href="${esc(unit.permalink)}" aria-label="${esc(unit.aria_label)}">${esc(unit.title)}</a>
          </h3>
          <p class="unit-card__status unit-card__status--${esc(unit.availability)}">
            <span class="status-dot" aria-hidden="true"></span>
            <span class="status-text">${esc(unit.avail_label)}</span>
          </p>
        </div>
        ${floor}
        <ul class="unit-card__specs">
          <li>${icon('bed')} ${esc(bedsText)}</li>
          <li>${icon('bath')} ${esc(unit.baths)} bath</li>
          <li>${icon('ruler')} ${sqft} sq ft</li>
        </ul>
        <div class="unit-card__footer">
          <p class="unit-card__rent">${esc(rent)}<span> /mo</span></p>
          ${perSqft}
        </div>
      </article>`;
  }
}

// Inline icon set mirrored from templates/partials/icon.twig so filtered
// cards built in JS match the server-rendered ones.
const ICONS = {
  bed: '<path d="M3 7v10M3 12h18v5M21 12V9a2 2 0 0 0-2-2h-6v5M7 11a2 2 0 1 0 0-.01"/>',
  bath: '<path d="M4 12h16v3a4 4 0 0 1-4 4H8a4 4 0 0 1-4-4v-3zM6 12V6a2 2 0 0 1 2-2 2 2 0 0 1 2 2M8 8h.01"/>',
  ruler: '<path d="M3 15l12-12 6 6-12 12-6-6zM7.5 10.5l1.5 1.5M10.5 7.5l1.5 1.5M13.5 4.5l1.5 1.5"/>',
  floor: '<path d="M3 21h18M5 21V10l7-5 7 5v11M9 21v-6h6v6"/>',
};
function icon(name) {
  return `<svg class="icon icon--${name}" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">${ICONS[name] || ''}</svg>`;
}

function esc(value) {
  const div = document.createElement('div');
  div.textContent = value == null ? '' : String(value);
  return div.innerHTML;
}
