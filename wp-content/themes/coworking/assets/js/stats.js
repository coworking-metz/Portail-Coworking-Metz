/* Statistiques en direct (API /cowo/v1/stats) : tuiles du hero et phrases de la section « stats ». */
(function () {
    'use strict';
    var els = document.querySelectorAll('[data-k]');
    if (!els.length || !window.CW_STATS_URL) { return; }
    var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var fmt = new Intl.NumberFormat('fr-FR');

    function show(el, n) { el.textContent = fmt.format(n); }

    function count(el, n) {
        if (reduce || n < 20) { show(el, n); return; }
        var t0 = null, dur = 1200;
        function step(ts) {
            if (t0 === null) { t0 = ts; }
            var p = Math.min(1, (ts - t0) / dur);
            show(el, Math.round(n * (1 - Math.pow(1 - p, 3))));
            if (p < 1) { requestAnimationFrame(step); }
        }
        requestAnimationFrame(step);
    }

    function render(data) {
        var obs = 'IntersectionObserver' in window ? new IntersectionObserver(function (entries) {
            entries.forEach(function (en) {
                if (en.isIntersecting) { en.target._go(); obs.unobserve(en.target); }
            });
        }, { threshold: 0.3 }) : null;
        els.forEach(function (el) {
            var v = Number(data[el.dataset.k]);
            if (!isFinite(v)) { return; }
            var n = Math.floor(v);
            el._go = function () { count(el, n); };
            if (obs) { obs.observe(el); } else { el._go(); }
        });
    }

    var KEY = 'cw-stats-v1';
    try {
        var cached = JSON.parse(sessionStorage.getItem(KEY) || 'null');
        if (cached && Date.now() - cached.t < 600000) { render(cached.d); return; }
    } catch (e) { /* stockage indisponible */ }

    fetch(window.CW_STATS_URL, { credentials: 'omit' })
        .then(function (r) { if (!r.ok) { throw new Error(r.status); } return r.json(); })
        .then(function (d) {
            try { sessionStorage.setItem(KEY, JSON.stringify({ t: Date.now(), d: d })); } catch (e) { /* ignore */ }
            render(d);
        })
        .catch(function () { document.documentElement.classList.add('cw-stats-failed'); });
})();
