import { initMap } from './map.js';
import { initFilter } from './filter.js';
import { initCompare } from './compare.js';

function ready(fn) {
  if (document.readyState !== 'loading') {
    fn();
  } else {
    document.addEventListener('DOMContentLoaded', fn);
  }
}

ready(() => {
  initMap();
  initFilter();
  initCompare();
});
