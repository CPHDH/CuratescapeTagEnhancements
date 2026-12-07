<?php
$db = get_db();
$db->query("
    CREATE TABLE IF NOT EXISTS `{$db->prefix}curatescape_tag_enhancements` (
        `id` INT UNSIGNED  NOT NULL AUTO_INCREMENT,
        `tag_name` VARCHAR(255) NOT NULL,
        `display_title` VARCHAR(255) NULL,
        `content` MEDIUMTEXT NULL,
        `slug` VARCHAR(100) NULL,
        `featured_item_id` INT UNSIGNED NULL,
        `related_tags` VARCHAR(500) NULL,
        `is_published` TINYINT(1) NOT NULL DEFAULT 0,
        PRIMARY KEY (`id`),
        UNIQUE KEY `slug` (`slug`),
        UNIQUE KEY `tag_name` (`tag_name`),
        KEY `published` (`is_published`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci
");
