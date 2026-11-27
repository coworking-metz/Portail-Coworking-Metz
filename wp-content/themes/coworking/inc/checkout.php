<?php
/**
 * Panier, commande et confirmation (phase 3B) : réglages côté PHP strictement visuels.
 * Gabarits : woocommerce/cart/*, woocommerce/checkout/*. CSS : assets/css/pages-checkout.css (auto-chargé).
 * Aucune logique métier ici (elle reste dans le mu-plugin).
 */
if (!defined('ABSPATH')) {
    exit;
}

// Commande réservée aux comptes (commande invité désactivée) : texte sous le formulaire de connexion
// (voir woocommerce/checkout/form-login.php et form-checkout.php).
add_filter('woocommerce_checkout_must_be_logged_in_message', function () {
    return __('Un compte est nécessaire pour passer commande.', 'coworking');
});

// Le retrait du message « panier vide » par défaut est fait dans woocommerce/cart/cart-empty.php.
