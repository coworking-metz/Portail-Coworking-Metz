<?php

/**
 * Pictos SVG « trait » autonomes (style Lucide/Feather, hérite de currentColor).
 * Indépendant du thème actif : ne dépend pas de cw_icon().
 */
if (!function_exists('coworking_svg_icon')) {
    function coworking_svg_icon($name, $size = 18, $class = '')
    {
        static $paths = [
            'cart'   => '<circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/>',
            'trash'  => '<path d="M3 6h18"/><path d="M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6M14 11v6"/>',
            'logout' => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="m16 17 5-5-5-5M21 12H9"/>',
            'check'  => '<path d="M20 6 9 17l-5-5"/>',
            'close'  => '<path d="M18 6 6 18M6 6l12 12"/>',
        ];
        if (!isset($paths[$name])) {
            return '';
        }
        $size = (int) $size;
        return '<svg class="cw-ico' . ($class ? ' ' . esc_attr($class) : '') . '" width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $paths[$name] . '</svg>';
    }
}


$status = $_GET['status'] ?? '';
$equipeInviter = $_GET['equipe-inviter'] ?? '';
$erreur = equipe_get_erreur($_GET['erreur'] ?? false);

$inviteSent = $status == 'invite-sent';
$saisie = true;
if ($inviteSent) {
    echo generateNotification([
        'titre' => 'Invitation envoyée',
        'texte' => 'Un email a été envoyé à l\'adresse <b>' . htmlspecialchars($equipeInviter) . '</b> pour inviter cette personne à rejoindre votre équipe'
    ]);
    $saisie = false;
}
if ($status == 'invite-error') {
    echo generateNotification([
        'type' => 'error',
        'titre' => 'Invitation non valide',
        'texte' => 'Le lien d\'invitation que vous avez suivi est invalide. Contactez le gestionnaire de votre équipe pour plus d\'informations'
    ]);
}
if ($status == 'invite-accepted') {
    echo generateNotification([
        'type' => 'success',
        'titre' => 'Invitation acceptée',
        'texte' => 'Vous avez rejoint une nouvelle équipe !'
    ]);
}
if ($status == 'member-removed') {
    echo generateNotification([
        'type' => 'success',
        'titre' => 'Membre retiré',
        'texte' => 'Le membre sélectionné a été retiré de votre équipe !',
        'temporaire' => true
    ]);
}
$uid = get_current_user_id();
$equipe = getMonEquipe($uid);
if ($equipe) {
    $admin = $equipe['role'] == 'admin';
?>
    <?php if ($admin) { ?>
        <p>Ajoutez des membres à votre équipe. Vous pourrez ensuite avoir accès à la gestion de leurs abonnements, tickets et présences</p>

        <form method="post" action="/mon-compte/equipe/" class="woocommerce-EditAccountForm edit-account">
            <p class="woocommerce-form-row woocommerce-form-row--wide form-row form-row-wide">
                <label for="equipe-inviter">Invitez un membre à rejoindre votre équipe</label>
                <input type="email" required class="woocommerce-Input woocommerce-Input--text input-text" name="equipe-inviter" value="<?= $saisie ? htmlspecialchars($equipeInviter) : ''; ?>" placeholder="Adresse e-mail du coworker que vous voulez inviter">
                <?php if ($erreur) { ?><span style="color:red"><?= $erreur; ?></span><br><?php } ?>
                <span><em>La personne que vous invitez doît déjà avoir un compte coworker</em></span>
            </p>
            <p><button type="submit" class="woocommerce-Button button wp-element-button">Inviter par e-mail</button></p>
        </form>
    <?php } ?>
    <div>
        <table class="table table-left">
            <caption><?= $equipe['post_title']; ?></caption>
            <tbody>
                <tr>
                    <th colspan="2">Membre</th>
                    <th>Rôle</th>
                    <th title="Balance de tickets">Bal.</th>
                    <th title="Abonnement">Abo.</th>
                    <th title="Adhésion">Adh.</th>
                    <?php if ($admin) { ?>
                        <th></th>
                        <th></th>
                    <?php } ?>
                </tr>
                <?php foreach ($equipe['membres'] as $membre) {
                    $balance = $membre['balance']; ?>
                    <tr>
                        <td valign="middle"><img width="32" height="32" style="width:32px;height:32px;object-fit:cover" decoding="async" src="<?= $membre['photo']; ?>"></td>
                        <td valign="middle"><span><?= $membre['display_name']; ?></span><br>
                            <code><?= $membre['user_email']; ?></code>
                        </td>
                        <td valign="middle"><span><?= equipe_role($membre['equipe-role']); ?></span></td>
                        <td valign="middle"><span><?= $balance['balance']; ?></span></td>
                        <td valign="middle"><?php $aboOk = isAboEnCours($balance['lastAboEnd']); ?><span class="cw-eq-status <?= $aboOk ? 'is-ok' : 'is-ko'; ?>" title="Echéance: <?= $balance['lastAboEnd']; ?>"><?= coworking_svg_icon($aboOk ? 'check' : 'close', 18); ?><span class="screen-reader-text"><?= $aboOk ? 'Abonnement en cours' : 'Pas d\'abonnement en cours'; ?></span></span></td>
                        <td valign="middle"><span><?= $balance['lastMembership']; ?></span></td>
                        <?php if ($admin && $membre['equipe-role'] != 'waiting') { ?>
                            <th>
                                <?php if ($membre['ID'] != $uid) { ?>
                                    <a class="cw-eq-action" aria-label="Passer une commande avec ce compte adhérent" title="Passer une commande avec ce compte adhérent..." onclick="return confirm('Vous allez accéder à la boutique en étant connecté en tant que <?= addslashes($membre['display_name']); ?>.')" href="?se-connecter-en-tant-que=<?= $membre['ID']; ?>"><?= coworking_svg_icon('cart', 20); ?></a>
                                <?php } ?>
                            </th>
                            <th>
                                <?php if ($membre['ID'] != $uid) { ?>
                                    <a class="cw-eq-action cw-eq-action--danger" aria-label="Retirer de cette équipe" title="Retirer de cette équipe..." onclick="return confirm('Voulez-vous retirer ce membre de votre équipe ?')" href="?equipe-retirer=<?= $membre['ID']; ?>"><?= coworking_svg_icon('trash', 20); ?></a>
                                <?php } ?>
                            </th>
                        <?php } else { ?>
                            <th>
                                <?php if ($membre['ID'] == $uid) { ?>
                                    <a class="cw-eq-action cw-eq-action--danger" aria-label="Quitter cette équipe" title="Quitter cette équipe..." onclick="return confirm('Voulez-vous quitter cette équipe ?')" href="?equipe-quitter=<?= $membre['ID']; ?>"><?= coworking_svg_icon('logout', 20); ?></a>
                                <?php } ?>
                            </th>
                        <?php } ?>
                    </tr>
                <?php } ?>
            </tbody>
        </table>
        <div class="cw-eq-legend">
            <b>Légende</b>
            <ul>
                <li><?= coworking_svg_icon('cart', 18); ?> <span>Se connecter avec ce compte et passer une commande...</span></li>
                <li><?= coworking_svg_icon('logout', 18); ?> <span>Quitter une équipe</span></li>
                <li><?= coworking_svg_icon('trash', 18); ?> <span>Retirer un membre de l'équipe</span></li>
            </ul>
        </div>
    </div>

<?php } else { ?>
    <form method="post" action="/mon-compte/equipe/" class="woocommerce-EditAccountForm edit-account">
        <p class="woocommerce-form-row woocommerce-form-row--wide form-row form-row-wide">
            <label for="account_display_name">Créez votre équipe</label>
            <input type="text" required class="woocommerce-Input woocommerce-Input--text input-text" name="equipe-creer" value="" placeholder="Nom de votre société, association, structure, etc.">
            <span><em>Créer une équipe vous permet de centraliser la gestion des abonnements et présences de vos collaborateur</em></span>
        </p>
        <p><button type="submit" class="woocommerce-Button button wp-element-button">Créer une équipe</button></p>
    </form>
<?php } ?>