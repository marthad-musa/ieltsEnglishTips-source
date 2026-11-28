<?php

namespace Controller;

if (!defined('ROOT')) {
  die('direct script access denied!');
}

require_once __DIR__ . '/../services/QuizMediaService.php';
require_once __DIR__ . '/../services/QuizPolicyService.php';

class Media extends Controller {
  public function audio($materialId = null, $attemptId = null): void {
    $materialId = filter_var($materialId, FILTER_VALIDATE_INT);
    $attemptId = filter_var($attemptId, FILTER_VALIDATE_INT);
    if ($materialId === false || $materialId <= 0 || $attemptId === false || $attemptId <= 0) {
      $this->notFound();
    }

    try {
      $rows = (new \Database())->query(
        "SELECT m.media_url, q.id AS quiz_id, q.is_published,
                a.id AS attempt_id, a.user_id, a.guest_token, a.status, a.started_at,
                q.duration_minutes
         FROM section_materials m
         INNER JOIN quiz_sections s ON s.id = m.section_id
         INNER JOIN quizzes q ON q.id = s.quiz_id
         INNER JOIN quiz_attempts a ON a.quiz_id = q.id
         WHERE m.id = :material_id AND a.id = :attempt_id
           AND m.material_type = 'audio' AND q.is_published = 1
         LIMIT 1",
        ['material_id' => $materialId, 'attempt_id' => $attemptId]
      );
      if (empty($rows)) {
        $this->notFound();
      }
      $row = $rows[0];
      $policy = new \Service\QuizPolicyService();
      if (!$policy->ownsAttempt($row) || $row->status !== 'in_progress') {
        $this->notFound();
      }
      $sections = (new \Database())->query(
        'SELECT id, duration_minutes FROM quiz_sections WHERE quiz_id = :quiz_id ORDER BY section_order',
        ['quiz_id' => (int)$row->quiz_id]
      );
      $attempt = (object)[
        'started_at' => $row->started_at,
        'user_id' => $row->user_id,
        'guest_token' => $row->guest_token,
      ];
      $quiz = (object)[
        'id' => $row->quiz_id,
        'duration_minutes' => $row->duration_minutes,
      ];
      if ($policy->isAttemptExpired($attempt, $quiz, is_array($sections) ? $sections : [])) {
        $this->notFound();
      }
      $this->stream($row->media_url ?? null);
    } catch (\Throwable $error) {
      error_log('Quiz audio could not be served: ' . $error->getMessage());
      http_response_code(503);
      exit;
    }
  }

  public function response($answerId = null): void {
    $answerId = filter_var($answerId, FILTER_VALIDATE_INT);
    if ($answerId === false || $answerId <= 0) {
      $this->notFound();
    }

    try {
      $rows = (new \Database())->query(
        "SELECT a.audio_response_url, t.id AS attempt_id, t.user_id, t.guest_token,
                t.status
         FROM attempt_answers a
         INNER JOIN quiz_attempts t ON t.id = a.attempt_id
         WHERE a.id = :answer_id AND a.audio_response_url IS NOT NULL
         LIMIT 1",
        ['answer_id' => $answerId]
      );
      if (empty($rows)) {
        $this->notFound();
      }
      $row = $rows[0];
      $userId = \Model\Auth::getId();
      $user = \Model\Auth::logged_in() ? (new \Model\User())->first(['id' => $userId]) : null;
      $isEvaluator = (int)($user->role_id ?? 0) === 3;
      if (!$isEvaluator && !(new \Service\QuizPolicyService())->ownsAttempt($row)) {
        $this->notFound();
      }
      $this->stream($row->audio_response_url);
    } catch (\Throwable $error) {
      error_log('Quiz response audio could not be served: ' . $error->getMessage());
      http_response_code(503);
      exit;
    }
  }

  private function stream($key): void {
    if (!(new \Service\QuizMediaService())->streamStoredKey($key)) {
      $this->notFound();
    }
    exit;
  }

  private function notFound(): void {
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Audio not found.';
    exit;
  }
}
