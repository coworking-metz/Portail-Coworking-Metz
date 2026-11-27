# Suppression des bords colorés épais (dev, 2026-11-27)

Règle : plus de liseré épais/coloré. Bord fin neutre (1 px) + fond teinté + icône/pastille pour le type.

| Fichier (assets/css) | Sélecteur | Avant | Après |
|---|---|---|---|
| pages-notifications.css | body .notification, body .notification[data-type] | border-left 5px accent | supprimé (bord 1 px #ece7da, pastille ✓ ! ✕ i conservée) |
| pages-notifications.css | body .notification:focus | anneau global focus-visible (focus script role=alert) | outline none (boutons/liens gardent leur anneau) |
| woocommerce.css | .woocommerce-message/-info/-error/-notice | fond blanc + border-left 5px | fond teinté color-mix(--tint 55 %, blanc) + icône ::before existante, bord 1 px |
| woocommerce.css | notices :focus | anneau focus sur la carte (focus script tabindex -1) | outline none |
| pages-shop.css | .cw-single .summary > div[style*=e9b142] ; .cw-shoppage .conseil-formule | border-left 5px jaune | supprimé (fond y-soft + bord 1 px) |
| content.css | .cw-callout | border-left 5px var(--cw-c) | supprimé (fond teinté + icône) |
| content.css | .cw-toc__item a / .is-active > a | border-left 3px (actif jaune) | supprimé (actif = fond blanc + gras) |
| entry.css | .entry-content blockquote | border-left 4px jaune | bord 1 px var(--line), arrondi complet |
| header.css | .cw-menu .current-menu-item > a | inset 0 -2px jaune | supprimé (fond y-soft + gras + encre) |
| pages-landing.css | #regles .cw-kcard | border-top 4px danger | supprimé (carte standard) |

Non modifiés (hors périmètre / justifiés) :
- mu-plugins/css/front/boutique/conseil-formule.css : border-left 4px #e9b142 -> neutralisé côté thème (.cw-shoppage .conseil-formule { border: 1px }), source du mu-plugin laissée telle quelle (partagée avec la prod).
- Soulignements décoratifs de titres (h2/h3::after 44x4), trait de liaison .cw-step::after (2 px), spinners (blockOverlay), focus-visible globaux, boutons ghost (inset 1.5 px = bord de bouton), mu-plugins/dev-safety.php (bandeau admin de sécurité du dev).
- pages-account.css, woocommerce/myaccount/ : agent « Mon compte ».
