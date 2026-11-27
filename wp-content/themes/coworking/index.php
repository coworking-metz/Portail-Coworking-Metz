<?php
/**
 * Gabarit de repli : liste d'articles (page « Blog », archives…).
 */
get_header();
get_template_part('template-parts/page-head', null, ['title' => cw_current_title()]);
?>
<div class="cw-section cw-section--tight">
    <div class="cw-container">
        <?php get_template_part('template-parts/loop'); ?>
    </div>
</div>
<?php
get_footer();
