<?php
/**
 * Thème « coworking » : purement visuel.
 * Toute la logique métier (hooks WooCommerce, sessions, API, features Mon compte…) est dans le
 * mu-plugin : wp-content/mu-plugins/includes/theme-metier.inc.php.
 */
if (!defined('ABSPATH')) {
    exit;
}

define('CW_DIR', get_template_directory());
define('CW_URI', get_template_directory_uri());

require_once CW_DIR . '/inc/icons.php';
require_once CW_DIR . '/inc/menus.php';
require_once CW_DIR . '/inc/template-tags.php';
require_once CW_DIR . '/inc/woocommerce.php';
require_once CW_DIR . '/inc/shop-vitrine.php';  // boutique sidebar + vitrine (phase 3, variante 3)
require_once CW_DIR . '/inc/shortcodes.php';   // kit de composants [cw_*]
require_once CW_DIR . '/inc/content-pages.php'; // gabarits de pages de contenu
require_once CW_DIR . '/inc/markdown-pages.php'; // mise en forme des pages issues de Markdown GitHub
require_once CW_DIR . '/inc/checkout.php';       // panier, commande, confirmation (phase 3B)
require_once CW_DIR . '/inc/account.php';        // Mon compte connecté (phase 4)

/* ---------------------------------------------------------------------------
 * Supports
 * ------------------------------------------------------------------------- */
add_action('after_setup_theme', function () {
    load_theme_textdomain('coworking', CW_DIR . '/languages');

    add_theme_support('title-tag');
    add_theme_support('post-thumbnails');
    add_theme_support('html5', ['search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script', 'navigation-widgets']);
    add_theme_support('responsive-embeds');
    add_theme_support('automatic-feed-links');
    add_theme_support('custom-logo', [
        'height'      => 160,
        'width'       => 160,
        'flex-width'  => true,
        'flex-height' => true,
    ]);

    // WooCommerce
    add_theme_support('woocommerce');
    add_theme_support('wc-product-gallery-zoom');
    add_theme_support('wc-product-gallery-lightbox');
    add_theme_support('wc-product-gallery-slider');

    // Emplacements de menu. Les menus sont chargés par SLUG avec repli (voir inc/menus.php) :
    // aucune assignation en base n'est requise pour ce thème.
    register_nav_menus([
        'primary'        => __('Navigation principale', 'coworking'),
        'mobile'         => __('Menu mobile (optionnel)', 'coworking'),
        'footer_infos'   => __('Pied de page : Infos', 'coworking'),
        'footer_account' => __('Pied de page : Mon espace', 'coworking'),
    ]);

    add_image_size('cw-card', 720, 450, true);
});

/* ---------------------------------------------------------------------------
 * Styles et scripts
 * ------------------------------------------------------------------------- */
function cw_asset($path)
{
    $file = CW_DIR . '/assets/' . $path;
    return add_query_arg('v', file_exists($file) ? filemtime($file) : '1', CW_URI . '/assets/' . $path);
}

add_action('wp_enqueue_scripts', function () {
    // Poppins (preconnect ajouté via wp_resource_hints)
    wp_enqueue_style('cw-font', 'https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&family=Montserrat:wght@300&display=swap', [], null);

    $css = ['tokens', 'base', 'layout', 'components', 'header', 'footer', 'entry'];
    $prev = ['cw-font'];
    foreach ($css as $name) {
        $handle = 'cw-' . $name;
        wp_enqueue_style($handle, cw_asset("css/$name.css"), $prev, null);
        $prev = [$handle];
    }
    // Kit de composants de contenu (shortcodes [cw_*], gabarits de pages)
    wp_enqueue_style('cw-content', cw_asset('css/content.css'), ['cw-entry'], null);
    // Base WooCommerce (remplace les feuilles par défaut, voir inc/woocommerce.php) : chargée AVANT les pages-*.css
    $wc = class_exists('WooCommerce');
    if ($wc) {
        wp_enqueue_style('cw-woocommerce', cw_asset('css/woocommerce.css'), ['cw-content'], null);
    }
    // CSS propres aux pages : tout fichier assets/css/pages-*.css est chargé automatiquement (après content.css et woocommerce.css)
    foreach (glob(CW_DIR . '/assets/css/pages-*.css') ?: [] as $file) {
        $name = basename($file, '.css');
        wp_enqueue_style('cw-' . $name, CW_URI . '/assets/css/' . $name . '.css', $wc ? ['cw-content', 'cw-woocommerce'] : ['cw-content'], filemtime($file));
    }
    if (is_front_page()) {
        wp_enqueue_style('cw-home', cw_asset('css/home.css'), ['cw-entry'], null);
    }

    wp_enqueue_script('cw-theme', cw_asset('js/theme.js'), [], null, ['in_footer' => true, 'strategy' => 'defer']);
    wp_enqueue_script('cw-content', cw_asset('js/content.js'), [], null, ['in_footer' => true, 'strategy' => 'defer']);
    if ($wc) {
        wp_enqueue_script('cw-woocommerce', cw_asset('js/woocommerce.js'), [], null, ['in_footer' => true, 'strategy' => 'defer']);
    }

    if (is_front_page()) {
        wp_enqueue_script('cw-stats', cw_asset('js/stats.js'), [], null, ['in_footer' => true, 'strategy' => 'defer']);
        wp_add_inline_script('cw-stats', 'window.CW_STATS_URL=' . wp_json_encode(rest_url('cowo/v1/stats')) . ';', 'before');
    }

    // Les styles de blocs ne servent pas : contenu classique / shortcodes
    wp_dequeue_style('wp-block-library');
    wp_dequeue_style('wp-block-library-theme');
    wp_dequeue_style('classic-theme-styles');
    wp_dequeue_style('global-styles');

    // CSS visuels hérités du thème Liquid, chargés par le mu-plugin (css/front/*) : ils ciblent
    // .vc_row, .ld-*, .titlebar, #header, .stats… et dégraderaient ce thème. Retirés côté thème ;
    // à supprimer du mu-plugin en phase 2 (les CSS boutique / mon-compte / calendrier restent chargés).
    foreach (['front/theme', 'front/header', 'front/content', 'front/faq/faq', 'front/reglement-interieur/reglement-interieur'] as $legacy) {
        wp_dequeue_style($legacy);
    }
}, 20);

add_filter('wp_resource_hints', function ($urls, $relation) {
    if ($relation === 'preconnect') {
        $urls[] = 'https://fonts.googleapis.com';
        $urls[] = ['href' => 'https://fonts.gstatic.com', 'crossorigin' => 'anonymous'];
    }
    return $urls;
}, 10, 2);

// Classe .js dès le <head> (le CSS du menu mobile en dépend, sans JS le menu reste visible)
add_action('wp_head', function () {
    echo "<script>document.documentElement.classList.add('js');</script>\n";
    echo '<meta name="theme-color" content="#f2af10">' . "\n";
}, 0);

// Les images du contenu : chargement différé
add_filter('wp_lazy_loading_enabled', '__return_true');

// Longueur et suffixe des extraits
add_filter('excerpt_length', function () {
    return 28;
});
add_filter('excerpt_more', function () {
    return '…';
});

// Le menu burger et les liens « sauter » ont besoin d'un id stable sur le contenu
add_filter('body_class', function ($classes) {
    $classes[] = 'cw';
    return $classes;
});

// Précharge la photo du hero (LCP) sur l'accueil
add_action('wp_head', function () {
    if (is_front_page()) {
        echo '<link rel="preload" as="image" href="' . esc_url(cw_upload('2020/05/20200524_115733.jpg')) . '" fetchpriority="high">' . "\n";
    }
}, 1);
