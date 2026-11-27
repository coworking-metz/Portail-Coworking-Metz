<?php
/** Avis Google : shortcode du plugin wp-reviews-plugin-for-google (Trustindex), réutilisé tel quel. */
?>
<section class="cw-section cw-section--tight" id="avis">
    <div class="cw-container">
        <div class="cw-section__head cw-center cw-reveal">
            <p class="cw-eyebrow">Ce qu'ils en disent</p>
            <h2 class="cw-title">Finalement, ce sont nos coworkers qui en parlent <em>le mieux&nbsp;!</em></h2>
        </div>
        <div class="cw-reviews cw-reveal">
            <?= do_shortcode('[trustindex no-registration=google]') ?>
        </div>
    </div>
</section>
