<?php
/**
 * Photos détourées (fond transparent) des coworkers et des photos du site.
 *
 * Règles :
 *  - UNE SEULE version détourée par photo source, retrouvée par la meta `original` (URL de la photo source) ;
 *  - le service de détourage (IA, lent et coûteux) n'est appelé qu'UNE FOIS par photo : un verrou en base empêche
 *    que plusieurs requêtes simultanées en fabriquent chacune une (c'était la cause des doublons) ;
 *  - le résultat est téléchargé UNE fois, puis importé depuis un fichier local (et non depuis l'URL du service,
 *    qui était appelée trois fois et dont la réponse change à chaque appel) ;
 *  - nommage lisible dans la médiathèque : titre « Détourage — Prénom Nom », fichier detourage-prenom-nom.png ;
 *  - pas de photo source : pas d'appel au service.
 */

if (!defined('ALPHA_SERVICE')) {
    define('ALPHA_SERVICE', 'https://tools.sopress.net/remove-background/');
}

/** Adresse d'appel du service pour une photo source. */
function alpha_service_url($url, $client)
{
    return ALPHA_SERVICE . '?raw&force=true&crop=false&clientId=' . $client . '&image=' . urlencode($url);
}

/**
 * Titre, nom de fichier et texte alternatif lisibles d'une photo détourée.
 *
 * @param string $label Nom de la personne (ou de la photo du site).
 */
function alpha_names($label)
{
    $label = trim(wp_strip_all_tags((string) $label));
    if ($label === '') {
        $label = 'sans nom';
    }
    return [
        'title'    => 'Détourage — ' . $label,
        'filename' => 'detourage-' . sanitize_title($label),
        'alt'      => 'Photo détourée de ' . $label,
    ];
}

/** Nom lisible d'un coworker : nom du polaroid, à défaut nom affiché. */
function alpha_user_label($uid)
{
    $user = get_userdata($uid);
    $nom = function_exists('get_field') ? get_field('polaroid_nom', 'user_' . $uid) : '';
    $nom = $nom ?: ($user->display_name ?? '');
    return $nom ?: 'coworker ' . $uid;
}

/** Libellé d'une photo des options du site (photo_par_defaut -> « photo par défaut »). */
function alpha_option_label($key)
{
    $labels = ['photo_par_defaut' => 'photo par défaut', 'photo_visiteur' => 'photo visiteur', 'photo_nomade' => 'photo nomade'];
    return $labels[$key] ?? ($key ? str_replace('_', ' ', (string) $key) : 'photo du site');
}

// ---------------------------------------------------------------- verrou

/**
 * Prend un verrou (atomique, via la contrainte d'unicité de la table des options, comme le fait le cœur de WordPress
 * pour les mises à jour). Un verrou plus vieux que $ttl secondes (processus mort) est repris.
 */
function alpha_lock($key, $ttl = 180)
{
    global $wpdb;
    $option = 'alpha_lock_' . $key;
    $got = $wpdb->query($wpdb->prepare(
        "INSERT IGNORE INTO `{$wpdb->options}` (`option_name`, `option_value`, `autoload`) VALUES (%s, %s, 'no') /* ALPHA LOCK */",
        $option,
        (string) time()
    ));
    if ($got) {
        return true;
    }
    $since = (int) $wpdb->get_var($wpdb->prepare("SELECT option_value FROM `{$wpdb->options}` WHERE option_name = %s", $option));
    if ($since && time() - $since > $ttl) {
        return (bool) $wpdb->query($wpdb->prepare(
            "UPDATE `{$wpdb->options}` SET option_value = %s WHERE option_name = %s AND option_value = %s",
            (string) time(),
            $option,
            (string) $since
        ));
    }
    return false;
}

function alpha_unlock($key)
{
    global $wpdb;
    $wpdb->delete($wpdb->options, ['option_name' => 'alpha_lock_' . $key]);
}

/**
 * Limite le nombre d'appels SIMULTANÉS au service de détourage (lent, coûteux, et chaque appel occupe un processus PHP).
 * Prend un emplacement libre parmi ALPHA_MAX_CONCURRENT, ou renvoie false : l'appelant n'attend pas, la photo sera
 * détourée à une prochaine requête (en attendant, l'image par défaut est utilisée).
 */
function alpha_take_slot()
{
    $max = defined('ALPHA_MAX_CONCURRENT') ? ALPHA_MAX_CONCURRENT : 2;
    for ($i = 1; $i <= $max; $i++) {
        if (alpha_lock('slot_' . $i, 120)) {
            return 'slot_' . $i;
        }
    }
    return false;
}

// ---------------------------------------------------------------- service

/** Vrai si les octets forment une image exploitable (PNG ou WebP). */
function alpha_is_image($bytes)
{
    $info = is_string($bytes) && $bytes !== '' ? @getimagesizefromstring($bytes) : false;
    return $info && in_array($info[2], [IMAGETYPE_PNG, IMAGETYPE_WEBP], true);
}

/**
 * Appelle le service UNE fois et range l'image obtenue dans un fichier temporaire.
 * Le service répond soit par l'image, soit par l'adresse de l'image.
 *
 * @return string|false Chemin du fichier temporaire.
 */
function alpha_download($api)
{
    $res = wp_remote_get($api, ['timeout' => 90, 'redirection' => 3, 'user-agent' => 'coworking-wp/alpha']);
    if (is_wp_error($res) || wp_remote_retrieve_response_code($res) !== 200) {
        return false;
    }
    $body = wp_remote_retrieve_body($res);
    if (!alpha_is_image($body)) {
        $link = trim((string) $body);
        if (!preg_match('#^https?://\S+$#', $link)) {
            return false;
        }
        $res = wp_remote_get($link, ['timeout' => 90, 'user-agent' => 'coworking-wp/alpha']);
        if (is_wp_error($res) || wp_remote_retrieve_response_code($res) !== 200) {
            return false;
        }
        $body = wp_remote_retrieve_body($res);
        if (!alpha_is_image($body)) {
            return false;
        }
    }
    $tmp = wp_tempnam('alpha.png');
    return file_put_contents($tmp, $body) === false ? false : $tmp;
}

// ---------------------------------------------------------------- coeur

/** Vrai si la pièce jointe a un fichier image lisible et non vide (un fichier vide plante la génération des polaroids). */
function alpha_is_usable($attachment_id)
{
    $file = get_attached_file($attachment_id);
    return $file && is_file($file) && filesize($file) > 0 && @getimagesize($file) !== false;
}

/**
 * ID de la version détourée déjà créée pour cette photo source, ou 0.
 * Requête SQL directe, volontairement : get_posts() met son résultat en cache (Redis), si bien qu'un « aucun résultat »
 * périmé faisait croire aux requêtes simultanées qu'il fallait recréer la version (cause des doublons).
 * Une version dont le fichier est vide ou illisible est supprimée : elle sera recréée proprement.
 */
function alpha_find($url)
{
    global $wpdb;
    $ids = array_map('intval', $wpdb->get_col($wpdb->prepare(
        "SELECT pm.post_id FROM {$wpdb->postmeta} pm JOIN {$wpdb->posts} p ON p.ID = pm.post_id
         WHERE pm.meta_key = 'original' AND pm.meta_value = %s AND p.post_type = 'attachment' ORDER BY pm.post_id ASC",
        $url
    )));
    foreach ($ids as $id) {
        if (alpha_is_usable($id)) {
            return $id;
        }
        wp_delete_attachment($id, true);
    }
    return 0;
}

/**
 * ID de la version détourée de la photo $url, créée au besoin — une seule fois, même si plusieurs requêtes
 * arrivent en même temps (les suivantes attendent le résultat de la première).
 *
 * @param string $url    Photo source (URL complète).
 * @param string $label  Nom lisible (coworker ou photo du site), pour le titre et le fichier.
 * @param string $client Identifiant du client du service.
 * @param array  $meta   Métadonnées supplémentaires à enregistrer à la création.
 * @param bool   $force  Vrai : crée une nouvelle version même s'il en existe déjà une (remplacement volontaire).
 * @return int|false
 */
function alpha_get_or_create($url, $label, $client, $meta = [], $force = false)
{
    if (!$url || !is_string($url)) {
        return false;
    }
    if (!$force && ($id = alpha_find($url))) {
        return $id;
    }

    $lock = md5($url);
    if (get_transient('alpha_fail_' . $lock)) {
        return false; // le service vient d'échouer pour cette photo : on ne le martèle pas
    }
    $deadline = time() + (defined('WP_CLI') && WP_CLI ? 60 : 6); // en web, ne pas immobiliser un worker PHP
    while (!alpha_lock($lock)) {
        if (time() >= $deadline) {
            return false; // l'autre processus est encore au travail : l'appelant retombera sur l'image par défaut
        }
        sleep(1);
        if ($id = alpha_find($url)) {
            return $id;
        }
    }

    try {
        if (!$force && ($id = alpha_find($url))) {
            return $id; // créée pendant l'attente du verrou
        }
        if (!($slot = alpha_take_slot())) {
            return false; // trop d'appels en cours au service : on ne fait pas la queue, retour à l'image par défaut
        }
        try {
            $tmp = alpha_download(alpha_service_url($url, $client));
        } finally {
            alpha_unlock($slot);
        }
        if (!$tmp) {
            set_transient('alpha_fail_' . $lock, 1, 2 * MINUTE_IN_SECONDS);
            return false;
        }
        $names = alpha_names($label);
        $id = insert_attachment_from_file(
            $tmp,
            ['post_title' => $names['title'], 'alt' => $names['alt'], 'filename' => $names['filename']],
            ['original' => $url] + $meta,
            1000
        );
        @unlink($tmp);
        if (!$id) {
            return false;
        }
        // Image identique à une version existante (même empreinte) : on mémorise aussi cette photo source pour la retrouver.
        if (!in_array($url, array_map('strval', get_post_meta($id, 'original', false)), true)) {
            add_post_meta($id, 'original', $url);
        }
        return (int) $id;
    } finally {
        alpha_unlock($lock);
    }
}

/** Coworkers dont la photo détourée est cette pièce jointe. */
function alpha_users_using($attachment_id)
{
    global $wpdb;
    return array_map('intval', $wpdb->get_col($wpdb->prepare(
        "SELECT user_id FROM {$wpdb->usermeta} WHERE meta_key = 'votre_photo_alpha' AND meta_value = %s",
        (string) $attachment_id
    )));
}
