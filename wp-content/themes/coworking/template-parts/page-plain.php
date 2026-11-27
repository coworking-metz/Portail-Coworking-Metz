<?php
/** Variante « plain » : ancien rendu générique (pages encore en shortcodes vc_* / ld_* / WooCommerce). */
get_template_part('template-parts/page-head', null, ['title' => get_the_title(), 'breadcrumb' => true]);
?>
<div class="cw-section cw-section--tight">
    <div class="cw-container">
        <article <?php post_class('cw-entry'); ?> id="post-<?php the_ID(); ?>">
            <div class="entry-content">
                <?php
                the_content();
                wp_link_pages(['before' => '<nav class="cw-pagination">', 'after' => '</nav>']);
                ?>
            </div>
        </article>
        <?php if (comments_open() || get_comments_number()) comments_template(); ?>
    </div>
</div>
