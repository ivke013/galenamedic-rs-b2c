/**
 * Mega menu – hover open/close sa kašnjenjem
 * Sprečava brzo zatvaranje pri prelasku miša na dropdown
 */
(function() {
  'use strict';

  const DELAY_MS = 150;

  function initMegaMenu() {
    const triggers = document.querySelectorAll('[data-mega-trigger]');
    let timer;

    triggers.forEach(function(trigger) {
      const panel = trigger.querySelector('[data-mega-panel]');
      if (!panel) return;

      function open() {
        clearTimeout(timer);
        trigger.classList.add('mega-open');
      }

      function close() {
        timer = setTimeout(function() {
          trigger.classList.remove('mega-open');
        }, DELAY_MS);
      }

      trigger.addEventListener('mouseenter', open);
      trigger.addEventListener('mouseleave', close);
      panel.addEventListener('mouseenter', open);
      panel.addEventListener('mouseleave', close);
    });
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initMegaMenu);
  } else {
    initMegaMenu();
  }
})();
