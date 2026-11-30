<?php
/**
 * Plugin Name: Médiathèque : miniatures à la demande limitées
 * Description: Le thème Liquid (liquid_media_downsize, filtre image_downsize) génère à la volée toute taille d'image manquante.
 *              La médiathèque demande les ~64 tailles de chaque image : une page de 80 médias dépassait 30 s (max_execution_time)
 *              et provoquait « Il y a eu une erreur critique ». Pendant le chargement de la médiathèque (admin-ajax
 *              query-attachments, aussi utilisé par les champs image ACF), seules thumbnail, medium et large sont générées
 *              à la demande. Le site public et le choix d'une taille dans l'éditeur ne changent pas.
 *              Retour arrière : supprimer ce fichier.
 */

add_action('admin_init', function () {
    if (!wp_doing_ajax() || ($_REQUEST['action'] ?? '') !== 'query-attachments') {
        return;
    }
    if (!function_exists('liquid_media_downsize') || !has_filter('image_downsize', 'liquid_media_downsize')) {
        return;
    }
    remove_filter('image_downsize', 'liquid_media_downsize', 10);
    add_filter('image_downsize', function ($out, $id, $size) {
        return in_array($size, ['thumbnail', 'medium', 'large'], true) ? liquid_media_downsize($out, $id, $size) : $out;
    }, 10, 3);
}, 1);
