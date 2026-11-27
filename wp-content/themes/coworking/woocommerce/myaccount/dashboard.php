<?php
/**
 * My Account Dashboard : tableau de bord en cartes (phase 4).
 *
 * Reprend ave-child/woocommerce/myaccount/dashboard.php : la LOGIQUE MÉTIER est inchangée (appel de api_user_balance(),
 * hooks WooCommerce). Seul le balisage autour change : la sortie de api_user_balance() est découpée à l'affichage
 * (inc/account.php : cw_account_balance_model) en cartes ; si sa structure n'est pas reconnue, elle est affichée telle quelle.
 *
 * This template can be overridden by copying it to yourtheme/woocommerce/myaccount/dashboard.php.
 *
 * HOWEVER, on occasion WooCommerce will need to update template files and you
 * (the theme developer) will need to copy the new files to your theme to
 * maintain compatibility. We try to do this as little as possible, but it does
 * happen. When this occurs the version of the template file will be bumped and
 * the readme will list any important changes.
 *
 * @see     https://woocommerce.com/document/template-structure/
 * @package WooCommerce\Templates
 * @version 4.4.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

$cw_user  = isset( $current_user ) && $current_user instanceof WP_User ? $current_user : wp_get_current_user();
$cw_first = $cw_user->first_name ? $cw_user->first_name : $cw_user->display_name;

// Appel métier INCHANGÉ : la fonction affiche son HTML, on le récupère pour le mettre en forme.
ob_start();
api_user_balance();
$cw_balance_html = ob_get_clean();
$cw_m            = cw_account_balance_model( $cw_balance_html );
?>

<header class="cw-mc-welcome">
	<span class="cw-mc-welcome__avatar"><?php echo get_avatar( $cw_user->ID, 72, '', '' ); ?></span>
	<div>
		<p class="cw-mc-welcome__hello">Bonjour <strong><?php echo esc_html( $cw_first ); ?></strong></p>
	</div>
</header>

<div class="my-account-user-balance-api cw-mc-dash">
<?php if ( ! $cw_m ) : ?>
	<section class="cw-mc-card cw-mc-card--raw"><?php echo $cw_balance_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- sortie du mu-plugin, inchangée ?></section>
<?php else : ?>
	<div class="cw-mc-grid">

		<section class="cw-mc-card cw-mc-card--tickets" aria-labelledby="cw-c-tickets">
			<h2 class="cw-mc-card__title" id="cw-c-tickets"><?php echo cw_icon( 'ticket', 20 ); ?><span>Mes tickets</span></h2>
			<div class="cw-mc-card__body cw-mc-ticketbody">
				<p class="cw-mc-figure<?php echo $cw_m['balance_negative'] ? ' is-negative' : ''; ?>"><?php echo esc_html( $cw_m['balance'] ); ?></p>
				<div class="cw-mc-text"><?php echo $cw_m['tickets']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
			</div>
			<?php if ( $cw_m['reminder'] !== '' ) : ?>
				<p class="cw-mc-hint"><?php echo $cw_m['reminder']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></p>
			<?php endif; ?>
		</section>

		<?php if ( $cw_m['abo'] !== '' ) : ?>
		<section class="cw-mc-card<?php echo $cw_m['abo_active'] ? ' is-ok' : ''; ?>" aria-labelledby="cw-c-abo">
			<h2 class="cw-mc-card__title" id="cw-c-abo"><?php echo cw_icon( 'repeat', 20 ); ?><span>Mon abonnement</span></h2>
			<div class="cw-mc-card__body cw-mc-text"><?php echo $cw_m['abo']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
		</section>
		<?php endif; ?>

		<?php if ( $cw_m['membership'] !== '' ) : ?>
		<section class="cw-mc-card cw-mc-card--membership is-<?php echo esc_attr( $cw_m['membership_state'] ); ?>" aria-labelledby="cw-c-adh">
			<h2 class="cw-mc-card__title" id="cw-c-adh"><?php echo cw_icon( 'idcard', 20 ); ?><span>Adhésion <?php echo esc_html( date( 'Y' ) ); ?></span></h2>
			<div class="cw-mc-card__body cw-mc-text"><?php echo $cw_m['membership']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
		</section>
		<?php endif; ?>

		<section class="cw-mc-card" aria-labelledby="cw-c-act">
			<h2 class="cw-mc-card__title" id="cw-c-act"><?php echo cw_icon( 'activity', 20 ); ?><span>Mon activité</span></h2>
			<div class="cw-mc-card__body">
				<p class="cw-mc-text"><?php echo $cw_m['activity']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></p>
				<p class="cw-mc-text"><?php echo $cw_m['totals']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></p>
				<?php if ( $cw_m['member_status'] !== '' ) : ?>
					<p class="cw-mc-status <?php echo $cw_m['member_active'] ? 'is-on' : 'is-off'; ?>"><?php echo $cw_m['member_status']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></p>
				<?php endif; ?>
			</div>
		</section>
	</div>

	<?php if ( $cw_m['perks']['items'] ) : ?>
	<section class="cw-mc-card cw-mc-card--perks" aria-labelledby="cw-c-perks">
		<h2 class="cw-mc-card__title" id="cw-c-perks"><span><?php echo $cw_m['perks']['title']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span></h2>
		<ul class="cw-mc-perks">
			<?php foreach ( $cw_m['perks']['items'] as $cw_perk ) : ?>
				<li><?php echo cw_icon( 'check', 16 ); ?><span><?php echo $cw_perk; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span></li>
			<?php endforeach; ?>
		</ul>
	</section>
	<?php endif; ?>

	<p class="cw-mc-notes"><?php echo $cw_m['notes']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></p>
<?php endif; ?>
</div>

<?php
	/**
	 * My Account dashboard.
	 *
	 * @since 2.6.0
	 */
	do_action( 'woocommerce_account_dashboard' );

	/**
	 * Deprecated woocommerce_before_my_account action.
	 *
	 * @deprecated 2.6.0
	 */
	do_action( 'woocommerce_before_my_account' );

	/**
	 * Deprecated woocommerce_after_my_account action.
	 *
	 * @deprecated 2.6.0
	 */
	do_action( 'woocommerce_after_my_account' );

/* Omit closing PHP tag at the end of PHP files to avoid "headers already sent" issues. */
