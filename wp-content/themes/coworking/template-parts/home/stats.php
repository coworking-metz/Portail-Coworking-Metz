<?php
/** « Les stats du poulailler » : phrases dynamiques alimentées par l'API (assets/js/stats.js). */
$annee = (int) wp_date('Y') - 1;
?>
<section class="cw-section cw-section--ink" id="statistiques">
    <div class="cw-container cw-container--narrow" data-stats-block>
        <div class="cw-section__head cw-reveal">
            <p class="cw-eyebrow">Les chiffres</p>
            <h2 class="cw-title">Les stats <em>du poulailler</em></h2>
        </div>
        <ul class="cw-statlist cw-reveal">
            <li>Hier, nous étions <strong data-k="nb_coworkers_veille">…</strong> à coworker.</li>
            <li>La semaine dernière, <strong data-k="nb_coworkers_semaine_precedente">…</strong> personnes uniques sont venues travailler dans l'espace, <strong data-k="nb_coworkers_mois_precedent">…</strong> le mois dernier et <strong data-k="nb_coworkers_annee_precedente">…</strong> en <?= $annee ?>.</li>
            <li>La semaine dernière, <strong data-k="nb_jours_presence_semaine_precedente">…</strong> journées de travail cumulées, <strong data-k="nb_jours_presence_mois_precedent">…</strong> le mois dernier et <strong data-k="nb_jours_presence_annee_precedente">…</strong> en <?= $annee ?>.</li>
            <li>Depuis notre ouverture, ce sont <strong data-k="nb_coworkers_debut">…</strong> personnes uniques qui sont déjà venues coworker au Poulailler, pour un total de <strong data-k="nb_jours_presence_debut">…</strong> journées de travail cumulées.</li>
        </ul>
    </div>
</section>
