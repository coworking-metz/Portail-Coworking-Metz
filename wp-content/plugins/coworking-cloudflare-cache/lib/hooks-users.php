<?php

use CoworkingMetz\CloudflareCache\Cache;

/**
 * Tout changement d'un utilisateur invalide ses tags (photos, polaroïd, JSON, PDF, API polaroïd).
 * Les hooks sont larges volontairement : invalider coûte peu (revalidation 304), oublier coûte une photo périmée.
 */

add_action('profile_update', fn($id) => Cache::invalidateUser($id), 100);
add_action('user_register', fn($id) => Cache::invalidateUser($id), 100);
add_action('delete_user', fn($id) => Cache::invalidateUser($id), 100);
add_action('set_user_role', fn($id) => Cache::invalidateUser($id), 100);
add_action('add_user_role', fn($id) => Cache::invalidateUser($id), 100);
add_action('remove_user_role', fn($id) => Cache::invalidateUser($id), 100);

/** Meta utilisateur qui entrent dans le rendu d'une photo / d'un polaroïd (ACF inclus). */
function coworking_cf_is_photo_meta($key): bool
{
    $key = ltrim((string) $key, '_');
    return $key === 'votre_photo' || $key === 'votre_photo_alpha' || $key === 'url_image_trombinoscope'
        || str_starts_with($key, 'polaroid_');
}
foreach (['added_user_meta', 'updated_user_meta', 'deleted_user_meta'] as $hook) {
    add_action($hook, function ($a, $user_id, $meta_key) {
        if (coworking_cf_is_photo_meta($meta_key)) Cache::invalidateUser($user_id);
    }, 10, 3);
}

/** update_field() d'ACF sur un utilisateur. */
add_action('acf/save_post', function ($post_id) {
    if (is_string($post_id) && preg_match('/^user_(\d+)$/', $post_id, $m)) {
        Cache::invalidateUser($m[1]);
    }
    if ($post_id === 'options') {
        // Réglages globaux (fonds, polaroïd par défaut...) : toutes les photos sont concernées.
        Cache::invalidate([Cache::TAG_SITE_PHOTOS, CLOUDFLARE_SITE_SLUG]);
    }
}, 20);

/** Fichier média modifié (recadrage, remplacement) : invalider les membres qui l'utilisent. */
function coworking_cf_invalidate_users_of_attachment($attachment_id): void
{
    global $wpdb;
    $ids = $wpdb->get_col($wpdb->prepare(
        "SELECT user_id FROM {$wpdb->usermeta} WHERE meta_key IN ('votre_photo','votre_photo_alpha','url_image_trombinoscope') AND meta_value = %s",
        (string) $attachment_id
    ));
    foreach ($ids as $id) Cache::invalidateUser($id);
}
add_action('edit_attachment', 'coworking_cf_invalidate_users_of_attachment');
add_action('wp_update_attachment_metadata', function ($data, $id) {
    coworking_cf_invalidate_users_of_attachment($id);
    return $data;
}, 10, 2);
add_action('delete_attachment', 'coworking_cf_invalidate_users_of_attachment');
