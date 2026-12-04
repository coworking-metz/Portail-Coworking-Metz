<?php

use CoworkingMetz\CloudflareCache\Cache;


/** Actions manuelles : invalidation (jamais de purge). */
add_action('admin_init', function () {
    if (!isset($_GET['cowo-cf-invalidate']) || !current_user_can('manage_options')) return;
    check_admin_referer('cowo-cf-invalidate');
    $what = sanitize_key($_GET['cowo-cf-invalidate']);
    if ($what === 'site') Cache::invalidateSite();
    if ($what === 'photos') Cache::invalidate(Cache::TAG_SITE_PHOTOS);
    if ($what === 'all') Cache::invalidateEverything();
    Cache::flush();
    wp_safe_redirect(add_query_arg('cowo-cf-done', $what, admin_url('options-general.php?page=coworking-cloudflare-cache')));
    exit;
});

add_action('admin_menu', function () {
    add_options_page('Cache Cloudflare', 'Cache Cloudflare', 'manage_options', 'coworking-cloudflare-cache', function () {
        $link = fn($what, $label) => '<a class="button" href="' . esc_url(wp_nonce_url(admin_url('options-general.php?cowo-cf-invalidate=' . $what), 'cowo-cf-invalidate')) . '">' . esc_html($label) . '</a> ';
        echo '<div class="wrap"><h1>Cache Cloudflare</h1>';
        echo '<p>Les actions ci-dessous <strong>invalident</strong> (soft purge) : le contenu est revalidé avec l\'origine, pas supprimé.</p>';
        echo '<p>' . $link('site', 'Invalider le site (tag ' . CLOUDFLARE_SITE_SLUG . ')') . $link('photos', 'Invalider toutes les photos') . $link('all', 'Tout invalider (zone entière)') . '</p>';
        echo '<h2>Dernières opérations</h2><table class="widefat striped"><thead><tr><th>Date</th><th>Tags</th><th>Résultat</th></tr></thead><tbody>';
        foreach (get_option('coworking_cf_log', []) as $row) {
            printf('<tr><td>%s</td><td>%s</td><td>%s</td></tr>',
                esc_html(wp_date('d/m H:i:s', $row['t'])),
                esc_html(implode(', ', $row['body']['tags'] ?? $row['body']['files'] ?? ['(tout)'])),
                $row['ok'] ? esc_html($row['msg']) : '<strong style="color:#b32d2e">' . esc_html($row['msg']) . '</strong>');
        }
        echo '</tbody></table></div>';
    });
});
