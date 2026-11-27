<?php
/**
 * Phase 2A : conversion des pages TEXTE vers le kit de composants [cw_*] du thème « coworking ».
 *
 * REJOUABLE et IDEMPOTENT. Lit chaque page par son SLUG, réécrit post_content, sauvegarde l'original
 * dans themes/coworking/migrations/backup/<ID>-<slug>.orig.txt (octet pour octet, seulement s'il n'existe pas).
 *
 * Usage (depuis la racine WordPress) :
 *   wp --path=$HOME/dev eval-file wp-content/themes/coworking/migrations/phase2a-pages.php dry-run   # n'écrit rien
 *   wp --path=$HOME/dev eval-file wp-content/themes/coworking/migrations/phase2a-pages.php apply     # convertit (défaut)
 *   wp --path=$HOME/dev eval-file wp-content/themes/coworking/migrations/phase2a-pages.php restore   # remet les originaux
 *   Ajouter un 2e argument pour limiter à des slugs : ... apply faq,donnees
 *
 * Sécurités : une page déjà convertie (marqueur <!-- cw-phase2a -->) est ignorée ; une conversion dont le
 * texte diffère de l'original (mots, liens, images) est REFUSÉE et rien n'est écrit ; les kses de WordPress sont
 * contournés (écriture directe en base, date de modification conservée). Aucun hôte n'est codé en dur : les URL
 * d'images et de liens sont conservées telles quelles.
 */
if (!defined('ABSPATH')) {
    exit;
}

const P2A_MARK = '<!-- cw-phase2a -->';

$mode = $args[0] ?? 'apply';
$only = isset($args[1]) && $args[1] !== '' ? explode(',', $args[1]) : null;
$dir = __DIR__ . '/backup';

/* ---------------------------------------------------------------------------
 * Utilitaires
 * ------------------------------------------------------------------------- */

/** Retire l'enveloppe du builder (vc_row / vc_column / vc_column_text / ld_spacer). */
function p2a_strip_builder($s)
{
    return trim(preg_replace('#\[/?(?:vc_row|vc_column|vc_column_text|ld_spacer)\b[^\]]*\]#u', '', $s));
}

/** Nettoie le HTML hérité (styles inline, spans, <b>, classes Liquid, lignes vides). */
function p2a_clean($s)
{
    $s = str_replace("\r\n", "\n", $s);
    $s = preg_replace('#<span style="text-decoration: underline;">(.*?)</span>#su', '<u>$1</u>', $s);
    $s = preg_replace('#<span style="font-weight: 400;">(.*?)</span>#su', '$1', $s);
    $s = preg_replace('#<span class="titre-[^"]*">(.*?)</span>#su', '$1', $s);
    $s = preg_replace('#<(/?)b>#i', '<$1strong>', $s);
    $s = preg_replace('#\s+class="titre-\d+"#', '', $s);
    $s = preg_replace('#</?div class="cl-preview-section">#', '', $s);
    // <strong>a<strong>b</strong></strong> => <strong>ab</strong>
    for ($i = 0; $i < 4; $i++) {
        $s = preg_replace('#<strong>((?:(?!</strong>).)*?)<strong>(.*?)</strong>(.*?)</strong>#su', '<strong>$1$2$3</strong>', $s);
        $s = preg_replace('#<strong>\s*<strong>(.*?)</strong>\s*</strong>#su', '<strong>$1</strong>', $s);
    }
    $s = preg_replace('#<(\w+)([^>]*)>\s*</\1>#', '', $s); // éléments vides (div, span…)
    $s = preg_replace('#\n\s*&nbsp;\s*(?=\n|$)#', "\n", $s);
    $s = preg_replace('#^\s*&nbsp;\s*$#m', '', $s);
    $s = preg_replace('/[ \t]+\n/', "\n", $s);
    $s = preg_replace('/\n[ \t]+/', "\n", $s);
    $s = preg_replace('/\n{3,}/', "\n\n", $s);
    return trim($s);
}

/** <img> propre : src, dimensions et identifiant média conservés ; classes Liquid / styles retirés. */
function p2a_img($tag, $alt = null)
{
    preg_match('/\ssrc="([^"]+)"/', $tag, $src);
    preg_match('/\swidth="(\d+)"/', $tag, $w);
    preg_match('/\sheight="(\d+)"/', $tag, $h);
    preg_match('/wp-image-(\d+)/', $tag, $id);
    preg_match('/\salt="([^"]*)"/', $tag, $a);
    $alt = $alt !== null ? $alt : ($a[1] ?? '');
    return '<img src="' . $src[1] . '" alt="' . $alt . '"' . (isset($w[1]) ? ' width="' . $w[1] . '"' : '') . (isset($h[1]) ? ' height="' . $h[1] . '"' : '')
        . (isset($id[1]) ? ' class="wp-image-' . $id[1] . '"' : '') . ' />';
}

function p2a_clean_imgs($s)
{
    return preg_replace_callback('#<img\b[^>]*>#i', function ($m) {
        return p2a_img($m[0]);
    }, $s);
}

/** Liste de mots d'un contenu (hors balisage et hors enveloppes builder/kit) pour le contrôle de fidélité. */
function p2a_words($s)
{
    $s = preg_replace_callback('#\[cw_[a-z_]+([^\]]*)\]#u', function ($m) {
        return preg_match_all('/\b(?:q|title|label)="([^"]*)"/u', $m[1], $mm) ? ' ' . implode(' ', $mm[1]) . ' ' : ' ';
    }, $s);
    $s = preg_replace('#\[/cw_[a-z_]+\]#', ' ', $s);
    $s = preg_replace('#\[/?(?:vc_|ld_)[a-z_]*[^\]]*\]#u', ' ', $s);
    $s = preg_replace('#<!--.*?-->#s', ' ', $s);
    $s = preg_replace('#<img[^>]*>#i', ' ', $s);
    $s = preg_replace('#<[^>]+>#', ' ', $s);
    $s = html_entity_decode($s, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $s = str_replace("\u{00A0}", ' ', $s);
    return preg_split('/\s+/u', trim($s), -1, PREG_SPLIT_NO_EMPTY);
}

function p2a_urls($s)
{
    preg_match_all('#(?:href|src)="([^"]+)"#', $s, $m);
    preg_match_all('#\burl="([^"]+)"#', $s, $m2);
    preg_match_all('#\bsrc="([^"]+)"#', $s, $m3); // [cw_figure src=] : déjà dans $m
    $u = array_merge($m[1], $m2[1]);
    $u = array_map(function ($x) {
        return html_entity_decode($x);
    }, $u);
    $u = array_values(array_unique($u));
    sort($u);
    return $u;
}

/** Une étape [cw_step] par <li> « feuille » (sans <li> imbriqué). */
function p2a_leaf_items($html)
{
    preg_match_all('#<li\b[^>]*>((?:(?!<li\b|</li>).)*)</li>#su', $html, $m);
    return array_map('trim', $m[1]);
}

function p2a_steps(array $items)
{
    $out = "[cw_steps]\n";
    foreach ($items as $it) {
        $out .= '[cw_step]' . trim(preg_replace('/\s*\n\s*/', ' ', $it)) . "[/cw_step]\n";
    }
    return $out . '[/cw_steps]';
}

/** Les textes d'attribut ne doivent pas contenir de guillemet droit. */
function p2a_attr($t)
{
    $t = trim(preg_replace('/\s+/', ' ', html_entity_decode(wp_strip_all_tags($t), ENT_QUOTES, 'UTF-8')));
    if (strpos($t, '"') !== false) {
        throw new Exception('guillemet droit dans un attribut : ' . $t);
    }
    return $t;
}

/* ---------------------------------------------------------------------------
 * Convertisseurs par slug : reçoivent le contenu ORIGINAL, retournent le nouveau contenu.
 * ------------------------------------------------------------------------- */
$converters = [];
$reorder = [];            // slugs dont l'ordre des blocs change volontairement (comparaison par multiensemble)
$allowed_drop = [];       // mots volontairement retirés (doublon du titre de la page)

/* --- reglement-interieur, faq, mentions-legales : PAS convertis ici ---
 * Ces 3 pages ont l'option ACF « importer_depuis_github » : leur contenu affiché vient de fichiers Markdown du dépôt
 * coworking-metz/Documents (mu-plugins/plugins/acf.php, filtre the_content priorité 1), pas de post_content (obsolète).
 * Elles sont mises en forme au rendu par le thème (inc/markdown-pages.php), sans toucher à la base ni à GitHub.
 */

/* --- Politique de données --- */
$converters['donnees'] = function ($s) {
    $s = p2a_clean($s);
    $s = preg_replace('#^<strong>(Dernière mise à jour[^<]*)</strong>#u', '<p class="cw-meta">$1</p>', $s, 1, $n);
    if (!$n) {
        throw new Exception('ligne « Dernière mise à jour » introuvable');
    }
    $s = preg_replace('#<h4>(\d+\.)\s*<strong>(.*?)</strong></h4>#u', '<h2>$1 $2</h2>', $s);
    $s = preg_replace('#(</p>)\s*#', "$1\n\n", $s, 1);
    return P2A_MARK . "\n[cw_toc]\n\n" . $s . "\n";
};

/* --- Désactiver les adresses MAC aléatoires --- */
$converters['comment-desactiver-les-adresses-mac-aleatoires'] = function ($s) {
    $s = p2a_clean_imgs(p2a_clean($s));
    $parts = preg_split('#(<h2>.*?</h2>)#su', $s, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY);
    $out = P2A_MARK . "\n[cw_toc]\n\n";
    $sections = 0;
    for ($i = 0; $i < count($parts); $i++) {
        if (!preg_match('#^<h2>#', $parts[$i])) {
            if (trim(strip_tags($parts[$i])) !== '' && $i === 0) {
                throw new Exception('texte hors section');
            }
            continue;
        }
        $title = strip_tags($parts[$i]);
        $items = p2a_leaf_items($parts[$i + 1] ?? '');
        if (!$items) {
            throw new Exception('section sans étapes : ' . $title);
        }
        $out .= '<h2>' . $title . "</h2>\n" . p2a_steps(array_map(function ($x) {
            return trim(preg_replace('#<div>\s*</div>#', '', $x));
        }, $items)) . "\n\n";
        $sections++;
    }
    if ($sections < 4) {
        throw new Exception('sections inattendues');
    }
    return $out;
};

/* --- Imprimante --- */
$converters['imprimante'] = function ($s) {
    $s = p2a_clean($s);
    // accroche
    if (!preg_match('#^<p style="text-align: center;">(.*?)</p>\s*(.*)$#su', $s, $m)) {
        throw new Exception('accroche introuvable');
    }
    $intro = trim($m[1]);
    $rest = $m[2];
    // photo de l'imprimante : <img class="… alignright" …> => [cw_figure]
    $rest = preg_replace_callback('#<img\b[^>]*alignright[^>]*>#i', function ($mm) {
        preg_match('/\ssrc="([^"]+)"/', $mm[0], $src);
        preg_match('/\swidth="(\d+)"/', $mm[0], $w);
        return '[cw_figure src="' . $src[1] . '" align="right" width="' . ($w[1] ?? 300) . '" alt="Imprimante Brother"]';
    }, $rest, 1, $n);
    if (!$n) {
        throw new Exception('photo imprimante introuvable');
    }
    // titres avec ancres : on conserve les id
    // bloc nom / IP
    $rest = preg_replace_callback('#<div>\s*(Nom de l’imprimante.*?)</div>#su', function ($mm) {
        $l = preg_split('/\s*\n\s*/', trim($mm[1]));
        return '[cw_callout type="info"]' . implode('<br />', $l) . '[/cw_callout]';
    }, $rest, 1, $n);
    if (!$n) {
        throw new Exception('bloc nom/IP introuvable');
    }
    $rest = preg_replace('#<div>(Assurez‑vous.*?)</div>#su', '[cw_callout type="warning"]$1[/cw_callout]', $rest, 1, $n);
    if (!$n) {
        throw new Exception('avertissement Wi-Fi introuvable');
    }
    // listes numérotées => étapes
    $rest = preg_replace_callback('#<ol>(.*?)</ol>#su', function ($mm) {
        return p2a_steps(p2a_leaf_items($mm[1]));
    }, $rest);
    // dépannage : liste imbriquée => liste simple
    $rest = preg_replace_callback('#<ul>\s*<li style="list-style-type: none;">\s*<ul>(.*?)</ul>\s*</li>\s*</ul>#su', function ($mm) {
        return '<ul>' . trim($mm[1]) . '</ul>';
    }, $rest, 1, $n);
    if (!$n) {
        throw new Exception('liste de dépannage introuvable');
    }
    // scanner : « paragraphe + capture » => étapes
    if (!preg_match('#^(.*Voici la procédure à suivre:)\s*(.*)$#su', $rest, $mm)) {
        throw new Exception('procédure scanner introuvable');
    }
    $head = $mm[1];
    $chunks = preg_split('#(<img\b[^>]*>)#i', $mm[2], -1, PREG_SPLIT_DELIM_CAPTURE);
    $items = [];
    for ($i = 0; $i + 1 < count($chunks); $i += 2) {
        $text = trim(preg_replace('/\s+/', ' ', $chunks[$i]));
        if ($text === '') {
            throw new Exception('étape scanner sans texte');
        }
        $items[] = $text . ' ' . p2a_img($chunks[$i + 1]);
    }
    if (count($items) < 6 || trim($chunks[count($chunks) - 1]) !== '') {
        throw new Exception('étapes scanner inattendues');
    }
    return P2A_MARK . "\n[cw_intro]" . $intro . "[/cw_intro]\n\n[cw_toc levels=\"2-3\"]\n\n" . $head . "\n\n" . p2a_steps($items) . "\n";
};

/* --- Application compagnon --- */
$reorder['application-compagnon-coworking'] = true;
$converters['application-compagnon-coworking'] = function ($s) {
    $s = p2a_clean($s);
    if (!preg_match('#<a class="btn[^"]*" href="([^"]+)"[^>]*>([^<]+)</a>#u', $s, $btn)) {
        throw new Exception('bouton de téléchargement introuvable');
    }
    preg_match_all('#<img\b[^>]*>#i', $s, $imgs);
    $find = function ($needle) use ($imgs) {
        foreach ($imgs[0] as $i) {
            if (strpos($i, $needle) !== false) {
                return $i;
            }
        }
        throw new Exception('image introuvable : ' . $needle);
    };
    $src = function ($tag) {
        preg_match('/\ssrc="([^"]+)"/', $tag, $m);
        return $m[1];
    };
    $app2 = $src($find('wp-image-35759'));
    $app1 = $src($find('wp-image-35760'));
    $qr = $src($find('wp-image-28546'));
    $gplay = $src($find('play.google.com/intl'));
    $apple = $src($find('developer.apple.com'));
    preg_match('#<a href="(https://play\.google\.com[^"]+)"#', $s, $gl);
    preg_match('#<a href="(https://apple\.co[^"]+)"#', $s, $al);
    if (empty($gl[1]) || empty($al[1])) {
        throw new Exception('liens des stores introuvables');
    }
    if (!preg_match('#(Le coworking met à votre disposition.*?)</p>#su', $s, $intro)) {
        throw new Exception('introduction introuvable');
    }
    if (!preg_match('#(Cette application est réservée.*?)\n#u', $s, $res)) {
        throw new Exception('paragraphe réservé introuvable');
    }
    if (!preg_match('#<h2>Fonctionnalités</h2>\s*(Le compagnon vous permet :)\s*<ul>(.*?)</ul>#su', $s, $feat)) {
        throw new Exception('fonctionnalités introuvables');
    }
    $amp = function ($u) {
        return htmlspecialchars_decode($u);
    };
    $out = P2A_MARK . "\n[cw_intro]" . trim(preg_replace('/\s+/', ' ', $intro[1])) . "[/cw_intro]\n\n";
    $out .= '[cw_buttons align="center"][cw_button url="' . $btn[1] . '" size="lg" icon="download"]' . trim($btn[2]) . "[/cw_button][/cw_buttons]\n\n";
    $out .= '[cw_figure src="' . $app2 . '" align="center" width="420" alt="Écran de l’application compagnon"]' . "\n\n";
    $out .= '[cw_callout type="info"]' . trim(preg_replace('/\s+/', ' ', $res[1])) . "[/cw_callout]\n\n";
    $out .= '[cw_figure src="' . $app1 . '" align="center" width="420" alt="Écran de l’application compagnon"]' . "\n\n";
    $out .= "<h2>Fonctionnalités</h2>\n" . $feat[1] . "\n<ul class=\"cw-list--check\">" . trim($feat[2]) . "</ul>\n\n";
    $out .= "<p class=\"cw-center\">L'application est disponible à cette adresse :</p>\n\n";
    $out .= '<div class="cw-badges" id="telecharger"><a href="' . $gl[1] . '" target="_blank" rel="noopener"><img src="' . $gplay . '" alt="Disponible sur Google Play" /></a>'
        . '<a href="' . $al[1] . '" target="_blank" rel="noopener"><img src="' . $apple . '" alt="Télécharger dans l’App Store" /></a></div>' . "\n\n";
    $out .= '<p class="cw-center"><strong><a href="https://app.coworking-metz.fr">app.coworking-metz.fr</a></strong></p>' . "\n\n";
    $out .= '[cw_figure src="' . $qr . '" align="center" width="220" alt="QR code de l’application"]' . "\n";
    return $out;
};

/* --- Accueil des nomades --- */
$converters['accueil-nomades'] = function ($s) {
    $s = p2a_clean($s);
    $s = preg_replace('#<hr\s*/?>#i', '', $s);
    $s = preg_replace('#</?div>#i', '', $s); // enveloppes cl-preview-section : balises fermantes orphelines
    $s = preg_replace('#\n{3,}#', "\n\n", $s);
    // salutation (h3 + shortcode phpcode) => h2 hors sommaire
    $s = preg_replace('#<h3 id="bienvenue-au-poulailler-">(.*?)</h3>#su', '<h2 id="bienvenue-au-poulailler-" class="cw-notoc">$1</h2>', $s, 1, $n);
    if (!$n) {
        throw new Exception('salutation introuvable');
    }
    // sections h4 => [cw_section]
    $parts = preg_split('#(<h4\b[^>]*>.*?</h4>)#su', $s, -1, PREG_SPLIT_DELIM_CAPTURE);
    $out = P2A_MARK . "\n" . trim($parts[0]) . "\n\n";
    $count = 0;
    for ($i = 1; $i < count($parts); $i += 2) {
        $title = p2a_attr($parts[$i]);
        $body = trim($parts[$i + 1] ?? '');
        $tail = '';
        // la dernière section contient la formule de clôture et la note : on les sort de la section
        if (($i + 2) >= count($parts) && preg_match('#^(.*?<ul>.*?</ul>)\s*(Nous vous souhaitons.*)$#su', $body, $mm)) {
            $body = trim($mm[1]);
            $tail = trim($mm[2]);
        }
        $out .= '[cw_section tone="cream" title="' . $title . "\"]\n" . $body . "\n[/cw_section]\n\n" . ($tail !== '' ? $tail . "\n" : '');
        $count++;
    }
    if ($count < 4) {
        throw new Exception('sections inattendues');
    }
    // note de bas de page
    $out = preg_replace('#(?<=\n)(\*: .*)$#su', '<p class="cw-note">$1</p>', $out, 1);
    return $out;
};

/* --- Annuaire des compétences : h1 doublon du titre retiré, accroche + encart --- */
$allowed_drop['annuaire-des-competences'] = ['Annuaire', 'des', 'compétences', 'du', 'coworking'];
$converters['annuaire-des-competences'] = function ($s) {
    $s = p2a_clean($s);
    $s = preg_replace('#^<h1>.*?</h1>\s*#su', '', $s, 1, $n);
    if (!$n) {
        throw new Exception('h1 introuvable');
    }
    if (!preg_match('#^(.*?)\n\n(Cet annuaire.*)$#su', $s, $m)) {
        throw new Exception('structure inattendue');
    }
    return P2A_MARK . "\n[cw_intro]" . trim($m[1]) . "[/cw_intro]\n\n[cw_callout type=\"info\"]" . trim($m[2]) . "[/cw_callout]\n";
};

/* ---------------------------------------------------------------------------
 * Exécution
 * ------------------------------------------------------------------------- */
global $wpdb;
if (!is_dir($dir)) {
    mkdir($dir, 0775, true);
}
$summary = [];
foreach ($converters as $slug => $fn) {
    if ($only && !in_array($slug, $only, true)) {
        continue;
    }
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

    if (strpos($cur, P2A_MARK) === 0) {
        $summary[] = "$slug ($id) : déjà converti (aucun changement)";
        continue;
    }
    try {
        $new = $fn($cur);
        // Contrôle de fidélité : mots (dans l'ordre), liens et images
        $before = p2a_words(p2a_strip_builder_all($cur));
        $after = p2a_words($new);
        $drop = $allowed_drop[$slug] ?? [];
        if ($drop) {
            // retrait des mots autorisés (une occurrence de la séquence) dans « avant »
            $str = implode(' ', $before);
            $str = preg_replace('/' . preg_quote(implode(' ', $drop), '/') . '/u', '', $str, 1);
            $before = preg_split('/\s+/u', trim($str), -1, PREG_SPLIT_NO_EMPTY);
        }
        $same = $before === $after;
        if (!$same && !empty($reorder[$slug])) {
            $a = $before;
            $b = $after;
            sort($a);
            sort($b);
            $same = $a === $b;
        }
        if (!$same) {
            $lost = array_diff($before, $after);
            $added = array_diff($after, $before);
            throw new Exception('texte différent : perdus [' . implode(' ', array_slice($lost, 0, 15)) . '] ajoutés [' . implode(' ', array_slice($added, 0, 15)) . '] (' . count($before) . ' vs ' . count($after) . ' mots)');
        }
        $ub = p2a_urls($cur);
        $ua = p2a_urls($new);
        $miss = array_diff($ub, $ua);
        if ($miss) {
            throw new Exception('liens/images perdus : ' . implode(' | ', array_slice($miss, 0, 5)));
        }
    } catch (Exception $e) {
        $summary[] = "$slug ($id) : REFUSÉ, " . $e->getMessage();
        continue;
    }
    if ($mode === 'dry-run') {
        $summary[] = "$slug ($id) : OK à convertir (" . count($before) . ' mots identiques, ' . strlen($cur) . ' => ' . strlen($new) . ' octets)';
        continue;
    }
    if (!file_exists($file)) {
        file_put_contents($file, $cur);
    }
    $wpdb->update($wpdb->posts, ['post_content' => $new], ['ID' => $id]); // date de modification conservée, pas de kses
    clean_post_cache($id);
    $summary[] = "$slug ($id) : CONVERTI (" . count($before) . ' mots identiques, ' . strlen($cur) . ' => ' . strlen($new) . ' octets)';
}
echo implode("\n", $summary) . "\n";

/** Version « avant » pour le contrôle : retire aussi vc_accordion_tab (titres conservés comme texte). */
function p2a_strip_builder_all($s)
{
    $s = preg_replace('#\[vc_accordion_tab title="([^"]*)"[^\]]*\]#u', ' $1 ', $s);
    $s = preg_replace('#\[ld_fancy_heading[^\]]*\].*?\[/ld_fancy_heading\]#su', ' F.A.Q. ', $s);
    return p2a_clean_for_check($s);
}
function p2a_clean_for_check($s)
{
    return $s;
}
