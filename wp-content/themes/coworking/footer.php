<?php
if (!defined('ABSPATH')) {
    exit;
}
$legal = get_page_by_path('mentions-legales');
$social = [
    ['facebook', 'Facebook', 'https://www.facebook.com/CoworkingMetz/'],
    ['instagram', 'Instagram', 'https://www.instagram.com/coworkingmetz/'],
    ['x', 'X (Twitter)', 'https://twitter.com/CoworkingMetz'],
];
?>
</main>

<footer class="cw-footer" id="cw-footer">
    <div class="cw-container">
        <div class="cw-footer__grid">
            <div class="cw-footer__about">
                <?= cw_brand('cw-brand cw-brand--light') ?>
                <p>Espace de coworking associatif au sein du tiers-lieu BLIIIDA, à Metz. Un bureau qui donne envie d'aller au bureau.</p>
                <p class="cw-footer__contact">
                    <span><?= cw_icon('pin', 18) ?> 7 avenue de Blida, 57000 Metz</span>
                    <a href="mailto:contact@coworking-metz.fr"><?= cw_icon('mail', 18) ?> contact@coworking-metz.fr</a>
                </p>
            </div>

            <nav class="cw-footer__col" aria-labelledby="cw-f-infos">
                <h2 id="cw-f-infos">Infos</h2>
                <?= cw_nav('footer_infos', ['footer-nav-3'], ['menu_class' => 'cw-footer__menu', 'depth' => 1]) ?>
            </nav>

            <nav class="cw-footer__col" aria-labelledby="cw-f-espace">
                <h2 id="cw-f-espace">Mon espace</h2>
                <?= cw_nav('footer_account', ['footer-nav-4'], ['menu_class' => 'cw-footer__menu', 'depth' => 1]) ?>
            </nav>

            <div class="cw-footer__col">
                <h2>Suivez-nous</h2>
                <ul class="cw-social">
                    <?php foreach ($social as [$icon, $label, $url]) : ?>
                        <li><a href="<?= esc_url($url) ?>" target="_blank" rel="noopener" aria-label="<?= esc_attr($label) ?>"><?= cw_icon($icon, 22) ?></a></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>

        <div class="cw-footer__legal">
            <p>Ce site web et son contenu sont la propriété exclusive de l'association Coworking Metz. Toute reproduction totale ou partielle est formellement interdite sans autorisation préalable.</p>
            <p class="cw-footer__copy">
                <span>© Association Coworking Metz. Tous droits réservés</span>
                <?php if ($legal) : ?>
                    <span aria-hidden="true">·</span> <a href="<?= esc_url(get_permalink($legal)) ?>">Mentions légales</a>
                <?php endif; ?>
                <span aria-hidden="true">·</span>
                <a href="#consentement" data-cw-cmp>Consentement RGPD</a>
            </p>
        </div>
    </div>
</footer>

<?php wp_footer(); ?>
</body>
</html>
