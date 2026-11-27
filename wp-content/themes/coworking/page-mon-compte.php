<?php
/**
 * Page « Mon compte » (slug mon-compte), côté CONNECTÉ : mise en page du thème (phase 4).
 *
 * Le gabarit affiche directement [woocommerce_my_account] (menu + contenu de l'écran : voir woocommerce/myaccount/my-account.php)
 * au lieu de the_content() : le contenu de la page en base (lignes [vc_row] + un petit script « vc_raw_js » devenu inopérant)
 * n'est plus utilisé ; rien n'est modifié en base.
 * Déconnecté, la page garde son rendu d'avant (formulaire de connexion du mu-plugin templates/login-page.php).
 */
get_header();
while (have_posts()) :
    the_post();
    if (!is_user_logged_in()) {
        get_template_part('template-parts/page', cw_page_layout());
        continue;
    }
    $section = cw_account_section();
    ?>
    <header class="cw-pagehead cw-pagehead--account">
        <div class="cw-container">
            <nav class="cw-breadcrumb" aria-label="<?php esc_attr_e('Fil d\'Ariane', 'coworking'); ?>"><ol>
                <li><a href="<?= esc_url(home_url('/')) ?>">Accueil</a></li>
                <?php if (function_exists('is_wc_endpoint_url') && is_wc_endpoint_url() && strcasecmp($section[0], 'Mon compte') !== 0) : ?>
                    <li><a href="<?= esc_url(wc_get_page_permalink('myaccount')) ?>">Mon compte</a></li>
                    <li aria-current="page"><?= esc_html($section[0]) ?></li>
                <?php else : ?>
                    <li aria-current="page">Mon compte</li>
                <?php endif; ?>
            </ol></nav>
            <h1 class="cw-pagehead__title"><?= esc_html($section[0]) ?></h1>
        </div>
    </header>
    <div class="cw-section cw-section--tight cw-mc-page">
        <div class="cw-container cw-wc">
            <?= do_shortcode('[woocommerce_my_account]') ?>
        </div>
    </div>
    <?php
endwhile;
get_footer();
