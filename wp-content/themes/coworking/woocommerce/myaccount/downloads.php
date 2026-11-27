<?php
/**
 * Downloads
 *
 * Shows downloads on the account page.
 * Reprend ave-child/woocommerce/myaccount/downloads.php : l'écran « Statistiques » (menu YITH) affiche les présences via
 * api_coworker_presences() (logique métier inchangée) ; seul le balisage change (titre en classe au lieu d'un style en ligne).
 *
 * This template can be overridden by copying it to yourtheme/woocommerce/myaccount/downloads.php.
 *
 * HOWEVER, on occasion WooCommerce will need to update template files and you
 * (the theme developer) will need to copy the new files to your theme to
 * maintain compatibility. We try to do this as little as possible, but it does
 * happen. When this occurs the version of the template file will be bumped and
 * the readme will list any important changes.
 *
 * @see     https://woocommerce.com/document/template-structure/
 * @package WooCommerce\Templates
 * @version 7.8.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>

<div class="my-account-statements cw-mc-panel">
    <h2 class="cw-mc-panel__title">Mes présences</h2>
    <?php
        api_coworker_presences();
    ?>
</div>
