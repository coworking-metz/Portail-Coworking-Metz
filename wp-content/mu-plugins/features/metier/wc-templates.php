<?php
/**
 * Passerelle TRANSITOIRE pour « Mon compte » (phase 4 du nouveau thème).
 *
 * Le thème ave-child surchargeait quatre gabarits WooCommerce qui portent de la logique métier
 * (solde de tickets, présences, abonnements, champ réservé aux non-nomades). Le thème « coworking »
 * ne les embarque pas encore : on sert ici les copies à l'identique, SAUF si le thème actif
 * fournit lui-même le gabarit (la phase 4 prendra alors la main sans rien changer ici).
 */
if (!defined('ABSPATH')) {
    exit;
}

add_filter('woocommerce_locate_template', function ($template, $template_name, $template_path) {
    static $geres = [
        'myaccount/dashboard.php',
        'myaccount/downloads.php',
        'myaccount/payment-methods.php',
        'myaccount/form-edit-account.php',
    ];
    if (!in_array($template_name, $geres, true)) {
        return $template;
    }
    if (locate_template([trailingslashit($template_path) . $template_name])) {
        return $template; // le thème actif a son propre gabarit
    }
    $copie = __DIR__ . '/wc-templates/' . $template_name;
    return file_exists($copie) ? $copie : $template;
}, 10, 3);
