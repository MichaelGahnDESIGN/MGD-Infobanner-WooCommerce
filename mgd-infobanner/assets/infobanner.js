/* Info Banner: Stelle suchen + Schliessen merken */
(function () {
    'use strict';

    // Merker im Browser, kein Cookie
    function stored(key) {
        try { return window.localStorage.getItem('mgdib-' + key) === '1'; } catch (e) { return false; }
    }
    function remember(key) {
        try { window.localStorage.setItem('mgdib-' + key, '1'); } catch (e) { /* privat Modus */ }
    }

    function closed(banner) {
        var key = banner.getAttribute('data-mgdib-key');
        return banner.mgdibClosed === true || (key !== null && stored(key));
    }

    /* Zeitraum von/bis, auch wenn die Seite aus dem Cache kommt */
    function timed() {
        var now = Date.now() / 1000;
        var next = 0;
        var changed = false;
        Array.prototype.forEach.call(document.querySelectorAll('.mgdib[data-mgdib-from], .mgdib[data-mgdib-until]'), function (banner) {
            var from = Number(banner.getAttribute('data-mgdib-from')) || 0;
            var until = Number(banner.getAttribute('data-mgdib-until')) || 0;
            var hide = now < from || (until > 0 && now >= until) || closed(banner);
            if (banner.hidden !== hide) {
                banner.hidden = hide;
                changed = true;
            }
            [from, until].forEach(function (t) {
                if (t > now && (!next || t < next)) { next = t; }
            });
        });
        // beim nächsten Zeitpunkt nochmal schauen (Timer kann max ~24 Tage)
        if (next) { window.setTimeout(timed, Math.min((next - now) * 1000 + 300, 2000000000)); }
        if (changed && watching) { lift(true); }
    }

    var watching = false;

    var FOOTERS = ['#main-footer', '.et-l--footer', 'footer.site-footer', '#colophon', 'footer[role="contentinfo"]', 'body > footer', '.wp-site-blocks > footer', 'footer'];
    var HEADERS = ['#main-header', '.et-l--header', 'header.site-header', '#masthead', 'header[role="banner"]', '.wp-site-blocks > header', 'body > header', 'header'];

    function first(list) {
        for (var i = 0; i < list.length; i++) {
            try {
                var el = document.querySelector(list[i]);
                if (el) { return el; }
            } catch (e) { /* kaputter Selektor */ }
        }
        return null;
    }

    /* Banner aus dem Parkplatz an die richtige Stelle schieben */
    function place(slot) {
        var pos = slot.getAttribute('data-mgdib-slot');
        var own = slot.getAttribute('data-mgdib-selector');
        var target = null;
        if (pos === 'above_footer') {
            target = first(own ? [own].concat(FOOTERS) : FOOTERS);
            if (target) { target.parentNode.insertBefore(slot, target); }
        } else if (pos === 'below_header') {
            target = first(own ? [own].concat(HEADERS) : HEADERS);
            if (target) {
                // Divi & Co: fester Header liegt sonst drüber
                target.parentNode.insertBefore(slot, target.nextSibling);
            } else {
                document.body.insertBefore(slot, document.body.firstChild);
            }
        } else if (pos === 'top') {
            document.body.insertBefore(slot, document.body.firstChild);
        }
        slot.hidden = false;
    }

    /* schwebende Sachen aus dem Weg: Glocke & Co unten, fester Header (Divi) oben */
    var raised = [];   // unten hochgeschoben
    var heads = [];    // oben runtergeschoben
    var bodyPad = null;

    function fixedParent(el) {
        while (el && el !== document.body && el !== document.documentElement) {
            if (window.getComputedStyle(el).position === 'fixed') { return el; }
            el = el.parentElement;
        }
        return null;
    }

    // alle fremden festen Elemente in einem Bereich vom Fenster
    function fixedIn(top, bottom) {
        var found = [];
        var width = document.documentElement.clientWidth;
        for (var y = Math.max(1, top + 2); y < Math.min(bottom, window.innerHeight); y += 18) {
            for (var x = 4; x < width; x += 22) {
                var stack = document.elementsFromPoint(x, y);
                for (var i = 0; i < stack.length; i++) {
                    var el = fixedParent(stack[i]);
                    if (el && found.indexOf(el) < 0 && el.id !== 'wpadminbar' && !el.closest('.mgdib-dock') && !el.querySelector('.mgdib')) {
                        found.push(el);
                    }
                }
            }
        }
        return found;
    }

    // verschieben ohne Animation, eigenes translate vom Element bleibt erhalten
    function shift(item, px) {
        var el = item.el;
        var transition = el.style.transition;
        el.style.transition = 'none';
        if (!px) {
            el.style.translate = item.inline;
        } else {
            var parts = item.base === 'none' ? ['0px'] : item.base.split(' ');
            el.style.translate = parts[0] + ' calc(' + (parts[1] || '0px') + ' + ' + px + 'px)';
        }
        void el.offsetHeight;
        el.style.transition = transition;
    }

    function item(el) {
        return { el: el, inline: el.style.translate, base: window.getComputedStyle(el).translate || 'none' };
    }

    function known(list, el) {
        return list.some(function (i) { return i.el === el; });
    }

    function liftBottom(fresh) {
        var dock = document.querySelector('.mgdib-dock');
        if (!dock) { return; }
        dock.hidden = !dock.querySelector('.mgdib:not([hidden])');
        if (bodyPad === null) { bodyPad = document.body.style.paddingBottom; }
        if (fresh || dock.hidden) {
            raised.forEach(function (i) { shift(i, 0); });
            raised = [];
        }
        if (dock.hidden) { document.body.style.paddingBottom = bodyPad; return; }
        var box = dock.getBoundingClientRect();
        document.body.style.paddingBottom = Math.ceil(box.height) + 'px';
        fixedIn(box.top, box.bottom).forEach(function (el) {
            var r = el.getBoundingClientRect();
            // grosse Fenster (Cookie, Popup) in Ruhe lassen
            if (known(raised, el) || !r.height || r.height > 200 || r.bottom <= box.top) { return; }
            var i = item(el);
            shift(i, -Math.ceil(r.bottom - box.top + 8));
            raised.push(i);
        });
    }

    function topEdge() {
        var edge = null;
        Array.prototype.forEach.call(document.querySelectorAll('.mgdib[data-mgdib-pos="top"]:not([hidden])'), function (b) {
            var bottom = b.getBoundingClientRect().bottom;
            edge = edge === null ? bottom : Math.max(edge, bottom);
        });
        return edge;
    }

    function moveHeads() {
        var edge = topEdge();
        heads.forEach(function (i) {
            // absolute Köpfe scrollen mit, da zählt die Stelle auf der Seite
            var scroll = i.onPage ? window.pageYOffset : 0;
            shift(i, edge === null ? 0 : Math.max(0, Math.round(edge + scroll - i.top)));
        });
    }

    function topHead(r, limit, top) {
        return r.height > 0 && r.height <= 250 && r.width >= document.documentElement.clientWidth / 2 && top < limit;
    }

    // Divi Handy/Tablet: Kopf ist nicht fixed sondern absolute
    function absoluteHeads(limit) {
        Array.prototype.forEach.call(document.querySelectorAll(HEADERS.join(',')), function (el) {
            if (window.getComputedStyle(el).position !== 'absolute' || el.querySelector('.mgdib')) { return; }
            if (heads.some(function (i) { return i.el.contains(el) || el.contains(i.el); })) { return; }
            var r = el.getBoundingClientRect();
            var top = r.top + window.pageYOffset;
            if (top < -1 || !topHead(r, limit, top)) { return; }
            var i = item(el);
            i.top = top;
            i.onPage = true;
            heads.push(i);
        });
    }

    function liftTop(fresh) {
        if (fresh) {
            heads.forEach(function (i) { shift(i, 0); });
            heads = [];
        }
        var edge = topEdge();
        if (edge !== null) {
            // Unterkante vom Banner, wenn ganz oben gescrollt
            var limit = edge + window.pageYOffset;
            fixedIn(0, limit).forEach(function (el) {
                var r = el.getBoundingClientRect();
                // nur Kopfleisten, keine Knöpfe oder Popups
                if (known(heads, el) || !topHead(r, limit, r.top)) { return; }
                var i = item(el);
                i.top = r.top;
                heads.push(i);
            });
            absoluteHeads(limit);
        }
        moveHeads();
    }

    function lift(fresh) {
        if (!document.elementsFromPoint) { return; }
        liftBottom(fresh);
        liftTop(fresh);
    }

    function watch() {
        if (!document.querySelector('.mgdib-dock, .mgdib[data-mgdib-pos="top"]')) { return; }
        var timer = null;
        function soon(fresh) {
            window.clearTimeout(timer);
            timer = window.setTimeout(function () { lift(fresh); }, 150);
        }
        watching = true;
        lift(false);
        window.addEventListener('load', function () { soon(false); });
        window.addEventListener('resize', function () { soon(true); });
        window.addEventListener('scroll', function () { window.requestAnimationFrame(moveHeads); }, { passive: true });
        // Glocke kommt manchmal spät
        [800, 2500, 5000].forEach(function (ms) { window.setTimeout(function () { lift(false); }, ms); });
        if (window.MutationObserver) {
            new window.MutationObserver(function () { soon(false); }).observe(document.body, { childList: true });
        }
        document.addEventListener('click', function (e) {
            if (e.target.closest && e.target.closest('.mgdib__close')) { lift(true); }
        });
    }

    function init() {
        var banners = document.querySelectorAll('.mgdib--closable[data-mgdib-key]');
        Array.prototype.forEach.call(banners, function (banner) {
            var key = banner.getAttribute('data-mgdib-key');
            if (stored(key)) { banner.hidden = true; return; }
            var btn = banner.querySelector('.mgdib__close');
            if (btn) {
                btn.addEventListener('click', function () {
                    banner.mgdibClosed = true;
                    banner.hidden = true;
                    remember(key);
                });
            }
        });
        Array.prototype.forEach.call(document.querySelectorAll('.mgdib-slot[data-mgdib-slot]'), place);
        timed();
        watch();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
}());
