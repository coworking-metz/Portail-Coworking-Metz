<?php
/** En-tête de page : fil d'Ariane, titre, accroche (lead) et méta (date de mise à jour). */
$title = $args['title'] ?? get_the_title();
?>
<header class="cw-pagehead">
    <div class="cw-container">
        <?php if (!empty($args['breadcrumb'])) cw_breadcrumb(); ?>
        <h1 class="cw-pagehead__title"><?= wp_kses_post($title) ?></h1>
        <?php if (!empty($args['lead'])) : ?>
            <p class="cw-pagehead__lead"><?= $args['lead'] ?></p>
        <?php endif; ?>
        <?php if (!empty($args['updated'])) : ?>
            <p class="cw-pagehead__meta">Mis à jour le <time datetime="<?= esc_attr(get_the_modified_date('c')) ?>"><?= esc_html(get_the_modified_date()) ?></time></p>
        <?php endif; ?>
    </div>
</header>
