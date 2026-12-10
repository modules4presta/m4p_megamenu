/**
 * m4p_megamenu
 *
 * @author    Modules4Presta <contact@modules4presta.io>
 * @copyright 2026 Nice Code sp. z o.o. (Modules4Presta)
 * @license   https://opensource.org/licenses/MIT MIT License
 */

/*
 * Behaviour only: the menu, its panels and the drawer are rendered by the server,
 * so every link works with this file blocked. Panels are shown by dropping the
 * hidden attribute, and the animation is whatever class the menu root carries.
 */
(function () {
  'use strict';

  // The script may be registered in the head, so it waits for the document.
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', start);
  } else {
    start();
  }

  function start() {
    var roots = document.querySelectorAll('.m4p-menu');

    Array.prototype.forEach.call(roots, function (root) {
      new Menu(root);
    });
  }

  function Menu(root) {
    var desktop = window.matchMedia('(min-width: 992px)');
    var openDelay = parseInt(root.getAttribute('data-open-delay'), 10) || 0;
    var closeDelay = parseInt(root.getAttribute('data-close-delay'), 10) || 0;
    var trigger = root.getAttribute('data-trigger') || 'hover';
    var drawer = root.querySelector('.m4p-menu__drawer');
    var burger = root.querySelector('.m4p-menu__burger');
    var ind = root.querySelector('.m4p-menu__ind');
    var open = null;
    var openTimer = null;
    var closeTimer = null;
    var stack = [];
    var pointer = { x: 0, y: 0 };
    var pointerAt = 0;
    var ignoreFocus = false;

    markCurrent();
    wireTabs();

    root.addEventListener('mousemove', function (event) {
      pointer.x = event.clientX;
      pointer.y = event.clientY;
    });
    root.addEventListener('pointerdown', function () { pointerAt = Date.now(); });
    root.addEventListener('mouseover', onOver);
    root.addEventListener('mouseleave', onLeave);
    root.addEventListener('focusin', onFocusIn);
    root.addEventListener('click', onClick);
    document.addEventListener('keydown', onKeyDown);
    document.addEventListener('click', onDocumentClick);

    if (desktop.addEventListener) {
      desktop.addEventListener('change', closeNow);
    }

    if (burger && drawer) {
      burger.addEventListener('click', openDrawer);
      drawer.querySelector('.m4p-menu__drawer-close').addEventListener('click', closeDrawer);
      drawer.querySelector('.m4p-menu__drawer-back').addEventListener('click', stepBack);
      Array.prototype.forEach.call(drawer.querySelectorAll('.m4p-menu__drawer-open'), function (button) {
        button.addEventListener('click', function () { stepInto(button); });
      });
    }

    function entryOf(node) {
      return node && node.closest ? node.closest('.m4p-menu__entry') : null;
    }

    function dropOf(entry) {
      return entry.querySelector('.m4p-menu__panel, .m4p-menu__dropdown');
    }

    function onOver(event) {
      if (!desktop.matches || trigger === 'click') {
        return;
      }

      var entry = entryOf(event.target);
      clearTimeout(closeTimer);

      if (!entry) {
        return;
      }

      if (entry === open) {
        return;
      }

      // Moving the pointer diagonally into an open panel crosses the entries
      // next to it. While it is inside that panel their entries do not take over.
      if (open && inside(dropOf(open), pointer)) {
        return;
      }

      clearTimeout(openTimer);
      openTimer = window.setTimeout(function () { show(entry); }, openDelay);
    }

    function onLeave() {
      if (!desktop.matches || trigger === 'click') {
        return;
      }

      clearTimeout(openTimer);
      closeTimer = window.setTimeout(closeNow, closeDelay);
    }

    /**
     * Focus opens a panel only when it came from the keyboard. A focus that
     * follows a mouse button is left to the click handler, so a click on an
     * entry goes to its page.
     */
    function onFocusIn(event) {
      if (!desktop.matches || ignoreFocus || Date.now() - pointerAt < 300) {
        return;
      }

      var entry = entryOf(event.target);
      if (entry && entry !== open) {
        show(entry);
      }
    }

    function onClick(event) {
      var toggle = event.target.closest ? event.target.closest('.m4p-menu__toggle') : null;
      if (toggle) {
        event.preventDefault();
        var entry = entryOf(toggle);
        if (entry === open) {
          closeNow();
        } else {
          show(entry);
        }

        return;
      }

      if (trigger === 'click' && desktop.matches) {
        var link = event.target.closest ? event.target.closest('.m4p-menu__link') : null;
        var owner = entryOf(link);
        if (owner && dropOf(owner) && owner !== open) {
          event.preventDefault();
          show(owner);
        }
      }
    }

    function onDocumentClick(event) {
      if (open && !root.contains(event.target)) {
        closeNow();
      }
    }

    function onKeyDown(event) {
      if (desktop.matches && root.contains(event.target)) {
        onBarKeys(event);
      }

      if (event.key !== 'Escape') {
        return;
      }

      if (drawer && drawer.getAttribute('data-state') === 'open') {
        closeDrawer();

        return;
      }

      if (open) {
        var toggle = open.querySelector('.m4p-menu__toggle');
        closeNow();
        focusBack(toggle);
      }
    }

    /**
     * Arrow keys along the menu bar, the way a menubar is expected to behave:
     * left and right move between entries, down opens the panel and steps into
     * it, up closes it, Home and End jump to the ends.
     */
    function onBarKeys(event) {
      var links = Array.prototype.slice.call(root.querySelectorAll('.m4p-menu__bar > .m4p-menu__entry > .m4p-menu__link'));
      if (!links.length) {
        return;
      }

      var entry = entryOf(event.target);
      var inPanel = entry && dropOf(entry) && dropOf(entry).contains(event.target);
      var index = links.indexOf(event.target);

      if (event.key === 'ArrowDown' && entry && !inPanel && dropOf(entry)) {
        event.preventDefault();
        show(entry);
        var first = dropOf(entry).querySelector('a, button');
        if (first) {
          first.focus();
        }

        return;
      }

      if (event.key === 'ArrowUp' && entry && inPanel) {
        event.preventDefault();
        var link = entry.querySelector('.m4p-menu__link');
        closeNow();
        focusBack(link);

        return;
      }

      if (index === -1) {
        return;
      }

      var step = { ArrowRight: 1, ArrowLeft: -1 }[event.key];
      if (step) {
        event.preventDefault();
        links[(index + step + links.length) % links.length].focus();

        return;
      }

      if (event.key === 'Home' || event.key === 'End') {
        event.preventDefault();
        links[event.key === 'Home' ? 0 : links.length - 1].focus();
      }
    }

    /**
     * The tabs layout: one section of the panel at a time, picked by hover or
     * by the arrow keys. Every section is in the page, so with this file blocked
     * the first one stays open and the rest are reachable from the drawer.
     */
    function wireTabs() {
      Array.prototype.forEach.call(root.querySelectorAll('.m4p-panel__rail'), function (rail) {
        var tabs = Array.prototype.slice.call(rail.querySelectorAll('[role="tab"]'));
        if (!tabs.length) {
          return;
        }

        rail.addEventListener('mouseover', function (event) {
          var tab = tabOf(event.target);
          if (tab) {
            selectTab(tabs, tab, false);
          }
        });

        rail.addEventListener('click', function (event) {
          var tab = tabOf(event.target);
          if (tab) {
            selectTab(tabs, tab, true);
          }
        });

        rail.addEventListener('focusin', function (event) {
          var tab = tabOf(event.target);
          if (tab) {
            selectTab(tabs, tab, false);
          }
        });

        rail.addEventListener('keydown', function (event) {
          var tab = tabOf(event.target);
          if (!tab) {
            return;
          }

          var index = tabs.indexOf(tab);
          var step = { ArrowDown: 1, ArrowUp: -1 }[event.key];

          if (step) {
            // Up and down belong to the rail here; without this the panel would
            // also act on them.
            event.preventDefault();
            event.stopPropagation();
            selectTab(tabs, tabs[(index + step + tabs.length) % tabs.length], true);

            return;
          }

          if (event.key === 'Home' || event.key === 'End') {
            event.preventDefault();
            event.stopPropagation();
            selectTab(tabs, event.key === 'Home' ? tabs[0] : tabs[tabs.length - 1], true);
          }
        });
      });
    }

    function tabOf(node) {
      return node && node.closest ? node.closest('[role="tab"]') : null;
    }

    function selectTab(tabs, tab, moveFocus) {
      tabs.forEach(function (one) {
        var selected = one === tab;
        one.setAttribute('aria-selected', selected ? 'true' : 'false');
        one.tabIndex = selected ? 0 : -1;

        var pane = document.getElementById(one.getAttribute('aria-controls'));
        if (pane) {
          pane.hidden = !selected;
        }
      });

      if (moveFocus) {
        tab.focus();
      }
    }

    /** Whether a point is over an element, used instead of safe-triangle geometry. */
    function inside(element, point) {
      if (!element || element.hidden) {
        return false;
      }

      var box = element.getBoundingClientRect();

      return point.x >= box.left && point.x <= box.right && point.y >= box.top && point.y <= box.bottom;
    }

    /**
     * Marks the entry pointing at the page being shown. It is done here and not
     * in the payload because the payload is cached for every visitor of a shop,
     * language and group, and the current page is not part of that.
     */
    function markCurrent() {
      var here = window.location.pathname.replace(/\/+$/, '');

      Array.prototype.forEach.call(root.querySelectorAll('a[href]'), function (link) {
        var path = link.getAttribute('href');
        if (!path || path.charAt(0) === '#') {
          return;
        }

        var url = new URL(link.href, window.location.origin);
        if (url.pathname.replace(/\/+$/, '') !== here || url.origin !== window.location.origin) {
          return;
        }

        link.setAttribute('aria-current', 'page');
        var entry = entryOf(link);
        if (entry) {
          entry.classList.add('is-current');
        }
      });
    }

    function show(entry) {
      var drop = dropOf(entry);
      if (!drop) {
        closeNow();

        return;
      }

      if (open && open !== entry) {
        hide(open);
      }

      drop.hidden = false;
      drop.setAttribute('data-state', 'opening');
      // Reading the box makes the browser apply the starting state before the
      // class that animates to the open one.
      void drop.offsetHeight;
      drop.setAttribute('data-state', 'open');
      mark(entry, true);
      moveIndicator(entry);
      open = entry;
    }

    // A first open grows the line from the middle of the entry; later opens slide it from the previous entry.
    function moveIndicator(entry) {
      if (!ind) {
        return;
      }
      var box = ind.parentNode.getBoundingClientRect();
      var rect = entry.getBoundingClientRect();
      var y = (rect.bottom - box.top - ind.offsetHeight) + 'px';
      if (!ind.classList.contains('is-on')) {
        ind.classList.add('is-snap');
        ind.style.setProperty('--ix', (rect.left - box.left + rect.width / 2) + 'px');
        ind.style.setProperty('--iy', y);
        ind.style.setProperty('--iw', '0');
        void ind.offsetWidth;
        ind.classList.remove('is-snap');
      }
      ind.style.setProperty('--ix', (rect.left - box.left) + 'px');
      ind.style.setProperty('--iy', y);
      ind.style.setProperty('--iw', String(rect.width));
      ind.classList.add('is-on');
    }

    function retractIndicator() {
      if (!ind || !ind.classList.contains('is-on')) {
        return;
      }
      var x = parseFloat(ind.style.getPropertyValue('--ix')) || 0;
      var width = parseFloat(ind.style.getPropertyValue('--iw')) || 0;
      ind.style.setProperty('--ix', (x + width / 2) + 'px');
      ind.style.setProperty('--iw', '0');
      ind.classList.remove('is-on');
    }

    function hide(entry) {
      var drop = dropOf(entry);
      if (drop) {
        closeWithAnimation(drop);
      }
      mark(entry, false);
    }

    // The panel fades out before it is hidden; without the transitionend guard a
    // panel reopened during the fade would stay half-transparent.
    function closeWithAnimation(drop) {
      var motion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
      var duration = motion ? 0 : parseFloat(window.getComputedStyle(drop).transitionDuration) * 1000;

      if (!duration) {
        drop.hidden = true;
        drop.removeAttribute('data-state');

        return;
      }

      drop.setAttribute('data-state', 'closing');
      window.setTimeout(function () {
        if (drop.getAttribute('data-state') === 'closing') {
          drop.hidden = true;
          drop.removeAttribute('data-state');
        }
      }, duration);
    }

    function mark(entry, isOpen) {
      entry.classList.toggle('is-open', isOpen);
      var toggle = entry.querySelector('.m4p-menu__toggle');
      if (toggle) {
        toggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
      }
    }

    /**
     * Focus set right after closing fires focusin on the entry that has just
     * closed, so for that moment the focus handler ignores it.
     */
    function focusBack(element) {
      if (!element) {
        return;
      }

      ignoreFocus = true;
      element.focus();
      window.setTimeout(function () { ignoreFocus = false; }, 0);
    }

    function closeNow() {
      clearTimeout(openTimer);
      clearTimeout(closeTimer);
      if (open) {
        hide(open);
        open = null;
        retractIndicator();
      }
    }

    function openDrawer() {
      drawer.hidden = false;
      void drawer.offsetHeight;
      drawer.setAttribute('data-state', 'open');
      burger.setAttribute('aria-expanded', 'true');
      document.documentElement.style.overflow = 'hidden';
      stack = [];
      updateDrawerHead();
      var first = drawer.querySelector('.m4p-menu__drawer-close');
      if (first) {
        first.focus();
      }
      document.addEventListener('keydown', trapFocus);
    }

    function closeDrawer() {
      drawer.removeAttribute('data-state');
      drawer.hidden = true;
      burger.setAttribute('aria-expanded', 'false');
      document.documentElement.style.overflow = '';
      document.removeEventListener('keydown', trapFocus);
      stack.forEach(function (level) {
        level.list.hidden = true;
        level.button.setAttribute('aria-expanded', 'false');
      });
      stack = [];
      burger.focus();
    }

    function stepInto(button) {
      var list = button.parentElement.querySelector('.m4p-menu__drawer-list');
      if (!list) {
        return;
      }

      list.hidden = false;
      button.setAttribute('aria-expanded', 'true');
      var label = button.querySelector('span');
      stack.push({ button: button, list: list, label: (label ? label.textContent : button.textContent).trim() });
      updateDrawerHead();
      var target = list.querySelector('a, button');
      if (target) {
        target.focus();
      }
    }

    function stepBack() {
      var level = stack.pop();
      if (!level) {
        return;
      }

      level.list.hidden = true;
      level.button.setAttribute('aria-expanded', 'false');
      level.button.focus();
      updateDrawerHead();
    }

    function updateDrawerHead() {
      var back = drawer.querySelector('.m4p-menu__drawer-back');
      var title = drawer.querySelector('.m4p-menu__drawer-title');
      var current = stack[stack.length - 1];

      back.hidden = stack.length === 0;
      if (current) {
        title.textContent = current.label;
        var previous = stack[stack.length - 2];
        drawer.querySelector('.m4p-menu__drawer-back-label').textContent = previous ? previous.label : title.getAttribute('data-root') || '';
      } else {
        title.textContent = title.getAttribute('data-root') || title.textContent;
      }
    }

    function trapFocus(event) {
      if (event.key !== 'Tab') {
        return;
      }

      var focusable = drawer.querySelectorAll('a[href], button:not([disabled])');
      var visible = Array.prototype.filter.call(focusable, function (node) {
        return node.offsetParent !== null;
      });

      if (!visible.length) {
        return;
      }

      var first = visible[0];
      var last = visible[visible.length - 1];

      if (event.shiftKey && document.activeElement === first) {
        event.preventDefault();
        last.focus();
      } else if (!event.shiftKey && document.activeElement === last) {
        event.preventDefault();
        first.focus();
      }
    }
  }
})();
