<?php
if (!defined('ABSPATH')) {
    exit;
}

/** URL d'un média du site (dossier uploads). */
function cw_upload($path)
{
    return content_url('uploads/' . ltrim($path, '/'));
}

function cw_logo_url()
{
    return cw_upload('2016/04/logo-le-poulailler-seul-carre.png');
}

/** Page « Nous rejoindre » (journée d'essai gratuite). */
function cw_join_url()
{
    return home_url('/nous-rejoindre/');
}

/**
 * Logo du Poulailler : SVG officiel (texte vectorisé, fond transparent), variante claire pour fond sombre
 * quand la classe contient « cw-brand--light ». Le « depuis 2014 » reste en HTML pour l'accessibilité et le style.
 */
function cw_brand($class = 'cw-brand')
{
    $light = strpos($class, 'cw-brand--light') !== false;
    $file  = $light ? 'logo-poulailler-blanc.svg' : 'logo-poulailler.svg';
    $path  = get_theme_file_path('assets/img/' . $file);
    $url   = get_theme_file_uri('assets/img/' . $file) . '?v=' . (file_exists($path) ? filemtime($path) : 1);
    ob_start(); ?>
    <a class="<?= esc_attr($class) ?>" href="<?= esc_url(home_url('/')) ?>" rel="home" aria-label="Le Poulailler, Coworking Metz — accueil">
        <img class="cw-brand__logo" src="<?= esc_url($url) ?>" alt="Le Poulailler — Coworking Metz" width="150" height="44">
        <span class="cw-brand__since">depuis 2014</span>
    </a>
    <?php
    return ob_get_clean();
}

/** Image d'un média par ID, avec srcset, chargement différé et repli sur une URL. */
function cw_img($id, $size = 'large', $attr = [])
{
    $attr = array_merge(['loading' => 'lazy', 'decoding' => 'async'], $attr);
    return wp_get_attachment_image((int) $id, $size, false, $attr);
}

/** Fil d'Ariane léger (pages, articles). */
function cw_breadcrumb()
{
    if (is_front_page()) {
        return;
    }
    $items = [['Accueil', home_url('/')]];
    if (is_singular('post')) {
        $blog = (int) get_option('page_for_posts');
        if ($blog) {
            $items[] = [get_the_title($blog), get_permalink($blog)];
        }
    } elseif (is_page()) {
        foreach (array_reverse(get_post_ancestors(get_the_ID())) as $anc) {
            $items[] = [get_the_title($anc), get_permalink($anc)];
        }
    }
    echo '<nav class="cw-breadcrumb" aria-label="Fil d\'Ariane"><ol>';
    foreach ($items as $it) {
        echo '<li><a href="' . esc_url($it[1]) . '">' . esc_html($it[0]) . '</a></li>';
    }
    echo '<li aria-current="page">' . esc_html(wp_strip_all_tags(cw_current_title())) . '</li></ol></nav>';
}

function cw_current_title()
{
    if (is_home() && get_option('page_for_posts')) {
        return get_the_title(get_option('page_for_posts'));
    }
    if (is_search()) {
        return 'Recherche';
    }
    if (is_archive()) {
        return get_the_archive_title();
    }
    if (is_404()) {
        return 'Page introuvable';
    }
    return get_the_title();
}

/** Date lisible (fr). */
function cw_posted_on()
{
    return '<time datetime="' . esc_attr(get_the_date('c')) . '">' . esc_html(get_the_date()) . '</time>';
}

/** Pagination des archives. */
function cw_pagination()
{
    $links = paginate_links([
        'type'      => 'list',
        'prev_text' => '← Précédent',
        'next_text' => 'Suivant →',
    ]);
    if ($links) {
        echo '<nav class="cw-pagination" aria-label="Pagination">' . $links . '</nav>';
    }
}

/** Prix d'un produit WooCommerce formaté « 80 € » ; repli sur la valeur reprise du contenu. */
function cw_product_price($product_id, $fallback)
{
    if (function_exists('wc_get_product')) {
        $p = wc_get_product($product_id);
        if ($p && $p->get_status() === 'publish' && $p->get_price() !== '') {
            $price = (float) wc_get_price_to_display($p);
            if ($price > 0) {
                return rtrim(rtrim(number_format($price, 2, ',', ' '), '0'), ',') . "\u{00A0}€";
            }
        }
    }
    return $fallback;
}
