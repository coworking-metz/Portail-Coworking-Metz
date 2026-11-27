# Thème « coworking » : journal de migration (phase 1)

Thème visuel autonome (pas de thème parent, pas de builder, PHP + CSS + JS natifs).
La logique métier est dans le mu-plugin. Ce document liste tout ce qui doit être rejoué ou arbitré avant la prod.

## 1. Changements de base / d'état à rejouer en prod

État mesuré sur le DEV (`/home/coworking/dev`, base `coworking_dev`). Rien n'a été touché sur la prod.

| # | Changement (dev) | Commande équivalente | À arbitrer |
|---|---|---|---|
| 1 | Activation du thème `coworking` (avant : `stylesheet=ave-child`, `template=ave`) | `wp theme activate coworking` | Retour arrière : `wp theme activate ave-child` (le mu-plugin se met alors en retrait tout seul) |
| 2 | Désactivation du plugin `js_composer` (WPBakery) | `wp plugin deactivate js_composer` | Oui, en phase 1 les pages utilisent les shortcodes de repli. À rejouer en prod seulement après arbitrage du contenu (phase 2) |
| 3 | Désactivation du plugin `ave-core` (shortcodes `ld_*`, dépend du thème Liquid) | `wp plugin deactivate ave-core` | Idem |
| 4 | Aucun plugin ni thème supprimé du disque | | `epic-news-element` reste actif (extension de WPBakery, inerte sans lui : à désactiver aussi en phase 2) |
| 5 | Menus : AUCUNE assignation requise. Les emplacements de menu sont stockés par thème (`theme_mods_coworking` vide) ; le thème charge les menus par slug : `main-menu` (header + panneau mobile), `footer-nav-3` (Infos), `footer-nav-4` (Mon espace). Un emplacement assigné reste prioritaire. | | Le menu `mobile-menu` (ancres `#offre #photos #tarifs`) n'est pas utilisé : le menu principal sert aussi au mobile |
| 6 | Options non modifiées (page d'accueil = page 22465, page des articles = 36691, icône du site = 27939 : conservées) | | |
| 7 | Aucune modification de contenu en base (pages, menus, produits) | | |

Fichiers ajoutés côté serveur (dev) :

- `wp-content/themes/coworking/` : le thème.
- `wp-content/mu-plugins/includes/theme-metier.inc.php` (chargé auto) + `wp-content/mu-plugins/features/metier/` (non auto-chargé) : logique métier.
- `wp-content/mu-plugins/includes/theme-compat-builder.inc.php` (chargé auto) + `wp-content/mu-plugins/features/compat-builder/vc-fallback.php` : shortcodes de repli TRANSITOIRES (supprimés en phase 2).
- Aucun fichier existant modifié (donc pas de sauvegarde `.bak-theme-*` nécessaire).

Déploiement prod suggéré : copier ces 3 ensembles, activer le thème, désactiver js_composer et ave-core, vider le cache (Redis, Cloudflare, cache de pages).

## 2. Logique métier : de ave-child vers le mu-plugin

Garde : `theme-metier.inc.php` ne s'exécute QUE si le thème actif n'est pas `ave-child` (sinon doublon de fonctions). Réactiver ave-child suffit à revenir en arrière.

| Source ave-child | Destination | Statut |
|---|---|---|
| `functions.php` : mime SVG, redirection après reset mot de passe, `auth_cookie_expiration` (les deux filtres, dans le même ordre : c'est 6 mois qui s'applique, comme avant), termes et conditions du checkout, `woocommerce_add_order_item_meta`, email coworker (+ réponse API commande), webhooks non asynchrones, bouton « commander à nouveau » retiré, filtre du menu Mon compte, `use_block_editor_for_post`, `rest_url_prefix` = `api-json-wp`, `rest_endpoints` | `mu-plugins/features/metier/hooks.php` | Repris à l'identique |
| `header.php` : balise Google Ads `AW-10896549940` (écrite en dur) | `hooks.php` (`wp_head`, priorité 99) | Repris à l'identique |
| `features/chart-day-month.php`, `features/coworker-account/user-{balance,presences,subscription}.php` | `features/metier/…` (copies verbatim) | Repris |
| `acf-json/` (15 groupes) | `features/metier/acf-json/` + filtres `acf/settings/save_json` et `load_json` | Repris (les 15 groupes sont chargés, vérifié) |
| `woocommerce/myaccount/{dashboard,downloads,payment-methods,form-edit-account}.php` | `features/metier/wc-templates/` + filtre `woocommerce_locate_template` | PASSERELLE transitoire (voir §5) |
| `functions.php` : enqueue de `style.css` et `scripts.js` ; `style.css` ; `scripts.js` + `js/` ; `build.sh` ; `img/` ; page admin « User presences » (déjà commentée) ; `features/meteo.php`, `features/money.php` (vides) | non repris | Purement visuel ou mort |

Dépendances au markup Liquid constatées :

- `mu-plugins/css/front/{theme,header,content}.css`, `faq/faq.css`, `reglement-interieur/…css` ciblent `.vc_row`, `.ld-*`, `#header`, `.stats`, `.container`… : retirés côté thème (`wp_dequeue_style` dans `functions.php`). À supprimer du mu-plugin en phase 2. Les CSS `boutique`, `mon-compte`, `calendrier`, `conseil-formule`, `solde-membre` restent chargés (phases 3 et 4).
- `plugins/residents-blida.php` (`.vc_row`, `.ld-sp-info`) et `plugins/woocommerce/conseil-formule.php` (`.ld-container`) contiennent du CSS Liquid en ligne : à vérifier en phases 2 et 3.
- `mu-plugins/js/acf.js` référence `liquid_one_opt` (admin) : sans effet côté public.
- Classes `.tickets-status`, `.alerte` (style.css d'ave-child) utilisées par les fonctions du Mon compte : stylées en phase 4.
- Les pages utilisent des classes mu-plugin de page (`page-faq`, etc.) : conservées par `body_class()`.

## 3. Contenu en dur (accueil)

Tout le contenu éditorial de l'accueil est dans `template-parts/home/*.php` (décision assumée) :

- `hero.php` : accroche, texte (40 postes, 230 m², BLIIIDA), 2 CTA (`/nous-rejoindre/` et `#tarifs`), libellés des 4 tuiles. Photo : `uploads/2020/05/20200524_115733.jpg`.
- `reviews.php` : titre ; le shortcode `[trustindex no-registration=google]` est réutilisé tel quel.
- `features.php` : les 8 atouts (titres, textes, icônes SVG de `inc/icons.php`).
- `gallery.php` : 6 images par ID de média (22624, 22645, 22654, 22646, 22639, 22647) et leurs textes alternatifs.
- `pricing.php` : 4 offres ; les prix sont LUS dans les produits WooCommerce 35567, 35572, 35578, 35576 (repli sur 80 € / 60 € si le produit est absent ou non publié). Libellés (« Accès illimité 7/7 », etc.) et note « tarif réduit » en dur. Les boutons mènent à `/nous-rejoindre/` (comme avant).
- `stats.php` : phrases dynamiques (API `/cowo/v1/stats`, via `rest_url`).
- `cta.php` : bandeau final.
- `footer.php` : adresse (7 avenue de Blida, 57000 Metz), e-mail `contact@coworking-metz.fr`, URLs Facebook / Instagram / X (reprises du contenu du footer Liquid, CPT `liquid-footer` ID 81), mentions de copyright.
- `header.php` : libellé et cible du CTA (`/nous-rejoindre/`), pied du panneau mobile.
- Texte de la page 22465 abandonné : bloc « Au Poulailler, tous nos coworkers s'engagent à » (désactivé dans l'ancienne page), témoignages (désactivés ; remplacés par les avis Google), compteur « Depuis 2014 ».

Menu principal actuel : Accueil, Tarifs (`/#tarifs`), Nous rejoindre (lien externe `rejoindre.coworking-metz.fr`), Boutique, Mon Compte. « Mon Compte » est masqué dans la navigation (il a son bouton) ; pas de sous-menu ni de méga-menu dans ce menu (dropdown simple prévu si ajout).

## 4. Compatibilité des pages existantes (phase 1)

Shortcodes de repli (`vc_row`, `vc_column`, `*_inner`, `vc_column_text`, `vc_empty_space`, `vc_separator`, `vc_btn`, `vc_accordion(_tab)`, `ld_fancy_heading`, `ld_section_title`, `ld_spacer`, `ld_icon_box`, `ld_media(_element)`, `ld_images_group_*`, `ld_carousel*`, `ld_testimonial`, `ld_price_table`, `ld_counter`, `ld_google_map`, `ld_social_icons`, `ld_custom_menu`, `ld_modal_window`, `ld_button`, `vc_raw_js/html` ignorés). Un filtre retire tout `vc_*` / `ld_*` restant ainsi que `[bookmify_app_alpha]` (plugin absent). Les blocs `disable_element="yes"` sont masqués comme dans WPBakery. Mises en page, fonds, animations, parallaxe : perdus (c'est le but de la phase 2).

Points d'arbitrage contenu : page « Nous rejoindre » (images décoratives en parallaxe, modale de rendez-vous Bookmify absente, boutons `#ouvrir-calendly` / `#ouvrir-brevo` qui dépendent de scripts du mu-plugin), page « Partenaire », « Contact » (carte Google Maps remplacée par un lien), page de l'ancienne accueil 22465 (redirigée en 301 vers `/`).

## 5. Mon compte : à reprendre en phase 4 (non porté)

Gabarits WooCommerce d'ave-child (affichage + logique) : `dashboard.php` (appelle `api_user_balance()`), `downloads.php` (« Mes présences », `api_coworker_presences()`), `payment-methods.php` (abonnements, `api_purchase_start_stop_abo()`), `form-edit-account.php` (section masquée pour les nomades), `my-account.php` (identique au cœur WooCommerce). Seuls les quatre premiers sont servis par la passerelle `wc-templates.php` pour que Mon compte garde son contenu ; elle s'efface dès que le thème fournit son propre gabarit. Autres sources visuelles à reprendre : `js/compte.js` (attribut `data-edit-password`), classes `.tickets-status`, `.my-account-*`, tableaux `.table-left`. La page de connexion (`mu-plugins/templates/login-page.php`) est indépendante du thème et inchangée (vérifié).

## 6. Divers à connaître

- Anomalies préexistantes non traitées : `/api-json-wp/cowo/v1/coworkers_now` renvoie une erreur critique sur le dev (API « tickets » bloquée en dev) ; `plugins/og.php` met le contenu brut (avec shortcodes) dans `meta description` des articles : y appliquer `strip_shortcodes()` serait utile (aussi vrai en prod).
- Les styles de blocs Gutenberg sont retirés (contenu classique). Police Poppins via Google Fonts (preconnect), éventuelle auto-hébergement à voir côté RGPD.
- Le consentement : lien « Consentement RGPD » appelle `window.Sddan.cmp.displayUI()` (chargé par le script Cloudflare `cf.js`), comme le shortcode `[phpcode slug="rgpd-consent"]`.
- Section Tarifs de l'accueil : seuls les pleins tarifs sont affichés par défaut ; un bouton (`template-parts/home/pricing.php`, `components.css`, `theme.js`) déplie les tarifs réduits. Changement purement thème, rien côté base.

## 7. Phase 2A : kit de composants, gabarits de contenu, pages texte

Nouveaux fichiers du thème : `inc/shortcodes.php` (kit `[cw_*]`), `inc/content-pages.php` (variantes long / short / plain, extraits, partage, meta), `inc/markdown-pages.php` (pages issues de GitHub), `template-parts/page-{long,short,plain}.php`, `assets/css/content.css`, `assets/js/content.js`, `STYLEGUIDE.md`, `migrations/phase2a-pages.php` (+ `migrations/backup/`). Modifiés (sauvegardes `~/<fichier>.bak-p2a-202611262259`) : `functions.php` (requires, enqueue de `content.css`/`content.js`, chargement automatique des `assets/css/pages-*.css`), `page.php`, `single.php`, `template-parts/page-head.php`, `template-parts/loop.php`. Aucun fichier du mu-plugin modifié.

### 7.1 DÉCOUVERTE IMPORTANTE : 3 pages viennent de GitHub, pas de la base
`reglement-interieur`, `faq` et `mentions-legales` ont l'option ACF « importer_depuis_github » : leur texte affiché est le Markdown du dépôt `coworking-metz/Documents` (filtre `mu-plugins/plugins/acf.php`), jamais le `post_content`. Le `post_content` de ces 3 pages en base est obsolète et DIFFÉRENT du texte affiché (ex. mentions légales : hébergeur O2SWITCH en base, OVH sur GitHub et en prod ; FAQ : 17 questions en base d'un autre libellé que le Markdown). Décision : ces pages ne sont PAS converties en base ; elles sont mises en forme au rendu (accordéon + recherche pour la FAQ, cartes numérotées / encarts règle / sommaire latéral pour le règlement). La source de vérité reste GitHub. Ce rendu fait une requête HTTP vers GitHub à chaque affichage, sans cache (lenteur et fragilité) : à arbitrer.

### 7.2 Changements de base à rejouer en prod (après accord)
Commande : `wp --path=<site> eval-file wp-content/themes/coworking/migrations/phase2a-pages.php [dry-run|apply|restore] [slug,slug]`. Rejouable : une page déjà convertie (marqueur `<!-- cw-phase2a -->`) est ignorée ; l'original est sauvegardé octet pour octet dans `migrations/backup/<ID>-<slug>.orig.txt` ; la conversion est refusée si les mots, liens ou images diffèrent de l'original ; écriture directe en base (pas de kses, `post_modified` conservé, pas de révision, `clean_post_cache` seulement).

| Page (ID dev) | Changement de `post_content` |
|---|---|
| `donnees` (36350) | h4 numérotés => h2 ; `[cw_toc]` ; ligne « Dernière mise à jour » en `<p class="cw-meta">` ; `[phpcode slug="rgpd-consent"]` conservé |
| `comment-desactiver-les-adresses-mac-aleatoires` (36170) | 5 listes imbriquées / mélangées => 5 `[cw_steps]` (Android : puces + liste numérotée fusionnées en 5 étapes) ; classes Liquid (`titre-24`, `bordure`…) retirées ; `[cw_toc]` |
| `imprimante` (37383) | accroche en `[cw_intro]` ; photo en `[cw_figure]` ; blocs nom/IP et Wi-Fi en `[cw_callout]` ; listes numérotées et procédure de scan en `[cw_steps]` ; liste de dépannage aplatie ; ancres `#imprimer` `#scanner` conservées ; `[cw_toc levels="2-3"]` |
| `accueil-nomades` (36446) | salutation `[phpcode slug="current-username"]` conservée ; 4 blocs h4 => `[cw_section tone="cream" title=…]` ; `<hr>` et `div.cl-preview-section` retirés ; note « * » en `cw-note` |
| `application-compagnon-coworking` (28542) | accroche en `[cw_intro]` ; bouton en `[cw_buttons]` ; images en `[cw_figure]` ; mention « réservée aux coworkers » en callout ; liste en `cw-list--check` ; badges des stores (ancre `#telecharger`) ; QR ; l'ordre des blocs change (accroche en tête) |
| `annuaire-des-competences` (37580) | h1 « Annuaire des compétences du coworking » retiré (doublon du titre) ; 1er paragraphe en `[cw_intro]`, 2e en callout |

Fidélité : texte identique mot pour mot (contrôle intégré au script) sauf le h1 de l'annuaire. Non touchées : `print` (déjà simple, rendu par le kit tel quel), `election-ca` (`[phpcode slug=ag-candidats]` : sortie dynamique à balisage Liquid, stylée par `content.css`), pages exclues. Restauration testée sur `accueil-nomades` (restauré = identique à `wp post get`, puis reconverti) ; 2e rejeu complet : aucun changement.
Les URL d'images et de liens (hôte du dev compris) sont conservées telles quelles : en prod elles auront l'hôte de la prod si la base est celle de la prod.

### 7.3 Pages laissées telles quelles
Pages exclues (nous-rejoindre, partenaire, contact, boutique, panier, commande, mon-compte, blog, accueil) restent en variante `plain` tant qu'elles contiennent `[vc_*]` / `[ld_*]`. CPT `faq` (20 posts) et `ufaq` (5) : non enregistrés (plus de plugin), non utilisés par aucune page ni shortcode : candidats à suppression.

### 7.4 Nettoyage Liquid côté mu-plugin : à supprimer APRÈS arbitrage (rien supprimé)
Déjà retirés du rendu par le thème (`wp_dequeue_style`) : `css/front/theme.css` (2,6 Ko, 8 sélecteurs Liquid), `css/front/header.css`, `css/front/content.css` (seul `img.bordure` y servait : repris dans `content.css` du thème), `css/front/faq/faq.css`, `css/front/reglement-interieur/reglement-interieur.css`. Proposés à la suppression : ces 5 fichiers + les `wp_dequeue_style` correspondants dans `functions.php`.
Encore chargés (sains, pas de sélecteurs Liquid) : `colonnes/colonnes.css`, `mon-compte/mon-compte.css|js`, `notifications/*`, `css/front/calendrier.css`, `js/front/devices.js`, `brevo*`. Contiennent encore du Liquid : `css/front/boutique/boutique.css` (5 sélecteurs, phase 3), `plugins/residents-blida.php`, `plugins/woocommerce/conseil-formule.php` (CSS en ligne `.vc_row` / `.ld-*`), `mu-plugins/js/acf.js` (`liquid_one_opt`, admin), `includes/theme-compat-builder.inc.php` + `features/compat-builder/` (à supprimer quand plus aucune page ne contient `vc_*` / `ld_*`).
Hors mu-plugin mais encore chargé sur toutes les pages : plugin `epic-news-element` (jegicon.css, font-awesome.css, style.min.css, script.min.js, CSS dynamique `jeg_dynamic_css`) : à désactiver ; `wc-blocks.css` et `upe-blocks.css` (WooCommerce / Stripe) chargés partout : à restreindre en phase 3.
Anomalie préexistante contournée côté thème : `plugins/og.php` met `post_content` brut (avec `[vc_row]…`) dans `<meta description>` des articles ; `wp_head` priorité 0 du thème le remplace par un extrait propre (à retirer quand og.php utilisera `strip_shortcodes()`).

### 7.5 Questions pour le client
1. Garder GitHub comme source du règlement, de la FAQ et des mentions légales (recommandé : versionné, relu par le CA), ou rapatrier en base ? Mettre en cache le fetch ?
2. Contenus obsolètes ou contradictoires repérés (non modifiés) : FAQ (Markdown) : coquilles (« decoworking », « coworke », « mon anima ») ; texte de la FAQ en base mentionnant l'imprimante BROTHER MFC-9330CDW (la page imprimante parle de DCP-L3560CDW) ; horaires 7h-23h (FAQ) vs 8h-18h (accueil nomades, article blog 9h-18h) ; grille tarifaire du règlement en base (60 €) vs offres de l'accueil ; mentions légales : hébergeur en base (O2SWITCH) différent de GitHub/prod (OVH).
3. Titres de FAQ : sentence case (actuel, issu du Markdown).
4. `annuaire-des-competences` : la page ne contient AUCUNE liste dynamique (`get_annuaire_users()` n'est appelée nulle part ; seul le formulaire d'inscription existe dans Mon compte) : l'annuaire est-il à (re)construire ?
5. Ouverture des pages à public restreint (`print`, `accueil-nomades`, annuaire sont derrière connexion en prod, 302) : inchangé.


## Phase 2B : pages « vitrine » (dev uniquement)

Script rejouable : `migrations/phase2b-pages.php` (`dry-run` | `apply` | `restore`, 2e argument = slugs). Originaux sauvegardés dans `migrations/backup/<ID>-<slug>.orig.txt`. Marqueur `<!-- cw-phase2b -->` (idempotent). Garde-fou : les mots perdus/ajoutés doivent être exactement ceux déclarés dans le script ; tous les liens et images d'origine doivent subsister (sauf blocs jamais affichés) ; aucun `[vc_`, `[ld_`, `[phpcode`, `[bookmify` ne doit rester.

Fichiers : `template-parts/page-landing.php` (gabarit), `assets/css/pages-landing.css` (auto-chargé), `inc/content-pages.php` (variante `landing` forcée par slug, sans méta en base), `inc/shortcodes.php` (cw_hero, cw_photos, cw_visites, `rdv="yes"`, `iconimg`, `alt`, `<p>` retiré autour d'un `[cw_figure]`), `content.css` (photos, illustrations, visites), STYLEGUIDE.md.

| Page (ID) | Changement en base dev | Écarts de texte |
|---|---|---|
| nous-rejoindre (24119) | 13,5 Ko => 3,4 Ko : hero, bandeau de 3 photos, 3 cartes de règles, section « Comment nous rejoindre ? » (phrase des visites dynamique, 3 étapes, bouton, avertissement), bandeau règlement intérieur | Aucun mot perdu. Ajoutés (libellés) : bouton « Comment nous rejoindre ? » (ancre), bouton « Règlement intérieur », « Je prends rendez-vous ! » répété sur 2 boutons. Retirés : `[bookmify_app_alpha]` (plugin absent, texte brut aussi en prod) et sa fenêtre modale ; bloc masqué `disable_element` (« Mise à jour du 06/05/2023 », « Victimes de notre succès ! », bouton « Être alerté » forms.gle, lien `#ouvrir-calendly`), jamais affiché. Ordre : le paragraphe « règlement intérieur » passe en fin de page. CTA : toujours https://rejoindre.coworking-metz.fr/ (bouton) |
| partenaire (35688) | 3,6 Ko => 3,5 Ko : hero + bouton, logo, 3 cartes, paragraphe final | « l'asociation » corrigé en « l'association » ; alt « coutre durée » corrigé en « courte durée » |
| contact (35634) | 0,9 Ko => 1,5 Ko : hero (phrase d'origine, liens mailto et `#ouvrir-brevo` conservés + 2 boutons), cartes téléphone / rejoindre, « Venir nous voir » (adresse + plan lié à Google Maps) | Ajoutés (libellés) : « Envoyer un e-mail », « Ouvrir le chat », « Par téléphone », « Nous rejoindre », « Venir nous voir ». Le plan est référencé par son URL et non par sa classe wp-image-28633 ; alt ajouté |

À arbitrer avant la prod : (1) les liens vers le règlement intérieur dans nous-rejoindre ont l'hôte du dev codé dans le contenu d'origine (https://dev.coworking-metz.fr/reglement-interieur/), à reprendre à l'identique ou à rendre relatifs lors du rejeu en prod ; idem l'URL du plan de contact ; (2) suppression de `[bookmify_app_alpha]` et du bloc masqué « Être alerté » ; (3) les images de la page partenaire sont chargées depuis now-coworking.com (inchangé) ; (4) le shortcode `[phpcode]` n'est plus utilisé par ces pages (remplacé par `[cw_visites]` et `rdv="yes"`, mêmes sources de données).

CPT : `equipe` (19 publiés) est `public` mais non `publicly_queryable`, sans archive : `/equipe/` et `/equipe/<slug>/` renvoient 404, aucune vue front ; il sert uniquement à l'espace Mon compte (phpcode equipe-gestion, phases 3-4). `portfolio`, `tshowcase`, `modernteammembers` ne sont plus enregistrés (extensions absentes) : 9 / 61 / 10 posts orphelins en base, aucune page front, aucun lien ni menu. Aucun gabarit à créer.

## Phase 3B : panier, commande, confirmation (dev uniquement)

### Fichiers ajoutés (aucun fichier existant du thème modifié, sauf `functions.php` : 1 ligne `require_once` de `inc/checkout.php`)
- `inc/checkout.php` : filtre du message « connexion requise » (texte sous le formulaire de connexion de la commande). Rien de métier.
- `assets/css/pages-checkout.css` (auto-chargé) : panier, commande, confirmation, état vide, connexion requise. S'appuie sur la base de `woocommerce.css` (phase 3A).
- `woocommerce/cart/cart.php` (7.9.0), `cart-empty.php` (7.0.1) : 2 colonnes (articles / récapitulatif collant), coupon + mise à jour regroupés, état vide soigné.
- `woocommerce/checkout/form-checkout.php` (9.4.0) : 2 colonnes (coordonnées / récapitulatif collant), message « connexion requise » ; `form-login.php` (3.8.0) : si la commande invité est désactivée (cas actuel), formulaire de connexion affiché directement dans une carte au lieu du bandeau repliable ; `payment.php` (9.8.0) : état « aucun moyen de paiement » (`.cw-nopay`, bouton Commander atténué), mention « Connexion sécurisée (HTTPS) » ; `thankyou.php` (8.1.0) : en-tête « Commande reçue, merci ! ».
- Volontairement NON surchargés (stylés en CSS seul, donc jamais obsolètes) : `cart-totals`, `form-billing`, `form-shipping`, `review-order`, `terms`, `form-coupon`, `form-pay`, `order-receipt`, `order-details*`, `order-received`.
- Les en-têtes `@version` des 7 gabarits sont identiques à ceux de WooCommerce 9.9.4 (contrôle `WC_Admin_Status::scan_template_files` : aucun obsolète).
- Aucun JS ajouté (pas de `checkout.js`). La quantité −/+ du panier vient de `assets/js/woocommerce.js` (phase 3A).

### Hooks et mu-plugins dont dépend le rendu (tous conservés dans les gabarits)
- Champs ajoutés après la facturation : `woocommerce_after_checkout_billing_form` (date de naissance : `plugins/anniversaire.php` ; statut juridique et type d'activité : `plugins/woocommerce/champs-pros.php`, connectés uniquement), `woocommerce_checkout_process`, `woocommerce_checkout_update_order_meta`. `form-billing.php` n'est pas surchargé : ces champs restent rendus par WooCommerce.
- « Email du coworker » : il n'existe PAS de champ visible. La méta `coworker_email` est écrite par `features/metier/hooks.php` (`woocommerce_checkout_update_order_meta`) à partir de `user_login` de la personne connectée : rien à afficher, rien changé. À rapprocher du besoin « champ présent » de la demande : à confirmer avec le client.
- Conditions : `woocommerce-checkout-terms-conditions-popup` s'appuie sur `.form-row` / `.woocommerce-terms-and-conditions-checkbox-text`, `input#terms` (via `updated_checkout`) et `woocommerce_review_order_before_submit` : `terms.php` et `payment.php` conservent ce balisage ; la popup reste le rendu du plugin.
- `residents-blida.php`, `tarifs-reduits.php`, `coupons.php` : hooks sur `woocommerce_add_to_cart_validation`, `woocommerce_check_cart_items`, `woocommerce_coupon_is_valid` : messages par `wc_add_notice`, affichés par les notices de la phase 3A (la liste d'erreurs `ul.woocommerce-error` a un `padding-left` rétabli dans `pages-checkout.css` car `.entry-content ul` l'écrasait : à corriger à la source dans `woocommerce.css` si possible).
- Confirmation : hooks `woocommerce_before_thankyou`, `woocommerce_thankyou_{passerelle}`, `woocommerce_thankyou` (Stripe, virement), `woocommerce_order_details_*` (TM Extra Product Options), actions de commande ajoutées par PDF Invoices (`woocommerce_my_account_my_orders_actions` : bouton facture, affiché dans la table du détail) : conservés.
- `mu-plugins/plugins/woocommerce/virement-en-attente.php` (rappel IBAN sur « voir la commande ») : style `.woocommerce-order-bacs-reminder` prévu dans `pages-checkout.css`.
- `dev-safety.php` vide les passerelles sur le dev : la liste de paiement est vide ici, d'où l'état `.cw-nopay`. Les styles de la liste (radio, `payment_box`) ont été vus avec la passerelle virement forcée via un mu-plugin de test (supprimé).

### À retester en prod (non vérifiable sur le dev)
- Paiement réel Stripe (champ carte, 3-D Secure, `payment_box` Stripe, boutons Apple/Google Pay éventuels de l'Express Checkout, qui ont leur propre CSS) et retour sur la confirmation ; commande par virement (IBAN, rappel).
- Mails de commande (aucun mail testé), facture PDF (bouton de la confirmation et de Mon compte), webhooks.
- Checkout connecté : champs date de naissance / statut juridique / type d'activité (rendus par les mu-plugins, jamais vus dans cette phase car le test s'est fait en invité), validation et affichage des erreurs en AJAX, mise à jour des totaux (`update_order_review`), popup des conditions, pays/état (select2).
- Confirmation réelle (`order-received`) : rendue seulement par un objet commande fictif en mémoire ; page `form-pay` (`/commande/order-pay/…`) non rendue (CSS seul).
- Un produit variable du panier de test affichait « €0.00 » en colonne Prix (le sous-total est correct, 30,00 €) : comportement existant du filtre de prix du panier (mu-plugin `name-your-price.php`/TM EPO ?), non traité ici.

### Points d'arbitrage
1. Pas de champ « email du coworker » visible (voir ci-dessus).
2. Commande invité désactivée (`woocommerce_enable_guest_checkout=no`) : un visiteur déconnecté voit la carte de connexion (avec le lien magique du plugin `wp-login-link`). Le formulaire de connexion de WooCommerce est utilisé (pas la page `login-page.php` du mu-plugin) et renvoie vers la commande.
3. Textes ajoutés (français, domaine `coworking`) : « Votre panier est vide… », « Commande reçue, merci ! », « Connexion sécurisée (HTTPS). », « Une question avant de régler ? Écrivez-nous » (lien `/contact/`), « Retrouver mes commandes dans mon compte ». Rien d'inventé sur les moyens de paiement ni les délais.
4. Le panier vide sur `/commande/` redirige vers `/panier/` (comportement WooCommerce) : l'état vide est donc celui du panier.
5. Livraison : aucune ligne de livraison n'apparaît dans les totaux du panier de test (produit simple + précommande de hoodie). Si des produits physiques doivent être expédiés, le calcul de livraison n'a pas été revu ni testé (gabarits de livraison de WooCommerce non surchargés).
6. Mon compte (phase 4) : les styles de `.woocommerce-order-details`, `.woocommerce-customer-details` et `table.order_details` de `pages-checkout.css` s'appliquent aussi à « Voir la commande » ; à reprendre ou conserver en phase 4.


## Phase 3 (partie A) : base WooCommerce, boutique, catégories, fiche produit (dev uniquement)

Fichiers : `assets/css/woocommerce.css` (base), `assets/css/pages-shop.css`, `assets/js/woocommerce.js` (boutons − / + de la quantité), `inc/woocommerce.php` (retrait des CSS WooCommerce par défaut, fil d'Ariane, pastilles de catégories, hooks de cartes), `functions.php` (ordre de chargement : base avant `pages-*.css`, JS), `woocommerce/archive-product.php` (8.6.0), `woocommerce/content-product.php` (9.4.0), `woocommerce/content-single-product.php` (3.6.0), `page-la-boutique.php`, `migrations/phase3-pages.php`. Mode d'emploi du kit : `STYLEGUIDE.md`, section « Base WooCommerce ».

Décision : `woocommerce-layout`, `-smallscreen`, `-general` et `brands` ne sont plus chargés (sauf sur « Mon compte », jusqu'à la phase 4 : filtre `cw_wc_default_css`). `select2`, `photoswipe`, `wc-blocks-style` et les CSS des plugins (TM EPO, Stripe, PDF Invoices…) restent chargés.

### Changement de base à rejouer en prod (après accord)
`wp eval-file wp-content/themes/coworking/migrations/phase3-pages.php dry-run | apply | restore` : page `la-boutique` (ID 23608 en dev, retrouvée par slug) : 1588 => 947 octets, 5 sections `[cw_section]` + les 5 `[product_category]` à l'identique (mêmes catégories, `per_page`, `columns`, tri), `[phpcode slug=api_user_balance_app]` conservé, 14 mots avant / 14 après (aucun écart de texte). Original : `migrations/backup/23608-la-boutique.orig.txt`. La page `boutique` (ID 4, vide) n'est pas modifiée : la page shop est rendue par `archive-product.php`.

### Boutique « sidebar + vitrine » (variante 3, choisie par le client) : dev uniquement
Fichiers : `inc/shop-vitrine.php` (nouveau : composants `cw_shop_sidebar`, `cw_shop_card`, `cw_shop_page_model`, `cw_shop_featured_product`, `cw_shop_reduced_tile`), `assets/js/shop-vitrine.js` (nouveau : filtrage instantané), `page-la-boutique.php`, `woocommerce/archive-product.php`, `woocommerce/content-product.php`, `assets/css/pages-shop.css` (cartes, colonne latérale, barre mobile ; les pastilles `.cw-chip` / `.cw-shop__cats` et les sections `.cw-sec` de la boutique sont supprimées), `functions.php` (un `require_once`). `cw_shop_category_nav()` (inc/woocommerce.php) n'est plus appelée (laissée en place).

Ce qui a changé :
- **Hauteur** (page entière, header et pied de page compris) : `la-boutique` 3968 px => ~1600 px à 1440 de large, 6338 px => ~2930 px à 390 ; `/boutique/` 2532 => ~1620 px, 6192 => ~2610 px.
- Colonne latérale collante à gauche (titre h1, recherche, catégories avec compteurs, rappel « Tarif réduit ? »), grille de 3 colonnes (2 sous 1100 px) de cartes compactes, carte large « Formule phare » (Abonnement 30 jours), tuile sombre « tarif réduit » en dernière case. Sous 860 px la colonne devient une barre collante sous le header (titre, recherche, pastilles de catégories qui défilent horizontalement).
- Filtrage JS natif : boutons `aria-pressed`, recherche instantanée, état annoncé (`role="status"`), état « aucun résultat » avec bouton « Tout afficher ». Sans JS : tous les produits restent affichés, les boutons de filtre sont masqués et la recherche passe par la recherche WooCommerce (`/?s=…&post_type=product`).
- Boutons d'ajout : vrais boutons WooCommerce (`do_action('woocommerce_after_shop_loop_item')` : AJAX, notices, « Choisir » des produits à options TM EPO conservé ; seul le libellé exact « Ajouter au panier » devient « Ajouter »). Produit non achetable (`is_purchasable` false : tarifs réduits, Bliiida tant que le compte n'est pas validé, rupture) : lien « Voir la fiche » + badge « Sur justificatif » / « Résident-e-s Bliiida ». `tarifs-reduits.php` et `residents-blida.php` ne sont pas modifiés.
- Résident-e Bliiida (`cw-resident-blida`) : pas de carte vedette, leur carnet en premier, carnets / abonnements standard et tarifs réduits atténués et `inert` (équivalent de l'ancien comportement par sections). Non testé en connecté (pas de compte de test).
- Tout lien « écrire à l'association » de ces gabarits pointe vers `home_url('/contact/')` (jamais de `mailto:`).
- `/boutique/`, catégories et recherche : même colonne latérale (en liens, `aria-current="page"`) et mêmes cartes (via `content-product.php`, donc aussi les produits liés). Pas de carte vedette ni de tuile « tarif réduit » dans ces archives (pagination, ordre libre).

Ce qui dépend de la structure de contenu de la page `la-boutique` (aucune modification en base, `phase3-pages.php` inchangé) : le gabarit lit `post_content`. Chaque `[cw_section title="…"]` contenant un `[product_category category="…" per_page orderby order]` devient une catégorie de la colonne (libellé = `title`, ordre = ordre de la page, compteur = produits visibles) ; un produit présent dans plusieurs sections n'apparaît que dans la première. Le texte hors sections (`[phpcode slug=api_user_balance_app]`, solde membre, + bloc `conseil-formule` du mu-plugin via `the_content`) est rendu au-dessus de la vitrine ; ses styles (`solde-membre.css`, `conseil-formule.css` des mu-plugins, surcharges `.cw-shoppage .solde-membre*` du thème) sont conservés. Sans section exploitable, repli sur l'ancien rendu (`the_content()`).
Repères par SLUG de catégorie (constantes de `inc/shop-vitrine.php`, filtrables) : `CW_SHOP_FEATURED_CAT = 'abonnements'` (la carte large est le premier produit achetable de cette catégorie dans l'ordre de la page : Abonnement 30 jours ; filtres `cw_shop_featured_cat` / `cw_shop_featured_product`), `CW_SHOP_REDUCED_CAT = 'tarifs-reduits'` (badge, tuile sombre posée dans le filtre de la section qui contient ces produits, prix « dès » = minimum), `CW_SHOP_BLIIDA_CAT = 'residents-blida'`. La tuile et le rappel latéral sont masqués pour un compte déjà validé en tarif réduit.

Décision sur les images : les cartes n'utilisent PAS `woocommerce_thumbnail` (300x300, recadrée de force en carré par le réglage `woocommerce_thumbnail_cropping` = 1:1, ce qui tronquait « Carte adhérent » 500x318 : « RTE ADHÉRENT », « le poulaille »). Elles utilisent la taille `medium` (750 max, ratio conservé, sans recadrage ; l'image d'adhésion, plus petite, est servie en taille d'origine) avec `srcset` / `sizes`, affichée en `object-fit: contain` dans un cadre de hauteur fixe (112 px, 96 px sur mobile). Réglage WooCommerce en base inchangé. Taille filtrable : `cw_shop_card_image_size`. Le filtre `single_product_archive_thumbnail_size` de `residents-blida.php` (taille `full` pour l'adhésion) n'a plus d'effet sur les cartes du thème (sans conséquence).

### Cartes produit design B « vignette teintée » (choisi par le client, 2026-11-27) : dev uniquement
Remplace les cartes compactes de la variante 3. Une seule fonction de carte, `cw_shop_card()` (`inc/shop-vitrine.php`), utilisée par `la-boutique`, les catégories, la recherche et les produits liés (via `content-product.php`) ; styles dans `assets/css/pages-shop.css` (classes `.cw-card*`).
- Grille de 4 colonnes (3 sous 1100 px, 2 sous 860 px). Bandeau 3:2 teinté (léger dégradé `--t1` / `--t2` posé en style en ligne par `cw_shop_card_tint()`, couleur selon la catégorie WooCommerce ; table filtrable `cw_shop_card_tints`), image `medium` + `srcset` en `object-fit: contain` (jamais `woocommerce_thumbnail`), badge posé sur l'image, titre, puis prix + bouton compact sur une ligne. Mobile : bouton rond 40 px (icône + / flèche, texte masqué, `aria-label` WooCommerce « Ajouter au panier : "…" » ou « Voir la fiche : … »). La carte vedette « Formule phare » (2 colonnes) et la tuile sombre « tarif réduit » gardent un bouton à texte.
- Hauteur à 1440 / 390 : grille 947 => 747 px / 1706 => 1332 px ; page `la-boutique` entière 1615 => 1415 px / 2927 => 2553 px.
- **Libellés des badges** : fonction `cw_shop_badge_labels()` dans `inc/shop-vitrine.php` (l. 44 et 45 : `'tarifs-reduits' => 'Sur justificatif'`, `'residents-blida' => 'Résident-e-s Bliiida'` : une ligne par libellé ; aussi filtrable par `cw_shop_badge_labels`). Le badge passe à la ligne si le libellé est long (testé avec « Étudiants & demandeurs d'emploi » : 2 lignes, sans débordement, desktop et mobile). Texte actuel conservé : « Sur justificatif » (nouveau libellé à choisir par le client).
- Page de maquettes `boutique-cartes.php` supprimée du dev (sauvegarde dans `~/boutique-cartes.php.bak-cartesB-*`).
- Note : l'option WooCommerce `woocommerce_enable_ajax_add_to_cart` est à « no » sur le dev : le bouton d'ajout fonctionne en lien classique (`?add-to-cart=ID`, rechargement), comme avant ; réglage inchangé.

### 3A.1 Nettoyage Liquid boutique côté mu-plugins : à arbitrer, RIEN supprimé
- `mu-plugins/css/front/boutique/boutique.css` : devient entièrement inutile. `.product-template-default / .page-la-boutique .titlebar*` : sélecteurs Liquid sans effet ; `.tm-extra-product-options .tc-cell.tm-description` (encart gris + « ⓘ ») : repris, aux couleurs du thème, dans `woocommerce.css` ; `.summary.entry-summary.ld-product-summary:has(.custom-price-field) …` : la classe Liquid `ld-product-summary` n'existe plus, équivalent dans `pages-shop.css` (`.cw-single__summary:has(.custom-price-field)`) ; `.custom-price-field` : repris dans `woocommerce.css`. Le bloc `.products { .product.cat-nouveaux-tarifs-2024 … }` est déjà commenté. À vérifier avant suppression : un produit utilisant `.custom-price-field` (aucun produit du dev ne l'affiche).
- `mu-plugins/css/front/boutique/conseil-formule.css` et `solde-membre.css` : fonctionnels, conservés. Le thème les redessine par-dessus (`.cw-shoppage .conseil-formule*`, `.cw-shoppage .solde-membre*` dans `pages-shop.css`) ; pour nettoyer : reporter ces couleurs / rayons (jetons du thème) dans ces deux fichiers puis retirer les surcharges du thème. `solde-membre.css` utilise la variable Liquid `--couleur-principale-alt` (repli teal #146d71). Le conteneur `<div class="ld-container container conseil-formule-conteneur">` de `conseil-formule.php` (l. 618) : les classes `ld-container container` ne servent plus (le thème place le bloc dans la page `la-boutique`), seul `conseil-formule-conteneur` est stylé.
- `mu-plugins/plugins/residents-blida.php` : (1) le `add_action('wp_head')` « Page boutique » (l. ~115-164, règles `main.content`, `section.vc_row`, `.ld-sp-info`) ne cible plus rien depuis la conversion : équivalent dans le thème (classe de body `cw-resident-blida` posée par `inc/woocommerce.php`, règles `.cw-resident-blida .cw-shoppage …` : sections Tickets / Abos et Tarifs réduits atténuées et réduites, section résident-e en tête) ; bloc à supprimer. (2) le second `wp_head` (`li.product.post-<ADHESION> .ld-sp-img img { object-fit: contain }`) : classe Liquid `.ld-sp-img`, inutile (toutes les cartes du thème sont en `object-fit: contain`) ; bloc à supprimer, le filtre `single_product_archive_thumbnail_size` reste utile. (3) Le message de la fiche produit (`woocommerce_single_product_summary`, priorité 19) porte un `style` en ligne (#e9b142, texte blanc) : le thème le surcharge (`.cw-single .summary > div[style*="e9b142"]`, avec `!important`). Recommandé : remplacer le style en ligne par une classe (ex. `cw-notice`) puis supprimer la surcharge. Même point pour `tarifs-reduits.php` (même `$baseStyle`).
- `mu-plugins/plugins/tarifs-reduits.php` : logique intacte (filtres `woocommerce_add_to_cart_validation` / `woocommerce_is_purchasable`) ; seul le style en ligne ci-dessus est à reprendre.
- `mu-plugins/plugins/woocommerce/conseil-formule.php` : le filtre `the_content` (priorité 9, `is_page('la-boutique')`) est conservé tel quel et fonctionne avec `page-la-boutique.php`. Rien à changer.
- `mu-plugins/js/front/boutique/boutique.js` : ses sélecteurs (`.product-template-default`, `[name="quantity"]`, `.single_add_to_cart_button`, `#tm-extra-product-options`) existent toujours dans les nouveaux gabarits (les boutons − / + ne remplacent pas le champ).
- Plugins encore chargés sur les pages boutique qui n'ont plus d'utilité visible : `epic-news-element` (3 CSS + 1 JS), `pyp` (CSS + JS), `wc-blocks-style` (CSS des blocs WooCommerce, inutile en shortcodes ; à retirer par l'agent B / en phase 4 si le panier et la commande restent en shortcodes).

### 3A.2 Questions pour le client
1. Texte d'introduction de la boutique : « Abonnements, carnets de journées et autres produits du Poulailler. » (descriptif, tiré du catalogue). À remplacer par le vôtre ? (il s'édite dans le contenu de la page `boutique`, qui est affiché à la place s'il existe.)
2. Pastilles de catégories de la page `/boutique/` : toutes les catégories non vides sont listées (Abonnements, Abonnements / Tickets, Effort collectif, Nouveaux tarifs 2024, Résident-e-s Bliiida, Tarifs réduits, Tickets nomades). Garder cette liste (les doublons « Abonnements » / « Abonnements / Tickets » / « Nouveaux tarifs 2024 » prêtent à confusion), ou se limiter aux 5 catégories de `la-boutique` ?
3. Le menu « Boutique » pointe vers `/la-boutique/` (sections) ; `/boutique/` est la grille complète. Les deux restent-elles ?
4. Produit « Pré-commande hoodie » : « Date limite de commande : le vendredi 4 avril 2025 » est dans la description (dépassée), avec du style en ligne (encadré noir, texte rouge) ; à dépublier ou mettre à jour.
5. Les produits des catégories « Tarifs réduits » / « Résident-e-s Bliiida » restent visibles à tous (comportement actuel) avec le bouton « Lire la suite » : correct ?

## Retouches post-phase 3 (2026-11-27)

- **Logo** : SVG officiel (texte vectorisé, police Andalusia convertie en tracés) dans `assets/img/logo-poulailler.svg` (texte noir) et `logo-poulailler-blanc.svg` (texte blanc) ; « DEPUIS 2014 » en Montserrat Light calé sur la ligne « COWORKING METZ ». Google Fonts : `Montserrat:wght@300` ajouté. `cw_brand()` dans `inc/template-tags.php`.
- **Page de connexion** (mu-plugin `templates/login-page.php`) : même logo ; SVG dans `mu-plugins/templates/assets/`. **DÉJÀ APPLIQUÉ EN PROD** (fichier + SVG ; non commité dans le dépôt WordPress).
- **Menu du header** : l'entrée « Nous rejoindre » (lien perso vers rejoindre.coworking-metz.fr) est masquée par un filtre dans `inc/menus.php` (aucun changement en base). Le footer la garde.
- **Règle éditoriale** : inviter à écrire = lien vers `/contact/`, pas de `mailto:`. Messages de `mu-plugins/plugins/tarifs-reduits.php` et `residents-blida.php` modifiés sur le DEV seulement ; **à reporter en prod** (remplacer « contactez nous par mail à contact@… » par un lien `/contact/`).
- **Nous rejoindre** : pictos des 3 cartes de règles retirés (`migrations/phase2b-pages.php` + contenu dev).
- **Bug corrigé (phase 2A)** : le nettoyage de la meta description remplaçait `post_content` avant le rendu ; restauré à priorité maximale dans `inc/content-pages.php`.

## Phase 4 : « Mon compte » côté connecté (dev uniquement, 2026-11-27)

Direction « clair et chaleureux » : fond crème, cartes blanches arrondies, jaune #eab234, Poppins, champs 12 px. Rien n'est écrit en base, rien n'est modifié dans `mu-plugins/` (ni `features/metier/`, ni `dev-safety.php`). Sauvegardes des fichiers existants modifiés : `~/functions.php.bak-p4-202611271011`, `~/inc_woocommerce.php.bak-p4-202611271011`, `~/inc_icons.php.bak-p4-202611271011`, `~/MIGRATION.md.bak-p4-202611271011`.

### 4.1 Cartographie des écrans (connecté : Gilles, administrateur)
Menu = plugin YITH Customize My Account Page (option `yith_wcmap_endpoint`, 3 groupes). Les contenus « shortcode » sont des contenus d'endpoint YITH (options `yith_wcmap_endpoint_*`, `content_position = override`) qui appellent `[phpcode slug=…]` (mu-plugins/php-shortcodes/). Libellé = menu YITH ; le titre WooCommerce de certains écrans diffère (le thème affiche le libellé du menu).

| Écran (menu) | URL (/mon-compte/…) | Qui l'affiche | Rendu avant | Vérifié sur le dev |
|---|---|---|---|---|
| Mon tableau de bord | `/` | `woocommerce/myaccount/dashboard.php` (thème, ex-passerelle) ; `api_user_balance()` (metier/coworker-account/user-balance.php) ; hook `woocommerce_account_dashboard` | texte brut, colonne étroite | oui, vide (API tickets coupée) + maquette avec valeurs d'exemple |
| Mon profil | `modifier-compte/` | `form-edit-account.php` (thème) ; `isNomade()` ; hooks `woocommerce_edit_account_form(_fields)` (date de naissance) | formulaire WooCommerce brut | oui |
| Mes appareils | `appareils/` | contenu YITH `[phpcode slug=devices-gestion]` : php-shortcodes/devices-gestion.php + js/front/mon-compte/devices-form.js | HTTP 500 | **500 sur le dev, avant ET après** (voir ci-dessous) ; rendu vu sur maquette (vrai balisage, données factices) |
| Mon polaroïd | `polaroid/` | `[phpcode slug=polaroid-upload]` => `polaroid_upload()` (mu-plugins/polaroid/include.php) => `get_template_part('polaroid')` | **écran VIDE** (le gabarit `polaroid.php` vivait dans le thème parent `ave`) | oui (corrigé, voir 4.5) ; GET seulement, aucun envoi |
| Mon équipe | `equipe/` | `[phpcode slug=equipe-gestion]` (php-shortcodes/equipe-gestion.php) | tableau | HTML 200 ; **capture réelle non conservée** (liste de vrais membres) : maquette avec noms factices |
| Newsletter | `abonnement-newsletter/` | `[phpcode slug=formulaire-mailchimp]` (embed Mailchimp, feuille externe classic-061523.css) | police monospace, champs carrés | oui |
| Mes abonnements | `mes-abonnements/` (endpoint WooCommerce `payment-methods`) | `payment-methods.php` (thème) ; `api_purchase_start_stop_abo()` (metier/user-subscription.php) | titre « Moyens de paiement » | oui : message « momentanément indisponibles » (API coupée) ; le tableau n'a pas pu être vu avec des vraies lignes |
| Mes commandes | `commandes/` (+ pagination `commandes/page/N/`) | `orders.php` (thème, copie WooCommerce 9.5.0) ; actions de colonne (PDF Invoices : bouton « Facture ») | tableau rogné, boutons empilés | oui (liste) ; état « aucune commande » non vu (Gilles a des commandes) |
| Voir une commande | `voir-commande/ID/` | gabarits WooCommerce `view-order.php` + `order/order-details*.php` (non surchargés : habillés en CSS) | brut | oui (une commande de Gilles) |
| Statistiques | `presences/` (endpoint WooCommerce `downloads`) | `downloads.php` (thème) ; `api_coworker_presences()` (metier/user-presences.php) + chart-day-month.php (Chart.js via CDN jsDelivr) | titre « Téléchargements » | oui : graphiques VIDES (pas de présences) ; tableau « Décompte » non vu |
| Annuaires de compétences | `competences/` | `[phpcode slug=competences]` (formulaire ACF) | brut | oui |
| Contacts et infos | `informations-utiles/` | contenu HTML statique de l'option YITH (photos + téléphones de l'équipe) | — | HTML 200 ; capture non conservée (coordonnées de tiers) |
| Accès (Portail, Parking) | `acces/` | contenu statique YITH (visible rôles administrator / customer) | — | oui |
| Groupe Signal | `groupe-signal/` | contenu statique YITH | — | oui |
| Imprimer | `/print` (lien du menu, hors Mon compte) | page `print` + gabarit « Print PDF » du thème parent `ave` (`page-print.php`) | — | **à traiter** : la page répond 200 mais sans son gabarit (voir 4.5) |
| Adresses | `modifier-adresse/` | `my-address.php` (thème, copie 9.3.0) | cartes en vrac | oui |
| Modifier une adresse | `modifier-adresse/facturation/` (et `livraison/`) | `form-edit-address.php` WooCommerce (non surchargé : CSS) | brut | oui (facturation) |
| Ma trombine (hors menu) | `ma-trombine/` | endpoint YITH désactivé (pas de clé `active`) : affiche le tableau de bord | — | 200, identique au tableau de bord |
| Ajouter un moyen de paiement | `ajouter-methode-paiement/` | `form-add-payment-method.php` WooCommerce | — | 200 (message « uniquement pendant le paiement ») |
| Mot de passe perdu (connecté) | `mot-de-passe-perdu/` (lien « Création compte » du menu Admin) | `form-lost-password.php` WooCommerce | — | 200, carte blanche |

Écrans que je n'ai pas pu voir avec des données réelles : solde et nombre de tickets, abonnement (dates), adhésion à jour, jours coworkés / membre actif, bloc 11e journée selon `trustedUser`, états nomade et résident Blida, présences (graphiques et décompte), tableau des abonnements, appareils (500), équipe, commandes vides. Ils sont jugés sur une maquette hors thème.
**Appareils : HTTP 500 sur le dev, préexistant** : `devices-gestion.php` l. 44, `count($devices)` avec `$devices = null` (API appareils coupée sur le dev) => TypeError. Aucune ligne dans `debug.log` (erreur interceptée par WordPress). Correctif à prévoir côté mu-plugin (`$devices = getDevices() ?: [];`) ; je ne l'ai pas fait.

### 4.2 Fichiers ajoutés / modifiés
Ajoutés : `page-mon-compte.php`, `polaroid.php` (copie du parent), `inc/account.php`, `assets/css/pages-account.css`, `assets/js/account.js`, `woocommerce/myaccount/{my-account,dashboard,downloads,payment-methods,form-edit-account,orders,my-address}.php`.
Modifiés : `functions.php` (un `require_once`), `inc/woocommerce.php` (suppression de l'exception « Mon compte » : le filtre `cw_wc_default_css` reste, défaut `false`), `inc/icons.php` (7 icônes : ticket, repeat, idcard, activity, alert, info, logout).
Versions WooCommerce des gabarits (WC 9.9.4) : dashboard 4.4.0, downloads 7.8.0, payment-methods 8.9.0, form-edit-account 9.7.0, my-account 3.5.0, orders 9.5.0, my-address 9.3.0. `WC_Admin_Status::scan_template_files` : 16 surcharges dans le thème, **aucune obsolète**. La passerelle `features/metier/wc-templates.php` s'efface d'elle-même (les 4 gabarits métier sont maintenant dans le thème) ; elle n'est pas supprimée.
`php -l` OK sur tous les fichiers ; `node --check` OK.

### 4.3 Choix de conception
- **Page** : `page-mon-compte.php` (hiérarchie WordPress, slug `mon-compte`) affiche directement `[woocommerce_my_account]` : le contenu de la page en base (lignes `[vc_row]` + `[vc_raw_js]` devenu inopérant : il ne faisait que passer `.tickets-status p em` en rouge si négatif) n'est plus utilisé, rien n'est modifié en base. **Déconnecté** : le gabarit retombe sur le rendu d'avant (`page-{layout}`), et la page de connexion du mu-plugin (`templates/login-page.php`) est inchangée (vérifiée : 16 670 octets, aucune classe `cw-mc`). Largeur : conteneur du thème (1180 px) ; colonne de navigation 300 px + contenu, au lieu d'une colonne étroite au milieu d'un vide.
- **Menu : habillage CSS du menu YITH**, pas de remplacement. Raisons : le menu est produit par le plugin (groupes dépliables en jQuery `slideToggle` sur `style="display:none"`, ouverture automatique du groupe courant, filtres de visibilité par rôle) ; le remplacer dupliquerait cette logique et casserait les réglages YITH. Le markup `#my-account-menu` est conservé tel quel. `my-account.php` l'enveloppe (`do_action('woocommerce_account_navigation')`). Pas de `navigation.php` (WooCommerce le remplace par YITH, `woocommerce_account_navigation` retiré par le plugin).
- **Menu mobile (≤ 860 px)** : un bouton « Menu / section courante » (`.cw-mc__toggle`, `aria-expanded`, `aria-controls`) déplie le menu en accordéon (Échap le referme) ; sans JS le menu reste visible. Bureau : carte collante (`position: sticky`, défilement interne si trop haute). `account.js` ajoute `aria-current="page"` à l'entrée active et `aria-expanded` / `role="button"` aux ouvreurs de groupes (le lien `#` du plugin).
- **Préfixe CSS `cw-mc-`** (« mon compte ») : `cw-acc` est déjà pris par l'accordéon de `entry.css`, `cw-account` par le lien du header.
- **Tableau de bord** : `api_user_balance()` est appelée INCHANGÉE (sortie capturée par `ob_start`) puis découpée à l'affichage par `cw_account_balance_model()` (`inc/account.php`) : les 6 ou 7 paragraphes de sa sortie deviennent cartes Tickets / Abonnement / Adhésion / Activité, bloc « Dès votre 11ème journée » en pastilles (l'émoji 💪 est remplacé par une coche), notes en petits caractères, rappel dans la carte Tickets. Si la structure n'est pas reconnue (nombre de paragraphes différent de 6 ou 7), la sortie brute est affichée dans une carte : rien n'est perdu. Textes : tous ceux de la fonction ; ajoutés par le thème : « Bonjour <prénom> », les titres des cartes demandés (« Mes tickets », « Mon abonnement », « Adhésion <année> », « Mon activité »). Valeurs vides (`<em></em>`) : tiret « — » (à l'affichage seulement) ; espace parasite avant le point final et espace manquant dans « l'année2026 » corrigés ; styles en ligne (`#e9b142`) et `<center>` retirés ; classes `btn btn-solid …` du bouton nomade remplacées par `cw-btn cw-btn--primary`. États : adhésion « ok / jaune (résident Blida, détecté par la présence de `e9b142` dans le message) / rouge (`class="alerte"`) ; abonnement actif (vert) ; membre actif (vert / neutre) ; solde négatif en rouge.
- **Formulaire de profil** : mêmes champs, mêmes hooks, même condition `isNomade()` ; deux groupes en cartes (identité, mot de passe), grille 2 colonnes.
- **CSS WooCommerce par défaut retiré sur Mon compte** (exception supprimée) : `woocommerce-layout`, `-smallscreen`, `-general`, `brands-styles`. Retirés côté thème, connecté seulement, par `inc/account.php` : `ywcmap-frontend` (CSS du menu YITH ; `font-awesome` est conservé pour les icônes), `mon-compte` (CSS + JS du burger du mu-plugin), `front/mon-compte/avatar`. Gardés : `select2`, `front/mon-compte/form` (.form-error) et `login`, `colonnes`, `front/calendrier`, `notifications`.
- **En-tête connecté** : rien de cassé. Prénom (« Gilles »), panier avec compteur, entrée « Admin Coworking » avec 6 sous-liens visible aux administrateurs (desktop au survol, mobile dans le panneau), « DEPUIS 2014 » en place (le logo n'est pas dans le conteneur modifié). Le logo ne subit plus `.woocommerce-page img` (CSS par défaut retiré).

### 4.4 Hooks et fonctions dont dépend le rendu
`woocommerce_account_navigation` (menu YITH), `woocommerce_account_content`, `woocommerce_account_dashboard`, `woocommerce_before_edit_account_form` / `woocommerce_edit_account_form*`, `woocommerce_before_account_orders` / `_pagination` / `_after_account_orders`, colonnes d'actions de commande (PDF Invoices), `woocommerce_my_account_after_my_address`. Fonctions : `api_user_balance()`, `api_coworker_presences()`, `api_purchase_start_stop_abo()`, `isNomade()`, `current_user_can_resident_blida()`, `polaroid_upload()`, `yith_wcmap_get_current_endpoint()` / `YITH_WCMAP()->frontend->get_menu_items()` (libellé de la section, avec repli sur le titre de page si YITH est absent). Le thème dépend maintenant du **format de sortie** de `api_user_balance()` (voir 4.6).

### 4.5 Découvertes hors du périmètre strict
1. **Mon polaroïd vide** : `polaroid_upload()` charge `get_template_part('polaroid')` ; le gabarit `polaroid.php` n'existait que dans le thème parent Liquid (`themes/ave/polaroid.php`). Avec le thème « coworking » l'écran était blanc. J'ai ajouté une **copie à l'identique** à la racine du thème (`polaroid.php`, logique métier : envoi de photo, ACF, `?modifier` / `?supprimer`). Recommandé en prod : déplacer ce gabarit dans le mu-plugin `polaroid/` et le charger par `include`, pour ne plus dépendre du thème.
2. **Page /print** (« Imprimer », menu Infos & Outils) : même problème, son gabarit « Print PDF » est `themes/ave/page-print.php` (envoi de PDF, fonctions PHP incluses). Sans lui la page affiche seulement son texte. À traiter (copie dans le thème, ou migration vers le mu-plugin) ; non fait ici : gabarit long avec logique.
3. `/accueil-nomades/` (lien de la carte nomade) et `/annuaire-des-competences/` ont aussi un gabarit dans le parent (`page-accueil-nomades.php`, `page-annuaire-des-competences.php`) : leur rendu dans le thème n'est pas dans cette phase, à vérifier.
4. La classe utilitaire `.hide` (utilisée par `devices-gestion.php` et `devices-form.js` pour ouvrir/fermer le formulaire d'ajout) était fournie par le thème Liquid : ajoutée dans `pages-account.css` (portée `.cw-mc__content`).

### 4.6 À prévoir côté mu-plugins en PROD (rien n'est fait ici)
- **Supprimables après bascule** : `mu-plugins/mon-compte/mon-compte.css` et `.js` (burger mobile, remplacé) ; `css/front/mon-compte/avatar.css` (repris dans `pages-account.css`) ; l'enqueue de `mon-compte` dans `mon-compte.php` (la fonction `mon_compte_acces_portail_parking()` est à CONSERVER) ; la passerelle `features/metier/wc-templates.php` et ses 4 copies (inutiles quand le thème a ses gabarits) ; le `[vc_raw_js]` du contenu de la page 7 (inopérant).
- **Plugin YITH** : ses réglages de couleurs (`yith_wcmap_*`) n'ont plus d'effet (feuille retirée) ; garder le plugin (menu, endpoints).
- **`user-balance.php`** : pour supprimer le découpage de HTML par le thème, séparer données et affichage (une fonction `api_user_balance_data()` + l'affichage), remplacer le style en ligne `#e9b142`, `<center>`, `btn btn-solid …` par des classes (`cw-notice--warn`, `cw-btn`), et ajouter l'espace manquant (« l'année<em> »). Le thème retombe sur la sortie brute si le nombre de paragraphes change.
- **`devices-gestion.php`** : `$devices = getDevices() ?: [];` (TypeError si l'API est indisponible).
- **Messages de `tarifs-reduits.php` / `residents-blida.php`** : déjà notés en phase 3 (lien `/contact/` au lieu de `mailto:`).

### 4.7 À tester en PROD avec de vraies données
Solde positif / à zéro / négatif ; coworker nomade (carte + bouton « En savoir plus ») ; résident Blida non à jour (carte jaune) ; abonnement en cours (dates en français) ; adhésion à jour ; membre actif ; bloc « Dès votre 11ème journée » (`trustedUser` faux) ; tableau des abonnements ; présences (graphiques Chart.js + tableau « Décompte ») ; polaroïd (envoi, aperçu, valider, supprimer) ; équipe (invitation, création, tableau) ; appareils (ajout, suppression, adresses MAC aléatoires) ; newsletter (inscription Mailchimp) ; commandes (pagination, factures PDF, état vide) ; changement de mot de passe et d'adresse ; menu mobile avec un vrai téléphone ; compte sans commande.

### 4.8 Questions pour le client
1. Titre de la page : « Mon compte » (retenu) ou « Mon Compte » (titre en base) ?
2. Le groupe « Présences & abos » contient « Mes commandes » et « Statistiques » : renommer le groupe (« Mon activité » ?) ou garder ?
3. L'émoji 💪 des avantages dès la 11e journée est remplacé par une coche : d'accord ?
4. Le « Petit rappel » (basculer sur un abonnement) reste dans la carte Tickets ; le déplacer dans la carte Abonnement ?
5. Le gabarit du polaroïd (et de /print) doit-il rester dans le thème ou être déplacé dans le mu-plugin ?
6. Le lien « Création compte » (menu Admin) ouvre « mot de passe perdu » : intentionnel ?

Captures : `scratchpad/p4/shots1/` (1440 et 390 ; maquettes : `mock-*`). Le bandeau d'admin WordPress et le toast de notification (qui cite des membres) sont masqués dans les captures.

Consigne client (bords) : plus aucun liseré / barre colorée épaisse dans Mon compte. Entrée active du menu = fond teinté doux + texte gras (plus de `box-shadow: inset`), cartes du tableau de bord et alertes (adhésion jaune / rouge, verte) = bord fin 1 px `--line` + fond teinté, notices WooCommerce de l'écran = bord fin + fond teinté (surcharge `.cw-mc-page` dans `pages-account.css`), anneau d'avatar 1 px neutre. Focus clavier inchangés.
Note appareils : l'écran répondait 500 pendant toute la phase (avant et après mes changements) ; en fin de phase il répond 200 (l'état de l'API du dev a changé, sans lien avec le thème). Le correctif `getDevices() ?: []` reste recommandé.
