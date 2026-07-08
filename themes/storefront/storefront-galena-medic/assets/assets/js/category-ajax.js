 (function ($) {
  'use strict';

  $(document).on('input', '#sidebar-category-search', function () {
    var q = $(this).val().trim().toLowerCase();
    $('.widget-category-content-list ul li').each(function () {
      var name = $(this).find('label').text().trim().toLowerCase();
      $(this).toggle(!q || name.indexOf(q) >= 0);
    });
  });

  $(document).on('click', '.js-category-search-reset', function () {
    var $input = $('#sidebar-category-search');
    if ($input.length) {
      $input.val('').trigger('input');
    }
  });

  var $container = $('#category-products-container');
  var $inner = $('#category-products-inner');
  var $preloader = $('#category-ajax-preloader');
  var FILTER_DEBOUNCE_MS = 220;
  var lastXhr = null;
  if (!$container.length || !$inner.length || !$preloader.length) {
    return;
  }

  function showPreloader() {
    $preloader.removeClass('hidden').attr('aria-hidden', 'false').css('display', 'flex');
  }

  function hidePreloader() {
    $preloader.addClass('hidden').attr('aria-hidden', 'true').css('display', '');
  }

  if (!$preloader.hasClass('hidden')) {
    hidePreloader();
  }

  function getFilterUrl(form) {
    var options = {};
    var $widget = $('.widget-price-range');
    if ($widget.length) {
      var pMin = parseFloat($widget.attr('data-price-min'));
      var pMax = parseFloat($widget.attr('data-price-max'));
      if (!isNaN(pMin)) options.priceMin = pMin;
      if (!isNaN(pMax)) options.priceMax = pMax;
    }
    if (typeof CategoryFilterUrlUtils !== 'undefined' && CategoryFilterUrlUtils.getFilterUrl) {
      return CategoryFilterUrlUtils.getFilterUrl(form, options);
    }
    if (!form || form.id !== 'filter-form') return '';
    var base = (form.getAttribute('action') || form.action || '').split('?')[0];
    var params = new URLSearchParams(new FormData(form)).toString();
    return base + (params ? '?' + params : '');
  }

  function updateSeoMetaFromUrl() {
    var hasParams = window.location.search && window.location.search.length > 1;
    var robots = hasParams ? 'noindex,follow' : 'index, follow';
    var canonical = window.location.origin + window.location.pathname;
    var meta = document.querySelector('meta[name="robots"]');
    if (!meta) {
      meta = document.createElement('meta');
      meta.name = 'robots';
      document.head.appendChild(meta);
    }
    meta.content = robots;
    var link = document.querySelector('link[rel="canonical"]');
    if (!link) {
      link = document.createElement('link');
      link.rel = 'canonical';
      document.head.appendChild(link);
    }
    link.href = canonical;
  }

  function syncRatingWidgetState() {
    var params = new URLSearchParams(window.location.search);
    var minRating = parseInt(params.get('min_rating') || '0', 10);
    var $widget = $('.widget-rating');
    if (!$widget.length) return;
    $widget.find('a.js-category-reset').removeClass('active');
    $widget.find('a').removeClass('active');
    if (minRating >= 1 && minRating <= 5) {
      $widget.find('a').each(function () {
        if (this.classList.contains('js-category-reset')) return;
        var m = (this.getAttribute('href') || '').match(/[?&]min_rating=(\d+)/);
        if (m && parseInt(m[1], 10) === minRating) $(this).addClass('active');
      });
    }
  }

  function loadCategoryContent(url) {
    if (lastXhr && lastXhr.readyState !== 4) lastXhr.abort();
    showPreloader();
    lastXhr = $.ajax({
      url: url,
      type: 'GET',
      dataType: 'html',
      headers: { 'X-Requested-With': 'XMLHttpRequest' }
    });
    lastXhr
      .done(function (html, textStatus, jqXHR) {
        if (jqXHR.status === 0 && jqXHR.statusText === 'abort') return;
        $inner.html(html);
        syncRatingWidgetState();
        if ($.fn.niceSelect) {
          $inner.find('.filter-select').niceSelect();
          $inner.find('select.js-category-sort-select').each(function () {
            var $sel = $(this);
            var $nice = $sel.next('.nice-select');
            var opt = this.options[this.selectedIndex];
            if (opt && $nice.length) {
              $nice.find('.current').text(opt.textContent || opt.innerText || '').end().addClass('changed');
            }
          });
        }
        var el = $container[0] || $inner[0];
        if (el && typeof el.scrollIntoView === 'function') el.scrollIntoView({ behavior: 'smooth', block: 'start' });
        updateSeoMetaFromUrl();
        requestAnimationFrame(hidePreloader);
      })
      .fail(function (jqXHR) {
        hidePreloader();
        if (jqXHR.statusText === 'abort') return;
        var msg = (typeof PRODUCT_TOAST_LABELS !== 'undefined' && PRODUCT_TOAST_LABELS.filter_error) ? PRODUCT_TOAST_LABELS.filter_error : 'Greška pri učitavanju. Osvežavamo stranicu...';
        var toast = document.getElementById('product-toast-container');
        if (toast) {
          var div = document.createElement('div');
          div.className = 'product-toast';
          div.setAttribute('role', 'alert');
          div.innerHTML = '<span class="product-toast-icon error"><i class="hgi hgi-stroke hgi-alert-02"></i></span><div class="product-toast-body"><p class="product-toast-message">' + (msg.replace(/</g, '&lt;').replace(/>/g, '&gt;')) + '</p></div>';
          toast.appendChild(div);
          setTimeout(function () { if (div.parentNode) div.parentNode.removeChild(div); }, 3000);
        } else {
          alert(msg);
        }
        setTimeout(function () { window.location.href = url; }, 1500);
      });
  }

  /* Full page load for filters so schema/head and content stay in sync. */
  var filterDebounceTimer = null;

  function submitFilterForm() {
    var form = document.getElementById('filter-form');
    if (form) form.submit();
  }

  $(document).on('change', '#filter-form input[name="category_ids[]"], #filter-form input[name^="filter_"]', function () {
    if (filterDebounceTimer) clearTimeout(filterDebounceTimer);
    filterDebounceTimer = setTimeout(function () {
      filterDebounceTimer = null;
      submitFilterForm();
    }, FILTER_DEBOUNCE_MS);
  });

  $(document).on('keydown', '#filter-form .price-range-min-value, #filter-form .price-range-max-value', function (e) {
    if (e.key === 'Enter') {
      e.preventDefault();
      this.blur();
    }
  });

  $(document).on('change', '#filter-form .price-range-min-value, #filter-form .price-range-max-value', function () {
    var form = document.getElementById('filter-form');
    if (!form) return;
    var minIn = form.querySelector('.price-range-min-value');
    var maxIn = form.querySelector('.price-range-max-value');
    var hMin = document.getElementById('filter-price-min');
    var hMax = document.getElementById('filter-price-max');
    if (minIn && hMin) hMin.value = Math.round(parseFloat(minIn.value) || 0);
    if (maxIn && hMax) hMax.value = Math.round(parseFloat(maxIn.value) || 0);
    var slider = document.getElementById('price-range-slider');
    if (slider && slider.noUiSlider) {
      var vMin = parseFloat(minIn && minIn.value) || 0;
      var vMax = parseFloat(maxIn && maxIn.value) || 100;
      if (vMin > vMax) vMax = vMin;
      slider.noUiSlider.set([vMin, vMax]);
    }
    if (filterDebounceTimer) clearTimeout(filterDebounceTimer);
    filterDebounceTimer = setTimeout(function () {
      filterDebounceTimer = null;
      submitFilterForm();
    }, FILTER_DEBOUNCE_MS);
  });

  /* Form submit: allow default (full page GET). */

  /* View (grid/list) and pagination: normal link navigation (full page). */
  /* Rating filter links: normal link navigation (full page). */
  /* popstate: browser handles back/forward as full page load. */

  $(document).on('mousedown', '#category-products-container .nice-select.js-category-sort-select', function (e) {
    e.preventDefault();
  });

  function buildSortUrl(form) {
    var base = (form.action || window.location.pathname).split('?')[0];
    var pairs = $(form).serializeArray();
    var obj = {};
    pairs.forEach(function (p) { obj[p.name] = p.value; });
    if (typeof CategoryFilterUrlUtils !== 'undefined' && CategoryFilterUrlUtils.cleanSortParams) {
      obj = CategoryFilterUrlUtils.cleanSortParams(obj);
    }
    var qs = Object.keys(obj).length ? new URLSearchParams(obj).toString() : '';
    return base + (qs ? '?' + qs : '');
  }

  $(document).on('change', '#category-products-container .js-category-sort-select', function () {
    var form = $(this).closest('form')[0];
    if (!form) return;
    var fullUrl = buildSortUrl(form);
    if (fullUrl) window.location.href = fullUrl;
  });

  $(document).on('submit', '#category-products-container .js-category-sort-form', function (e) {
    e.preventDefault();
    var fullUrl = buildSortUrl(this);
    if (fullUrl) window.location.href = fullUrl;
  });

})(jQuery);
