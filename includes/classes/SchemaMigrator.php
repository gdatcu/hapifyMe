<?php
/**
 * Automatic Self-Healing Database Schema Migrator
 * Runs once and creates a persistent marker file so it incurs ZERO overhead
 * on all subsequent page requests.
 */
class SchemaMigrator {
    private static $migrated = false;

    public static function run(mysqli $con): void {
        if (self::$migrated) {
            return;
        }

        $markerFile = __DIR__ . '/../../.migrated_v3';
        if (file_exists($markerFile)) {
            self::$migrated = true;
            return;
        }

        // Fast session check
        if (session_status() === PHP_SESSION_ACTIVE && !empty($_SESSION['hapify_db_migrated'])) {
            self::$migrated = true;
            return;
        }

        try {
            self::ensureTables($con);
            self::ensureColumns($con);
            self::ensureIndexes($con);

            // Create persistent marker file so this never runs again
            @touch($markerFile);

            if (session_status() === PHP_SESSION_ACTIVE) {
                $_SESSION['hapify_db_migrated'] = true;
            }
            self::$migrated = true;
        } catch (Throwable $e) {
            error_log("SchemaMigrator notice: " . $e->getMessage());
        }
    }

    private static function ensureTables(mysqli $con): void {
        // 1. saved_posts
        mysqli_query($con, "
            CREATE TABLE IF NOT EXISTS `saved_posts` (
                `id` int(11) NOT NULL AUTO_INCREMENT,
                `username` varchar(60) NOT NULL,
                `post_id` int(11) NOT NULL,
                `date_saved` datetime NOT NULL,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq_user_post` (`username`, `post_id`),
                KEY `idx_post_id` (`post_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
        ");

        // 2. polls
        mysqli_query($con, "
            CREATE TABLE IF NOT EXISTS `polls` (
                `id` int(11) NOT NULL AUTO_INCREMENT,
                `post_id` int(11) NOT NULL,
                `question` varchar(255) NOT NULL,
                `date_created` datetime NOT NULL,
                `closed` varchar(3) NOT NULL DEFAULT 'no',
                `total_votes` int(11) NOT NULL DEFAULT 0,
                PRIMARY KEY (`id`),
                KEY `idx_post_id` (`post_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
        ");

        // 3. poll_options
        mysqli_query($con, "
            CREATE TABLE IF NOT EXISTS `poll_options` (
                `id` int(11) NOT NULL AUTO_INCREMENT,
                `poll_id` int(11) NOT NULL,
                `option_text` varchar(255) NOT NULL,
                `votes` int(11) NOT NULL DEFAULT 0,
                PRIMARY KEY (`id`),
                KEY `idx_poll_id` (`poll_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
        ");

        // 4. poll_votes
        mysqli_query($con, "
            CREATE TABLE IF NOT EXISTS `poll_votes` (
                `id` int(11) NOT NULL AUTO_INCREMENT,
                `poll_id` int(11) NOT NULL,
                `option_id` int(11) NOT NULL,
                `username` varchar(60) NOT NULL,
                `date_voted` datetime NOT NULL,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq_poll_user` (`poll_id`, `username`),
                KEY `idx_opt` (`option_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
        ");

        // 5. typing_status
        mysqli_query($con, "
            CREATE TABLE IF NOT EXISTS `typing_status` (
                `user_from` varchar(60) NOT NULL,
                `user_to` varchar(60) NOT NULL,
                `is_typing` tinyint(1) NOT NULL DEFAULT 0,
                `last_updated` datetime NOT NULL,
                PRIMARY KEY (`user_from`, `user_to`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
        ");

        
        // 6. post_views
        mysqli_query($con, "
            CREATE TABLE IF NOT EXISTS `post_views` (
                `id` int(11) NOT NULL AUTO_INCREMENT,
                `post_id` int(11) NOT NULL,
                `username` varchar(60) NOT NULL,
                `ip_address` varchar(50) DEFAULT '',
                `view_date` datetime NOT NULL,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq_post_user_view` (`post_id`, `username`),
                KEY `idx_post_views_post` (`post_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
        ");

        // 7. device_tokens (Mobile Push Notifications - FCM / APNs)
        mysqli_query($con, "
            CREATE TABLE IF NOT EXISTS `device_tokens` (
                `id` int(11) NOT NULL AUTO_INCREMENT,
                `username` varchar(60) NOT NULL,
                `token` varchar(255) NOT NULL,
                `platform` varchar(20) NOT NULL DEFAULT 'android',
                `created_at` datetime NOT NULL,
                `updated_at` datetime NOT NULL,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq_user_token` (`username`, `token`),
                KEY `idx_username` (`username`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
        ");

        // 8. password_resets
        mysqli_query($con, "
            CREATE TABLE IF NOT EXISTS `password_resets` (
                `id` int(11) NOT NULL AUTO_INCREMENT,
                `email` varchar(100) NOT NULL,
                `token` varchar(100) NOT NULL,
                `expires_at` datetime NOT NULL,
                `created_at` datetime NOT NULL,
                PRIMARY KEY (`id`),
                KEY `idx_token` (`token`),
                KEY `idx_email` (`email`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
        ");

        // 9. revoked_tokens (JWT revocation on logout)
        mysqli_query($con, "
            CREATE TABLE IF NOT EXISTS `revoked_tokens` (
                `jti` varchar(64) NOT NULL,
                `expires_at` datetime NOT NULL,
                PRIMARY KEY (`jti`),
                KEY `idx_expires_at` (`expires_at`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
        ");

    }

    private static function ensureColumns(mysqli $con): void {
        $postColumns = [
            'edited'         => "varchar(3) NOT NULL DEFAULT 'no'",
            'date_edited'    => "datetime DEFAULT NULL",
            'has_poll'       => "varchar(3) NOT NULL DEFAULT 'no'",
            'pinned'         => "varchar(3) NOT NULL DEFAULT 'no'",
            'shared_post_id' => "int(11) NOT NULL DEFAULT 0",
            'shares'         => "int(11) NOT NULL DEFAULT 0",
            'views'          => "int(11) NOT NULL DEFAULT 0"
        ];

        $existingCols = [];
        $res = mysqli_query($con, "SHOW COLUMNS FROM `posts`");
        if ($res) {
            while ($row = mysqli_fetch_assoc($res)) {
                $existingCols[strtolower($row['Field'])] = true;
            }
        }

        foreach ($postColumns as $col => $def) {
            if (!isset($existingCols[strtolower($col)])) {
                @mysqli_query($con, "ALTER TABLE `posts` ADD COLUMN `$col` $def");
            }
        }

        // Likes column
        $resLikes = mysqli_query($con, "SHOW COLUMNS FROM `likes` LIKE 'type'");
        if ($resLikes && mysqli_num_rows($resLikes) === 0) {
            @mysqli_query($con, "ALTER TABLE `likes` ADD COLUMN `type` varchar(20) NOT NULL DEFAULT 'like'");
        }

        // Post_views ip_address column
        $resPv = mysqli_query($con, "SHOW COLUMNS FROM `post_views` LIKE 'ip_address'");
        if ($resPv && mysqli_num_rows($resPv) === 0) {
            @mysqli_query($con, "ALTER TABLE `post_views` ADD COLUMN `ip_address` varchar(50) DEFAULT ''");
        }

        // Post_views view_date / date_viewed column compatibility
        $resVd = mysqli_query($con, "SHOW COLUMNS FROM `post_views` LIKE 'view_date'");
        if ($resVd && mysqli_num_rows($resVd) === 0) {
            @mysqli_query($con, "ALTER TABLE `post_views` ADD COLUMN `view_date` datetime DEFAULT NULL");
            @mysqli_query($con, "UPDATE `post_views` SET `view_date` = `date_viewed`");
        }
        $resDv = mysqli_query($con, "SHOW COLUMNS FROM `post_views` LIKE 'date_viewed'");
        if ($resDv && mysqli_num_rows($resDv) === 0) {
            @mysqli_query($con, "ALTER TABLE `post_views` ADD COLUMN `date_viewed` datetime DEFAULT NULL");
            @mysqli_query($con, "UPDATE `post_views` SET `date_viewed` = `view_date`");
        }
    }

    private static function ensureIndexes(mysqli $con): void {
        self::addIndexIfNotExists($con, 'posts', 'idx_posts_feed', '(`deleted`, `added_by`, `id`)');
        self::addIndexIfNotExists($con, 'posts', 'idx_posts_user_to', '(`deleted`, `user_to`, `id`)');
        self::addIndexIfNotExists($con, 'likes', 'idx_likes_post_user', '(`post_id`, `username`)');
        self::addIndexIfNotExists($con, 'comments', 'idx_comments_post', '(`post_id`, `removed`)');
        self::addIndexIfNotExists($con, 'messages', 'idx_messages_chat', '(`user_to`, `user_from`, `deleted`)');
        self::addIndexIfNotExists($con, 'notifications', 'idx_notif_user', '(`user_to`, `opened`)');
    }

    private static function addIndexIfNotExists(mysqli $con, string $table, string $indexName, string $columns): void {
        $check = mysqli_query($con, "SHOW INDEX FROM `$table` WHERE Key_name = '$indexName'");
        if ($check && mysqli_num_rows($check) === 0) {
            @mysqli_query($con, "ALTER TABLE `$table` ADD INDEX `$indexName` $columns");
        }
    }
}
