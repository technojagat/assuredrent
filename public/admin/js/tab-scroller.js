/*
 * add/update by tanmay das 07-10-26: keep every tab strip (.nav-tabs) on ONE row.
 * Tabs never wrap to a second line; when they don't fit the width, the strip scrolls sideways and
 * left/right arrow buttons appear at its ends (each disabled at its end of the strip). The active
 * tab is scrolled into view on load and whenever a tab is shown.
 *
 * Each strip is wrapped in <div class="tab-scroller">; no stylesheet selector depends on the
 * strip's direct parent or siblings, and Bootstrap's tab plugin finds panes by href, so wrapping
 * changes nothing else. Styles: .tab-scroller in custom-style.css.
 */
(function () {
    'use strict';

    function makeArrow(dir) {
        var b = document.createElement('button');
        b.type = 'button';
        b.className = 'tab-scroller-arrow tab-scroller-' + dir;
        b.setAttribute('aria-label', dir === 'prev' ? 'Scroll tabs left' : 'Scroll tabs right');
        b.setAttribute('tabindex', '-1'); // keyboard users move between tabs with Tab/arrows already
        b.innerHTML = '<i class="fas fa-chevron-' + (dir === 'prev' ? 'left' : 'right') + '" aria-hidden="true"></i>';
        return b;
    }

    function enhance(strip) {
        if (strip.dataset.tabScroller) return;
        strip.dataset.tabScroller = '1';

        var wrap = document.createElement('div');
        wrap.className = 'tab-scroller';
        // keep the strip's outer spacing on the wrapper so the page layout doesn't shift
        var cs = window.getComputedStyle(strip);
        wrap.style.marginTop = cs.marginTop;
        wrap.style.marginBottom = cs.marginBottom;
        // 'important' because Bootstrap spacing utilities (mb-3 etc.) are !important themselves
        strip.style.setProperty('margin-top', '0', 'important');
        strip.style.setProperty('margin-bottom', '0', 'important');

        strip.parentNode.insertBefore(wrap, strip);
        var prev = makeArrow('prev'), next = makeArrow('next');
        wrap.appendChild(prev);
        wrap.appendChild(strip);
        wrap.appendChild(next);

        function update() {
            var overflow = strip.scrollWidth - strip.clientWidth > 1;
            wrap.classList.toggle('is-overflowing', overflow);
            prev.disabled = !overflow || strip.scrollLeft <= 1;
            next.disabled = !overflow || strip.scrollLeft >= strip.scrollWidth - strip.clientWidth - 1;
        }

        function step(dir) {
            strip.scrollBy({ left: dir * Math.max(120, strip.clientWidth * 0.6), behavior: 'smooth' });
        }

        function revealActive() {
            var a = strip.querySelector('.nav-link.active');
            if (!a) return;
            var s = strip.getBoundingClientRect(), r = a.getBoundingClientRect();
            if (r.left < s.left) strip.scrollLeft += r.left - s.left - 8;
            else if (r.right > s.right) strip.scrollLeft += r.right - s.right + 8;
        }

        prev.addEventListener('click', function () { step(-1); });
        next.addEventListener('click', function () { step(1); });
        strip.addEventListener('scroll', update, { passive: true });
        strip.addEventListener('shown.bs.tab', function () { revealActive(); update(); });
        if (window.jQuery) window.jQuery(strip).on('shown.bs.tab', function () { revealActive(); update(); });
        if (window.ResizeObserver) new ResizeObserver(function () {
            // a strip inside a pane hidden at load has no width until shown -- reveal its active tab then
            if (!wrap.dataset.revealed && strip.clientWidth > 0) { wrap.dataset.revealed = '1'; revealActive(); }
            update();
        }).observe(strip);
        window.addEventListener('resize', update);

        revealActive();
        update();
    }

    function init() {
        document.querySelectorAll('.content-wrapper .nav-tabs').forEach(enhance);
    }

    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
    else init();

    // tabs revealed later (e.g. a pane inside another tab that was hidden at load) re-measure when shown
    document.addEventListener('shown.bs.tab', init);
    if (window.jQuery) window.jQuery(document).on('shown.bs.tab shown.bs.modal', init);
})();
