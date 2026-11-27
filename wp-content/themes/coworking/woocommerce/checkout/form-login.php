<?php
/**
 * Checkout login form
 *
 * This template can be overridden by copying it to yourtheme/woocommerce/checkout/form-login.php.
 *
 * HOWEVER, on occasion WooCommerce will need to update template files and you
 * (the theme developer) will need to copy the new files to your theme to
 * maintain compatibility. We try to do this as little as possible, but it does
 * happen. When this occurs the version of the template file will be bumped and
 * the readme will list any important changes.
 *
 * @see https://woocommerce.com/document/template-structure/
 * @package WooCommerce\Templates
 * @version 3.8.0
 *
 * Thème coworking : quand la commande exige un compte (commande invité désactivée) et que la personne
 * n'est pas connectée, le formulaire de connexion est affiché directement dans une carte, au lieu du
 * bandeau repliable « Déjà client ? ». Sinon, comportement WooCommerce (bandeau repliable).
 */

defined( 'ABSPATH' ) || exit;

if ( is_user_logged_in() || 'no' === get_option( 'woocommerce_enable_checkout_login_reminder' ) ) {
	return;
}

$cw_login_required = function_exists( 'WC' ) && WC()->checkout() && ! WC()->checkout()->is_registration_enabled() && WC()->checkout()->is_registration_required();

if ( $cw_login_required ) :
	?>
	<section class="cw-checkout-login">
		<h2 class="cw-checkout-login__title"><?php esc_html_e( 'Connectez-vous pour finaliser votre commande', 'coworking' ); ?></h2>
		<p class="cw-checkout-login__text"><?php esc_html_e( 'Votre panier est conservé. Une fois connecté-e, vous reviendrez directement ici.', 'coworking' ); ?></p>
		<?php
		woocommerce_login_form(
			array(
				'message'  => '',
				'redirect' => wc_get_checkout_url(),
				'hidden'   => false,
			)
		);
		?>
	</section>
	<?php
	return;
endif;

?>
<div class="woocommerce-form-login-toggle">
	<?php wc_print_notice( apply_filters( 'woocommerce_checkout_login_message', esc_html__( 'Returning customer?', 'woocommerce' ) ) . ' <a href="#" class="showlogin">' . esc_html__( 'Click here to login', 'woocommerce' ) . '</a>', 'notice' ); ?>
</div>
<?php

woocommerce_login_form(
	array(
		'message'  => esc_html__( 'If you have shopped with us before, please enter your details below. If you are a new customer, please proceed to the Billing section.', 'woocommerce' ),
		'redirect' => wc_get_checkout_url(),
		'hidden'   => true,
	)
);
