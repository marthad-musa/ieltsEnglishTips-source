<?php

namespace Model;

if (!defined("ROOT")) die ("direct script access denied!");

class Assessment_submission extends Model {
  protected $table = "assessment_submissions";
  protected $allowedColumns = [
    'user_id',
    'skill',
    'course_slug',
    'answers_json',
    'status',
    'submitted_at',
    'score',
  ];

  public function ensureSchema(): bool {
    try {
      $this->query("
        CREATE TABLE IF NOT EXISTS `assessment_submissions` (
          `id` int(11) NOT NULL PRIMARY KEY AUTO_INCREMENT,
          `user_id` int(11) NOT NULL,
          `skill` varchar(20) NOT NULL,
          `course_slug` varchar(191) DEFAULT NULL,
          `answers_json` mediumtext NOT NULL,
          `review_json` mediumtext NULL,
          `status` varchar(20) NOT NULL DEFAULT 'Pending',
          `submitted_at` datetime NOT NULL,
          `reviewed_at` datetime DEFAULT NULL,
          `score` smallint(5) unsigned DEFAULT NULL,
          `recommended_level` varchar(50) DEFAULT NULL,
          KEY `user_id` (`user_id`),
          KEY `skill` (`skill`),
          KEY `status` (`status`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
      ");

      $scoreColumn = $this->query(
        "SELECT COUNT(*) AS column_count
         FROM information_schema.columns
         WHERE table_schema = DATABASE()
           AND table_name = 'assessment_submissions'
           AND column_name = 'score'"
      );
      if (empty($scoreColumn) || !isset($scoreColumn[0]->column_count)) {
        return false;
      }
      if ((int)$scoreColumn[0]->column_count === 0) {
        $this->query(
          "ALTER TABLE `assessment_submissions`
           ADD COLUMN `score` smallint(5) unsigned DEFAULT NULL"
        );
      }

      return true;
    } catch (\PDOException $error) {
      error_log('Assessment submission schema unavailable: ' . $error->getMessage());
      return false;
    }
  }

  public static function scorePayload(array $submissions): array {
    $scores = [];
    foreach ($submissions as $submission) {
      if (!is_array($submission)) {
        continue;
      }

      $skill = $submission['skill'] ?? '';
      $score_data = $submission['score'] ?? null;
      if (!is_string($skill) || !in_array($skill, ['listening', 'reading', 'writing', 'speaking'], true)
        || !is_array($score_data)) {
        continue;
      }

      $score = filter_var($score_data['score'] ?? null, FILTER_VALIDATE_INT);
      $total = filter_var($score_data['total'] ?? null, FILTER_VALIDATE_INT);
      if ($score === false || $total === false || $total < 1 || $score < 0 || $score > $total) {
        continue;
      }

      $scores[$skill] = [
        'score' => $score,
        'total' => $total,
        'percentage' => (int)round($score * 100 / $total),
      ];
    }

    return $scores;
  }

  public function attachToUser(int $user_id, array $submission): void {
    $skill = $submission['skill'] ?? null;
    if (!is_string($skill)
      || !in_array($skill, ['listening', 'reading', 'writing', 'speaking'], true)
      || !is_array($submission['answers'] ?? null)) {
      throw new \InvalidArgumentException('Assessment submission data is invalid.');
    }

    $score = null;
    $score_data = $submission['score'] ?? null;
    if (is_array($score_data)) {
      $score = filter_var($score_data['score'] ?? null, FILTER_VALIDATE_INT);
      $total = filter_var($score_data['total'] ?? null, FILTER_VALIDATE_INT);
      if ($score === false || $total === false || $total < 1 || $score < 0 || $score > $total) {
        throw new \InvalidArgumentException('Assessment score data is invalid.');
      }
    }

    $answers_json = json_encode(
      $submission['answers'],
      JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE
    );
    if ($answers_json === false) {
      throw new \RuntimeException('Assessment answers could not be encoded.');
    }

    $this->query(
      'INSERT INTO assessment_submissions
        (user_id, skill, course_slug, answers_json, status, submitted_at, score)
       VALUES
        (:user_id, :skill, :course_slug, :answers_json, :status, :submitted_at, :score)',
      [
        'user_id' => $user_id,
        'skill' => $skill,
        'course_slug' => $submission['course_slug'] ?? null,
        'answers_json' => $answers_json,
        'status' => 'Pending',
        'submitted_at' => $submission['submitted_at'] ?? date('Y-m-d H:i:s'),
        'score' => $score,
      ]
    );
  }
}
