/* Thème Coworking : header sticky, burger accessible, sous-menus, apparitions, lien CMP. JS natif, sans dépendance. */
(function () {
    'use strict';
    var doc = document, root = doc.documentElement;

    /* Header : ombre discrète une fois la page défilée */
    var header = doc.getElementById('cw-header');
    if (header) {
        var onScroll = function () { header.classList.toggle('is-scrolled', window.scrollY > 8); };
        onScroll();
        window.addEventListener('scroll', onScroll, { passive: true });
    }

    /* Menu burger : panneau plein écran, Échap, piégeage du focus, fermeture au clic sur un lien */
    var burger = doc.querySelector('.cw-burger');
    var panel = doc.getElementById('cw-panel');
    if (burger && panel) {
        var labelOpen = burger.getAttribute('aria-label') || 'Ouvrir le menu';
        var labelClose = 'Fermer le menu';
        var isOpen = false;
        var focusables = function () {
            return panel.querySelectorAll('a[href], button:not([disabled])');
        };
        var setPanelTop = function () {
            var r = header.getBoundingClientRect();
            panel.style.setProperty('--panel-top', Math.max(0, Math.round(r.bottom)) + 'px');
        };
        var toggle = function (open) {
            isOpen = open;
            burger.setAttribute('aria-expanded', open ? 'true' : 'false');
            burger.setAttribute('aria-label', open ? labelClose : labelOpen);
            panel.classList.toggle('is-open', open);
            doc.body.classList.toggle('cw-menu-open', open);
            if (open) { setPanelTop(); }
        };
        burger.addEventListener('click', function () { toggle(!isOpen); });
        doc.addEventListener('keydown', function (e) {
            if (!isOpen) { return; }
            if (e.key === 'Escape') { toggle(false); burger.focus(); return; }
            if (e.key === 'Tab') {
                var f = Array.prototype.slice.call(focusables());
                f.unshift(burger);
                var first = f[0], last = f[f.length - 1];
                if (e.shiftKey && doc.activeElement === first) { e.preventDefault(); last.focus(); }
                else if (!e.shiftKey && doc.activeElement === last) { e.preventDefault(); first.focus(); }
            }
        });
        panel.addEventListener('click', function (e) {
            if (e.target.closest('a')) { toggle(false); }
        });
        window.addEventListener('resize', function () { if (isOpen && window.innerWidth > 960) { toggle(false); } });
        // Panneau inerte pour les lecteurs d'écran / le clavier quand il est fermé
        var sync = function () {
            var mobile = window.matchMedia('(max-width: 960px)').matches;
            if (mobile && !isOpen) { panel.setAttribute('inert', ''); } else { panel.removeAttribute('inert'); }
        };
        var mo = new MutationObserver(sync);
        mo.observe(panel, { attributes: true, attributeFilter: ['class'] });
        window.addEventListener('resize', sync);
        sync();
    }

    /* Sous-menus (desktop) : bouton de bascule clavier / tactile */
    doc.querySelectorAll('.cw-nav .menu-item-has-children').forEach(function (li) {
        var a = li.querySelector(':scope > a');
        var sub = li.querySelector(':scope > .sub-menu');
        if (!a || !sub) { return; }
        var btn = doc.createElement('button');
        btn.type = 'button';
        btn.className = 'cw-submenu-toggle';
        btn.setAttribute('aria-expanded', 'false');
        btn.setAttribute('aria-label', 'Sous-menu : ' + a.textContent.trim());
        btn.innerHTML = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>';
        a.after(btn);
        btn.addEventListener('click', function () {
            var open = !li.classList.contains('is-open');
            li.classList.toggle('is-open', open);
            btn.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
        li.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') { li.classList.remove('is-open'); btn.setAttribute('aria-expanded', 'false'); btn.focus(); }
        });
    });

    /* Apparitions légères (désactivées si prefers-reduced-motion) */
    var reveals = doc.querySelectorAll('.cw-reveal');
    var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (reveals.length) {
        if (reduce || !('IntersectionObserver' in window)) {
            reveals.forEach(function (el) { el.classList.add('is-in'); });
        } else {
            var io = new IntersectionObserver(function (entries) {
                entries.forEach(function (en) {
                    if (en.isIntersecting) { en.target.classList.add('is-in'); io.unobserve(en.target); }
                });
            }, { rootMargin: '0px 0px -8% 0px', threshold: 0.08 });
            reveals.forEach(function (el) { io.observe(el); });
        }
    }

    /* Tarifs : le bouton déplie / replie les tarifs réduits (sans JS ils restent visibles) */
    doc.querySelectorAll('.cw-reduced-btn[aria-controls]').forEach(function (btn) {
        var target = doc.getElementById(btn.getAttribute('aria-controls'));
        if (!target) { return; }
        var open = false;
        var set = function (v) {
            open = v;
            btn.setAttribute('aria-expanded', v ? 'true' : 'false');
            target.classList.toggle('is-open', v);
            // les cartes réduites sont révélées d'office (le .cw-reveal ne les a pas observées quand elles étaient repliées)
            if (v) { target.querySelectorAll('.cw-reveal').forEach(function (el) { el.classList.add('is-in'); }); }
        };
        btn.addEventListener('click', function () { set(!open); });
    });

    /* Lien « Consentement RGPD » : ouvre le module CMP existant (Sddan) */
    doc.querySelectorAll('[data-cw-cmp]').forEach(function (a) {
        a.addEventListener('click', function (e) {
            e.preventDefault();
            try { window.Sddan.cmp.displayUI(); } catch (err) { /* module CMP non chargé */ }
        });
    });
})();
