<?php

namespace CoworkingMetz;

class CloudFlare
{
    private static $zone_id = '39b23ee772403400e6b2e1805be4ef55';
    private static $api_key_cache = CLOUDFLARE_API_KEY_FOR_CACHE;


    public static function defaultUrls()
    {
        $urls = [
            home_url('/'),
        ];

        return $urls;
    }

    public static function noCacheHeaders()
	{
		header_remove('Pragma');
		header_remove('Expires');
		header_remove('Cache-Control');
		header('Cache-Control: no-store, max-age=30, s-maxage=0');
		header('Expires: 0');
	}

    public static function cacheHeaders($max_age = null)
    {
        // if (isset($_GET['nocache'])) return;
        if (is_null($max_age)) {
            // $max_age = 3600;
            $max_age = 3600 * 24;
        }

        header_remove('Pragma');
        header_remove('Expires');
        header_remove('Cache-Control');
        // Add cache-headers so that Cloudflare can cache the response.
        header('Cache-Control: public, max-age=60, s-maxage=' . $max_age . '');
    }
    /**
     * Purger les urls passées en paramètres dans CF
     * @param mixed $urls
     * @return bool
     */
    public static function purgeUrls($urls, $prechauffer = false)
    {
        foreach (splitArrayByLength($urls, 10) as $tmp_urls) {
            CloudFlare::doPurgeUrls($tmp_urls);
        }

        if ($prechauffer) {
            wp_schedule_single_event(time(), 'cloudflare_prechauffer_cache', [array_reverse($urls)]);
        }
    }

    /** Invalidation (soft purge) par URL, via le plugin coworking-cloudflare-cache. */
    public static function doPurgeUrls($urls)
    {
        if (!class_exists('\\CoworkingMetz\\CloudflareCache\\Cache')) return false;
        return \CoworkingMetz\CloudflareCache\Cache::invalidateUrls(tableau($urls));
    }

    /** Invalidation (et non purge) de toute la zone, via le plugin coworking-cloudflare-cache. */
    public static function purgeDomainCache()
    {
        if (!class_exists('\\CoworkingMetz\\CloudflareCache\\Cache')) return false;
        return \CoworkingMetz\CloudflareCache\Cache::invalidateEverything();
    }
}


// $user    = new Cloudflare\API\Endpoints\User($adapter);
// 