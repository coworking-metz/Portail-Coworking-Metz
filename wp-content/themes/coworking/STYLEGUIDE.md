# Guide de style : kit de composants de contenu

Les pages de contenu s'écrivent en **texte / HTML simple + shortcodes `[cw_*]`** (éditeur classique, onglet « Texte »).
Rendu : `inc/shortcodes.php` ; style : `assets/css/content.css` ; JS : `assets/js/content.js`.
CSS propre à une page : créer `assets/css/pages-<nom>.css` (chargé automatiquement, après `content.css`, sans toucher à `functions.php`).
Jetons de design : `assets/css/tokens.css` (`--y` jaune #eab234, `--ink`, `--cream`, `--r-md`…). Pas de style en ligne, pas de builder.

Règles : une ligne vide entre chaque bloc ; mettre les shortcodes de bloc sur leur propre ligne ; ne pas utiliser de guillemet droit `"` dans la valeur d'un attribut ; les shortcodes d'une même famille ne s'imbriquent pas (pas de `[cw_callout]` dans un `[cw_callout]`).

## Gabarits de page (choix automatique, voir `inc/content-pages.php`)

| Variante | Quand | Contenu |
|---|---|---|
| `long` | la page contient `[cw_toc]`, ou > 6000 caractères avec 3+ titres, ou slug listé dans `cw_layout_by_slug()` | en-tête (titre, accroche, « Mis à jour le »), sommaire latéral collant (accordéon sur mobile), colonne de lecture, bouton « retour en haut » |
| `short` | défaut | en-tête (titre + accroche `[cw_intro]`), colonne de lecture |
| `landing` | slug listé dans `cw_layout_by_slug()` (nous-rejoindre, partenaire, contact) ; jamais automatique | pas d'en-tête ni de colonne de lecture : `[cw_hero]` (porte le h1) puis `[cw_section]` pleine largeur (bandes `plain` / `cream` / `ink` / `yellow`) ; CSS dans `pages-landing.css` |
| `plain` | la page contient encore `[vc_*]` / `[ld_*]`, ou page WooCommerce | ancien rendu générique (pages des autres phases) |

Forcer une variante par slug sans rien écrire en base : filtre `add_filter('cw_page_layout', fn($l, $slug) => $slug === 'mapage' ? 'long' : $l, 10, 2);` ou ajouter une entrée dans `cw_layout_by_slug()`. Un fichier `page-{slug}.php` à la racine du thème l'emporte sur tout (hiérarchie WordPress).
Les pages dont le contenu vient de GitHub (option ACF « importer_depuis_github ») sont mises en forme au rendu par `inc/markdown-pages.php` (profils par slug).

## Composants

### `[cw_intro]` et `[cw_lead]`
`[cw_intro]Texte d'accroche[/cw_intro]` : affiché dans l'en-tête de la page, sous le titre (ailleurs : paragraphe d'accroche). `[cw_lead]…[/cw_lead]` : paragraphe d'accroche dans le corps.

### `[cw_section]`
Bloc de page. Attributs : `tone` = `plain` (défaut) | `cream` | `ink` | `yellow` ; `title` (h2) ; `eyebrow` ; `lead` ; `align="center"` ; `id`.
```
[cw_section tone="cream" eyebrow="Pratique" title="Comment venir" lead="Au cœur de Blida"]
Texte, listes, [cw_cards]…
[/cw_section]
```

### `[cw_callout]` et `[cw_rule]` (encarts)
Attributs : `type` = `info` | `tip` | `warning` | `danger` | `rule` ; `title` ; `icon` (nom d'icône ou emoji). `[cw_rule]` = `type="rule"` (fond sombre, pour les règles du règlement).
```
[cw_callout type="warning" title="Attention"]Wi-Fi obligatoire.[/cw_callout]
[cw_rule]JE SALIS, JE NETTOIE.[/cw_rule]
```

### `[cw_steps]` / `[cw_step]`
Étapes numérotées (le contenu d'une étape peut contenir texte, `<img>`, `<kbd>`). Attribut de `[cw_step]` : `title` (facultatif) ; de `[cw_steps]` : `start`.
```
[cw_steps]
[cw_step title="Se connecter"]Connectez-vous au Wi-Fi.[/cw_step]
[cw_step]Ouvrez les <em>Paramètres</em>.[/cw_step]
[/cw_steps]
```

### `[cw_cards]` / `[cw_card]`
Grille de cartes. `[cw_cards cols="2|3|4"]`. `[cw_card icon="wifi" title="" url="" image="" tag="" cta=""]texte[/cw_card]` : `icon` = nom d'icône (voir plus bas) ou emoji ; `image` = URL ou ID de média ; `url` rend toute la carte cliquable ; `cta` = libellé du lien.

### `[cw_faq]` / `[cw_q]`
Accordéon `<details>` accessible, ancres `#q-…`, JSON-LD FAQPage. `[cw_faq search="yes"]` ajoute une recherche/filtre (JS). `[cw_q q="Question ?" open="yes"]Réponse[/cw_q]`.

### `[cw_button]` / `[cw_buttons]`
`[cw_button url="" style="primary|dark|ghost" size="sm|lg" icon="arrow|download|external" target="blank" align="center"]Libellé[/cw_button]`. Plusieurs boutons côte à côte : `[cw_buttons align="center"][cw_button …]…[/cw_button][cw_button …]…[/cw_button][/cw_buttons]`.

### `[cw_stats]` / `[cw_stat]`
`[cw_stats tone="light|dark"][cw_stat value="40" label="postes de travail"][cw_stat value="230 m²" label="d'espace"][/cw_stats]`

### `[cw_toc]`
Sommaire généré depuis les titres h2-h4 (ancres automatiques). Attributs : `title="Sommaire"`, `levels` = `auto` (niveau le plus haut avec 3+ titres) | `2` | `2-3` | `3-4`. Gabarit `long` : colonne latérale collante ; ailleurs : encart dans le texte. Exclure un titre : `<h2 class="cw-notoc">`.

### `[cw_figure]`
`[cw_figure id="123" caption="" align="center|left|right|wide" width="420" alt=""]` ou `src="https://…"` à la place de `id`. `link` pour rendre l'image cliquable.

### `[cw_table]`
`[cw_table striped="yes"]<table>…</table>[/cw_table]` : défilement horizontal sur mobile. Les `<table>` nus sont déjà stylés.

## HTML standard stylé
`h2`-`h4`, listes (`ul`/`ol`, numéros jaunes), `blockquote`, `<kbd>`, `<code>`, `<u>`, `<small>`, liens, images arrondies, `hr`.
Classes utiles : `<ul class="cw-list--check">` / `cw-list--cross` (listes à coches / croix) ; `<p class="cw-center">` ; `<p class="cw-note">` (note de bas de page) ; `<p class="cw-meta">` ; `<div class="cw-badges">` (liens d'images de stores) ; `img.bordure` (capture avec cadre).

## Icônes
`wifi monitor printer snow coffee headset sofa gamepad user cart arrow mail pin chevron users calendar heart check` (inc/icons.php) + `info alert bulb download external scale shield book clock phone up share link search help file` (kit). PHP : `cw_kit_icon('nom', 24)`.

## Fonctions PHP utiles
`cw_img($id, $size)`, `cw_faq_html($pairs, $opts)`, `cw_sc_callout($atts, $html)`, `cw_excerpt($post)`, `cw_reading_time()`, `cw_share_links()`, `cw_toc_html()`.

## Composants phase 2B (pages vitrine, gabarit `landing`)

- `[cw_hero image="/wp-content/uploads/…jpg|ID" eyebrow="" subtitle="" size="lg|sm"]Texte, [cw_buttons]…[/cw_hero]` : hero plein cadre sous voile sombre. Le `<h1>` est le titre de la page. Sur fond sombre, `style="ghost"` donne un bouton « verre ».
- `[cw_button rdv="yes"]Libellé[/cw_button]` : bouton de prise de rendez-vous, cible `cw_rdv_url()` (https://rejoindre.coworking-metz.fr/, filtre `cw_rdv_url`), masqué quand les visites sont fermées (option ACF du mu-plugin, comme l'ancien `[phpcode slug=bouton-visites]`).
- `[cw_visites]` : phrase « Les visites ont lieu les … à … » (réglages ACF du mu-plugin, via `recapJoursDeVisites()`), présentée en bandeau avec horloge.
- `[cw_photos ids="1,2,3" alt=""]` : bandeau de photos de la médiathèque (4/3, 3 colonnes, 2 sur mobile).
- `[cw_card iconimg="ID" alt=""]` : petite illustration (PNG détouré) à la place de l'icône filaire ; `alt` s'applique aussi à `image=`.
- `[cw_figure link="https://…"]` : un lien vers un autre site s'ouvre dans un nouvel onglet.
- En landing, `[cw_steps]` s'affiche en 3 colonnes (≥ 861 px). Id de section utiles : `#regles`, `#nous-rejoindre`, `#photos`, `#reglement`, `#partenaire-offres`, `#contact-infos`, `#venir`.

## Base WooCommerce (phase 3A) : à réutiliser côté panier / commande / compte

Feuilles WooCommerce par défaut (`woocommerce-layout`, `-smallscreen`, `-general`, `brands`) retirées (filtre `woocommerce_enqueue_styles`, `inc/woocommerce.php`) sauf sur « Mon compte » (phase 4, filtre `cw_wc_default_css`). Elles sont remplacées par `assets/css/woocommerce.css` (base, chargé sur tout le site) puis `pages-shop.css` (boutique / produit) ; un `pages-*.css` s'écrit donc APRÈS la base et peut s'y appuyer. `select2`, `photoswipe` et les CSS des plugins (TM EPO, Stripe…) restent chargés. Conséquence : tout ce que le CSS général de WooCommerce stylait (`#payment`, `.cart_totals`, `.woocommerce-checkout-review-order-table`, `.woocommerce-MyAccount-*`…) est à styler dans le `pages-*.css` de la page.

- Jetons : ceux de `tokens.css` (`--y`, `--ink`, `--line`, `--cream`, `--r-sm` 12 px pour champs et boutons, `--r-lg` 24 px pour cartes, `--shadow-sm`, `--danger`, `--danger-soft`, `--y-soft`) ; vert « succès » `#1f9d55`, rouge `#d64545` comme les toasts.
- Boutons : tout `.button` sous `.woocommerce` est un bouton sombre arrondi ; `.button.alt`, `.single_add_to_cart_button`, `#place_order`, `.checkout-button` sont primaires jaunes (ombre `--shadow-y`) ; `.button.cw-primary` / `.button.cw-ghost` pour forcer. États `:disabled`, `.disabled`, `.loading` (spinner) gérés.
- Champs : `input`, `select`, `textarea` hérités de `base.css` ; `.form-row` (marge, label, `.required`, `.optional`, `.woocommerce-invalid` bordure rouge, `.woocommerce-validated` verte) ; `.woocommerce-billing-fields__field-wrapper` (et shipping / address / additional) sont des grilles à 2 colonnes (`.form-row-wide` pleine largeur, `-first` / `-last` côte à côte) ; `.col2-set` = grille à 2 colonnes ; `.password-input` + `.show-password-input` (œil en masque SVG).
- select2 / selectWoo (pays, état) : habillés comme les champs (`.select2-selection--single`, liste déroulante bordure jaune).
- Quantité : `.quantity` + `input.qty` ; `assets/js/woocommerce.js` ajoute des boutons − / + (`.cw-qty__btn`, classe `.cw-qty`) sur tout `.quantity` visible, réappliqué après `updated_cart_totals` / `updated_checkout`, et envoie `input` + `change` (le bouton « Mettre à jour le panier » s'active). Les `.quantity.hidden` ne sont pas touchés.
- Notices : `.woocommerce-message` (vert), `.woocommerce-info` (jaune), `.woocommerce-error` (rouge, liste) = cartes blanches avec barre colorée et pastille d'icône (`::before`, variables `--cw-ico-check|info|alert` exportées dans `:root`), bouton `.button` aligné à droite. Pas besoin de balisage spécial.
- Prix : `.price`, `.amount`, `del` (grisé), `ins` (sans soulignement), `.woocommerce-price-suffix`. Badges : `span.onsale` (pastille jaune, positionner dans un conteneur `position: relative`), `.cw-badge-stock` (rupture), `.stock.in-stock`. Étoiles : `.star-rating` (avis désactivés sur ce site).
- Tableaux : `table.shop_table` / `table.shop_attributes` (carte arrondie, en-tête crème) ; chargement `.blockUI.blockOverlay` (voile blanc + spinner jaune).
- Pagination : `.woocommerce-pagination ul.page-numbers` (pastilles) ; fil d'Ariane : `woocommerce_breadcrumb()` sort le balisage `.cw-breadcrumb` du thème.
- Pastilles / cartes boutique réutilisables : `.cw-chip` (+ `.is-active`), `ul.products` + `li.cw-product` (grille fluide, carte image / titre / extrait / prix / bouton), `.cw-single*` (fiche produit).
- TM Extra Product Options : le CSS du plugin (`epo.min.css`) reste chargé (sa grille `.tc-row` / `.tc-cell` a des marges de 15 px à ne pas toucher) ; la base ne fait que l'habiller : labels, champs, cases / radios jaunes, description (`.tm-description` en encart info), calendrier jQuery UI.
- Gabarits copiés : `woocommerce/archive-product.php` (8.6.0), `content-product.php` (9.4.0), `content-single-product.php` (3.6.0). Les autres gabarits `single-product/*`, `loop/*`, `global/*`, `notices/*` sont ceux de WooCommerce, habillés en CSS.
- Page `la-boutique` : gabarit `page-la-boutique.php`, contenu `[cw_section]` + `[product_category]` (migration `migrations/phase3-pages.php`).
