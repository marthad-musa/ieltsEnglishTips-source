<?php

namespace Controller;

if (!defined('ROOT')) {
  die('direct script access denied!');
}

require_once __DIR__ . '/../services/QuizPolicyService.php';
require_once __DIR__ . '/../services/QuizMediaService.php';
require_once __DIR__ . '/../services/QuizRunnerService.php';
require_once __DIR__ . '/../services/ExamGradingService.php';
require_once __DIR__ . '/../services/CourseProgressService.php';

class Api extends Controller {
  public function exam($action = null): void {
    header('Content-Type: application/json; charset=utf-8');
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
      $this->respond(405, ['success' => false, 'message' => 'POST is required.']);
    }

    $policy = new \Service\QuizPolicyService();
    if (!$policy->validCsrf($_POST['csrf_token'] ?? '')) {
      $this->respond(403, ['success' => false, 'message' => 'Your session expired. Refresh the page and try again.']);
    }

    try {
      switch (str_replace('-', '_', (string)$action)) {
        case 'start':
          $this->startAttempt($policy);
          break;
        case 'save_answer':
          $this->saveAnswer($policy);
          break;
        case 'submit':
          $this->submitAttempt($policy);
          break;
        default:
          $this->respond(404, ['success' => false, 'message' => 'Quiz action not found.']);
      }
    } catch (\InvalidArgumentException $error) {
      $this->respond(422, ['success' => false, 'message' => $error->getMessage()]);
    } catch (\PDOException $error) {
      error_log('Quiz API database error: ' . $error->getMessage());
      $this->respond(503, ['success' => false, 'message' => 'Quiz service is temporarily unavailable.']);
    } catch (\Throwable $error) {
      error_log('Quiz API request failed: ' . $error->getMessage());
      $this->respond(503, ['success' => false, 'message' => 'The quiz request could not be completed.']);
    }
  }

  public function course_progress($action = null): void {
    header('Content-Type: application/json; charset=utf-8');
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
      $this->respond(405, ['success' => false, 'message' => 'POST is required.']);
    }

    $policy = new \Service\QuizPolicyService();
    if (!$policy->validCsrf($_POST['csrf_token'] ?? '')) {
      $this->respond(403, ['success' => false, 'message' => 'Your session expired. Refresh the page and try again.']);
    }
    if (str_replace('-', '_', (string)$action) !== 'complete') {
      $this->respond(404, ['success' => false, 'message' => 'Course progress action not found.']);
    }
    $userId = $policy->currentUserId();
    if ($userId === null) {
      $this->respond(401, ['success' => false, 'message' => 'Sign in to update course progress.']);
    }

    try {
      $courseId = filter_var($_POST['course_id'] ?? null, FILTER_VALIDATE_INT);
      $lessonId = filter_var($_POST['lesson_id'] ?? null, FILTER_VALIDATE_INT);
      if ($courseId === false || $courseId <= 0 || $lessonId === false || $lessonId <= 0) {
        throw new \InvalidArgumentException('A valid course and lesson are required.');
      }

      $summary = (new \Service\CourseProgressService())->markLessonComplete(
        $courseId,
        $lessonId,
        $userId
      );
      $this->respond(200, ['success' => true, 'summary' => $summary]);
    } catch (\InvalidArgumentException $error) {
      $this->respond(422, ['success' => false, 'message' => $error->getMessage()]);
    } catch (\Throwable $error) {
      error_log('Course progress update failed: ' . $error->getMessage());
      $this->respond(503, ['success' => false, 'message' => 'Course progress is temporarily unavailable.']);
    }
  }

  private function startAttempt(\Service\QuizPolicyService $policy): void {
    $quizId = filter_var($_POST['quiz_id'] ?? null, FILTER_VALIDATE_INT);
    if ($quizId === false || $quizId <= 0) {
      $this->respond(422, ['success' => false, 'message' => 'A valid quiz is required.']);
    }

    $quizModel = new \Model\Quiz();
    if (!$quizModel->schemaReady()) {
      $this->respond(503, ['success' => false, 'message' => 'Quiz storage is not available. Apply the quiz migration first.']);
    }
    $quiz = $quizModel->publishedById($quizId);
    if (!$quiz) {
      $this->respond(404, ['success' => false, 'message' => 'This quiz is not available.']);
    }

    $userId = $policy->currentUserId();
    $guestHash = $userId === null ? $policy->guestToken() : null;
    if (!$policy->canStart($quiz, $userId, $guestHash)) {
      $this->respond(403, ['success' => false, 'message' => 'Sign in and enroll in the course to take this quiz.']);
    }

    $db = new \Database();
    $sections = $db->query(
      'SELECT id, duration_minutes FROM quiz_sections WHERE quiz_id = :quiz_id ORDER BY section_order',
      ['quiz_id' => $quizId]
    );
    if (!is_array($sections) || $sections === []) {
      $this->respond(422, ['success' => false, 'message' => 'This quiz has no sections yet.']);
    }
    $durationMinutes = $policy->totalDurationMinutes($quiz, $sections);
    if ($durationMinutes <= 0) {
      $this->respond(422, ['success' => false, 'message' => 'Set a quiz or section duration before publishing this quiz.']);
    }

    $parameters = ['quiz_id' => $quizId];
    if ($userId !== null) {
      $whereOwner = 'user_id = :user_id';
      $parameters['user_id'] = $userId;
    } else {
      $whereOwner = 'user_id IS NULL AND guest_token = :guest_token';
      $parameters['guest_token'] = $guestHash;
    }
    $existing = $db->query(
      "SELECT id, quiz_id, user_id, guest_token, status, started_at
       FROM quiz_attempts
       WHERE quiz_id = :quiz_id AND {$whereOwner} AND status = 'in_progress'
       ORDER BY id DESC LIMIT 1",
      $parameters
    );
    if (!empty($existing) && !$policy->isAttemptExpired($existing[0], $quiz, $sections)) {
      $expiresAt = strtotime($existing[0]->started_at) + ($durationMinutes * 60);
      $savedAnswers = $db->query(
        'SELECT question_id, selected_option_id, answer_text
         FROM attempt_answers WHERE attempt_id = :attempt_id',
        ['attempt_id' => (int)$existing[0]->id]
      );
      $answers = [];
      foreach (is_array($savedAnswers) ? $savedAnswers : [] as $savedAnswer) {
        $answers[(string)$savedAnswer->question_id] = [
          'selected_option_id' => $savedAnswer->selected_option_id === null
            ? null
            : (int)$savedAnswer->selected_option_id,
          'answer_text' => $savedAnswer->answer_text,
        ];
      }
      $this->respond(200, [
        'success' => true,
        'attempt_id' => (int)$existing[0]->id,
        'expires_at' => $expiresAt,
        'duration_seconds' => $durationMinutes * 60,
        'elapsed_seconds' => max(0, time() - (int)strtotime($existing[0]->started_at)),
        'answers' => $answers,
      ]);
    }
    if (!empty($existing)) {
      (new \Service\ExamGradingService())->gradeAttempt((int)$existing[0]->id, $quiz);
    }

    $attempt = new \Model\Quiz_attempt();
    $attempt->insert([
      'quiz_id' => $quizId,
      'user_id' => $userId,
      'guest_token' => $guestHash,
      'status' => 'in_progress',
      'started_at' => date('Y-m-d H:i:s'),
      'raw_score' => 0,
      'total_marks' => 0,
    ]);
    $attemptId = (int)$attempt->lastInsertId();
    if ($attemptId <= 0) {
      throw new \RuntimeException('Quiz attempt creation returned no ID.');
    }

    $this->respond(201, [
      'success' => true,
      'attempt_id' => $attemptId,
      'expires_at' => time() + ($durationMinutes * 60),
      'duration_seconds' => $durationMinutes * 60,
      'elapsed_seconds' => 0,
      'answers' => [],
    ]);
  }

  private function saveAnswer(\Service\QuizPolicyService $policy): void {
    $attemptId = filter_var($_POST['attempt_id'] ?? null, FILTER_VALIDATE_INT);
    $questionId = filter_var($_POST['question_id'] ?? null, FILTER_VALIDATE_INT);
    if ($attemptId === false || $attemptId <= 0 || $questionId === false || $questionId <= 0) {
      throw new \InvalidArgumentException('A valid attempt and question are required.');
    }

    $db = new \Database();
    $attemptRows = $db->query(
      'SELECT id, quiz_id, user_id, guest_token, status, started_at
       FROM quiz_attempts WHERE id = :id LIMIT 1',
      ['id' => $attemptId]
    );
    if (empty($attemptRows) || !$policy->ownsAttempt($attemptRows[0])) {
      $this->respond(403, ['success' => false, 'message' => 'This quiz attempt is not available to your session.']);
    }
    $attempt = $attemptRows[0];
    if ($attempt->status !== 'in_progress') {
      $this->respond(409, ['success' => false, 'message' => 'This quiz attempt has already been submitted.']);
    }

    $quizRows = $db->query(
      'SELECT * FROM quizzes WHERE id = :id AND is_published = 1 LIMIT 1',
      ['id' => (int)$attempt->quiz_id]
    );
    $quiz = $quizRows[0] ?? null;
    if (!$quiz) {
      $this->respond(404, ['success' => false, 'message' => 'This quiz is no longer available.']);
    }
    $sections = $db->query(
      'SELECT id, duration_minutes FROM quiz_sections WHERE quiz_id = :quiz_id ORDER BY section_order',
      ['quiz_id' => (int)$quiz->id]
    );
    if ($policy->isAttemptExpired($attempt, $quiz, is_array($sections) ? $sections : [])) {
      $this->respond(409, ['success' => false, 'message' => 'Time has expired. Submit the attempt to receive your result.']);
    }

    $questionRows = $db->query(
      'SELECT q.id, q.question_type, q.min_words,
              s.section_order, s.duration_minutes
       FROM questions q
       INNER JOIN quiz_sections s ON s.id = q.section_id
       WHERE q.id = :question_id AND s.quiz_id = :quiz_id LIMIT 1',
      ['question_id' => $questionId, 'quiz_id' => (int)$quiz->id]
    );
    if (empty($questionRows)) {
      throw new \InvalidArgumentException('The question does not belong to this quiz.');
    }
    $question = $questionRows[0];
    if ($quiz->quiz_type === 'assessment') {
      $startedAt = strtotime((string)$attempt->started_at);
      $sectionDuration = (int)$question->duration_minutes;
      $priorSections = $db->query(
        'SELECT COALESCE(SUM(duration_minutes), 0) AS elapsed_before
         FROM quiz_sections
         WHERE quiz_id = :quiz_id AND section_order < :section_order',
        ['quiz_id' => (int)$quiz->id, 'section_order' => (int)$question->section_order]
      );
      $elapsed = $startedAt === false ? PHP_INT_MAX : max(0, time() - $startedAt);
      $sectionStart = !empty($priorSections) ? (int)$priorSections[0]->elapsed_before * 60 : 0;
      $sectionEnd = $sectionStart + ($sectionDuration * 60);
      if ($sectionDuration < 1 || $elapsed < $sectionStart || $elapsed >= $sectionEnd) {
        $this->respond(409, ['success' => false, 'message' => 'This assessment skill is not currently active or its time limit has expired.']);
      }
    }
    $type = (string)$question->question_type;
    $selectedOptionId = null;
    $answerText = null;

    if (isset($_POST['selected_option_id']) && $_POST['selected_option_id'] !== '') {
      $selectedOptionId = filter_var($_POST['selected_option_id'], FILTER_VALIDATE_INT);
      if ($selectedOptionId === false || $selectedOptionId <= 0) {
        throw new \InvalidArgumentException('Choose a valid answer option.');
      }
      $option = $db->query(
        'SELECT id FROM question_options WHERE id = :id AND question_id = :question_id LIMIT 1',
        ['id' => $selectedOptionId, 'question_id' => $questionId]
      );
      if (empty($option)) {
        throw new \InvalidArgumentException('The selected option does not belong to this question.');
      }
    }

    if (array_key_exists('answer_text', $_POST)) {
      if (!is_string($_POST['answer_text'])) {
        throw new \InvalidArgumentException('Answer text must be plain text.');
      }
      $answerText = trim($_POST['answer_text']);
      $textLength = function_exists('mb_strlen') ? mb_strlen($answerText, 'UTF-8') : strlen($answerText);
      if ($textLength > 200000) {
        throw new \InvalidArgumentException('Answer text is too long.');
      }
    }

    if ($type === 'multi_select') {
      $answerText = $this->validatedOptionSet($db, $questionId, $answerText);
      $selectedOptionId = null;
    } elseif ($type === 'matching') {
      $answerText = $this->validatedMatchingPairs($db, $questionId, $answerText);
      $selectedOptionId = null;
    } elseif (in_array($type, ['essay_writing', 'short_answer', 'fill_blank'], true)
      && $selectedOptionId !== null) {
      throw new \InvalidArgumentException('This question expects a text answer.');
    } elseif (in_array($type, ['mcq', 'true_false_ng'], true) && $selectedOptionId === null) {
      $answerText = null;
    }

    $wordCount = $type === 'essay_writing' && $answerText !== null
      ? (new \Service\ExamGradingService())->countWords($answerText)
      : null;
    $mediaService = new \Service\QuizMediaService();
    $newAudioKey = null;
    $oldAnswerRows = $db->query(
      'SELECT audio_response_url FROM attempt_answers
       WHERE attempt_id = :attempt_id AND question_id = :question_id LIMIT 1',
      ['attempt_id' => $attemptId, 'question_id' => $questionId]
    );
    $oldAudioKey = $oldAnswerRows[0]->audio_response_url ?? null;
    if (isset($_FILES['audio_response']) && ($_FILES['audio_response']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
      if ($type !== 'speaking_card') {
        throw new \InvalidArgumentException('Audio responses are only allowed for speaking cue cards.');
      }
      $newAudioKey = $mediaService->uploadAudio($_FILES['audio_response']);
    }

    try {
      $db->query(
        'INSERT INTO attempt_answers
          (attempt_id, question_id, selected_option_id, answer_text, word_count, audio_response_url)
         VALUES
          (:attempt_id, :question_id, :selected_option_id, :answer_text, :word_count, :audio_response_url)
         ON DUPLICATE KEY UPDATE
          selected_option_id = VALUES(selected_option_id),
          answer_text = VALUES(answer_text),
          word_count = VALUES(word_count),
          audio_response_url = COALESCE(VALUES(audio_response_url), audio_response_url)',
        [
          'attempt_id' => $attemptId,
          'question_id' => $questionId,
          'selected_option_id' => $selectedOptionId,
          'answer_text' => $answerText,
          'word_count' => $wordCount,
          'audio_response_url' => $newAudioKey,
        ]
      );
    } catch (\Throwable $error) {
      if ($newAudioKey !== null) {
        $mediaService->deleteStoredKey($newAudioKey);
      }
      throw $error;
    }

    if ($newAudioKey !== null && is_string($oldAudioKey) && $oldAudioKey !== $newAudioKey) {
      $mediaService->deleteStoredKey($oldAudioKey);
    }
    $this->respond(200, ['success' => true, 'word_count' => $wordCount]);
  }

  private function submitAttempt(\Service\QuizPolicyService $policy): void {
    $attemptId = filter_var($_POST['attempt_id'] ?? null, FILTER_VALIDATE_INT);
    if ($attemptId === false || $attemptId <= 0) {
      throw new \InvalidArgumentException('A valid attempt is required.');
    }
    $db = new \Database();
    $attemptRows = $db->query(
      'SELECT id, quiz_id, user_id, guest_token, status
       FROM quiz_attempts WHERE id = :id LIMIT 1',
      ['id' => $attemptId]
    );
    if (empty($attemptRows) || !$policy->ownsAttempt($attemptRows[0])) {
      $this->respond(403, ['success' => false, 'message' => 'This quiz attempt is not available to your session.']);
    }
    $quizRows = $db->query(
      'SELECT * FROM quizzes WHERE id = :id LIMIT 1',
      ['id' => (int)$attemptRows[0]->quiz_id]
    );
    if (empty($quizRows)) {
      $this->respond(404, ['success' => false, 'message' => 'The quiz for this attempt was not found.']);
    }

    $result = (new \Service\ExamGradingService())->gradeAttempt($attemptId, $quizRows[0]);
    $message = $result['pending_review']
      ? 'Objective answers were scored. Writing and speaking answers are awaiting evaluator review.'
      : 'Your quiz has been scored.';
    $this->respond(200, [
      'success' => true,
      'message' => $message,
      'result' => $result,
    ]);
  }

  private function validatedOptionSet(\Database $db, int $questionId, ?string $json): ?string {
    if ($json === null || $json === '') {
      return json_encode([], JSON_THROW_ON_ERROR);
    }
    try {
      $ids = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
    } catch (\JsonException $error) {
      throw new \InvalidArgumentException('Multi-select answer data is invalid.');
    }
    if (!is_array($ids) || count($ids) > 100) {
      throw new \InvalidArgumentException('Choose a valid set of answer options.');
    }
    $normalisedIds = [];
    foreach ($ids as $id) {
      if (!is_int($id) || $id <= 0) {
        throw new \InvalidArgumentException('Choose a valid set of answer options.');
      }
      $normalisedIds[] = $id;
    }
    $ids = array_values(array_unique($normalisedIds));
    if ($ids !== []) {
      $params = ['question_id' => $questionId];
      $holders = [];
      foreach ($ids as $index => $id) {
        $key = 'option_' . $index;
        $holders[] = ':' . $key;
        $params[$key] = $id;
      }
      $rows = $db->query(
        'SELECT COUNT(*) AS option_count FROM question_options
         WHERE question_id = :question_id AND id IN (' . implode(',', $holders) . ')',
        $params
      );
      if (empty($rows) || (int)$rows[0]->option_count !== count($ids)) {
        throw new \InvalidArgumentException('One or more selected options do not belong to this question.');
      }
    }
    return json_encode($ids, JSON_THROW_ON_ERROR);
  }

  private function validatedMatchingPairs(\Database $db, int $questionId, ?string $json): ?string {
    if ($json === null || $json === '') {
      return json_encode([], JSON_THROW_ON_ERROR);
    }
    try {
      $submitted = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
    } catch (\JsonException $error) {
      throw new \InvalidArgumentException('Matching answer data is invalid.');
    }
    if (!is_array($submitted) || count($submitted) > 100) {
      throw new \InvalidArgumentException('Choose valid matching pairs.');
    }
    $options = $db->query(
      'SELECT option_label, match_pair_key FROM question_options
       WHERE question_id = :question_id',
      ['question_id' => $questionId]
    );
    $allowed = [];
    foreach (is_array($options) ? $options : [] as $option) {
      if (!empty($option->match_pair_key)) {
        $allowed[(string)$option->option_label] = (string)$option->match_pair_key;
      }
    }
    $clean = [];
    foreach ($submitted as $label => $pair) {
      if (!is_string($label) || !is_string($pair) || !array_key_exists($label, $allowed)) {
        throw new \InvalidArgumentException('A matching pair is not valid for this question.');
      }
      $validPairs = [];
      foreach (is_array($options) ? $options : [] as $option) {
        if (!empty($option->match_pair_key)) {
          $validPairs[] = (string)$option->match_pair_key;
        }
      }
      if (!in_array($pair, $validPairs, true)) {
        throw new \InvalidArgumentException('A matching choice is not valid for this question.');
      }
      $clean[$label] = $pair;
    }
    return json_encode($clean, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
  }

  private function respond(int $status, array $data): void {
    http_response_code($status);
    $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    echo $json === false ? '{"success":false,"message":"The response could not be encoded."}' : $json;
    exit;
  }
}
