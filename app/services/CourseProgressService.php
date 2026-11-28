<?php

namespace Service;

if (!defined('ROOT')) {
  die('direct script access denied!');
}

class CourseProgressService {
  public function schemaReady(): bool {
    try {
      $rows = (new \Database())->query(
        "SELECT COUNT(*) AS table_count
         FROM information_schema.tables
         WHERE table_schema = DATABASE()
           AND table_name = 'course_lesson_completions'"
      );
      return !empty($rows) && (int)$rows[0]->table_count === 1;
    } catch (\Throwable $error) {
      error_log('Course completion schema check failed: ' . $error->getMessage());
      return false;
    }
  }

  public function completedLessonIds(int $courseId, int $userId): array {
    $this->requireSchema();
    $rows = (new \Database())->query(
      'SELECT lesson_id FROM course_lesson_completions
       WHERE course_id = :course_id AND user_id = :user_id',
      ['course_id' => $courseId, 'user_id' => $userId]
    );
    return array_map(function ($row) {
      return (int)$row->lesson_id;
    }, is_array($rows) ? $rows : []);
  }

  public function summary(int $courseId, int $userId): array {
    $this->requireSchema();
    if ($courseId <= 0 || $userId <= 0) {
      throw new \InvalidArgumentException('A valid learner and course are required.');
    }

    $db = new \Database();
    $lessonRows = $db->query(
      "SELECT COUNT(DISTINCT cl.id) AS total_count,
              COUNT(DISTINCT c.lesson_id) AS completed_count
       FROM courses_meta cm
       INNER JOIN courses_lectures cl ON cl.unid = cm.unid
       LEFT JOIN course_lesson_completions c
         ON c.lesson_id = cl.id AND c.course_id = cm.course_id AND c.user_id = :user_id
       WHERE cm.course_id = :course_id AND cm.tab = 'curriculum'
         AND cm.data_type = 'curriculum' AND cm.disabled = 0 AND cl.disabled = 0",
      ['course_id' => $courseId, 'user_id' => $userId]
    );
    $lessonTotal = (int)($lessonRows[0]->total_count ?? 0);
    $lessonCompleted = (int)($lessonRows[0]->completed_count ?? 0);

    $homeworkTotal = 0;
    $homeworkCompleted = 0;
    $quizModel = new \Model\Quiz();
    if ($quizModel->schemaReady()) {
      $homeworkRows = $db->query(
        "SELECT COUNT(DISTINCT q.id) AS total_count,
                COUNT(DISTINCT a.quiz_id) AS completed_count
         FROM quizzes q
         LEFT JOIN quiz_attempts a
           ON a.quiz_id = q.id AND a.user_id = :user_id
           AND a.status IN ('submitted', 'graded')
         WHERE q.course_id = :course_id AND q.quiz_type = 'homework'
           AND q.placement_location = 'lesson_end' AND q.is_optional = 1
           AND q.is_published = 1",
        ['course_id' => $courseId, 'user_id' => $userId]
      );
      $homeworkTotal = (int)($homeworkRows[0]->total_count ?? 0);
      $homeworkCompleted = (int)($homeworkRows[0]->completed_count ?? 0);
    } else {
      $quizTables = $db->query(
        "SELECT COUNT(*) AS table_count
         FROM information_schema.tables
         WHERE table_schema = DATABASE()
           AND table_name IN (
             'quizzes', 'quiz_sections', 'section_materials', 'questions',
             'question_options', 'quiz_attempts', 'attempt_answers'
           )"
      );
      if (!empty($quizTables) && (int)$quizTables[0]->table_count > 0) {
        throw new \RuntimeException('Quiz storage is incomplete; course completion cannot be verified.');
      }
    }

    $legacyHomework = $this->legacyHomeworkCounts($db, $courseId, $userId);
    $homeworkTotal += $legacyHomework['total'];
    $homeworkCompleted += $legacyHomework['completed'];

    return [
      'course_id' => $courseId,
      'lessons_total' => $lessonTotal,
      'lessons_completed' => $lessonCompleted,
      'homework_total' => $homeworkTotal,
      'homework_completed' => $homeworkCompleted,
      'is_complete' => $lessonTotal > 0
        && $lessonCompleted >= $lessonTotal
        && $homeworkCompleted >= $homeworkTotal,
    ];
  }

  public function isCourseComplete(int $courseId, int $userId): bool {
    return (bool)$this->summary($courseId, $userId)['is_complete'];
  }

  public function markLessonComplete(int $courseId, int $lessonId, int $userId): array {
    $this->requireSchema();
    if ($courseId <= 0 || $lessonId <= 0 || $userId <= 0) {
      throw new \InvalidArgumentException('A valid course lesson is required.');
    }

    $db = new \Database();
    $enrollment = $db->query(
      'SELECT id FROM course_enroll
       WHERE user_id = :user_id AND course_id = :course_id AND disabled = 0 LIMIT 1',
      ['user_id' => $userId, 'course_id' => $courseId]
    );
    if (empty($enrollment)) {
      throw new \InvalidArgumentException('An active course enrollment is required.');
    }

    $lesson = $db->query(
      "SELECT cl.id
       FROM courses_lectures cl
       INNER JOIN courses_meta cm ON cm.unid = cl.unid
       WHERE cl.id = :lesson_id AND cm.course_id = :course_id
         AND cm.tab = 'curriculum' AND cm.data_type = 'curriculum'
         AND cm.disabled = 0 AND cl.disabled = 0
       LIMIT 1",
      ['lesson_id' => $lessonId, 'course_id' => $courseId]
    );
    if (empty($lesson)) {
      throw new \InvalidArgumentException('This lesson is not part of the selected course.');
    }

    $db->query(
      'INSERT INTO course_lesson_completions (user_id, course_id, lesson_id, completed_at)
       VALUES (:user_id, :course_id, :lesson_id, :completed_at)
       ON DUPLICATE KEY UPDATE completed_at = VALUES(completed_at)',
      [
        'user_id' => $userId,
        'course_id' => $courseId,
        'lesson_id' => $lessonId,
        'completed_at' => date('Y-m-d H:i:s'),
      ]
    );

    return $this->summary($courseId, $userId);
  }

  private function legacyHomeworkCounts(\Database $db, int $courseId, int $userId): array {
    $settings = new \Model\Exam_quiz_setting();
    if (!$settings->schemaReady()) {
      return ['total' => 0, 'completed' => 0];
    }

    $rows = $db->query(
      "SELECT COUNT(DISTINCT e.id) AS total_count,
              COUNT(DISTINCT r.exam_id) AS completed_count
       FROM exam e
       INNER JOIN exam_quiz_settings s ON s.exam_id = e.id
       LEFT JOIN exam_results r
         ON r.exam_id = e.id AND r.user_id = :user_id AND r.disabled = 0
       WHERE e.course_id = :course_id AND e.approved = 1
         AND e.published = 1 AND e.disabled = 0
         AND s.quiz_type = 'homework' AND s.location_context = 'lesson_end'",
      ['course_id' => $courseId, 'user_id' => $userId]
    );
    return [
      'total' => (int)($rows[0]->total_count ?? 0),
      'completed' => (int)($rows[0]->completed_count ?? 0),
    ];
  }

  private function requireSchema(): void {
    if (!$this->schemaReady()) {
      throw new \RuntimeException('Course completion storage is unavailable. Apply the course completion migration.');
    }
  }
}
