<?php
/**
 * Pages dont le contenu vient de fichiers Markdown hébergés sur GitHub.
 *
 * Le mu-plugin (plugins/acf.php, filtre the_content priorité 1) remplace post_content par le HTML issu du Markdown
 * du dépôt coworking-metz/Documents quand l'option ACF « importer_depuis_github » est cochée : c'est le cas de
 * reglement-interieur, faq et mentions-legales (le post_content de ces pages en base est donc ignoré).
 * Ici, on met en forme ce HTML au rendu (priorité 15), SANS toucher à la base ni au dépôt : mêmes mots, même ordre.
 */
if (!defined('ABSPATH')) {
    exit;
}

/** Slugs → transformations appliquées au HTML issu du Markdown. */
function cw_markdown_profiles()
{
    return apply_filters('cw_markdown_profiles', [
        'reglement-interieur' => ['h1', 'principles', 'subheads'],
        'faq'                 => ['faq'],
        'mentions-legales'    => ['h1'],
    ]);
}

add_filter('the_content', 'cw_markdown_enhance', 15);
function cw_markdown_enhance($html)
{
    $post = get_post();
    if (!$post || $post->post_type !== 'page' || !get_post_meta($post->ID, 'importer_depuis_github', true)) {
        return $html;
    }
    if (strpos($html, '<div class="container">') !== 0) {
        return $html; // échec de l'import (GitHub injoignable…) : on ne touche à rien
    }
    $profile = cw_markdown_profiles()[$post->post_name] ?? ['h1'];

    if (in_array('h1', $profile, true)) {
        // Le titre de la page est déjà un h1 : les h1 du Markdown deviennent des h2
        $html = preg_replace('#<h1([^>]*)>(.*?)</h1>#is', '<h2$1>$2</h2>', $html);
    }
    if (in_array('principles', $profile, true)) {
        // Suite de citations « **N Titre** texte » : grille de cartes
        $html = preg_replace_callback('#(?:<blockquote>\s*<p><strong>.*?</strong><br />\s*.*?</p>\s*</blockquote>\s*){2,}#is', function ($run) {
            preg_match_all('#<blockquote>\s*<p><strong>(.*?)</strong><br />\s*(.*?)</p>\s*</blockquote>#is', $run[0], $m, PREG_SET_ORDER);
            $out = '<div class="cw-cards cw-cards--3 cw-cards--principles">';
            foreach ($m as $q) {
                $num = '';
                $title = $q[1];
                if (preg_match('/^(\d+)\s+(.*)$/su', $q[1], $nm)) {
                    $num = '<span class="cw-card__icon cw-card__num">' . $nm[1] . '</span> ';
                    $title = $nm[2];
                }
                $out .= '<div class="cw-kcard"><div class="cw-kcard__body">' . $num . '<p class="cw-kcard__title">' . $title . '</p><p>' . $q[2] . '</p></div></div>';
            }
            return $out . '</div>';
        }, $html);
    }
    if (in_array('subheads', $profile, true)) {
        // <ul><li><strong>Titre</strong></li></ul> et <p><strong>Titre court</strong></p> => h4 ; gras long isolé => encart règle
        $html = preg_replace('#<ul>\s*<li><strong>([^<]+)</strong></li>\s*</ul>#u', '<h4>$1</h4>', $html);
        $html = preg_replace_callback('#<p><strong>([^<]+)</strong></p>#u', function ($m) {
            if (mb_strlen(html_entity_decode($m[1], ENT_QUOTES, 'UTF-8')) <= 70) {
                return '<h4>' . $m[1] . '</h4>';
            }
            return cw_sc_callout(['type' => 'rule'], '<strong>' . $m[1] . '</strong>');
        }, $html);
    }
    if (in_array('faq', $profile, true)) {
        $html = cw_markdown_faq($html);
    }
    return $html;
}

/** Les h4 du Markdown deviennent les questions d'un accordéon avec recherche. */
function cw_markdown_faq($html)
{
    $parts = preg_split('#(<h4[^>]*>.*?</h4>)#is', $html, -1, PREG_SPLIT_DELIM_CAPTURE);
    if (count($parts) < 5) {
        return $html;
    }
    $before = preg_replace('#^<div class="container">\s*#', '', $parts[0]);
    $pairs = [];
    for ($i = 1; $i < count($parts); $i += 2) {
        $q = trim(html_entity_decode(wp_strip_all_tags($parts[$i]), ENT_QUOTES, 'UTF-8'));
        $a = $parts[$i + 1] ?? '';
        if ($i + 2 >= count($parts)) {
            $a = preg_replace('#\s*</div>\s*$#', '', $a); // ferme le conteneur .container
        }
        $pairs[] = [$q, trim($a)];
    }
    return '<div class="container">' . $before . cw_faq_html($pairs, ['search' => 'yes']) . '</div>';
}
