<?php
/**
 * My Account page : colonne de navigation (menu YITH, habillé en CSS) + contenu.
 *
 * Reprend ave-child/woocommerce/myaccount/my-account.php (mêmes actions `woocommerce_account_navigation` et
 * `woocommerce_account_content`, aucune logique métier) ; ajoute l'enveloppe de mise en page et le bouton de menu mobile.
 * Le menu lui-même (#my-account-menu, groupes dépliables) est produit par le plugin YITH Customize My Account Page.
 *
 * This template can be overridden by copying it to yourtheme/woocommerce/myaccount/my-account.php.
 *
 * HOWEVER, on occasion WooCommerce will need to update template files and you
 * (the theme developer) will need to copy the new files to your theme to
 * maintain compatibility. We try to do this as little as possible, but it does
 * happen. When this occurs the version of the template file will be bumped and
 * the readme will list any important changes.
 *
 * @see     https://woocommerce.com/document/template-structure/
 * @package WooCommerce\Templates
 * @version 3.5.0
 */

defined( 'ABSPATH' ) || exit;

$cw_section = function_exists( 'cw_account_section' ) ? cw_account_section() : array( '', '' );
?>
<div class="cw-mc">
	<aside class="cw-mc__nav" aria-label="<?php esc_attr_e( 'Navigation du compte', 'coworking' ); ?>">
		<button class="cw-mc__toggle" type="button" aria-expanded="false" aria-controls="cw-mc-menu">
			<span class="cw-mc__toggle-text">
				<span class="cw-mc__toggle-kicker">Menu</span>
				<span class="cw-mc__toggle-current"><?php echo esc_html( $cw_section[1] ); ?></span>
			</span>
			<?php echo cw_icon( 'chevron', 20 ); ?>
		</button>
		<div class="cw-mc__menu" id="cw-mc-menu">
			<?php
			/**
			 * My Account navigation.
			 *
			 * @since 2.6.0
			 */
			do_action( 'woocommerce_account_navigation' );
			?>
		</div>
	</aside>

	<div class="woocommerce-MyAccount-content cw-mc__content">
		<?php
		/**
		 * My Account content.
		 *
		 * @since 2.6.0
		 */
		do_action( 'woocommerce_account_content' );
		?>
	</div>
</div>
