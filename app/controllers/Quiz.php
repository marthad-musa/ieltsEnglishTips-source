<?php

namespace Controller;

if (!defined('ROOT')) {
  die('direct script access denied!');
}

require_once __DIR__ . '/../services/QuizPolicyService.php';
require_once __DIR__ . '/../services/QuizRunnerService.php';

class Quiz extends Controller {
  public function index($quizId = null): void {
    $model = new \Model\Quiz();
    $data = [
      'title' => 'Practice Quizzes',
      'quizzes' => [],
      'quiz' => null,
      'sections' => [],
      'error' => null,
      'csrf_token' => (new \Service\QuizPolicyService())->csrfToken(),
    ];

    try {
      if (!$model->schemaReady()) {
        $data['error'] = 'Quiz practice is being prepared. Please try again later.';
        $this->view($quizId === null ? 'quiz-list' : 'quiz-runner', $data);
        return;
      }

      if ($quizId === null || $quizId === '') {
        $data['quizzes'] = $model->publishedPublicQuizzes();
        $this->view('quiz-list', $data);
        return;
      }

      $id = filter_var($quizId, FILTER_VALIDATE_INT);
      if ($id === false || $id <= 0) {
        http_response_code(404);
        $data['title'] = 'Quiz not found';
        $data['error'] = 'This quiz could not be found.';
        $this->view('quiz-runner', $data);
        return;
      }

      $quiz = $model->publishedById($id);
      if (!$quiz) {
        http_response_code(404);
        $data['title'] = 'Quiz not found';
        $data['error'] = 'This quiz is not available.';
        $this->view('quiz-runner', $data);
        return;
      }

      $policy = new \Service\QuizPolicyService();
      $userId = $policy->currentUserId();
      $guestHash = $userId === null ? $policy->guestToken() : null;
      $data['quiz'] = $quiz;
      $data['can_start'] = $policy->canStart($quiz, $userId, $guestHash);
      $data['access_message'] = $userId === null
        ? 'Sign in and enroll in the course to take this quiz.'
        : 'Enroll in the course to take this quiz.';
      $data['show_sign_in_link'] = $userId === null;
      if (!$data['can_start'] && $quiz->quiz_type === 'exam' && $userId !== null) {
        $courseId = (int)($quiz->course_id ?? 0);
        if ($courseId > 0) {
          $data['access_message'] = $policy->hasActiveEnrollment($userId, $courseId)
            ? 'Complete all course lessons and submit every assigned homework before taking the final exam.'
            : 'Enroll in the course before taking the final exam.';
        }
      }
      $data['sections'] = (new \Service\QuizRunnerService())->load((int)$quiz->id);
      $data['duration_minutes'] = $policy->totalDurationMinutes($quiz, $data['sections']);
      $data['title'] = (string)$quiz->title;
      if ($data['sections'] === []) {
        $data['error'] = 'This quiz has no sections yet.';
      }
      $this->view('quiz-runner', $data);
    } catch (\Throwable $error) {
      error_log('Quiz page could not be loaded: ' . $error->getMessage());
      http_response_code(503);
      $data['title'] = 'Quiz temporarily unavailable';
      $data['error'] = 'Quiz practice is temporarily unavailable. Please try again later.';
      $this->view($quizId === null ? 'quiz-list' : 'quiz-runner', $data);
    }
  }
}
