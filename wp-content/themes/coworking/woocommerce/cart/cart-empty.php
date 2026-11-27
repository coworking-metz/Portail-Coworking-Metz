<?php
/**
 * Empty cart page
 *
 * This template can be overridden by copying it to yourtheme/woocommerce/cart/cart-empty.php.
 *
 * HOWEVER, on occasion WooCommerce will need to update template files and you
 * (the theme developer) will need to copy the new files to your theme to
 * maintain compatibility. We try to do this as little as possible, but it does
 * happen. When this occurs the version of the template file will be bumped and
 * the readme will list any important changes.
 *
 * @see     https://woocommerce.com/document/template-structure/
 * @package WooCommerce\Templates
 * @version 7.0.1
 *
 * Thème coworking : état « panier vide » (carte centrée, appel à l'action vers la boutique).
 */

defined( 'ABSPATH' ) || exit;

/*
 * Le message d'information par défaut (wc_empty_cart_message) est retiré juste avant le hook :
 * le texte est porté par cette carte. Les autres hooks branchés ici restent exécutés.
 */
remove_action( 'woocommerce_cart_is_empty', 'wc_empty_cart_message', 10 );
do_action( 'woocommerce_cart_is_empty' );

$cw_shop_url = wc_get_page_id( 'shop' ) > 0 ? apply_filters( 'woocommerce_return_to_shop_redirect', wc_get_page_permalink( 'shop' ) ) : home_url( '/' );
?>
<div class="cw-empty cw-empty--cart">
	<span class="cw-empty__icon" aria-hidden="true"><?php echo function_exists( 'cw_icon' ) ? cw_icon( 'cart', 34 ) : ''; ?></span>
	<h2 class="cw-empty__title"><?php esc_html_e( 'Votre panier est vide', 'coworking' ); ?></h2>
	<p class="cw-empty__text"><?php esc_html_e( 'Rien à régler pour le moment. Parcourez la boutique pour choisir un ticket, un carnet de journées ou un abonnement.', 'coworking' ); ?></p>
	<p class="cw-empty__actions">
		<a class="button cw-btn cw-btn--primary wc-backward" href="<?php echo esc_url( $cw_shop_url ); ?>">
			<?php echo esc_html( apply_filters( 'woocommerce_return_to_shop_text', __( 'Découvrir la boutique', 'coworking' ) ) ); ?>
		</a>
		<a class="cw-empty__link" href="<?php echo esc_url( wc_get_page_permalink( 'myaccount' ) ); ?>"><?php esc_html_e( 'Aller sur mon compte', 'coworking' ); ?></a>
	</p>
</div>
