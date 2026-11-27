<?php
/**
 * Kit de composants de contenu : shortcodes [cw_*].
 *
 * Le contenu en base reste du texte/HTML simple, éditable à la main. Chaque composant est rendu ici
 * avec un markup propre ; le style est dans assets/css/content.css, le comportement dans assets/js/content.js.
 * Mode d'emploi complet : STYLEGUIDE.md à la racine du thème.
 */
if (!defined('ABSPATH')) {
    exit;
}

/* ---------------------------------------------------------------------------
 * Utilitaires
 * ------------------------------------------------------------------------- */

/** Icônes supplémentaires du kit (en plus de inc/icons.php) : même style filaire. */
function cw_kit_icon($name, $size = 22, $class = '')
{
    static $extra = [
        'info'     => '<circle cx="12" cy="12" r="10"/><path d="M12 16v-4M12 8h.01"/>',
        'alert'    => '<path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3z"/><path d="M12 9v4M12 17h.01"/>',
        'bulb'     => '<path d="M15 14c.2-1 .7-1.7 1.5-2.5 1-.9 1.5-2.2 1.5-3.5A6 6 0 0 0 6 8c0 1 .2 2.2 1.5 3.5.7.7 1.3 1.5 1.5 2.5"/><path d="M9 18h6M10 22h4"/>',
        'download' => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="m7 10 5 5 5-5M12 15V3"/>',
        'external' => '<path d="M15 3h6v6M10 14 21 3"/><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/>',
        'scale'    => '<path d="m16 16 3-8 3 8c-.87.65-1.92 1-3 1s-2.13-.35-3-1zM2 16l3-8 3 8c-.87.65-1.92 1-3 1s-2.13-.35-3-1zM7 21h10M12 3v18M3 7h2c2 0 5-1 7-2 2 1 5 2 7 2h2"/>',
        'shield'   => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>',
        'book'     => '<path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/>',
        'clock'    => '<circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/>',
        'phone'    => '<rect x="5" y="2" width="14" height="20" rx="2"/><path d="M12 18h.01"/>',
        'up'       => '<path d="m18 15-6-6-6 6"/>',
        'share'    => '<circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><path d="m8.59 13.51 6.83 3.98M15.41 6.51l-6.82 3.98"/>',
        'link'     => '<path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/>',
        'search'   => '<circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>',
        'help'     => '<circle cx="12" cy="12" r="10"/><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3M12 17h.01"/>',
        'file'     => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6M8 13h8M8 17h8"/>',
    ];
    if (isset($extra[$name])) {
        return '<svg class="' . esc_attr(trim('cw-icon ' . $class)) . '" width="' . (int) $size . '" height="' . (int) $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $extra[$name] . '</svg>';
    }
    return cw_icon($name, $size, $class);
}

/**
 * Nettoie le contenu intérieur d'un shortcode après wpautop : retire les <br> et <p> orphelins,
 * rééquilibre les <p>, enveloppe un texte nu dans <p>, puis exécute les shortcodes imbriqués.
 */
function cw_inner($content)
{
    $c = trim((string) $content);
    $c = preg_replace('#^(\s*(</p>|<br\s*/?>))+#i', '', $c);
    $c = preg_replace('#((<p>|<br\s*/?>)\s*)+$#i', '', $c);
    $c = trim($c);
    if ($c === '') {
        return '';
    }
    $open = preg_match_all('#<p[\s>]#i', $c);
    $close = preg_match_all('#</p>#i', $c);
    if ($close > $open) {
        $c = '<p>' . $c;
    } elseif ($open > $close) {
        $c .= '</p>';
    }
    if (!preg_match('#<(p|ul|ol|div|h[1-6]|table|figure|details|blockquote|pre|section|aside|nav|hr)[\s>/]#i', $c)) {
        $c = '<p>' . $c . '</p>';
    }
    $c = do_shortcode($c);
    // [cw_figure] seul sur sa ligne : wpautop l'a enveloppé dans un <p> (invalide autour d'un <figure>)
    $c = preg_replace('#<p>\s*(<figure\b.*?</figure>)\s*</p>#is', '$1', $c);
    return preg_replace('#<p>\s*</p>#i', '', $c);
}

/** Enfants [tag …]…[/tag] d'un conteneur : liste de [attributs, contenu brut]. */
function cw_children($content, $tag)
{
    $out = [];
    if (!preg_match_all('/' . get_shortcode_regex([$tag]) . '/', (string) $content, $m, PREG_SET_ORDER)) {
        return $out;
    }
    foreach ($m as $x) {
        if ($x[1] === '[' && $x[6] === ']') {
            continue;
        }
        $atts = shortcode_parse_atts($x[3]);
        $out[] = [is_array($atts) ? $atts : [], $x[5] ?? ''];
    }
    return $out;
}

function cw_attr_id($id)
{
    return $id !== '' ? ' id="' . esc_attr(sanitize_title($id)) . '"' : '';
}

/** Une icône du kit, ou un emoji / texte court passé tel quel. */
function cw_icon_or_text($icon, $size = 24)
{
    $icon = trim((string) $icon);
    if ($icon === '') {
        return '';
    }
    $svg = preg_match('/^[a-z0-9-]+$/', $icon) ? cw_kit_icon($icon, $size) : '';
    return $svg !== '' ? $svg : '<span class="cw-emoji" aria-hidden="true">' . esc_html($icon) . '</span>';
}

/* ---------------------------------------------------------------------------
 * Mise en page : section, intro, lead
 * ------------------------------------------------------------------------- */

/** [cw_section tone="plain|cream|ink|yellow" title="" eyebrow="" lead="" id=""]…[/cw_section] */
add_shortcode('cw_section', function ($atts, $content = '') {
    $a = shortcode_atts(['tone' => 'plain', 'title' => '', 'eyebrow' => '', 'lead' => '', 'id' => '', 'align' => 'left'], $atts, 'cw_section');
    $tone = in_array($a['tone'], ['plain', 'cream', 'ink', 'yellow'], true) ? $a['tone'] : 'plain';
    $head = '';
    if ($a['title'] !== '' || $a['eyebrow'] !== '') {
        $head = '<header class="cw-sec__head' . ($a['align'] === 'center' ? ' cw-center' : '') . '">'
            . ($a['eyebrow'] !== '' ? '<p class="cw-eyebrow">' . esc_html($a['eyebrow']) . '</p>' : '')
            . ($a['title'] !== '' ? '<h2 class="cw-sec__title">' . wp_kses_post($a['title']) . '</h2>' : '')
            . ($a['lead'] !== '' ? '<p class="cw-lead">' . wp_kses_post($a['lead']) . '</p>' : '')
            . '</header>';
    }
    return '<section class="cw-sec cw-sec--' . $tone . ($a['align'] === 'center' ? ' cw-sec--center' : '') . '"' . cw_attr_id($a['id']) . '><div class="cw-sec__inner">'
        . $head . '<div class="cw-sec__body">' . cw_inner($content) . '</div></div></section>';
});

/** [cw_lead]Paragraphe d'accroche[/cw_lead] */
add_shortcode('cw_lead', function ($atts, $content = '') {
    return '<p class="cw-lead">' . wp_kses_post(trim(preg_replace('#</?p[^>]*>|<br\s*/?>#i', ' ', do_shortcode((string) $content)))) . '</p>';
});

/**
 * [cw_intro]Texte[/cw_intro] : accroche de la page. Dans les gabarits de page, elle est affichée
 * dans l'en-tête (sous le titre) ; ailleurs, c'est un simple paragraphe d'accroche.
 */
add_shortcode('cw_intro', function ($atts, $content = '') {
    $html = wp_kses_post(trim(preg_replace('#</?p[^>]*>|<br\s*/?>#i', ' ', do_shortcode((string) $content))));
    if (isset($GLOBALS['cw_ctx']) && is_array($GLOBALS['cw_ctx']) && !empty($GLOBALS['cw_ctx']['capture'])) {
        $GLOBALS['cw_ctx']['intro'] = $html;
        return '';
    }
    return '<p class="cw-lead">' . $html . '</p>';
});

/* ---------------------------------------------------------------------------
 * Encarts : callout, règle
 * ------------------------------------------------------------------------- */

/** [cw_callout type="info|warning|tip|danger|rule" title="" icon=""]…[/cw_callout] */
function cw_sc_callout($atts, $content = '', $tag = 'cw_callout')
{
    $a = shortcode_atts(['type' => $tag === 'cw_rule' ? 'rule' : 'info', 'title' => '', 'icon' => ''], $atts, $tag);
    $type = in_array($a['type'], ['info', 'warning', 'tip', 'danger', 'rule'], true) ? $a['type'] : 'info';
    $icons = ['info' => 'info', 'warning' => 'alert', 'tip' => 'bulb', 'danger' => 'alert', 'rule' => 'scale'];
    $roles = ['danger' => 'alert', 'warning' => 'note'];
    $icon = cw_icon_or_text($a['icon'] !== '' ? $a['icon'] : $icons[$type], 22);
    return '<aside class="cw-callout cw-callout--' . $type . '" role="' . ($roles[$type] ?? 'note') . '">'
        . '<span class="cw-callout__icon">' . $icon . '</span>'
        . '<div class="cw-callout__body">'
        . ($a['title'] !== '' ? '<p class="cw-callout__title">' . esc_html($a['title']) . '</p>' : '')
        . cw_inner($content) . '</div></aside>';
}
add_shortcode('cw_callout', 'cw_sc_callout');
/** [cw_rule title=""]…[/cw_rule] : encart « règle » (fond sombre) pour le règlement intérieur */
add_shortcode('cw_rule', 'cw_sc_callout');

/* ---------------------------------------------------------------------------
 * Étapes : [cw_steps][cw_step title=""]…[/cw_step][/cw_steps]
 * ------------------------------------------------------------------------- */
add_shortcode('cw_steps', function ($atts, $content = '') {
    $a = shortcode_atts(['start' => '1'], $atts, 'cw_steps');
    $items = cw_children($content, 'cw_step');
    if (!$items) {
        return '';
    }
    $start = max(1, (int) $a['start']);
    $out = '<ol class="cw-steps"' . ($start > 1 ? ' start="' . $start . '" style="counter-reset:cwstep ' . ($start - 1) . '"' : '') . '>';
    foreach ($items as $it) {
        $title = isset($it[0]['title']) ? (string) $it[0]['title'] : '';
        $out .= '<li class="cw-step"><div class="cw-step__body">'
            . ($title !== '' ? '<p class="cw-step__title">' . esc_html($title) . '</p>' : '')
            . cw_inner($it[1]) . '</div></li>';
    }
    return $out . '</ol>';
});
// Un [cw_step] isolé (hors [cw_steps]) ne produit rien de visible : on affiche son contenu.
add_shortcode('cw_step', function ($atts, $content = '') {
    return cw_inner($content);
});

/* ---------------------------------------------------------------------------
 * Cartes : [cw_cards cols="3"][cw_card icon="wifi" title="" url="" image="" tag=""]…[/cw_card][/cw_cards]
 * ------------------------------------------------------------------------- */
add_shortcode('cw_cards', function ($atts, $content = '') {
    $a = shortcode_atts(['cols' => '3'], $atts, 'cw_cards');
    $cols = in_array((int) $a['cols'], [2, 3, 4], true) ? (int) $a['cols'] : 3;
    $items = cw_children($content, 'cw_card');
    if (!$items) {
        return '';
    }
    $out = '<div class="cw-cards cw-cards--' . $cols . '">';
    foreach ($items as $it) {
        $c = shortcode_atts(['icon' => '', 'title' => '', 'url' => '', 'image' => '', 'tag' => '', 'cta' => '', 'iconimg' => '', 'alt' => ''], $it[0]);
        $img = '';
        if ($c['image'] !== '') {
            $img = ctype_digit($c['image'])
                ? cw_img((int) $c['image'], 'cw-card', ['alt' => $c['alt']])
                : '<img src="' . esc_url($c['image']) . '" alt="' . esc_attr($c['alt']) . '" loading="lazy" decoding="async">';
        }
        // iconimg = ID de média : petite illustration (PNG détouré) à la place de l'icône filaire
        $iconimg = ctype_digit((string) $c['iconimg']) && $c['iconimg'] !== '' ? '<span class="cw-card__illus">' . cw_img((int) $c['iconimg'], 'medium', ['alt' => $c['alt']]) . '</span>' : '';
        $title = esc_html($c['title']);
        if ($c['url'] !== '' && $title !== '') {
            $title = '<a class="cw-kcard__link" href="' . esc_url($c['url']) . '">' . $title . '</a>';
        }
        $out .= '<div class="cw-kcard' . ($c['url'] !== '' ? ' is-link' : '') . '">'
            . ($img !== '' ? '<div class="cw-kcard__media">' . $img . '</div>' : '')
            . '<div class="cw-kcard__body">'
            . $iconimg
            . ($c['icon'] !== '' && $iconimg === '' ? '<span class="cw-card__icon">' . cw_icon_or_text($c['icon'], 26) . '</span>' : '')
            . ($c['tag'] !== '' ? '<p class="cw-pill cw-pill--yellow">' . esc_html($c['tag']) . '</p>' : '')
            . ($title !== '' ? '<p class="cw-kcard__title">' . $title . '</p>' : '')
            . cw_inner($it[1])
            . ($c['url'] !== '' && $c['cta'] !== '' ? '<p class="cw-kcard__cta">' . esc_html($c['cta']) . ' ' . cw_icon('arrow', 16) . '</p>' : '')
            . '</div></div>';
    }
    return $out . '</div>';
});
add_shortcode('cw_card', function ($atts, $content = '') {
    return cw_inner($content);
});

/* ---------------------------------------------------------------------------
 * FAQ : [cw_faq search="yes"][cw_q q="Question ?"]Réponse[/cw_q][/cw_faq]
 * ------------------------------------------------------------------------- */
add_shortcode('cw_faq', function ($atts, $content = '') {
    $a = shortcode_atts(['search' => 'no', 'jsonld' => 'yes', 'id' => ''], $atts, 'cw_faq');
    $pairs = [];
    foreach (cw_children($content, 'cw_q') as $it) {
        $q = isset($it[0]['q']) ? trim(wp_specialchars_decode((string) $it[0]['q'])) : '';
        if ($q !== '') {
            $pairs[] = [$q, cw_inner($it[1]), isset($it[0]['open']) && $it[0]['open'] === 'yes'];
        }
    }
    return cw_faq_html($pairs, $a);
});

/** Rendu d'une FAQ à partir de paires [question (texte), réponse (HTML), ouverte]. Utilisé aussi par les pages Markdown. */
function cw_faq_html(array $pairs, array $a = [])
{
    $a = array_merge(['search' => 'no', 'jsonld' => 'yes', 'id' => ''], $a);
    if (!$pairs) {
        return '';
    }
    $seen = [];
    $html = '';
    $ld = [];
    foreach ($pairs as $p) {
        [$q, $answer] = $p;
        $slug = 'q-' . mb_substr(sanitize_title($q), 0, 60);
        $n = 2;
        $base = $slug;
        while (isset($seen[$slug])) {
            $slug = $base . '-' . $n++;
        }
        $seen[$slug] = true;
        $open = !empty($p[2]) ? ' open' : '';
        $html .= '<details class="cw-q" id="' . esc_attr($slug) . '"' . $open . '><summary><span class="cw-q__q">' . esc_html($q) . '</span>'
            . '<span class="cw-q__chev" aria-hidden="true">' . cw_icon('chevron', 20) . '</span></summary>'
            . '<div class="cw-q__a">' . $answer . '</div></details>';
        $ld[] = ['@type' => 'Question', 'name' => $q, 'acceptedAnswer' => ['@type' => 'Answer', 'text' => trim(wp_strip_all_tags($answer))]];
    }
    $search = '';
    if ($a['search'] === 'yes') {
        $search = '<div class="cw-faq__search" hidden><label class="screen-reader-text" for="cw-faq-search">Rechercher dans la FAQ</label>'
            . '<span class="cw-faq__searchicon">' . cw_kit_icon('search', 20) . '</span>'
            . '<input type="search" id="cw-faq-search" placeholder="Rechercher une question…" autocomplete="off">'
            . '<p class="cw-faq__count" aria-live="polite"></p></div>';
    }
    $out = '<div class="cw-faq' . ($a['search'] === 'yes' ? ' cw-faq--search' : '') . '"' . cw_attr_id($a['id']) . '>' . $search
        . '<div class="cw-faq__list">' . $html . '</div><p class="cw-faq__empty" hidden>Aucune question ne correspond à votre recherche.</p></div>';
    if ($a['jsonld'] === 'yes' && $ld) {
        $out .= '<script type="application/ld+json">' . wp_json_encode(['@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => $ld], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) . '</script>';
    }
    return $out;
}
add_shortcode('cw_q', function ($atts, $content = '') {
    $q = isset($atts['q']) ? (string) $atts['q'] : '';
    return '<details class="cw-q"><summary>' . esc_html($q) . '</summary><div class="cw-q__a">' . cw_inner($content) . '</div></details>';
});

/* ---------------------------------------------------------------------------
 * Boutons : [cw_button url="" style="primary|dark|ghost" size="sm|lg" icon="arrow|download|external" target="blank"]Libellé[/cw_button]
 *           [cw_buttons align="center"]…[/cw_buttons] : plusieurs boutons côte à côte
 * ------------------------------------------------------------------------- */
function cw_button_html($atts, $content)
{
    $a = shortcode_atts(['url' => '#', 'style' => 'primary', 'size' => '', 'icon' => '', 'target' => '', 'label' => '', 'id' => '', 'rdv' => ''], $atts, 'cw_button');
    $label = trim(wp_strip_all_tags(do_shortcode((string) $content))) ?: $a['label'];
    if ($a['rdv'] === 'yes') {
        // Bouton de prise de rendez-vous : même cible et même règle que le shortcode historique
        // [phpcode slug=bouton-visites] (mu-plugin : boutonVisites()) ; masqué quand les visites sont fermées.
        if (cw_visites_fermees()) {
            return '';
        }
        $a['url'] = cw_rdv_url();
        $label = $label ?: 'Je prends rendez-vous !';
    }
    $style = in_array($a['style'], ['primary', 'dark', 'ghost'], true) ? $a['style'] : 'primary';
    $cls = 'cw-btn cw-btn--' . $style . (in_array($a['size'], ['sm', 'lg'], true) ? ' cw-btn--' . $a['size'] : '');
    $blank = in_array($a['target'], ['blank', '_blank'], true);
    $icon = $a['icon'] !== '' ? cw_kit_icon($a['icon'], 18) : '';
    return '<a class="' . $cls . '" href="' . esc_url($a['url']) . '"' . ($blank ? ' target="_blank" rel="noopener"' : '') . cw_attr_id($a['id']) . '>'
        . esc_html($label) . ($icon ? ' ' . $icon : '') . '</a>';
}
add_shortcode('cw_button', function ($atts, $content = '') {
    $a = shortcode_atts(['align' => ''], $atts);
    $btn = cw_button_html($atts, $content);
    if (!empty($GLOBALS['cw_in_buttons'])) {
        return $btn;
    }
    if ($btn === '') {
        return '';
    }
    return '<div class="cw-actions cw-actions--solo' . ($a['align'] === 'center' ? ' cw-center' : '') . '">' . $btn . '</div>';
});
add_shortcode('cw_buttons', function ($atts, $content = '') {
    $a = shortcode_atts(['align' => 'left'], $atts, 'cw_buttons');
    $GLOBALS['cw_in_buttons'] = true;
    $html = '';
    foreach (cw_children($content, 'cw_button') as $it) {
        $html .= cw_button_html($it[0], $it[1]);
    }
    $GLOBALS['cw_in_buttons'] = false;
    return $html === '' ? '' : '<div class="cw-actions' . ($a['align'] === 'center' ? ' cw-center' : '') . '">' . $html . '</div>';
});

/* ---------------------------------------------------------------------------
 * Pages vitrine (phase 2B) : hero, photos, visites / rendez-vous
 * ------------------------------------------------------------------------- */

/** Cible du bouton « Je prends rendez-vous » (identique à boutonVisites() du mu-plugin). */
function cw_rdv_url()
{
    return apply_filters('cw_rdv_url', 'https://rejoindre.coworking-metz.fr/');
}

/** Visites fermées temporairement (option ACF du mu-plugin) ; faux si le mu-plugin est absent. */
function cw_visites_fermees()
{
    return function_exists('visites_fermees') && function_exists('get_field') && (bool) visites_fermees();
}

/**
 * [cw_hero image="URL|ID" eyebrow="" subtitle="" size="lg|sm"]Texte, [cw_buttons]…[/cw_hero]
 * Hero plein cadre (photo sous voile sombre). Le <h1> est le titre de la page. Réservé au gabarit « landing ».
 */
add_shortcode('cw_hero', function ($atts, $content = '') {
    $a = shortcode_atts(['image' => '', 'eyebrow' => '', 'subtitle' => '', 'size' => 'lg', 'title' => ''], $atts, 'cw_hero');
    $img = $a['image'] !== '' && ctype_digit($a['image']) ? (string) wp_get_attachment_image_url((int) $a['image'], 'full') : $a['image'];
    $style = $img !== '' ? ' style="--hero-img:url(\'' . esc_url($img) . '\')"' : '';
    $title = $a['title'] !== '' ? $a['title'] : get_the_title();
    return '<section class="cw-lhero cw-lhero--' . ($a['size'] === 'sm' ? 'sm' : 'lg') . '"' . $style . '><div class="cw-container cw-lhero__inner">'
        . ($a['eyebrow'] !== '' ? '<p class="cw-pill cw-pill--glass">' . esc_html($a['eyebrow']) . '</p>' : '')
        . '<h1 class="cw-lhero__title">' . wp_kses_post($title) . '</h1>'
        . ($a['subtitle'] !== '' ? '<p class="cw-lhero__sub">' . wp_kses_post($a['subtitle']) . '</p>' : '')
        . '<div class="cw-lhero__text">' . cw_inner($content) . '</div></div></section>';
});

/** [cw_photos ids="1,2,3"] : bandeau de photos (médiathèque), recadrées en 4/3. */
add_shortcode('cw_photos', function ($atts) {
    $a = shortcode_atts(['ids' => '', 'alt' => ''], $atts, 'cw_photos');
    $out = '';
    foreach (array_filter(array_map('intval', explode(',', $a['ids']))) as $id) {
        $out .= '<figure class="cw-photos__item">' . cw_img($id, 'large', ['alt' => $a['alt']]) . '</figure>';
    }
    return $out === '' ? '' : '<div class="cw-photos">' . $out . '</div>';
});

/** [cw_visites] : phrase « Les visites ont lieu les … à … » (jours / horaire gérés dans les réglages du mu-plugin). */
add_shortcode('cw_visites', function () {
    if (!function_exists('recapJoursDeVisites') || !function_exists('get_field')) {
        return '';
    }
    return '<p class="cw-visites">' . cw_kit_icon('clock', 22) . '<span>' . esc_html(recapJoursDeVisites()) . '</span></p>';
});

/* ---------------------------------------------------------------------------
 * Chiffres : [cw_stats][cw_stat value="40" label="postes"][/cw_stats]
 * ------------------------------------------------------------------------- */
add_shortcode('cw_stats', function ($atts, $content = '') {
    $a = shortcode_atts(['tone' => 'light'], $atts, 'cw_stats');
    $out = '<div class="cw-stats' . ($a['tone'] === 'dark' ? ' cw-stats--dark' : '') . '">';
    foreach (cw_children($content, 'cw_stat') as $it) {
        $s = shortcode_atts(['value' => '', 'label' => ''], $it[0]);
        $out .= '<div class="cw-stat"><b class="cw-stat__value">' . esc_html($s['value']) . '</b><span class="cw-stat__label">' . esc_html($s['label']) . '</span></div>';
    }
    return $out . '</div>';
});
add_shortcode('cw_stat', '__return_empty_string');

/* ---------------------------------------------------------------------------
 * Figure : [cw_figure id="" src="" alt="" caption="" align="left|right|center|wide" width="" link=""]
 * ------------------------------------------------------------------------- */
add_shortcode('cw_figure', function ($atts) {
    $a = shortcode_atts(['id' => '', 'src' => '', 'alt' => '', 'caption' => '', 'align' => 'center', 'width' => '', 'link' => ''], $atts, 'cw_figure');
    $img = '';
    if ($a['src'] !== '') {
        $img = '<img src="' . esc_url($a['src']) . '" alt="' . esc_attr($a['alt']) . '" loading="lazy" decoding="async"' . ($a['width'] !== '' ? ' width="' . (int) $a['width'] . '"' : '') . '>';
    } elseif ($a['id'] !== '') {
        $img = cw_img((int) $a['id'], 'large', ['alt' => $a['alt']]);
    }
    if ($img === '') {
        return '';
    }
    if ($a['link'] !== '') {
        // lien vers un autre site : nouvel onglet (comme les liens d'images externes du contenu d'origine)
        $ext = (wp_parse_url($a['link'], PHP_URL_HOST) ?: '') !== '' && wp_parse_url($a['link'], PHP_URL_HOST) !== wp_parse_url(home_url(), PHP_URL_HOST);
        $img = '<a href="' . esc_url($a['link']) . '"' . ($ext ? ' target="_blank" rel="noopener"' : '') . '>' . $img . '</a>';
    }
    $align = in_array($a['align'], ['left', 'right', 'center', 'wide'], true) ? $a['align'] : 'center';
    $style = $a['width'] !== '' ? ' style="max-width:' . (int) $a['width'] . 'px"' : '';
    return '<figure class="cw-figure cw-figure--' . $align . '"' . $style . '>' . $img
        . ($a['caption'] !== '' ? '<figcaption>' . esc_html($a['caption']) . '</figcaption>' : '') . '</figure>';
});

/* ---------------------------------------------------------------------------
 * Tableau : [cw_table striped="yes"]<table>…</table>[/cw_table] (défilement horizontal sur mobile)
 * ------------------------------------------------------------------------- */
add_shortcode('cw_table', function ($atts, $content = '') {
    $a = shortcode_atts(['striped' => 'yes'], $atts, 'cw_table');
    $c = preg_replace('#^\s*(</p>|<br\s*/?>)\s*#i', '', trim((string) $content));
    $c = preg_replace('#\s*(<p>|<br\s*/?>)\s*$#i', '', $c);
    return '<div class="cw-table' . ($a['striped'] === 'yes' ? ' cw-table--striped' : '') . '">' . do_shortcode($c) . '</div>';
});

/* ---------------------------------------------------------------------------
 * Sommaire : [cw_toc title="Sommaire" levels="auto|2|2-3|3-4"]
 * Dans un gabarit « page longue », le sommaire est affiché en colonne latérale collante ;
 * ailleurs il est inséré à l'emplacement du shortcode. Voir cw_content_post() ci-dessous.
 * ------------------------------------------------------------------------- */
add_shortcode('cw_toc', function ($atts) {
    $a = shortcode_atts(['title' => 'Sommaire', 'levels' => 'auto'], $atts, 'cw_toc');
    return '<!--cw-toc:' . base64_encode(wp_json_encode($a)) . '-->';
});

/** Niveaux de titres retenus : « auto » = niveau le plus haut avec au moins 3 titres ; « 2 », « 2-3 »… */
function cw_toc_levels($spec, array $found)
{
    if (preg_match('/^([2-4])(?:\s*-\s*([2-4]))?$/', trim((string) $spec), $m)) {
        $lo = (int) $m[1];
        $hi = isset($m[2]) ? (int) $m[2] : $lo;
        return [min($lo, $hi), max($lo, $hi)];
    }
    // auto : le niveau le plus haut qui compte au moins 3 titres (sinon le plus haut présent)
    $count = array_count_values($found);
    ksort($count);
    foreach ($count as $lvl => $n) {
        if ($n >= 3) {
            return [$lvl, $lvl];
        }
    }
    $lo = $count ? min(array_keys($count)) : 2;
    return [$lo, $lo];
}

/** HTML d'un sommaire à partir de la liste [niveau, id, texte]. */
function cw_toc_html(array $items, $title, $variant = 'inline')
{
    if (count($items) < 2) {
        return '';
    }
    $min = min(array_column($items, 0));
    $list = '<ol class="cw-toc__list">';
    foreach ($items as $it) {
        $list .= '<li class="cw-toc__item cw-toc__item--l' . ($it[0] - $min + 1) . '"><a href="#' . esc_attr($it[1]) . '">' . esc_html($it[2]) . '</a></li>';
    }
    $list .= '</ol>';
    if ($variant === 'side') {
        return '<details class="cw-toc cw-toc--side" open><summary>' . esc_html($title) . '<span class="cw-toc__chev" aria-hidden="true">' . cw_icon('chevron', 18) . '</span></summary>'
            . '<nav aria-label="' . esc_attr($title) . '">' . $list . '</nav></details>';
    }
    return '<nav class="cw-toc cw-toc--inline" aria-label="' . esc_attr($title) . '"><p class="cw-toc__title">' . esc_html($title) . '</p>' . $list . '</nav>';
}

/**
 * Filtre the_content (priorité 20, après les shortcodes) : ajoute des ancres aux titres h2-h4 quand
 * la page a un [cw_toc] ou un gabarit à sommaire latéral, puis insère / collecte le sommaire.
 * Contexte : $GLOBALS['cw_ctx'] = ['sidebar' => bool, 'capture' => bool, 'intro' => '', 'toc' => ''].
 */
add_filter('the_content', 'cw_content_post', 20);
function cw_content_post($html)
{
    $ctx = isset($GLOBALS['cw_ctx']) && is_array($GLOBALS['cw_ctx']) ? $GLOBALS['cw_ctx'] : [];
    $sidebar = !empty($ctx['sidebar']);
    $marker = null;
    if (preg_match('/<!--cw-toc:([A-Za-z0-9+\/=]+)-->/', $html, $mm)) {
        $marker = json_decode(base64_decode($mm[1]), true) ?: ['title' => 'Sommaire', 'levels' => 'auto'];
    }
    if (!$sidebar && !$marker) {
        return $html;
    }

    $used = [];
    $found = [];
    $html = preg_replace_callback('#<h([2-4])((?:\s[^>]*)?)>(.*?)</h\1>#is', function ($m) use (&$used, &$found) {
        $level = (int) $m[1];
        $attrs = $m[2];
        $text = trim(html_entity_decode(wp_strip_all_tags($m[3]), ENT_QUOTES, 'UTF-8'));
        if (stripos($attrs, 'cw-notoc') !== false || $text === '') {
            return $m[0];
        }
        if (preg_match('/\sid=(["\'])(.*?)\1/i', $attrs, $im)) {
            $id = $im[2];
        } else {
            $id = sanitize_title($text);
            if ($id === '') {
                $id = 'section';
            }
            $base = $id;
            $n = 2;
            while (isset($used[$id])) {
                $id = $base . '-' . $n++;
            }
            $attrs .= ' id="' . esc_attr($id) . '"';
        }
        $used[$id] = true;
        $found[] = [$level, $id, $text];
        return '<h' . $level . $attrs . '>' . $m[3] . '</h' . $level . '>';
    }, $html);

    $spec = $marker['levels'] ?? 'auto';
    $title = $marker['title'] ?? 'Sommaire';
    [$lo, $hi] = cw_toc_levels($spec, array_column($found, 0));
    $items = array_values(array_filter($found, function ($f) use ($lo, $hi) {
        return $f[0] >= $lo && $f[0] <= $hi;
    }));

    if ($sidebar) {
        $GLOBALS['cw_ctx']['toc'] = cw_toc_html($items, $title, 'side');
        $html = preg_replace('/<!--cw-toc:[A-Za-z0-9+\/=]+-->/', '', $html);
    } else {
        $html = preg_replace('/<!--cw-toc:[A-Za-z0-9+\/=]+-->/', cw_toc_html($items, $title, 'inline'), $html, 1);
        $html = preg_replace('/<!--cw-toc:[A-Za-z0-9+\/=]+-->/', '', $html);
    }
    return $html;
}
