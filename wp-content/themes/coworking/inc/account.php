<?php
/**
 * Phase 4 : espace « Mon compte » (côté connecté).
 *
 * Purement visuel : aucune logique métier ici. Les fonctions métier (api_user_balance(), api_coworker_presences(),
 * api_purchase_start_stop_abo(), isNomade()…) restent dans le mu-plugin features/metier et sont APPELÉES telles quelles
 * par les gabarits woocommerce/myaccount/*. Ce fichier ne fait que :
 *  - charger / retirer les feuilles et scripts de l'écran Mon compte connecté ;
 *  - donner le libellé de la section courante (menu YITH) ;
 *  - découper à l'AFFICHAGE le texte produit par api_user_balance() en cartes (tableau de bord).
 */
if (!defined('ABSPATH')) {
    exit;
}

/** Écran Mon compte, utilisateur connecté (la page de connexion déconnectée garde son gabarit du mu-plugin). */
function cw_is_account_screen()
{
    return function_exists('is_account_page') && is_account_page() && is_user_logged_in();
}

add_filter('body_class', function ($classes) {
    if (cw_is_account_screen()) {
        $classes[] = 'cw-account-page';
    }
    return $classes;
});

add_action('wp_enqueue_scripts', function () {
    if (!cw_is_account_screen()) {
        return;
    }
    wp_enqueue_script('cw-account', cw_asset('js/account.js'), [], null, ['in_footer' => true, 'strategy' => 'defer']);

    // Habillage hérité retiré sur Mon compte (le thème style tout le menu) :
    //  - ywcmap-frontend : CSS du menu YITH (colonne étroite, boutons, avatar) ; font-awesome (icônes) est conservé ;
    //  - mon-compte (mu-plugins/mon-compte/) : CSS + JS du « burger » mobile, remplacés par le bouton .cw-mc__toggle ;
    //  - front/mon-compte/avatar (mu-plugins/css/front/mon-compte/avatar.css) : avatar rond, repris dans pages-account.css.
    wp_dequeue_style('ywcmap-frontend');
    wp_dequeue_style('mon-compte');
    wp_dequeue_script('mon-compte');
    wp_dequeue_style('front/mon-compte/avatar');
}, 100);

/**
 * Libellés de la section courante : [titre de page (h1), libellé du menu].
 * Le titre WooCommerce diffère parfois du menu YITH (« Moyens de paiement » pour « Mes abonnements »,
 * « Téléchargements » pour « Statistiques ») : on suit le menu quand il connaît la section.
 */
function cw_account_section()
{
    // WooCommerce ne change le titre d'une page « endpoint » qu'au PREMIER appel de the_title : on mémorise le résultat
    static $cache = null;
    if ($cache !== null) {
        return $cache;
    }
    $title = wp_strip_all_tags(get_the_title());
    $menu = '';
    if (function_exists('yith_wcmap_get_current_endpoint') && function_exists('YITH_WCMAP')) {
        try {
            $yith = YITH_WCMAP();
            $items = ($yith && !empty($yith->frontend) && method_exists($yith->frontend, 'get_menu_items')) ? $yith->frontend->get_menu_items() : [];
            $current = yith_wcmap_get_current_endpoint();
            $found = ($current !== '' && $items) ? yith_wcmap_get_endpoint_by($current, 'key', $items) : [];
            $item = $found ? reset($found) : null;
            if (is_array($item) && !empty($item['label'])) {
                $menu = wp_strip_all_tags($item['label']);
            }
            if ($current === 'dashboard') {
                return $cache = ['Mon compte', $menu ?: __('Mon tableau de bord', 'coworking')];
            }
        } catch (Throwable $e) {
            $menu = '';
        }
    }
    return $cache = [$menu ?: $title, $menu ?: $title];
}

/* ---------------------------------------------------------------------------
 * Tableau de bord : découpage à l'affichage de la sortie de api_user_balance()
 * ------------------------------------------------------------------------- */

/** Valeur vide => tiret (à l'affichage uniquement). Retire aussi les styles en ligne et l'espace avant le point final. */
function cw_account_clean($html)
{
    $html = (string) $html;
    $html = preg_replace('#<em>\s*</em>#', '<em class="cw-na">—</em>', $html);
    $html = preg_replace('#([\p{L}\'’])<em#u', '$1 <em', $html);
    $html = preg_replace('#\sstyle="[^"]*"#', '', $html);
    $html = preg_replace('#(</em>|</strong>)\s+\.#', '$1.', $html);
    $html = str_replace(['btn btn-solid text-uppercase semi-round', '<center>', '</center>'], ['cw-btn cw-btn--primary', '<div class="cw-mc-card__cta">', '</div>'], $html);
    $html = preg_replace('#<hr\s*/?>#', '', $html);
    return trim(preg_replace('#^(\s*<br\s*/?>)+|(<br\s*/?>\s*)+$#', '', trim($html)));
}

/** Texte des <em> d'un fragment (valeur chiffrée). */
function cw_account_ems($html)
{
    preg_match_all('#<em[^>]*>(.*?)</em>#s', (string) $html, $m);
    return array_map(function ($v) {
        $v = trim(wp_strip_all_tags($v));
        return $v === '' ? '—' : $v;
    }, $m[1]);
}

/**
 * Découpe la sortie de api_user_balance() en blocs : rappel, tickets, abonnement, adhésion, activité,
 * totaux, avantages dès la 11e journée, notes. Retourne null si la structure n'est pas reconnue
 * (le gabarit affiche alors la sortie brute, rien n'est perdu).
 */
function cw_account_balance_model($html)
{
    if (!preg_match_all('#<p>(.*?)</p>#s', (string) $html, $m)) {
        return null;
    }
    $p = array_map('trim', $m[1]);
    $n = count($p);
    if ($n !== 6 && $n !== 7) {
        return null;
    }
    $reminder = ($n === 7) ? array_shift($p) : '';
    [$tickets, $abo, $membership, $activity, $totals, $notes] = $p;
    if (strpos($notes, 'notabene') === false) {
        return null;
    }

    // Avantages dès la 11e journée : titre (<strong>) + liste
    $perks = ['title' => '', 'items' => []];
    $pos = strpos($totals, '<strong>');
    if ($pos !== false) {
        $perk_html = substr($totals, $pos);
        $totals = substr($totals, 0, $pos);
        if (preg_match('#<strong>(.*?)</strong>#s', $perk_html, $t)) {
            $perks['title'] = $t[1];
        }
        if (preg_match_all('#<li>(.*?)</li>#s', $perk_html, $li)) {
            foreach ($li[1] as $item) {
                $item = trim(str_replace("\u{1F4AA}", '', $item));
                if ($item !== '') {
                    $perks['items'][] = $item;
                }
            }
        }
    }

    // Activité : phrase + statut « membre actif » (séparés par <br><br>)
    $parts = preg_split('#<br\s*/?>\s*<br\s*/?>#', $activity, 2);
    $activity_text = trim($parts[0]);
    $status_html = isset($parts[1]) ? trim($parts[1]) : '';

    // Notes de bas de page
    $notes = preg_replace('#^<span class="notabene">|</span>$#', '', $notes);

    // Adhésion : état selon le balisage du message métier
    $membership_state = 'ok';
    if (strpos($membership, 'class="alerte"') !== false) {
        $membership_state = 'bad';
    } elseif (strpos($membership, 'e9b142') !== false) {
        $membership_state = 'warn';
    }

    $balance_vals = cw_account_ems($tickets);
    $balance = $balance_vals ? $balance_vals[0] : '—';

    return [
        'reminder'         => cw_account_clean($reminder),
        'tickets'          => cw_account_clean($tickets),
        'balance'          => $balance,
        'balance_negative' => is_numeric($balance) && (float) $balance < 0,
        'abo'              => cw_account_clean($abo),
        'abo_active'       => ($abo !== '' && stripos($abo, "pas d'abonnement") === false),
        'membership'       => cw_account_clean($membership),
        'membership_state' => $membership_state,
        'activity'         => cw_account_clean($activity_text),
        'member_status'    => cw_account_clean($status_html),
        'member_active'    => ($status_html !== '' && stripos($status_html, 'pas membre actif') === false),
        'totals'           => cw_account_clean($totals),
        'perks'            => $perks,
        'notes'            => cw_account_clean($notes),
    ];
}
