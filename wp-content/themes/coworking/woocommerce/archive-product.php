<?php
/**
 * Boutique et archives de produits (catégories, étiquettes, recherche) : thème Coworking.
 *
 * Surcharge de woocommerce/templates/archive-product.php : même mise en page que la page « La boutique »
 * (colonne latérale collante : titre, recherche, catégories ; cartes compactes de content-product.php), barre
 * d'outils (résultats + tri), pagination. Composants : inc/shop-vitrine.php.
 *
 * @see     https://woocommerce.com/document/template-structure/
 * @package WooCommerce\Templates
 * @version 8.6.0
 */

defined('ABSPATH') || exit;

get_header('shop');

$term = is_tax() ? get_queried_object() : null;
$lead = ($term && !empty($term->description)) ? wp_kses_post($term->description) : '';
?>
<?php
/**
 * Hook: woocommerce_before_main_content (enveloppe ouverte par inc/woocommerce.php).
 */
do_action('woocommerce_before_main_content');
if (is_tax()) {
    woocommerce_breadcrumb();
}
?>
<div class="cw-vitrine cw-shop">
    <?php
    cw_shop_sidebar([
        'title'       => woocommerce_page_title(false),
        'mode'        => 'links',
        'items'       => cw_shop_archive_sidebar_items(),
        'all_url'     => wc_get_page_permalink('shop'),
        'all_current' => !is_tax('product_cat'),
        'search'      => is_search() ? get_search_query() : '',
    ]);
    ?>
    <div class="cw-vitrine__main">
        <?php if ($lead !== '') : ?>
            <div class="cw-vitrine__lead"><?= $lead ?></div>
        <?php endif; ?>
        <?php
        if (woocommerce_product_loop()) {

            /**
             * Hook: woocommerce_before_shop_loop.
             *
             * @hooked woocommerce_output_all_notices - 10
             * @hooked woocommerce_result_count - 20
             * @hooked woocommerce_catalog_ordering - 30
             */
            do_action('woocommerce_before_shop_loop');

            woocommerce_product_loop_start();

            if (wc_get_loop_prop('total')) {
                while (have_posts()) {
                    the_post();

                    /** Hook: woocommerce_shop_loop. */
                    do_action('woocommerce_shop_loop');

                    wc_get_template_part('content', 'product');
                }
            }

            woocommerce_product_loop_end();

            /**
             * Hook: woocommerce_after_shop_loop.
             *
             * @hooked woocommerce_pagination - 10
             */
            do_action('woocommerce_after_shop_loop');
        } else {
            /**
             * Hook: woocommerce_no_products_found.
             *
             * @hooked wc_no_products_found - 10
             */
            do_action('woocommerce_no_products_found');
        }
        ?>
    </div>
</div>
<?php
/**
 * Hook: woocommerce_after_main_content.
 */
do_action('woocommerce_after_main_content');

get_footer('shop');
