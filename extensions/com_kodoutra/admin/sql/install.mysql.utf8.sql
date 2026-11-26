CREATE TABLE IF NOT EXISTS `#__kodoutra_teams` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `team_name` VARCHAR(60) NOT NULL,
  `captain_name` VARCHAR(60) NOT NULL,
  `email` VARCHAR(190) NOT NULL,
  `contact` VARCHAR(100) NOT NULL DEFAULT '',
  `members` TEXT NOT NULL COMMENT 'JSON: имена всех участников, капитан первый',
  `member_count` TINYINT UNSIGNED NOT NULL,
  `idea` VARCHAR(500) NOT NULL DEFAULT '',
  `created` DATETIME NOT NULL COMMENT 'UTC',
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_team_name` (`team_name`),
  KEY `idx_created` (`created`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;
