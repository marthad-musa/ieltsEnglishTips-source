CREATE TABLE IF NOT EXISTS `exam_quiz_settings` (
  `exam_id` int(11) NOT NULL PRIMARY KEY,
  `quiz_type` enum('assessment','homework','test','quiz','exam') NOT NULL DEFAULT 'exam',
  `location_context` varchar(30) NOT NULL,
  `location_ref` varchar(100) DEFAULT NULL,
  `updated_at` datetime NOT NULL,
  KEY `quiz_type_location` (`quiz_type`, `location_context`),
  KEY `location_ref` (`location_ref`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_bin;
