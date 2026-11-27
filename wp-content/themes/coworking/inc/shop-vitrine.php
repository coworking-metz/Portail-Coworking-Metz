<?php
/**
 * Boutique « sidebar + vitrine » (phase 3, variante 3 choisie par le client).
 *
 * Composants partagés par la page `la-boutique` (page-la-boutique.php), la boutique `/boutique/`, les pages de
 * catégorie et de recherche (woocommerce/archive-product.php), et les listes de produits (content-product.php) :
 *   - cw_shop_sidebar()      : colonne latérale collante (titre h1, recherche, catégories avec compteurs, rappel « tarif réduit »)
 *   - cw_shop_card()         : carte produit compacte (vrai bouton WooCommerce, badge d'accès réservé, carte large « vedette »)
 *   - cw_shop_page_model()   : structure de la page `la-boutique`, dérivée de son contenu (voir ci-dessous)
 *
 * Rien n'est codé en dur sur un ID de produit ou de page. Les seuls repères sont des SLUGS de catégories, en constantes
 * ci-dessous (filtrables). Voir MIGRATION.md, phase 3, « Boutique sidebar + vitrine ».
 */
if (!defined('ABSPATH')) {
    exit;
}

/** Slug de la catégorie dont le premier produit achetable devient la carte large « Formule phare » (filtre `cw_shop_featured_cat`). */
const CW_SHOP_FEATURED_CAT = 'abonnements';
/** Catégories à accès restreint (comptes validés) : produits visibles de tous, achat bloqué par les mu-plugins (is_purchasable false). */
const CW_SHOP_REDUCED_CAT = 'tarifs-reduits';
const CW_SHOP_BLIIDA_CAT = 'residents-blida';

/** Page de contact (jamais de mailto: pour écrire à l'association). */
function cw_shop_contact_url()
{
    return home_url('/contact/');
}

/** Vrai si le compte courant peut acheter les tarifs réduits (fonction des mu-plugins). */
function cw_shop_user_is_reduced()
{
    return function_exists('current_user_can_tarif_reduit') && (bool) current_user_can_tarif_reduit();
}

/**
 * LIBELLÉS DES BADGES d'accès réservé : l'UNIQUE endroit où les changer (une ligne par badge).
 * Clés = slugs de catégorie (CW_SHOP_REDUCED_CAT, CW_SHOP_BLIIDA_CAT). Filtrable : `cw_shop_badge_labels`.
 * Le badge doit rester court (la vignette fait ~200 px de large) ; un libellé long passe à la ligne, sans débordement.
 */
function cw_shop_badge_labels()
{
    return apply_filters('cw_shop_badge_labels', [
        'tarifs-reduits'  => 'Étudiants & demandeurs d\'emploi',
        'residents-blida' => 'Résident-e-s Bliiida',
    ]);
}

/** Étiquette d'accès réservé d'un produit : [libellé, classe] ou null. */
function cw_shop_gate_badge($product)
{
    $labels = cw_shop_badge_labels();
    $id = $product->get_id();
    foreach ([CW_SHOP_REDUCED_CAT, CW_SHOP_BLIIDA_CAT] as $slug) {
        if (isset($labels[$slug]) && $labels[$slug] !== '' && has_term($slug, 'product_cat', $id)) {
            return [$labels[$slug], 'cw-card__tag--lock'];
        }
    }
    return null;
}

/**
 * Teinte de la vignette (design B) : [clair, foncé] du léger dégradé, selon la catégorie WooCommerce du produit
 * (première correspondance dans l'ordre de cette liste). Filtrable : `cw_shop_card_tints`.
 */
function cw_shop_card_tint($product)
{
    $tints = apply_filters('cw_shop_card_tints', [
        'residents-blida'      => ['#e9f1fc', '#d3e3f7'], // bleu doux
        'tarifs-reduits'       => ['#f7f4ec', '#e9e2d0'], // sable
        'effort-collectif'     => ['#eaf4ee', '#d4e8dc'], // vert doux
        'tickets-nomades'      => ['#eaf4ee', '#d4e8dc'],
        'autres'               => ['#fcebe4', '#f6d5c7'], // corail doux
        'abonnements-tickets'  => ['#fff4d1', '#ffe7a0'], // jaune doux
        'abonnements'          => ['#fff4d1', '#ffe7a0'],
        'nouveaux-tarifs-2024' => ['#fff4d1', '#ffe7a0'],
    ]);
    foreach ($tints as $slug => $t) {
        if (has_term($slug, 'product_cat', $product->get_id())) {
            return $t;
        }
    }
    return ['#f4f1e8', '#e6e0d0'];
}

/* ---------------------------------------------------------------------------
 * Modèle de la page `la-boutique` : lu dans son contenu
 * ------------------------------------------------------------------------- */

/**
 * Lit le contenu de la page : chaque [cw_section title="…"] contenant des [product_category category="…" per_page orderby order]
 * devient une catégorie de la barre latérale (titre = libellé, ordre = ordre de la page). Le texte hors sections
 * (le shortcode [phpcode slug=api_user_balance_app] du solde membre) est conservé en tête (`preamble`).
 * Un produit présent dans plusieurs sections n'est affiché qu'une fois (dans la première).
 *
 * @return array{preamble:string, sections:array<int,array>, products:array<int,array>, total:int}|null null si la page ne contient aucune section exploitable
 */
function cw_shop_page_model($post)
{
    $content = (string) $post->post_content;
    $re_sec = get_shortcode_regex(['cw_section']);
    if (!preg_match_all('/' . $re_sec . '/', $content, $found, PREG_SET_ORDER)) {
        return null;
    }
    $re_cat = get_shortcode_regex(['product_category']);
    $preamble = $content;
    $sections = [];
    $seen = [];
    $used = [];
    foreach ($found as $i => $sec) {
        $preamble = str_replace($sec[0], '', $preamble);
        $atts = shortcode_parse_atts($sec[3]) ?: [];
        $title = isset($atts['title']) ? wp_strip_all_tags(html_entity_decode($atts['title'])) : '';
        $products = [];
        if (preg_match_all('/' . $re_cat . '/', $sec[5], $cats, PREG_SET_ORDER)) {
            foreach ($cats as $c) {
                $ca = shortcode_parse_atts($c[3]) ?: [];
                $slugs = array_values(array_filter(array_map('trim', explode(',', $ca['category'] ?? ''))));
                if (!$slugs) {
                    continue;
                }
                $items = wc_get_products([
                    'status'     => 'publish',
                    'limit'      => max(1, (int) ($ca['per_page'] ?? 12)),
                    'orderby'    => $ca['orderby'] ?? 'menu_order title',
                    'order'      => strtoupper($ca['order'] ?? 'ASC') === 'DESC' ? 'DESC' : 'ASC',
                    'visibility' => 'catalog',
                    'category'   => $slugs,
                ]);
                foreach ($items as $p) {
                    if ($p->is_visible() && !isset($seen[$p->get_id()])) {
                        $seen[$p->get_id()] = true;
                        $products[] = $p;
                    }
                }
            }
        }
        if (!$products || $title === '') {
            continue;
        }
        $slug = sanitize_title($title) ?: 'section';
        $used[$slug] = ($used[$slug] ?? 0) + 1;
        if ($used[$slug] > 1) {
            $slug .= '-' . $used[$slug];
        }
        $reduced = false;
        foreach ($products as $p) {
            if (has_term(CW_SHOP_REDUCED_CAT, 'product_cat', $p->get_id())) {
                $reduced = true;
                break;
            }
        }
        $sections[] = ['slug' => $slug, 'title' => $title, 'products' => $products, 'reduced' => $reduced];
    }
    if (!$sections) {
        return null;
    }
    $total = 0;
    foreach ($sections as $s) {
        $total += count($s['products']);
    }
    return ['preamble' => trim(preg_replace('/<!--.*?-->/s', '', $preamble)), 'sections' => $sections, 'total' => $total];
}

/**
 * Produit « vedette » (carte large) : le premier produit achetable, dans l'ordre des sections de la page, qui appartient
 * à la catégorie CW_SHOP_FEATURED_CAT (par défaut « abonnements » : l'Abonnement 30 jours). Aucun ID codé en dur.
 * Pas de vedette pour les résident-e-s Bliiida (qui ne peuvent pas prendre l'abonnement standard).
 */
function cw_shop_featured_product(array $sections)
{
    if (function_exists('current_user_can_resident_blida') && current_user_can_resident_blida()) {
        return null;
    }
    $cat = apply_filters('cw_shop_featured_cat', CW_SHOP_FEATURED_CAT);
    $found = null;
    foreach ($sections as $s) {
        foreach ($s['products'] as $p) {
            if ($p->is_purchasable() && has_term($cat, 'product_cat', $p->get_id())) {
                $found = $p;
                break 2;
            }
        }
    }
    return apply_filters('cw_shop_featured_product', $found, $sections);
}

/* ---------------------------------------------------------------------------
 * Carte produit « vignette teintée » (design B) : UNE seule fonction, utilisée partout (vitrine, catégories, recherche, produits liés)
 * ------------------------------------------------------------------------- */

/**
 * Image de la carte : taille « medium » (ratio conservé, jamais « woocommerce_thumbnail » qui est recadrée en carré
 * par le réglage WooCommerce 1:1), avec srcset, affichée en object-fit: contain dans un cadre de hauteur fixe.
 */
function cw_shop_card_image($product, $feat = false)
{
    $id = $product->get_image_id();
    if (!$id) {
        return '<span class="cw-card__ph" aria-hidden="true"></span>';
    }
    $sizes = $feat ? '(max-width: 860px) 40vw, 300px' : '(max-width: 860px) 46vw, 230px';
    return wp_get_attachment_image($id, apply_filters('cw_shop_card_image_size', 'medium'), false, [
        'class'    => 'cw-card__img',
        'alt'      => '',
        'sizes'    => $sizes,
        'loading'  => 'lazy',
        'decoding' => 'async',
    ]);
}

/** Libellé court du bouton d'ajout : « Ajouter » si WooCommerce propose « Ajouter au panier » (« Choisir » de TM EPO et autres sont conservés). */
function cw_shop_add_text($text)
{
    return $text === __('Add to cart', 'woocommerce') ? 'Ajouter' : $text;
}

/**
 * Carte produit.
 *
 * @param WC_Product $product
 * @param array      $a feat (bool) carte large ; cat (slug du filtre) ; name (texte de recherche) ; inert (bool)
 */
function cw_shop_card($product, array $a = [])
{
    if (!$product) {
        return;
    }
    $a = array_merge(['feat' => false, 'cat' => '', 'inert' => false], $a);
    $feat = (bool) $a['feat'];
    $previous = $GLOBALS['product'] ?? null;
    $GLOBALS['product'] = $product; // les hooks WooCommerce (prix, bouton) lisent le produit global
    $url = $product->get_permalink();
    $title = $product->get_name();
    $badge = cw_shop_gate_badge($product);
    $buyable = $product->is_purchasable() && $product->is_in_stock();
    $classes = wc_get_product_class(['cw-product', 'cw-card'] + ($feat ? [2 => 'cw-card--feat'] : []), $product);
    $attrs = '';
    if ($a['cat'] !== '') {
        $name = mb_strtolower($title . ' ' . wp_strip_all_tags($product->get_short_description()));
        $attrs = ' data-cat="' . esc_attr($a['cat']) . '" data-name="' . esc_attr($name) . '"';
    }
    if ($a['inert']) {
        $attrs .= ' inert';
    }
    $tint = cw_shop_card_tint($product);
    ?>
    <li class="<?= esc_attr(implode(' ', $classes)) ?>"<?= $attrs ?> style="--t1:<?= esc_attr($tint[0]) ?>;--t2:<?= esc_attr($tint[1]) ?>">
        <a class="cw-card__media cw-product__media" href="<?= esc_url($url) ?>" tabindex="-1" aria-hidden="true">
            <?= cw_shop_card_image($product, $feat) ?>
        </a>
        <?php if ($badge) : ?><span class="cw-card__tag <?= esc_attr($badge[1]) ?>"><?= esc_html($badge[0]) ?></span><?php endif; ?>
        <?php if (!$product->is_in_stock()) : ?><span class="cw-badge-stock cw-badge-stock--media"><?= esc_html__('Out of stock', 'woocommerce') ?></span><?php endif; ?>
        <div class="cw-card__body">
            <?php if ($feat) : ?><span class="cw-card__flag">Formule phare</span><?php endif; ?>
            <h3 class="woocommerce-loop-product__title cw-card__title"><a href="<?= esc_url($url) ?>"><?= wp_kses_post($title) ?></a></h3>
            <?php
            if ($feat && function_exists('cw_loop_excerpt')) {
                $ex = cw_loop_excerpt($product);
                if ($ex !== '') {
                    echo '<p class="cw-card__excerpt">' . esc_html($ex) . '</p>';
                }
            }
            ?>
            <div class="cw-card__foot">
                <?php
                /** @hooked woocommerce_template_loop_rating - 5, woocommerce_template_loop_price - 10 */
                do_action('woocommerce_after_shop_loop_item_title');
                if ($buyable) {
                    add_filter('woocommerce_product_add_to_cart_text', 'cw_shop_add_text', 1000);
                    /** @hooked woocommerce_template_loop_add_to_cart - 10 (AJAX, notices, « Choisir » des produits à options TM EPO) */
                    do_action('woocommerce_after_shop_loop_item');
                    remove_filter('woocommerce_product_add_to_cart_text', 'cw_shop_add_text', 1000);
                } else {
                    // Achat bloqué (tarif réduit / Bliiida tant que le compte n'est pas validé, rupture) : on renvoie vers la fiche
                    printf(
                        '<a class="button cw-card__btn cw-card__btn--view" href="%s" aria-label="%s">Voir la fiche</a>',
                        esc_url($url),
                        esc_attr('Voir la fiche : ' . wp_strip_all_tags($title))
                    );
                }
                ?>
            </div>
        </div>
    </li>
    <?php
    $GLOBALS['product'] = $previous;
}

/** Tuile sombre « tarif réduit » (dernière case de la grille). */
function cw_shop_reduced_tile($from_price, $cat = '')
{
    ?>
    <li class="cw-card cw-card--info"<?= $cat !== '' ? ' data-cat="' . esc_attr($cat) . '" data-info' : '' ?>>
        <h3 class="cw-card__title">Vous êtes étudiant·e ou en recherche d'emploi ?</h3>
        <p class="cw-card__excerpt">Les offres à tarif réduit<?= $from_price ? ' (dès ' . esc_html(number_format($from_price, 0, ',', ' ')) . ' €)' : '' ?> s'activent après validation de votre situation par l'équipe.</p>
        <a class="button cw-card__btn cw-card__btn--y" href="<?= esc_url(cw_shop_contact_url()) ?>">Nous contacter</a>
    </li>
    <?php
}

/* ---------------------------------------------------------------------------
 * Barre latérale
 * ------------------------------------------------------------------------- */

/**
 * Colonne latérale (devient une barre collante sur mobile).
 *
 * @param array $a title ; mode 'filter' (boutons + filtrage JS) ou 'links' (liens vers les catégories) ;
 *                 items [['label','count','slug','url','current']] ; total ; all_url / all_current (mode links)
 */
function cw_shop_sidebar(array $a)
{
    $a = array_merge(['title' => 'La boutique', 'mode' => 'links', 'items' => [], 'total' => 0, 'all_url' => '', 'all_current' => true, 'search' => ''], $a);
    $filter = $a['mode'] === 'filter';
    ?>
    <div class="cw-vitrine__side">
        <div class="cw-vitrine__top">
            <h1 class="cw-vitrine__title"><?= esc_html($a['title']) ?></h1>
            <form class="cw-vitrine__search" role="search" method="get" action="<?= esc_url(home_url('/')) ?>">
                <label class="screen-reader-text" for="cw-shop-q">Rechercher un produit</label>
                <input id="cw-shop-q" type="search" name="s" value="<?= esc_attr($a['search']) ?>" placeholder="Rechercher…" autocomplete="off">
                <input type="hidden" name="post_type" value="product">
            </form>
        </div>
        <?php if ($a['items']) : ?>
            <nav class="cw-vitrine__cats" aria-label="Catégories de produits">
                <ul<?= $filter ? ' class="cw-vitrine__filters"' : '' ?>>
                    <?php if ($filter) : ?>
                        <li><button type="button" class="cw-cat" data-f="all" aria-pressed="true">Tout <small><?= (int) $a['total'] ?></small></button></li>
                        <?php foreach ($a['items'] as $it) : ?>
                            <li><button type="button" class="cw-cat" data-f="<?= esc_attr($it['slug']) ?>" aria-pressed="false"><?= esc_html($it['label']) ?> <small><?= (int) $it['count'] ?></small></button></li>
                        <?php endforeach; ?>
                    <?php else : ?>
                        <li><a class="cw-cat<?= $a['all_current'] ? ' is-active' : '' ?>" href="<?= esc_url($a['all_url']) ?>"<?= $a['all_current'] ? ' aria-current="page"' : '' ?>>Tous les produits</a></li>
                        <?php foreach ($a['items'] as $it) : ?>
                            <li><a class="cw-cat<?= $it['current'] ? ' is-active' : '' ?>" href="<?= esc_url($it['url']) ?>"<?= $it['current'] ? ' aria-current="page"' : '' ?>><?= esc_html($it['label']) ?> <small><?= (int) $it['count'] ?></small></a></li>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </ul>
            </nav>
        <?php endif; ?>
        <?php if (!cw_shop_user_is_reduced()) : ?>
            <div class="cw-vitrine__rule"><strong>Tarif réduit ?</strong> Étudiant·e·s et personnes en recherche d'emploi : achat possible une fois le compte validé. <a href="<?= esc_url(cw_shop_contact_url()) ?>">Nous écrire</a></div>
        <?php endif; ?>
    </div>
    <?php
}

/** Nombre de produits visibles d'une catégorie (les compteurs WooCommerce comptent aussi les produits masqués). */
function cw_shop_cat_visible_count($term)
{
    return count(wc_get_products(['status' => 'publish', 'visibility' => 'catalog', 'category' => [$term->slug], 'limit' => -1, 'return' => 'ids']));
}

/** Entrées de la barre latérale pour les archives : catégories de cw_shop_categories() avec au moins un produit visible. */
function cw_shop_archive_sidebar_items()
{
    $current = is_tax('product_cat') ? get_queried_object_id() : 0;
    $items = [];
    foreach (cw_shop_categories() as $t) {
        $n = cw_shop_cat_visible_count($t);
        if ($n < 1) {
            continue;
        }
        $items[] = ['label' => $t->name, 'count' => $n, 'slug' => $t->slug, 'url' => get_term_link($t), 'current' => (int) $t->term_id === (int) $current];
    }
    return $items;
}

/** Charge le script de filtrage instantané (pied de page). */
function cw_shop_enqueue_filter()
{
    wp_enqueue_script('cw-shop-vitrine', CW_URI . '/assets/js/shop-vitrine.js', [], filemtime(CW_DIR . '/assets/js/shop-vitrine.js'), ['in_footer' => true, 'strategy' => 'defer']);
}
