<?php
/**
 * Page d'accueil. Le contenu éditorial est volontairement en dur dans les template-parts
 * (décision assumée : plus de builder). Voir MIGRATION.md pour la liste des textes et liens en dur.
 */
get_header();
get_template_part('template-parts/home/hero');
get_template_part('template-parts/home/reviews');
get_template_part('template-parts/home/features');
get_template_part('template-parts/home/gallery');
get_template_part('template-parts/home/pricing');
get_template_part('template-parts/home/stats');
get_template_part('template-parts/home/cta');
get_footer();
