<?php
/**
 * Hooks métier repris à l'identique de wp-content/themes/ave-child/functions.php.
 * Non repris (purement visuel) : enqueue de style.css et scripts.js d'ave-child.
 */
if (!defined('ABSPATH')) {
    exit;
}

/* Autoriser les fichiers SVG */
function wpc_mime_types($mimes)
{
    $mimes['svg'] = 'image/svg+xml';
    return $mimes;
}
add_filter('upload_mimes', 'wpc_mime_types');

// Redirection vers la page Mon compte après réinitialisation du mot de passe
function woocommerce_new_pass_redirect($user)
{
    wp_redirect(get_permalink(woocommerce_get_page_id('myaccount')));
    exit;
}
add_action('woocommerce_customer_reset_password', 'woocommerce_new_pass_redirect');

// Sessions de connexion longues.
// NB : les deux filtres historiques sont conservés dans le même ordre ; c'est le dernier
// (6 mois) qui s'applique effectivement, comme avec ave-child.
add_filter('auth_cookie_expiration', 'keep_me_logged_in_for_1_year');
function keep_me_logged_in_for_1_year($expirein)
{
    return YEAR_IN_SECONDS; // 1 an
}

add_filter('auth_cookie_expiration', 'wpdev_login_session');
function wpdev_login_session($expire)
{
    // 6 mois en secondes
    return 15552000;
}

//******************** WOOCOMMERCE ********************

function golden_oak_web_design_woocommerce_checkout_terms_and_conditions()
{
    remove_action('woocommerce_checkout_terms_and_conditions', 'wc_terms_and_conditions_page_content', 30);
}
add_action('wp', 'golden_oak_web_design_woocommerce_checkout_terms_and_conditions');

/*
 * WooCommerce : meta produit « Membership » -> webhook
 */
function add_order_item_meta($item_id, $values)
{
    $key = 'purchase_membership';
    $value = get_post_meta($values['product_id'], 'purchase_membership', true);
    woocommerce_add_order_item_meta($item_id, $key, $value);
}
add_action('woocommerce_add_order_item_meta', 'add_order_item_meta', 10, 2);

/*
 * WooCommerce : email du coworker sur la commande -> webhook
 */
add_action('woocommerce_checkout_update_order_meta', 'coworker_email_checkout_field_update_order_meta');

function coworker_email_checkout_field_update_order_meta($order_id)
{
    $current_user = wp_get_current_user();
    $coworker_email = $current_user->user_login;
    update_post_meta($order_id, 'coworker_email', $coworker_email);
}

function coworker_email_wc_api_order_response($order_data, $order)
{
    $coworker_email_meta = get_post_meta($order->id, 'coworker_email', true);
    $order_data['coworker_email'] = $coworker_email_meta;
    return $order_data;
}
add_filter('woocommerce_api_order_response', 'coworker_email_wc_api_order_response', 10, 3);

/*
 * WooCommerce : webhooks non asynchrones
 */
function custom_woocommerce_disable_async_webhook()
{
    return false;
}
add_filter('woocommerce_webhook_deliver_async', 'custom_woocommerce_disable_async_webhook');

/*
 * WooCommerce : pas de bouton « Commander à nouveau »
 */
remove_action('woocommerce_order_details_after_order_table', 'woocommerce_order_again_button');

// Menu Mon compte : retirer « Téléchargements » et « Moyens de paiement »
function filter_woocommerce_account_menu_items($items)
{
    foreach ($items as $index => $data) {
        if ($index == 'downloads' || $index == 'payment-methods') {
            unset($items[$index]);
        }
    }
    return $items;
}
add_filter('woocommerce_account_menu_items', 'filter_woocommerce_account_menu_items', 10, 1);

//******************** FIN WOOCOMMERCE ********************

// Pas d'éditeur de blocs
add_filter('use_block_editor_for_post', '__return_false');

// Préfixe de l'API REST : « wp-json » devient « api-json-wp »
add_filter('rest_url_prefix', function () {
    return 'api-json-wp';
});

// Retrait de certains endpoints publics de l'API (sécurité)
add_filter('rest_endpoints', 'disable_custom_rest_endpoints');
function disable_custom_rest_endpoints($endpoints)
{
    $routes = array('/wp/v2/types', '/wp/v2/media', '/wp/v2/pages', '/wp/v2/media/(?P<id>[\d]+)');

    foreach ($routes as $route) {
        if (empty($endpoints[$route])) {
            continue;
        }

        foreach ($endpoints[$route] as $i => $handlers) {
            if (
                is_array($handlers) && isset($handlers['methods']) &&
                'GET' === $handlers['methods']
            ) {
                unset($endpoints[$route][$i]);
            }
        }
    }
    return $endpoints;
}

/*
 * Balise Google Ads (gtag AW-10896549940), auparavant écrite en dur dans le header.php d'ave-child
 * (après wp_head). Conservée telle quelle ; le consentement est géré par le module CMP existant.
 */
add_action('wp_head', function () {
    ?>
<!-- Google tag (gtag.js) -->
<script async src="https://www.googletagmanager.com/gtag/js?id=AW-10896549940">
</script>
<script>
  window.dataLayer = window.dataLayer || [];
  function gtag(){dataLayer.push(arguments);}
  gtag('js', new Date());

  gtag('config', 'AW-10896549940');
</script>
<?php
}, 99);

/*
 * ACF : les groupes de champs en JSON vivaient dans ave-child/acf-json (dossier par défaut d'ACF = thème actif).
 * Ils sont désormais versionnés avec la logique métier, indépendamment du thème.
 */
add_filter('acf/settings/save_json', function () {
    return COWORKING_METIER_DIR . '/acf-json';
});
add_filter('acf/settings/load_json', function ($paths) {
    return [COWORKING_METIER_DIR . '/acf-json'];
});
