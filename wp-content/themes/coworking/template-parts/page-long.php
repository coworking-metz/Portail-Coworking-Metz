<?php
/** Variante « long » : sommaire latéral collant (desktop), colonne de lecture, retour en haut, date de mise à jour. */
$page = cw_page_content(true);
get_template_part('template-parts/page-head', null, ['title' => get_the_title(), 'breadcrumb' => true, 'lead' => $page['intro'], 'updated' => !get_post_meta(get_the_ID(), 'importer_depuis_github', true)]);
?>
<div class="cw-section cw-section--tight">
    <div class="cw-container">
        <div class="cw-doc<?= $page['toc'] !== '' ? ' has-toc' : '' ?>">
            <?php if ($page['toc'] !== '') : ?>
                <aside class="cw-doc__aside"><?= $page['toc'] ?></aside>
            <?php endif; ?>
            <article <?php post_class('cw-entry cw-entry--long'); ?> id="post-<?php the_ID(); ?>">
                <div class="entry-content">
                    <?= $page['html'] ?>
                    <?php wp_link_pages(['before' => '<nav class="cw-pagination">', 'after' => '</nav>']); ?>
                </div>
            </article>
        </div>
        <?php if (comments_open() || get_comments_number()) comments_template(); ?>
    </div>
</div>
<button type="button" class="cw-totop" data-cw-totop hidden aria-label="Retour en haut de la page"><?= cw_kit_icon('up', 22) ?></button>
