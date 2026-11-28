<?php

namespace Controller;

if (!defined('ROOT')) {
  die('direct script access denied!');
}

require_once __DIR__ . '/../services/HardcodedIeltsAssessmentService.php';

class Assessment extends Controller {
  public function index(): void {
    $this->rememberCourseInterest();
    $this->view('assessment-home', [
      'title' => 'Course Assessments',
      'course_slug' => $_SESSION['hardcoded_assessment_course'] ?? null,
    ]);
  }

  public function ielts(): void {
    $this->advanceExpiredRun();
    $run = $_SESSION['hardcoded_assessment_run'] ?? null;
    $this->view('assessment-ielts', [
      'title' => 'IELTS Skills Assessment',
      'skills' => \Service\HardcodedIeltsAssessmentService::SKILLS,
      'run' => is_array($run) ? $run : null,
      'run_token' => $_SESSION['hardcoded_assessment_token'] ?? '',
      'csrf_token' => $this->csrfToken(),
    ]);
  }

  public function start(): void {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !$this->validCsrf($_POST['csrf_token'] ?? '')) {
      message('Your assessment form expired. Please choose a skill and try again.');
      redirect('assessment/ielts');
      return;
    }

    $this->advanceExpiredRun();
    $existing = $_SESSION['hardcoded_assessment_run'] ?? null;
    $existingToken = $_SESSION['hardcoded_assessment_token'] ?? '';
    if (is_array($existing) && ($existing['status'] ?? '') === 'in_progress'
      && $this->validRunToken($existingToken)) {
      redirect('assessment/take/' . rawurlencode($existingToken));
      return;
    }

    $firstSkill = is_string($_POST['first_skill'] ?? null)
      ? strtolower(trim($_POST['first_skill']))
      : '';
    if (!in_array($firstSkill, \Service\HardcodedIeltsAssessmentService::SKILLS, true)) {
      message('Choose one of the four IELTS skills to begin.');
      redirect('assessment/ielts');
      return;
    }

    $sequence = array_merge(
      [$firstSkill],
      array_values(array_filter(
        \Service\HardcodedIeltsAssessmentService::SKILLS,
        function ($skill) use ($firstSkill) {
          return $skill !== $firstSkill;
        }
      ))
    );
    $previousSubmissions = $_SESSION['evaluation_submissions'] ?? [];
    $priorSubmissions = [];
    if (is_array($previousSubmissions)) {
      foreach ($sequence as $skill) {
        if (array_key_exists($skill, $previousSubmissions)) {
          $priorSubmissions[$skill] = $previousSubmissions[$skill];
        }
      }
    }

    try {
      $token = bin2hex(random_bytes(32));
      $startedAt = time();
      $_SESSION['hardcoded_assessment_token'] = $token;
      $_SESSION['hardcoded_assessment_run'] = [
        'status' => 'in_progress',
        'sequence' => $sequence,
        'current_index' => 0,
        'started_at' => $startedAt,
        'expires_at' => $startedAt
          + (\Service\HardcodedIeltsAssessmentService::DURATION_MINUTES * 60),
        'answers' => [],
        'results' => [],
        'course_slug' => $_SESSION['hardcoded_assessment_course'] ?? null,
        'prior_submissions' => $priorSubmissions,
      ];
      redirect('assessment/take/' . rawurlencode($token));
    } catch (\Throwable $error) {
      error_log('Hard-coded IELTS assessment could not start: ' . $error->getMessage());
      message('The IELTS assessment could not be started. Please try again.');
      redirect('assessment/ielts');
    }
  }

  public function take($token = null): void {
    if (!$this->validRunToken($token)) {
      message('Assessment session not found. Choose an IELTS skill to start again.');
      redirect('assessment/ielts');
      return;
    }

    $this->advanceExpiredRun();
    $run = $_SESSION['hardcoded_assessment_run'] ?? null;
    if (!is_array($run) || ($run['status'] ?? '') !== 'in_progress') {
      redirect('assessment/results');
      return;
    }

    $skill = $run['sequence'][$run['current_index']] ?? null;
    $test = is_string($skill)
      ? \Service\HardcodedIeltsAssessmentService::definition($skill)
      : null;
    if ($test === null) {
      error_log('Hard-coded IELTS assessment contains an invalid skill sequence.');
      message('This assessment could not be loaded. Please start again.');
      redirect('assessment/ielts');
      return;
    }

    $this->view('hardcoded-assessment-take', [
      'title' => $test['title'] . ' Assessment',
      'skill' => $skill,
      'test' => $test,
      'sequence' => $run['sequence'],
      'current_index' => (int)$run['current_index'],
      'run_token' => $token,
      'csrf_token' => $this->csrfToken(),
      'expires_at' => (int)$run['expires_at'],
      'checked_score' => $run['checked_scores'][$skill] ?? null,
      'checked_feedback' => $run['checked_feedback'][$skill] ?? [],
      'checked_answers' => $run['checked_answers'][$skill] ?? [],
    ]);
  }

  public function submit(): void {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !$this->validCsrf($_POST['csrf_token'] ?? '')) {
      message('Your assessment form expired. Please continue your assessment.');
      redirect('assessment/ielts');
      return;
    }

    $token = $_POST['run_token'] ?? '';
    if (!$this->validRunToken($token)) {
      message('Assessment session not found. Choose an IELTS skill to start again.');
      redirect('assessment/ielts');
      return;
    }

    if (($_POST['intent'] ?? '') === 'exit') {
      $run = $_SESSION['hardcoded_assessment_run'] ?? null;
      if (is_array($run) && ($run['status'] ?? '') === 'in_progress') {
        $this->restorePriorSubmissions($run);
      }
      unset($_SESSION['hardcoded_assessment_run'], $_SESSION['hardcoded_assessment_token']);
      message('You exited the assessment. Your current attempt was cancelled.');
      redirect('assessment/ielts');
      return;
    }

    $this->advanceExpiredRun();
    $run = $_SESSION['hardcoded_assessment_run'] ?? null;
    if (!is_array($run) || ($run['status'] ?? '') !== 'in_progress') {
      redirect('assessment/results');
      return;
    }
    $skill = $run['sequence'][$run['current_index']] ?? null;
    if (!is_string($skill) || $skill !== ($_POST['skill'] ?? '')) {
      message('The active skill has changed. Continue with the current test.');
      redirect('assessment/take/' . rawurlencode($token));
      return;
    }

    if ((int)($run['expires_at'] ?? 0) <= time()) {
      $this->recordCurrentSkill($run, $skill, [], true);
      $_SESSION['hardcoded_assessment_run'] = $run;
      redirect(($run['status'] ?? '') === 'complete'
        ? 'assessment/results'
        : 'assessment/take/' . rawurlencode($token));
      return;
    }

    $answers = $this->cleanPostedAnswers($skill, $_POST['answers'] ?? []);
    if (($_POST['intent'] ?? 'next') === 'check' && $skill === 'listening') {
      $run['checked_answers'][$skill] = $answers;
      $run['checked_scores'][$skill] = \Service\HardcodedIeltsAssessmentService::score($skill, $answers);
      $run['checked_feedback'][$skill] = \Service\HardcodedIeltsAssessmentService::checkFeedback($skill, $answers);
      $_SESSION['hardcoded_assessment_run'] = $run;
      redirect('assessment/take/' . rawurlencode($token));
      return;
    }

    $this->recordCurrentSkill($run, $skill, $answers, false);
    $_SESSION['hardcoded_assessment_run'] = $run;
    redirect(($run['status'] ?? '') === 'complete'
      ? 'assessment/results'
      : 'assessment/take/' . rawurlencode($token));
  }

  public function results(): void {
    $run = $_SESSION['hardcoded_assessment_run'] ?? null;
    if (!is_array($run) || ($run['status'] ?? '') !== 'complete') {
      redirect('assessment/ielts');
      return;
    }

    $saveError = null;
    $accountSaved = !empty($run['saved_to_account']);
    $submissions = $_SESSION['evaluation_submissions'] ?? [];
    if (!$accountSaved && \Model\Auth::logged_in() && is_array($submissions) && !empty($submissions)) {
      try {
        $this->saveSubmissionsToUser((int)\Model\Auth::getId(), $submissions);
        unset($_SESSION['evaluation_submissions'], $_SESSION['evaluation_course_slug']);
        $accountSaved = true;
        $run['saved_to_account'] = true;
        $_SESSION['hardcoded_assessment_run'] = $run;
      } catch (\Throwable $error) {
        error_log('Assessment results could not be saved to the user account: ' . $error->getMessage());
        $saveError = 'Your results are complete, but could not be saved to your account. Please try again later.';
      }
    }

    $firstSkill = $run['sequence'][0] ?? 'listening';
    if (!is_string($firstSkill)
      || !in_array($firstSkill, \Service\HardcodedIeltsAssessmentService::SKILLS, true)) {
      $firstSkill = 'listening';
    }

    $this->view('assessment-results', [
      'title' => 'Assessment Results',
      'results' => $run['results'] ?? [],
      'course_slug' => $run['course_slug'] ?? null,
      'first_skill' => $firstSkill,
      'csrf_token' => $this->csrfToken(),
      'save_error' => $saveError,
      'account_saved' => $accountSaved,
      'is_logged_in' => \Model\Auth::logged_in(),
    ]);
  }

  private function rememberCourseInterest(): void {
    if (!array_key_exists('course', $_GET)) {
      return;
    }
    $course = is_string($_GET['course']) ? strtolower(trim($_GET['course'])) : '';
    $allowed = ['ielts-intensive-course', 'headway-curriculum'];
    if (in_array($course, $allowed, true)) {
      $_SESSION['hardcoded_assessment_course'] = $course;
    } else {
      unset($_SESSION['hardcoded_assessment_course']);
    }
  }

  private function csrfToken(): string {
    if (!isset($_SESSION['hardcoded_assessment_csrf'])
      || !is_string($_SESSION['hardcoded_assessment_csrf'])
      || !preg_match('/^[a-f0-9]{64}$/', $_SESSION['hardcoded_assessment_csrf'])) {
      $_SESSION['hardcoded_assessment_csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['hardcoded_assessment_csrf'];
  }

  private function validCsrf($token): bool {
    $sessionToken = $_SESSION['hardcoded_assessment_csrf'] ?? '';
    return is_string($token) && is_string($sessionToken) && $sessionToken !== ''
      && hash_equals($sessionToken, $token);
  }

  private function validRunToken($token): bool {
    $sessionToken = $_SESSION['hardcoded_assessment_token'] ?? '';
    return is_string($token) && preg_match('/^[a-f0-9]{64}$/', $token) === 1
      && is_string($sessionToken) && hash_equals($sessionToken, $token);
  }

  private function advanceExpiredRun(): void {
    $run = $_SESSION['hardcoded_assessment_run'] ?? null;
    if (!is_array($run) || ($run['status'] ?? '') !== 'in_progress'
      || (int)($run['expires_at'] ?? 0) > time()) {
      return;
    }
    $skill = $run['sequence'][$run['current_index']] ?? null;
    if (!is_string($skill)
      || !in_array($skill, \Service\HardcodedIeltsAssessmentService::SKILLS, true)) {
      return;
    }
    $this->recordCurrentSkill($run, $skill, [], true);
    $_SESSION['hardcoded_assessment_run'] = $run;
  }

  private function recordCurrentSkill(array &$run, string $skill, array $answers, bool $timedOut): void {
    if ($timedOut) {
      $answers = \Service\HardcodedIeltsAssessmentService::emptyAnswers($skill);
    }
    $score = \Service\HardcodedIeltsAssessmentService::score($skill, $answers);
    $run['answers'][$skill] = $answers;
    $run['results'][$skill] = [
      'score' => $score,
      'requires_review' => in_array($skill, ['writing', 'speaking'], true),
      'timed_out' => $timedOut,
    ];
    if (!isset($_SESSION['evaluation_submissions']) || !is_array($_SESSION['evaluation_submissions'])) {
      $_SESSION['evaluation_submissions'] = [];
    }
    $_SESSION['evaluation_submissions'][$skill] = [
      'skill' => $skill,
      'answers' => \Service\HardcodedIeltsAssessmentService::submissionAnswers($skill, $answers),
      'score' => $score,
      'course_slug' => $run['course_slug'] ?? null,
      'submitted_at' => date('Y-m-d H:i:s'),
    ];

    $run['current_index'] = (int)$run['current_index'] + 1;
    if ($run['current_index'] >= count($run['sequence'])) {
      $run['status'] = 'complete';
      $run['completed_at'] = time();
      return;
    }
    $run['expires_at'] = time()
      + (\Service\HardcodedIeltsAssessmentService::DURATION_MINUTES * 60);
  }

  private function saveSubmissionsToUser(int $userId, array $submissions): void {
    if ($userId < 1) {
      throw new \RuntimeException('The authenticated user ID is invalid.');
    }

    $assessment = new \Model\Assessment_submission();
    if (!$assessment->ensureSchema()) {
      throw new \RuntimeException('Assessment submission storage is unavailable.');
    }

    $assessment->transaction(function () use ($assessment, $userId, $submissions) {
      foreach ($submissions as $submission) {
        if (is_array($submission) && !empty($submission['skill']) && !empty($submission['answers'])) {
          $assessment->attachToUser($userId, $submission);
        }
      }
    });
  }

  private function restorePriorSubmissions(array $run): void {
    if (!isset($run['prior_submissions']) || !is_array($run['prior_submissions'])) {
      return;
    }

    $submissions = $_SESSION['evaluation_submissions'] ?? [];
    if (!is_array($submissions)) {
      $submissions = [];
    }
    foreach (($run['sequence'] ?? []) as $skill) {
      if (!is_string($skill)) {
        continue;
      }
      if (array_key_exists($skill, $run['prior_submissions'])) {
        $submissions[$skill] = $run['prior_submissions'][$skill];
      } else {
        unset($submissions[$skill]);
      }
    }

    if ($submissions) {
      $_SESSION['evaluation_submissions'] = $submissions;
    } else {
      unset($_SESSION['evaluation_submissions']);
    }
  }

  private function cleanPostedAnswers(string $skill, $posted): array {
    if (!is_array($posted)) {
      return \Service\HardcodedIeltsAssessmentService::emptyAnswers($skill);
    }
    $clean = \Service\HardcodedIeltsAssessmentService::emptyAnswers($skill);
    if ($skill === 'listening') {
      foreach (['q1', 'q2', 'q3', 'q4', 'q5', 'q9', 'q10'] as $key) {
        $clean[$key] = $this->cleanText($posted[$key] ?? '');
      }
      $selected = $posted['q6_8'] ?? [];
      if (is_array($selected)) {
        $clean['q6_8'] = array_values(array_unique(array_filter(
          array_map([$this, 'cleanText'], $selected),
          function ($option) {
            return in_array($option, ['A', 'B', 'C', 'D', 'E', 'F'], true);
          }
        )));
      }
    } elseif ($skill === 'reading') {
      foreach (array_keys($clean) as $key) {
        $clean[$key] = $this->cleanText($posted[$key] ?? '');
      }
    } elseif ($skill === 'writing') {
      $task = $this->cleanText($posted['task'] ?? '');
      $tasks = \Service\HardcodedIeltsAssessmentService::definition('writing')['tasks'];
      $clean['task'] = isset($tasks[$task]) ? $task : 'working_home';
      $clean['response'] = $this->cleanText($posted['response'] ?? '');
    } elseif ($skill === 'speaking') {
      foreach (array_keys($clean) as $key) {
        $clean[$key] = $this->cleanText($posted[$key] ?? '');
      }
    }
    return $clean;
  }

  private function cleanText($value): string {
    if (!is_string($value)) {
      return '';
    }
    return function_exists('mb_substr')
      ? mb_substr(trim($value), 0, 10000, 'UTF-8')
      : substr(trim($value), 0, 10000);
  }
}
