<?php
/**
 * Article de blog : en-tête (catégorie, titre, date · auteur · temps de lecture), prose du kit,
 * partage discret, article précédent / suivant.
 */
get_header();
while (have_posts()) :
    the_post();
    $cats = get_the_category();
    ?>
    <header class="cw-pagehead cw-pagehead--post">
        <div class="cw-container cw-container--narrow">
            <?php cw_breadcrumb(); ?>
            <?php if ($cats) : ?>
                <p class="cw-pill-row"><a class="cw-pill cw-pill--yellow" href="<?= esc_url(get_category_link($cats[0])) ?>"><?= esc_html($cats[0]->name) ?></a></p>
            <?php endif; ?>
            <h1 class="cw-pagehead__title"><?php the_title(); ?></h1>
            <p class="cw-meta">
                <span><?= cw_posted_on() ?></span><span class="cw-meta__sep" aria-hidden="true">·</span>
                <span><?= esc_html(get_the_author()) ?></span><span class="cw-meta__sep" aria-hidden="true">·</span>
                <span><?= (int) cw_reading_time() ?> min de lecture</span>
            </p>
        </div>
    </header>
    <div class="cw-section cw-section--tight">
        <div class="cw-container">
            <article <?php post_class('cw-entry cw-entry--post'); ?> id="post-<?php the_ID(); ?>">
                <?php if (has_post_thumbnail()) : ?>
                    <figure class="cw-entry__cover"><?php the_post_thumbnail('large', ['loading' => 'eager']); ?></figure>
                <?php endif; ?>
                <div class="entry-content"><?php the_content(); ?></div>
                <?php the_tags('<p class="cw-tags">', ' ', '</p>'); ?>
            </article>

            <?= cw_share_links() ?>

            <nav class="cw-postnav" aria-label="Articles voisins">
                <?php previous_post_link('<span class="cw-postnav__prev">%link</span>', '<small>← Article précédent</small>%title'); ?>
                <?php next_post_link('<span class="cw-postnav__next">%link</span>', '<small>Article suivant →</small>%title'); ?>
            </nav>
            <?php if (comments_open() || get_comments_number()) comments_template(); ?>
        </div>
    </div>
    <?php
endwhile;
get_footer();
