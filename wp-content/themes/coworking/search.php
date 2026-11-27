<?php
get_header();
get_template_part('template-parts/page-head', null, [
    'title' => sprintf('Résultats pour « %s »', get_search_query()),
]);
?>
<div class="cw-section cw-section--tight">
    <div class="cw-container">
        <?php get_search_form(); ?>
        <div class="cw-spacer"></div>
        <?php get_template_part('template-parts/loop'); ?>
    </div>
</div>
<?php
get_footer();
