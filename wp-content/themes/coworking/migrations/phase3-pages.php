<?php
/**
 * Phase 3 (partie A) : conversion de la page « La boutique » (slug la-boutique) vers le kit [cw_*].
 *
 * REJOUABLE et IDEMPOTENT. Lit la page par son SLUG, réécrit post_content, sauvegarde l'original dans
 * themes/coworking/migrations/backup/<ID>-<slug>.orig.txt (octet pour octet, seulement s'il n'existe pas).
 * La page « boutique » (page de la boutique WooCommerce, vide) n'est pas modifiée : son rendu est géré par le thème
 * (woocommerce/archive-product.php).
 *
 * Usage (depuis la racine WordPress) :
 *   wp --path=$HOME/dev eval-file wp-content/themes/coworking/migrations/phase3-pages.php dry-run   # n'écrit rien
 *   wp --path=$HOME/dev eval-file wp-content/themes/coworking/migrations/phase3-pages.php apply     # convertit (défaut)
 *   wp --path=$HOME/dev eval-file wp-content/themes/coworking/migrations/phase3-pages.php restore   # remet les originaux
 *
 * Sécurités : page déjà convertie (marqueur <!-- cw-phase3 -->) ignorée ; conversion REFUSÉE (rien n'est écrit) si
 *   - un mot du texte est perdu ou ajouté (le texte visible doit être identique : titres de sections, tels quels) ;
 *   - un [product_category ...] ou le shortcode [phpcode slug=...] du mu-plugin n'est pas repris à l'identique
 *     (mêmes attributs : catégories, nombre, tri) ;
 *   - un shortcode [vc_ / [ld_ reste dans le nouveau contenu.
 * Écriture directe en base (pas de kses), date de modification conservée.
 */
if (!defined('ABSPATH')) {
    exit;
}

const P3_MARK = '<!-- cw-phase3 -->';

$mode = $args[0] ?? 'apply';
$dir = __DIR__ . '/backup';

/** Mots visibles : texte, plus attribut title des [cw_section] ; shortcodes de produits / mu-plugin retirés. */
function p3_words($s)
{
    $s = preg_replace_callback('#\[cw_section([^\]]*)\]#u', function ($m) {
        return preg_match('/\btitle="([^"]*)"/u', $m[1], $mm) ? ' ' . $mm[1] . ' ' : ' ';
    }, $s);
    $s = preg_replace('#\[/?(?:vc_|ld_|cw_|phpcode|product_category)[a-z_]*[^\]]*\]#u', ' ', $s);
    $s = preg_replace('#<!--.*?-->#s', ' ', $s);
    $s = html_entity_decode(strip_tags($s), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $s = str_replace(["\u{00A0}", '’'], [' ', "'"], $s);
    $w = preg_split('/\s+/u', trim($s), -1, PREG_SPLIT_NO_EMPTY);
    sort($w);
    return $w;
}

/** Shortcodes à conserver tels quels (multiensemble trié). */
function p3_kept($s)
{
    preg_match_all('#\[(?:product_category|phpcode)\b[^\]]*\]#u', $s, $m);
    $k = array_map(function ($x) {
        return preg_replace('/\s+/', ' ', $x);
    }, $m[0]);
    sort($k);
    return $k;
}

$converters = [];
$converters['la-boutique'] = function ($s) {
    $blocks = [
        // [titre, ton, shortcode d'origine]
        ['Tickets / Abos', 'plain', 'abonnements-tickets'],
        ['Tickets / Abos à tarifs réduits', 'cream', 'tarifs-reduits'],
        ['Tickets résident-e-s Bliiida', 'plain', 'residents-blida'],
        ['Divers', 'cream', 'effort-collectif'],
        ['Adhésion', 'plain', 'autres'],
    ];
    // Reprend le [product_category ...] d'origine de chaque section (mêmes attributs)
    $out = '[phpcode slug=api_user_balance_app]' . "\n";
    foreach ($blocks as [$title, $tone, $cat]) {
        if (!preg_match('#\[product_category\b[^\]]*category="' . preg_quote($cat, '#') . '"[^\]]*\]#u', $s, $m)) {
            throw new Exception("[product_category] de la catégorie $cat introuvable dans le contenu d'origine");
        }
        $out .= "\n" . '[cw_section tone="' . $tone . '" title="' . $title . '"]' . "\n" . $m[0] . "\n" . '[/cw_section]' . "\n";
    }
    return $out . "\n" . P3_MARK . "\n";
};

global $wpdb;
if (!is_dir($dir)) {
    mkdir($dir, 0775, true);
}
$summary = [];
foreach ($converters as $slug => $fn) {
    $page = get_page_by_path($slug, OBJECT, 'page');
    if (!$page) {
        $summary[] = "$slug : page introuvable (ignorée)";
        continue;
    }
    $id = (int) $page->ID;
    $file = "$dir/$id-$slug.orig.txt";
    $cur = (string) $wpdb->get_var($wpdb->prepare("SELECT post_content FROM {$wpdb->posts} WHERE ID = %d", $id));

    if ($mode === 'restore') {
        if (!file_exists($file)) {
            $summary[] = "$slug ($id) : pas de sauvegarde, rien à restaurer";
            continue;
        }
        $orig = file_get_contents($file);
        if ($orig === $cur) {
            $summary[] = "$slug ($id) : déjà à l'original";
            continue;
        }
        $wpdb->update($wpdb->posts, ['post_content' => $orig], ['ID' => $id]);
        clean_post_cache($id);
        $summary[] = "$slug ($id) : RESTAURÉ depuis " . basename($file);
        continue;
    }

    if (strpos($cur, P3_MARK) !== false) {
        $summary[] = "$slug ($id) : déjà converti (aucun changement)";
        continue;
    }
    try {
        $new = $fn($cur);
        $before = p3_words($cur);
        $after = p3_words($new);
        if ($before !== $after) {
            throw new Exception('texte différent : perdus [' . implode(' ', array_diff($before, $after)) . '] ajoutés [' . implode(' ', array_diff($after, $before)) . ']');
        }
        if (p3_kept($cur) !== p3_kept($new)) {
            throw new Exception('shortcodes [product_category] / [phpcode] non repris à l\'identique');
        }
        if (preg_match('/\[(vc_|ld_)/', $new)) {
            throw new Exception('shortcode hérité dans le nouveau contenu');
        }
    } catch (Exception $e) {
        $summary[] = "$slug ($id) : REFUSÉ, " . $e->getMessage();
        continue;
    }
    $detail = count($before) . ' mots avant / ' . count($after) . ' après, ' . count(p3_kept($new)) . ' shortcodes conservés';
    if ($mode === 'dry-run') {
        $summary[] = "$slug ($id) : OK à convertir (" . $detail . '; ' . strlen($cur) . ' => ' . strlen($new) . ' octets)';
        continue;
    }
    if (!file_exists($file)) {
        file_put_contents($file, $cur);
    }
    $wpdb->update($wpdb->posts, ['post_content' => $new], ['ID' => $id]); // date de modification conservée, pas de kses
    clean_post_cache($id);
    $summary[] = "$slug ($id) : CONVERTI (" . $detail . '; ' . strlen($cur) . ' => ' . strlen($new) . ' octets)';
}
echo implode("\n", $summary) . "\n";
