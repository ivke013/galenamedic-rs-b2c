/**
 * Product card: Add to cart & Add to wishlist via AJAX, toast feedback, button animation.
 * Uses event delegation so it works after AJAX category load.
 */
(function ($) {
  "use strict";

  var TOAST_AUTO_HIDE_MS = 5000;
  var BUTTON_ADDED_CLASS_MS = 400;
  var labels = window.PRODUCT_TOAST_LABELS || { view_cart: "Pogledaj korpu", view_wishlist: "Lista želja" };

  function showToast(options) {
    var container = document.getElementById("product-toast-container");
    if (!container) return;

    var type = options.type || "cart"; // cart | wishlist | error
    var message = options.message || "";
    var linkUrl = options.linkUrl || "";
    var linkText = options.linkText || (type === "cart" ? labels.view_cart : labels.view_wishlist);

    var iconClass = type === "wishlist" ? "wishlist" : type === "error" ? "error" : "cart";
    var icon = type === "error"
      ? "<i class=\"hgi hgi-stroke hgi-alert-02\"></i>"
      : type === "wishlist"
      ? "<i class=\"hgi hgi-stroke hgi-favourite\"></i>"
      : "<i class=\"hgi hgi-stroke hgi-shopping-cart-02\"></i>";

    var linkHtml = linkUrl
      ? "<a href=\"" + linkUrl + "\" class=\"product-toast-link" + (type === "wishlist" ? " wishlist-link" : "") + "\">" + linkText + "</a>"
      : "";

    var el = document.createElement("div");
    el.className = "product-toast";
    el.setAttribute("role", "alert");
    el.innerHTML =
      "<span class=\"product-toast-icon " + iconClass + "\">" + icon + "</span>" +
      "<div class=\"product-toast-body\">" +
        "<p class=\"product-toast-message\">" + (message.replace(/</g, "&lt;").replace(/>/g, "&gt;")) + "</p>" +
        linkHtml +
      "</div>" +
      "<button type=\"button\" class=\"product-toast-close\" aria-label=\"Close\">&times;</button>";

    function remove() {
      el.classList.add("product-toast-out");
      setTimeout(function () {
        if (el.parentNode) el.parentNode.removeChild(el);
      }, 280);
    }

    el.querySelector(".product-toast-close").addEventListener("click", remove);
    if (linkUrl) {
      el.querySelector(".product-toast-link").addEventListener("click", function () {
        remove();
      });
    }

    container.appendChild(el);
    setTimeout(remove, TOAST_AUTO_HIDE_MS);
  }

  function triggerButtonFeedback(btn) {
    if (!btn) return;
    btn.classList.add("product-btn-added");
    setTimeout(function () {
      btn.classList.remove("product-btn-added");
    }, BUTTON_ADDED_CLASS_MS);
  }

  $(document).on("submit.productcard", "form.js-add-to-cart-card", function (e) {
    var ev = e.originalEvent || e;
    var submitter = ev && ev.submitter;
    var fd = new FormData(this);
    var isBuyNowSubmitter = submitter && ((submitter.classList && submitter.classList.contains("js-buy-now-btn")) || (submitter.name === "redirect_to_cart" && submitter.value));
    var isBuyNowFormData = fd.get("redirect_to_cart") === "1";
    var isBuyNow = isBuyNowSubmitter || isBuyNowFormData;
    if (isBuyNow) {
      return;
    }
    e.preventDefault();
    var form = this;
    var btn = form.querySelector("button[type=submit], [type=submit]");
    var formData = new FormData(form);
    var url = form.action;
    var token = form.querySelector('input[name="_token"]');
    if (token) formData.set("_token", token.value);
    var locale = (typeof window.STOREFRONT_LOCALE !== "undefined" && window.STOREFRONT_LOCALE) || "en";
    fetch(url, {
      method: "POST",
      body: formData,
      headers: {
        "X-Requested-With": "XMLHttpRequest",
        "Accept": "application/json",
        "X-Storefront-Locale": locale,
      },
      credentials: "same-origin",
    })
      .then(function (res) {
        var ct = (res.headers.get("content-type") || "").toLowerCase();
        var isJson = ct.indexOf("application/json") !== -1;
        if (res.ok && isJson) return res.json();
        if (isJson) {
          return res.json().then(function (data) {
            var msg = (data && data.message) || (data && data.errors && Object.values(data.errors)[0]);
            throw new Error(Array.isArray(msg) ? msg[0] : msg || "Request failed");
          });
        }
        throw new Error("Request failed");
      })
      .then(function (data) {
        triggerButtonFeedback(btn);
        if (data.cart_count_label != null) {
          var el = document.getElementById("header-cart-count");
          if (el) el.textContent = data.cart_count_label;
        }
        if (typeof window.refreshCartSidebar === "function" && document.querySelector(".cart-sidebar[data-state=\"open\"]")) {
          window.refreshCartSidebar();
        }
        showToast({
          type: "cart",
          message: data.message || "Proizvod je dodat u korpu.",
          linkUrl: data.cart_url || "",
          linkText: (data.view_cart != null ? data.view_cart : labels.view_cart),
        });
      })
      .catch(function (err) {
        showToast({
          type: "error",
          message: (err && err.message) ? err.message : "Error. Please try again.",
          linkUrl: labels.view_cart ? "" : "",
          linkText: labels.view_cart,
        });
      });

    return false;
  });

  $(document).on("submit.productcard", "form.js-add-to-wishlist-card", function (e) {
    e.preventDefault();
    var form = this;
    var btn = form.querySelector("button[type=submit], [type=submit]");
    var formData = new FormData(form);
    var url = form.action;
    var locale = (typeof window.STOREFRONT_LOCALE !== "undefined" && window.STOREFRONT_LOCALE) || "en";
    fetch(url, {
      method: "POST",
      body: formData,
      headers: {
        "X-Requested-With": "XMLHttpRequest",
        "Accept": "application/json",
        "X-Storefront-Locale": locale,
      },
      credentials: "same-origin",
    })
      .then(function (res) {
        var ct = (res.headers.get("content-type") || "").toLowerCase();
        var isJson = ct.indexOf("application/json") !== -1;
        if (res.ok && isJson) return res.json();
        if (isJson) {
          return res.json().then(function (data) {
            var msg = (data && data.message) || (data && data.errors && Object.values(data.errors)[0]);
            throw new Error(Array.isArray(msg) ? msg[0] : msg || "Request failed");
          });
        }
        throw new Error("Request failed");
      })
      .then(function (data) {
        triggerButtonFeedback(btn);
        if (data.wishlist_count_label != null) {
          var el = document.getElementById("header-wishlist-count");
          if (el) el.textContent = data.wishlist_count_label;
        }
        if (typeof window.refreshWishlistSidebar === "function" && document.querySelector(".wishlist-sidebar[data-state=\"open\"]")) {
          window.refreshWishlistSidebar();
        }
        showToast({
          type: "wishlist",
          message: data.message || "Proizvod je dodat u listu želja.",
          linkUrl: data.wishlist_url || "",
          linkText: labels.view_wishlist,
        });
      })
      .catch(function (err) {
        showToast({
          type: "error",
          message: err && err.message ? err.message : "Error. Please try again.",
          linkUrl: "",
          linkText: labels.view_wishlist,
        });
      });

    return false;
  });
})(jQuery);
