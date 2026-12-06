/*
 * add/update by tanmay das 27-10-26: shared fixes for the Canada Post address search boxes.
 *
 * Every address search in the app is its own small class (property form, profile, sponsors, tenant references),
 * and they all had the same three problems. AddressSearch.enhance(finder) patches a constructed instance:
 *
 *  1. "N Addresses" rows (Next: Find) are a street or building group, not an address. They were parsed as one
 *     (city "Saskatoon SK S7M 4B7 - 2 Addresses", no postal code). Now the group's real data is filled straight
 *     away, and the addresses inside it are listed (Canada Post LastId via api/address/find?last_id=) under a
 *     heading; a one-address group is filled directly.
 *  2. Pressing a suggestion blurred the box and its 200ms hide timer could close the group list right after it
 *     opened - the suggestion list now keeps the focus in the box.
 *  3. A retrieved address was split from the API's `street` field, which is doubled ("455 Abbott St 558-455
 *     Abbott St"), and a /^\d+[A-Za-z]?\s/ test lost unit numbers like "558-455". House/street now come from
 *     `line1`, falling back to building_number/street_name.
 *
 * It also switches off the browser's own suggestions (Edge/Chrome ignore autocomplete="off" on address-like
 * fields): an unrecognised autocomplete token, and a random name on the visible box with a hidden copy under the
 * real name so the server is unaffected.
 */
(function () {
    'use strict';

    var PROVINCES = {
        AB: 'Alberta', BC: 'British Columbia', MB: 'Manitoba', NB: 'New Brunswick', NL: 'Newfoundland and Labrador',
        NS: 'Nova Scotia', NT: 'Northwest Territories', NU: 'Nunavut', ON: 'Ontario', PE: 'Prince Edward Island',
        QC: 'Quebec', SK: 'Saskatchewan', YT: 'Yukon'
    };

    function isAddress(s) {
        return !!s && (s.Next === 'Retrieve' || (!!s.Id && s.Id.indexOf('|A|') !== -1));
    }

    // "558-455 Abbott St" -> { houseNo: "558-455", street: "Abbott St" }; no number -> all street
    function splitLine(line) {
        line = String(line || '').trim().replace(/\s+/g, ' ');
        var m = line.match(/^(\S*\d\S*)\s+(.+)$/);
        return m ? { houseNo: m[1], street: m[2] } : { houseNo: '', street: line };
    }

    function formatPostal(pc) {
        pc = String(pc || '').toUpperCase().replace(/[^A-Z0-9]/g, '');
        return pc.length === 6 ? pc.slice(0, 3) + ' ' + pc.slice(3) : pc;
    }

    // House no / street from an api/address/retrieve result
    function houseStreetFromRetrieve(a) {
        if (!a) return null;
        if (a.line1 || a.Line1) return splitLine(a.line1 || a.Line1);
        if (a.building_number || a.street_name) return { houseNo: a.building_number || '', street: a.street_name || '' };
        return null;
    }

    // What a group row really tells us. Building group: full postal code, text starts with the house number.
    // Street group: only the 3-character area, and its leading number is part of the street name ("36 St NE").
    function parseGroup(s) {
        var desc = String(s.Description || '').replace(/\s*-\s*\d+\s+Addresses?\s*$/i, '').trim();
        var m = desc.match(/^(.*?)\s+([A-Z]{2})(?:\s+([A-Z]\d[A-Z])(?:\s?(\d[A-Z]\d))?)?$/);
        if (!m) return null;
        var text = String(s.Text || '').trim().replace(/\s+/g, ' ');
        var out = { houseNo: '', street: text, city: m[1], province: PROVINCES[m[2]] || m[2], postalCode: '', country: 'Canada' };
        if (m[4]) {
            var hs = splitLine(text);
            out.houseNo = hs.houseNo;
            out.street = hs.street;
            out.postalCode = m[3] + ' ' + m[4];
        }
        return out;
    }

    function setFields(fieldIds, values) {
        Object.keys(fieldIds || {}).forEach(function (key) {
            if (!(key in values)) return;
            var el = document.getElementById(fieldIds[key]);
            if (el) el.value = values[key];
        });
    }

    function disableBrowserSuggestions(input) {
        if (!input || input.dataset.addrSearchHidden) return;
        input.setAttribute('autocomplete', 'address-search-no-autofill');
        input.setAttribute('spellcheck', 'false');
        input.setAttribute('data-lpignore', 'true');
        input.setAttribute('data-1p-ignore', '');
        input.setAttribute('data-form-type', 'other');
        if (!input.name) return; // a box that isn't posted needs no hidden copy (no name -> no browser history either)

        var hidden = document.createElement('input');
        hidden.type = 'hidden';
        hidden.name = input.name;
        hidden.value = input.value;
        input.insertAdjacentElement('afterend', hidden);
        input.dataset.addrSearchHidden = input.name;
        input.name = 'address_search_' + Math.random().toString(36).slice(2, 10);

        var sync = function () { hidden.value = input.value; };
        input.addEventListener('input', sync);
        input.addEventListener('change', sync);
        // Values set in code (a picked suggestion) fire no event, and form.submit() fires no submit event either,
        // so mirror every write to this one element's value property into the hidden copy.
        var proto = Object.getOwnPropertyDescriptor(HTMLInputElement.prototype, 'value');
        Object.defineProperty(input, 'value', {
            configurable: true,
            get: function () { return proto.get.call(this); },
            set: function (v) { proto.set.call(this, v); hidden.value = proto.get.call(this); }
        });
        // window + capture: ahead of every other submit handler; also covers values set in code
        window.addEventListener('submit', function (e) { if (e.target === input.form) sync(); }, true);
        return hidden;
    }

    /**
     * finder:  an address-search instance with input, suggestionsDiv, selectSuggestion, renderSuggestions,
     *          fetchSuggestions and (optionally) fillFormFields / showLoading / hideSuggestions.
     * options: fields  - { houseNo, street, city, province, postalCode, country } element ids (default finder.fields)
     *          baseUrl - app root (default finder.baseUrl)
     *          suggestionsEl - the list element if it isn't finder.suggestionsDiv
     */
    function enhance(finder, options) {
        options = options || {};
        if (!finder || !finder.input) return finder;
        var list = options.suggestionsEl || finder.suggestionsDiv || finder.suggestionsContainer;
        var fields = options.fields || finder.fields || {};
        var baseUrl = options.baseUrl || finder.baseUrl || '';
        finder.groupLabel = '';

        var hidden = disableBrowserSuggestions(finder.input);
        if (list) list.addEventListener('mousedown', function (e) { e.preventDefault(); });

        var origFetch = finder.fetchSuggestions.bind(finder);
        finder.fetchSuggestions = function () { finder.groupLabel = ''; return origFetch.apply(null, arguments); };

        var origRender = finder.renderSuggestions.bind(finder);
        finder.renderSuggestions = function () {
            var r = origRender.apply(null, arguments);
            if (finder.groupLabel && list && finder.suggestions && finder.suggestions.length) {
                var head = document.createElement('div');
                head.className = 'suggestion-group-head';
                head.textContent = 'Select your exact address at ' + finder.groupLabel + ' (' + finder.suggestions.length + ')';
                list.prepend(head);
            }
            return r;
        };

        if (typeof finder.fillFormFields === 'function') {
            var origFill = finder.fillFormFields.bind(finder);
            finder.fillFormFields = function (address) {
                var r = origFill.apply(null, arguments);
                var hs = houseStreetFromRetrieve(address);
                if (hs) setFields({ houseNo: fields.houseNo, street: fields.street }, hs);
                return r;
            };
        }

        var origSelect = finder.selectSuggestion.bind(finder);
        finder.selectSuggestion = async function (s) {
            if (!s) return;
            if (isAddress(s)) {
                finder.groupLabel = '';
                return origSelect(s);
            }

            // A group: fill what it says, then list the addresses inside it
            finder.input.value = s.Text || '';
            if (finder.hideSuggestions) finder.hideSuggestions();
            var g = parseGroup(s);
            if (g) setFields(fields, g);
            // keep the hidden copy in sync directly - an input event would start the finder's own search
            if (hidden) hidden.value = finder.input.value;
            finder.groupLabel = s.Text || '';

            if (finder.showLoading) finder.showLoading();
            try {
                var res = await fetch(baseUrl + '/api/address/find?search=' + encodeURIComponent(s.Text || '')
                    + '&last_id=' + encodeURIComponent(s.Id || '') + '&max=50');
                var data = await res.json();
                var items = (data && data.success && Array.isArray(data.data)) ? data.data : [];
                var addresses = items.filter(isAddress);
                if (addresses.length === 1 && items.length === 1) {
                    return finder.selectSuggestion(addresses[0]);
                }
                if (items.length) {
                    finder.suggestions = items;
                    finder.selectedIndex = -1;
                    finder.renderSuggestions();
                    finder.input.focus();
                } else if (finder.hideSuggestions) {
                    finder.hideSuggestions();
                }
            } catch (err) {
                console.error('Error opening address group:', err);
                if (finder.hideSuggestions) finder.hideSuggestions();
            }
        };

        return finder;
    }

    window.AddressSearch = {
        enhance: enhance,
        parseGroup: parseGroup,
        splitLine: splitLine,
        houseStreetFromRetrieve: houseStreetFromRetrieve,
        formatPostal: formatPostal,
        disableBrowserSuggestions: disableBrowserSuggestions
    };
})();
