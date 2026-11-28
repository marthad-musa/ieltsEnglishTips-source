SET @assessment_skill_column_exists := (
  SELECT COUNT(*)
  FROM information_schema.columns
  WHERE table_schema = DATABASE()
    AND table_name = 'exam_quiz_settings'
    AND column_name = 'assessment_skill'
);
SET @assessment_skill_sql := IF(
  @assessment_skill_column_exists = 0,
  'ALTER TABLE `exam_quiz_settings` ADD COLUMN `assessment_skill` enum(''listening'',''reading'',''writing'',''speaking'') DEFAULT NULL AFTER `location_ref`',
  'SELECT 1'
);
PREPARE assessment_skill_stmt FROM @assessment_skill_sql;
EXECUTE assessment_skill_stmt;
DEALLOCATE PREPARE assessment_skill_stmt;

CREATE TABLE IF NOT EXISTS `assessment_runs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `token_hash` char(64) NOT NULL,
  `course_slug` varchar(191) DEFAULT NULL,
  `status` enum('in_progress','completed','expired') NOT NULL DEFAULT 'in_progress',
  `created_at` datetime NOT NULL,
  `completed_at` datetime DEFAULT NULL,
  UNIQUE KEY `token_hash` (`token_hash`),
  KEY `status_created_at` (`status`, `created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `assessment_run_skills` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `run_id` bigint(20) unsigned NOT NULL,
  `exam_id` int(11) NOT NULL,
  `skill` enum('listening','reading','writing','speaking') NOT NULL,
  `sequence_number` tinyint(3) unsigned NOT NULL,
  `time_limit_seconds` smallint(5) unsigned NOT NULL,
  `status` enum('pending','in_progress','submitted','timed_out') NOT NULL DEFAULT 'pending',
  `started_at` datetime DEFAULT NULL,
  `expires_at` datetime DEFAULT NULL,
  `submitted_at` datetime DEFAULT NULL,
  `answers_json` mediumtext DEFAULT NULL,
  UNIQUE KEY `run_skill` (`run_id`, `skill`),
  UNIQUE KEY `run_sequence` (`run_id`, `sequence_number`),
  KEY `run_status` (`run_id`, `status`),
  KEY `exam_id` (`exam_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
