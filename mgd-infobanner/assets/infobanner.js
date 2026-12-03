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

    function init() {
        var banners = document.querySelectorAll('.mgdib--closable[data-mgdib-key]');
        Array.prototype.forEach.call(banners, function (banner) {
            var key = banner.getAttribute('data-mgdib-key');
            if (stored(key)) { banner.hidden = true; return; }
            var btn = banner.querySelector('.mgdib__close');
            if (btn) {
                btn.addEventListener('click', function () {
                    banner.hidden = true;
                    remember(key);
                });
            }
        });
        Array.prototype.forEach.call(document.querySelectorAll('.mgdib-slot[data-mgdib-slot]'), place);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
}());
