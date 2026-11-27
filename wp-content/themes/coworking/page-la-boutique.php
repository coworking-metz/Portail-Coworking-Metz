<?php
/**
 * Page « La boutique » (slug la-boutique) : variante « sidebar + vitrine ».
 *
 * La structure est DÉRIVÉE du contenu de la page (rien à régler en base) : chaque [cw_section title="…"] qui contient
 * un [product_category category="…"] devient une catégorie de la colonne latérale (titre = libellé, ordre = ordre de la
 * page) et ses produits alimentent une grille unique de cartes compactes (voir inc/shop-vitrine.php). Le texte hors
 * sections ([phpcode slug=api_user_balance_app] = solde membre) reste affiché en tête, avec le bloc du mu-plugin
 * conseil-formule.php (filtre the_content). Si la page ne contient plus de section, repli : contenu brut.
 */
get_header();
while (have_posts()) :
    the_post();
    $model = function_exists('cw_shop_page_model') ? cw_shop_page_model(get_post()) : null;
    if (!$model) :
        get_template_part('template-parts/page-head', null, ['title' => get_the_title(), 'breadcrumb' => true]);
        ?>
        <div class="cw-section cw-section--tight cw-shoppage">
            <div class="cw-container cw-wc">
                <article <?php post_class('cw-entry cw-entry--shop'); ?> id="post-<?php the_ID(); ?>">
                    <div class="entry-content"><?php the_content(); ?></div>
                </article>
            </div>
        </div>
        <?php
        continue;
    endif;

    $sections = $model['sections'];
    $featured = cw_shop_featured_product($sections);
    $bliida = function_exists('current_user_can_resident_blida') && current_user_can_resident_blida();
    $items = [];
    $cards = [];
    $reduced_min = 0;
    $reduced_slug = '';
    foreach ($sections as $s) {
        $items[] = ['label' => $s['title'], 'count' => count($s['products']), 'slug' => $s['slug']];
        foreach ($s['products'] as $p) {
            $card = ['product' => $p, 'cat' => $s['slug'], 'feat' => $featured && $p->get_id() === $featured->get_id(), 'inert' => false];
            // Résident-e Bliiida : carnets / abonnements standard et tarifs réduits atténués et inertes, leur carnet en tête
            if ($bliida && (has_term('abonnements-tickets', 'product_cat', $p->get_id()) || has_term(CW_SHOP_REDUCED_CAT, 'product_cat', $p->get_id()))) {
                $card['inert'] = true;
            }
            $cards[] = $card;
        }
        if ($s['reduced']) {
            $reduced_slug = $s['slug'];
            foreach ($s['products'] as $p) {
                if (has_term(CW_SHOP_REDUCED_CAT, 'product_cat', $p->get_id()) && $p->get_price() !== '' && (!$reduced_min || (float) $p->get_price() < $reduced_min)) {
                    $reduced_min = (float) $p->get_price();
                }
            }
        }
    }
    if ($bliida) {
        usort($cards, function ($a, $b) {
            $ra = has_term(CW_SHOP_BLIIDA_CAT, 'product_cat', $a['product']->get_id()) ? 0 : 1;
            $rb = has_term(CW_SHOP_BLIIDA_CAT, 'product_cat', $b['product']->get_id()) ? 0 : 1;
            return $ra <=> $rb;
        });
    }
    // La carte vedette passe en premier
    usort($cards, function ($a, $b) {
        return ($b['feat'] ? 1 : 0) <=> ($a['feat'] ? 1 : 0);
    });
    cw_shop_enqueue_filter();
    ?>
    <div class="cw-section cw-section--tight cw-shoppage">
        <div class="cw-container cw-wc">
            <?php if ($model['preamble'] !== '' || has_filter('the_content')) :
                // Solde membre + conseil formule (mu-plugins), au-dessus de la vitrine
                $head = trim(apply_filters('the_content', $model['preamble']));
                if ($head !== '') : ?>
                    <div class="entry-content cw-shoppage__head"><?= $head ?></div>
                <?php endif;
            endif; ?>
            <div class="cw-vitrine woocommerce" data-cw-vitrine>
                <?php cw_shop_sidebar(['title' => get_the_title(), 'mode' => 'filter', 'items' => $items, 'total' => $model['total']]); ?>
                <div class="cw-vitrine__main">
                    <h2 class="screen-reader-text">Produits</h2>
                    <?php wc_print_notices(); ?>
                    <p class="cw-vitrine__count" role="status" aria-live="polite" id="cw-shop-count" data-total="<?= (int) $model['total'] ?>"><?= (int) $model['total'] ?> produits</p>
                    <ul class="products cw-vitrine__grid">
                        <?php
                        foreach ($cards as $c) {
                            cw_shop_card($c['product'], $c);
                        }
                        if ($reduced_slug !== '' && !cw_shop_user_is_reduced()) {
                            cw_shop_reduced_tile($reduced_min, $reduced_slug);
                        }
                        ?>
                    </ul>
                    <p class="cw-vitrine__empty" id="cw-shop-empty" hidden>Aucun produit ne correspond. <button type="button" class="cw-vitrine__reset" data-f-reset>Tout afficher</button></p>
                </div>
            </div>
        </div>
    </div>
    <?php
endwhile;
get_footer();
