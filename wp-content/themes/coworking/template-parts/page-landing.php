<?php
/**
 * Variante « landing » (pages vitrine) : pas d'en-tête de page ni de colonne de lecture.
 * Le contenu s'ouvre sur [cw_hero] (qui porte le <h1>) puis enchaîne des [cw_section] pleine largeur.
 */
$page = cw_page_content(false);
?>
<article <?php post_class('cw-entry cw-entry--landing'); ?> id="post-<?php the_ID(); ?>">
    <div class="entry-content">
        <?= $page['html'] ?>
        <?php wp_link_pages(['before' => '<nav class="cw-pagination">', 'after' => '</nav>']); ?>
    </div>
</article>
