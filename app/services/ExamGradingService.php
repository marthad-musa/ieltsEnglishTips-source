<?php

namespace Service;

if (!defined('ROOT')) {
  die('direct script access denied!');
}

class ExamGradingService {
  private const SUBJECTIVE_TYPES = ['essay_writing', 'speaking_card'];

  public function countWords(string $text): int {
    $plain = trim(strip_tags($text));
    if ($plain === '') {
      return 0;
    }
    $matches = preg_match_all('/[\p{L}\p{N}]+/u', $plain);
    if ($matches === false) {
      throw new \InvalidArgumentException('The answer contains invalid text encoding.');
    }
    return $matches;
  }

  public function isSubjective(string $questionType): bool {
    return in_array($questionType, self::SUBJECTIVE_TYPES, true);
  }

  public function gradeAttempt(int $attemptId, object $quiz): array {
    $db = new \Database();

    return $db->transaction(function () use ($db, $attemptId, $quiz) {
      $attemptRows = $db->query(
        "SELECT id, quiz_id, status FROM quiz_attempts
         WHERE id = :id FOR UPDATE",
        ['id' => $attemptId]
      );
      if (empty($attemptRows) || (int)$attemptRows[0]->quiz_id !== (int)$quiz->id
        || $attemptRows[0]->status !== 'in_progress') {
        throw new \RuntimeException('This attempt is no longer available for submission.');
      }

      $questions = $db->query(
        'SELECT q.* FROM questions q
         INNER JOIN quiz_sections s ON s.id = q.section_id
         WHERE s.quiz_id = :quiz_id ORDER BY s.section_order, q.question_order',
        ['quiz_id' => (int)$quiz->id]
      );
      if (empty($questions)) {
        throw new \RuntimeException('This quiz has no questions yet.');
      }

      $rawScore = 0.0;
      $totalMarks = 0.0;
      $objectiveMarks = 0.0;
      $pendingReview = false;
      foreach ($questions as $question) {
        $marks = max(0.0, (float)($question->marks ?? 0));
        $totalMarks += $marks;
        $questionType = (string)$question->question_type;
        $answerRows = $db->query(
          'SELECT id, selected_option_id, answer_text
           FROM attempt_answers
           WHERE attempt_id = :attempt_id AND question_id = :question_id LIMIT 1',
          ['attempt_id' => $attemptId, 'question_id' => (int)$question->id]
        );
        $answer = $answerRows[0] ?? null;
        if ($this->isSubjective($questionType)) {
          $pendingReview = true;
          if (!$answer) {
            $db->query(
              'INSERT INTO attempt_answers (attempt_id, question_id, answer_text, word_count)
               VALUES (:attempt_id, :question_id, NULL, NULL)',
              ['attempt_id' => $attemptId, 'question_id' => (int)$question->id]
            );
          }
          continue;
        }

        $objectiveMarks += $marks;
        $score = $answer ? $this->scoreObjective($db, $question, $answer) : 0.0;
        $rawScore += $score;
        if ($answer) {
          $db->query(
            'UPDATE attempt_answers SET score_awarded = :score WHERE id = :id',
            ['score' => $score, 'id' => (int)$answer->id]
          );
        } else {
          $db->query(
            'INSERT INTO attempt_answers
              (attempt_id, question_id, score_awarded)
             VALUES (:attempt_id, :question_id, :score)',
            ['attempt_id' => $attemptId, 'question_id' => (int)$question->id, 'score' => $score]
          );
        }
      }

      $status = $pendingReview ? 'submitted' : 'graded';
      $band = null;
      $level = null;
      if ($objectiveMarks > 0) {
        $percentage = min(100.0, max(0.0, ($rawScore / $objectiveMarks) * 100));
        if (in_array($quiz->curriculum_track, ['ielts_academic', 'ielts_general'], true)) {
          $band = $this->estimateIeltsBand($percentage);
        }
        $level = $this->recommendedLevel($percentage);
      }

      $db->query(
        'UPDATE quiz_attempts
         SET status = :status, submitted_at = :submitted_at, raw_score = :raw_score,
             total_marks = :total_marks, ielts_band_score = :band,
             recommended_level = :level
         WHERE id = :id',
        [
          'status' => $status,
          'submitted_at' => date('Y-m-d H:i:s'),
          'raw_score' => $rawScore,
          'total_marks' => $totalMarks,
          'band' => $band,
          'level' => $level,
          'id' => $attemptId,
        ]
      );

      return [
        'status' => $status,
        'raw_score' => $rawScore,
        'total_marks' => $totalMarks,
        'ielts_band_score' => $band,
        'recommended_level' => $level,
        'pending_review' => $pendingReview,
      ];
    });
  }

  public function gradeSubjectiveAnswer(
    int $attemptId,
    int $questionId,
    array $rubricScores,
    string $feedback
  ): array {
    $db = new \Database();
    $criteria = [
      'speaking_card' => ['fluency_coherence', 'lexical_resource', 'grammatical_range', 'pronunciation'],
      'essay_writing' => ['task_response', 'coherence_cohesion', 'lexical_resource', 'grammatical_range'],
    ];

    return $db->transaction(function () use ($db, $attemptId, $questionId, $rubricScores, $feedback, $criteria) {
      $rows = $db->query(
        'SELECT q.id, q.question_type, q.marks, a.id AS answer_id,
                z.curriculum_track
         FROM questions q
         INNER JOIN quiz_sections s ON s.id = q.section_id
         INNER JOIN quiz_attempts t ON t.quiz_id = s.quiz_id
         INNER JOIN attempt_answers a ON a.question_id = q.id AND a.attempt_id = t.id
         INNER JOIN quizzes z ON z.id = t.quiz_id
         WHERE t.id = :attempt_id AND q.id = :question_id
         LIMIT 1 FOR UPDATE',
        ['attempt_id' => $attemptId, 'question_id' => $questionId]
      );
      if (empty($rows) || !isset($criteria[$rows[0]->question_type])) {
        throw new \InvalidArgumentException('The selected answer is not awaiting subjective grading.');
      }

      $normalised = [];
      foreach ($criteria[$rows[0]->question_type] as $criterion) {
        $score = filter_var($rubricScores[$criterion] ?? null, FILTER_VALIDATE_FLOAT);
        if ($score === false || $score < 0 || $score > 9) {
          throw new \InvalidArgumentException('All rubric scores must be between 0 and 9.');
        }
        $normalised[$criterion] = (float)$score;
      }
      $mean = array_sum($normalised) / count($normalised);
      $band = min(9.0, max(0.0, round($mean * 2) / 2));
      $marks = max(0.0, (float)$rows[0]->marks);
      $awarded = round(($band / 9) * $marks, 2);
      $rubricJson = json_encode($normalised, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
      $feedback = trim($feedback);
      $feedbackLength = function_exists('mb_strlen') ? mb_strlen($feedback, 'UTF-8') : strlen($feedback);
      if ($feedbackLength > 10000) {
        throw new \InvalidArgumentException('Feedback is too long.');
      }

      $db->query(
        'UPDATE attempt_answers
         SET rubric_scores = :rubric, score_awarded = :score, evaluator_feedback = :feedback
         WHERE id = :id',
        [
          'rubric' => $rubricJson,
          'score' => $awarded,
          'feedback' => $feedback,
          'id' => (int)$rows[0]->answer_id,
        ]
      );

      $allQuestions = $db->query(
        'SELECT q.question_type, q.marks, a.score_awarded
         FROM questions q
         INNER JOIN quiz_sections s ON s.id = q.section_id
         INNER JOIN attempt_answers a ON a.question_id = q.id
         WHERE s.quiz_id = (SELECT quiz_id FROM quiz_attempts WHERE id = :attempt_id)
           AND a.attempt_id = :answer_attempt_id',
        ['attempt_id' => $attemptId, 'answer_attempt_id' => $attemptId]
      );
      $allReviewed = true;
      $rawScore = 0.0;
      $totalMarks = 0.0;
      foreach (is_array($allQuestions) ? $allQuestions : [] as $question) {
        $totalMarks += max(0, (float)$question->marks);
        if ($question->score_awarded === null) {
          $allReviewed = false;
        } else {
          $rawScore += (float)$question->score_awarded;
        }
      }
      $percentage = $totalMarks > 0 ? min(100, ($rawScore / $totalMarks) * 100) : 0;
      $bandScore = $totalMarks > 0
        && in_array($rows[0]->curriculum_track, ['ielts_academic', 'ielts_general'], true)
        ? $this->estimateIeltsBand($percentage)
        : null;
      $level = $totalMarks > 0 ? $this->recommendedLevel($percentage) : null;
      $db->query(
        'UPDATE quiz_attempts
         SET status = :status, raw_score = :raw_score, total_marks = :total_marks,
             ielts_band_score = :band, recommended_level = :level
         WHERE id = :id',
        [
          'status' => $allReviewed ? 'graded' : 'submitted',
          'raw_score' => $rawScore,
          'total_marks' => $totalMarks,
          'band' => $bandScore,
          'level' => $level,
          'id' => $attemptId,
        ]
      );

      return [
        'score_awarded' => $awarded,
        'rubric_mean' => $band,
        'status' => $allReviewed ? 'graded' : 'submitted',
      ];
    });
  }

  private function scoreObjective(\Database $db, object $question, object $answer): float {
    $questionType = (string)$question->question_type;
    $marks = max(0.0, (float)($question->marks ?? 0));
    if ($this->isSubjective($questionType)) {
      return 0.0;
    }
    $options = $db->query(
      'SELECT id, option_label, option_text, is_correct, match_pair_key
       FROM question_options WHERE question_id = :question_id ORDER BY id ASC',
      ['question_id' => (int)$question->id]
    );
    $options = is_array($options) ? $options : [];
    if (in_array($questionType, ['mcq', 'true_false_ng'], true)) {
      foreach ($options as $option) {
        if ((int)$option->id === (int)($answer->selected_option_id ?? 0)) {
          return (int)$option->is_correct === 1 ? $marks : 0.0;
        }
      }
      return 0.0;
    }
    if ($questionType === 'multi_select') {
      $selected = json_decode((string)($answer->answer_text ?? ''), true);
      if (!is_array($selected)) {
        return 0.0;
      }
      $selectedIds = array_values(array_unique(array_filter(array_map('intval', $selected))));
      $correctIds = [];
      foreach ($options as $option) {
        if ((int)$option->is_correct === 1) {
          $correctIds[] = (int)$option->id;
        }
      }
      sort($selectedIds);
      sort($correctIds);
      return $correctIds !== [] && $selectedIds === $correctIds ? $marks : 0.0;
    }
    if ($questionType === 'matching') {
      $submitted = json_decode((string)($answer->answer_text ?? ''), true);
      if (!is_array($submitted)) {
        return 0.0;
      }
      $expected = [];
      foreach ($options as $option) {
        if (!empty($option->match_pair_key)) {
          $expected[(string)$option->option_label] = (string)$option->match_pair_key;
        }
      }
      if ($expected === []) {
        return 0.0;
      }
      $correct = 0;
      foreach ($expected as $label => $pair) {
        if (isset($submitted[$label]) && (string)$submitted[$label] === $pair) {
          $correct++;
        }
      }
      return round($marks * $correct / count($expected), 2);
    }
    if (in_array($questionType, ['fill_blank', 'short_answer'], true)) {
      $submitted = $this->normaliseAnswer((string)($answer->answer_text ?? ''));
      if ($submitted === '') {
        return 0.0;
      }
      foreach ($options as $option) {
        if ((int)$option->is_correct === 1
          && $submitted === $this->normaliseAnswer((string)$option->option_text)) {
          return $marks;
        }
      }
    }
    return 0.0;
  }

  private function normaliseAnswer(string $answer): string {
    $answer = trim(preg_replace('/\s+/u', ' ', strip_tags($answer)) ?? '');
    return function_exists('mb_strtolower') ? mb_strtolower($answer, 'UTF-8') : strtolower($answer);
  }

  private function estimateIeltsBand(float $percentage): float {
    return min(9.0, max(1.0, round((1 + (min(100, max(0, $percentage)) / 100) * 8) * 2) / 2));
  }

  private function recommendedLevel(float $percentage): string {
    if ($percentage < 25) return 'Beginner';
    if ($percentage < 45) return 'Elementary';
    if ($percentage < 65) return 'Intermediate';
    if ($percentage < 82) return 'Upper-intermediate';
    return 'Advanced';
  }
}
