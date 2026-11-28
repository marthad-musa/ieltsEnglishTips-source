START TRANSACTION;

INSERT INTO `quizzes`
  (`course_id`, `chapter_id`, `lesson_id`, `curriculum_track`, `quiz_type`, `placement_location`,
   `is_optional`, `title`, `instructions`, `duration_minutes`, `passing_score`, `is_published`)
SELECT NULL, NULL, NULL, 'ielts_academic', 'assessment', 'pre_enrollment', 0,
       'Sample IELTS Academic Four-Skill Assessment',
       'A demonstration assessment covering listening, reading, writing, and speaking. This is a placement estimate, not an official IELTS score.',
       60, 0.00, 1
WHERE NOT EXISTS (SELECT 1 FROM `quizzes` WHERE `title` = 'Sample IELTS Academic Four-Skill Assessment');
SET @ielts_assessment_id := (SELECT `id` FROM `quizzes` WHERE `title` = 'Sample IELTS Academic Four-Skill Assessment' ORDER BY `id` LIMIT 1);

INSERT INTO `quiz_sections` (`quiz_id`, `skill_type`, `section_order`, `title`, `duration_minutes`, `instructions`)
SELECT @ielts_assessment_id, 'listening', 1, 'Listening', 15, 'Listen to the recording and choose the best answer.'
WHERE NOT EXISTS (SELECT 1 FROM `quiz_sections` WHERE `quiz_id` = @ielts_assessment_id AND `section_order` = 1);
INSERT INTO `quiz_sections` (`quiz_id`, `skill_type`, `section_order`, `title`, `duration_minutes`, `instructions`)
SELECT @ielts_assessment_id, 'reading', 2, 'Reading', 15, 'Read the passage and answer the question.'
WHERE NOT EXISTS (SELECT 1 FROM `quiz_sections` WHERE `quiz_id` = @ielts_assessment_id AND `section_order` = 2);
INSERT INTO `quiz_sections` (`quiz_id`, `skill_type`, `section_order`, `title`, `duration_minutes`, `instructions`)
SELECT @ielts_assessment_id, 'writing', 3, 'Writing', 15, 'Complete both short diagnostic writing tasks.'
WHERE NOT EXISTS (SELECT 1 FROM `quiz_sections` WHERE `quiz_id` = @ielts_assessment_id AND `section_order` = 3);
INSERT INTO `quiz_sections` (`quiz_id`, `skill_type`, `section_order`, `title`, `duration_minutes`, `instructions`)
SELECT @ielts_assessment_id, 'speaking', 4, 'Speaking', 15, 'Use each cue card to record or upload a short response.'
WHERE NOT EXISTS (SELECT 1 FROM `quiz_sections` WHERE `quiz_id` = @ielts_assessment_id AND `section_order` = 4);

SET @listening_section_id := (SELECT `id` FROM `quiz_sections` WHERE `quiz_id` = @ielts_assessment_id AND `section_order` = 1 LIMIT 1);
SET @reading_section_id := (SELECT `id` FROM `quiz_sections` WHERE `quiz_id` = @ielts_assessment_id AND `section_order` = 2 LIMIT 1);
SET @writing_section_id := (SELECT `id` FROM `quiz_sections` WHERE `quiz_id` = @ielts_assessment_id AND `section_order` = 3 LIMIT 1);
SET @speaking_section_id := (SELECT `id` FROM `quiz_sections` WHERE `quiz_id` = @ielts_assessment_id AND `section_order` = 4 LIMIT 1);

INSERT INTO `section_materials` (`section_id`, `material_type`, `title`, `content_text`, `media_url`, `max_plays`)
SELECT @listening_section_id, 'audio', 'Sample listening audio',
       'The sample audio bundled with this project is used for this listening demonstration.',
       'legacy:1795366058_7a1f824822ae5_AUD-20261111-WA0000.mp3', 2
WHERE NOT EXISTS (SELECT 1 FROM `section_materials` WHERE `section_id` = @listening_section_id AND `title` = 'Sample listening audio');
SET @listening_material_id := (SELECT `id` FROM `section_materials` WHERE `section_id` = @listening_section_id AND `title` = 'Sample listening audio' ORDER BY `id` LIMIT 1);

INSERT INTO `section_materials` (`section_id`, `material_type`, `title`, `content_text`, `max_plays`)
SELECT @reading_section_id, 'reading_passage', 'Community gardens',
       'Community gardens give residents a shared place to grow food and meet their neighbours.\n\nSome gardens are created on unused land. Volunteers plan the beds, share tools, and agree how the harvest will be distributed. The projects can also provide practical learning for children and adults.\n\nThe success of a garden depends on regular care. A clear schedule and shared responsibilities help the garden remain useful throughout the year.',
       2
WHERE NOT EXISTS (SELECT 1 FROM `section_materials` WHERE `section_id` = @reading_section_id AND `title` = 'Community gardens');
SET @reading_material_id := (SELECT `id` FROM `section_materials` WHERE `section_id` = @reading_section_id AND `title` = 'Community gardens' ORDER BY `id` LIMIT 1);

INSERT INTO `questions` (`section_id`, `material_id`, `question_type`, `question_order`, `prompt_text`, `marks`)
SELECT @listening_section_id, @listening_material_id, 'mcq', 1, 'What is the main reason the speaker gives for changing the meeting time?', 1.00
WHERE NOT EXISTS (SELECT 1 FROM `questions` WHERE `section_id` = @listening_section_id AND `question_order` = 1);
SET @listening_question_id := (SELECT `id` FROM `questions` WHERE `section_id` = @listening_section_id AND `question_order` = 1 LIMIT 1);
INSERT INTO `question_options` (`question_id`, `option_label`, `option_text`, `is_correct`)
SELECT @listening_question_id, 'A', 'The room is not available.', 1
WHERE NOT EXISTS (SELECT 1 FROM `question_options` WHERE `question_id` = @listening_question_id AND `option_label` = 'A');
INSERT INTO `question_options` (`question_id`, `option_label`, `option_text`, `is_correct`)
SELECT @listening_question_id, 'B', 'The speaker will be travelling.', 0
WHERE NOT EXISTS (SELECT 1 FROM `question_options` WHERE `question_id` = @listening_question_id AND `option_label` = 'B');
INSERT INTO `question_options` (`question_id`, `option_label`, `option_text`, `is_correct`)
SELECT @listening_question_id, 'C', 'The group asked for a later start.', 0
WHERE NOT EXISTS (SELECT 1 FROM `question_options` WHERE `question_id` = @listening_question_id AND `option_label` = 'C');

INSERT INTO `questions` (`section_id`, `material_id`, `question_type`, `question_order`, `prompt_text`, `marks`)
SELECT @reading_section_id, @reading_material_id, 'true_false_ng', 1, 'The garden volunteers share responsibility for maintaining the garden.', 1.00
WHERE NOT EXISTS (SELECT 1 FROM `questions` WHERE `section_id` = @reading_section_id AND `question_order` = 1);
SET @reading_question_id := (SELECT `id` FROM `questions` WHERE `section_id` = @reading_section_id AND `question_order` = 1 LIMIT 1);
INSERT INTO `question_options` (`question_id`, `option_label`, `option_text`, `is_correct`)
SELECT @reading_question_id, 'TRUE', 'TRUE', 1
WHERE NOT EXISTS (SELECT 1 FROM `question_options` WHERE `question_id` = @reading_question_id AND `option_label` = 'TRUE');
INSERT INTO `question_options` (`question_id`, `option_label`, `option_text`, `is_correct`)
SELECT @reading_question_id, 'FALSE', 'FALSE', 0
WHERE NOT EXISTS (SELECT 1 FROM `question_options` WHERE `question_id` = @reading_question_id AND `option_label` = 'FALSE');
INSERT INTO `question_options` (`question_id`, `option_label`, `option_text`, `is_correct`)
SELECT @reading_question_id, 'NOT GIVEN', 'NOT GIVEN', 0
WHERE NOT EXISTS (SELECT 1 FROM `question_options` WHERE `question_id` = @reading_question_id AND `option_label` = 'NOT GIVEN');

INSERT INTO `questions` (`section_id`, `question_type`, `question_order`, `prompt_text`, `min_words`, `marks`)
SELECT @writing_section_id, 'essay_writing', 1, 'Task 1: Describe a simple process you know and explain its main stages.', 50, 1.00
WHERE NOT EXISTS (SELECT 1 FROM `questions` WHERE `section_id` = @writing_section_id AND `question_order` = 1);
INSERT INTO `questions` (`section_id`, `question_type`, `question_order`, `prompt_text`, `min_words`, `marks`)
SELECT @writing_section_id, 'essay_writing', 2, 'Task 2: Some people prefer to study alone, while others learn better in a group. Discuss both views and give your opinion.', 80, 1.00
WHERE NOT EXISTS (SELECT 1 FROM `questions` WHERE `section_id` = @writing_section_id AND `question_order` = 2);

INSERT INTO `questions` (`section_id`, `question_type`, `question_order`, `prompt_text`, `cue_card_bullets`, `prep_seconds`, `speak_seconds`, `marks`)
SELECT @speaking_section_id, 'speaking_card', 1, 'Describe a place in your town that you enjoy visiting.',
       JSON_ARRAY('Where the place is', 'When you go there', 'What you do there', 'Why you enjoy visiting it'), 60, 120, 9.00
WHERE NOT EXISTS (SELECT 1 FROM `questions` WHERE `section_id` = @speaking_section_id AND `question_order` = 1);
INSERT INTO `questions` (`section_id`, `question_type`, `question_order`, `prompt_text`, `cue_card_bullets`, `prep_seconds`, `speak_seconds`, `marks`)
SELECT @speaking_section_id, 'speaking_card', 2, 'Describe a skill you would like to learn.',
       JSON_ARRAY('What the skill is', 'How you would learn it', 'Who could help you', 'Why it interests you'), 60, 120, 9.00
WHERE NOT EXISTS (SELECT 1 FROM `questions` WHERE `section_id` = @speaking_section_id AND `question_order` = 2);
INSERT INTO `questions` (`section_id`, `question_type`, `question_order`, `prompt_text`, `cue_card_bullets`, `prep_seconds`, `speak_seconds`, `marks`)
SELECT @speaking_section_id, 'speaking_card', 3, 'Describe a book or article that you found useful.',
       JSON_ARRAY('What it was about', 'Where you found it', 'What you learned', 'Why it was useful'), 60, 120, 9.00
WHERE NOT EXISTS (SELECT 1 FROM `questions` WHERE `section_id` = @speaking_section_id AND `question_order` = 3);
INSERT INTO `questions` (`section_id`, `question_type`, `question_order`, `prompt_text`, `cue_card_bullets`, `prep_seconds`, `speak_seconds`, `marks`)
SELECT @speaking_section_id, 'speaking_card', 4, 'Describe a time you worked with other people.',
       JSON_ARRAY('Who was involved', 'What you needed to do', 'What you contributed', 'How you felt about the result'), 60, 120, 9.00
WHERE NOT EXISTS (SELECT 1 FROM `questions` WHERE `section_id` = @speaking_section_id AND `question_order` = 4);
INSERT INTO `questions` (`section_id`, `question_type`, `question_order`, `prompt_text`, `cue_card_bullets`, `prep_seconds`, `speak_seconds`, `marks`)
SELECT @speaking_section_id, 'speaking_card', 5, 'Describe a goal you hope to achieve in the future.',
       JSON_ARRAY('What the goal is', 'When you hope to achieve it', 'What steps you will take', 'Why it matters to you'), 60, 120, 9.00
WHERE NOT EXISTS (SELECT 1 FROM `questions` WHERE `section_id` = @speaking_section_id AND `question_order` = 5);

INSERT INTO `quizzes`
  (`course_id`, `chapter_id`, `lesson_id`, `curriculum_track`, `quiz_type`, `placement_location`,
   `is_optional`, `title`, `instructions`, `duration_minutes`, `passing_score`, `is_published`)
SELECT NULL, NULL, NULL, 'general_english', 'homework', 'lesson_end', 1,
       'Sample Optional Homework',
       'A short optional practice activity. It does not block lesson completion.',
       10, 0.00, 1
WHERE NOT EXISTS (SELECT 1 FROM `quizzes` WHERE `title` = 'Sample Optional Homework');
SET @homework_quiz_id := (SELECT `id` FROM `quizzes` WHERE `title` = 'Sample Optional Homework' ORDER BY `id` LIMIT 1);
INSERT INTO `quiz_sections` (`quiz_id`, `skill_type`, `section_order`, `title`, `duration_minutes`, `instructions`)
SELECT @homework_quiz_id, 'general', 1, 'Practice', 10, 'Complete the sentence.'
WHERE NOT EXISTS (SELECT 1 FROM `quiz_sections` WHERE `quiz_id` = @homework_quiz_id AND `section_order` = 1);
SET @homework_section_id := (SELECT `id` FROM `quiz_sections` WHERE `quiz_id` = @homework_quiz_id AND `section_order` = 1 LIMIT 1);
INSERT INTO `questions` (`section_id`, `question_type`, `question_order`, `prompt_text`, `marks`)
SELECT @homework_section_id, 'fill_blank', 1, 'Complete: She ____ to class every morning.', 1.00
WHERE NOT EXISTS (SELECT 1 FROM `questions` WHERE `section_id` = @homework_section_id AND `question_order` = 1);
SET @homework_question_id := (SELECT `id` FROM `questions` WHERE `section_id` = @homework_section_id AND `question_order` = 1 LIMIT 1);
INSERT INTO `question_options` (`question_id`, `option_label`, `option_text`, `is_correct`)
SELECT @homework_question_id, 'answer', 'walks', 1
WHERE NOT EXISTS (SELECT 1 FROM `question_options` WHERE `question_id` = @homework_question_id AND `option_label` = 'answer');
INSERT INTO `question_options` (`question_id`, `option_label`, `option_text`, `is_correct`)
SELECT @homework_question_id, 'alternative', 'walk', 0
WHERE NOT EXISTS (SELECT 1 FROM `question_options` WHERE `question_id` = @homework_question_id AND `option_label` = 'alternative');

INSERT INTO `quizzes`
  (`course_id`, `chapter_id`, `lesson_id`, `curriculum_track`, `quiz_type`, `placement_location`,
   `is_optional`, `title`, `instructions`, `duration_minutes`, `passing_score`, `is_published`)
SELECT NULL, NULL, NULL, 'headway', 'test', 'chapter_end', 0,
       'Sample Headway Unit Test',
       'A short unit check for the Headway curriculum track.',
       15, 60.00, 1
WHERE NOT EXISTS (SELECT 1 FROM `quizzes` WHERE `title` = 'Sample Headway Unit Test');
SET @headway_test_id := (SELECT `id` FROM `quizzes` WHERE `title` = 'Sample Headway Unit Test' ORDER BY `id` LIMIT 1);
INSERT INTO `quiz_sections` (`quiz_id`, `skill_type`, `section_order`, `title`, `duration_minutes`, `instructions`)
SELECT @headway_test_id, 'general', 1, 'Unit 1', 15, 'Choose the correct answer.'
WHERE NOT EXISTS (SELECT 1 FROM `quiz_sections` WHERE `quiz_id` = @headway_test_id AND `section_order` = 1);
SET @headway_section_id := (SELECT `id` FROM `quiz_sections` WHERE `quiz_id` = @headway_test_id AND `section_order` = 1 LIMIT 1);
INSERT INTO `questions` (`section_id`, `question_type`, `question_order`, `prompt_text`, `marks`)
SELECT @headway_section_id, 'mcq', 1, 'Which sentence is grammatically correct?', 1.00
WHERE NOT EXISTS (SELECT 1 FROM `questions` WHERE `section_id` = @headway_section_id AND `question_order` = 1);
SET @headway_question_id := (SELECT `id` FROM `questions` WHERE `section_id` = @headway_section_id AND `question_order` = 1 LIMIT 1);
INSERT INTO `question_options` (`question_id`, `option_label`, `option_text`, `is_correct`)
SELECT @headway_question_id, 'A', 'They are studying English.', 1
WHERE NOT EXISTS (SELECT 1 FROM `question_options` WHERE `question_id` = @headway_question_id AND `option_label` = 'A');
INSERT INTO `question_options` (`question_id`, `option_label`, `option_text`, `is_correct`)
SELECT @headway_question_id, 'B', 'They is studying English.', 0
WHERE NOT EXISTS (SELECT 1 FROM `question_options` WHERE `question_id` = @headway_question_id AND `option_label` = 'B');

INSERT INTO `quizzes`
  (`course_id`, `chapter_id`, `lesson_id`, `curriculum_track`, `quiz_type`, `placement_location`,
   `is_optional`, `title`, `instructions`, `duration_minutes`, `passing_score`, `is_published`)
SELECT NULL, NULL, NULL, 'general_english', 'quiz', 'public_random', 0,
       'Sample Public Pop Quiz',
       'A quick public question for anyone to try.',
       5, 0.00, 1
WHERE NOT EXISTS (SELECT 1 FROM `quizzes` WHERE `title` = 'Sample Public Pop Quiz');
SET @public_quiz_id := (SELECT `id` FROM `quizzes` WHERE `title` = 'Sample Public Pop Quiz' ORDER BY `id` LIMIT 1);
INSERT INTO `quiz_sections` (`quiz_id`, `skill_type`, `section_order`, `title`, `duration_minutes`, `instructions`)
SELECT @public_quiz_id, 'general', 1, 'Quick question', 5, 'Choose the correct answer.'
WHERE NOT EXISTS (SELECT 1 FROM `quiz_sections` WHERE `quiz_id` = @public_quiz_id AND `section_order` = 1);
SET @public_section_id := (SELECT `id` FROM `quiz_sections` WHERE `quiz_id` = @public_quiz_id AND `section_order` = 1 LIMIT 1);
INSERT INTO `questions` (`section_id`, `question_type`, `question_order`, `prompt_text`, `marks`)
SELECT @public_section_id, 'true_false_ng', 1, 'A clear study plan can help learners organize their time.', 1.00
WHERE NOT EXISTS (SELECT 1 FROM `questions` WHERE `section_id` = @public_section_id AND `question_order` = 1);
SET @public_question_id := (SELECT `id` FROM `questions` WHERE `section_id` = @public_section_id AND `question_order` = 1 LIMIT 1);
INSERT INTO `question_options` (`question_id`, `option_label`, `option_text`, `is_correct`)
SELECT @public_question_id, 'TRUE', 'TRUE', 1
WHERE NOT EXISTS (SELECT 1 FROM `question_options` WHERE `question_id` = @public_question_id AND `option_label` = 'TRUE');
INSERT INTO `question_options` (`question_id`, `option_label`, `option_text`, `is_correct`)
SELECT @public_question_id, 'FALSE', 'FALSE', 0
WHERE NOT EXISTS (SELECT 1 FROM `question_options` WHERE `question_id` = @public_question_id AND `option_label` = 'FALSE');
INSERT INTO `question_options` (`question_id`, `option_label`, `option_text`, `is_correct`)
SELECT @public_question_id, 'NOT GIVEN', 'NOT GIVEN', 0
WHERE NOT EXISTS (SELECT 1 FROM `question_options` WHERE `question_id` = @public_question_id AND `option_label` = 'NOT GIVEN');

INSERT INTO `quizzes`
  (`course_id`, `chapter_id`, `lesson_id`, `curriculum_track`, `quiz_type`, `placement_location`,
   `is_optional`, `title`, `instructions`, `duration_minutes`, `passing_score`, `is_published`)
SELECT NULL, NULL, NULL, 'ielts_academic', 'exam', 'course_end', 0,
       'Sample IELTS Academic Course Exam',
       'A sample final-course exam for demonstrating the course-end placement.',
       30, 60.00, 1
WHERE NOT EXISTS (SELECT 1 FROM `quizzes` WHERE `title` = 'Sample IELTS Academic Course Exam');
SET @course_exam_id := (SELECT `id` FROM `quizzes` WHERE `title` = 'Sample IELTS Academic Course Exam' ORDER BY `id` LIMIT 1);
INSERT INTO `quiz_sections` (`quiz_id`, `skill_type`, `section_order`, `title`, `duration_minutes`, `instructions`)
SELECT @course_exam_id, 'general', 1, 'Final review', 30, 'Choose the correct answer.'
WHERE NOT EXISTS (SELECT 1 FROM `quiz_sections` WHERE `quiz_id` = @course_exam_id AND `section_order` = 1);
SET @course_exam_section_id := (SELECT `id` FROM `quiz_sections` WHERE `quiz_id` = @course_exam_id AND `section_order` = 1 LIMIT 1);
INSERT INTO `questions` (`section_id`, `question_type`, `question_order`, `prompt_text`, `marks`)
SELECT @course_exam_section_id, 'mcq', 1, 'Which action best supports clear communication?', 1.00
WHERE NOT EXISTS (SELECT 1 FROM `questions` WHERE `section_id` = @course_exam_section_id AND `question_order` = 1);
SET @course_exam_question_id := (SELECT `id` FROM `questions` WHERE `section_id` = @course_exam_section_id AND `question_order` = 1 LIMIT 1);
INSERT INTO `question_options` (`question_id`, `option_label`, `option_text`, `is_correct`)
SELECT @course_exam_question_id, 'A', 'Organizing ideas before presenting them.', 1
WHERE NOT EXISTS (SELECT 1 FROM `question_options` WHERE `question_id` = @course_exam_question_id AND `option_label` = 'A');
INSERT INTO `question_options` (`question_id`, `option_label`, `option_text`, `is_correct`)
SELECT @course_exam_question_id, 'B', 'Using as many unfamiliar words as possible.', 0
WHERE NOT EXISTS (SELECT 1 FROM `question_options` WHERE `question_id` = @course_exam_question_id AND `option_label` = 'B');

COMMIT;
