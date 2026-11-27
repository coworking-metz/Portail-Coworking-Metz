<?php
/**
 * Shortcodes de repli vc_* / ld_* : rendu simple du contenu intérieur, sans CSS lourd.
 * Enregistrés tardivement et seulement si le shortcode n'existe pas déjà (plugins actifs).
 */
if (!defined('ABSPATH')) {
    exit;
}

/** Décode un attribut « link » WPBakery : url:https%3A...|title:Titre|target:_blank */
function cw_vc_link($raw)
{
    $out = ['url' => '', 'title' => '', 'target' => ''];
    foreach (explode('|', (string) $raw) as $part) {
        $kv = explode(':', $part, 2);
        if (count($kv) === 2 && isset($out[$kv[0]])) {
            $out[$kv[0]] = rawurldecode($kv[1]);
        }
    }
    return $out;
}

function cw_vc_button($title, $link)
{
    $l = cw_vc_link($link);
    if ($l['url'] === '') {
        return '';
    }
    $rel = $l['target'] === '_blank' ? ' target="_blank" rel="noopener"' : '';
    return '<p class="cw-vc-btn"><a class="cw-btn cw-btn--primary" href="' . esc_url($l['url']) . '"' . $rel . '>' . esc_html($title ?: $l['title'] ?: 'En savoir plus') . '</a></p>';
}

function cw_vc_id($atts)
{
    return !empty($atts['el_id']) ? ' id="' . esc_attr($atts['el_id']) . '"' : '';
}

function cw_vc_register_fallbacks()
{
    $reg = function ($tag, $cb) {
        if (!shortcode_exists($tag)) {
            add_shortcode($tag, $cb);
        }
    };
    $inner = function ($content) {
        return do_shortcode((string) $content);
    };

    // Blocs désactivés dans le builder (disable_element="yes") : rien à afficher
    $row = function ($atts, $content = '') use ($inner) {
        $atts = (array) $atts;
        if (($atts['disable_element'] ?? '') === 'yes') {
            return '';
        }
        $dark = (($atts['enable_overlay'] ?? '') === 'yes') || (isset($atts['css']) && preg_match('/background[^;]*(#0|#1|rgb\(\s*0|url\()/i', $atts['css']));
        return '<div class="cw-vc-row' . ($dark ? ' cw-vc-row--dark' : '') . '"' . cw_vc_id($atts) . '>' . $inner($content) . '</div>';
    };
    $reg('vc_row', $row);
    $reg('vc_row_inner', $row);

    $col = function ($atts, $content = '') use ($inner) {
        $atts = (array) $atts;
        if (($atts['disable_element'] ?? '') === 'yes') {
            return '';
        }
        $w = str_replace('/', '-', $atts['width'] ?? '');
        $cls = 'cw-vc-col' . ($w && preg_match('/^\d-\d$/', $w) ? ' cw-w-' . $w : '');
        return '<div class="' . esc_attr($cls) . '">' . $inner($content) . '</div>';
    };
    $reg('vc_column', $col);
    $reg('vc_column_inner', $col);

    $reg('vc_column_text', function ($atts, $content = '') use ($inner) {
        return '<div class="cw-vc-text">' . $inner($content) . '</div>';
    });

    $space = function ($atts) {
        $h = (int) (((array) $atts)['height'] ?? 30);
        return '<div class="cw-vc-space" aria-hidden="true" style="height:' . max(8, min(64, (int) round($h / 2))) . 'px"></div>';
    };
    $reg('vc_empty_space', $space);
    $reg('ld_spacer', $space);

    $reg('vc_separator', function () {
        return '<hr class="cw-vc-sep">';
    });

    $reg('vc_btn', function ($atts) {
        $atts = (array) $atts;
        return cw_vc_button($atts['title'] ?? '', $atts['link'] ?? '');
    });
    $reg('ld_button', function ($atts) {
        $atts = (array) $atts;
        return cw_vc_button($atts['title'] ?? '', $atts['link'] ?? '');
    });

    // Accordéons -> <details>
    $reg('vc_accordion', function ($atts, $content = '') use ($inner) {
        return '<div class="cw-accordion">' . $inner($content) . '</div>';
    });
    $reg('vc_accordion_tab', function ($atts, $content = '') use ($inner) {
        $atts = (array) $atts;
        return '<details class="cw-acc"><summary>' . esc_html($atts['title'] ?? '') . '</summary><div>' . $inner($content) . '</div></details>';
    });

    // Titres : le texte est le contenu (l'attribut « title » n'est qu'un texte factice du builder)
    $reg('ld_fancy_heading', function ($atts, $content = '') use ($inner) {
        $atts = (array) $atts;
        $tag = in_array($atts['tag'] ?? 'h2', ['h2', 'h3', 'h4', 'h5', 'h6', 'p'], true) ? $atts['tag'] : 'h2';
        $html = $inner($content);
        if (preg_match('/<(h[1-6]|p|div|ul|ol)\b/i', $html)) {
            return '<div class="cw-vc-heading">' . $html . '</div>';
        }
        return '<' . $tag . ' class="cw-vc-heading">' . $html . '</' . $tag . '>';
    });
    $reg('ld_section_title', function ($atts, $content = '') use ($inner) {
        $atts = (array) $atts;
        $out = '';
        if (!empty($atts['title'])) {
            $out .= '<h2 class="cw-vc-heading">' . esc_html($atts['title']) . '</h2>';
        }
        if (!empty($atts['subtitle'])) {
            $out .= '<p>' . esc_html($atts['subtitle']) . '</p>';
        }
        return $out . $inner($content);
    });

    // Boîtes à icône : titre + texte (+ image d'icône si c'en est une)
    $reg('ld_icon_box', function ($atts, $content = '') use ($inner) {
        $atts = (array) $atts;
        $img = (!empty($atts['i_icon_image']) && ctype_digit((string) $atts['i_icon_image']))
            ? wp_get_attachment_image((int) $atts['i_icon_image'], 'thumbnail', false, ['loading' => 'lazy', 'alt' => '']) : '';
        return '<div class="cw-vc-iconbox">' . $img . '<div>' . (!empty($atts['title']) ? '<strong>' . esc_html($atts['title']) . '</strong>' : '') . $inner($content) . '</div></div>';
    });

    // Images
    $media = function ($atts) {
        $atts = (array) $atts;
        $id = (int) ($atts['image'] ?? 0);
        return $id ? '<figure class="cw-vc-media">' . wp_get_attachment_image($id, 'large', false, ['loading' => 'lazy']) . '</figure>' : '';
    };
    $reg('ld_media_element', $media);
    $reg('ld_images_group_element', $media);
    $wrap = function ($atts, $content = '') use ($inner) {
        return '<div class="cw-vc-gallery">' . $inner($content) . '</div>';
    };
    $reg('ld_media', $wrap);
    $reg('ld_images_group_container', $wrap);
    $reg('ld_carousel_3d', $wrap);
    $reg('ld_carousel', $wrap);

    $reg('ld_testimonial', function ($atts, $content = '') use ($inner) {
        return '<blockquote class="cw-vc-quote">' . $inner($content) . '</blockquote>';
    });

    $reg('ld_price_table', function ($atts, $content = '') use ($inner) {
        $atts = (array) $atts;
        $html = '<div class="cw-vc-price"><h3>' . esc_html($atts['title'] ?? '') . '</h3><strong class="p">' . esc_html($atts['price'] ?? '') . '</strong>' . $inner($content);
        $html .= cw_vc_button($atts['pt_title'] ?? '', $atts['pt_link'] ?? '');
        return $html . '</div>';
    });

    $reg('ld_counter', function ($atts) {
        return '<span class="cw-vc-counter">' . esc_html(((array) $atts)['count'] ?? '') . '</span>';
    });

    $reg('ld_google_map', function ($atts) {
        $a = (string) (((array) $atts)['address'] ?? '');
        return $a ? '<p class="cw-vc-map"><a href="' . esc_url('https://www.google.com/maps?q=' . rawurlencode($a)) . '" target="_blank" rel="noopener">' . esc_html($a) . '</a></p>' : '';
    });

    $reg('ld_social_icons', function ($atts) {
        $ids = json_decode(rawurldecode((string) (((array) $atts)['identities'] ?? '')), true);
        if (!is_array($ids)) {
            return '';
        }
        $out = '<ul class="cw-vc-social">';
        foreach ($ids as $i) {
            if (!empty($i['url'])) {
                $out .= '<li><a href="' . esc_url($i['url']) . '" target="_blank" rel="noopener">' . esc_html(ucfirst(str_replace('fa-', '', $i['network'] ?? 'Lien'))) . '</a></li>';
            }
        }
        return $out . '</ul>';
    });

    $reg('ld_custom_menu', function ($atts) {
        $slug = (string) (((array) $atts)['menu_slug'] ?? '');
        return $slug ? (string) wp_nav_menu(['menu' => $slug, 'container' => false, 'fallback_cb' => false, 'echo' => false, 'depth' => 1]) : '';
    });

    $reg('ld_modal_window', function ($atts, $content = '') use ($inner) {
        return '<div class="cw-vc-modal"' . cw_vc_id((array) $atts) . '>' . $inner($content) . '</div>';
    });

    // Code JS brut du builder : jamais exécuté
    $reg('vc_raw_js', '__return_empty_string');
    $reg('vc_raw_html', '__return_empty_string');
}
add_action('init', 'cw_vc_register_fallbacks', 99);

/**
 * Filet de sécurité : tout shortcode vc_* / ld_* encore présent (non géré) est retiré du rendu
 * pour ne jamais afficher de balise brute. Même chose pour [bookmify_app_alpha] (plugin absent).
 */
add_filter('the_content', function ($content) {
    if (strpos($content, '[') === false) {
        return $content;
    }
    return preg_replace('/\[\/?(?:vc|ld)_[a-z0-9_]+(?:\s[^\]]*)?\]|\[bookmify_app_alpha\]/i', '', $content);
}, 20);
