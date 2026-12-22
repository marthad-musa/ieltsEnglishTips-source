-- Back up the database before applying this additive curriculum migration.
-- Existing courses_lectures rows remain the primary material for each lesson.
CREATE TABLE IF NOT EXISTS `course_lecture_materials` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `lecture_id` INT NOT NULL,
  `material_type` VARCHAR(24) NOT NULL,
  `title` VARCHAR(255) NOT NULL DEFAULT '',
  `file` VARCHAR(1024) DEFAULT NULL,
  `external_url` VARCHAR(2048) DEFAULT NULL,
  `quiz_id` INT DEFAULT NULL,
  `content_html` MEDIUMTEXT DEFAULT NULL,
  `duration_seconds` INT UNSIGNED DEFAULT NULL,
  `sort_order` INT NOT NULL DEFAULT 0,
  `is_preview` TINYINT(1) NOT NULL DEFAULT 0,
  `disabled` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_course_lecture_materials_lecture` (`lecture_id`, `disabled`, `sort_order`),
  CONSTRAINT `fk_course_lecture_materials_lecture`
    FOREIGN KEY (`lecture_id`) REFERENCES `courses_lectures` (`id`)
    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
