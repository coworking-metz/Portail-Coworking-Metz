<?php
/**
 * En-tête du site : <head>, skip-link, header sticky, panneau de menu mobile, ouverture de <main>.
 */
if (!defined('ABSPATH')) {
    exit;
}
?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo('charset'); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="profile" href="https://gmpg.org/xfn/11">
    <?php wp_head(); ?>
</head>

<body <?php body_class(); ?>>
<?php wp_body_open(); ?>

<a class="cw-skip" href="#contenu"><?php esc_html_e('Aller au contenu', 'coworking'); ?></a>

<header class="cw-header" id="cw-header">
    <div class="cw-header__bar cw-container">
        <?= cw_brand() ?>

        <nav class="cw-nav" aria-label="<?php esc_attr_e('Navigation principale', 'coworking'); ?>">
            <?= cw_primary_nav('cw-menu', 'cw-menu-main') ?>
        </nav>

        <div class="cw-header__actions">
            <?= cw_account_link() ?>
            <?= cw_cart_link() ?>
            <a class="cw-btn cw-btn--primary cw-btn--sm cw-header__cta" href="<?= esc_url(cw_join_url()) ?>">Journée d'essai gratuite</a>
            <button class="cw-burger" type="button" aria-expanded="false" aria-controls="cw-panel" aria-label="<?php esc_attr_e('Ouvrir le menu', 'coworking'); ?>">
                <span class="cw-burger__open"><?= cw_icon('menu', 26) ?></span>
                <span class="cw-burger__close"><?= cw_icon('close', 26) ?></span>
            </button>
        </div>
    </div>

    <?php /* Panneau plein écran (mobile). Sans JS il reste un simple bloc de liens sous le header. */ ?>
    <div class="cw-panel" id="cw-panel" role="dialog" aria-modal="true" aria-label="<?php esc_attr_e('Menu', 'coworking'); ?>">
        <div class="cw-panel__inner">
            <nav aria-label="<?php esc_attr_e('Navigation mobile', 'coworking'); ?>">
                <?php
                $mobile = cw_nav('mobile', [], ['menu_class' => 'cw-menu cw-menu--panel']);
                echo $mobile ?: cw_primary_nav('cw-menu cw-menu--panel', 'cw-menu-panel');
                ?>
            </nav>
            <div class="cw-panel__actions">
                <?= cw_account_link('cw-btn cw-btn--ghost cw-account') ?>
                <a class="cw-btn cw-btn--primary" href="<?= esc_url(cw_join_url()) ?>">Journée d'essai gratuite</a>
                <?php if (function_exists('wc_get_cart_url')) : ?>
                    <a class="cw-btn cw-btn--dark" href="<?= esc_url(wc_get_cart_url()) ?>">Mon panier</a>
                <?php endif; ?>
            </div>
            <p class="cw-panel__foot">7 avenue de Blida, Metz · <a href="mailto:contact@coworking-metz.fr">contact@coworking-metz.fr</a></p>
        </div>
    </div>
</header>

<main id="contenu" class="cw-main" tabindex="-1">
