<?php
/**
 * Logique métier du site, historiquement portée par le thème enfant « ave-child ».
 *
 * Le thème « coworking » est purement visuel : tout ce qui n'est PAS de l'affichage vit ici.
 * Ce fichier est chargé automatiquement (includes/*.inc.php, cf. main.php) ; le code
 * proprement dit est dans features/metier/, dossier volontairement NON auto-chargé,
 * inclus explicitement ci-dessous.
 *
 * Garde de transition : tant que « ave-child » est le thème actif, c'est son functions.php
 * qui porte encore ces mêmes hooks (les charger deux fois redéclarerait les fonctions).
 * Retour arrière possible à tout moment : réactiver ave-child suffit.
 */
if (!defined('ABSPATH')) {
    exit;
}

if (get_option('stylesheet') === 'ave-child') {
    return;
}

define('COWORKING_METIER_DIR', MUDIR . '/features/metier');

// Hooks WooCommerce / WordPress (ex-functions.php d'ave-child)
require_once COWORKING_METIER_DIR . '/hooks.php';

// Fonctionnalités (ex-features/ d'ave-child)
require_once COWORKING_METIER_DIR . '/chart-day-month.php';
require_once COWORKING_METIER_DIR . '/coworker-account/user-balance.php';
require_once COWORKING_METIER_DIR . '/coworker-account/user-presences.php';
require_once COWORKING_METIER_DIR . '/coworker-account/user-subscription.php';

// Passerelle transitoire « Mon compte » (phase 4 du nouveau thème)
require_once COWORKING_METIER_DIR . '/wc-templates.php';
