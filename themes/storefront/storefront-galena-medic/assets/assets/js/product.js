/**
 * Product Page - Add to Cart, Buy Now, Variant Selection
 *
 * Loaded only on product page (pageType === 'product').
 * Expects window.PRODUCT_PAGE_CONFIG set by Blade via @push('scripts') before this script runs.
 *
 * No conflicts with product-card-actions.js (handles cards); this handles only #add-to-cart-form.
 */
(function () {
  "use strict";

  // ---------------------------------------------------------------------------
  // CONFIG (injected by Blade)
  // ---------------------------------------------------------------------------
  var CONFIG = window.PRODUCT_PAGE_CONFIG || {};
  var routes = CONFIG.routes || {};
  var labels = CONFIG.labels || {};
  var variantsData = CONFIG.variantsData || [];
  var isConfigurable = !!CONFIG.isConfigurable;

  var TOAST_ERROR_MS = 4000;
  var TOAST_CART_MS = 5000;
  var BUTTON_FEEDBACK_MS = 400;

  // ---------------------------------------------------------------------------
  // DOM REFERENCES (cached after init)
  // ---------------------------------------------------------------------------
  var form, qtyInput, minusBtn, plusBtn, variantBtns, selectedVariantId, formVariantId, formPrice;
  var buyNowBtn, addToCartBtn, selectedVariantLabel, toastContainer, toastLabels;

  /**
   * Get toast labels from global or config
   */
  function getToastLabels() {
    return window.PRODUCT_TOAST_LABELS || { view_cart: "Pogledaj korpu" };
  }

  /**
   * Escape HTML for safe insertion into toast
   */
  function escapeHtml(str) {
    return String(str || "")
      .replace(/</g, "&lt;")
      .replace(/>/g, "&gt;");
  }

  /**
   * Resolve message - use fallback if it looks like untranslated key (contains "::")
   */
  function resolveMessage(msg, fallback) {
    var s = String(msg || "").trim();
    if (!s) return fallback || "Error";
    if (s.indexOf("::") !== -1) return fallback || labels.pleaseSelectVariantFallback || "Please select a variant";
    return s;
  }

  /**
   * Show error toast (e.g. "Please select variant", API error)
   */
  function showErrorToast(message) {
    var container = document.getElementById("product-toast-container");
    var resolved = resolveMessage(message, labels.pleaseSelectVariantFallback || "Please select a variant");
    if (!container || !resolved) return;
    var div = document.createElement("div");
    div.className = "product-toast";
    div.setAttribute("role", "alert");
    div.innerHTML =
      '<span class="product-toast-icon error"><i class="hgi hgi-stroke hgi-alert-02"></i></span>' +
      '<div class="product-toast-body"><p class="product-toast-message">' +
      escapeHtml(resolved) +
      '</p></div><button type="button" class="product-toast-close">&times;</button>';
    div.querySelector(".product-toast-close").onclick = function () {
      div.remove();
    };
    container.appendChild(div);
    setTimeout(function () {
      div.classList.add("product-toast-out");
      setTimeout(function () {
        div.remove();
      }, 280);
    }, TOAST_ERROR_MS);
  }

  /**
   * Show success toast for Add to Cart (with View cart link)
   * @param {string} message - Toast message (from server)
   * @param {string} cartUrl - URL for the cart link
   * @param {string} [viewCartLabel] - Optional link text (from server for correct locale)
   */
  function showCartToast(message, cartUrl, viewCartLabel) {
    var container = document.getElementById("product-toast-container");
    var lbl = getToastLabels();
    var linkText = viewCartLabel != null ? viewCartLabel : (lbl.view_cart || "Pogledaj korpu");
    if (!container) return;
    var div = document.createElement("div");
    div.className = "product-toast";
    div.setAttribute("role", "alert");
    div.innerHTML =
      '<span class="product-toast-icon cart"><i class="hgi hgi-stroke hgi-shopping-cart-02"></i></span>' +
      '<div class="product-toast-body"><p class="product-toast-message">' +
      escapeHtml(message || "") +
      '</p><a href="' +
      escapeHtml(cartUrl || "") +
      '" class="product-toast-link">' +
      escapeHtml(linkText || "Pogledaj korpu") +
      "</a></div>" +
      '<button type="button" class="product-toast-close">&times;</button>';
    div.querySelector(".product-toast-close").onclick = function () {
      div.remove();
    };
    container.appendChild(div);
    setTimeout(function () {
      div.classList.add("product-toast-out");
      setTimeout(function () {
        div.remove();
      }, 280);
    }, TOAST_CART_MS);
  }

  /** Get current variant ID from DOM (avoids stale reference / display:contents quirks) */
  function getVariantIdFromDom() {
    var el = document.getElementById("form-product-variant-id");
    return el ? String((el.value || "").trim()) : "";
  }

  /**
   * Build FormData for add-to-cart / buy-now (optionally add redirect_to_cart).
   * Explicitly set product_variant_id from DOM (form with display:contents can omit it).
   */
  function buildFormData(extra) {
    var fd = new FormData(form);
    fd.set("product_variant_id", getVariantIdFromDom());
    if (extra && extra.redirect_to_cart) {
      fd.append("redirect_to_cart", "1");
    }
    return fd;
  }

  /**
   * Validate variant selection for configurable products
   */
  function validateVariant() {
    var val = getVariantIdFromDom();
    if (!val && isConfigurable) {
      showErrorToast(resolveMessage(labels.pleaseSelectVariant, labels.pleaseSelectVariantFallback || "Please select a variant"));
      return false;
    }
    return true;
  }

  /**
   * Quantity + / - controls
   */
  function bindQuantityControls() {
    if (!qtyInput || !minusBtn) return;
    minusBtn.addEventListener("click", function () {
      var v = parseInt(qtyInput.value, 10) || 1;
      qtyInput.value = Math.max(1, v - 1);
    });
    if (!plusBtn) return;
    plusBtn.addEventListener("click", function () {
      var v = parseInt(qtyInput.value, 10) || 1;
      qtyInput.value = Math.min(99, v + 1);
    });
  }

  /**
   * Variant option buttons – update form, enable Add to Cart / Buy Now
   */
  function bindVariantButtons() {
    if (!variantBtns || !variantBtns.length) return;
    variantBtns.forEach(function (btn) {
      btn.addEventListener("click", function () {
        var val = this.getAttribute("data-variant-value");
        variantBtns.forEach(function (b) {
          b.classList.remove("border-primary", "bg-primary", "text-white");
          b.classList.add("border-gray-300", "text-light-primary-text");
        });
        this.classList.remove("border-gray-300", "text-light-primary-text");
        this.classList.add("border-primary", "bg-primary", "text-white");
        if (selectedVariantLabel) selectedVariantLabel.textContent = val || "—";
        var match = variantsData.find(function (v) {
          return v.attr_value === val;
        });
        if (match) {
          if (selectedVariantId) selectedVariantId.value = match.id;
          if (formVariantId) formVariantId.value = String(match.id);
          if (formPrice) formPrice.value = match.price;
          if (addToCartBtn) {
            addToCartBtn.removeAttribute("disabled");
            addToCartBtn.textContent = labels.addToCart || "Add to cart";
          }
          if (buyNowBtn) buyNowBtn.removeAttribute("disabled");
        }
      });
    });
  }

  /**
   * Buy Now: add to cart and redirect to cart
   */
  function handleBuyNow() {
    if (!validateVariant()) return;
    if (!buyNowBtn) return;
    buyNowBtn.disabled = true;
    var fd = buildFormData({ redirect_to_cart: 1 });
    var actionUrl = form.action || routes.cartStore || "";

    fetch(actionUrl, {
      method: "POST",
      body: fd,
      headers: {
        "X-Requested-With": "XMLHttpRequest",
        Accept: "application/json",
      },
      credentials: "same-origin",
    })
      .then(function (r) {
        var ct = (r.headers.get("content-type") || "").toLowerCase();
        if (r.ok && ct.indexOf("application/json") !== -1) return r.json();
        if (r.ok) {
          window.location.href = routes.cartIndex || "/cart";
          return null;
        }
        return r.json().then(function (d) {
          throw new Error((d && d.message) || "Request failed");
        });
      })
      .then(function (data) {
        if (data && data.cart_url) {
          window.location.href = data.cart_url;
        } else if (data !== null) {
          window.location.href = routes.cartIndex || "/cart";
        }
      })
      .catch(function (err) {
        buyNowBtn.disabled = false;
        showErrorToast((err && err.message) || "Error");
      });
  }

  /**
   * Add to Cart: submit via fetch, show toast
   */
  function handleAddToCart(e) {
    e.preventDefault();
    if (!validateVariant()) return;

    var url = form.action;
    var fd = new FormData(form);
    fd.set("product_variant_id", getVariantIdFromDom());

    var locale = (typeof window.STOREFRONT_LOCALE !== "undefined" && window.STOREFRONT_LOCALE) || "en";
    fetch(url, {
      method: "POST",
      body: fd,
      headers: {
        "X-Requested-With": "XMLHttpRequest",
        "Accept": "application/json",
        "X-Storefront-Locale": locale,
      },
      credentials: "same-origin",
    })
      .then(function (r) {
        var ct = (r.headers.get("content-type") || "").toLowerCase();
        var isJson = ct.indexOf("application/json") !== -1;
        if (r.ok && isJson) return r.json();
        if (isJson) {
          return r.json().then(function (d) {
            throw new Error((d && d.message) || "Request failed");
          });
        }
        throw new Error("Request failed");
      })
      .then(function (data) {
        if (addToCartBtn) {
          addToCartBtn.classList.add("product-btn-added");
          setTimeout(function () {
            addToCartBtn.classList.remove("product-btn-added");
          }, BUTTON_FEEDBACK_MS);
        }
        if (data.cart_count_label != null) {
          var el = document.getElementById("header-cart-count");
          if (el) el.textContent = data.cart_count_label;
        }
        if (typeof window.refreshCartSidebar === "function" && document.querySelector(".cart-sidebar[data-state=\"open\"]")) {
          window.refreshCartSidebar();
        }
        showCartToast(data.message || "", data.cart_url || "", data.view_cart);
      })
      .catch(function (err) {
        showErrorToast((err && err.message) || "Error");
      });
  }

  /**
   * Initialize product page behavior
   */
  function init() {
    form = document.getElementById("add-to-cart-form");
    if (!form) return;

    qtyInput = form.querySelector("#qty");
    minusBtn = form.querySelector(".quantity-btn:first-of-type");
    plusBtn = form.querySelector(".quantity-btn:last-of-type");
    variantBtns = document.querySelectorAll(".variant-option-btn");
    selectedVariantId = document.getElementById("selected-variant-id");
    formVariantId = document.getElementById("form-product-variant-id");
    formPrice = document.getElementById("form-price") || form.querySelector('[name="price"]');
    buyNowBtn = document.getElementById("buy-now-btn");
    addToCartBtn = document.getElementById("add-to-cart-btn");
    selectedVariantLabel = document.getElementById("selected-variant-label");
    toastContainer = document.getElementById("product-toast-container");

    bindQuantityControls();
    bindVariantButtons();

    if (buyNowBtn) {
      buyNowBtn.addEventListener("click", handleBuyNow);
    }
    form.addEventListener("submit", handleAddToCart);
  }

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", init);
  } else {
    init();
  }
})();
