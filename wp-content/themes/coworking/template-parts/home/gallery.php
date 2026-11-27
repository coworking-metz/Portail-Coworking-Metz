<?php
/** Galerie photo des locaux (pièces jointes de la médiathèque, images en lazy-loading). */
$photos = [
    [22624, "L'espace détente, ses tables rondes et le hamac"],
    [22645, "L'open space et ses grandes tables"],
    [22654, "Les postes de travail avec double écran"],
    [22646, 'Un poste de travail lumineux, entre les plantes'],
    [22639, 'Le coin café, cuisine et terrasse'],
    [22647, "Un autre angle de l'open space"],
];
?>
<section class="cw-section" id="photos">
    <div class="cw-container">
        <div class="cw-section__head cw-center cw-reveal">
            <p class="cw-eyebrow">Photos</p>
            <h2 class="cw-title">230&nbsp;m² pour <em>bien travailler</em></h2>
            <p class="cw-lead">Deux espaces lumineux, 40 postes, une terrasse et un jardin : venez voir les lieux.</p>
        </div>
        <div class="cw-gallery">
            <?php foreach ($photos as $i => [$id, $alt]) : ?>
                <figure class="cw-gallery__item cw-reveal">
                    <?= cw_img($id, 'large', ['alt' => $alt, 'sizes' => '(min-width: 900px) 33vw, 100vw']) ?>
                </figure>
            <?php endforeach; ?>
        </div>
    </div>
</section>
