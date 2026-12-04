<?php

namespace CoworkingMetz\CloudflareCache;

/**
 * Invalidation du cache Cloudflare par Cache-Tag.
 *
 * On utilise l'endpoint `invalidate_cache` (soft purge) et JAMAIS `purge_cache` : le contenu est
 * marqué périmé, Cloudflare le revalide auprès de l'origine (If-None-Match → 304) et peut continuer
 * à le servir pendant la revalidation grâce à `stale-while-revalidate`.
 */
class Cache
{
    const ENDPOINT = 'https://api.cloudflare.com/client/v4/zones/%s/invalidate_cache';
    const MAX_TAGS_PER_CALL = 30;
    const TAG_SITE_PHOTOS = 'cowo-photos';
    const TAG_PRODUCTS = 'woo-products';

    /** @var string[] tags en attente, envoyés en une fois à la fin de la requête */
    private static array $queue = [];
    private static bool $hooked = false;

    /* ---------- Tags ---------- */

    public static function tagUser($user_id): string
    {
        return 'cowo-user-' . (int) $user_id;
    }

    public static function tagsPost($post): array
    {
        return ['type_' . $post->post_type . '_archive', $post->post_type . '_' . $post->post_name];
    }

    public static function tagsTerm($term): array
    {
        return [$term->taxonomy . '_' . $term->slug];
    }

    /* ---------- Invalidation ---------- */

    public static function enabled(): bool
    {
        return wp_get_environment_type() === 'production' || (defined('CLOUDFLARE_FORCE_ENABLE') && CLOUDFLARE_FORCE_ENABLE);
    }

    /** Met des tags en file ; l'envoi a lieu une seule fois, à la fin de la requête. */
    public static function invalidate($tags): void
    {
        $tags = array_filter(array_map('strval', (array) $tags));
        if (!$tags) return;
        self::$queue = array_values(array_unique(array_merge(self::$queue, $tags)));
        if (!self::$hooked) {
            self::$hooked = true;
            add_action('shutdown', [self::class, 'flush'], 100);
        }
    }

    public static function invalidateSite(): void
    {
        self::invalidate([CLOUDFLARE_SITE_SLUG]);
    }

    /** Invalide des URLs exactes (à n'utiliser que faute de tag). Envoi immédiat. */
    public static function invalidateUrls($urls): bool
    {
        $urls = array_values(array_unique(array_filter((array) $urls)));
        $ok = true;
        foreach (array_chunk($urls, self::MAX_TAGS_PER_CALL) as $chunk) {
            $ok = self::send(['files' => $chunk]) && $ok;
        }
        return $ok;
    }

    /** Invalide toute la zone (le cache reste servi en stale pendant la revalidation). Envoi immédiat. */
    public static function invalidateEverything(): bool
    {
        return self::send(['purge_everything' => true]);
    }

    public static function invalidateUser($user_id): void
    {
        if ($user_id) self::invalidate(self::tagUser($user_id));
    }

    /** Envoie immédiatement la file. */
    public static function flush(): void
    {
        $tags = self::$queue;
        self::$queue = [];
        if (!$tags) return;
        foreach (array_chunk($tags, self::MAX_TAGS_PER_CALL) as $chunk) {
            self::send(['tags' => $chunk]);
        }
    }

    private static function send(array $body): bool
    {
        if (!self::enabled()) {
            self::log($body, true, 'ignoré (hors production)');
            return false;
        }
        $response = wp_remote_post(sprintf(self::ENDPOINT, CLOUDFLARE_ZONE_ID), [
            'timeout' => 8,
            'headers' => [
                'Authorization' => 'Bearer ' . CLOUDFLARE_API_KEY_FOR_CACHE,
                'Content-Type'  => 'application/json',
            ],
            'body' => wp_json_encode($body),
        ]);
        if (is_wp_error($response)) {
            self::log($body, false, $response->get_error_message());
            return false;
        }
        $data = json_decode(wp_remote_retrieve_body($response), true);
        $ok = !empty($data['success']);
        $msg = $ok ? 'ok' : ($data['errors'][0]['message'] ?? ('HTTP ' . wp_remote_retrieve_response_code($response)));
        self::log($body, $ok, $msg);
        return $ok;
    }

    private static function log(array $body, bool $ok, string $message): void
    {
        $log = get_option('coworking_cf_log', []);
        array_unshift($log, ['t' => time(), 'body' => $body, 'ok' => $ok, 'msg' => $message]);
        update_option('coworking_cf_log', array_slice($log, 0, 40), false);
        if (!$ok) error_log('[coworking-cloudflare-cache] ' . $message . ' ' . wp_json_encode($body));
    }

    /* ---------- En-têtes ---------- */

    /** Tags de la requête courante (pages du site). */
    public static function queryTags(): array
    {
        $tags = [CLOUDFLARE_SITE_SLUG];
        if (is_singular()) {
            $post = get_queried_object();
            if ($post) $tags = array_merge($tags, self::tagsPost($post));
        }
        if (is_tax() || is_category() || is_tag()) {
            $term = get_queried_object();
            if ($term) $tags = array_merge($tags, self::tagsTerm($term));
        }
        if (is_author()) {
            $author = get_queried_object();
            if ($author) $tags[] = 'author_' . $author->user_nicename;
        }
        if (is_front_page()) $tags[] = 'type_frontpage';
        if (self::isProductPage()) $tags[] = self::TAG_PRODUCTS;
        return array_values(array_unique(apply_filters('coworking/cloudflare/tags', $tags)));
    }

    /** Boutique, catégories/étiquettes produit, fiches produit (hors panier, commande, compte). */
    public static function isProductPage(): bool
    {
        if (!function_exists('is_shop')) return false;
        return is_shop() || is_product_taxonomy() || is_product();
    }

    /** Ajoute Cache-Tag (lu puis retiré par Cloudflare) et, pour contrôle, Custom-Cache-Tag. */
    public static function tagHeaders(array $tags): array
    {
        if (!$tags) return [];
        $value = implode(',', $tags);
        $headers = ['Cache-Tag' => $value];
        if (!defined('CLOUDFLARE_DEBUG_HEADERS') || CLOUDFLARE_DEBUG_HEADERS) {
            $headers['Custom-Cache-Tag'] = $value;
        }
        return $headers;
    }

    /**
     * Avec des Cache Rules qui respectent l'origine, le TTL edge est `max-age` et `s-maxage` désactive le SWR.
     * `public, max-age=60, s-maxage=86400` → `public, max-age=300, stale-while-revalidate=86400, stale-if-error=86400`
     * (max-age = CLOUDFLARE_PAGES_MAX_AGE, défaut 300 s : durée de fraîcheur côté Cloudflare ET navigateur ;
     *  stale-while-revalidate = l'ancien s-maxage). Retourne null si l'en-tête n'est pas concerné.
     */
    public static function swrCacheControl(string $value): ?string
    {
        if (!preg_match('/\bpublic\b/i', $value) || preg_match('/stale-while-revalidate|no-store|no-cache|private/i', $value)) return null;
        if (!preg_match('/s-maxage=(\d+)/i', $value, $m) || (int) $m[1] <= 0) return null;
        $swr = (int) $m[1];
        $max_age = defined('CLOUDFLARE_PAGES_MAX_AGE') ? (int) CLOUDFLARE_PAGES_MAX_AGE : 300;
        $max_age = max(1, min($max_age, $swr));
        return "public, max-age={$max_age}, stale-while-revalidate={$swr}, stale-if-error={$swr}";
    }
}
