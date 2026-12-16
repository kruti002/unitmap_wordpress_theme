/**
 * SVG map interaction: click or Enter/Space on a unit shape opens its detail page.
 * Keyboard reachable (shapes carry tabindex="0" in the Twig partial).
 */

export function initMap() {
  const map = document.querySelector('.svg-map');
  if (!map) return;

  const shapes = map.querySelectorAll('.unit-shape');

  shapes.forEach((shape) => {
    shape.addEventListener('click', () => navigate(shape));
    shape.addEventListener('keydown', (event) => {
      if (event.key === 'Enter' || event.key === ' ' || event.key === 'Spacebar') {
        event.preventDefault();
        navigate(shape);
      }
    });
  });
}

function navigate(shape) {
  const url = shape.getAttribute('data-permalink');
  if (url) {
    window.location.href = url;
  }
}

/**
 * Repaint the map after a filter: dim shapes whose unit id is not in `visibleIds`.
 * @param {Set<number>|number[]} visibleIds
 */
export function updateMap(visibleIds) {
  const ids = new Set(Array.from(visibleIds).map(Number));
  document.querySelectorAll('.unit-shape').forEach((shape) => {
    const id = Number(shape.getAttribute('data-unit-id'));
    shape.classList.toggle('is-dimmed', !ids.has(id));
  });
}
