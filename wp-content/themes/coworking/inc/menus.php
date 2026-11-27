<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Menus chargés par SLUG avec repli : les emplacements (theme_mods) sont propres à chaque thème,
 * ce thème n'exige donc AUCUNE assignation en base. Si un emplacement est assigné, il est prioritaire.
 *
 * @param string $location Emplacement (primary, mobile, footer_infos, footer_account)
 * @param string[] $slugs  Slugs de menus à essayer dans l'ordre
 * @param array   $args    Arguments de wp_nav_menu()
 */
function cw_nav($location, array $slugs, array $args = [])
{
    $defaults = [
        'container'   => false,
        'fallback_cb' => false,
        'depth'       => 2,
        'echo'        => false,
    ];
    $args = array_merge($defaults, $args);

    if (has_nav_menu($location)) {
        $args['theme_location'] = $location;
        return (string) wp_nav_menu($args);
    }
    foreach ($slugs as $slug) {
        $menu = wp_get_nav_menu_object($slug);
        if ($menu) {
            $args['menu'] = $menu;
            return (string) wp_nav_menu($args);
        }
    }
    return '';
}

/** Navigation principale (header, panneau mobile). */
function cw_primary_nav($menu_class = 'cw-menu', $id = '')
{
    return cw_nav('primary', ['main-menu'], [
        'menu_class'   => $menu_class,
        'menu_id'      => $id,
        'cw_hide_account' => true,
    ]);
}

/**
 * « Mon compte » a son propre bouton dans le header : on retire l'entrée du menu
 * lorsque l'appelant le demande (argument cw_hide_account).
 */
/**
 * Menu du header : l'entrée « Nous rejoindre » est retirée (le bouton « Journée d'essai gratuite » la remplace).
 * Détection par l'URL (lien perso vers rejoindre.coworking-metz.fr ou page /nous-rejoindre/), sans toucher à la base.
 * Le menu du footer n'est pas concerné (il n'utilise pas l'argument cw_hide_account).
 */
add_filter('wp_nav_menu_objects', function ($items, $args) {
    if (empty($args->cw_hide_account)) {
        return $items;
    }
    $hidden = [];
    foreach ($items as $k => $item) {
        $host = (string) wp_parse_url((string) $item->url, PHP_URL_HOST);
        $path = trim((string) wp_parse_url((string) $item->url, PHP_URL_PATH), '/');
        if (stripos($host, 'rejoindre.') === 0 || $path === 'nous-rejoindre') {
            $hidden[] = $item->ID;
            unset($items[$k]);
        }
    }
    foreach ($items as $k => $item) {
        if (in_array((int) $item->menu_item_parent, $hidden, true)) {
            unset($items[$k]);
        }
    }
    return $items;
}, 9, 2);

add_filter('wp_nav_menu_objects', function ($items, $args) {
    if (empty($args->cw_hide_account) || !function_exists('wc_get_page_id')) {
        return $items;
    }
    $account = (int) wc_get_page_id('myaccount');
    if ($account <= 0) {
        return $items;
    }
    $hidden = [];
    foreach ($items as $k => $item) {
        if ($item->object === 'page' && (int) $item->object_id === $account) {
            $hidden[] = $item->ID;
            unset($items[$k]);
        }
    }
    foreach ($items as $k => $item) {
        if (in_array((int) $item->menu_item_parent, $hidden, true)) {
            unset($items[$k]);
        }
    }
    return $items;
}, 10, 2);

// Accessibilité : aria-current sur l'entrée active
add_filter('nav_menu_link_attributes', function ($atts, $item) {
    if (!empty($item->current) || in_array('current-menu-item', (array) $item->classes, true)) {
        $atts['aria-current'] = 'page';
    }
    return $atts;
}, 10, 2);

// Liens externes : sécurité
add_filter('nav_menu_link_attributes', function ($atts) {
    if (!empty($atts['href']) && !empty($atts['target']) && $atts['target'] === '_blank') {
        $atts['rel'] = 'noopener';
    }
    return $atts;
}, 11);

// Les ancres (/#tarifs) ne sont pas « la page courante » : évite Accueil + Tarifs actifs ensemble
add_filter('wp_nav_menu_objects', function ($items) {
    foreach ($items as $item) {
        if (strpos((string) $item->url, '#') !== false) {
            $item->current = false;
            $item->classes = array_diff((array) $item->classes, ['current-menu-item', 'current_page_item', 'current-menu-ancestor']);
        }
    }
    return $items;
}, 20);


/* ---------------------------------------------------------------------------
 * Entrée « Admin Coworking » du menu principal (visible des administrateurs) :
 * un picto « tableau de bord » SANS texte dans le header, avec une infobulle (title) ;
 * dans le panneau du menu mobile le libellé reste visible à côté du picto.
 * Détection par le libellé (l'entrée vient de la base, on ne la modifie pas). Filtrable.
 * ------------------------------------------------------------------------- */
function cw_menu_icon_only($item)
{
    $labels = apply_filters('cw_menu_icon_only_labels', ['admin coworking']);
    return in_array(mb_strtolower(trim(wp_strip_all_tags((string) $item->title))), $labels, true);
}

add_filter('nav_menu_item_title', function ($title, $item, $args, $depth) {
    if ((int) $depth !== 0 || !cw_menu_icon_only($item)) {
        return $title;
    }
    $panel = !empty($args->menu_class) && strpos((string) $args->menu_class, 'cw-menu--panel') !== false;
    $label = esc_html(wp_strip_all_tags((string) $item->title));
    if ($panel) {
        return cw_icon('dashboard', 20) . ' <span class="cw-menu__text">' . $label . '</span>';
    }
    return cw_icon('dashboard', 20) . '<span class="screen-reader-text">' . $label . '</span>';
}, 20, 4);

add_filter('nav_menu_link_attributes', function ($atts, $item, $args, $depth) {
    if ((int) $depth !== 0 || !cw_menu_icon_only($item)) {
        return $atts;
    }
    $panel = !empty($args->menu_class) && strpos((string) $args->menu_class, 'cw-menu--panel') !== false;
    $label = wp_strip_all_tags((string) $item->title);
    $atts['class'] = trim(($atts['class'] ?? '') . ($panel ? ' cw-menu__iconlink' : ' cw-menu__icon'));
    $atts['title'] = $label; // infobulle au survol
    $atts['aria-label'] = $label;
    return $atts;
}, 20, 4);
