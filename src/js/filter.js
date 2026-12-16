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
  form.addEventListener('reset', () => setTimeout(() => applyFilters(), 0));

  async function applyFilters() {
    const data = new FormData(form);
    const params = new URLSearchParams();

    const beds = data.get('beds');
    const maxRent = data.get('max_rent');
    const availableAfter = data.get('available_after');

    if (beds) params.set('beds', beds);
    if (maxRent) params.set('max_rent', maxRent);
    if (availableAfter) params.set('available_after', availableAfter.replace(/-/g, ''));

    const url = params.toString() ? `${restUrl}?${params}` : restUrl;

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
    const rent = Number(unit.rent).toLocaleString();
    const sqft = Number(unit.square_feet).toLocaleString();
    return `
      <article class="unit-card" data-unit-id="${unit.id}" data-availability="${esc(unit.availability)}">
        <h3 class="unit-card__title">
          <a class="unit-card__link" href="${esc(unit.permalink)}" aria-label="${esc(unit.aria_label)}">${esc(unit.title)}</a>
        </h3>
        <p class="unit-card__specs">${unit.beds} bed · ${unit.baths} bath · ${sqft} sq ft</p>
        <p class="unit-card__rent">$${rent}<span> /mo</span></p>
        <p class="unit-card__status unit-card__status--${esc(unit.availability)}">
          <span class="status-dot" aria-hidden="true"></span>
          <span class="status-text">${esc(unit.avail_label)}</span>
        </p>
      </article>`;
  }
}

function esc(value) {
  const div = document.createElement('div');
  div.textContent = value == null ? '' : String(value);
  return div.innerHTML;
}
