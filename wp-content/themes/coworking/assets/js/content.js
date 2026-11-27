/* Kit de contenu : FAQ (recherche, ouverture par ancre), sommaire actif au scroll, retour en haut, copie de lien. JS natif. */
(function () {
    'use strict';
    var doc = document;

    function norm(s) {
        return (s || '').toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '');
    }

    /* Ouvre la question ciblée par l'ancre (#q-...) */
    function openFromHash() {
        var id = decodeURIComponent((location.hash || '').slice(1));
        if (!id) { return; }
        var el = doc.getElementById(id);
        if (el && el.tagName === 'DETAILS') {
            el.open = true;
            setTimeout(function () { el.scrollIntoView({ block: 'start' }); }, 30);
        } else if (el) {
            var d = el.closest && el.closest('details');
            if (d) { d.open = true; }
        }
    }
    openFromHash();
    window.addEventListener('hashchange', openFromHash);

    /* FAQ : recherche / filtre */
    doc.querySelectorAll('.cw-faq--search').forEach(function (faq) {
        var box = faq.querySelector('.cw-faq__search');
        var input = box && box.querySelector('input');
        var count = box && box.querySelector('.cw-faq__count');
        var empty = faq.querySelector('.cw-faq__empty');
        var items = Array.prototype.slice.call(faq.querySelectorAll('.cw-q'));
        if (!input) { return; }
        box.hidden = false;
        var texts = items.map(function (it) { return norm(it.textContent); });
        var opened = items.map(function (it) { return it.open; });
        var unmark = function () {
            faq.querySelectorAll('mark').forEach(function (m) {
                var p = m.parentNode;
                p.replaceChild(doc.createTextNode(m.textContent), m);
                p.normalize();
            });
        };
        var mark = function (el, words) {
            var walker = doc.createTreeWalker(el, NodeFilter.SHOW_TEXT);
            var nodes = [], n;
            while ((n = walker.nextNode())) { nodes.push(n); }
            nodes.forEach(function (node) {
                var plain = norm(node.nodeValue);
                if (plain.length !== node.nodeValue.length) { return; }
                var hit = words.some(function (w) { return plain.indexOf(w) !== -1; });
                if (!hit) { return; }
                var re = new RegExp('(' + words.map(function (w) { return w.replace(/[.*+?^${}()|[\]\\]/g, '\\$&'); }).join('|') + ')', 'ig');
                var span = doc.createElement('span');
                span.innerHTML = node.nodeValue.replace(/[&<>]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;' }[c]; }).replace(re, '<mark>$1</mark>');
                node.parentNode.replaceChild(span, node);
            });
        };
        input.addEventListener('input', function () {
            var q = norm(input.value).trim();
            var words = q.split(/\s+/).filter(function (w) { return w.length > 1; });
            unmark();
            var shown = 0;
            items.forEach(function (it, i) {
                var ok = !words.length || words.every(function (w) { return texts[i].indexOf(w) !== -1; });
                it.hidden = !ok;
                if (ok) { shown++; }
                if (words.length) {
                    if (ok) { it.open = true; mark(it, words); }
                } else {
                    it.open = opened[i];
                }
            });
            if (empty) { empty.hidden = shown !== 0; }
            if (count) {
                count.textContent = words.length ? (shown === 0 ? '' : shown + (shown > 1 ? ' questions trouvées' : ' question trouvée')) : '';
            }
        });
    });

    /* Sommaire : lien actif au défilement, repli sur mobile */
    doc.querySelectorAll('.cw-toc--side').forEach(function (toc) {
        if (window.matchMedia('(max-width: 960px)').matches) { toc.open = false; }
        var links = Array.prototype.slice.call(toc.querySelectorAll('a[href^="#"]'));
        var map = [];
        links.forEach(function (a) {
            var t = doc.getElementById(decodeURIComponent(a.getAttribute('href').slice(1)));
            if (t) { map.push({ a: a, t: t }); }
        });
        if (!map.length) { return; }
        var setActive = function () {
            var line = window.innerHeight * 0.28, cur = null;
            map.forEach(function (m) { if (m.t.getBoundingClientRect().top <= line) { cur = m; } });
            map.forEach(function (m) { m.a.parentNode.classList.toggle('is-active', m === cur); });
            if (!cur) { return; }
            // garde l'élément actif visible dans la colonne scrollable
            var aside = toc.parentNode;
            if (aside && aside.scrollHeight > aside.clientHeight && window.innerWidth > 960) {
                var r = cur.a.getBoundingClientRect(), ar = aside.getBoundingClientRect();
                if (r.top < ar.top || r.bottom > ar.bottom) { aside.scrollTop += r.top - ar.top - ar.height / 3; }
            }
        };
        var ticking = false;
        window.addEventListener('scroll', function () {
            if (ticking) { return; }
            ticking = true;
            requestAnimationFrame(function () { setActive(); ticking = false; });
        }, { passive: true });
        setActive();
        toc.addEventListener('click', function (e) {
            if (e.target.closest('a') && window.matchMedia('(max-width: 960px)').matches) { toc.open = false; }
        });
    });

    /* Retour en haut */
    var top = doc.querySelector('[data-cw-totop]');
    if (top) {
        top.hidden = false;
        var onScroll = function () { top.classList.toggle('is-visible', window.scrollY > 700); };
        window.addEventListener('scroll', onScroll, { passive: true });
        onScroll();
        top.addEventListener('click', function () {
            window.scrollTo({ top: 0, behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });
            var m = doc.getElementById('contenu');
            if (m) { m.focus({ preventScroll: true }); }
        });
    }

    /* Partage : copier le lien */
    doc.querySelectorAll('[data-cw-copy]').forEach(function (btn) {
        var label = btn.querySelector('span') || btn;
        var initial = label.textContent;
        btn.addEventListener('click', function () {
            var url = btn.getAttribute('data-cw-copy');
            var done = function () { label.textContent = 'Lien copié'; setTimeout(function () { label.textContent = initial; }, 2000); };
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(url).then(done, function () { window.prompt('Copiez ce lien :', url); });
            } else {
                window.prompt('Copiez ce lien :', url);
            }
        });
    });
})();
