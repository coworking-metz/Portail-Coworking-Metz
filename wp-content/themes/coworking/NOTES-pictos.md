# Pictos SVG à la place des emoji - écran « Mon équipe »

## Fichiers touchés
- `wp-content/mu-plugins/php-shortcodes/equipe-gestion.php` (PARTAGÉ AVEC LA PROD) :
  - ajout en tête de la fonction autonome `coworking_svg_icon($name, $size, $class)` (protégée par `function_exists`, sans dépendance au thème) ; pictos : cart, trash, logout, check, close (traits 1,75 px, `currentColor`, `aria-hidden`) ;
  - ✅/❌ (abonnement) -> pastille `.cw-eq-status` (coche / croix) + texte `screen-reader-text` ;
  - 🛒 / 🗑️ / 🚪 des liens d'action -> SVG 20 px dans `.cw-eq-action` + `aria-label` ; légende en liste `.cw-eq-legend` avec les mêmes SVG ;
  - aucune URL, logique, `onclick` ou nom de champ modifié.
  - Sauvegarde dev : `~/equipe-gestion.php.bak-emoji-202611271031`.
- `wp-content/themes/coworking/assets/css/pages-equipe.css` (NOUVEAU, thème, auto-chargé par le glob `pages-*.css`) : styles `.cw-ico`, `.cw-eq-action`, `.cw-eq-status`, `.cw-eq-legend`. Sans ce CSS (prod avec un autre thème), les SVG s'affichent quand même à leur taille (attributs width/height).

## Déploiement
Copier les deux fichiers ensemble (le PHP seul fonctionne mais sans la mise en forme des boutons).
