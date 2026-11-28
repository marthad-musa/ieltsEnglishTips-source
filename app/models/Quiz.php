<?php

namespace Model;

if (!defined('ROOT')) {
  die('direct script access denied!');
}

class Quiz extends Model {
  protected $table = 'quizzes';

  protected $allowedColumns = [
    'course_id',
    'chapter_id',
    'lesson_id',
    'curriculum_track',
    'quiz_type',
    'placement_location',
    'is_optional',
    'title',
    'instructions',
    'duration_minutes',
    'passing_score',
    'is_published',
  ];

  public function schemaReady(): bool {
    try {
      $rows = $this->query(
        "SELECT COUNT(*) AS table_count
         FROM information_schema.tables
         WHERE table_schema = DATABASE()
           AND table_name IN (
             'quizzes', 'quiz_sections', 'section_materials', 'questions',
             'question_options', 'quiz_attempts', 'attempt_answers'
           )"
      );
      return !empty($rows) && (int)$rows[0]->table_count === 7;
    } catch (\Throwable $error) {
      error_log('Quiz schema check failed: ' . $error->getMessage());
      return false;
    }
  }

  public function publishedById(int $id): ?object {
    $rows = $this->query(
      'SELECT * FROM quizzes WHERE id = :id AND is_published = 1 LIMIT 1',
      ['id' => $id]
    );
    return !empty($rows) ? $rows[0] : null;
  }

  public function publishedPublicQuizzes(int $limit = 12): array {
    $limit = max(1, min(50, $limit));
    $rows = $this->query(
      "SELECT id, curriculum_track, quiz_type, title, instructions, duration_minutes
       FROM quizzes
       WHERE is_published = 1 AND quiz_type = 'quiz'
         AND placement_location = 'public_random'
       ORDER BY RAND()
       LIMIT " . $limit
    );
    return is_array($rows) ? $rows : [];
  }

  public function publishedForCourse(int $courseId): array {
    if ($courseId <= 0) {
      return [];
    }
    $rows = $this->query(
      "SELECT id, course_id, chapter_id, lesson_id, curriculum_track,
              quiz_type, placement_location, is_optional, title
       FROM quizzes
       WHERE course_id = :course_id AND is_published = 1
         AND quiz_type IN ('assessment', 'homework', 'test', 'exam')
       ORDER BY quiz_type, title",
      ['course_id' => $courseId]
    );
    return is_array($rows) ? $rows : [];
  }
}
