<?php
/**
 * COMPATIBILITÉ TRANSITOIRE (phase 1 du thème « coworking »).
 *
 * Les pages existantes contiennent des shortcodes WPBakery (vc_*) et Liquid/ave-core (ld_*).
 * Quand ces plugins sont désactivés, on enregistre des shortcodes de repli minimalistes
 * (features/compat-builder/vc-fallback.php) pour que les pages restent lisibles.
 * Ce fichier sera supprimé en phase 2 (pages reprises sur des gabarits génériques).
 *
 * Inactif tant que js_composer / ave-core fournissent eux-mêmes les shortcodes.
 */
if (!defined('ABSPATH')) {
    exit;
}

require_once MUDIR . '/features/compat-builder/vc-fallback.php';
