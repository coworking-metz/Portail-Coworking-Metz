<?php
if (!defined('ABSPATH')) {
    exit;
}

/** Lien panier avec compteur (mis à jour par les fragments WooCommerce). */
function cw_cart_link()
{
    if (!function_exists('WC')) {
        return '';
    }
    $count = (WC()->cart) ? (int) WC()->cart->get_cart_contents_count() : 0;
    $label = $count > 0
        ? sprintf(_n('Panier : %d article', 'Panier : %d articles', $count, 'coworking'), $count)
        : __('Panier (vide)', 'coworking');
    return '<a class="cw-iconlink cw-cart" href="' . esc_url(wc_get_cart_url()) . '" aria-label="' . esc_attr($label) . '">'
        . cw_icon('cart', 22)
        . '<span class="cw-badge' . ($count ? '' : ' is-empty') . '" aria-hidden="true">' . $count . '</span></a>';
}

add_filter('woocommerce_add_to_cart_fragments', function ($fragments) {
    $fragments['a.cw-cart'] = cw_cart_link();
    return $fragments;
});

/** Lien Mon compte : état connecté / déconnecté. */
function cw_account_link($class = 'cw-iconlink cw-account')
{
    $url = function_exists('wc_get_page_permalink') ? wc_get_page_permalink('myaccount') : wp_login_url();
    if (is_user_logged_in()) {
        $user = wp_get_current_user();
        // Le libellé reste « Mon compte » (on n'affiche pas le nom) ; le nom n'est donné qu'aux lecteurs d'écran.
        return '<a class="' . esc_attr($class) . ' is-in" href="' . esc_url($url) . '" aria-label="Mon compte (connecté en tant que ' . esc_attr($user->display_name) . ')">'
            . cw_icon('user', 22) . '<span class="cw-iconlink__label">Mon compte</span></a>';
    }
    return '<a class="' . esc_attr($class) . '" href="' . esc_url($url) . '" aria-label="Connexion à mon compte">'
        . cw_icon('user', 22) . '<span class="cw-iconlink__label">Compte</span></a>';
}

// Enveloppes WooCommerce : le thème ouvre déjà <main>, on remplace les enveloppes par défaut.
add_action('init', function () {
    remove_action('woocommerce_before_main_content', 'woocommerce_output_content_wrapper', 10);
    remove_action('woocommerce_after_main_content', 'woocommerce_output_content_wrapper_end', 10);
    remove_action('woocommerce_sidebar', 'woocommerce_get_sidebar', 10);
    remove_action('woocommerce_before_main_content', 'woocommerce_breadcrumb', 20);
    add_action('woocommerce_before_main_content', function () {
        echo '<div class="cw-section cw-section--tight"><div class="cw-container cw-wc">';
    }, 10);
    add_action('woocommerce_after_main_content', function () {
        echo '</div></div>';
    }, 10);
});

// Nombre de produits par ligne (la grille est en réalité fluide, voir assets/css/pages-shop.css)
add_filter('loop_shop_columns', function () {
    return 4;
});

/* ---------------------------------------------------------------------------
 * Phase 3A : base WooCommerce, boutique, fiche produit
 * ------------------------------------------------------------------------- */

/**
 * Feuilles WooCommerce par défaut remplacées par assets/css/woocommerce.css + pages-shop.css.
 * Phase 4 : « Mon compte » est entièrement habillé par assets/css/pages-account.css, l'exception est supprimée.
 * Filtre `cw_wc_default_css` (défaut false) pour forcer le retour aux feuilles par défaut.
 * Restent chargés : select2, photoswipe (lightbox de la galerie), les CSS des plugins (TM EPO, Stripe…).
 */
add_filter('woocommerce_enqueue_styles', function ($styles) {
    if (apply_filters('cw_wc_default_css', false)) {
        return $styles;
    }
    unset($styles['woocommerce-layout'], $styles['woocommerce-smallscreen'], $styles['woocommerce-general']);
    return $styles;
});
// Feuille des marques (brands.css) : inutile (aucune marque utilisée)
add_action('wp_enqueue_scripts', function () {
    if (!apply_filters('cw_wc_default_css', false)) {
        wp_dequeue_style('brands-styles');
    }
}, 100);

// Fil d'Ariane WooCommerce : même balisage que cw_breadcrumb() (.cw-breadcrumb)
add_filter('woocommerce_breadcrumb_defaults', function ($d) {
    return array_merge($d, [
        'delimiter'   => '',
        'wrap_before' => '<nav class="cw-breadcrumb woocommerce-breadcrumb" aria-label="' . esc_attr__('Fil d\'Ariane', 'coworking') . '"><ol>',
        'wrap_after'  => '</ol></nav>',
        'before'      => '<li>',
        'after'       => '</li>',
        'home'        => 'Accueil',
    ]);
});

// Cartes de produits : le lien et le titre sont posés par woocommerce/content-product.php
add_action('init', function () {
    remove_action('woocommerce_before_shop_loop_item', 'woocommerce_template_loop_product_link_open', 10);
    remove_action('woocommerce_after_shop_loop_item', 'woocommerce_template_loop_product_link_close', 5);
    remove_action('woocommerce_shop_loop_item_title', 'woocommerce_template_loop_product_title', 10);
    // Barre d'outils (résultats + tri) : enveloppe flex
    add_action('woocommerce_before_shop_loop', function () {
        echo '<div class="cw-shop__toolbar">';
    }, 15);
    add_action('woocommerce_before_shop_loop', function () {
        echo '</div>';
    }, 35);
    // Étiquette « rupture de stock » sur la vignette
    add_action('woocommerce_before_shop_loop_item_title', function () {
        global $product;
        if ($product && !$product->is_in_stock()) {
            echo '<span class="cw-badge-stock cw-badge-stock--media">' . esc_html__('Out of stock', 'woocommerce') . '</span>';
        }
    }, 9);
});

// Produits liés / de vente incitative : 3 colonnes
add_filter('woocommerce_output_related_products_args', function ($args) {
    $args['posts_per_page'] = 3;
    $args['columns'] = 3;
    return $args;
});
add_filter('woocommerce_upsell_display_args', function ($args) {
    $args['posts_per_page'] = 3;
    $args['columns'] = 3;
    return $args;
});
add_filter('woocommerce_pagination_args', function ($args) {
    $args['prev_text'] = '<span aria-hidden="true">&larr;</span><span class="screen-reader-text">Page précédente</span>';
    $args['next_text'] = '<span aria-hidden="true">&rarr;</span><span class="screen-reader-text">Page suivante</span>';
    return $args;
});

/** Résident-e Bliiida : sections « Tickets / Abos » et « Tarifs réduits » de la boutique atténuées (équivalent thème du <style> de residents-blida.php). */
add_filter('body_class', function ($classes) {
    if (is_page('la-boutique') && function_exists('current_user_can_resident_blida') && current_user_can_resident_blida()) {
        $classes[] = 'cw-resident-blida';
    }
    return $classes;
});

/** Catégories de produits à proposer en pastilles (non vides, hors « Masqués » et « Non classé »). */
function cw_shop_categories()
{
    $terms = get_terms([
        'taxonomy'   => 'product_cat',
        'hide_empty' => true,
        'parent'     => 0,
        'orderby'    => 'name',
        'exclude'    => array_filter([(int) get_option('default_product_cat'), (int) ((get_term_by('slug', 'masques', 'product_cat') ?: (object) ['term_id' => 0])->term_id)]),
    ]);
    if (is_wp_error($terms)) {
        return [];
    }
    // hide_empty compte aussi les produits non visibles : on ne garde que les catégories qui affichent au moins un produit
    return array_values(array_filter($terms, function ($t) {
        return (int) $t->count > 0;
    }));
}

/** Pastilles de catégories (filtre simple : un lien par catégorie). */
function cw_shop_category_nav()
{
    $cats = cw_shop_categories();
    if (count($cats) < 2) {
        return;
    }
    $current = is_tax('product_cat') ? get_queried_object_id() : 0;
    echo '<nav class="cw-shop__cats" aria-label="Catégories de produits"><ul>';
    printf(
        '<li><a class="cw-chip%s" href="%s"%s>Tous les produits</a></li>',
        $current ? '' : ' is-active',
        esc_url(wc_get_page_permalink('shop')),
        $current ? '' : ' aria-current="page"'
    );
    foreach ($cats as $t) {
        $on = ((int) $t->term_id === (int) $current);
        printf(
            '<li><a class="cw-chip%s" href="%s"%s>%s <span class="cw-chip__n">%d</span></a></li>',
            $on ? ' is-active' : '',
            esc_url(get_term_link($t)),
            $on ? ' aria-current="page"' : '',
            esc_html($t->name),
            (int) $t->count
        );
    }
    echo '</ul></nav>';
}

/** Extrait court d'une carte produit (texte brut, ~16 mots). */
function cw_loop_excerpt($product)
{
    $txt = wp_strip_all_tags(do_shortcode($product->get_short_description()));
    return $txt === '' ? '' : wp_trim_words($txt, 14, '…');
}


/* ---------------------------------------------------------------------------
 * La page de référence de la boutique est « La boutique » (/la-boutique/).
 * L'archive WooCommerce /boutique/ (page « boutique », ID 4) n'est plus accessible : redirection 301.
 * Les fiches produit gardent leur adresse (/boutique/<produit>/), les catégories et la recherche produit aussi.
 * Aucun changement en base : on ne touche pas au réglage « Page boutique » de WooCommerce.
 * ------------------------------------------------------------------------- */
function cw_shop_reference_url()
{
    $page = get_page_by_path('la-boutique');
    return $page ? get_permalink($page) : home_url('/la-boutique/');
}

add_action('template_redirect', function () {
    if (!function_exists('is_shop') || !is_shop() || is_search() || is_product_taxonomy()) {
        return;
    }
    if (is_page('la-boutique')) {
        return;
    }
    wp_safe_redirect(cw_shop_reference_url(), 301);
    exit;
}, 5);

// Tous les liens « retour à la boutique » générés par WooCommerce (panier vide, fil d'Ariane, notices…)
add_filter('woocommerce_get_shop_page_permalink', function () {
    return cw_shop_reference_url();
});
