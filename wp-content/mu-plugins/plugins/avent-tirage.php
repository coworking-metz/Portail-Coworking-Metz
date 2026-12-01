<?php

/**
 * Calendrier de l'avent : tirage quotidien automatique.
 *
 * Remplace l'ancien tirage déclenché côté navigateur par le trombinoscope (?master=true).
 * Toutes les 5 minutes, si le calendrier est en cours, que l'heure de tirage est passée
 * et qu'aucun tirage n'existe pour aujourd'hui, un membre présent au coworking est tiré au sort.
 */

add_filter('cron_schedules', function ($schedules) {
    $schedules['every_five_minutes'] = [
        'interval' => 300,
        'display'  => __('Every 5 Minutes'),
    ];
    return $schedules;
});

add_action('init', function () {
    if (!wp_next_scheduled('cron_avent_tirage')) {
        wp_schedule_event(time(), 'every_five_minutes', 'cron_avent_tirage');
    }
});

add_action('cron_avent_tirage', 'avent_faire_tirage_du_jour');

/**
 * Fait le tirage du jour si les conditions sont réunies.
 *
 * @return int|false ID du gagnant, ou false si aucun tirage n'a été fait
 */
function avent_faire_tirage_du_jour()
{
    if (!get_field('activer_avent', 'option')) return false;

    $avent = get_field('avent', 'option');
    if (!$avent) return false;

    $debut = DateTime::createFromFormat('d/m/Y', $avent['debut_avent'] ?? '');
    $fin   = DateTime::createFromFormat('d/m/Y', $avent['fin_avent'] ?? '');
    if (!$debut || !$fin) return false;

    $date  = current_time('Y-m-d');
    $heure = current_time('H:i');

    if ($date < $debut->format('Y-m-d') || $date > $fin->format('Y-m-d')) return false;
    if ($heure < ($avent['heure_tirage'] ?: '11:00')) return false;

    $tirages = avent_get_tirages();
    if (isset($tirages[$date])) return false;

    // Verrou pour éviter deux tirages simultanés
    $lock = 'avent_tirage_lock';
    if (get_transient($lock)) return false;
    set_transient($lock, 1, 120);

    try {
        // Membres présents (hors visiteurs), même source et même fenêtre que le trombinoscope
        $presents = tickets('/current-members', ['payload' => ['delay' => 15]]);
        if (!is_array($presents)) return false;

        $ids = [];
        foreach ($presents as $membre) {
            $id = intval($membre['wpUserId'] ?? 0);
            if ($id && get_userdata($id)) $ids[$id] = $id;
        }
        $ids = array_values($ids);
        if (!$ids) return false; // personne : on réessaiera au prochain passage

        // On évite les anciens lauréats tant qu'il reste des présents qui n'ont pas gagné
        $deja = array_map('intval', array_values($tirages));
        $candidats = array_values(array_diff($ids, $deja));
        if (!$candidats) $candidats = $ids;

        $gagnant = $candidats[array_rand($candidats)];

        if (avent_add_tirage($gagnant, $date)) {
            avent_email_alerte($gagnant, $date);
            return $gagnant;
        }
        return false;
    } finally {
        delete_transient($lock);
    }
}
