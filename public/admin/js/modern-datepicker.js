/*
 * add/update by tanmay das 27-10-26: modern date picker for every <input type="date"> on layouts.admin pages.
 *
 * The input stays type="date", so the posted value (YYYY-MM-DD), required / min / max validation and typing the
 * date by keyboard are unchanged. Clicking the field opens a popup with separate Month and Year dropdowns - picking
 * either one changes the date straight away (same day, clamped to the month and to min/max) - and a day grid.
 *
 * Year list: by default the current year back 20 years. Fields with a min/max (future dates such as move-in or
 * sign-by) use the min year .. max year (or 5 years ahead), read when the popup opens because some pages set
 * min/max in JS. data-year-range="past|future|both" overrides it per field. A value outside the list is added.
 *
 * Works for date inputs added later (event delegation). Inside a Bootstrap modal the popup is attached to the
 * modal so the modal's focus trap doesn't pull focus out of the dropdowns.
 */
(function () {
    'use strict';

    var MONTHS = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];
    var DAYS = ['Su', 'Mo', 'Tu', 'We', 'Th', 'Fr', 'Sa'];
    var DAYS_LONG = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
    var PAST_YEARS = 20, FUTURE_YEARS = 5;

    var pop = null, input = null, viewY = 0, viewM = 0;

    function pad(n) { return (n < 10 ? '0' : '') + n; }
    function ymd(d) { return d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate()); }
    function parse(s) {
        var m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(s || '');
        return m ? new Date(+m[1], +m[2] - 1, +m[3]) : null;
    }
    function today() { var t = new Date(); return new Date(t.getFullYear(), t.getMonth(), t.getDate()); }
    function daysIn(y, m) { return new Date(y, m + 1, 0).getDate(); }
    function bounds() { return { min: parse(input.min), max: parse(input.max) }; }
    function clamp(d, b) {
        if (b.min && d < b.min) return b.min;
        if (b.max && d > b.max) return b.max;
        return d;
    }

    function yearRange(b) {
        var cur = today().getFullYear();
        var minY = b.min ? b.min.getFullYear() : null, maxY = b.max ? b.max.getFullYear() : null;
        var mode = input.getAttribute('data-year-range'), start, end;
        if (mode === 'future') { start = cur; end = cur + FUTURE_YEARS; }
        else if (mode === 'both') { start = cur - PAST_YEARS; end = cur + FUTURE_YEARS; }
        else if (mode === 'past' || (minY === null && maxY === null)) { start = cur - PAST_YEARS; end = cur; }
        else { start = minY !== null ? minY : cur - PAST_YEARS; end = maxY !== null ? maxY : Math.max(cur, start) + FUTURE_YEARS; }
        if (minY !== null) start = Math.max(start, minY);
        if (maxY !== null) end = Math.min(end, maxY);
        if (end < start) end = start;
        var v = parse(input.value);
        if (v) { start = Math.min(start, v.getFullYear()); end = Math.max(end, v.getFullYear()); }
        var out = [];
        for (var y = end; y >= start; y--) out.push(y); // newest first
        return out;
    }

    function setValue(d) {
        var s = d ? ymd(d) : '';
        if (input.value === s) return;
        input.value = s;
        input.dispatchEvent(new Event('input', { bubbles: true }));
        input.dispatchEvent(new Event('change', { bubbles: true }));
    }

    function el(tag, cls, text) {
        var e = document.createElement(tag);
        if (cls) e.className = cls;
        if (text !== undefined) e.textContent = text;
        return e;
    }

    function build() {
        pop = el('div', 'mdp');
        pop.setAttribute('role', 'dialog');
        pop.setAttribute('aria-label', 'Choose date');
        pop.innerHTML =
            '<div class="mdp-head">' +
            '<button type="button" class="mdp-nav" data-step="-1" aria-label="Previous month">&#8249;</button>' +
            '<select class="mdp-month" aria-label="Month"></select>' +
            '<select class="mdp-year" aria-label="Year"></select>' +
            '<button type="button" class="mdp-nav" data-step="1" aria-label="Next month">&#8250;</button>' +
            '</div>' +
            '<div class="mdp-grid" role="grid"></div>' +
            '<div class="mdp-foot">' +
            '<button type="button" class="mdp-link" data-act="today">Today</button>' +
            '<button type="button" class="mdp-link" data-act="clear">Clear</button>' +
            '<button type="button" class="mdp-link mdp-close" data-act="close">Close</button>' +
            '</div>';

        // Month / year dropdown: move the view AND change the date (same day, clamped)
        pop.querySelector('.mdp-month').addEventListener('change', function () { pickMonthYear(viewY, +this.value); });
        pop.querySelector('.mdp-year').addEventListener('change', function () { pickMonthYear(+this.value, viewM); });

        pop.addEventListener('click', function (e) {
            var b = e.target.closest('button');
            if (!b || b.disabled) return;
            if (b.dataset.step) { navigate(+b.dataset.step); return; }
            if (b.dataset.date) { setValue(parse(b.dataset.date)); close(true); return; }
            if (b.dataset.act === 'today') {
                var t = clamp(today(), bounds());
                setValue(t); close(true);
            } else if (b.dataset.act === 'clear') { setValue(null); close(true); }
            else if (b.dataset.act === 'close') { close(true); }
        });

        pop.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') { e.preventDefault(); close(true); return; }
            var day = e.target.closest('.mdp-day');
            if (!day) return;
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                if (!day.disabled) { setValue(parse(day.dataset.date)); close(true); }
                return;
            }
            var step = { ArrowLeft: -1, ArrowRight: 1, ArrowUp: -7, ArrowDown: 7 }[e.key];
            if (!step) return;
            e.preventDefault();
            var d = parse(day.dataset.date);
            d.setDate(d.getDate() + step);
            viewY = d.getFullYear(); viewM = d.getMonth();
            render();
            var next = pop.querySelector('.mdp-day[data-date="' + ymd(d) + '"]');
            if (next) next.focus();
        });
    }

    function pickMonthYear(y, m) {
        var b = bounds();
        var cur = parse(input.value) || today();
        var d = new Date(y, m, Math.min(cur.getDate(), daysIn(y, m)));
        d = clamp(d, b);
        setValue(d);
        viewY = d.getFullYear(); viewM = d.getMonth();
        render();
    }

    function navigate(step) {
        var d = new Date(viewY, viewM + step, 1);
        var years = yearRange(bounds());
        if (d.getFullYear() > years[0] || d.getFullYear() < years[years.length - 1]) return;
        viewY = d.getFullYear(); viewM = d.getMonth();
        render();
    }

    function render() {
        var b = bounds(), years = yearRange(b), sel = parse(input.value), t = today();
        var ys = pop.querySelector('.mdp-year'), ms = pop.querySelector('.mdp-month');

        ys.innerHTML = '';
        years.forEach(function (y) { var o = el('option', '', String(y)); o.value = y; ys.appendChild(o); });
        ys.value = viewY;

        ms.innerHTML = '';
        MONTHS.forEach(function (name, i) {
            var o = el('option', '', name);
            o.value = i;
            var first = new Date(viewY, i, 1), last = new Date(viewY, i, daysIn(viewY, i));
            o.disabled = (b.min && last < b.min) || (b.max && first > b.max);
            ms.appendChild(o);
        });
        ms.value = viewM;

        pop.querySelector('[data-step="-1"]').disabled = viewY === years[years.length - 1] && viewM === 0 || (b.min && new Date(viewY, viewM, 1) <= b.min);
        pop.querySelector('[data-step="1"]').disabled = viewY === years[0] && viewM === 11 || (b.max && new Date(viewY, viewM, daysIn(viewY, viewM)) >= b.max);

        var grid = pop.querySelector('.mdp-grid');
        grid.innerHTML = '';
        DAYS.forEach(function (d, i) { var h = el('div', 'mdp-dow', d); h.setAttribute('title', DAYS_LONG[i]); h.setAttribute('aria-hidden', 'true'); grid.appendChild(h); });
        var lead = new Date(viewY, viewM, 1).getDay();
        for (var i = 0; i < lead; i++) grid.appendChild(el('div', 'mdp-blank'));
        var focusable = null, target = sel || clamp(t, b);
        for (var day = 1; day <= daysIn(viewY, viewM); day++) {
            var d = new Date(viewY, viewM, day), key = ymd(d);
            var btn = el('button', 'mdp-day', String(day));
            btn.type = 'button';
            btn.dataset.date = key;
            btn.setAttribute('aria-label', DAYS_LONG[d.getDay()] + ', ' + MONTHS[viewM] + ' ' + day + ', ' + viewY);
            btn.tabIndex = -1;
            if ((b.min && d < b.min) || (b.max && d > b.max)) btn.disabled = true;
            if (+d === +t) { btn.classList.add('is-today'); btn.setAttribute('aria-current', 'date'); }
            if (sel && +d === +sel) { btn.classList.add('is-selected'); btn.setAttribute('aria-pressed', 'true'); }
            // keyboard starts on the selected day, else the nearest allowed day to today, else the first allowed day
            if (!btn.disabled && (!focusable || +d === +target)) focusable = btn;
            grid.appendChild(btn);
        }
        if (focusable) focusable.tabIndex = 0; // one tab stop in the grid; arrows move within it

        // "Today" is only offered when today is allowed (e.g. Living From has max = yesterday)
        var tb = pop.querySelector('[data-act="today"]');
        tb.disabled = !!((b.min && t < b.min) || (b.max && t > b.max));
        tb.title = tb.disabled ? 'Today is outside the allowed dates' : '';
    }

    function position() {
        if (!pop || !input) return;
        var r = input.getBoundingClientRect(), h = pop.offsetHeight, w = pop.offsetWidth;
        var top = r.bottom + 4;
        if (top + h > window.innerHeight - 8 && r.top - h - 4 > 8) top = r.top - h - 4; // flip above
        var left = Math.min(Math.max(8, r.left), window.innerWidth - w - 8);
        pop.style.top = top + 'px';
        pop.style.left = left + 'px';
    }

    function open(target) {
        if (target.disabled || target.readOnly) return;
        if (!pop) build();
        input = target;
        var start = parse(input.value) || clamp(today(), bounds());
        viewY = start.getFullYear(); viewM = start.getMonth();
        // Inside a Bootstrap modal, attach to the modal (not body) so its focus trap leaves the dropdowns alone
        var host = input.closest('.modal') || document.body;
        if (pop.parentNode !== host) host.appendChild(pop);
        render();
        pop.classList.add('is-open');
        input.setAttribute('aria-expanded', 'true');
        position();
    }

    function close(refocus) {
        if (!pop || !pop.classList.contains('is-open')) return;
        pop.classList.remove('is-open');
        if (input) {
            input.setAttribute('aria-expanded', 'false');
            if (refocus) input.focus({ preventScroll: true });
        }
    }

    function isDate(t) { return t && t.tagName === 'INPUT' && t.type === 'date' && !t.hasAttribute('data-native-date'); }

    // Click / tap on a date field opens the popup instead of the browser's own picker
    document.addEventListener('click', function (e) {
        if (isDate(e.target)) {
            e.preventDefault();
            if (pop && pop.classList.contains('is-open') && input === e.target) return;
            open(e.target);
            return;
        }
        if (pop && pop.classList.contains('is-open') && !pop.contains(e.target)) close(false);
    }, true);

    document.addEventListener('keydown', function (e) {
        if (!isDate(e.target)) return;
        // Alt+Down / F4 / Space open it from the keyboard; typing digits still edits the date directly
        if ((e.altKey && e.key === 'ArrowDown') || e.key === 'F4' || e.key === ' ') {
            e.preventDefault();
            open(e.target);
            var focus = pop.querySelector('.mdp-day[tabindex="0"]');
            if (focus) focus.focus();
        } else if (e.key === 'Escape') {
            close(false);
        } else if (e.key === 'Tab') {
            close(false);
        }
    }, true);

    // Typing a date keeps an open popup in step
    document.addEventListener('input', function (e) {
        if (pop && pop.classList.contains('is-open') && e.target === input && !pop.contains(e.target)) {
            var d = parse(input.value);
            if (d) { viewY = d.getFullYear(); viewM = d.getMonth(); render(); }
        }
    }, true);

    window.addEventListener('resize', position);
    window.addEventListener('scroll', position, true);
    // A Bootstrap modal closing takes its date fields with it
    if (window.jQuery) window.jQuery(document).on('hide.bs.modal', function () { close(false); });
})();
