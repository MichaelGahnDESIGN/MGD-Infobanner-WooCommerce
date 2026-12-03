/* Live Vorschau im Backend */
(function () {
    'use strict';
    var GRAD = { middle: '90deg,{a} 0%,{b} 50%,{a} 100%', horizontal: '90deg,{a},{b}', diagonal: '135deg,{a},{b}', vertical: '180deg,{a},{b}' };
    var HEX = /^#[0-9a-f]{6}$/i;

    function update(card) {
        var banner = card.querySelector('[data-mgdib-preview] .mgdib');
        if (!banner) { return; }
        function val(key) {
            var el = card.querySelector('[data-mgdib-field="' + key + '"]');
            return el ? el.value : '';
        }
        function color(key, prop) {
            if (HEX.test(val(key))) { banner.style.setProperty(prop, val(key)); }
        }
        color('color1', '--mgdib-bg');
        color('text_color', '--mgdib-fg');
        color('button_bg', '--mgdib-btn-bg');
        color('button_color', '--mgdib-btn-fg');
        var g = GRAD[val('gradient')];
        var a = val('color1'), b = val('color2');
        banner.style.setProperty('--mgdib-img', g && HEX.test(a) && HEX.test(b) ? 'linear-gradient(' + g.split('{a}').join(a).split('{b}').join(b) + ')' : 'none');
        banner.className = 'mgdib mgdib--' + (val('layout') || 'center');
        var p = banner.querySelector('.mgdib__text');
        p.textContent = '';
        if (val('prefix')) {
            var s = document.createElement('strong');
            s.className = 'mgdib__prefix';
            s.textContent = val('prefix');
            p.appendChild(s);
            p.appendChild(document.createTextNode(' '));
        }
        p.appendChild(document.createTextNode(val('text')));
        var btn = banner.querySelector('.mgdib__btn');
        if (!btn && val('button_label')) {
            btn = document.createElement('a');
            btn.className = 'mgdib__btn';
            banner.querySelector('.mgdib__in').appendChild(btn);
        }
        if (btn) {
            btn.textContent = val('button_label');
            btn.style.display = val('button_label') ? '' : 'none';
        }
    }

    /* Farbvorlage sofort in die Felder */
    var applying = false;
    var KEYS = ['gradient', 'color1', 'color2', 'text_color', 'button_bg', 'button_color'];

    function field(card, key) { return card.querySelector('[data-mgdib-field="' + key + '"]'); }

    function fill(card, set) {
        applying = true;
        KEYS.forEach(function (key) {
            var el = field(card, key);
            if (!el || set[key] === undefined) { return; }
            el.value = set[key];
            // damit der MGD Farbwähler seinen Knopf mit umfärbt
            el.dispatchEvent(new Event('input', { bubbles: true }));
        });
        applying = false;
        update(card);
    }

    function chosen(select) {
        var opt = select.options[select.selectedIndex];
        try { return JSON.parse(opt.getAttribute('data-set') || 'null'); } catch (e) { return null; }
    }

    function preset(card, select) {
        var set = chosen(select);
        if (set) {
            if (!card.mgdibOwn) {
                card.mgdibOwn = {};
                KEYS.forEach(function (key) { var el = field(card, key); if (el) { card.mgdibOwn[key] = el.value; } });
            }
            fill(card, set);
        } else if (card.mgdibOwn) {
            // zurück zu den eigenen Farben
            fill(card, card.mgdibOwn);
            card.mgdibOwn = null;
        }
    }

    // selber was geändert > Vorlage abwählen, sonst überschreibt sie beim Speichern
    function drift(card) {
        var select = card.querySelector('[data-mgdib-preset]');
        var set = select && chosen(select);
        if (!set) { return; }
        var other = KEYS.some(function (key) {
            var el = field(card, key);
            return el && String(el.value).toLowerCase() !== String(set[key]).toLowerCase();
        });
        if (other) {
            select.value = '';
            card.mgdibOwn = null;
        }
    }

    function changed(e) {
        var card = e.target.closest && e.target.closest('.mgdib-card');
        if (!card || applying) { return; }
        if (e.target.hasAttribute('data-mgdib-preset')) { preset(card, e.target); return; }
        if (e.target.hasAttribute('data-mgdib-field')) {
            if (KEYS.indexOf(e.target.getAttribute('data-mgdib-field')) !== -1) { drift(card); }
            update(card);
        }
    }

    document.addEventListener('input', changed);
    // Farbwähler feuert nur change
    document.addEventListener('change', changed);

    /* Übersicht: Suche, Filter, Auswahl, Bearbeiten, Nachfragen beim Löschen */
    function all(root, sel) { return Array.prototype.slice.call(root.querySelectorAll(sel)); }

    function overview(form) {
        var box = form.querySelector('.mgdib-overview');
        var open = form.querySelector('[data-mgdib-open]');
        if (!box || !open) { return; }
        var rows = all(box, '[data-mgdib-row]');
        var editors = all(form, '.mgdib-editor');
        var head = box.querySelector('[data-mgdib-all]');

        function picked() { return all(box, '[data-mgdib-pick]:checked'); }

        function counts() {
            var n = picked().length;
            var shown = rows.filter(function (r) { return !r.hidden; });
            var on = shown.filter(function (r) { return r.querySelector('[data-mgdib-pick]').checked; }).length;
            all(box, '[data-mgdib-bulk]').forEach(function (b) { b.disabled = n === 0; });
            var c = box.querySelector('[data-mgdib-count]');
            if (c) { c.textContent = n === 0 ? 'Nichts ausgewählt' : n + ' ausgewählt'; }
            if (head) {
                head.checked = shown.length > 0 && on === shown.length;
                head.indeterminate = on > 0 && on < shown.length;
            }
        }

        function filter() {
            var q = box.querySelector('[data-mgdib-search]');
            var state = box.querySelector('[data-mgdib-filter="state"]');
            var pos = box.querySelector('[data-mgdib-filter="pos"]');
            if (!q) { return; }
            var words = q.value.toLowerCase().split(/\s+/).filter(Boolean);
            var seen = 0;
            rows.forEach(function (r) {
                var text = r.getAttribute('data-search');
                var hit = words.every(function (w) { return text.indexOf(w) !== -1; })
                    && (!state.value || r.getAttribute('data-state') === state.value)
                    && (!pos.value || r.getAttribute('data-pos') === pos.value);
                r.hidden = !hit;
                // versteckte nie mit löschen
                if (!hit) { r.querySelector('[data-mgdib-pick]').checked = false; }
                if (hit) { seen++; }
            });
            box.querySelector('[data-mgdib-none]').hidden = seen > 0;
            counts();
        }

        function show(id, focus) {
            var found = null;
            editors.forEach(function (e) {
                var mine = e.getAttribute('data-mgdib-id') === id;
                e.classList.toggle('mgdib-editor--on', mine);
                if (mine) { e.open = true; found = e; }
            });
            form.classList.toggle('mgdib-editing', !!found);
            open.value = found ? id : '';
            if (found && focus) {
                found.querySelector('summary').focus();
                found.scrollIntoView({ block: 'start' });
            }
        }

        form.classList.add('mgdib-js');
        form.addEventListener('click', function (e) {
            var t = e.target.closest && e.target.closest('[data-mgdib-edit],[data-mgdib-back],[data-mgdib-confirm],summary');
            if (!t) { return; }
            if (t.hasAttribute('data-mgdib-edit')) { show(t.getAttribute('data-mgdib-edit'), true); return; }
            if (t.hasAttribute('data-mgdib-back')) {
                var id = open.value;
                show('', false);
                var back = box.querySelector('[data-mgdib-edit="' + id + '"]');
                if (back) { back.focus(); }
                return;
            }
            if (t.tagName === 'SUMMARY') {
                // im Bearbeiten Modus bleibt die Karte offen
                if (t.parentElement.classList.contains('mgdib-editor')) { e.preventDefault(); }
                return;
            }
            var name = t.getAttribute('data-mgdib-confirm');
            var what = name === 'bulk' ? picked().length + ' ausgewählte Banner' : 'Das Banner „' + name + '“';
            if (!window.confirm(what + ' wirklich löschen? Das lässt sich nicht rückgängig machen.')) { e.preventDefault(); }
        });
        box.addEventListener('input', function (e) {
            if (e.target.hasAttribute('data-mgdib-search')) { filter(); }
        });
        box.addEventListener('change', function (e) {
            if (e.target.hasAttribute('data-mgdib-filter')) { filter(); }
            if (e.target === head) {
                rows.forEach(function (r) { if (!r.hidden) { r.querySelector('[data-mgdib-pick]').checked = head.checked; } });
            }
            counts();
        });
        // Enter in der Suche speichert nicht
        box.addEventListener('keydown', function (e) {
            if (e.key === 'Enter' && e.target.hasAttribute('data-mgdib-search')) { e.preventDefault(); }
        });
        // "Alle Seiten" und einzelne Typen schliessen sich aus
        form.addEventListener('change', function (e) {
            var set = e.target.type === 'checkbox' && e.target.closest('[data-mgdib-show]');
            if (!set || !e.target.checked) { return; }
            all(set, 'input[type=checkbox]').forEach(function (c) {
                if (c !== e.target && (e.target.value === 'all' || c.value === 'all')) { c.checked = false; }
            });
        });
        show(open.value, false);
        // Browser merkt sich sonst Häkchen und Suche
        filter();
        counts();
    }

    all(document, '.mgdib-form').forEach(overview);

    /* Vorschau unter feste Backend Leisten schieben (WP Adminbar, JTL Topbar) */
    function barHeight() {
        var y = 0;
        for (var i = 0; i < 3; i++) {
            var found = 0;
            var list = document.elementsFromPoint(window.innerWidth / 2, y + 1);
            for (var j = 0; j < list.length && !found; j++) {
                if (list[j].closest('.mgdib-form')) { continue; }
                for (var el = list[j]; el && el !== document.body; el = el.parentElement) {
                    var pos = getComputedStyle(el).position;
                    if (pos !== 'fixed' && pos !== 'sticky') { continue; }
                    var r = el.getBoundingClientRect();
                    if (r.top <= y + 1 && r.bottom > y + 1 && r.height < window.innerHeight / 3 && !el.querySelector('.mgdib-form')) { found = r.bottom; break; }
                }
            }
            if (!found) { break; }
            y = found;
        }
        return Math.round(y);
    }

    var form = document.querySelector('.mgdib-form');
    if (form && document.elementsFromPoint) {
        var waiting = false;
        var place = function () {
            if (waiting) { return; }
            waiting = true;
            window.requestAnimationFrame(function () {
                waiting = false;
                form.style.setProperty('--mgdib-top', barHeight() + 'px');
            });
        };
        window.addEventListener('scroll', place, { passive: true, capture: true });
        window.addEventListener('resize', place);
        // JTL: Tab wird erst später sichtbar
        document.addEventListener('click', place);
        place();
    }

    /* Handy: Shift+Tab, Feld nicht hinter der klebenden Vorschau */
    var tabbed = false;
    document.addEventListener('keydown', function (e) { tabbed = e.key === 'Tab'; }, true);
    document.addEventListener('pointerdown', function () { tabbed = false; }, true);
    document.addEventListener('focusin', function (e) {
        var t = e.target;
        var card = tabbed && t.closest && t.closest('.mgdib-editor');
        var stick = card && card.querySelector('.mgdib-stick');
        // nur Felder die im Formular nach der Vorschau kommen
        if (!stick || !(stick.compareDocumentPosition(t) & 4) || stick.contains(t) || getComputedStyle(stick).position !== 'sticky') { return; }
        window.requestAnimationFrame(function () {
            var hidden = stick.getBoundingClientRect().bottom + 8 - t.getBoundingClientRect().top;
            if (hidden > 0) { window.scrollBy({ top: -hidden, behavior: 'instant' }); }
        });
    });
}());
