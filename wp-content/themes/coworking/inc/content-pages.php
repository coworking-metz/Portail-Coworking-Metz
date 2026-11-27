<?php
/**
 * Gabarits de pages de contenu : choix de la variante et rendu du contenu avec son contexte.
 *
 * Variantes (template-parts/page-{variante}.php) :
 *  - long  : en-tête + colonne de lecture + sommaire latéral collant (desktop) + « retour en haut » + date de mise à jour.
 *            Choisie automatiquement si le contenu contient [cw_toc] (ou s'il est long et bien structuré).
 *  - short : en-tête (titre + accroche [cw_intro]) + colonne de lecture simple. Variante par défaut.
 *  - landing : page vitrine (phase 2B) : pas d'en-tête de page ni de colonne de lecture ; le contenu commence par [cw_hero]
 *            puis des [cw_section] pleine largeur. Forcée par slug (cw_layout_by_slug), jamais choisie automatiquement.
 *  - plain : ancien rendu générique, pour les pages qui utilisent encore des shortcodes vc_* / ld_* ou WooCommerce
 *            (leur mise en page appartient à d'autres phases).
 * Sélection par slug sans toucher à la base : filtre `cw_page_layout` (ou un fichier page-{slug}.php, prioritaire).
 */
if (!defined('ABSPATH')) {
    exit;
}

/** Variante imposée par slug (sans rien écrire en base). Les pages Markdown GitHub n'ont pas de [cw_toc] dans leur contenu. */
function cw_layout_by_slug()
{
    return [
        'reglement-interieur' => 'long', 'faq' => 'short', 'mentions-legales' => 'short',
        // Phase 2B : pages « vitrine » (hero plein cadre + sections pleine largeur)
        'nous-rejoindre' => 'landing', 'partenaire' => 'landing', 'contact' => 'landing',
    ];
}

/** Variante de gabarit pour la page courante : 'long' | 'short' | 'plain' | 'landing'. */
function cw_page_layout($post = null)
{
    $post = get_post($post);
    if (!$post) {
        return 'plain';
    }
    $content = (string) $post->post_content;
    $slug = $post->post_name;

    $forced = apply_filters('cw_page_layout', null, $slug, $post);
    if ($forced === null && isset(cw_layout_by_slug()[$slug])) {
        $forced = cw_layout_by_slug()[$slug];
    }
    if (in_array($forced, ['long', 'short', 'plain', 'landing'], true)) {
        return $forced;
    }

    $woo = function_exists('is_woocommerce') && (is_cart() || is_checkout() || is_account_page() || is_shop());
    if ($woo || preg_match('/\[(vc_|ld_)/', $content)) {
        return 'plain';
    }
    if (strpos($content, '[cw_toc') !== false) {
        return 'long';
    }
    // Long et structuré : plus de 6000 caractères et au moins 3 titres h2/h3
    if (strlen(wp_strip_all_tags($content)) > 6000 && preg_match_all('#<h[23][\s>]#i', $content) >= 3) {
        return 'long';
    }
    return 'short';
}

/**
 * Rend le contenu de l'article courant avec le contexte du kit (accroche capturée pour l'en-tête,
 * sommaire latéral). Retourne ['html' => , 'intro' => , 'toc' => ].
 */
function cw_page_content($sidebar = false)
{
    $GLOBALS['cw_ctx'] = ['sidebar' => (bool) $sidebar, 'capture' => true, 'intro' => '', 'toc' => ''];
    ob_start();
    the_content();
    $html = ob_get_clean();
    $ctx = $GLOBALS['cw_ctx'];
    unset($GLOBALS['cw_ctx']);
    return ['html' => $html, 'intro' => $ctx['intro'], 'toc' => $ctx['toc']];
}

/** Classes de la page : variante + mise en page. */
add_filter('body_class', function ($classes) {
    if (is_page()) {
        $classes[] = 'cw-layout-' . cw_page_layout();
    }
    return $classes;
});

/* ---------------------------------------------------------------------------
 * Articles : temps de lecture, partage discret
 * ------------------------------------------------------------------------- */

/** Temps de lecture estimé (minutes), ~220 mots/min. */
function cw_reading_time($post = null)
{
    $post = get_post($post);
    $words = str_word_count(wp_strip_all_tags(strip_shortcodes((string) $post->post_content)));
    return max(1, (int) ceil($words / 220));
}

/** Rangée de partage sans script tiers : e-mail, LinkedIn, Facebook, X et copie du lien. */
function cw_share_links($post = null)
{
    $post = get_post($post);
    $url = get_permalink($post);
    $title = get_the_title($post);
    $u = rawurlencode($url);
    $t = rawurlencode($title);
    $links = [
        ['mail', 'E-mail', 'mailto:?subject=' . $t . '&body=' . $u],
        ['x', 'X', 'https://twitter.com/intent/tweet?url=' . $u . '&text=' . $t],
        ['facebook', 'Facebook', 'https://www.facebook.com/sharer/sharer.php?u=' . $u],
        ['link', 'LinkedIn', 'https://www.linkedin.com/sharing/share-offsite/?url=' . $u],
    ];
    $out = '<div class="cw-share"><span class="cw-share__label">Partager</span>';
    foreach ($links as $l) {
        $out .= '<a href="' . esc_url($l[2]) . '" target="_blank" rel="noopener noreferrer">' . ($l[0] === 'link' ? '' : cw_kit_icon($l[0], 16)) . esc_html($l[1]) . '</a>';
    }
    $out .= '<button type="button" data-cw-copy="' . esc_attr($url) . '">' . cw_kit_icon('link', 16) . '<span>Copier le lien</span></button></div>';
    return $out;
}

/* ---------------------------------------------------------------------------
 * Extraits et balises meta des articles encore écrits en shortcodes de builder
 * ------------------------------------------------------------------------- */

/** Extrait lisible : extrait manuel, sinon début du contenu sans shortcodes ni balises. */
function cw_excerpt($post = null, $words = 28)
{
    $post = get_post($post);
    if (has_excerpt($post)) {
        return get_the_excerpt($post);
    }
    $c = preg_replace('#\[/?(?:vc_|ld_|cw_)[a-z_]*[^\]]*\]#', ' ', (string) $post->post_content);
    return wp_trim_words(wp_strip_all_tags(strip_shortcodes($c)), $words, '…');
}

/**
 * plugins/og.php (mu-plugin) met post_content brut dans <meta name="description"> : on le nettoie le temps
 * de l'exécution de wp_head UNIQUEMENT. wp_head s'exécute AVANT le corps de la page : le contenu d'origine
 * doit absolument être restauré ensuite (priorité maximale), sinon the_content() n'affiche qu'un extrait.
 * Rien n'est écrit en base. À retirer quand og.php appliquera strip_shortcodes() lui-même.
 */
$cw_post_content_origine = null;
add_action('wp_head', function () use (&$cw_post_content_origine) {
    global $post;
    if (is_singular() && $post instanceof WP_Post && !has_excerpt($post)) {
        $cw_post_content_origine = $post->post_content;
        $post->post_content = cw_excerpt($post, 40);
    }
}, 0);
add_action('wp_head', function () use (&$cw_post_content_origine) {
    global $post;
    if ($cw_post_content_origine !== null && $post instanceof WP_Post) {
        $post->post_content = $cw_post_content_origine;
        $cw_post_content_origine = null;
    }
}, PHP_INT_MAX);
