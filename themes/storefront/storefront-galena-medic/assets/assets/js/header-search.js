/**
 * Header AJAX search: debounced suggest, inject results, clear and submit actions.
 * Depends: jQuery. Target: .search-input-container with data-search-suggest-url, data-search-index-url.
 */
(function ($) {
  "use strict";

  var DEBOUNCE_MS = 300;
  var MAX_QUERY_LENGTH = 200;
  var GUEST_RECENT_KEY = "guest_recent_searches";
  var GUEST_RECENT_MAX = 10;

  function getGuestRecent() {
    try {
      var raw = typeof sessionStorage !== "undefined" && sessionStorage.getItem(GUEST_RECENT_KEY);
      if (!raw) return [];
      var arr = JSON.parse(raw);
      return Array.isArray(arr) ? arr : [];
    } catch (e) {
      return [];
    }
  }

  function setGuestRecent(query) {
    if (!query || typeof query !== "string") return;
    query = query.trim();
    if (query.length === 0) return;
    try {
      var arr = getGuestRecent();
      arr = arr.filter(function (q) { return q !== query; });
      arr.unshift(query);
      arr = arr.slice(0, GUEST_RECENT_MAX);
      if (typeof sessionStorage !== "undefined") sessionStorage.setItem(GUEST_RECENT_KEY, JSON.stringify(arr));
    } catch (e) {}
  }

  function run() {
    var $containers = $(".search-input-container");
    if (!$containers.length) return;

    $containers.each(function () {
      var $container = $(this);
      var $input = $container.find(".header-search-input");
      var $dropdown = $container.find(".search-result-container");
      var $backdrop = $container.find(".search-backdrop");
      var $body = $container.find(".search-result-body");
      var $clearBtn = $container.find(".header-search-clear");
      var $submitBtn = $container.find(".header-search-submit");
      var suggestUrl = $container.attr("data-search-suggest-url");
      var indexUrl = $container.attr("data-search-index-url");
      var recordUrl = $container.attr("data-search-record-url") || "";
      var isGuest = $container.attr("data-search-guest") === "1";

      if (!$input.length || !$dropdown.length || !$body.length || !suggestUrl || !indexUrl) return;

      var debounceTimer = null;
      var suggestAbortController = null;

      function openDropdown(forceOpen) {
        if (!forceOpen && ($input.val() || "").trim().length === 0) return;
        $dropdown.attr("data-state", "open");
        if ($backdrop.length) $backdrop.attr("data-state", "open");
      }

      function closeDropdown() {
        $dropdown.attr("data-state", "close");
        if ($backdrop.length) $backdrop.attr("data-state", "close");
        $body[0].innerHTML = "";
      }

      function setClearVisible(visible) {
        $clearBtn.toggleClass("hidden", !visible);
      }

      function injectGuestRecentIntoBody() {
        var $results = $body.find(".header-search-results");
        var $container = $results.find("[data-recent-container]");
        if (!$container.length) return;
        var list = getGuestRecent();
        if (list.length === 0) {
          $results.find("[data-recent-empty]").addClass("block").removeClass("hidden").show();
          $results.find("[data-guest-clear-wrap]").addClass("hidden").hide();
          return;
        }
        $results.find("[data-recent-empty]").addClass("hidden").hide();
        $results.find("[data-guest-clear-wrap]").removeClass("hidden").show();
        if ($container.children().length > 0) return;
        list.forEach(function (q) {
          var href = indexUrl + (indexUrl.indexOf("?") !== -1 ? "&" : "?") + "q=" + encodeURIComponent(q);
          $container.append('<li><a href="' + href + '" class="text-primary text-sm font-medium hover:underline block py-1">' + $("<div>").text(q).html() + "</a></li>");
        });
      }

      function loadRecent() {
        if (suggestAbortController) suggestAbortController.abort();
        suggestAbortController = new AbortController();
        var signal = suggestAbortController.signal;
        fetch(suggestUrl + "?q=", {
          headers: { "X-Requested-With": "XMLHttpRequest", Accept: "text/html" },
          credentials: "same-origin",
          signal: signal,
        })
          .then(function (res) { return res.text(); })
          .then(function (html) {
            if (signal.aborted) return;
            $body[0].innerHTML = html;
            if (isGuest) injectGuestRecentIntoBody();
            openDropdown(true);
          })
          .catch(function () {
            if (signal.aborted) return;
          });
      }

      function loadSuggest(q) {
        var query = typeof q === "string" ? q.trim() : "";
        if (query.length === 0) {
          closeDropdown();
          return;
        }
        if (query.length > MAX_QUERY_LENGTH) return;

        if (suggestAbortController) suggestAbortController.abort();
        suggestAbortController = new AbortController();
        var signal = suggestAbortController.signal;

        fetch(suggestUrl + "?q=" + encodeURIComponent(query), {
          headers: { "X-Requested-With": "XMLHttpRequest", Accept: "text/html" },
          credentials: "same-origin",
          signal: signal,
        })
          .then(function (res) {
            return res.text();
          })
          .then(function (html) {
            if (signal.aborted) return;
            var nowVal = ($input.val() || "").trim();
            if (nowVal.length === 0) return;
            $body[0].innerHTML = html;
            openDropdown();
          })
          .catch(function (err) {
            if (signal.aborted || err.name === "AbortError") return;
            if (($input.val() || "").trim().length === 0) return;
            $body[0].innerHTML = "<p class=\"text-sm text-light-secondary-text py-4\">Unable to load results.</p>";
            openDropdown();
          });
      }

      function onInput() {
        var val = ($input.val() || "").trim();
        setClearVisible(val.length > 0);
        if (val.length === 0) {
          clearTimeout(debounceTimer);
          debounceTimer = null;
          if (suggestAbortController) {
            suggestAbortController.abort();
            suggestAbortController = null;
          }
          closeDropdown();
          return;
        }
        openDropdown();
        clearTimeout(debounceTimer);
        debounceTimer = setTimeout(function () {
          loadSuggest(val);
        }, DEBOUNCE_MS);
      }

      $clearBtn.on("click.headersearch", function (e) {
        e.preventDefault();
        $input.val("").trigger("input");
        setClearVisible(false);
        closeDropdown();
        $input[0].focus();
      });

      function submitSearch() {
        var q = ($input.val() || "").trim();
        if (!q) return;
        if (isGuest) setGuestRecent(q);
        window.location.href = indexUrl + (indexUrl.indexOf("?") !== -1 ? "&" : "?") + "q=" + encodeURIComponent(q);
      }

      $submitBtn.on("click.headersearch", function (e) {
        e.preventDefault();
        submitSearch();
      });

      function onInputKeydown(e) {
        if (e.key !== "Enter") return;
        e.preventDefault();
        e.stopPropagation();
        submitSearch();
      }
      $input.on("keydown.headersearch", onInputKeydown);
      $input[0].addEventListener("keydown", onInputKeydown, true);

      $body.on("click.headersearch", "a[href]", function (e) {
        var $link = $(e.currentTarget);
        var href = $link.attr("href") || "";
        if (!href) return;
        var q = ($body.find(".header-search-results").attr("data-query") || ($input.val() || "").trim()) || "";
        if (isGuest) {
          if (q) setGuestRecent(q);
          return;
        }
        if (q && recordUrl) {
          e.preventDefault();
          var token =
            (document.querySelector('meta[name="csrf-token"]') && document.querySelector('meta[name="csrf-token"]').getAttribute("content")) ||
            "";
          var fd = new FormData();
          fd.append("_token", token);
          fd.append("q", q);
          fetch(recordUrl, {
            method: "POST",
            headers: { "X-Requested-With": "XMLHttpRequest", "X-CSRF-TOKEN": token },
            body: fd,
            credentials: "same-origin",
            keepalive: true,
          }).catch(function () {});
          window.location.href = href;
        }
      });

      $body.on("click.headersearch", "[data-clear-guest-history]", function (e) {
        e.preventDefault();
        try { sessionStorage.removeItem(GUEST_RECENT_KEY); } catch (err) {}
        var $results = $body.find(".header-search-results");
        $results.find("[data-recent-container]").empty();
        $results.find("[data-recent-empty]").addClass("block").removeClass("hidden").show();
        $results.find("[data-guest-clear-wrap]").addClass("hidden").hide();
      });

      function doClearLoggedInHistory(form) {
        var url = form.action;
        var token = (form.querySelector('input[name="_token"]') || {}).value;
        if (!url || !token) return;
        var $form = $(form);
        $form.prop("disabled", true);
        var fd = new FormData();
        fd.append("_token", token);
        fd.append("_method", "DELETE");
        fetch(url, {
          method: "POST",
          headers: {
            "X-Requested-With": "XMLHttpRequest",
            "Accept": "application/json",
            "X-CSRF-TOKEN": token,
          },
          body: fd,
          credentials: "same-origin",
        })
          .then(function (res) { return res.json(); })
          .then(function (data) {
            if (data && data.success && data.status === "search-history-cleared") {
              var $results = $body.find(".header-search-results");
              $results.find("[data-recent-container]").empty();
              var $empty = $results.find("[data-recent-empty]");
              if (!$empty.length) {
                $results.find("[data-recent-container]").after('<p class="text-sm text-gray-400 mt-1" data-recent-empty>Nema ništa pretraživano.</p>');
              } else {
                $empty.addClass("block").removeClass("hidden").show();
              }
              $results.find("form[data-search-history-destroy]").addClass("hidden").hide();
              var toastContainer = document.getElementById("session-flash-container");
              var msg = $container.attr("data-search-history-cleared-msg") || "Istorija pretrage je obrisana.";
              if (toastContainer) {
                var div = document.createElement("div");
                div.className = "session-flash-toast session-flash-success flex items-center gap-3 rounded-2xl border-2 px-5 py-4 text-base font-semibold shadow-sm pointer-events-auto";
                div.style.borderColor = "#059669";
                div.style.backgroundColor = "#ecfdf5";
                div.style.color = "#047857";
                div.setAttribute("data-autohide", "5");
                div.innerHTML = '<span class="flex h-10 w-10 flex-shrink-0 items-center justify-center rounded-full text-white" style="background-color: #059669;"><i class="hgi hgi-stroke hgi-tick-02 text-xl"></i></span><span class="session-flash-message flex-1">' + (msg.replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;").replace(/"/g, "&quot;")) + "</span><button type=\"button\" class=\"session-flash-close flex h-9 w-9 flex-shrink-0 items-center justify-center rounded-full border-0 bg-transparent text-gray-500 hover:bg-gray-200 hover:text-gray-700 transition-colors cursor-pointer\" aria-label=\"Close\"><i class=\"hgi hgi-stroke hgi-multiplication-sign text-xl\"></i></button>";
                toastContainer.appendChild(div);
                if (typeof window.setupSearchHistoryToast === "function") {
                  window.setupSearchHistoryToast(div);
                } else {
                  var sec = 5;
                  var t = setTimeout(function () {
                    div.style.opacity = "0";
                    div.style.transform = "translateX(100%)";
                    div.style.transition = "opacity 0.25s ease, transform 0.25s ease";
                    setTimeout(function () { if (div.parentNode) div.parentNode.removeChild(div); }, 260);
                  }, sec * 1000);
                  var closeBtn = div.querySelector(".session-flash-close");
                  if (closeBtn) closeBtn.addEventListener("click", function () { clearTimeout(t); div.style.opacity = "0"; div.style.transform = "translateX(100%)"; setTimeout(function () { if (div.parentNode) div.parentNode.removeChild(div); }, 260); });
                }
              }
            }
          })
          .catch(function () {})
          .finally(function () {
            $form.prop("disabled", false);
          });
      }

      $body.on("click.headersearch", "[data-clear-logged-in-history]", function (e) {
        e.preventDefault();
        var form = $(e.currentTarget).closest("form[data-search-history-destroy]")[0];
        if (form) doClearLoggedInHistory(form);
      });

      $input.on("input.headersearch", onInput);
      $input.on("focus.headersearch", function () {
        if (($input.val() || "").trim().length === 0) loadRecent();
      });
      $input.on("mousedown.headersearch", function () {
        if (($input.val() || "").trim().length === 0) loadRecent();
      });
      $backdrop.on("click.headersearch", function () {
        closeDropdown();
        $input[0].blur();
      });
      setClearVisible(($input.val() || "").trim().length > 0);
    });
  }

  $(document).ready(run);
})(jQuery);
