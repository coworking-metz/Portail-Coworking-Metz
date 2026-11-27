<?php
/**
 * Gabarit des pages : choisit la variante (long / short / plain), voir inc/content-pages.php.
 * Une page peut aussi avoir son propre gabarit page-{slug}.php (hiérarchie WordPress, sans rien écrire en base).
 */
get_header();
while (have_posts()) :
    the_post();
    get_template_part('template-parts/page', cw_page_layout());
endwhile;
get_footer();
