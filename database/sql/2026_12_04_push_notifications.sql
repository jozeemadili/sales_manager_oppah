-- Oppah app notifications (push + the in-app "Arifa" list).
-- Safe on live data: creates two new tables, touches nothing else.

-- One row per phone that can receive push messages (Firebase token).
CREATE TABLE IF NOT EXISTS `app_devices` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `user_id` INT(11) NOT NULL,
    `token_id` BIGINT(20) NULL DEFAULT NULL,
    `fcm_token` VARCHAR(255) NOT NULL,
    `platform` VARCHAR(20) NOT NULL DEFAULT 'android',
    `lang` VARCHAR(5) NOT NULL DEFAULT 'sw',
    `app_version` VARCHAR(30) NULL DEFAULT NULL,
    `last_seen_at` DATETIME NULL DEFAULT NULL,
    `created_at` DATETIME NULL DEFAULT NULL,
    `updated_at` DATETIME NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `fcm_token` (`fcm_token`),
    KEY `user_id` (`user_id`),
    KEY `token_id` (`token_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Every notification a user got. dedupe_key stops the same event being sent twice.
CREATE TABLE IF NOT EXISTS `app_notifications` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `user_id` INT(11) NOT NULL,
    `type` VARCHAR(40) NOT NULL,
    `title` VARCHAR(255) NOT NULL,
    `body` VARCHAR(1000) NOT NULL,
    `data` TEXT NULL DEFAULT NULL,
    `dedupe_key` VARCHAR(120) NOT NULL,
    `pushed` TINYINT(1) NOT NULL DEFAULT 0,
    `read_at` DATETIME NULL DEFAULT NULL,
    `created_at` DATETIME NULL DEFAULT NULL,
    `updated_at` DATETIME NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `user_dedupe` (`user_id`, `dedupe_key`),
    KEY `user_read` (`user_id`, `read_at`),
    KEY `created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
