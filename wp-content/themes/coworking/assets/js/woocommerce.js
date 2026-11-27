/* Thème Coworking : boutons − / + sur les champs quantité WooCommerce. JS natif, amélioration progressive. */
(function () {
    'use strict';
    var doc = document;

    function enhance(root) {
        var boxes = (root || doc).querySelectorAll('.quantity:not(.hidden):not(.cw-qty)');
        Array.prototype.forEach.call(boxes, function (box) {
            var input = box.querySelector('input.qty[type="number"]');
            if (!input) { return; }
            box.classList.add('cw-qty');
            var mk = function (dir, label, sign) {
                var b = doc.createElement('button');
                b.type = 'button';
                b.className = 'cw-qty__btn';
                b.setAttribute('data-dir', dir);
                b.setAttribute('aria-label', label);
                b.textContent = sign;
                return b;
            };
            box.insertBefore(mk('-1', 'Diminuer la quantité', '−'), input);
            box.appendChild(mk('1', 'Augmenter la quantité', '+'));
        });
    }

    doc.addEventListener('click', function (e) {
        var btn = e.target.closest ? e.target.closest('.cw-qty__btn') : null;
        if (!btn) { return; }
        var input = btn.parentNode.querySelector('input.qty');
        if (!input || input.disabled || input.readOnly) { return; }
        var step = parseFloat(input.getAttribute('step')) || 1;
        var min = input.getAttribute('min') !== null && input.getAttribute('min') !== '' ? parseFloat(input.getAttribute('min')) : 0;
        var max = input.getAttribute('max') !== null && input.getAttribute('max') !== '' ? parseFloat(input.getAttribute('max')) : Infinity;
        var val = parseFloat(input.value);
        if (isNaN(val)) { val = min; }
        val += step * parseInt(btn.getAttribute('data-dir'), 10);
        val = Math.min(max, Math.max(min, val));
        if (String(val) !== input.value) {
            input.value = val;
            input.dispatchEvent(new Event('input', { bubbles: true }));
            input.dispatchEvent(new Event('change', { bubbles: true }));
        }
    });

    function init() { enhance(doc); }
    if (doc.readyState === 'loading') { doc.addEventListener('DOMContentLoaded', init); } else { init(); }

    // Le panier / la commande remplacent le HTML en AJAX : on réapplique après chaque rafraîchissement
    if (window.jQuery) {
        window.jQuery(doc.body).on('updated_cart_totals updated_checkout updated_wc_div wc_fragments_refreshed', init);
    }
})();
