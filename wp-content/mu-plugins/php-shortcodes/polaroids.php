<?php
// Page « Polaroids » : grille des comptes (photo, nom, PDF), avec recherche et tri. Voir plugins/polaroids-admin.php.
if (!function_exists('cowo_polaroids_allowed') || !cowo_polaroids_allowed()) {
    echo '<p>Cette page est réservée aux administrateurs.</p>';
    return;
}

$rows = cowo_polaroids_list();
if ($rows) {
    update_meta_cache('post', array_map('intval', array_column($rows, 'photo_id')));
}
$tris = [
    'photo-desc' => 'Photo la plus récente',
    'photo-asc'  => 'Photo la plus ancienne',
    'nom-asc'    => 'Nom (A → Z)',
    'nom-desc'   => 'Nom (Z → A)',
    'seen-desc'  => 'Dernière présence',
    'reg-desc'   => 'Dernière inscription',
];
$tri = isset($tris[$_GET['tri'] ?? '']) ? $_GET['tri'] : 'photo-desc';
$q = trim((string) ($_GET['q'] ?? ''));
$ts = fn($date) => $date && $date !== '0000-00-00 00:00:00' ? (int) strtotime($date) : 0;
?>
<div id="cowo-polas" class="cowo-polas" data-ajax="<?= esc_url(admin_url('admin-ajax.php')); ?>" data-nonce="<?= esc_attr(wp_create_nonce('cowo_polaroid_printed')); ?>">
    <style>
        .cowo-polas { --accent: #eab234; --ink: #2a2c2b; --muted: #6b6f6d; --line: #e6e2d8; margin: 1.5rem 0 3rem; }
        .cowo-polas [hidden] { display: none !important; }
        .cowo-polas-help-btn { display: inline-flex; align-items: center; gap: .55rem; height: 2.6rem; padding: 0 1.1rem; border: 1px solid var(--accent); border-radius: 999px; background: #fff; color: var(--ink); font: inherit; font-size: .95rem; font-weight: 600; cursor: pointer; }
        .cowo-polas-help-btn:hover, .cowo-polas-help-btn[aria-expanded=true] { background: var(--accent); }
        .cowo-polas-help-btn:focus-visible { outline: 2px solid var(--ink); outline-offset: 2px; }
        .cowo-polas-help-btn svg { width: 1.15em; height: 1.15em; }
        .cowo-polas-help-btn .chev { transition: transform .15s ease; }
        .cowo-polas-help-btn[aria-expanded=true] .chev { transform: rotate(180deg); }
        .cowo-polas-help { margin: 1rem 0 .4rem; padding: 1.2rem 1.4rem 1.4rem; border: 1px solid var(--line); border-left: 4px solid var(--accent); border-radius: 4px; background: #fffdf7; }
        .cowo-polas-help h2 { margin: 0 0 .8rem; font-size: 1.2rem; }
        .cowo-polas-help ol { margin: 0 0 1rem 1.2rem; padding: 0; display: grid; gap: .45rem; }
        .cowo-polas-help li { line-height: 1.5; }
        .cowo-polas-help figure { margin: 0; }
        .cowo-polas-help figure a { display: block; }
        .cowo-polas-help img { display: block; width: 100%; max-width: 900px; height: auto; border: 1px solid var(--line); border-radius: 4px; }
        .cowo-polas-help .cowo-polas-help-small { margin: .7rem 0 .3rem; }
        .cowo-polas-help .cowo-polas-help-small img { max-width: 340px; }
        .cowo-polas-help figcaption { margin-top: .4rem; font-size: .82rem; color: var(--muted); }
        .cowo-polas-bar { position: sticky; top: 0; z-index: 5; display: flex; flex-wrap: wrap; gap: .8rem 1rem; align-items: end; padding: .9rem 0; background: linear-gradient(#fff 80%, #fff0); }
        .cowo-polas-bar label { display: grid; gap: .25rem; font-size: .8rem; letter-spacing: .04em; text-transform: uppercase; color: var(--muted); }
        .cowo-polas-bar input, .cowo-polas-bar select { height: 2.6rem; min-width: 14rem; padding: 0 .9rem; border: 1px solid var(--line); border-radius: 999px; background: #fff; color: var(--ink); font: inherit; font-size: 1rem; text-transform: none; letter-spacing: 0; }
        .cowo-polas-bar input[type=search] { min-width: min(24rem, 100%); }
        .cowo-polas-bar input:focus, .cowo-polas-bar select:focus { outline: 2px solid var(--accent); outline-offset: 1px; border-color: var(--accent); }
        .cowo-polas-count { margin-left: auto; align-self: center; color: var(--muted); font-size: .95rem; }
        .cowo-polas-grid { list-style: none; margin: 1rem 0 0; padding: 0; display: grid; gap: 1.6rem 1.4rem; grid-template-columns: repeat(auto-fill, minmax(190px, 1fr)); }
        .cowo-pola { display: flex; flex-direction: column; background: #fff; padding: .7rem .7rem 0; border-radius: 3px; box-shadow: 0 1px 2px #0002, 0 8px 22px -10px #0004; transition: transform .18s ease, box-shadow .18s ease; }
        .cowo-pola:nth-child(odd) { transform: rotate(-.6deg); }
        .cowo-pola:nth-child(even) { transform: rotate(.5deg); }
        .cowo-pola:hover, .cowo-pola:focus-within { transform: translateY(-4px) rotate(0); box-shadow: 0 2px 4px #0002, 0 16px 30px -12px #0005; }
        .cowo-pola-photo { display: block; aspect-ratio: 4 / 5; overflow: hidden; background: #f3efe4; }
        .cowo-pola-photo img { display: block; width: 100%; height: 100%; object-fit: cover; }
        .cowo-pola-body { flex: 1; display: flex; flex-direction: column; gap: .15rem; padding: .7rem .1rem .8rem; }
        .cowo-pola-name { margin: 0; font-size: 1.05rem; line-height: 1.25; color: var(--ink); overflow-wrap: anywhere; }
        .cowo-pola-meta { margin: 0; font-size: .8rem; color: var(--muted); }
        .cowo-pola-printed { display: flex; align-items: center; gap: .35rem; margin: 0 0 .6rem; font-size: .82rem; font-weight: 600; color: #3f7d3a; }
        .cowo-pola-printed svg { width: 1.05em; height: 1.05em; flex: none; }
        .cowo-pola-unmark { margin-left: auto; width: 1.5rem; height: 1.5rem; padding: 0; border: 0; border-radius: 50%; background: transparent; color: var(--muted); font-size: 1.1rem; line-height: 1; cursor: pointer; }
        .cowo-pola-unmark:hover, .cowo-pola-unmark:focus-visible { background: #0001; color: var(--ink); }
        .cowo-pola-actions { margin-top: auto; display: flex; flex-direction: column; align-items: stretch; gap: .4rem; }
        .cowo-pola-actions .cowo-pola-dl, .cowo-pola-actions .cowo-pola-print { justify-content: center; white-space: nowrap; }
        .cowo-pola-print { display: inline-flex; align-items: center; gap: .4rem; padding: .3rem .8rem; border: 1px solid var(--accent); border-radius: 999px; background: #fff; color: var(--ink); font: inherit; font-size: .8rem; font-weight: 600; cursor: pointer; }
        .cowo-pola-print:hover, .cowo-pola-print:focus-visible { background: #fff6dc; }
        .cowo-pola-print[disabled] { opacity: .6; cursor: progress; }
        .cowo-pola-print svg { width: 1em; height: 1em; }
        .cowo-pola-error { margin: .4rem 0 0; font-size: .8rem; color: #b3261e; }
        .cowo-pola-dl { margin-top: 0; padding-top: .35rem; padding-bottom: .35rem; display: inline-flex; align-items: center; gap: .4rem; padding: .35rem .8rem; border-radius: 999px; background: var(--accent); color: #2a2c2b; font-size: .85rem; font-weight: 600; text-decoration: none; }
        .cowo-pola-dl:hover, .cowo-pola-dl:focus-visible { background: #f9b000; color: #000; }
        .cowo-pola-meta { margin-bottom: .6rem; }
        .cowo-pola-dl svg { width: 1em; height: 1em; }
        .cowo-polas-empty { margin: 2.5rem 0; color: var(--muted); text-align: center; font-size: 1.05rem; }
        @media (max-width: 600px) { .cowo-polas-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 1.1rem .9rem; } .cowo-polas-bar input, .cowo-polas-bar select { min-width: 0; width: 100%; } .cowo-polas-bar label { flex: 1 1 100%; } .cowo-polas-count { margin-left: 0; } }
        @media (prefers-reduced-motion: reduce) { .cowo-pola, .cowo-pola:hover { transition: none; transform: none; } }
    </style>

    <button type="button" class="cowo-polas-help-btn" aria-expanded="false" aria-controls="cowo-polas-help">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9V3h12v6M6 18H4a1 1 0 0 1-1-1v-6a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v6a1 1 0 0 1-1 1h-2"/><rect x="6" y="14" width="12" height="7" rx="1"/></svg>
        Comment imprimer des polas
        <svg class="chev" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg>
    </button>
    <section id="cowo-polas-help" class="cowo-polas-help" hidden aria-label="Comment imprimer des polaroids">
        <h2>Imprimer un polaroid sur la Canon SELPHY CP1300</h2>
        <ol>
            <li>Ouvrir ensuite le PDF dans un logiciel de visualisation. Cliquer sur « Imprimer ».</li>
            <li>S’assurer de sélectionner l’imprimante Canon SELPHY (elle doit être branchée, démarrée et connectée au même wifi).</li>
            <li>
                <strong>Sur l’écran de l’imprimante elle-même</strong> : ouvrir les réglages (l’icône « outils », en bas à droite de l’écran d’accueil), aller dans « print settings » et activer l’impression sans bordures (normalement, c’est déjà le cas).
                <figure class="cowo-polas-help-small">
                    <img src="<?= esc_url(content_url('/mu-plugins/polaroid/images/selphy-ecran-reglages.png')); ?>" width="670" height="636" loading="lazy" decoding="async" alt="Écran d’accueil de la Canon SELPHY CP1300 : une flèche rouge désigne l’icône des réglages (outils), en bas à droite.">
                    <figcaption>Écran d’accueil de la SELPHY : l’icône des réglages est désignée par la flèche rouge.</figcaption>
                </figure>
            </li>
            <li><strong>Sur l’ordinateur</strong>, dans les paramètres de l’imprimante, s’assurer là aussi que l’impression sans bordures est activée.</li>
            <li>L’ajustement de l’image doit être à « fit ». Et zou !</li>
        </ol>
        <figure>
            <a href="<?= esc_url(content_url('/mu-plugins/polaroid/images/impression-selphy.png')); ?>" target="_blank" rel="noopener">
                <img src="<?= esc_url(content_url('/mu-plugins/polaroid/images/impression-selphy.png')); ?>" width="1995" height="1317" loading="lazy" decoding="async" alt="Capture d’écran : fenêtre Imprimer avec l’imprimante Canon SELPHY CP1300 et ses options avancées, où « Borderless printing » est sur « On » et « Scaling » sur « Fit ».">
            </a>
            <figcaption>Réglages à vérifier dans la fenêtre d’impression (cliquer pour agrandir).</figcaption>
        </figure>
    </section>

    <form class="cowo-polas-bar" role="search" onsubmit="return false">
        <label>Rechercher
            <input id="cowo-polas-q" type="search" placeholder="Nom, prénom, n° de compte…" value="<?= esc_attr($q); ?>" autocomplete="off">
        </label>
        <label>Trier par
            <select id="cowo-polas-sort">
                <?php foreach ($tris as $key => $label) { ?>
                    <option value="<?= esc_attr($key); ?>" <?= selected($tri, $key, false); ?>><?= esc_html($label); ?></option>
                <?php } ?>
            </select>
        </label>
        <span class="cowo-polas-count" aria-live="polite"></span>
    </form>

    <ul class="cowo-polas-grid" role="list">
        <?php foreach ($rows as $row) {
            $nom = cowo_polaroids_name($row);
            $img = cowo_polaroids_image((int) $row->photo_id);
            $pdf = COWO_POLAROIDS_PDF_BASE . (int) $row->id . '.pdf';
            $dl = add_query_arg(['polaroid_pdf' => (int) $row->id, '_wpnonce' => wp_create_nonce('polaroid_pdf_' . (int) $row->id)], cowo_polaroids_url());
            $pr = cowo_polaroids_printed_labels($row->printed);
            $search = remove_accents(mb_strtolower($nom . ' ' . $row->display_name . ' ' . $row->id));
        ?>
            <li class="cowo-pola"
                data-uid="<?= (int) $row->id; ?>"
                data-search="<?= esc_attr($search); ?>"
                data-nom="<?= esc_attr(remove_accents(mb_strtolower($nom))); ?>"
                data-photo="<?= $ts($row->photo_date); ?>"
                data-seen="<?= $ts($row->seen); ?>"
                data-reg="<?= $ts($row->registered); ?>">
                <a class="cowo-pola-photo" href="<?= esc_url($pdf); ?>" target="_blank" rel="noopener" aria-label="Ouvrir le PDF du polaroid de <?= esc_attr($nom); ?>">
                    <?php if ($img) { ?><img src="<?= esc_url($img); ?>" alt="Photo de <?= esc_attr($nom); ?>" loading="lazy" decoding="async"><?php } ?>
                </a>
                <div class="cowo-pola-body">
                    <h3 class="cowo-pola-name"><?= esc_html($nom); ?></h3>
                    <p class="cowo-pola-meta">Photo du <?= esc_html(date_i18n('j M Y', $ts($row->photo_date))); ?> · n° <?= (int) $row->id; ?></p>
                    <p class="cowo-pola-printed" <?= $pr['label'] ? '' : 'hidden'; ?> title="<?= esc_attr($pr['title']); ?>">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6L9 17l-5-5"/></svg>
                        <span>Imprimé le <span class="cowo-pola-printed-date"><?= esc_html($pr['label']); ?></span></span>
                        <button type="button" class="cowo-pola-unmark" aria-label="Retirer la date d’impression de <?= esc_attr($nom); ?>" title="Retirer la date d’impression">×</button>
                    </p>
                    <div class="cowo-pola-actions">
                        <a class="cowo-pola-dl" href="<?= esc_url($dl); ?>" download>
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3v12m0 0l-5-5m5 5l5-5M5 21h14"/></svg>
                            Télécharger le PDF<span class="screen-reader-text"> de <?= esc_html($nom); ?></span>
                        </a>
                        <button type="button" class="cowo-pola-print">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9V3h12v6M6 18H4a1 1 0 0 1-1-1v-6a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v6a1 1 0 0 1-1 1h-2"/><rect x="6" y="14" width="12" height="7" rx="1"/></svg>
                            Marquer comme imprimé<span class="screen-reader-text"> : <?= esc_html($nom); ?></span>
                        </button>
                    </div>
                    <p class="cowo-pola-error" role="alert" hidden></p>
                </div>
            </li>
        <?php } ?>
    </ul>
    <p class="cowo-polas-empty" hidden>Aucun polaroid ne correspond à cette recherche.</p>

    <script>
        (() => {
            const root = document.getElementById('cowo-polas');
            const grid = root.querySelector('.cowo-polas-grid');
            const items = [...grid.children];
            const search = root.querySelector('#cowo-polas-q');
            const sort = root.querySelector('#cowo-polas-sort');
            const count = root.querySelector('.cowo-polas-count');
            const empty = root.querySelector('.cowo-polas-empty');
            const helpBtn = root.querySelector('.cowo-polas-help-btn');
            const help = root.querySelector('#cowo-polas-help');
            helpBtn.addEventListener('click', () => {
                const open = helpBtn.getAttribute('aria-expanded') !== 'true';
                helpBtn.setAttribute('aria-expanded', String(open));
                help.hidden = !open;
            });
            const norm = (s) => s.normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase();
            const by = (key, dir) => (a, b) => dir * (Number(a.dataset[key]) - Number(b.dataset[key]));
            const sorters = {
                'photo-desc': by('photo', -1), 'photo-asc': by('photo', 1),
                'seen-desc': by('seen', -1), 'reg-desc': by('reg', -1),
                'nom-asc': (a, b) => a.dataset.nom.localeCompare(b.dataset.nom, 'fr'),
                'nom-desc': (a, b) => b.dataset.nom.localeCompare(a.dataset.nom, 'fr'),
            };
            const apply = () => {
                const terms = norm(search.value).split(/\s+/).filter(Boolean);
                let shown = 0;
                items.forEach((li) => {
                    const ok = terms.every((t) => li.dataset.search.includes(t));
                    li.hidden = !ok;
                    if (ok) shown++;
                });
                [...items].sort(sorters[sort.value] || sorters['photo-desc']).forEach((li) => grid.appendChild(li));
                count.textContent = shown + ' polaroïd' + (shown > 1 ? 's' : '') + (shown < items.length ? ' sur ' + items.length : '');
                empty.hidden = shown > 0;
                const url = new URL(location.href);
                search.value.trim() ? url.searchParams.set('q', search.value.trim()) : url.searchParams.delete('q');
                sort.value !== 'photo-desc' ? url.searchParams.set('tri', sort.value) : url.searchParams.delete('tri');
                history.replaceState(null, '', url);
            };
            // « Marquer comme imprimé » / retirer la date : enregistré dans une meta du compte, mise à jour sur place.
            const save = async (li, clear) => {
                const printed = li.querySelector('.cowo-pola-printed');
                const error = li.querySelector('.cowo-pola-error');
                const btn = li.querySelector('.cowo-pola-print');
                error.hidden = true;
                btn.disabled = true;
                try {
                    const body = new FormData();
                    body.append('action', 'cowo_polaroid_printed');
                    body.append('_ajax_nonce', root.dataset.nonce);
                    body.append('uid', li.dataset.uid);
                    if (clear) body.append('clear', '1');
                    const res = await fetch(root.dataset.ajax, { method: 'POST', body, credentials: 'same-origin' });
                    const json = await res.json().catch(() => null);
                    if (!res.ok || !json || !json.success) throw new Error((json && json.data && json.data.message) || 'Enregistrement impossible, rechargez la page.');
                    printed.querySelector('.cowo-pola-printed-date').textContent = json.data.label;
                    printed.title = json.data.title;
                    printed.hidden = !json.data.label;
                } catch (e) {
                    error.textContent = e.message;
                    error.hidden = false;
                } finally {
                    btn.disabled = false;
                }
            };
            grid.addEventListener('click', (ev) => {
                const li = ev.target.closest('.cowo-pola');
                if (!li) return;
                if (ev.target.closest('.cowo-pola-print')) save(li, false);
                else if (ev.target.closest('.cowo-pola-unmark')) save(li, true);
            });
            search.addEventListener('input', apply);
            sort.addEventListener('change', apply);
            apply();
        })();
    </script>
</div>
