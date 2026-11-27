<?php
/** Hero : photo plein cadre sous voile sombre, accroche, 2 CTA, tuiles de stats en direct. */
$annee = (int) wp_date('Y') - 1;
$photo = cw_upload('2020/05/20200524_115733.jpg');
$tiles = [
    ['nb_coworkers_veille', 'coworkers présents hier'],
    ['nb_coworkers_semaine_precedente', 'coworkers différents la semaine dernière'],
    ['nb_coworkers_debut', 'coworkers accueillis depuis 2014'],
    ['nb_jours_presence_annee_precedente', 'journées travaillées en ' . $annee],
];
?>
<section class="cw-hero" style="--hero-img:url('<?= esc_url($photo) ?>')">
    <div class="cw-container cw-hero__inner">
        <p class="cw-pill cw-pill--glass cw-reveal">Coworking associatif · Metz · depuis 2014</p>
        <h1 class="cw-hero__title cw-reveal">Un bureau qui donne <em>envie</em> d'aller au bureau.</h1>
        <p class="cw-hero__text cw-reveal">Le Poulailler est un espace de coworking associatif à disposition des indépendants, salariés en télétravail et autres travailleurs détachés de la région Grand-Est. Basés à Metz, au sein du tiers-lieu BLIIIDA, nous disposons de 40 postes de travail répartis dans deux espaces, pour une surface totale de 230&nbsp;m². Un lieu de travail spacieux et convivial&nbsp;!</p>
        <p class="cw-actions cw-reveal">
            <a class="cw-btn cw-btn--primary cw-btn--lg" href="<?= esc_url(cw_join_url()) ?>">Prendre rendez-vous – journée d'essai gratuite <?= cw_icon('arrow', 18) ?></a>
            <a class="cw-btn cw-btn--glass cw-btn--lg" href="#tarifs">Consulter nos tarifs</a>
        </p>

        <div class="cw-tiles cw-reveal" data-stats-block>
            <?php foreach ($tiles as [$key, $label]) : ?>
                <div class="cw-tile">
                    <b data-k="<?= esc_attr($key) ?>">–</b>
                    <span><?= esc_html($label) ?></span>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
