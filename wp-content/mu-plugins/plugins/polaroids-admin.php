<?php
/**
 * Page « Polaroids » : grille des comptes avec leur photo, leur nom et le PDF de leur polaroid.
 * Côté site (pas dans /wp-admin), réservée aux administrateurs de WordPress.
 *
 *  - la page WordPress « Polaroids » (privée) contient le shortcode [phpcode slug="polaroids"] → php-shortcodes/polaroids.php ;
 *  - une entrée « Polaroids » dans le menu d'administration y mène ;
 *  - le téléchargement du PDF passe par ?polaroid_pdf=<id> (administrateurs seulement, lien signé) et donne un nom de
 *    fichier lisible (polaroid-prenom-nom.pdf) ; les PDF eux-mêmes sont générés par photos.coworking-metz.fr.
 */

const COWO_POLAROIDS_SLUG = 'polaroids';
const COWO_POLAROIDS_PDF_BASE = 'https://photos.coworking-metz.fr/';
// Meta du compte : date de la dernière impression du polaroid (heure du site, 'Y-m-d H:i:s').
const COWO_POLAROIDS_PRINTED_META = 'polaroid_derniere_impression';

/** Adresse de la page. */
function cowo_polaroids_url()
{
    return home_url('/' . COWO_POLAROIDS_SLUG . '/');
}

/** Accès réservé aux administrateurs de WordPress. */
function cowo_polaroids_allowed()
{
    return is_user_logged_in() && current_user_can('manage_options');
}

/** Nom affiché d'un compte : nom du polaroid, à défaut nom WordPress. */
function cowo_polaroids_name($row)
{
    return trim((string) ($row->nom ?: $row->display_name)) ?: 'Compte ' . $row->id;
}

/**
 * Comptes ayant une photo de polaroid (même sélection que users.php?pola=true), la plus récente d'abord.
 *
 * @return object[] id, display_name, registered, photo_id, photo_date, nom, seen, printed
 */
function cowo_polaroids_list()
{
    global $wpdb;
    return $wpdb->get_results("
        SELECT u.ID AS id, u.display_name, u.user_registered AS registered,
               CAST(ph.meta_value AS UNSIGNED) AS photo_id, att.post_date AS photo_date,
               nom.meta_value AS nom, seen.meta_value AS seen, printed.meta_value AS printed
        FROM {$wpdb->users} u
        JOIN {$wpdb->usermeta} ph ON ph.user_id = u.ID AND ph.meta_key = 'votre_photo' AND ph.meta_value <> ''
        JOIN {$wpdb->posts} att ON att.ID = CAST(ph.meta_value AS UNSIGNED) AND att.post_type = 'attachment'
        LEFT JOIN {$wpdb->usermeta} nom ON nom.user_id = u.ID AND nom.meta_key = 'polaroid_nom'
        LEFT JOIN {$wpdb->usermeta} seen ON seen.user_id = u.ID AND seen.meta_key = '_derniere_activite'
        LEFT JOIN {$wpdb->usermeta} printed ON printed.user_id = u.ID AND printed.meta_key = '" . COWO_POLAROIDS_PRINTED_META . "'
        ORDER BY att.post_date DESC
    ");
}

/**
 * URL de la meilleure taille DÉJÀ EXISTANTE d'une photo (vignette, moyenne…), sans jamais déclencher la génération
 * d'une taille manquante (le thème les fabrique à la demande, ce qui rendrait la page très lente).
 */
function cowo_polaroids_image($attachment_id)
{
    $file = get_post_meta($attachment_id, '_wp_attached_file', true);
    if (!$file) {
        return null;
    }
    $meta = wp_get_attachment_metadata($attachment_id);
    $base = wp_get_upload_dir()['baseurl'] . '/';
    $dir = dirname($file) === '.' ? '' : dirname($file) . '/';
    foreach (['medium', 'thumbnail', 'medium_large', 'large'] as $size) {
        if (!empty($meta['sizes'][$size]['file'])) {
            return $base . $dir . $meta['sizes'][$size]['file'];
        }
    }
    return $base . $file;
}

// Entrée dans le menu d'administration (adresse relative à /wp-admin/ : WordPress abîme les URL absolues dans les slugs).
add_action('admin_menu', function () {
    add_menu_page('Polaroids', 'Polaroids', 'manage_options', '../' . COWO_POLAROIDS_SLUG . '/', '', 'dashicons-id-alt', 3);
});

// Le titre de la page ne doit pas être préfixé par « Privé : » (la page est privée pour la réserver aux administrateurs).
add_filter('private_title_format', function ($format, $post) {
    return $post && $post->post_name === COWO_POLAROIDS_SLUG ? '%s' : $format;
}, 10, 2);

// La page : jamais en cache, jamais indexée, et introuvable (404) pour qui n'est pas administrateur.
add_action('template_redirect', function () {
    if (!is_page(COWO_POLAROIDS_SLUG)) {
        return;
    }
    nocache_headers();
    header('X-Robots-Tag: noindex, nofollow', true);
    if (!cowo_polaroids_allowed()) {
        global $wp_query;
        $wp_query->set_404();
        status_header(404);
    }
});

// Téléchargement du PDF d'un polaroid.
add_action('init', function () {
    if (!isset($_GET['polaroid_pdf'])) {
        return;
    }
    if (!cowo_polaroids_allowed()) {
        wp_die('Accès réservé aux administrateurs.', 'Accès refusé', ['response' => 403]);
    }
    $uid = (int) $_GET['polaroid_pdf'];
    if (!$uid || !wp_verify_nonce($_GET['_wpnonce'] ?? '', 'polaroid_pdf_' . $uid)) {
        wp_die('Ce lien a expiré : rechargez la page Polaroids.', 'Lien expiré', ['response' => 403]);
    }
    $user = get_userdata($uid);
    if (!$user) {
        wp_die('Compte introuvable.', 'Introuvable', ['response' => 404]);
    }
    $res = wp_remote_get(COWO_POLAROIDS_PDF_BASE . $uid . '.pdf', ['timeout' => 30, 'user-agent' => 'coworking-wp/polaroids']);
    $body = is_wp_error($res) ? '' : wp_remote_retrieve_body($res);
    if (is_wp_error($res) || wp_remote_retrieve_response_code($res) !== 200 || strncmp($body, '%PDF', 4) !== 0) {
        wp_die('Le PDF de ce polaroid n\'est pas disponible pour le moment.', 'PDF indisponible', ['response' => 502]);
    }
    $nom = get_user_meta($uid, 'polaroid_nom', true) ?: $user->display_name;
    nocache_headers();
    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="polaroid-' . (sanitize_title($nom) ?: $uid) . '.pdf"');
    header('Content-Length: ' . strlen($body));
    echo $body;
    exit;
});

/** Date lisible d'une impression (« 30 nov. 2026 ») et sa version détaillée pour l'infobulle. */
function cowo_polaroids_printed_labels($datetime)
{
    $ts = $datetime ? (int) strtotime($datetime) : 0;
    if (!$ts) {
        return ['label' => '', 'title' => ''];
    }
    return ['label' => date_i18n('j M Y', $ts), 'title' => date_i18n('l j F Y \à H\hi', $ts)];
}

// « Marquer comme imprimé » : enregistre la date de dernière impression dans une meta du compte (clear=1 : l'efface).
add_action('wp_ajax_cowo_polaroid_printed', function () {
    check_ajax_referer('cowo_polaroid_printed', '_ajax_nonce');
    if (!cowo_polaroids_allowed()) {
        wp_send_json_error(['message' => 'Accès réservé aux administrateurs.'], 403);
    }
    $uid = (int) ($_POST['uid'] ?? 0);
    if (!$uid || !get_userdata($uid)) {
        wp_send_json_error(['message' => 'Compte introuvable.'], 404);
    }
    if (!empty($_POST['clear'])) {
        delete_user_meta($uid, COWO_POLAROIDS_PRINTED_META);
        wp_send_json_success(['uid' => $uid, 'printed' => '', 'label' => '', 'title' => '', 'ts' => 0]);
    }
    $now = current_time('mysql');
    update_user_meta($uid, COWO_POLAROIDS_PRINTED_META, $now);
    wp_send_json_success(['uid' => $uid, 'printed' => $now, 'ts' => (int) strtotime($now)] + cowo_polaroids_printed_labels($now));
});

/**
 * Actions groupées.
 *  - ZIP : POST ?polaroid_zip=1 (nonce « polaroid_zip », uids[]) → archive des PDF, téléchargés en parallèle depuis le service photos.
 *  - « Marquer comme imprimés » : action ajax cowo_polaroid_printed_bulk (nonce « cowo_polaroid_printed », uids[]).
 */
const COWO_POLAROIDS_BULK_MAX = 60;

function cowo_polaroids_bulk_uids()
{
    $uids = array_values(array_unique(array_filter(array_map('intval', (array) ($_POST['uids'] ?? [])))));
    return array_slice($uids, 0, COWO_POLAROIDS_BULK_MAX);
}

add_action('init', function () {
    if (!isset($_GET['polaroid_zip'])) {
        return;
    }
    if (!cowo_polaroids_allowed()) {
        wp_die('Accès réservé aux administrateurs.', 'Accès refusé', ['response' => 403]);
    }
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !wp_verify_nonce($_POST['_wpnonce'] ?? '', 'polaroid_zip')) {
        wp_die('Ce lien a expiré : rechargez la page Polaroids.', 'Lien expiré', ['response' => 403]);
    }
    $uids = cowo_polaroids_bulk_uids();
    if (!$uids) {
        wp_die('Aucun polaroid sélectionné.', 'Sélection vide', ['response' => 400]);
    }
    if (!class_exists('ZipArchive')) {
        wp_die('Extension ZIP indisponible sur le serveur.', 'ZIP impossible', ['response' => 500]);
    }
    @set_time_limit(180);

    // téléchargement en parallèle (6 à la fois)
    $bodies = [];
    $mh = curl_multi_init();
    $handles = [];
    $queue = $uids;
    $start = function () use (&$queue, &$handles, $mh) {
        $uid = array_shift($queue);
        $ch = curl_init(COWO_POLAROIDS_PDF_BASE . $uid . '.pdf');
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 60, CURLOPT_CONNECTTIMEOUT => 10, CURLOPT_USERAGENT => 'coworking-wp/polaroids', CURLOPT_FOLLOWLOCATION => true]);
        curl_multi_add_handle($mh, $ch);
        $handles[(int) $ch] = [$ch, $uid];
    };
    for ($i = 0; $i < 6 && $queue; $i++) {
        $start();
    }
    do {
        curl_multi_exec($mh, $running);
        while ($info = curl_multi_info_read($mh)) {
            [$ch, $uid] = $handles[(int) $info['handle']];
            $body = curl_multi_getcontent($ch);
            $bodies[$uid] = (curl_getinfo($ch, CURLINFO_HTTP_CODE) === 200 && strncmp((string) $body, '%PDF', 4) === 0) ? $body : null;
            curl_multi_remove_handle($mh, $ch);
            curl_close($ch);
            unset($handles[(int) $info['handle']]);
            if ($queue) {
                $start();
            }
        }
        if ($running) {
            curl_multi_select($mh, 1);
        }
    } while ($running || $queue);
    curl_multi_close($mh);

    $tmp = wp_tempnam('polaroids.zip');
    $zip = new ZipArchive();
    $zip->open($tmp, ZipArchive::OVERWRITE);
    $used = [];
    $failed = [];
    foreach ($uids as $uid) {
        $user = get_userdata($uid);
        if (!$user || empty($bodies[$uid])) {
            $failed[] = $user ? ($user->display_name . ' (n° ' . $uid . ')') : ('n° ' . $uid);
            continue;
        }
        $nom = get_user_meta($uid, 'polaroid_nom', true) ?: $user->display_name;
        $base = 'polaroid-' . (sanitize_title($nom) ?: $uid);
        $name = isset($used[$base]) ? $base . '-' . $uid : $base;
        $used[$base] = true;
        $zip->addFromString($name . '.pdf', $bodies[$uid]);
    }
    if ($failed) {
        $zip->addFromString('LISEZ-MOI.txt', "Ces PDF n'ont pas pu être générés (réessayez plus tard) :\n- " . implode("\n- ", $failed) . "\n");
    }
    $count = count($used);
    $zip->close();
    if (!$count) {
        @unlink($tmp);
        wp_die('Aucun PDF n\'a pu être généré pour le moment. Réessayez dans quelques instants.', 'PDF indisponibles', ['response' => 502]);
    }
    nocache_headers();
    header('Content-Type: application/zip');
    header('Content-Disposition: attachment; filename="polaroids-' . current_time('Y-m-d') . '.zip"');
    header('Content-Length: ' . filesize($tmp));
    readfile($tmp);
    @unlink($tmp);
    exit;
});

add_action('wp_ajax_cowo_polaroid_printed_bulk', function () {
    check_ajax_referer('cowo_polaroid_printed', '_ajax_nonce');
    if (!cowo_polaroids_allowed()) {
        wp_send_json_error(['message' => 'Accès réservé aux administrateurs.'], 403);
    }
    $uids = cowo_polaroids_bulk_uids();
    if (!$uids) {
        wp_send_json_error(['message' => 'Aucun polaroid sélectionné.'], 400);
    }
    $now = current_time('mysql');
    $labels = cowo_polaroids_printed_labels($now);
    $done = [];
    foreach ($uids as $uid) {
        if (get_userdata($uid)) {
            update_user_meta($uid, COWO_POLAROIDS_PRINTED_META, $now);
            $done[] = $uid;
        }
    }
    wp_send_json_success(['uids' => $done] + $labels);
});

