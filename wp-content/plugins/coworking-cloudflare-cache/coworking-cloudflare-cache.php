<?php

/**
 * Plugin Name: Coworking Cloudflare Cache
 * Description: Invalidation fine (soft purge) du cache Cloudflare par Cache-Tag : pages, API, et photos des membres (photos.coworking-metz.fr).
 * Version: 1.0.0
 * Requires PHP: 8.0
 * Text Domain: coworking-cloudflare-cache
 *
 * Constantes à définir dans wp-config.php :
 *   CLOUDFLARE_ZONE_ID             identifiant de la zone coworking-metz.fr
 *   CLOUDFLARE_API_KEY_FOR_CACHE   token API avec la permission « Cache Purge » (valable aussi pour l'invalidation)
 * Optionnelles :
 *   CLOUDFLARE_SITE_SLUG           tag commun à toutes les pages du site (défaut : cowo-www)
 *   CLOUDFLARE_DEBUG_HEADERS       false pour ne pas exposer l'en-tête Custom-Cache-Tag (défaut : true)
 *   CLOUDFLARE_FORCE_ENABLE        true pour invalider aussi hors production
 */

if (!defined('ABSPATH')) exit;

if (!defined('CLOUDFLARE_ZONE_ID') || !defined('CLOUDFLARE_API_KEY_FOR_CACHE')) {
    add_action('admin_notices', function () {
        if (!current_user_can('activate_plugins')) return;
        echo '<div class="notice notice-warning"><p><strong>Coworking Cloudflare Cache :</strong> définir <code>CLOUDFLARE_ZONE_ID</code> et <code>CLOUDFLARE_API_KEY_FOR_CACHE</code> dans wp-config.php.</p></div>';
    });
    return;
}

if (!defined('CLOUDFLARE_SITE_SLUG')) {
    define('CLOUDFLARE_SITE_SLUG', 'cowo-www');
}

require __DIR__ . '/lib/cache.php';
require __DIR__ . '/lib/headers.php';
require __DIR__ . '/lib/hooks-users.php';
require __DIR__ . '/lib/hooks-content.php';
require __DIR__ . '/lib/admin.php';
