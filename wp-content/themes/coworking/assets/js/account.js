/* Mon compte : menu mobile (bouton .cw-mc__toggle), aria-expanded des groupes dépliables du menu YITH. JS natif. */
(function () {
    'use strict';
    var doc = document, root = doc.documentElement;
    var nav = doc.querySelector('.cw-mc__nav');
    if (!nav) { return; }

    /* Menu mobile : replié par défaut (sans JS il reste visible) */
    var toggle = nav.querySelector('.cw-mc__toggle');
    var menu = doc.getElementById('cw-mc-menu');
    var mq = window.matchMedia('(max-width: 860px)');
    if (toggle && menu) {
        var set = function (open) {
            toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
            nav.classList.toggle('is-open', open);
        };
        toggle.addEventListener('click', function () {
            set(toggle.getAttribute('aria-expanded') !== 'true');
        });
        doc.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && nav.classList.contains('is-open') && mq.matches) { set(false); toggle.focus(); }
        });
        var sync = function () {
            if (!mq.matches) { set(false); }
        };
        if (mq.addEventListener) { mq.addEventListener('change', sync); }
        root.classList.add('cw-mc-js');
    }

    /* Entrée active du menu YITH : aria-current (le plugin ne pose que la classe .active) */
    Array.prototype.forEach.call(nav.querySelectorAll('li.active > a'), function (a) { a.setAttribute('aria-current', 'page'); });

    /* Groupes dépliables YITH : le plugin bascule l'affichage avec jQuery (slideToggle) sans ARIA ;
       on reflète l'état dans aria-expanded (le lien « # » devient un bouton pour les lecteurs d'écran). */
    var openers = nav.querySelectorAll('.group-opener');
    var refresh = function (a) {
        var sub = a.nextElementSibling;
        if (!sub) { return; }
        var hidden = sub.style.display === 'none' || window.getComputedStyle(sub).display === 'none';
        a.setAttribute('aria-expanded', hidden ? 'false' : 'true');
    };
    Array.prototype.forEach.call(openers, function (a) {
        a.setAttribute('role', 'button');
        refresh(a);
        a.addEventListener('click', function () { window.setTimeout(function () { refresh(a); }, 450); });
        a.addEventListener('keydown', function (e) {
            if (e.key === ' ') { e.preventDefault(); a.click(); }
        });
    });
})();
