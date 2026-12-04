<?php

use CoworkingMetz\CloudflareCache\Cache;

/**
 * Pages publiques : tags uniquement. Cache-Control n'est pas modifié ici (géré par le thème / mu-plugin).
 * Aucun tag pour les utilisateurs connectés, l'admin et le tunnel boutique (contenus non partagés).
 */
add_filter('wp_headers', function ($headers) {
    if (is_admin() || is_user_logged_in()) return $headers;
    if (function_exists('is_cart') && (is_cart() || is_checkout() || is_account_page())) return $headers;
    return array_merge($headers, Cache::tagHeaders(Cache::queryTags()));
}, 99);

/**
 * API REST : tags de l'utilisateur concerné pour /cowo/v1/polaroid/<id>, tag du site pour le reste.
 */
add_filter('rest_post_dispatch', function ($response, $server, $request) {
    if (is_admin() || is_user_logged_in()) return $response;
    if ($request->get_method() !== 'GET') return $response;

    $tags = [CLOUDFLARE_SITE_SLUG];
    $route = $request->get_route();
    if (preg_match('#^/cowo/v1/polaroid/(\d+)$#', $route, $m)) {
        $tags[] = Cache::tagUser($m[1]);
        $tags[] = Cache::TAG_SITE_PHOTOS;
    } elseif ($route === '/cowo/v1/polaroids' || $route === '/cowo/v1/trombi') {
        $tags[] = Cache::TAG_SITE_PHOTOS;
    }
    $tags = apply_filters('coworking/cloudflare/rest-tags', $tags, $request);
    foreach (Cache::tagHeaders($tags) as $k => $v) {
        $response->header($k, $v);
    }
    return $response;
}, 10, 3);

/**
 * SWR des pages HTML : remplace s-maxage par max-age + stale-while-revalidate dans le Cache-Control envoyé
 * par le thème / mu-plugin (les Cache Rules respectent l'origine : le TTL edge est donc max-age).
 *     define('CLOUDFLARE_SWR_PAGES', true);
 *     define('CLOUDFLARE_PAGES_MAX_AGE', 300); // optionnel
 */
add_action('send_headers', function () {
    if (!defined('CLOUDFLARE_SWR_PAGES') || !CLOUDFLARE_SWR_PAGES) return;
    if (is_admin() || is_user_logged_in() || headers_sent()) return;
    foreach (array_reverse(headers_list()) as $line) {
        if (stripos($line, 'Cache-Control:') !== 0) continue;
        $new = Cache::swrCacheControl(trim(substr($line, 14)));
        if ($new !== null) {
            header_remove('Cache-Control');
            header('Cache-Control: ' . $new);
        }
        break;
    }
}, 99);

/**
 * Boutique (liste, catégories, fiches produit) : le mu-plugin n'envoie aucun Cache-Control ici, Cloudflare appliquait
 * son TTL par défaut (~2 h) sans tag. On envoie max-age + SWR pour les visiteurs anonymes SANS panier ;
 * toute modification de produit, de prix ou de stock invalide le tag woo-products (voir hooks-content.php).
 * Avec un cookie de panier : private, no-store (la réponse n'est ni servie ni stockée par Cloudflare).
 */
add_action('send_headers', function () {
    if (!defined('CLOUDFLARE_SWR_PAGES') || !CLOUDFLARE_SWR_PAGES) return;
    if (is_admin() || is_user_logged_in() || !Cache::isProductPage() || is_404()) return;
    if (!empty($_COOKIE['woocommerce_items_in_cart']) || !empty($_COOKIE['woocommerce_cart_hash'])) {
        header_remove('Cache-Control');
        header('Cache-Control: private, no-store, max-age=0');
        return;
    }
    $max_age = defined('CLOUDFLARE_PAGES_MAX_AGE') ? (int) CLOUDFLARE_PAGES_MAX_AGE : 300;
    header_remove('Cache-Control');
    header("Cache-Control: public, max-age={$max_age}, stale-while-revalidate=86400, stale-if-error=86400");
}, 99);

/**
 * Visiteur avec un panier WooCommerce : le thème affiche le compteur dans le HTML (header-cart.php) et Cloudflare ne
 * tient pas compte des cookies dans sa clé de cache. Sa page ne doit donc jamais être stockée (sinon son compteur
 * serait servi à tout le monde). Doublé côté Cloudflare par une règle de bypass sur le cookie woocommerce_items_in_cart.
 */
add_action('send_headers', function () {
    if (is_admin()) return;
    if (empty($_COOKIE['woocommerce_items_in_cart']) && empty($_COOKIE['woocommerce_cart_hash'])) return;
    header_remove('Cache-Control');
    header('Cache-Control: private, no-store, max-age=0');
}, 100);
