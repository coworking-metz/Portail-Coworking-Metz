/* Thème Coworking : filtrage instantané de la page « La boutique » (catégories + recherche). JS natif, amélioration progressive :
   sans JS tous les produits restent affichés et la recherche passe par la recherche WooCommerce. */
(function () {
    'use strict';
    var root = document.querySelector('[data-cw-vitrine]');
    if (!root) { return; }
    var buttons = [].slice.call(root.querySelectorAll('button[data-f]'));
    var cards = [].slice.call(root.querySelectorAll('li[data-cat]'));
    var input = document.getElementById('cw-shop-q');
    var form = input ? input.form : null;
    var count = document.getElementById('cw-shop-count');
    var empty = document.getElementById('cw-shop-empty');
    var current = 'all';

    function label() {
        for (var i = 0; i < buttons.length; i++) {
            if (buttons[i].getAttribute('data-f') === current) {
                return buttons[i].firstChild ? buttons[i].firstChild.textContent.trim() : '';
            }
        }
        return '';
    }

    function apply() {
        var term = input ? input.value.trim().toLowerCase() : '';
        var n = 0;
        cards.forEach(function (c) {
            var info = c.hasAttribute('data-info');
            var ok = current === 'all' || c.getAttribute('data-cat') === current;
            if (ok && term) {
                ok = !info && (c.getAttribute('data-name') || c.textContent.toLowerCase()).indexOf(term) > -1;
            }
            c.hidden = !ok;
            if (ok && !info) { n++; }
        });
        if (count) {
            var txt = n + (n > 1 ? ' produits' : ' produit');
            if (current !== 'all') { txt += ' · ' + label(); }
            count.textContent = txt;
        }
        if (empty) { empty.hidden = n > 0; }
    }

    function setFilter(f) {
        current = f;
        buttons.forEach(function (b) { b.setAttribute('aria-pressed', b.getAttribute('data-f') === f ? 'true' : 'false'); });
        apply();
    }

    buttons.forEach(function (b) {
        b.addEventListener('click', function () { setFilter(b.getAttribute('data-f')); });
    });
    var reset = root.querySelector('[data-f-reset]');
    if (reset) {
        reset.addEventListener('click', function () {
            if (input) { input.value = ''; }
            setFilter('all');
            if (input) { input.focus(); }
        });
    }
    if (input) { input.addEventListener('input', apply); }
    if (form) { form.addEventListener('submit', function (e) { e.preventDefault(); }); }
    root.classList.add('is-ready');
    apply();
})();
