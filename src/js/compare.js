/**
 * Compare drawer: let a renter pick up to N units and see them side by side.
 * State lives in a Map keyed by unit id. The drawer is built in the DOM once
 * and updated in place. Fully keyboard operable and announced via aria-live.
 */

const MAX = 3;
const selected = new Map(); // id -> unit data

let drawerEl;
let listEl;
let countEl;

export function initCompare() {
  const grid = document.getElementById('unit-grid');
  if (!grid) return;

  buildDrawer();

  // Event delegation: works for both server-rendered and JS-rendered cards.
  grid.addEventListener('click', (e) => {
    const btn = e.target.closest('.compare-toggle');
    if (!btn) return;
    e.preventDefault();
    toggle(btn);
  });

  // Re-sync button states whenever the grid is re-rendered by the filter.
  const observer = new MutationObserver(() => syncButtons());
  observer.observe(grid, { childList: true });
}

function toggle(btn) {
  const card = btn.closest('.unit-card');
  if (!card) return;
  const id = Number(card.getAttribute('data-unit-id'));

  if (selected.has(id)) {
    selected.delete(id);
  } else {
    if (selected.size >= MAX) {
      announce(`You can compare up to ${MAX} units. Remove one first.`);
      return;
    }
    selected.set(id, readCard(card));
  }
  syncButtons();
  renderDrawer();
}

// Pull displayable data straight from the card's DOM.
function readCard(card) {
  const q = (sel) => (card.querySelector(sel)?.textContent || '').trim();
  return {
    id: Number(card.getAttribute('data-unit-id')),
    title: q('.unit-card__title'),
    href: card.querySelector('.unit-card__link')?.getAttribute('href') || '#',
    availability: card.getAttribute('data-availability'),
    availLabel: q('.status-text'),
    specs: Array.from(card.querySelectorAll('.unit-card__specs li')).map((li) => li.textContent.trim()),
    rent: q('.unit-card__rent'),
  };
}

function syncButtons() {
  document.querySelectorAll('.unit-card').forEach((card) => {
    const id = Number(card.getAttribute('data-unit-id'));
    let btn = card.querySelector('.compare-toggle');
    if (!btn) {
      btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'compare-toggle';
      card.appendChild(btn);
    }
    const on = selected.has(id);
    btn.setAttribute('aria-pressed', on ? 'true' : 'false');
    btn.textContent = on ? 'Added to compare' : 'Compare';
    btn.classList.toggle('is-active', on);
  });
}

function buildDrawer() {
  drawerEl = document.createElement('section');
  drawerEl.className = 'compare-drawer';
  drawerEl.setAttribute('aria-label', 'Compare units');
  drawerEl.hidden = true;
  drawerEl.innerHTML = `
    <div class="compare-drawer__bar">
      <strong class="compare-drawer__count" aria-live="polite"></strong>
      <div class="compare-drawer__actions">
        <button type="button" class="btn compare-drawer__open">Compare</button>
        <button type="button" class="compare-drawer__clear">Clear</button>
      </div>
    </div>
    <div class="compare-drawer__panel" hidden>
      <div class="compare-drawer__list" role="table"></div>
    </div>`;
  document.body.appendChild(drawerEl);

  countEl = drawerEl.querySelector('.compare-drawer__count');
  listEl = drawerEl.querySelector('.compare-drawer__list');
  const panel = drawerEl.querySelector('.compare-drawer__panel');

  drawerEl.querySelector('.compare-drawer__open').addEventListener('click', () => {
    panel.hidden = !panel.hidden;
  });
  drawerEl.querySelector('.compare-drawer__clear').addEventListener('click', () => {
    selected.clear();
    syncButtons();
    renderDrawer();
    panel.hidden = true;
  });
}

function renderDrawer() {
  const n = selected.size;
  drawerEl.hidden = n === 0;
  countEl.textContent = n === 0 ? '' : `${n} selected`;

  const units = Array.from(selected.values());
  listEl.innerHTML = units
    .map(
      (u) => `
      <div class="compare-col" role="row">
        <div class="compare-col__head">
          <a href="${u.href}">${esc(u.title)}</a>
          <span class="status status--${esc(u.availability)}"><span class="status-dot"></span>${esc(u.availLabel)}</span>
        </div>
        <ul class="compare-col__specs">
          ${u.specs.map((s) => `<li>${esc(s)}</li>`).join('')}
        </ul>
        <p class="compare-col__rent">${esc(u.rent)}</p>
        <button type="button" class="compare-col__remove" data-id="${u.id}">Remove</button>
      </div>`
    )
    .join('');

  listEl.querySelectorAll('.compare-col__remove').forEach((b) => {
    b.addEventListener('click', () => {
      selected.delete(Number(b.getAttribute('data-id')));
      syncButtons();
      renderDrawer();
    });
  });
}

function announce(msg) {
  countEl.textContent = msg;
  setTimeout(() => {
    countEl.textContent = selected.size ? `${selected.size} selected` : '';
  }, 2500);
}

function esc(value) {
  const div = document.createElement('div');
  div.textContent = value == null ? '' : String(value);
  return div.innerHTML;
}
