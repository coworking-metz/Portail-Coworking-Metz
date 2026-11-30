<?php
function isImagePhoto($url)
{
return true;
    $payload = askGPT('Dis moi si ce fichier image est bien une photo en prise de vue réelle et quelle contient bien un visage humain. Ta réponse sera composée d\'un mot : true si c\'est une photo avec un visage, false sinon', ['image' => $url]);

    if($payload['status']!= 'success') return true; // dans le cas où chatgpt n'a pas sur donner une réponse claire
    if($payload['response'] === 'true') return true;
}

function isImagePhotoConnue($url)
{
return true;
    $payload = askGPT('Dis moi si cette photo présente le visage d\'une personnalité connue. Ta réponse sera composée du nom de la personnalité connue, "false" sinon', ['image' => $url]);

    if($payload['status']!= 'success') return true; // dans le cas où chatgpt n'a pas sur donner une réponse claire
    if($payload['response'] === 'true') return true;
}

/**
 * Version détourée d'une photo du site (options « polaroids » : photo par défaut, visiteur, nomade…).
 * Créée une seule fois puis mémorisée : pas de recherche ni d'appel au service à chaque requête de l'API.
 *
 * @param string      $url URL de la photo source.
 * @param string|null $key Nom de l'option (photo_par_defaut…), pour nommer le détourage dans la médiathèque.
 * @return string|false URL de la version détourée.
 */
function generer_image_alpha($url, $key = null)
{
    if (!$url || !is_string($url)) {
        return false;
    }
    $cache = 'alpha_opt_' . md5($url);
    $id = (int) get_transient($cache);
    if (!$id || !get_post($id)) {
        $id = alpha_get_or_create($url, alpha_option_label($key), 'coworking-image-alpha');
        if ($id) {
            set_transient($cache, $id, DAY_IN_SECONDS);
        }
    }
    return $id ? wp_get_attachment_url($id) : false;
}
/**
 * Converts a PNG image to a JPEG image
 *
 * @param string $from The path to the PNG image to convert
 * @param string|bool $to The path to save the JPEG image to
 * @param int $quality The quality of the JPEG image
 *
 * @return string|bool The path to the JPEG image if successful, otherwise false
 */
function pngToJpeg($from, $to = false, $quality = 80)
{

    if (!$to) {
        $to = str_replace('.png', '.jpg', $from);
    }
    $image = imagecreatefromfile($from);
    if (!$image) return false;

    $ret = imagejpeg($image, $to, $quality);
    imagedestroy($image);

    return $ret ? $to : false;
}
