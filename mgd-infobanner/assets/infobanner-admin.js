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

    document.addEventListener('input', function (e) {
        var card = e.target.closest && e.target.closest('.mgdib-card');
        if (card && e.target.hasAttribute('data-mgdib-field')) { update(card); }
    });
    // Farbwähler feuert nur change
    document.addEventListener('change', function (e) {
        var card = e.target.closest && e.target.closest('.mgdib-card');
        if (card && e.target.hasAttribute('data-mgdib-field')) { update(card); }
    });
}());
