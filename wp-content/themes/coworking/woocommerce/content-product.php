<?php
/**
 * Carte produit des listes (boutique, catégories, [products], [product_category], produits liés).
 *
 * Surcharge de woocommerce/templates/content-product.php : le rendu est celui de la carte compacte partagée
 * (inc/shop-vitrine.php, cw_shop_card), qui conserve les hooks WooCommerce (prix, bouton d'ajout AJAX).
 *
 * @see     https://woocommerce.com/document/template-structure/
 * @package WooCommerce\Templates
 * @version 9.4.0
 */

defined('ABSPATH') || exit;

global $product;

// Vérifie que le produit est visible.
if (empty($product) || !$product->is_visible()) {
    return;
}
cw_shop_card($product);
