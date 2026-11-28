<?php

namespace Controller;

if (!defined("ROOT")) die ("direct script access denied!");

class Evaluation extends Controller {
  public function index() {
    if (isset($_GET['course'])) {
      $course_slug = is_string($_GET['course']) ? trim($_GET['course']) : '';
      $course = (new \Model\Course())->first([
        'slug' => $course_slug,
        'approved' => 1,
        'published' => 1,
      ]);
      if ($course) {
        $_SESSION['evaluation_course_slug'] = $course_slug;
      } else {
        unset($_SESSION['evaluation_course_slug']);
      }
    }

    $settings = new \Model\Exam_quiz_setting();
    $runs = new \Model\Assessment_run();
    $data = [
      'title' => 'English Placement Evaluation',
      'course_slug' => $_SESSION['evaluation_course_slug'] ?? null,
      'csrf_token' => $this->csrfToken(),
      'assessment_skills' => \Model\Quiz_type::assessmentSkills(),
      'available_tests' => [],
      'active_run' => null,
      'storage_ready' => $settings->schemaReady() && $runs->schemaReady(),
      'submissions' => $_SESSION['evaluation_submissions'] ?? [],
    ];

    if ($data['storage_ready']) {
      try {
        $data['available_tests'] = $settings->publishedAssessmentExams();
        $token = $_SESSION['assessment_run_token'] ?? '';
        if ($this->validSessionToken($token)) {
          $run = $runs->findByTokenHash(hash('sha256', $token));
          if ($run && $run->status === 'in_progress') {
            $runs->currentSkill((int)$run->id);
            $run = $runs->findByTokenHash(hash('sha256', $token));
            $this->syncRunSubmissions($run, $runs);
            if ($run && $run->status === 'in_progress') {
              $current = $runs->currentSkill((int)$run->id);
              if ($current) {
                $data['active_run'] = [
                  'token' => $token,
                  'skill' => $current->skill,
                  'steps' => $runs->skills((int)$run->id),
                ];
              }
            } else {
              unset($_SESSION['assessment_run_token']);
            }
          } else {
            unset($_SESSION['assessment_run_token']);
          }
        }
      } catch (\PDOException $error) {
        error_log('Assessment landing page unavailable: ' . $error->getMessage());
        $data['storage_ready'] = false;
      }
    }

    $data['submissions'] = $_SESSION['evaluation_submissions'] ?? [];
    $data['all_skills_complete'] = count(array_intersect(
      $data['assessment_skills'],
      array_keys(is_array($data['submissions']) ? $data['submissions'] : [])
    )) === 4;
    $this->view('evaluation', $data);
  }

  public function listening() {
    redirect('evaluation');
  }

  public function speaking() {
    redirect('evaluation');
  }

  public function start() {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
      redirect('evaluation');
      return;
    }
    if (!$this->validCsrf($_POST['evaluation_csrf'] ?? '')) {
      message('Your evaluation form expired. Please try again.');
      redirect('evaluation');
      return;
    }

    $settings = new \Model\Exam_quiz_setting();
    $runs = new \Model\Assessment_run();
    if (!$settings->schemaReady() || !$runs->schemaReady()) {
      http_response_code(503);
      echo 'Assessment storage is unavailable. Apply the assessment migrations and try again.';
      return;
    }

    try {
      $token = $_SESSION['assessment_run_token'] ?? '';
      if ($this->validSessionToken($token)) {
        $run = $runs->findByTokenHash(hash('sha256', $token));
        if ($run && $run->status === 'in_progress') {
          redirect('evaluation/take/' . rawurlencode($token));
          return;
        }
      }

      $tests = $settings->publishedAssessmentExams();
      $skills = \Model\Quiz_type::assessmentSkills();
      if (count($tests) !== count($skills)) {
        message('The assessment is not ready yet. All four skill tests must be published.');
        redirect('evaluation');
        return;
      }

      $first_skill = \Model\Quiz_type::normalizeAssessmentSkill($_POST['first_skill'] ?? null);
      if ($first_skill === null || !isset($tests[$first_skill])) {
        message('Choose an available skill test to start.');
        redirect('evaluation');
        return;
      }
      foreach ($tests as $test) {
        $questions = (new \Model\Question())->where(['exam_id' => (int)$test->id]);
        if (!is_array($questions) || empty($questions)) {
          message('Every published skill test must contain at least one question.');
          redirect('evaluation');
          return;
        }
      }

      $remaining = array_values(array_diff($skills, [$first_skill]));
      shuffle($remaining);
      $token = bin2hex(random_bytes(32));
      $runs->createRun(
        hash('sha256', $token),
        $_SESSION['evaluation_course_slug'] ?? null,
        array_merge([$first_skill], $remaining),
        $tests
      );
      $_SESSION['assessment_run_token'] = $token;
      unset($_SESSION['evaluation_submissions']);
      redirect('evaluation/take/' . rawurlencode($token));
    } catch (\Throwable $error) {
      error_log('Assessment run creation failed: ' . $error->getMessage());
      message('The assessment could not be started. Please try again later.');
      redirect('evaluation');
    }
  }

  public function take($token = null) {
    if (!$this->validSessionToken($token)) {
      message('Assessment session not found. Start a new assessment.');
      redirect('evaluation');
      return;
    }

    $runs = new \Model\Assessment_run();
    $settings = new \Model\Exam_quiz_setting();
    if (!$runs->schemaReady() || !$settings->schemaReady()) {
      http_response_code(503);
      echo 'Assessment storage is unavailable. Apply the assessment migrations and try again.';
      return;
    }

    try {
      $run = $runs->findByTokenHash(hash('sha256', $token));
      if (!$run || $run->status !== 'in_progress') {
        unset($_SESSION['assessment_run_token']);
        message('This assessment session is complete or no longer available.');
        redirect('evaluation');
        return;
      }

      $step = $runs->currentSkill((int)$run->id);
      $run = $runs->findByTokenHash(hash('sha256', $token));
      $this->syncRunSubmissions($run, $runs);
      if (!$step || !$run || $run->status !== 'in_progress') {
        unset($_SESSION['assessment_run_token']);
        message('All four skill tests are complete. Create an account to submit them for teacher review.');
        redirect('evaluation');
        return;
      }

      $exam = (new \Model\Exam())->first(['id' => (int)$step->exam_id]);
      $question = new \Model\Question();
      $questions = $question->where(['exam_id' => (int)$step->exam_id]);
      if (!$exam || !is_array($questions) || empty($questions)) {
        $runs->submitSkill((int)$step->id, '[]', true);
        $runs->currentSkill((int)$run->id);
        message('This skill test is unavailable. Continue to the next skill.');
        redirect('evaluation/take/' . rawurlencode($token));
        return;
      }

      $this->view('assessment-take', [
        'title' => ucfirst($step->skill) . ' Placement Evaluation',
        'exam' => $exam,
        'questions' => $questions,
        'question_model' => $question,
        'quiz_type' => 'assessment',
        'quiz_definition' => \Model\Quiz_type::definition('assessment'),
        'assessment_skill' => $step->skill,
        'assessment_step_id' => (int)$step->id,
        'assessment_run_token' => $token,
        'assessment_expires_at' => strtotime($step->expires_at),
        'assessment_progress' => $runs->skills((int)$run->id),
        'csrf_token' => $this->csrfToken(),
      ]);
    } catch (\PDOException $error) {
      error_log('Assessment test could not be loaded: ' . $error->getMessage());
      http_response_code(503);
      echo 'The assessment is temporarily unavailable. Please try again later.';
    }
  }

  public function submitSkill() {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
      redirect('evaluation');
      return;
    }
    if (!$this->validCsrf($_POST['evaluation_csrf'] ?? '')) {
      message('Your evaluation form expired. Please try again.');
      redirect('evaluation');
      return;
    }
    $token = $_POST['run_token'] ?? '';
    if (!$this->validSessionToken($token)) {
      message('Assessment session not found. Start a new assessment.');
      redirect('evaluation');
      return;
    }

    $runs = new \Model\Assessment_run();
    if (!$runs->schemaReady()) {
      http_response_code(503);
      echo 'Assessment storage is unavailable. Apply the assessment migrations and try again.';
      return;
    }

    try {
      $run = $runs->findByTokenHash(hash('sha256', $token));
      if (!$run || $run->status !== 'in_progress') {
        unset($_SESSION['assessment_run_token']);
        message('This assessment session is complete or no longer available.');
        redirect('evaluation');
        return;
      }
      $step = $runs->currentSkill((int)$run->id);
      if (!$step || (int)$step->id !== (int)($_POST['assessment_step_id'] ?? 0)
        || (string)$step->skill !== (string)($_POST['assessment_skill'] ?? '')) {
        $this->syncRunSubmissions($run, $runs);
        message('The skill timer expired. Continue with the next skill test.');
        redirect('evaluation/take/' . rawurlencode($token));
        return;
      }
      if (empty($step->expires_at) || strtotime($step->expires_at) <= time()) {
        $this->syncRunSubmissions($run, $runs);
        message('Time is up for this skill. Continue with the next skill test.');
        redirect('evaluation/take/' . rawurlencode($token));
        return;
      }

      $question = new \Model\Question();
      $questions = $question->where(['exam_id' => (int)$step->exam_id]);
      if (!is_array($questions) || empty($questions)) {
        $runs->submitSkill((int)$step->id, '[]', true);
        $runs->currentSkill((int)$run->id);
        redirect('evaluation/take/' . rawurlencode($token));
        return;
      }
      $answers = $this->collectAnswers($questions, $_POST['answers'] ?? [], (string)$step->skill);
      $answers_json = json_encode($answers, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
      if ($answers_json === false) {
        throw new \RuntimeException('Assessment answers could not be encoded.');
      }
      $runs->submitSkill((int)$step->id, $answers_json);
      $next = $runs->currentSkill((int)$run->id);
      $updated_run = $runs->findByTokenHash(hash('sha256', $token));
      $this->syncRunSubmissions($updated_run, $runs);
      if (!$next || !$updated_run || $updated_run->status === 'completed') {
        unset($_SESSION['assessment_run_token']);
        message('All four skill tests are complete. Create an account to submit them for teacher review.');
        redirect('evaluation');
        return;
      }
      message('Skill test submitted. Continue with the next skill.');
      redirect('evaluation/take/' . rawurlencode($token));
    } catch (\Throwable $error) {
      error_log('Assessment skill submission failed: ' . $error->getMessage());
      message('Your answers could not be saved. Please try again.');
      redirect('evaluation/take/' . rawurlencode($token));
    }
  }

  public function submit() {
    message('Start the four-skill assessment from the evaluation page to save your answers.');
    redirect('evaluation');
  }

  public function audio() {
    $audio_path = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'public_html'
      . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'img'
      . DIRECTORY_SEPARATOR . 'listening-test.mp3';
    if (!is_file($audio_path) || !is_readable($audio_path)) {
      http_response_code(404);
      echo 'Listening audio is currently unavailable.';
      return;
    }
    header('Content-Type: audio/mpeg');
    header('Content-Length: ' . filesize($audio_path));
    header('Content-Disposition: inline; filename="listening-test.mp3"');
    readfile($audio_path);
    exit;
  }

  private function csrfToken(): string {
    if (!isset($_SESSION['evaluation_csrf']) || !is_string($_SESSION['evaluation_csrf'])) {
      $_SESSION['evaluation_csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['evaluation_csrf'];
  }

  private function validCsrf($token): bool {
    $session_token = $_SESSION['evaluation_csrf'] ?? '';
    return is_string($token) && is_string($session_token)
      && $session_token !== '' && hash_equals($session_token, $token);
  }

  private function validSessionToken($token): bool {
    $session_token = $_SESSION['assessment_run_token'] ?? '';
    return is_string($token) && preg_match('/^[a-f0-9]{64}$/', $token)
      && is_string($session_token) && hash_equals($session_token, $token);
  }

  private function collectAnswers(array $questions, $posted_answers, string $skill): array {
    $posted_answers = is_array($posted_answers) ? $posted_answers : [];
    $answers = [];
    foreach ($questions as $question) {
      $question_id = (int)($question->id ?? 0);
      if ($question_id <= 0) {
        continue;
      }
      $answer = $posted_answers[$question_id] ?? '';
      $answer = is_scalar($answer) ? trim((string)$answer) : '';
      $answers[(string)$question_id] = [
        'section' => ucfirst($skill),
        'question' => (string)($question->question_title ?? 'Question'),
        'answer' => substr($answer, 0, 5000),
      ];
    }
    return $answers;
  }

  private function syncRunSubmissions(?object $run, \Model\Assessment_run $runs): void {
    if (!$run || $run->status !== 'completed') {
      return;
    }
    $submissions = [];
    foreach ($runs->skills((int)$run->id) as $step) {
      $answers = json_decode((string)($step->answers_json ?? ''), true);
      if (!is_array($answers) || empty($answers)) {
        $questions = (new \Model\Question())->where(['exam_id' => (int)$step->exam_id]);
        $answers = is_array($questions)
          ? $this->collectAnswers($questions, [], (string)$step->skill)
          : [];
      }
      $submissions[$step->skill] = [
        'skill' => $step->skill,
        'answers' => $answers,
        'course_slug' => $run->course_slug ?? null,
        'submitted_at' => $step->submitted_at ?? date('Y-m-d H:i:s'),
      ];
    }
    $_SESSION['evaluation_submissions'] = $submissions;
  }
}
