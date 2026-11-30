<?php

if (class_exists('WP_CLI')) {

    /**
     * Entretien des photos détourées (fond transparent) des coworkers.
     * Toutes les commandes simulent par défaut : ajouter --apply pour modifier.
     */
    class Alpha_Commands extends WP_CLI_Command
    {
        /** IDs des détourages utilisés par des coworkers (votre_photo_alpha) ou par les options du site. */
        private function used_ids()
        {
            global $wpdb;
            $ids = array_map('intval', $wpdb->get_col("SELECT meta_value FROM {$wpdb->usermeta} WHERE meta_key = 'votre_photo_alpha' AND meta_value REGEXP '^[0-9]+$'"));
            $opts = function_exists('get_field') ? (array) get_field('polaroids', 'option') : [];
            foreach ($opts as $key => $value) {
                if (strpos($key, 'photo') === 0 && is_string($value) && $value) {
                    if ($id = alpha_find($value)) {
                        $ids[] = $id;
                    }
                }
            }
            return array_flip(array_filter($ids));
        }

        /** Tous les détourages (pièces jointes ayant la meta `original`). */
        private function all_alpha()
        {
            global $wpdb;
            return array_map('intval', $wpdb->get_col("SELECT DISTINCT p.ID FROM {$wpdb->posts} p JOIN {$wpdb->postmeta} m ON m.post_id = p.ID AND m.meta_key = 'original' WHERE p.post_type = 'attachment' ORDER BY p.ID"));
        }

        /**
         * Liste (ou supprime avec --apply) les détourages que plus personne n'utilise : doublons issus d'appels simultanés,
         * versions de photos remplacées.
         *
         * ## OPTIONS
         *
         * [--apply]
         * : Supprime vraiment (fichiers compris). Sans cette option : simulation.
         *
         * @subcommand orphans
         */
        public function orphans($args, $assoc)
        {
            $apply = !empty($assoc['apply']);
            $used = $this->used_ids();
            $orphans = array_values(array_filter($this->all_alpha(), fn($id) => !isset($used[$id])));
            $bytes = 0;
            foreach ($orphans as $id) {
                $file = get_attached_file($id);
                $size = $file && file_exists($file) ? filesize($file) : 0;
                $bytes += $size;
                WP_CLI::line(sprintf('#%d  %s  %s  %.1f Mo  %s', $id, get_post_field('post_date', $id), get_the_title($id), $size / 1048576, basename((string) get_post_meta($id, 'original', true))));
                if ($apply) {
                    wp_delete_attachment($id, true);
                }
            }
            WP_CLI::success(sprintf('%d détourage(s) inutilisé(s), %.0f Mo de fichiers principaux%s.', count($orphans), $bytes / 1048576, $apply ? ' : supprimés' : ' (simulation, --apply pour supprimer)'));
        }

        /**
         * Donne un titre lisible (« Détourage — Prénom Nom ») et un texte alternatif aux détourages existants.
         * Les noms de fichiers ne sont pas modifiés : leurs adresses restent valables.
         *
         * ## OPTIONS
         *
         * [--apply]
         * : Applique les titres. Sans cette option : simulation.
         *
         * @subcommand rename
         */
        public function rename($args, $assoc)
        {
            global $wpdb;
            $apply = !empty($assoc['apply']);
            $owners = [];
            foreach ($wpdb->get_results("SELECT user_id, meta_value FROM {$wpdb->usermeta} WHERE meta_key = 'votre_photo_alpha' AND meta_value REGEXP '^[0-9]+$' ORDER BY user_id") as $row) {
                $owners[(int) $row->meta_value][] = (int) $row->user_id;
            }
            $opts = function_exists('get_field') ? (array) get_field('polaroids', 'option') : [];
            $option_labels = [];
            foreach ($opts as $key => $value) {
                if (strpos($key, 'photo') === 0 && is_string($value) && $value && ($id = alpha_find($value))) {
                    $option_labels[$id] = alpha_option_label($key);
                }
            }
            $done = 0; $skipped = 0;
            foreach ($this->all_alpha() as $id) {
                $title = get_the_title($id);
                if (strpos($title, 'Détourage — ') === 0) {
                    $skipped++;
                    continue;
                }
                if (isset($owners[$id])) {
                    $label = alpha_user_label($owners[$id][0]);
                } elseif (isset($option_labels[$id])) {
                    $label = $option_labels[$id];
                } else {
                    $label = null; // orphelin : traité par `orphans`
                }
                if ($label === null) {
                    continue;
                }
                $names = alpha_names($label);
                WP_CLI::line(sprintf('#%d  %s  ->  %s', $id, mb_substr($title, 0, 50) . (mb_strlen($title) > 50 ? '…' : ''), $names['title']));
                if ($apply) {
                    wp_update_post(['ID' => $id, 'post_title' => $names['title']]);
                    update_post_meta($id, '_wp_attachment_image_alt', $names['alt']);
                }
                $done++;
            }
            WP_CLI::success(sprintf('%d à renommer, %d déjà bien nommés%s.', $done, $skipped, $apply ? ' : titres mis à jour' : ' (simulation, --apply pour appliquer)'));
        }

        /**
         * Vide la photo détourée des coworkers dont la pièce jointe n'existe plus (elle sera recréée au prochain
         * affichage de leur polaroid, une seule fois).
         *
         * ## OPTIONS
         *
         * [--apply]
         * : Applique. Sans cette option : simulation.
         *
         * @subcommand dangling
         */
        public function dangling($args, $assoc)
        {
            global $wpdb;
            $apply = !empty($assoc['apply']);
            $rows = $wpdb->get_results("SELECT um.user_id, um.meta_value FROM {$wpdb->usermeta} um LEFT JOIN {$wpdb->posts} p ON p.ID = CAST(um.meta_value AS UNSIGNED) WHERE um.meta_key = 'votre_photo_alpha' AND um.meta_value REGEXP '^[0-9]+$' AND p.ID IS NULL");
            foreach ($rows as $row) {
                WP_CLI::line(sprintf('utilisateur %d : pièce jointe #%s absente', $row->user_id, $row->meta_value));
                if ($apply) {
                    update_field('votre_photo_alpha', '', 'user_' . $row->user_id);
                }
            }
            WP_CLI::success(sprintf('%d référence(s) cassée(s)%s.', count($rows), $apply ? ' : vidées' : ' (simulation, --apply pour vider)'));
        }

        /**
         * Régénère, un par un, les détourages manquants des coworkers (sans surcharger le service ni le serveur web).
         *
         * ## OPTIONS
         *
         * [--limit=<n>]
         * : Nombre maximum de comptes à traiter.
         */
        public function regenerate($args, $assoc)
        {
            global $wpdb;
            $limit = (int) ($assoc['limit'] ?? 100000);
            $uids = array_map('intval', $wpdb->get_col("SELECT p.user_id FROM {$wpdb->usermeta} p LEFT JOIN {$wpdb->usermeta} a ON a.user_id = p.user_id AND a.meta_key = 'votre_photo_alpha' WHERE p.meta_key = 'votre_photo' AND p.meta_value <> '' AND (a.meta_value IS NULL OR a.meta_value = '') ORDER BY p.user_id DESC"));
            $uids = array_slice($uids, 0, $limit);
            WP_CLI::log(count($uids) . ' compte(s) sans détourage.');
            $ok = $ko = 0;
            foreach ($uids as $uid) {
                polaroid_get($uid);
                $id = (int) get_user_meta($uid, 'votre_photo_alpha', true);
                if ($id && alpha_is_usable($id)) {
                    $ok++;
                    WP_CLI::log(sprintf('%d : #%d « %s »', $uid, $id, get_the_title($id)));
                } else {
                    $ko++;
                    WP_CLI::warning("$uid : pas de détourage");
                    sleep(3);
                }
                usleep(500000);
            }
            WP_CLI::success("$ok créé(s), $ko échec(s).");
        }
    }

    WP_CLI::add_command('alpha', 'Alpha_Commands');
}
