CREATE TABLE IF NOT EXISTS `quizzes` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `course_id` int(11) DEFAULT NULL,
  `chapter_id` bigint(20) DEFAULT NULL COMMENT 'Existing curriculum section identifier: courses_meta.unid',
  `lesson_id` int(11) DEFAULT NULL,
  `curriculum_track` enum('ielts_academic','ielts_general','headway','general_english') NOT NULL DEFAULT 'general_english',
  `quiz_type` enum('assessment','homework','test','quiz','exam') NOT NULL DEFAULT 'exam',
  `placement_location` enum('pre_enrollment','lesson_end','chapter_end','public_random','course_end') NOT NULL DEFAULT 'course_end',
  `is_optional` tinyint(1) NOT NULL DEFAULT 0,
  `title` varchar(255) NOT NULL,
  `instructions` longtext DEFAULT NULL,
  `duration_minutes` int(10) unsigned NOT NULL DEFAULT 0,
  `passing_score` decimal(5,2) NOT NULL DEFAULT 0.00,
  `is_published` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_quizzes_course` (`course_id`),
  KEY `idx_quizzes_lesson` (`lesson_id`),
  KEY `idx_quizzes_public` (`quiz_type`,`placement_location`,`is_published`),
  KEY `idx_quizzes_track` (`curriculum_track`),
  CONSTRAINT `fk_quizzes_course` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_quizzes_lesson` FOREIGN KEY (`lesson_id`) REFERENCES `courses_lectures` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `quiz_sections` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `quiz_id` int(11) NOT NULL,
  `skill_type` enum('listening','reading','writing','speaking','general') NOT NULL DEFAULT 'general',
  `section_order` int(10) unsigned NOT NULL DEFAULT 1,
  `title` varchar(255) NOT NULL,
  `duration_minutes` int(10) unsigned NOT NULL DEFAULT 0,
  `instructions` longtext DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_quiz_sections_order` (`quiz_id`,`section_order`),
  CONSTRAINT `fk_quiz_sections_quiz` FOREIGN KEY (`quiz_id`) REFERENCES `quizzes` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `section_materials` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `section_id` int(11) NOT NULL,
  `material_type` enum('audio','reading_passage','image_chart','instructions') NOT NULL DEFAULT 'instructions',
  `title` varchar(255) NOT NULL,
  `content_text` longtext DEFAULT NULL,
  `media_url` varchar(500) DEFAULT NULL,
  `max_plays` tinyint(3) unsigned NOT NULL DEFAULT 2,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_section_materials_type` (`section_id`,`material_type`),
  CONSTRAINT `fk_section_materials_section` FOREIGN KEY (`section_id`) REFERENCES `quiz_sections` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `questions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `section_id` int(11) NOT NULL,
  `material_id` int(11) DEFAULT NULL,
  `question_type` enum('mcq','multi_select','true_false_ng','matching','fill_blank','short_answer','essay_writing','speaking_card') NOT NULL DEFAULT 'mcq',
  `question_order` int(10) unsigned NOT NULL DEFAULT 1,
  `prompt_text` longtext NOT NULL,
  `cue_card_bullets` json DEFAULT NULL,
  `prep_seconds` int(10) unsigned NOT NULL DEFAULT 60,
  `speak_seconds` int(10) unsigned NOT NULL DEFAULT 120,
  `min_words` int(10) unsigned DEFAULT NULL,
  `marks` decimal(5,2) NOT NULL DEFAULT 1.00,
  `explanation` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_questions_section_order` (`section_id`,`question_order`),
  KEY `idx_questions_material` (`material_id`),
  CONSTRAINT `fk_questions_section` FOREIGN KEY (`section_id`) REFERENCES `quiz_sections` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_questions_material` FOREIGN KEY (`material_id`) REFERENCES `section_materials` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `question_options` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `question_id` int(11) NOT NULL,
  `option_label` varchar(255) NOT NULL,
  `option_text` longtext NOT NULL,
  `is_correct` tinyint(1) NOT NULL DEFAULT 0,
  `match_pair_key` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_question_options_question` (`question_id`),
  CONSTRAINT `fk_question_options_question` FOREIGN KEY (`question_id`) REFERENCES `questions` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `quiz_attempts` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `quiz_id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `guest_token` varchar(64) DEFAULT NULL,
  `status` enum('in_progress','submitted','graded') NOT NULL DEFAULT 'in_progress',
  `started_at` datetime NOT NULL,
  `submitted_at` datetime DEFAULT NULL,
  `raw_score` decimal(8,2) NOT NULL DEFAULT 0.00,
  `total_marks` decimal(8,2) NOT NULL DEFAULT 0.00,
  `ielts_band_score` decimal(2,1) DEFAULT NULL,
  `recommended_level` varchar(100) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_quiz_attempts_quiz_status` (`quiz_id`,`status`),
  KEY `idx_quiz_attempts_user` (`user_id`),
  KEY `idx_quiz_attempts_guest` (`guest_token`),
  CONSTRAINT `fk_quiz_attempts_quiz` FOREIGN KEY (`quiz_id`) REFERENCES `quizzes` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_quiz_attempts_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `attempt_answers` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `attempt_id` int(11) NOT NULL,
  `question_id` int(11) NOT NULL,
  `selected_option_id` int(11) DEFAULT NULL,
  `answer_text` longtext DEFAULT NULL,
  `word_count` int(10) unsigned DEFAULT NULL,
  `audio_response_url` varchar(500) DEFAULT NULL,
  `rubric_scores` json DEFAULT NULL,
  `score_awarded` decimal(5,2) DEFAULT NULL,
  `evaluator_feedback` text DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_attempt_answers_attempt_question` (`attempt_id`,`question_id`),
  KEY `idx_attempt_answers_question` (`question_id`),
  KEY `idx_attempt_answers_selected_option` (`selected_option_id`),
  CONSTRAINT `fk_attempt_answers_attempt` FOREIGN KEY (`attempt_id`) REFERENCES `quiz_attempts` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_attempt_answers_question` FOREIGN KEY (`question_id`) REFERENCES `questions` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_attempt_answers_option` FOREIGN KEY (`selected_option_id`) REFERENCES `question_options` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
