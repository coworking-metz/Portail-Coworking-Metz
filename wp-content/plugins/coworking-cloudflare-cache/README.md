# Coworking Cloudflare Cache

Plugin WordPress : invalide **finement** le cache Cloudflare du coworking par `Cache-Tag`.

Dérivé du plugin « WP Cloudflare Cache » de SO PRESS, simplifié (plus de WAF, de préchauffage ni de service tiers) et
passé de la **purge** (`purge_cache`) à l'**invalidation** (`invalidate_cache`, soft purge).

## Principe
- Chaque réponse cacheable porte un `Cache-Tag` (et `Custom-Cache-Tag`, copie visible pour contrôle).
- Quand un membre est modifié (profil, rôle, méta photo/polaroïd ACF, pièce jointe), le tag `cowo-user-<ID>` est invalidé :
  la photo, le polaroïd, le JSON, le PDF (`photos.coworking-metz.fr`) et l'API `/cowo/v1/polaroid/<ID>` sont revalidés.
- Les tags sont regroupés et envoyés en un seul appel à la fin de la requête (30 tags max par appel).
- Hors production, rien n'est envoyé (sauf `CLOUDFLARE_FORCE_ENABLE`).

## Tags
| Tag | Quoi |
| --- | --- |
| `cowo-www` (`CLOUDFLARE_SITE_SLUG`) | toutes les pages du site |
| `cowo-user-<ID>` | tout ce qui concerne un membre (photos.* + API polaroïd) |
| `cowo-photos` | toutes les photos (réglages polaroïd, trombi) |
| `<type>_<slug>`, `type_<type>_archive`, `<taxonomie>_<slug>` | contenus et archives |

## Pages HTML (SWR)
`define("CLOUDFLARE_SWR_PAGES", true)` remplace `s-maxage=N` par `max-age=300, stale-while-revalidate=N` (voir `swrCacheControl`). Les Cache Rules respectent l'origine : TTL edge = max-age.

## Prérequis côté origine (pour que l'invalidation serve à quelque chose)
Cloudflare revalide avec `If-None-Match`/`If-Modified-Since` : l'origine doit renvoyer `ETag` (ou `Last-Modified`) et
répondre `304`. Pour servir du stale pendant la revalidation : `Cache-Control: … stale-while-revalidate=N` et **pas de
`s-maxage`** (il désactive SWR quand « Origin Cache Control » est actif). L'app `photos` (`~/photos/lib/cache.inc.php`,
`photoCache()`) fait tout cela.

## Configuration (wp-config.php)
```php
define('CLOUDFLARE_ZONE_ID', '…');
define('CLOUDFLARE_API_KEY_FOR_CACHE', '…'); // token « Cache Purge » sur la zone
```
Réglages > Cache Cloudflare : invalidation manuelle (site, photos, tout) et journal des 40 dernières opérations.

## API PHP
```php
use CoworkingMetz\CloudflareCache\Cache;
Cache::invalidateUser($id);            // tags d'un membre
Cache::invalidate(['cowo-photos']);    // file groupée, envoyée en fin de requête
Cache::invalidateUrls([$url]);         // immédiat, par URL
Cache::invalidateEverything();         // immédiat, toute la zone
add_filter('coworking/cloudflare/tags', fn($tags) => $tags);
```
