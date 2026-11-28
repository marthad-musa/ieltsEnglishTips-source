<?php

namespace Model;

if (!defined("ROOT")) die ("direct script access denied!");

class Exam_quiz_setting extends Model {
  protected $table = "exam_quiz_settings";
  protected $allowedColumns = [
    'exam_id',
    'quiz_type',
    'location_context',
    'location_ref',
    'assessment_skill',
  ];

  public function schemaReady(): bool {
    try {
      $rows = $this->query(
        "SELECT COUNT(*) AS table_count
         FROM information_schema.tables
         WHERE table_schema = DATABASE()
           AND table_name = 'exam_quiz_settings'"
      );
      if (empty($rows) || (int)$rows[0]->table_count !== 1) {
        return false;
      }

      $columns = $this->query(
        "SELECT COUNT(*) AS column_count
         FROM information_schema.columns
         WHERE table_schema = DATABASE()
           AND table_name = 'exam_quiz_settings'
           AND column_name IN ('exam_id', 'quiz_type', 'location_context', 'location_ref', 'assessment_skill', 'updated_at')"
      );
      return !empty($columns) && (int)$columns[0]->column_count === 6;
    } catch (\PDOException $error) {
      error_log('Quiz settings schema check failed: ' . $error->getMessage());
      return false;
    }
  }

  public function getForExam(int $exam_id): ?object {
    $rows = $this->query(
      'SELECT exam_id, quiz_type, location_context, location_ref, assessment_skill
       FROM exam_quiz_settings WHERE exam_id = :exam_id LIMIT 1',
      ['exam_id' => $exam_id]
    );
    return !empty($rows) ? $rows[0] : null;
  }

  public function save(
    int $exam_id,
    string $quiz_type,
    string $location_context,
    ?string $location_ref,
    ?string $assessment_skill = null
  ): void {
    $this->query(
      'INSERT INTO exam_quiz_settings
        (exam_id, quiz_type, location_context, location_ref, assessment_skill, updated_at)
       VALUES
        (:exam_id, :quiz_type, :location_context, :location_ref, :assessment_skill, :updated_at)
       ON DUPLICATE KEY UPDATE
         quiz_type = VALUES(quiz_type),
         location_context = VALUES(location_context),
         location_ref = VALUES(location_ref),
         assessment_skill = VALUES(assessment_skill),
         updated_at = VALUES(updated_at)',
      [
        'exam_id' => $exam_id,
        'quiz_type' => $quiz_type,
        'location_context' => $location_context,
        'location_ref' => $location_ref,
        'assessment_skill' => $assessment_skill,
        'updated_at' => date('Y-m-d H:i:s'),
      ]
    );
  }

  public function deleteForExam(int $exam_id): void {
    $this->query(
      'DELETE FROM exam_quiz_settings WHERE exam_id = :exam_id',
      ['exam_id' => $exam_id]
    );
  }

  public function validateAssignment(int $course_id, string $quiz_type, $location_ref): bool {
    $definition = Quiz_type::definition($quiz_type);
    if ($course_id <= 0 || $definition === null
      || !Quiz_type::isValidReference($quiz_type, $location_ref)) {
      return false;
    }

    $course_rows = $this->query(
      'SELECT id FROM courses WHERE id = :course_id LIMIT 1',
      ['course_id' => $course_id]
    );
    if (empty($course_rows)) {
      return false;
    }

    if ($quiz_type === 'assessment' || $quiz_type === 'quiz') {
      return true;
    }

    if ($quiz_type === 'exam') {
      return (int)$location_ref === $course_id;
    }

    if ($quiz_type === 'homework') {
      $rows = $this->query(
        "SELECT cl.id
         FROM courses_lectures cl
         INNER JOIN courses_meta cm ON cm.unid = cl.unid
         WHERE cl.id = :lesson_id
           AND cm.course_id = :course_id
           AND cm.tab = 'curriculum'
           AND cm.disabled = 0
           AND cl.disabled = 0
         LIMIT 1",
        ['lesson_id' => (int)$location_ref, 'course_id' => $course_id]
      );
      return !empty($rows);
    }

    if ($quiz_type === 'test') {
      $rows = $this->query(
        "SELECT unid
         FROM courses_meta
         WHERE unid = :section_id
           AND course_id = :course_id
           AND tab = 'curriculum'
           AND data_type = 'curriculum'
           AND disabled = 0
         LIMIT 1",
        ['section_id' => (int)$location_ref, 'course_id' => $course_id]
      );
      return !empty($rows);
    }

    return false;
  }

  public function publishedByLocation(string $location_context, string $location_ref): array {
    $rows = $this->query(
      "SELECT e.id, e.exam_title, e.exam_description, e.course_id,
              s.quiz_type, s.location_context, s.location_ref
       FROM exam e
       INNER JOIN exam_quiz_settings s ON s.exam_id = e.id
       WHERE e.approved = 1 AND e.published = 1 AND e.disabled = 0
         AND s.quiz_type = 'quiz'
         AND s.location_context = :location_context
         AND s.location_ref IN (:location_ref, 'both')
       ORDER BY e.exam_created_on DESC",
      ['location_context' => $location_context, 'location_ref' => $location_ref]
    );
    return is_array($rows) ? $rows : [];
  }

  public function publishedAssessmentExams(): array {
    $rows = $this->query(
      "SELECT e.id, e.exam_title, e.exam_description, e.exam_duration,
              s.assessment_skill
       FROM exam e
       INNER JOIN exam_quiz_settings s ON s.exam_id = e.id
       WHERE e.approved = 1 AND e.published = 1 AND e.disabled = 0
         AND s.quiz_type = 'assessment'
         AND s.location_context = 'pre_enrollment'
         AND s.assessment_skill IS NOT NULL
       ORDER BY e.exam_created_on DESC"
    );
    if (!is_array($rows)) {
      return [];
    }

    $published = [];
    foreach ($rows as $row) {
      $skill = Quiz_type::normalizeAssessmentSkill($row->assessment_skill ?? null);
      $duration = filter_var($row->exam_duration ?? null, FILTER_VALIDATE_INT);
      if ($skill === null || $duration === false || $duration < 1 || $duration > 15
        || array_key_exists($skill, $published)) {
        continue;
      }
      $published[$skill] = $row;
    }
    return $published;
  }

  public function publishedForCourse(int $course_id): array {
    $rows = $this->query(
      "SELECT e.id, e.exam_title, e.exam_description, e.course_id,
              s.quiz_type, s.location_context, s.location_ref
       FROM exam e
       LEFT JOIN exam_quiz_settings s ON s.exam_id = e.id
       WHERE e.course_id = :course_id
         AND e.approved = 1 AND e.published = 1 AND e.disabled = 0
       ORDER BY e.exam_created_on ASC",
      ['course_id' => $course_id]
    );
    return is_array($rows) ? $rows : [];
  }

  public function placementOptions(): array {
    $rows = $this->query(
      "SELECT cm.course_id, cm.unid AS section_id, cm.value AS section_title,
              cl.id AS lesson_id, cl.title AS lesson_title
       FROM courses_meta cm
       LEFT JOIN courses_lectures cl
         ON cl.unid = cm.unid AND cl.disabled = 0
       WHERE cm.tab = 'curriculum'
         AND cm.data_type = 'curriculum'
         AND cm.disabled = 0
       ORDER BY cm.course_id ASC, cm.id ASC, cl.id ASC"
    );
    return is_array($rows) ? $rows : [];
  }

  public function attachToExams($rows): array {
    if (!is_array($rows) || empty($rows)) {
      return [];
    }

    $exam_ids = [];
    foreach ($rows as $row) {
      $exam_id = (int)($row->id ?? 0);
      if ($exam_id > 0) {
        $exam_ids[] = $exam_id;
      }
    }
    if (empty($exam_ids)) {
      return $rows;
    }

    $placeholders = [];
    $parameters = [];
    foreach (array_values(array_unique($exam_ids)) as $index => $exam_id) {
      $parameter = 'exam_id_' . $index;
      $placeholders[] = ':' . $parameter;
      $parameters[$parameter] = $exam_id;
    }

    $settings = $this->query(
      'SELECT exam_id, quiz_type, location_context, location_ref, assessment_skill
       FROM exam_quiz_settings
       WHERE exam_id IN (' . implode(', ', $placeholders) . ')',
      $parameters
    );
    $by_exam = [];
    if (is_array($settings)) {
      foreach ($settings as $setting) {
        $by_exam[(int)$setting->exam_id] = $setting;
      }
    }

    foreach ($rows as $row) {
      $setting = $by_exam[(int)($row->id ?? 0)] ?? null;
      $row->quiz_type = Quiz_type::normalize($setting->quiz_type ?? null) ?? 'exam';
      $row->location_context = $setting->location_context
        ?? (Quiz_type::definition('exam')['location'] ?? 'course_end');
      $row->location_ref = $setting->location_ref ?? (string)($row->course_id ?? '');
      $row->assessment_skill = Quiz_type::normalizeAssessmentSkill($setting->assessment_skill ?? null);
    }

    return $rows;
  }
}
