<?php
function get_image_fond_pola()
{
    if (!get_field('activer_theme_trombi', 'option')) return;

    $image_fond_pola = get_attached_file(get_field('image_fond_pola', 'option'));
    return $image_fond_pola;
}


/**
 * Chemin de la version détourée (fond transparent) de la photo d'un coworker.
 *
 * Une seule version par photo : elle est retrouvée si elle existe déjà (jamais regénérée pour la même photo),
 * créée une seule fois sinon (voir alpha_get_or_create), et remplace l'ancienne quand le coworker change de photo.
 * Sans photo, aucun appel au service : l'API renvoie alors l'image détourée par défaut.
 */
function get_alpha_polaroid($uid, $file)
{
    if (WP_ENVIRONMENT_TYPE == 'local') return;
    if (!$file) return;
    if (basename($file) == 'default.jpg' || basename($file) == 'poussin.jpg') {
        return str_replace('.jpg', '-alpha.png', $file);
    }
    $url = pathTourl($file);
    if (!$url) return;

    $alpha_id = (int) get_field('votre_photo_alpha', 'user_' . $uid);
    $current = $alpha_id && get_post($alpha_id) && alpha_is_usable($alpha_id);

    // 1. La version détourée de CETTE photo est déjà en place : rien à faire.
    if ($current && in_array($url, array_map('strval', get_post_meta($alpha_id, 'original', false)), true)) {
        return urlToPath(wp_get_attachment_url($alpha_id));
    }

    // 2. Sinon on la retrouve ou on la crée, une seule fois.
    $new_id = alpha_get_or_create($url, alpha_user_label($uid), 'coworking-polaroid-alpha', ['alpha_user' => (int) $uid]);
    if (!$new_id) {
        // Service indisponible ou fabrication en cours : on garde l'ancienne version si elle existe.
        return $current ? urlToPath(wp_get_attachment_url($alpha_id)) : null;
    }

    update_field('votre_photo_alpha', $new_id, 'user_' . $uid);

    // 3. Le coworker a changé de photo : l'ancienne version détourée (si elle ne sert qu'à lui) est supprimée.
    if ($alpha_id && $alpha_id !== $new_id && get_post($alpha_id) && alpha_users_using($alpha_id) === [] && count(get_post_meta($alpha_id, 'original', false)) <= 1) {
        wp_delete_attachment($alpha_id, true);
    }
    return urlToPath(wp_get_attachment_url($new_id));
}

function polaroid_output($file)
{
    $expires = 86400; // 60 seconds * 60 minutes * 24 hours = 1 day
    header('Cache-Control: max-age=' . $expires . ', must-revalidate');
    header('Pragma: cache');
    header('Expires: ' . gmdate('D, d M Y H:i:s', time() + $expires) . ' GMT');

    header('Content-Type: image/jpeg');
    echo file_get_contents($file);
    exit;
}

function polaroid_gen_file($uid = null)
{
    if (!$uid) {
        $user = wp_get_current_user();
        if (!$user) return;
        $uid = $user->ID;
    }

    return ABSPATH . '/polaroid/' . $uid . '.jpg';
}
function polaroid_url($uid = null, $domain = false)
{
    if (!$uid) {
        $user = wp_get_current_user();
        if (!$user) return;
        $uid = $user->ID;
    }

    $image = wp_get_attachment_url(get_user_meta($uid, 'url_image_trombinoscope', true));

    if ($image) {
        return $image;
    } else {
        return ($domain ? site_url() : '') . '/polaroid/' . $uid . '.jpg';
    }
}



function polaroid_existe($uid = null)
{

    $polaroid = polaroid_get($uid, false);
    return $polaroid['photo'] && $polaroid['nom'];

    // if (!$uid) {
    //     $user = wp_get_current_user();
    //     if (!$user) return;
    //     $uid = $user->ID;
    // }


    // $ret = true;
    // if (!$uid) $ret = false;

    // // $photo = get_field('votre_photo', 'user_' . $uid);
    // // if (!$photo) $ret = false;

    // $nom = get_field('polaroid_nom', 'user_' . $uid);
    // if (!$nom) {
    //     $user_info = get_userdata($uid);
    //     $nom = $user_info->display_name ?? false;
    //     if (!$nom) {
    //         $ret = false;
    //     }
    // }

    // if (!$ret) {
    //     $image = get_user_meta($uid, 'url_image_trombinoscope', true);
    //     if ($image) {
    //         $ret = true;
    //     }
    // }

    // return $ret;
}
function polaroid_clear_cache($uid) {
		$photos = json_decode(@file_get_contents('https://photos.coworking-metz.fr/'.$uid.'.json', false, stream_context_create(['http'=>['timeout'=>8]])), true);
	if(!$photos) return;
	$urls=[];

	foreach($photos as $type => $data) {
		if(is_array($data)) {
			$urls = array_merge($urls,array_values($data));
		} else {
			$urls[] = $data;
		}
	}
	$urls = array_filter($urls);

    $data = @file_get_contents('https://www.coworking-metz.fr/api-json-wp/cowo/v1/trombi', false, stream_context_create(['http'=>['timeout'=>8]]));
    $reglages = json_decode($data, true);
	$hash = '?'.md5(json_encode($reglages));
	$urls = array_merge($urls,array_map(function($url) use($hash) { return $url.$hash; },$urls));

    $urls[] = 'https://www.coworking-metz.fr/api-json-wp/cowo/v1/polaroid/'.$uid;
    CoworkingMetz\CloudFlare::purgeUrls($urls);

}
function polaroid_get($uid = null, $defaults = true)
{
    if (!$uid) {
        $user = wp_get_current_user();
        if (!$user) return;
        $uid = $user->ID;
    }


    if (!$uid) return;

    $user_info = get_userdata($uid);

    $photo = get_field('votre_photo', 'user_' . $uid);
    $nom = get_field('polaroid_nom', 'user_' . $uid);
    if (!$nom) {
        $nom = $user_info->display_name ?? false;
    }
    $description = get_field('polaroid_description', 'user_' . $uid);
    $complement = get_field('polaroid_complement', 'user_' . $uid);

    $file = get_attached_file($photo);

    if (!$file && $defaults) {
        $file = ABSPATH . 'polaroid/images/default.jpg';
    }
    // $file = get_gravatar_url($user_info->user_email);
    $visite = false;

    if(isNomade($user_info)) {
        $description='Coworker/euse nomade';    
        $complement='';
    }

    if(is_visiteur($user_info)) {
        if($defaults) {
            $file = ABSPATH . 'polaroid/images/poussin.jpg';
        } else $file=false;
        $description='Visite & Journée d\'essai';    
        $complement='';
        $visite = true;
    }
    $alpha = get_alpha_polaroid($uid, $file);
    
    return ['photo' => $file, 'alpha' => $alpha, 'nom' => $nom, 'description' => $description, 'complement' => $complement, 'visite'=>$visite, 'nomade'=>isNomade($user_info)];
}
function polaroid_tmpphoto($uid = null)
{
    if (!$uid) {
        $user = wp_get_current_user();
        if (!$user) return;
        $uid = $user->ID;
    }

    $tmpdir = polaroid_tmpdir();
    $tmp_photo = $tmpdir . '/photo_' . $uid;
    return $tmp_photo;
}
function polaroid_tmpfile()
{
    return polaroid_tmpdir() . '/' . md5(rand());
}
function polaroid_tmpdir()
{
    $upload_dir = wp_upload_dir();
    $tmpdir = $upload_dir['basedir'] . '/tmp';
    if (!is_dir($tmpdir)) {
        mkdir($tmpdir, 0775);
    }
    return $tmpdir;
}
function polaroid_upload()
{

    
    wp_enqueue_style('fonts', '/fonts/eveleth/eveleth.css', array(), time(), false);
    wp_enqueue_style('polaroid', '/wp-content/mu-plugins/polaroid/polaroid.css', array(), time(), false);
    wp_enqueue_script('polaroid', '/wp-content/mu-plugins/polaroid/polaroid.js', array(), time(), false);
    get_template_part('polaroid'); // This will load polaroid.php from your theme.
    // var_dump($_FILES);
}

function getBase64EncodedImage($path)
{
    // Check if file exists
    if (!file_exists($path)) {
        return false;
    }

    // Read the file content
    $fileContent = file_get_contents($path);
    if ($fileContent === false) {
        return false;
    }
    // Use finfo to detect the MIME type of the file
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mimeType = $finfo->buffer($fileContent);

    // Convert the image to base64
    $base64Encoded = base64_encode($fileContent);

    // Return the src-ready encoded string
    return "data:$mimeType;base64,$base64Encoded";
}
