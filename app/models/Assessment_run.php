<?php

namespace Model;

if (!defined("ROOT")) die ("direct script access denied!");

class Assessment_run extends Model {
  protected $table = "assessment_runs";

  public function schemaReady(): bool {
    try {
      $rows = $this->query(
        "SELECT COUNT(*) AS table_count
         FROM information_schema.tables
         WHERE table_schema = DATABASE()
           AND table_name IN ('assessment_runs', 'assessment_run_skills')"
      );
      if (empty($rows) || (int)$rows[0]->table_count !== 2) {
        return false;
      }

      $columns = $this->query(
        "SELECT COUNT(*) AS column_count
         FROM information_schema.columns
         WHERE table_schema = DATABASE()
           AND table_name = 'assessment_run_skills'
           AND column_name IN (
             'run_id', 'exam_id', 'skill', 'sequence_number',
             'time_limit_seconds', 'status', 'started_at', 'expires_at',
             'submitted_at', 'answers_json'
           )"
      );
      return !empty($columns) && (int)$columns[0]->column_count === 10;
    } catch (\PDOException $error) {
      error_log('Assessment run schema check failed: ' . $error->getMessage());
      return false;
    }
  }

  public function createRun(string $token_hash, ?string $course_slug, array $skill_order, array $exams): int {
    $valid_skills = Quiz_type::assessmentSkills();
    if (count($skill_order) !== count($valid_skills)
      || count(array_unique($skill_order)) !== count($valid_skills)
      || array_diff($skill_order, $valid_skills)
      || array_diff($valid_skills, $skill_order)) {
      throw new \InvalidArgumentException('An assessment run must contain each skill exactly once.');
    }

    return $this->transaction(function () use ($token_hash, $course_slug, $skill_order, $exams) {
      $this->query(
        "INSERT INTO assessment_runs (token_hash, course_slug, status, created_at)
         VALUES (:token_hash, :course_slug, 'in_progress', :created_at)",
        [
          'token_hash' => $token_hash,
          'course_slug' => $course_slug,
          'created_at' => date('Y-m-d H:i:s'),
        ]
      );
      $run_id = (int)$this->lastInsertId();
      if ($run_id <= 0) {
        throw new \RuntimeException('Assessment run creation did not return an ID.');
      }

      foreach ($skill_order as $index => $skill) {
        $exam = $exams[$skill] ?? null;
        $exam_id = (int)($exam->id ?? 0);
        $duration_minutes = filter_var($exam->exam_duration ?? null, FILTER_VALIDATE_INT);
        if ($exam_id <= 0 || $duration_minutes === false || $duration_minutes < 1 || $duration_minutes > 15) {
          throw new \RuntimeException('A published skill test is missing or has an invalid time limit.');
        }

        $this->query(
          "INSERT INTO assessment_run_skills
            (run_id, exam_id, skill, sequence_number, time_limit_seconds, status)
           VALUES
            (:run_id, :exam_id, :skill, :sequence_number, :time_limit_seconds, :status)",
          [
            'run_id' => $run_id,
            'exam_id' => $exam_id,
            'skill' => $skill,
            'sequence_number' => $index + 1,
            'time_limit_seconds' => $duration_minutes * 60,
            'status' => $index === 0 ? 'in_progress' : 'pending',
          ]
        );
      }

      $first_skill = $skill_order[0];
      $first_duration = (int)$exams[$first_skill]->exam_duration * 60;
      $started_at = time();
      $this->query(
        "UPDATE assessment_run_skills
         SET started_at = :started_at, expires_at = :expires_at
         WHERE run_id = :run_id AND skill = :skill",
        [
          'started_at' => date('Y-m-d H:i:s', $started_at),
          'expires_at' => date('Y-m-d H:i:s', $started_at + $first_duration),
          'run_id' => $run_id,
          'skill' => $first_skill,
        ]
      );
      return $run_id;
    });
  }

  public function findByTokenHash(string $token_hash): ?object {
    $rows = $this->query(
      'SELECT id, token_hash, course_slug, status, created_at, completed_at
       FROM assessment_runs WHERE token_hash = :token_hash LIMIT 1',
      ['token_hash' => $token_hash]
    );
    return !empty($rows) ? $rows[0] : null;
  }

  public function skills(int $run_id): array {
    $rows = $this->query(
      'SELECT id, run_id, exam_id, skill, sequence_number, time_limit_seconds,
              status, started_at, expires_at, submitted_at, answers_json
       FROM assessment_run_skills
       WHERE run_id = :run_id
       ORDER BY sequence_number ASC',
      ['run_id' => $run_id]
    );
    return is_array($rows) ? $rows : [];
  }

  public function currentSkill(int $run_id): ?object {
    $rows = $this->query(
      "SELECT id, run_id, exam_id, skill, sequence_number, time_limit_seconds,
              status, started_at, expires_at, submitted_at, answers_json
       FROM assessment_run_skills
       WHERE run_id = :run_id AND status = 'in_progress'
       ORDER BY sequence_number ASC LIMIT 1",
      ['run_id' => $run_id]
    );
    if (!empty($rows)) {
      $step = $rows[0];
      if (!empty($step->expires_at) && strtotime($step->expires_at) <= time()) {
        $this->query(
          "UPDATE assessment_run_skills
           SET status = 'timed_out', submitted_at = :submitted_at
           WHERE id = :id AND status = 'in_progress'",
          ['submitted_at' => date('Y-m-d H:i:s'), 'id' => (int)$step->id]
        );
      } else {
        return $step;
      }
    }

    $pending = $this->query(
      "SELECT id, run_id, exam_id, skill, sequence_number, time_limit_seconds,
              status, started_at, expires_at, submitted_at, answers_json
       FROM assessment_run_skills
       WHERE run_id = :run_id AND status = 'pending'
       ORDER BY sequence_number ASC LIMIT 1",
      ['run_id' => $run_id]
    );
    if (!empty($pending)) {
      $step = $pending[0];
      $started_at = time();
      $expires_at = $started_at + (int)$step->time_limit_seconds;
      $this->query(
        "UPDATE assessment_run_skills
         SET status = 'in_progress', started_at = :started_at, expires_at = :expires_at
         WHERE id = :id AND status = 'pending'",
        [
          'started_at' => date('Y-m-d H:i:s', $started_at),
          'expires_at' => date('Y-m-d H:i:s', $expires_at),
          'id' => (int)$step->id,
        ]
      );
      $step->status = 'in_progress';
      $step->started_at = date('Y-m-d H:i:s', $started_at);
      $step->expires_at = date('Y-m-d H:i:s', $expires_at);
      return $step;
    }

    $unfinished = $this->query(
      "SELECT COUNT(*) AS pending_count
       FROM assessment_run_skills
       WHERE run_id = :run_id AND status IN ('pending', 'in_progress')",
      ['run_id' => $run_id]
    );
    if (empty($unfinished) || (int)$unfinished[0]->pending_count === 0) {
      $this->query(
        "UPDATE assessment_runs
         SET status = 'completed', completed_at = COALESCE(completed_at, :completed_at)
         WHERE id = :id AND status = 'in_progress'",
        ['completed_at' => date('Y-m-d H:i:s'), 'id' => $run_id]
      );
    }
    return null;
  }

  public function submitSkill(int $step_id, string $answers_json, bool $timed_out = false): void {
    $status = $timed_out ? 'timed_out' : 'submitted';
    $this->query(
      "UPDATE assessment_run_skills
       SET status = :status, answers_json = :answers_json, submitted_at = :submitted_at
       WHERE id = :id AND status = 'in_progress'",
      [
        'status' => $status,
        'answers_json' => $answers_json,
        'submitted_at' => date('Y-m-d H:i:s'),
        'id' => $step_id,
      ]
    );
  }
}
