<?php
/** Liste d'articles en cartes. */
if (have_posts()) : ?>
    <div class="cw-grid cw-grid--3">
        <?php while (have_posts()) : the_post(); ?>
            <article <?php post_class('cw-card cw-card--post'); ?>>
                <?php if (has_post_thumbnail()) : ?>
                    <a class="cw-card__media" href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true"><?php the_post_thumbnail('cw-card', ['loading' => 'lazy']); ?></a>
                <?php endif; ?>
                <div class="cw-card__body">
                    <p class="cw-meta"><?= cw_posted_on() ?></p>
                    <h2 class="cw-card__title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
                    <p><?= esc_html(cw_excerpt()) ?></p>
                    <a class="cw-link-arrow" href="<?php the_permalink(); ?>">Lire la suite <?= cw_icon('arrow', 16) ?></a>
                </div>
            </article>
        <?php endwhile; ?>
    </div>
    <?php cw_pagination(); ?>
<?php else : ?>
    <p class="cw-lead cw-center">Rien à afficher pour le moment.</p>
<?php endif; ?>
