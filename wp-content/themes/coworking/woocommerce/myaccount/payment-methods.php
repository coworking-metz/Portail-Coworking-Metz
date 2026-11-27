<?php
/**
 * Payment methods
 *
 * Shows customer payment methods on the account page.
 * Reprend ave-child/woocommerce/myaccount/payment-methods.php : l'écran « Mes abonnements » (menu YITH) affiche la liste
 * des abonnements via api_purchase_start_stop_abo() (logique métier inchangée) ; le balisage est un simple conteneur.
 *
 * This template can be overridden by copying it to yourtheme/woocommerce/myaccount/payment-methods.php.
 *
 * HOWEVER, on occasion WooCommerce will need to update template files and you
 * (the theme developer) will need to copy the new files to your theme to
 * maintain compatibility. We try to do this as little as possible, but it does
 * happen. When this occurs the version of the template file will be bumped and
 * the readme will list any important changes.
 *
 * @see https://woocommerce.com/document/template-structure/
 * @package WooCommerce\Templates
 * @version 8.9.0
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="cw-mc-panel cw-mc-panel--subs">
<?php api_purchase_start_stop_abo(); ?>
</div>
