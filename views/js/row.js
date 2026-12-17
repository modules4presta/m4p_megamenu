/**
 * m4p_megamenu
 *
 * @author    Modules4Presta <contact@modules4presta.io>
 * @copyright 2026 Nice Code sp. z o.o. (Modules4Presta)
 * @license   https://opensource.org/licenses/MIT MIT License
 */

/*
 * Behaviour of the category row (row.tpl): every panel sits in one shell that
 * stays open while the pointer moves between tabs. Its height follows the new
 * panel, the old content drifts away from the pointer and the new one comes in
 * from its side, and one underline travels between the tabs.
 *
 * The theme may put the row under a compact header: a button with
 * [data-m4p-cats-toggle] inside an element with the class `hd` opens the row
 * as a dropdown (class `cats-open` on that element), and the
 * `m4p:header-mode` event on document closes whatever is open.
 */
(function () {
  'use strict';

  var EASE_OUT = 'cubic-bezier(.16, 1, .3, 1)';
  var EASE_IN = 'cubic-bezier(.4, 0, 1, 1)';

  /* The panel motion comes from custom properties on the row (row.css holds the defaults, a theme may set its own):
     --m4p-mm-duration and --m4p-mm-ease open the panel, --m4p-mm-duration-out and --m4p-mm-ease-out close it, and
     --m4p-mm-shift above 0 slides it in from above by that distance instead of unrolling it. */
  function motion(nav) {
    var style = window.getComputedStyle(nav);
    function read(name) {
      return style.getPropertyValue(name).trim();
    }
    function ms(name, fallback) {
      var value = read(name);
      var number = parseFloat(value);
      if (isNaN(number)) {
        return fallback;
      }

      return /ms$/.test(value) ? number : number * 1000;
    }

    return {
      duration: ms('--m4p-mm-duration', 280),
      durationOut: ms('--m4p-mm-duration-out', 200),
      ease: read('--m4p-mm-ease') || EASE_OUT,
      easeOut: read('--m4p-mm-ease-out') || EASE_IN,
      shift: parseFloat(read('--m4p-mm-shift')) || 0
    };
  }

  function shellFrames(shift, open) {
    var hidden = shift > 0
      ? { opacity: 0, transform: 'translateY(' + (-shift) + 'px)' }
      : { opacity: 0, clipPath: 'inset(0 0 100% 0)' };
    var shown = shift > 0 ? { opacity: 1, transform: 'none' } : { opacity: 1, clipPath: 'inset(0 0 0 0)' };

    return open ? [hidden, shown] : [shown, hidden];
  }
  var SWITCH_DELAY = 40;

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', start);
  } else {
    start();
  }

  function start() {
    Array.prototype.forEach.call(document.querySelectorAll('.m4p-cats'), function (nav) {
      row(nav);
    });
  }

  function row(nav) {
    var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var finePointer = window.matchMedia('(hover: hover) and (pointer: fine)').matches;
    var openDelay = parseInt(nav.getAttribute('data-open-delay'), 10);
    var closeDelay = parseInt(nav.getAttribute('data-close-delay'), 10);
    var tabs = Array.prototype.slice.call(nav.querySelectorAll('.m4p-cats__tab'));
    var shell = nav.querySelector('.m4p-mshell');
    var ind = nav.querySelector('.m4p-cats__ind');
    var scrim = nav.querySelector('.m4p-cats__scrim');
    var list = nav.querySelector('.m4p-cats__list');
    var header = nav.closest('.hd');
    var toggles = header ? Array.prototype.slice.call(header.querySelectorAll('[data-m4p-cats-toggle]')) : [];
    var current = null;
    var lastPanel = null;
    var shellAnim = null;
    var hoverTimer = null;
    var leaveTimer = null;
    var byKeyboard = false;

    if (!shell || !tabs.length) {
      return;
    }
    document.addEventListener('keydown', function () { byKeyboard = true; }, true);
    document.addEventListener('pointerdown', function () { byKeyboard = false; }, true);
    openDelay = isNaN(openDelay) ? 140 : openDelay;
    closeDelay = isNaN(closeDelay) ? 180 : closeDelay;

    function panelOf(tab) {
      return document.getElementById(tab.getAttribute('aria-controls'));
    }

    function panels() {
      return Array.prototype.slice.call(shell.querySelectorAll('.m4p-mega'));
    }

    function stopAnims(el) {
      if (el.getAnimations) {
        el.getAnimations().forEach(function (anim) { anim.cancel(); });
      }
    }

    function moveIndicator(tab) {
      var box = ind.parentNode.getBoundingClientRect();
      var rect = tab.getBoundingClientRect();
      var inset = parseFloat(getComputedStyle(tab).paddingLeft) || 0;
      if (!ind.classList.contains('is-on')) {
        ind.classList.add('is-snap');
        ind.style.setProperty('--ix', (rect.left - box.left + rect.width / 2) + 'px');
        ind.style.setProperty('--iw', '0px');
        ind.getBoundingClientRect();
        ind.classList.remove('is-snap');
      }
      ind.style.setProperty('--ix', (rect.left - box.left + inset) + 'px');
      ind.style.setProperty('--iw', (rect.width - inset * 2) + 'px');
      ind.classList.add('is-on');
    }

    function retractIndicator() {
      if (!ind.classList.contains('is-on')) {
        return;
      }
      var x = parseFloat(ind.style.getPropertyValue('--ix')) || 0;
      var w = parseFloat(ind.style.getPropertyValue('--iw')) || 0;
      ind.style.setProperty('--ix', (x + w / 2) + 'px');
      ind.style.setProperty('--iw', '0px');
      ind.classList.remove('is-on');
    }

    /* The panel never reaches past the bottom of the window: what does not fit scrolls inside the panel. */
    function fit() {
      var room = Math.floor(window.innerHeight - nav.getBoundingClientRect().bottom - 16);
      shell.style.setProperty('--m4p-mm-max', Math.max(160, room) + 'px');
    }

    /* A row wider than the window scrolls sideways; the side with more tabs behind it fades. */
    function edges() {
      var max = list.scrollWidth - list.clientWidth;
      list.classList.toggle('is-faded-start', list.scrollLeft > 1);
      list.classList.toggle('is-faded-end', max > 1 && list.scrollLeft < max - 1);
    }

    function swapPanels(from, to, dir) {
      fit();
      var shift = reduce ? 0 : 24;
      panels().forEach(function (panel) {
        if (panel !== from && panel !== to) {
          stopAnims(panel);
          panel.hidden = true;
        }
      });
      stopAnims(to);
      to.hidden = false;
      shell.style.setProperty('--mh', to.offsetHeight + 'px');
      if (to.animate) {
        to.animate(
          [{ transform: 'translateX(' + (dir * shift) + 'px)', opacity: 0 }, { transform: 'none', opacity: 1 }],
          { duration: reduce ? 160 : 320, delay: from && from !== to ? (reduce ? 60 : 110) : 0, easing: EASE_OUT, fill: 'backwards' }
        );
      }
      if (!from || from === to) {
        return;
      }
      stopAnims(from);
      if (!from.animate) {
        from.hidden = true;

        return;
      }
      var out = from.animate(
        [{ transform: 'none', opacity: 1 }, { transform: 'translateX(' + (-dir * shift) + 'px)', opacity: 0 }],
        { duration: reduce ? 100 : 140, easing: 'ease-in', fill: 'forwards' }
      );
      out.onfinish = function () {
        out.cancel();
        if (from !== lastPanel) {
          from.hidden = true;
        }
      };
    }

    function openShell(panel) {
      fit();
      if (shellAnim) {
        shellAnim.cancel();
        shellAnim = null;
      }
      if (!shell.hidden) {
        return false;
      }
      shell.hidden = false;
      panel.hidden = false;
      shell.classList.add('is-snap');
      shell.style.setProperty('--mh', panel.offsetHeight + 'px');
      shell.getBoundingClientRect();
      shell.classList.remove('is-snap');
      if (shell.animate) {
        var open = motion(nav);
        shell.animate(
          reduce ? [{ opacity: 0 }, { opacity: 1 }] : shellFrames(open.shift, true),
          { duration: reduce ? 120 : open.duration, easing: open.ease }
        );
      }

      return true;
    }

    function hideAll() {
      shell.hidden = true;
      panels().forEach(function (panel) {
        stopAnims(panel);
        panel.hidden = true;
      });
      lastPanel = null;
    }

    function closeShell() {
      retractIndicator();
      if (shell.hidden) {
        return;
      }
      if (shellAnim) {
        shellAnim.cancel();
      }
      if (!shell.animate) {
        hideAll();

        return;
      }
      var close = motion(nav);
      shellAnim = shell.animate(
        reduce ? [{ opacity: 1 }, { opacity: 0 }] : shellFrames(close.shift, false),
        { duration: reduce ? 100 : close.durationOut, easing: close.easeOut, fill: 'forwards' }
      );
      shellAnim.onfinish = function () {
        shellAnim.cancel();
        shellAnim = null;
        hideAll();
      };
    }

    function openCat(tab) {
      if (current === tab) {
        return;
      }
      var panel = panelOf(tab);
      if (!panel) {
        return;
      }
      var previous = current;
      tabs.forEach(function (one) { one.setAttribute('aria-expanded', String(one === tab)); });
      var fresh = openShell(panel);
      var from = fresh ? null : lastPanel;
      var ref = previous || (from && tabs.filter(function (one) { return panelOf(one) === from; })[0]);
      var dir = ref ? (Math.sign(tabs.indexOf(tab) - tabs.indexOf(ref)) || 1) : 1;
      if (fresh) {
        panels().forEach(function (one) {
          if (one !== panel) {
            one.hidden = true;
          }
        });
        shell.style.setProperty('--mh', panel.offsetHeight + 'px');
      } else {
        swapPanels(from, panel, dir);
      }
      lastPanel = panel;
      moveIndicator(tab);
      showScrim();
      if (!previous) {
        document.dispatchEvent(new CustomEvent('m4p:menu-open'));
      }
      current = tab;
    }

    var scrimAnim = null;

    function showScrim() {
      if (!scrim) {
        return;
      }
      if (scrimAnim) {
        scrimAnim.cancel();
        scrimAnim = null;
      }
      scrim.hidden = false;
    }

    // Fades with the closing panel; hiding it at once made the page brightness jump mid-animation.
    function hideScrim() {
      if (!scrim || scrim.hidden) {
        return;
      }
      if (!scrim.animate) {
        scrim.hidden = true;

        return;
      }
      if (scrimAnim) {
        scrimAnim.cancel();
      }
      var fade = motion(nav);
      scrimAnim = scrim.animate([{ opacity: 1 }, { opacity: 0 }], { duration: reduce ? 100 : fade.durationOut, easing: fade.easeOut, fill: 'forwards' });
      scrimAnim.onfinish = function () {
        scrim.hidden = true;
        scrimAnim.cancel();
        scrimAnim = null;
      };
    }

    function closeCat() {
      clearTimeout(hoverTimer);
      if (!current && shell.hidden) {
        return;
      }
      tabs.forEach(function (one) { one.setAttribute('aria-expanded', 'false'); });
      closeShell();
      hideScrim();
      current = null;
    }

    function dropdownOpen() {
      return !!header && header.classList.contains('cats-open');
    }

    function setDropdown(open) {
      if (!header) {
        return;
      }
      header.classList.toggle('cats-open', open);
      toggles.forEach(function (toggle) { toggle.setAttribute('aria-expanded', String(open)); });
      if (!open) {
        closeCat();
      }
    }

    tabs.forEach(function (tab) {
      tab.addEventListener('click', function () {
        if (tab.getAttribute('aria-expanded') === 'true') {
          closeCat();
        } else {
          openCat(tab);
        }
      });
      if (finePointer) {
        tab.parentNode.addEventListener('mouseenter', function () {
          clearTimeout(leaveTimer);
          clearTimeout(hoverTimer);
          hoverTimer = setTimeout(function () { openCat(tab); }, current ? SWITCH_DELAY : openDelay);
        });
        tab.parentNode.addEventListener('mouseleave', function () { clearTimeout(hoverTimer); });
      }
    });

    if (finePointer) {
      nav.addEventListener('mouseleave', function () {
        clearTimeout(hoverTimer);
        leaveTimer = setTimeout(closeCat, closeDelay);
      });
      nav.addEventListener('mouseenter', function () { clearTimeout(leaveTimer); });
      // The scrim sits inside the nav, so moving onto it never fires the nav's mouseleave.
      if (scrim) {
        // A panel opened from the keyboard spreads the scrim under a resting pointer; that is not the pointer leaving.
        scrim.addEventListener('mouseenter', function () {
          if (byKeyboard) {
            return;
          }
          clearTimeout(hoverTimer);
          leaveTimer = setTimeout(closeCat, closeDelay);
        });
        nav.addEventListener('mouseover', function (event) {
          if (event.target !== scrim) {
            clearTimeout(leaveTimer);
          }
        });
      }
    }

    if (scrim) {
      scrim.addEventListener('click', function () {
        closeCat();
        if (dropdownOpen()) {
          setDropdown(false);
        }
      });
    }

    toggles.forEach(function (toggle) {
      toggle.addEventListener('click', function () {
        setDropdown(!dropdownOpen());
      });
    });

    document.addEventListener('m4p:header-mode', function () {
      closeCat();
      setDropdown(false);
    });

    window.addEventListener('resize', function () {
      if (current) {
        closeCat();
      }
    });

    if (list) {
      list.addEventListener('scroll', edges, { passive: true });
      if ('ResizeObserver' in window) {
        new ResizeObserver(edges).observe(list);
      }
      edges();
    }

    function focusables(panel) {
      return Array.prototype.filter.call(
        panel.querySelectorAll('a[href], button:not([disabled]), input:not([disabled]):not([type="hidden"]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])'),
        function (el) { return el.offsetParent !== null; }
      );
    }

    function barItems() {
      return Array.prototype.slice.call(list.querySelectorAll('.m4p-cats__tab, .m4p-cats__hot > a'));
    }

    function stepBar(from, step) {
      var items = barItems();
      var at = items.indexOf(from) + step;
      return at >= 0 && at < items.length ? items[at] : null;
    }

    // The shell stands after the whole row in the DOM, so Tab is led from an open entry into its panel and out to the next entry.
    nav.addEventListener('keydown', function (event) {
      var target = event.target;
      var onTab = tabs.indexOf(target) > -1;
      var onBar = onTab || barItems().indexOf(target) > -1;
      if (onBar && (event.key === 'ArrowRight' || event.key === 'ArrowLeft')) {
        var next = stepBar(target, event.key === 'ArrowRight' ? 1 : -1);
        if (next) {
          event.preventDefault();
          next.focus();
        }
        return;
      }
      if (onTab && event.key === 'ArrowDown') {
        event.preventDefault();
        openCat(target);
        var first = focusables(panelOf(target))[0];
        if (first) {
          first.focus();
        }
        return;
      }
      if (event.key !== 'Tab' || !current) {
        return;
      }
      var panel = panelOf(current);
      var inside = focusables(panel);
      if (!inside.length) {
        return;
      }
      if (target === current && !event.shiftKey) {
        event.preventDefault();
        inside[0].focus();
      } else if (target === inside[0] && event.shiftKey) {
        event.preventDefault();
        current.focus();
      } else if (target === inside[inside.length - 1] && !event.shiftKey) {
        var after = stepBar(current, 1);
        if (after) {
          event.preventDefault();
          closeCat();
          after.focus();
        }
      }
    });

    nav.addEventListener('focusout', function (event) {
      var to = event.relatedTarget;
      if (!current || !to || nav.contains(to) || toggles.some(function (toggle) { return toggle.contains(to); })) {
        return;
      }
      closeCat();
    });

    nav.addEventListener('focusin', function (event) {
      if (byKeyboard && current && event.target !== current && barItems().indexOf(event.target) > -1) {
        closeCat();
      }
    });

    document.addEventListener('keydown', function (event) {
      if (event.key !== 'Escape') {
        return;
      }
      if (current) {
        var focusBack = current;
        closeCat();
        if (dropdownOpen()) {
          setDropdown(false);
          focusBack = toggles[0] || focusBack;
        }
        focusBack.focus();

        return;
      }
      if (dropdownOpen()) {
        setDropdown(false);
        if (toggles[0]) {
          toggles[0].focus();
        }
      }
    });

    document.addEventListener('pointerdown', function (event) {
      if (!current && !dropdownOpen()) {
        return;
      }
      var target = event.target;
      if (scrim && target === scrim) {
        return;
      }
      if (nav.contains(target) || toggles.some(function (toggle) { return toggle.contains(target); })) {
        return;
      }
      closeCat();
      if (dropdownOpen()) {
        setDropdown(false);
      }
    });
  }
})();
