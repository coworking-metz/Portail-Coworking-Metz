<?php

use CoworkingMetz\CloudflareCache\Cache;

/** Contenu publié ou modifié : page du contenu, archives de son type, taxonomies liées. */
add_action('save_post', function ($post_id, $post) {
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;
    if (wp_is_post_revision($post_id) || $post->post_status !== 'publish') return;
    if ($post->post_type === 'attachment') return;

    $tags = array_merge(['type_frontpage'], Cache::tagsPost($post));
    if ($post->post_type === 'product' || $post->post_type === 'product_variation') $tags[] = Cache::TAG_PRODUCTS;
    foreach (wp_get_object_terms($post_id, get_taxonomies([], 'names')) as $term) {
        $tags = array_merge($tags, Cache::tagsTerm($term));
    }
    Cache::invalidate($tags);
}, 10, 2);

add_action('edited_term', function ($term_id, $tt_id, $taxonomy) {
    $term = get_term($term_id, $taxonomy);
    if ($term && !is_wp_error($term)) Cache::invalidate(Cache::tagsTerm($term));
}, 10, 3);

/** Options critiques : tout le site. */
add_action('updated_option', function ($name) {
    static $critical = ['siteurl', 'home', 'blogname', 'blogdescription', 'stylesheet', 'template', 'permalink_structure', 'active_plugins', 'WPLANG'];
    if (in_array($name, $critical, true) || str_starts_with($name, 'theme_mods_')) {
        Cache::invalidateSite();
    }
}, 10, 1);

/**
 * WooCommerce : prix, stock, statut, suppression, catégories. Tout passe par le tag woo-products
 * (boutique, catégories et fiches produit partagent des listes, on invalide l'ensemble).
 */
$cowo_cf_products = fn() => Cache::invalidate(Cache::TAG_PRODUCTS);
foreach (['woocommerce_update_product', 'woocommerce_new_product', 'woocommerce_update_product_variation',
          'woocommerce_new_product_variation', 'woocommerce_product_set_stock', 'woocommerce_variation_set_stock',
          'woocommerce_product_set_stock_status', 'woocommerce_variation_set_stock_status'] as $hook) {
    add_action($hook, $cowo_cf_products);
}
foreach (['trashed_post', 'untrashed_post', 'deleted_post'] as $hook) {
    add_action($hook, function ($post_id) {
        if (in_array(get_post_type($post_id), ['product', 'product_variation'], true)) Cache::invalidate(Cache::TAG_PRODUCTS);
    });
}
/** Dépublication / publication (save_post ne gère que le statut publish). */
add_action('transition_post_status', function ($new, $old, $post) {
    if ($new !== $old && $post->post_type === 'product') Cache::invalidate(array_merge([Cache::TAG_PRODUCTS], Cache::tagsPost($post)));
}, 10, 3);
add_action('edited_term', function ($term_id, $tt_id, $taxonomy) {
    if (in_array($taxonomy, ['product_cat', 'product_tag'], true)) Cache::invalidate(Cache::TAG_PRODUCTS);
}, 10, 3);
