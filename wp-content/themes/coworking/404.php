<?php
get_header();
?>
<section class="cw-section cw-404">
    <div class="cw-container cw-container--narrow cw-center">
        <p class="cw-404__num" aria-hidden="true">404</p>
        <h1 class="cw-title">Cette page a pris <em>la clé des champs</em>.</h1>
        <p class="cw-lead">La page demandée n'existe pas ou a été déplacée. Essayez la recherche, ou repartez de l'accueil.</p>
        <?php get_search_form(); ?>
        <p class="cw-actions">
            <a class="cw-btn cw-btn--primary" href="<?= esc_url(home_url('/')) ?>">Retour à l'accueil</a>
            <a class="cw-btn cw-btn--dark" href="<?= esc_url(cw_join_url()) ?>">Journée d'essai gratuite</a>
        </p>
    </div>
</section>
<?php
get_footer();
