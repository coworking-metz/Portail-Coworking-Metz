<?php
/**
 * Tarifs : par défaut les 2 pleins tarifs ; un bouton (CTA) déplie les 2 tarifs réduits en dessous.
 * Les prix sont lus dans les produits WooCommerce (repli sur les valeurs reprises du contenu).
 * IDs produits : 35567 (30 jours), 35572 (10 journées), 35578 (30 jours réduit), 35576 (10 journées réduit).
 * Sans JavaScript, les tarifs réduits restent visibles (le bouton n'est affiché que si JS actif).
 */
$offers = [
    ['id' => 35567, 'fallback' => "80\u{00A0}€", 'title' => '1 mois', 'reduced' => false, 'lines' => ['Accès illimité 7/7', 'Sur 30 jours glissants']],
    ['id' => 35572, 'fallback' => "80\u{00A0}€", 'title' => '10 journées', 'reduced' => false, 'lines' => ['Accès pour 10 journées', 'Pas de fin de validité']],
    ['id' => 35578, 'fallback' => "60\u{00A0}€", 'title' => '1 mois', 'reduced' => true, 'lines' => ['Accès illimité 7/7', 'Sur 30 jours glissants']],
    ['id' => 35576, 'fallback' => "60\u{00A0}€", 'title' => '10 journées', 'reduced' => true, 'lines' => ['Accès pour 10 journées', 'Pas de fin de validité']],
];
$cta_label = "Si vous êtes demandeur d'emploi ou étudiant, vous pouvez bénéficier d'un tarif réduit";
$render = function (array $list, int $offset = 0) {
    foreach ($list as $i => $o) : ?>
        <article class="cw-card cw-card--price<?= $o['reduced'] ? ' is-reduced' : '' ?> cw-reveal" style="--d:<?= (int) ($i + $offset) * 70 ?>ms">
            <?php if ($o['reduced']) : ?><p class="cw-pill cw-pill--yellow">Tarif réduit*</p><?php else : ?><p class="cw-pill">Plein tarif</p><?php endif; ?>
            <h3 class="cw-card__title"><?= esc_html($o['title']) ?></h3>
            <p class="cw-price"><?= esc_html(cw_product_price($o['id'], $o['fallback'])) ?></p>
            <ul class="cw-checks">
                <?php foreach ($o['lines'] as $l) : ?><li><?= cw_icon('check', 18) ?> <?= esc_html($l) ?></li><?php endforeach; ?>
            </ul>
            <a class="cw-btn <?= $o['reduced'] ? 'cw-btn--dark' : 'cw-btn--primary' ?>" href="<?= esc_url(cw_join_url()) ?>">Choisir ce tarif</a>
        </article>
    <?php endforeach;
};
?>
<section class="cw-section cw-section--cream" id="tarifs">
    <div class="cw-container">
        <div class="cw-section__head cw-center cw-reveal">
            <p class="cw-eyebrow">Coworking Metz</p>
            <h2 class="cw-title">Les <em>tarifs</em></h2>
            <p class="cw-lead">Nos offres se déclinent sous la forme d'abonnements d'un mois, pour une fréquentation quasi quotidienne, ou par lots de 10 journées utilisables quand on le souhaite, pour les membres qui viennent moins souvent.</p>
        </div>
        <div class="cw-grid cw-grid--pricing">
            <?php $render(array_slice($offers, 0, 2)); ?>
        </div>

        <div class="cw-reduced-cta cw-center">
            <button type="button" class="cw-reduced-btn" aria-expanded="false" aria-controls="tarifs-reduits">
                <span class="cw-reduced-btn__text"><?= esc_html($cta_label) ?></span>
                <svg class="cw-reduced-btn__chev" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
            </button>
        </div>

        <div class="cw-reduced" id="tarifs-reduits" role="region" aria-label="Tarifs réduits">
            <div class="cw-reduced__inner">
                <div class="cw-grid cw-grid--pricing">
                    <?php $render(array_slice($offers, 2), 0); ?>
                </div>
                <p class="cw-note cw-center">* Tarif réduit réservé aux étudiant(e)s et aux personnes en recherche d'emploi.</p>
            </div>
        </div>
    </div>
</section>
