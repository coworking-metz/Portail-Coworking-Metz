<?php
/** « Un bureau confortable » : les 8 atouts. */
$features = [
    ['wifi', 'Wifi', 'En ultra haut débit avec la fibre optique (2 Gbits/s).'],
    ['monitor', 'Double écran', "Chaque bureau dispose d'un écran 4K ou full HD."],
    ['printer', 'Imprimante', 'Imprimante & scanner sont mis à disposition.'],
    ['snow', 'Climatisation', "Espace climatisé l'été, ni trop chaud, ni trop froid."],
    ['coffee', 'Café, thé, tisane', 'Des boissons chaudes sont à disposition.'],
    ['headset', 'Phone box', 'Pour passer son appel en toute discrétion.'],
    ['sofa', 'Espace détente', 'Canapé, FatBoy, tabouret, siège suspendu.'],
    ['gamepad', 'Consoles & jeux', 'PS4, baby-foot, pétanque, cartes ou jeux de société.'],
];
?>
<section class="cw-section cw-section--cream" id="offre">
    <div class="cw-container">
        <div class="cw-section__head cw-center cw-reveal">
            <p class="cw-eyebrow">Le Poulailler</p>
            <h2 class="cw-title">Un bureau <em>confortable</em></h2>
            <p class="cw-lead">Un espace de travail qualitatif dans un décor agréable. Bienvenue dans votre nouveau bureau.</p>
        </div>
        <div class="cw-grid cw-grid--4">
            <?php foreach ($features as $i => [$icon, $title, $text]) : ?>
                <article class="cw-card cw-card--feature cw-reveal" style="--d:<?= (int) ($i % 4) * 70 ?>ms">
                    <span class="cw-card__icon"><?= cw_icon($icon, 26) ?></span>
                    <h3 class="cw-card__title"><?= esc_html($title) ?></h3>
                    <p><?= esc_html($text) ?></p>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>
