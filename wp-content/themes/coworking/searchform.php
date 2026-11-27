<?php $cw_sid = 'cw-s-' . wp_unique_id(); ?>
<form role="search" method="get" class="cw-search" action="<?= esc_url(home_url('/')) ?>">
    <label class="screen-reader-text" for="<?= esc_attr($cw_sid) ?>">Rechercher</label>
    <input type="search" id="<?= esc_attr($cw_sid) ?>" name="s" value="<?= esc_attr(get_search_query()) ?>" placeholder="Rechercher sur le site…">
    <button type="submit" class="cw-btn cw-btn--dark">Rechercher</button>
</form>
