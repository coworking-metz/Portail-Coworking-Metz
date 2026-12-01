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
$etats = ['all' => 'Tous', 'printed' => 'Déjà imprimés', 'never' => 'Jamais imprimés'];
$etat = isset($etats[$_GET['imprime'] ?? '']) ? $_GET['imprime'] : 'all';
// Relais d'impression (selphy-relay), essayés dans l'ordre : le serveur du réseau du coworking, puis le poste local.
$relay_server = defined('COWO_SELPHY_RELAY') ? COWO_SELPHY_RELAY : 'https://192.168.20.229:8631';
$relays = [rtrim($relay_server, '/'), 'http://127.0.0.1:8631'];
$ts = fn($date) => $date && $date !== '0000-00-00 00:00:00' ? (int) strtotime($date) : 0;
?>
<div id="cowo-polas" class="cowo-polas" data-ajax="<?= esc_url(admin_url('admin-ajax.php')); ?>" data-nonce="<?= esc_attr(wp_create_nonce('cowo_polaroid_printed')); ?>" data-relay="<?= esc_attr(implode(',', $relays)); ?>">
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
        .cowo-pola { position: relative; }
        .cowo-pola-check { position: absolute; top: .55rem; left: .55rem; z-index: 2; width: 1.9rem; height: 1.9rem; margin: 0; cursor: pointer; accent-color: var(--accent); background: #fff; border-radius: 6px; box-shadow: 0 1px 4px rgba(0,0,0,.35); }
        .cowo-pola.is-selected { outline: 3px solid var(--accent); outline-offset: 2px; border-radius: 4px; }
        .cowo-polas-selall { margin-left: .2rem; border: 0; background: none; color: var(--ink); font: inherit; font-size: .9rem; text-decoration: underline; cursor: pointer; padding: 0; }
        .cowo-polas-bulk { position: fixed; left: 50%; bottom: 1rem; transform: translateX(-50%); z-index: 50; display: flex; flex-wrap: wrap; align-items: center; justify-content: center; gap: .6rem .9rem; max-width: calc(100vw - 1.5rem); padding: .7rem 1rem; background: var(--ink); color: #fff; border-radius: 14px; box-shadow: 0 6px 24px rgba(0,0,0,.35); }
        .cowo-polas-bulk button { height: 2.4rem; padding: 0 1rem; border: 0; border-radius: 999px; font: inherit; font-size: .92rem; font-weight: 600; cursor: pointer; background: var(--accent); color: var(--ink); }
        .cowo-polas-bulk button.ghost { background: transparent; color: #fff; text-decoration: underline; font-weight: 400; padding: 0 .4rem; }
        .cowo-polas-bulk button:disabled { opacity: .55; cursor: progress; }
        .cowo-polas-bulk-msg { flex-basis: 100%; text-align: center; font-size: .85rem; }
        .cowo-polas-count { margin-left: auto; align-self: center; color: var(--muted); font-size: .95rem; }
        .cowo-polas-grid { list-style: none; margin: 1rem 0 0; padding: 0; display: grid; gap: 1.6rem 1.4rem; grid-template-columns: repeat(auto-fill, minmax(190px, 1fr)); }
        .cowo-pola { display: flex; flex-direction: column; background: #fff; padding: .7rem .7rem 0; border-radius: 3px; box-shadow: 0 1px 2px #0002, 0 8px 22px -10px #0004; transition: transform .18s ease, box-shadow .18s ease; }
        .cowo-pola:nth-child(odd) { transform: rotate(-.6deg); }
        .cowo-pola:nth-child(even) { transform: rotate(.5deg); }
        .cowo-pola:hover, .cowo-pola:focus-within { transform: translateY(-4px) rotate(0); box-shadow: 0 2px 4px #0002, 0 16px 30px -12px #0005; }
        .cowo-pola-photo { display: block; aspect-ratio: 300 / 366; overflow: hidden; background: #f3efe4; }
        .cowo-pola-photo img { display: block; width: 100%; height: 100%; object-fit: contain; }
        .cowo-pola-photo img.is-raw { object-fit: cover; }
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
        .cowo-pola-send { display: inline-flex; align-items: center; justify-content: center; gap: .4rem; padding: .4rem .8rem; border: 0; border-radius: 999px; background: var(--ink); color: #fff; font: inherit; font-size: .85rem; font-weight: 600; cursor: pointer; }
        .cowo-pola-send:hover, .cowo-pola-send:focus-visible { background: #000; }
        .cowo-pola-send[disabled] { opacity: .7; cursor: progress; }
        .cowo-pola-send.is-done { background: #3f7d3a; }
        .cowo-pola-send svg { width: 1em; height: 1em; }
        .cowo-polas-help h2.cowo-polas-help-h2 { margin-top: 1.8rem; }
        .cowo-polas-help ol a, .cowo-polas-help-note a { color: var(--ink); font-weight: 600; text-decoration: underline; text-decoration-color: var(--accent); text-underline-offset: 3px; }
        .cowo-polas-help-note { color: var(--muted); font-size: .9rem; }
        .cowo-pola-error { margin: .4rem 0 0; font-size: .8rem; color: #b3261e; }
        .cowo-pola-dl { margin-top: 0; padding-top: .35rem; padding-bottom: .35rem; display: inline-flex; align-items: center; gap: .4rem; padding: .35rem .8rem; border-radius: 999px; background: var(--accent); color: #2a2c2b; font-size: .85rem; font-weight: 600; text-decoration: none; }
        .cowo-pola-dl:hover, .cowo-pola-dl:focus-visible { background: #f9b000; color: #000; }
        .cowo-pola-meta { margin-bottom: .6rem; }
        .cowo-pola-seen strong { color: var(--ink); font-weight: 600; }
        .cowo-pola-meta:not(.cowo-pola-seen) { margin-bottom: .1rem; }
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
        <h2 class="cowo-polas-help-h2">Impression directe : le bouton « Imprimer »</h2>
        <p>Le bouton <strong>Imprimer</strong> de chaque case envoie le PDF directement à la SELPHY, sans passer par un logiciel. Il ne fonctionne que si vous êtes <strong>sur place, sur le wifi du coworking</strong>, avec la SELPHY allumée (touchez son écran pour la réveiller).</p>
        <ol>
            <li>Un petit service, la <strong>passerelle d’impression</strong> (<a href="https://github.com/coworking-metz/selphy-relay" target="_blank" rel="noopener">selphy-relay</a>), tourne sur le serveur local du coworking et transmet le PDF à l’imprimante.</li>
            <li><strong>La première fois sur un ordinateur</strong> : ouvrir la <a href="<?= esc_url($relay_server . '/'); ?>" target="_blank" rel="noopener">page de la file d’attente</a> et accepter l’avertissement de certificat (« Avancé », puis « Continuer »). Le navigateur peut aussi demander l’autorisation d’« accéder aux appareils du réseau local » : accepter.</li>
            <li>Cliquer sur <strong>Imprimer</strong> dans la case du polaroid : le bouton passe à « Envoyé ✓ » et la date « Imprimé le » est enregistrée.</li>
            <li>La <a href="<?= esc_url($relay_server . '/'); ?>" target="_blank" rel="noopener">page de la file d’attente</a> montre les travaux envoyés (en attente, en cours, terminés) et si l’imprimante est joignable. La SELPHY imprime une photo à la fois, environ une minute chacune.</li>
        </ol>
        <p class="cowo-polas-help-note">Les liens de cette section ne s’ouvrent que depuis le réseau du coworking. Si l’imprimante est éteinte ou en veille, le bouton l’indique : la rallumer puis réessayer.</p>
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
        <label>Impression
            <select id="cowo-polas-state">
                <?php foreach ($etats as $key => $label) { ?>
                    <option value="<?= esc_attr($key); ?>" <?= selected($etat, $key, false); ?>><?= esc_html($label); ?></option>
                <?php } ?>
            </select>
        </label>
        <span class="cowo-polas-count" aria-live="polite"></span>
        <button type="button" class="cowo-polas-selall">Tout sélectionner</button>
    </form>

    <form class="cowo-polas-bulk" method="post" action="<?= esc_url(add_query_arg('polaroid_zip', 1, cowo_polaroids_url())); ?>" hidden>
        <input type="hidden" name="_wpnonce" value="<?= esc_attr(wp_create_nonce('polaroid_zip')); ?>">
        <strong class="cowo-polas-bulk-count" aria-live="polite"></strong>
        <button type="submit" class="cowo-polas-bulk-zip">Télécharger les PDF (ZIP)</button>
        <button type="button" class="cowo-polas-bulk-print">Marquer comme imprimés</button>
        <button type="button" class="cowo-polas-bulk-none ghost">Tout désélectionner</button>
        <span class="cowo-polas-bulk-msg" role="status" hidden></span>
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
                <input type="checkbox" class="cowo-pola-check" aria-label="Sélectionner <?= esc_attr($nom); ?>">
                <a class="cowo-pola-photo" href="<?= esc_url($pdf); ?>" target="_blank" rel="noopener" aria-label="Ouvrir le PDF du polaroid de <?= esc_attr($nom); ?>">
                    <?php $pola = COWO_POLAROIDS_PDF_BASE . 'polaroid/size/%s/classic/' . (int) $row->id . '.jpg'; ?>
                    <img data-src="<?= esc_url(sprintf($pola, 'small')); ?>" data-srcset="<?= esc_url(sprintf($pola, 'small')); ?> 300w, <?= esc_url(sprintf($pola, 'medium')); ?> 500w" sizes="(max-width: 600px) 45vw, 240px" width="300" height="366" alt="Polaroid de <?= esc_attr($nom); ?>" decoding="async"<?php if ($img) { ?> data-fallback="<?= esc_url($img); ?>"<?php } ?>>
                    </a>
                <div class="cowo-pola-body">
                    <h3 class="cowo-pola-name"><?= esc_html($nom); ?></h3>
                    <p class="cowo-pola-meta">Photo du <?= esc_html(date_i18n('j M Y', $ts($row->photo_date))); ?></p>
                    <p class="cowo-pola-meta cowo-pola-seen">Dernière présence :<br><strong><?= $ts($row->seen) ? esc_html(date_i18n('j M Y', $ts($row->seen))) : 'aucune'; ?></strong></p>
                    <p class="cowo-pola-meta cowo-pola-seen">Dernière présence : <?= $ts($row->seen) ? esc_html(date_i18n('j M Y', $ts($row->seen))) : 'aucune'; ?></p>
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
                        <button type="button" class="cowo-pola-send">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9V3h12v6M6 18H4a1 1 0 0 1-1-1v-6a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v6a1 1 0 0 1-1 1h-2"/><rect x="6" y="14" width="12" height="7" rx="1"/></svg>
                            <span class="cowo-pola-send-label">Imprimer</span><span class="screen-reader-text"> sur la Selphy : <?= esc_html($nom); ?></span>
                        </button>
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
            const state = root.querySelector('#cowo-polas-state');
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
                    const isPrinted = !li.querySelector('.cowo-pola-printed').hidden;
                    const ok = terms.every((t) => li.dataset.search.includes(t))
                        && (state.value === 'all' || (state.value === 'printed') === isPrinted);
                    li.hidden = !ok;
                    if (ok) shown++;
                });
                [...items].sort(sorters[sort.value] || sorters['photo-desc']).forEach((li) => grid.appendChild(li));
                count.textContent = shown + ' polaroïd' + (shown > 1 ? 's' : '') + (shown < items.length ? ' sur ' + items.length : '');
                empty.hidden = shown > 0;
                const url = new URL(location.href);
                search.value.trim() ? url.searchParams.set('q', search.value.trim()) : url.searchParams.delete('q');
                sort.value !== 'photo-desc' ? url.searchParams.set('tri', sort.value) : url.searchParams.delete('tri');
                state.value !== 'all' ? url.searchParams.set('imprime', state.value) : url.searchParams.delete('imprime');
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
                    apply();
                } catch (e) {
                    error.textContent = e.message;
                    error.hidden = false;
                } finally {
                    btn.disabled = false;
                }
            };
            // « Imprimer » : la page récupère le PDF (même origine) et l'envoie directement au relais d'impression du réseau
            // local (selphy-relay, qui parle à la Canon SELPHY via CUPS). Un navigateur ne sait pas parler IPP à l'imprimante.
            const RELAYS = root.dataset.relay.split(',');
            const sendToPrinter = async (li) => {
                const btn = li.querySelector('.cowo-pola-send');
                const label = btn.querySelector('.cowo-pola-send-label');
                const error = li.querySelector('.cowo-pola-error');
                error.hidden = true;
                btn.disabled = true;
                btn.classList.remove('is-done');
                try {
                    label.textContent = 'PDF…';
                    const pdfRes = await fetch(li.querySelector('.cowo-pola-dl').href, { credentials: 'same-origin' });
                    if (!pdfRes.ok) throw new Error('Le PDF de ce polaroïd n’est pas disponible pour le moment.');
                    const pdf = await pdfRes.blob();
                    label.textContent = 'Envoi…';
                    let res = null;
                    for (const relay of RELAYS) { // le premier relais qui répond (serveur du réseau, sinon ce poste)
                        try {
                            await fetch(relay + '/status', { signal: AbortSignal.timeout(3000) }); // hors du réseau du coworking : abandon en 3 s
                            res = await fetch(relay + '/print?name=' + encodeURIComponent(li.dataset.nom), { method: 'POST', headers: { 'Content-Type': 'application/pdf' }, body: pdf });
                            break;
                        } catch (e) { /* relais suivant */ }
                    }
                    if (!res) throw new Error('Relais d’impression injoignable. Il faut être sur le wifi du coworking ; la première fois, ouvrez la page de la file d’attente (aide « Comment imprimer des polas ») et acceptez le certificat.');
                    const json = await res.json().catch(() => null);
                    if (!res.ok || !json || !json.ok) throw new Error((json && json.error) || 'Échec de l’envoi à l’imprimante.');
                    label.textContent = 'Envoyé ✓';
                    btn.classList.add('is-done');
                    await save(li, false); // l'envoi est accepté par l'imprimante : on note la date d'impression
                } catch (e) {
                    error.textContent = e.message;
                    error.hidden = false;
                    label.textContent = 'Imprimer';
                } finally {
                    btn.disabled = false;
                    setTimeout(() => { if (btn.classList.contains('is-done')) { btn.classList.remove('is-done'); label.textContent = 'Imprimer'; } }, 6000);
                }
            };
            grid.addEventListener('click', (ev) => {
                const li = ev.target.closest('.cowo-pola');
                if (!li) return;
                if (ev.target.closest('.cowo-pola-send')) { if (!ev.target.closest('.cowo-pola-send').disabled) sendToPrinter(li); return; }
                if (ev.target.closest('.cowo-pola-print')) save(li, false);
                else if (ev.target.closest('.cowo-pola-unmark')) save(li, true);
            });
            // Actions groupées : cases à cocher, ZIP des PDF, marquage « imprimé ».
            const bulk = root.querySelector('.cowo-polas-bulk');
            const bulkMsg = bulk.querySelector('.cowo-polas-bulk-msg');
            const MAX = <?= (int) COWO_POLAROIDS_BULK_MAX; ?>;
            const checked = () => items.filter((li) => !li.hidden && li.querySelector('.cowo-pola-check').checked);
            const refreshBulk = () => {
                const sel = checked();
                items.forEach((li) => li.classList.toggle('is-selected', li.querySelector('.cowo-pola-check').checked));
                bulk.hidden = sel.length === 0;
                bulk.querySelector('.cowo-polas-bulk-count').textContent = sel.length + ' sélectionné' + (sel.length > 1 ? 's' : '');
                bulk.querySelectorAll('input[name="uids[]"]').forEach((i) => i.remove());
                sel.slice(0, MAX).forEach((li) => { const i = document.createElement('input'); i.type = 'hidden'; i.name = 'uids[]'; i.value = li.dataset.uid; bulk.appendChild(i); });
                bulkMsg.hidden = sel.length <= MAX;
                if (sel.length > MAX) bulkMsg.textContent = 'Le ZIP contient au plus ' + MAX + ' PDF : les ' + MAX + ' premiers sélectionnés.';
            };
            grid.addEventListener('change', (ev) => { if (ev.target.classList.contains('cowo-pola-check')) refreshBulk(); });
            root.querySelector('.cowo-polas-selall').addEventListener('click', () => {
                items.filter((li) => !li.hidden).forEach((li) => { li.querySelector('.cowo-pola-check').checked = true; });
                refreshBulk();
            });
            bulk.querySelector('.cowo-polas-bulk-none').addEventListener('click', () => {
                items.forEach((li) => { li.querySelector('.cowo-pola-check').checked = false; });
                refreshBulk();
            });
            bulk.querySelector('.cowo-polas-bulk-print').addEventListener('click', async (ev) => {
                const btn = ev.currentTarget;
                const sel = checked();
                if (!sel.length) return;
                btn.disabled = true;
                bulkMsg.hidden = true;
                try {
                    const body = new FormData();
                    body.append('action', 'cowo_polaroid_printed_bulk');
                    body.append('_ajax_nonce', root.dataset.nonce);
                    sel.forEach((li) => body.append('uids[]', li.dataset.uid));
                    const res = await fetch(root.dataset.ajax, { method: 'POST', body, credentials: 'same-origin' });
                    const json = await res.json().catch(() => null);
                    if (!res.ok || !json || !json.success) throw new Error((json && json.data && json.data.message) || 'Enregistrement impossible, rechargez la page.');
                    const done = new Set(json.data.uids.map(String));
                    sel.forEach((li) => {
                        if (!done.has(li.dataset.uid)) return;
                        const printed = li.querySelector('.cowo-pola-printed');
                        printed.querySelector('.cowo-pola-printed-date').textContent = json.data.label;
                        printed.title = json.data.title;
                        printed.hidden = false;
                        li.querySelector('.cowo-pola-check').checked = false;
                    });
                    apply();
                    refreshBulk();
                    bulkMsg.textContent = done.size + ' polaroïd' + (done.size > 1 ? 's' : '') + ' marqué' + (done.size > 1 ? 's' : '') + ' comme imprimé' + (done.size > 1 ? 's' : '') + '.';
                    bulkMsg.hidden = false;
                    bulk.hidden = false;
                    setTimeout(() => { bulkMsg.hidden = true; if (!checked().length) bulk.hidden = true; }, 3500);
                } catch (e) {
                    bulkMsg.textContent = e.message;
                    bulkMsg.hidden = false;
                } finally {
                    btn.disabled = false;
                }
            });
            bulk.addEventListener('submit', (ev) => { if (!checked().length) ev.preventDefault(); });
            search.addEventListener('input', apply);
            sort.addEventListener('change', apply);
            state.addEventListener('change', apply);
            apply();
        })();
        // Chargement des polaroïds : 2 à la fois, seulement ceux proches de l'écran. Le service photos rappelle WordPress
        // pour chaque image : en charger beaucoup d'un coup sature les processus PHP et fait tomber tout le site.
        (function () {
            var imgs = [].slice.call(document.querySelectorAll('.cowo-pola-photo img[data-src]'));
            var queue = [], active = 0, MAX = 2;
            var pump = function () {
                while (active < MAX && queue.length) {
                    let img = queue.shift();
                    active++;
                    const done = function () { img.removeEventListener('load', done); img.removeEventListener('error', done); active--; pump(); };
                    img.addEventListener('load', done); img.addEventListener('error', done);
                    img.srcset = img.dataset.srcset; img.src = img.dataset.src;
                }
            };
            var io = 'IntersectionObserver' in window ? new IntersectionObserver(function (entries) {
                entries.forEach(function (e) { if (e.isIntersecting) { io.unobserve(e.target); queue.push(e.target); } });
                pump();
            }, { rootMargin: '300px 0px' }) : null;
            imgs.forEach(function (img) { if (io) io.observe(img); else queue.push(img); });
            pump();
        })();
        document.querySelectorAll('.cowo-pola-photo img').forEach(function (img) {
        img.addEventListener('error', function () {
            var f = img.dataset.fallback;
            if (!f || img.dataset.failed) return;
            img.dataset.failed = '1'; img.removeAttribute('srcset'); img.classList.add('is-raw'); img.src = f;
            img.title = 'Polaroid indisponible : photo brute affichée';
        });
    });
</script>
</div>
