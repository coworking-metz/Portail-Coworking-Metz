<?php
/**
 * Phase 2B : conversion des pages « vitrine » (nous-rejoindre, partenaire, contact) vers le kit [cw_*] et le gabarit « landing ».
 *
 * REJOUABLE et IDEMPOTENT. Lit chaque page par son SLUG, réécrit post_content, sauvegarde l'original
 * dans themes/coworking/migrations/backup/<ID>-<slug>.orig.txt (octet pour octet, seulement s'il n'existe pas).
 *
 * Usage (depuis la racine WordPress) :
 *   wp --path=$HOME/dev eval-file wp-content/themes/coworking/migrations/phase2b-pages.php dry-run   # n'écrit rien
 *   wp --path=$HOME/dev eval-file wp-content/themes/coworking/migrations/phase2b-pages.php apply     # convertit (défaut)
 *   wp --path=$HOME/dev eval-file wp-content/themes/coworking/migrations/phase2b-pages.php restore   # remet les originaux
 *   Ajouter un 2e argument pour limiter à des slugs : ... apply contact,partenaire
 *
 * Sécurités : une page déjà convertie (marqueur <!-- cw-phase2b -->) est ignorée ; une conversion qui ne respecte pas le
 * contrôle de fidélité est REFUSÉE (rien n'est écrit) :
 *   - texte : les mots perdus et ajoutés doivent être EXACTEMENT ceux déclarés dans $allowed_drop / $allowed_add (justifiés ci-dessous) ;
 *   - liens (href, url, link) et images (src, identifiants de médiathèque) d'origine : tous doivent subsister,
 *     sauf ceux de blocs masqués (vc_row disable_element="yes", jamais affichés) listés dans $allowed_url_drop.
 * Écriture directe en base (pas de kses), date de modification conservée. Aucun hôte codé en dur dans le script : les URL du
 * contenu d'origine sont reprises telles quelles dans les contenus ci-dessous.
 */
if (!defined('ABSPATH')) {
    exit;
}

const P2B_MARK = '<!-- cw-phase2b -->';

$mode = $args[0] ?? 'apply';
$only = isset($args[1]) && $args[1] !== '' ? explode(',', $args[1]) : null;
$dir = __DIR__ . '/backup';

/* ---------------------------------------------------------------------------
 * Contrôle de fidélité
 * ------------------------------------------------------------------------- */

/** Mots du contenu ORIGINAL (rendu réel : titres des icon_box, texte des fancy_heading, blocs masqués exclus). */
function p2b_words_before($s, array $opts = [])
{
    $s = str_replace("\r\n", "\n", $s);
    // Blocs jamais affichés (vc_row disable_element="yes") : exclus
    $s = preg_replace('#\[vc_row disable_element="yes"\].*?\[/vc_row\]#su', ' ', $s);
    // Shortcodes dynamiques du mu-plugin : le bouton devient [cw_button rdv="yes"], la phrase des visites devient [cw_visites]
    $s = str_replace('[phpcode slug=bouton-visites]', ' Je prends rendez-vous ! ', $s);
    $s = str_replace('[phpcode slug=jours-de-visites]', ' ', $s);
    // Shortcode du plugin absent (affiché brut en prod aussi) : supprimé
    $s = str_replace('[bookmify_app_alpha]', ' ', $s);
    // vc_btn : le libellé est dans l'attribut title
    $s = preg_replace_callback('#\[(?:vc_btn|ld_button)[^\]]*\btitle="([^"]*)"[^\]]*\]#u', function ($m) {
        return ' ' . $m[1] . ' ';
    }, $s);
    // ld_icon_box : le titre est dans l'attribut title, le texte dans le contenu
    $s = preg_replace_callback('#\[ld_icon_box[^\]]*\btitle="([^"]*)"[^\]]*\]#u', function ($m) {
        return ' ' . $m[1] . ' ';
    }, $s);
    // ld_fancy_heading : seul le contenu est rendu (l'attribut title est un texte d'exemple du thème Liquid)
    $s = preg_replace('#\[/?(?:vc_|ld_)[a-z_]*[^\]]*\]#u', ' ', $s);
    return p2b_tokens($s);
}

/** Mots du NOUVEAU contenu : texte, plus attributs title / eyebrow / subtitle / lead / q / label des shortcodes [cw_*]. */
function p2b_words_after($s)
{
    $s = preg_replace_callback('#\[cw_[a-z_]+([^\]]*)\]#u', function ($m) {
        return preg_match_all('/\b(?:q|title|label|eyebrow|subtitle|lead)="([^"]*)"/u', $m[1], $mm) ? ' ' . implode(' ', $mm[1]) . ' ' : ' ';
    }, $s);
    $s = preg_replace('#\[/cw_[a-z_]+\]#', ' ', $s);
    return p2b_tokens($s);
}

function p2b_tokens($s)
{
    $s = preg_replace('#<!--.*?-->#s', ' ', $s);
    $s = preg_replace('#<img[^>]*>#i', ' ', $s);
    $s = preg_replace('#<[^>]+>#', ' ', $s);
    $s = html_entity_decode($s, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $s = str_replace(["\u{00A0}", '’', '«', '»'], [' ', "'", '"', '"'], $s);
    $w = preg_split('/\s+/u', trim($s), -1, PREG_SPLIT_NO_EMPTY);
    sort($w);
    return $w;
}

/** Multiensemble : éléments de $a absents de $b (avec multiplicité). */
function p2b_diff(array $a, array $b)
{
    $cb = array_count_values($b);
    $out = [];
    foreach ($a as $w) {
        if (!empty($cb[$w])) {
            $cb[$w]--;
        } else {
            $out[] = $w;
        }
    }
    sort($out);
    return $out;
}

/** Liens et images : href / src / url / link d'origine, plus identifiants de médiathèque (media:ID). */
function p2b_urls($s, $original)
{
    if ($original) {
        $s = preg_replace('#\[vc_row disable_element="yes"\].*?\[/vc_row\]#su', ' ', $s);
    }
    $u = [];
    foreach (['#\b(?:href|src)="([^"]+)"#', '#\b(?:url|link)="([^"]+)"#', '#\bimage="((?:https?://|/)[^"]+)"#'] as $re) {
        if (preg_match_all($re, $s, $m)) {
            $u = array_merge($u, $m[1]);
        }
    }
    $u = array_map(function ($x) {
        $x = html_entity_decode($x);
        if (strpos($x, 'url:') === 0) { // vc_btn / ld_button : link="url:<encodé>|title:…|target:…"
            $x = rawurldecode(substr(explode('|', $x)[0], 4));
        }
        return $x;
    }, $u);
    // images de la médiathèque : image="123", i_icon_image="123", iconimg="123", ids="1,2", wp-image-123
    foreach (['#\b(?:image|i_icon_image|iconimg)="(\d+)"#', '#wp-image-(\d+)#'] as $re) {
        if (preg_match_all($re, $s, $m)) {
            foreach ($m[1] as $id) {
                $u[] = 'media:' . $id;
            }
        }
    }
    if (preg_match_all('#\bids="([\d,\s]+)"#', $s, $m)) {
        foreach ($m[1] as $ids) {
            foreach (preg_split('/\s*,\s*/', trim($ids)) as $id) {
                $u[] = 'media:' . $id;
            }
        }
    }
    $u = array_values(array_unique($u));
    sort($u);
    return $u;
}

/* ---------------------------------------------------------------------------
 * Contenus convertis (écrits à la main d'après le contenu d'origine, texte repris tel quel)
 * ------------------------------------------------------------------------- */
$converters = [];
$allowed_drop = [];     // mots volontairement retirés (par slug)
$allowed_add = [];      // mots volontairement ajoutés (libellés de boutons / titres de cartes)
$allowed_url_drop = []; // liens/images volontairement retirés (par slug)

/* --- nous-rejoindre ---
 * Retiré : le shortcode [bookmify_app_alpha] (plugin absent, affiché en texte brut aussi en prod) et la fenêtre modale
 * « rdv-modal » qui le contenait ; le bloc masqué (vc_row disable_element="yes") : « Mise à jour du 06/05/2023 »,
 * « Victimes de notre succès ! », bouton « Être alerté » (forms.gle) et lien #ouvrir-calendly, jamais affichés en prod.
 * Le bouton « Je prends rendez-vous ! » garde sa cible actuelle (https://rejoindre.coworking-metz.fr/, via [cw_button rdv="yes"]),
 * la phrase « Les visites ont lieu les … » reste dynamique ([cw_visites], mêmes réglages ACF que [phpcode slug=jours-de-visites]).
 */
$allowed_add['nous-rejoindre'] = ['Comment', 'nous', 'rejoindre', '?', 'Je', 'prends', 'rendez-vous', '!', 'Règlement', 'intérieur'];
$allowed_url_drop['nous-rejoindre'] = ['https://forms.gle/sJx86MVDKqRvy6PS9', '#ouvrir-calendly', 'media:28681', 'media:28682', 'media:28683']; // + pictos des 3 cartes de règles retirés à la demande du client
$converters['nous-rejoindre'] = function ($s) {
    return <<<'TXT'
<!-- cw-phase2b -->
[cw_hero image="/wp-content/uploads/2020/05/20200524_120002.jpg" eyebrow="Coworking Metz" subtitle="Le Poulailler : Un coworking géré par une association bénévole"]
Rejoindre le Poulailler, c'est d'abord partager un espace de travail en faisant partie de l'association, et en participant à la vie du lieu, à son entretien et à son développement.

[cw_buttons]
[cw_button rdv="yes" size="lg" icon="arrow"]Je prends rendez-vous ![/cw_button]
[cw_button url="#nous-rejoindre" style="ghost" size="lg"]Comment nous rejoindre ?[/cw_button]
[/cw_buttons]
[/cw_hero]

[cw_section tone="plain" id="photos"]
[cw_photos ids="28238,28240,28239"]
[/cw_section]

[cw_section tone="plain" id="regles" title="Comment fonctionne notre espace ?" lead="Tous nos open-spaces sont silencieux (discussions, appels/visio et musique y sont donc interdits). Nous attirons également votre attention sur les règles d'utilisations suivantes :"]
[cw_cards cols="3"]
[cw_card title="Pas de bureaux privatifs"]Nous ne disposons pas de bureaux privatifs fermés et serons donc dans l'impossibilité de répondre à cette demande.[/cw_card]
[cw_card title="Pas de locaux pour plusieurs salariés"]Le fonctionnement et la philosophie de notre espace ne nous permettent pas d'accueillir des entreprises constituées de plusieurs personnes.[/cw_card]
[cw_card title="Pas de location de salle de formation / réunion"]Nous ne louons pas d'espace de ce type. Nous vous invitons à vous rapprocher de <a href="https://www.bliiida.fr/les-activites-a-bliiida/#content-8">BLIIIDA</a> qui saura répondre à ce besoin.[/cw_card]
[/cw_cards]
[/cw_section]

[cw_section tone="cream" id="nous-rejoindre" title="Comment nous rejoindre ?" lead="Nous vous proposons de choisir la date de votre journée d'essai gratuite. Vous serez ensuite accueillis le jour J par un des bénévoles de notre association pour faire en sorte que votre journée se déroule au mieux."]
[cw_visites]

[cw_steps]
[cw_step title="Prise de rendez-vous"]Il vous suffit de prendre rendez-vous à l'aide du bouton et de renseigner les champs nécessaires.[/cw_step]
[cw_step title="Journée d'essai gratuite"]La journée d'essai est totalement gratuite, sans engagement et sans obligation d'achat. Elle vous permet de découvrir le fonctionnement de notre espace "en immersion". Pensez à apporter votre matériel pour pouvoir travailler.[/cw_step]
[cw_step title="Adhésion au Poulailler"]Si l’essai est concluant pour vous comme pour nous, votre compte utilisateur sera créé à l'issue de la journée d'essai, faisant de vous un véritable coworker du Poulailler ![/cw_step]
[/cw_steps]

[cw_buttons align="center"]
[cw_button rdv="yes" size="lg" icon="arrow"]Je prends rendez-vous ![/cw_button]
[/cw_buttons]

[cw_callout type="warning"]<strong>Merci de ne pas vous présenter sans rendez-vous. Nous ne serons pas en mesure de vous accueillir.</strong>[/cw_callout]
[/cw_section]

[cw_section tone="ink" align="center" id="reglement"]
Nous attachons une importance particulière <a href="https://dev.coworking-metz.fr/reglement-interieur/">à notre règlement intérieur</a> qui nous permet à toutes et tous de prendre plaisir à venir coworker, ensemble !

[cw_buttons align="center"]
[cw_button url="https://dev.coworking-metz.fr/reglement-interieur/" style="ghost" icon="book"]Règlement intérieur[/cw_button]
[/cw_buttons]
[/cw_section]
TXT;
};

/* --- partenaire ---
 * Faute corrigée dans le texte : « l'asociation » => « l'association ». Alt d'image : « coutre durée » => « courte durée ».
 * Le texte du bouton « Consulter le site de Now Coworking » (vc_btn) est conservé, même cible, nouvel onglet.
 */
$allowed_drop['partenaire'] = ["l'asociation"];
$allowed_add['partenaire'] = ["l'association"];
$converters['partenaire'] = function ($s) {
    return <<<'TXT'
<!-- cw-phase2b -->
[cw_hero size="sm" image="/wp-content/uploads/2020/05/20200524_115742.jpg"]
Cette page vous informe sur les options de coworking basées à Metz et adaptées à des besoins spécifiques qui ne sont pas proposés par l'association Coworking Metz. Nous sommes ravis de vous présenter "Now Coworking", notre partenaire à Metz, qui offre des solutions diversifiées pour répondre à vos exigences professionnelles.

[cw_buttons]
[cw_button url="https://now-coworking.com/espace-de-travail-location-de-bureau-et-coworking-a-metz/?utm_source=le-poulailler" target="blank" icon="external" size="lg"]Consulter le site de Now Coworking[/cw_button]
[/cw_buttons]
[/cw_hero]

[cw_section tone="plain" id="partenaire-offres"]
[cw_figure src="https://now-coworking.com/wp-content/uploads/2020/09/LogoNown.png" alt="Now Coworking à Metz" width="300"]

[cw_cards cols="3"]
[cw_card image="https://now-coworking.com/wp-content/uploads/2023/08/bureaux-coworking-salle-de-reunion-bayonne-bureaux-partages.jpg" alt="Bureaux privatifs en coworking à Metz" title="Bureaux Privatifs pour la Confidentialité et la Productivité"]Si vous avez besoin d'un espace privé pour vous concentrer sans interruption, et pouvoir y laisser votre matériel (informatique ou autre) de manière sécurisée, "Now Coworking" met à disposition des bureaux privatifs. Ces espaces sont parfaits pour les professionnels et les entrepreneurs qui cherchent à bénéficier d'un espace dédié en dehors d'un open-space.[/cw_card]
[cw_card image="https://now-coworking.com/wp-content/uploads/2023/08/bureaux-coworking-salle-de-reunion-bayonne-bureaux-privatifs.jpg" alt="Bureaux privatifs en coworking" title="Espaces pour Équipes et Entreprises"]"Now Coworking" est également équipé pour accueillir des équipes de différentes tailles. Si votre entreprise souhaite s'implanter à Metz et nécessite plusieurs postes de travail, "Now Coworking" propose des solutions flexibles qui s'adapteront à vos besoins d'équipe.[/cw_card]
[cw_card image="https://now-coworking.com/wp-content/uploads/2023/08/bureaux-coworking-salle-de-reunion-bayonne-explorateur.jpg" alt="Coworking courte durée à Metz" title="Accès Journalier ou Hebdomadaire pour une Flexibilité Maximale"]Pour ceux qui sont de passage à Metz et qui ont besoin d'un accès occasionnel à un espace de travail, "Now Coworking" offre des options de coworking à l'heure ou à la journée. Cette flexibilité est idéale pour les consultants, les freelances, ou pour toute personne ayant un besoin ponctuel d'un espace professionnel sans engagement à long terme.[/cw_card]
[/cw_cards]
[/cw_section]

[cw_section tone="cream" align="center"]
Nous encourageons ceux d'entre vous qui cherchent des options de coworking plus flexibles ou spécifiques à explorer ce que "Now Coworking" a à offrir. <a href="https://now-coworking.com/espace-de-travail-location-de-bureau-et-coworking-a-metz/?utm_source=le-poulailler">Visitez leur site web pour plus d'informations</a> ou <a href="mailto:simon@now-connected.com?subject=Besoin%20d'un%20coworking%20flexible%20%C3%A0%20Metz&amp;body=Apr%C3%A8s%20avoir%20consult%C3%A9%20l'association%20Coworking%20Metz%2C%20je%20vous%20contacte%20car%20je%20cherche%20un%20coworking%20flexible%20%C3%A0%20Metz">contactez-les directement pour discuter de vos besoins</a> et découvrir comment ils peuvent vous accompagner dans votre croissance professionnelle.
[/cw_section]
TXT;
};

/* --- contact ---
 * Aucune fonctionnalité ajoutée : e-mail (mailto), chat Brevo (#ouvrir-brevo), lien de prise de rendez-vous et plan (lien Google Maps)
 * sont ceux de la page d'origine. Libellés ajoutés : boutons « Envoyer un e-mail » / « Ouvrir le chat », titres de cartes
 * « Par téléphone », « Nous rejoindre », « Venir nous voir ».
 */
$allowed_add['contact'] = ['Envoyer', 'un', 'e-mail', 'Ouvrir', 'le', 'chat', 'Par', 'téléphone', 'Nous', 'rejoindre', 'Venir', 'nous', 'voir'];
$allowed_url_drop['contact'] = ['media:28633']; // le plan reste affiché, référencé par son URL (plan-750x437.png) et non par sa classe wp-image-28633
$converters['contact'] = function ($s) {
    return <<<'TXT'
<!-- cw-phase2b -->
[cw_hero size="sm" image="/wp-content/uploads/2020/05/20200524_114347.jpg"]
Vous pouvez contacter l'association <strong>Coworking Metz</strong> par e-mail à <a href="mailto:contact@coworking-metz.fr">contact@coworking-metz.fr</a> ou <a href="#ouvrir-brevo">via notre module de chat</a>.

[cw_buttons]
[cw_button url="mailto:contact@coworking-metz.fr" size="lg" icon="mail"]Envoyer un e-mail[/cw_button]
[cw_button url="#ouvrir-brevo" style="ghost" size="lg"]Ouvrir le chat[/cw_button]
[/cw_buttons]
[/cw_hero]

[cw_section tone="plain" id="contact-infos"]
[cw_cards cols="2"]
[cw_card icon="phone" title="Par téléphone"]Il n'est pas possible de contacter l’association par téléphone.[/cw_card]
[cw_card icon="calendar" title="Nous rejoindre"]Notre espace n'est pas ouvert au public, si vous souhaitez nous rejoindre, vous pouvez <a href="https://rejoindre.coworking-metz.fr/">prendre un rendez-vous sur cette page</a>.[/cw_card]
[/cw_cards]
[/cw_section]

[cw_section tone="cream" id="venir" title="Venir nous voir"]
<p class="cw-adresse"><strong>Coworking Metz</strong><br />
Tiers lieu Bliiida<br />
7 avenue de Blida, 57000 Metz</p>

[cw_figure src="https://dev.coworking-metz.fr/wp-content/uploads/2023/10/plan-750x437.png" alt="Plan d'accès : 7 avenue de Blida, 57000 Metz" link="https://www.google.com/maps?client=firefox-b-d&um=1&ie=UTF-8&fb=1&gl=fr&sa=X&geocode=KVP_IYqk3pRHMb8cntwSWPOe&daddr=7+Av.+de+Blida,+57000+Metz" align="wide"]
[/cw_section]
TXT;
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

    if (strpos($cur, P2B_MARK) === 0) {
        $summary[] = "$slug ($id) : déjà converti (aucun changement)";
        continue;
    }
    try {
        $new = $fn($cur);
        $before = p2b_words_before($cur);
        $after = p2b_words_after($new);
        $lost = p2b_diff($before, $after);
        $added = p2b_diff($after, $before);
        $exp_lost = $allowed_drop[$slug] ?? [];
        $exp_added = $allowed_add[$slug] ?? [];
        $a = $exp_lost;
        $b = $exp_added;
        sort($a);
        sort($b);
        // les mots déclarés doivent correspondre exactement aux écarts constatés
        if ($lost !== $a || $added !== $b) {
            throw new Exception('texte différent : perdus [' . implode(' ', $lost) . '] ajoutés [' . implode(' ', $added) . '] (attendu : perdus [' . implode(' ', $a) . '] ajoutés [' . implode(' ', $b) . '])');
        }
        $ub = p2b_urls($cur, true);
        $ua = p2b_urls($new, false);
        $miss = array_diff($ub, $ua);
        $unexpected = array_diff($miss, $allowed_url_drop[$slug] ?? []);
        if ($unexpected) {
            throw new Exception('liens/images perdus : ' . implode(' | ', array_slice($unexpected, 0, 5)));
        }
        // Aucun shortcode d'ancien builder ni de plugin absent ne doit rester
        if (preg_match('/\[(vc_|ld_|bookmify|phpcode)/', $new)) {
            throw new Exception('shortcode hérité dans le nouveau contenu');
        }
    } catch (Exception $e) {
        $summary[] = "$slug ($id) : REFUSÉ, " . $e->getMessage();
        continue;
    }
    $detail = count($before) . ' mots avant / ' . count($after) . ' après, ' . count($lost) . ' perdus [' . implode(' ', $lost) . '], ' . count($added) . ' ajoutés [' . implode(' ', $added) . ']'
        . ($miss ? ', liens masqués retirés : ' . implode(' ', $miss) : '');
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
