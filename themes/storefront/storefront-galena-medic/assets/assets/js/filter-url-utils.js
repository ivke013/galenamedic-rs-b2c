/**
 * Filter URL utilities – clean query params (exclude defaults, empty values).
 * Used by category-ajax.js for professional SEO-friendly URLs.
 */
(function (global) {
  'use strict';

  var DEFAULTS = {
    sort: 'newest',
    dir: 'asc',
    view: 'grid',
  };

  function isDefaultValue(key, value) {
    if (value === '' || value == null) return true;
    if (DEFAULTS[key] !== undefined) return String(value) === String(DEFAULTS[key]);
    return false;
  }

  /**
   * Build clean URLSearchParams from FormData, excluding default/empty values.
   * @param {FormData} formData
   * @param {{priceMin?: number, priceMax?: number}} options - price range defaults from widget
   */
  function buildCleanFilterParams(formData, options) {
    var params = new URLSearchParams();
    options = options || {};
    var priceMinDefault = options.priceMin;
    var priceMaxDefault = options.priceMax;
    if (!formData || typeof formData.entries !== 'function') return params;

    formData.forEach(function (value, key) {
      var v = value;
      var k = key.replace(/\[\]$/, '');
      if (v === '' || v == null) return;
      var strVal = String(v).trim();
      if (strVal === '') return;

      if (k === 'price_min' && priceMinDefault != null) {
        var pMin = parseFloat(strVal);
        if (!isNaN(pMin) && pMin <= priceMinDefault) return; /* at/below range min = no filter */
      }
      if (k === 'price_max' && priceMaxDefault != null) {
        var pMax = parseFloat(strVal);
        if (!isNaN(pMax) && pMax >= priceMaxDefault) return; /* at/above range max = no filter */
      }
      if (k === 'sort' && isDefaultValue('sort', strVal)) return;
      if (k === 'dir' && isDefaultValue('dir', strVal)) return;
      if (k === 'view' && isDefaultValue('view', strVal)) return;
      if (k === 'page') return; /* reset to page 1 when applying filters */

      params.append(key, v);
    });

    return params;
  }

  /**
   * Build clean URL from filter form.
   */
  function getFilterUrl(form, options) {
    if (!form || form.id !== 'filter-form') return '';
    var action = form.getAttribute('action') || form.action || '';
    var base = (action || '').split('?')[0];
    var formData = new FormData(form);
    var params = buildCleanFilterParams(formData, options);
    var qs = params.toString();
    return base + (qs ? '?' + qs : '');
  }

  /**
   * Clean params object for sort form – exclude sort when newest, dir when asc.
   */
  function cleanSortParams(paramsObj) {
    var clean = {};
    for (var k in paramsObj) {
      if (!Object.prototype.hasOwnProperty.call(paramsObj, k)) continue;
      var v = paramsObj[k];
      if (v === '' || v == null) continue;
      var s = String(v).trim();
      if (s === '') continue;
      if (k === 'sort' && isDefaultValue('sort', s)) continue;
      if (k === 'dir' && isDefaultValue('dir', s)) continue;
      clean[k] = v;
    }
    return clean;
  }

  /**
   * Clean params for view (grid/list) – exclude view when grid.
   */
  function cleanViewParams(paramsObj, viewValue) {
    var clean = {};
    for (var k in paramsObj) {
      if (!Object.prototype.hasOwnProperty.call(paramsObj, k)) continue;
      var v = paramsObj[k];
      if (v === '' || v == null) continue;
      var s = String(v).trim();
      if (s === '') continue;
      if (k === 'view' && viewValue === 'grid') continue;
      clean[k] = v;
    }
    if (viewValue && viewValue !== 'grid') clean.view = viewValue;
    return clean;
  }

  global.CategoryFilterUrlUtils = {
    buildCleanFilterParams: buildCleanFilterParams,
    getFilterUrl: getFilterUrl,
    cleanSortParams: cleanSortParams,
    cleanViewParams: cleanViewParams,
    isDefaultValue: isDefaultValue,
    DEFAULTS: DEFAULTS,
  };
})(typeof window !== 'undefined' ? window : typeof global !== 'undefined' ? global : this);
