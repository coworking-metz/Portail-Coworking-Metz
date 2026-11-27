<?php
/** Variante « short » : page courte, en-tête avec accroche + colonne de lecture. */
$page = cw_page_content(false);
get_template_part('template-parts/page-head', null, ['title' => get_the_title(), 'breadcrumb' => true, 'lead' => $page['intro']]);
?>
<div class="cw-section cw-section--tight">
    <div class="cw-container">
        <article <?php post_class('cw-entry cw-entry--short'); ?> id="post-<?php the_ID(); ?>">
            <div class="entry-content">
                <?= $page['html'] ?>
                <?php wp_link_pages(['before' => '<nav class="cw-pagination">', 'after' => '</nav>']); ?>
            </div>
        </article>
        <?php if (comments_open() || get_comments_number()) comments_template(); ?>
    </div>
</div>
