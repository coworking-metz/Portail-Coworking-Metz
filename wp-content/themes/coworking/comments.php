<?php
if (post_password_required()) {
    return;
}
?>
<section id="comments" class="cw-comments">
    <?php if (have_comments()) : ?>
        <h2 class="cw-comments__title"><?= esc_html(sprintf(_n('%d commentaire', '%d commentaires', get_comments_number(), 'coworking'), get_comments_number())) ?></h2>
        <ol class="cw-comments__list"><?php wp_list_comments(['style' => 'ol', 'avatar_size' => 40]); ?></ol>
        <?php the_comments_navigation(); ?>
    <?php endif; ?>
    <?php comment_form(); ?>
</section>
