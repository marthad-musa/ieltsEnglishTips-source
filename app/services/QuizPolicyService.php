<?php

namespace Service;

if (!defined('ROOT')) {
  die('direct script access denied!');
}

require_once __DIR__ . '/CourseProgressService.php';

class QuizPolicyService {
  private const LOCATIONS = [
    'assessment' => 'pre_enrollment',
    'homework' => 'lesson_end',
    'test' => 'chapter_end',
    'quiz' => 'public_random',
    'exam' => 'course_end',
  ];

  private const TRACKS = [
    'ielts_academic',
    'ielts_general',
    'headway',
    'general_english',
  ];

  public function expectedLocation(string $quizType): ?string {
    return self::LOCATIONS[strtolower(trim($quizType))] ?? null;
  }

  public function normalize(array $data): array {
    $type = strtolower(trim((string)($data['quiz_type'] ?? '')));
    $track = strtolower(trim((string)($data['curriculum_track'] ?? '')));
    if (!isset(self::LOCATIONS[$type])) {
      throw new \InvalidArgumentException('Choose one of the five supported quiz types.');
    }
    if (!in_array($track, self::TRACKS, true)) {
      throw new \InvalidArgumentException('Choose a supported curriculum track.');
    }

    $courseId = $this->optionalPositiveInt($data['course_id'] ?? null, 'Course');
    $chapterId = $this->optionalPositiveInt($data['chapter_id'] ?? null, 'Chapter');
    $lessonId = $this->optionalPositiveInt($data['lesson_id'] ?? null, 'Lesson');
    $title = trim((string)($data['title'] ?? ''));
    $titleLength = function_exists('mb_strlen') ? mb_strlen($title, 'UTF-8') : strlen($title);
    if ($title === '' || $titleLength > 255) {
      throw new \InvalidArgumentException('A title of 1–255 characters is required.');
    }

    if ($type === 'homework' && ($courseId === null || $lessonId === null)) {
      throw new \InvalidArgumentException('Homework attached to a course must be linked to a lesson.');
    }
    if ($type === 'test' && ($courseId === null || $chapterId === null)) {
      throw new \InvalidArgumentException('A test attached to a course must be linked to a chapter or section.');
    }
    if ($type === 'exam' && $courseId === null) {
      throw new \InvalidArgumentException('A final exam must be linked to a course.');
    }
    if (($chapterId !== null || $lessonId !== null) && $courseId === null) {
      throw new \InvalidArgumentException('A chapter or lesson reference requires a course.');
    }

    $duration = filter_var($data['duration_minutes'] ?? 0, FILTER_VALIDATE_INT);
    if ($duration === false || $duration < 0 || $duration > 1440) {
      throw new \InvalidArgumentException('Duration must be between 0 and 1,440 minutes.');
    }
    $passingScore = filter_var($data['passing_score'] ?? 0, FILTER_VALIDATE_FLOAT);
    if ($passingScore === false || $passingScore < 0 || $passingScore > 100) {
      throw new \InvalidArgumentException('Passing score must be between 0 and 100.');
    }

    return [
      'course_id' => $courseId,
      'chapter_id' => $chapterId,
      'lesson_id' => $lessonId,
      'curriculum_track' => $track,
      'quiz_type' => $type,
      'placement_location' => $this->expectedLocation($type),
      'is_optional' => $type === 'homework' ? 1 : 0,
      'title' => $title,
      'instructions' => trim((string)($data['instructions'] ?? '')),
      'duration_minutes' => $duration,
      'passing_score' => $passingScore,
      'is_published' => !empty($data['is_published']) ? 1 : 0,
    ];
  }

  public function canStart(object $quiz, ?int $userId, ?string $guestToken): bool {
    if ((int)($quiz->is_published ?? 0) !== 1
      || (self::LOCATIONS[$quiz->quiz_type ?? ''] ?? null) !== ($quiz->placement_location ?? null)) {
      return false;
    }
    if (in_array($quiz->quiz_type, ['assessment', 'quiz'], true)) {
      return $userId !== null || (is_string($guestToken) && preg_match('/^[a-f0-9]{64}$/', $guestToken) === 1);
    }
    if ($userId === null || $userId <= 0) {
      return false;
    }
    $courseId = (int)($quiz->course_id ?? 0);
    if ($courseId <= 0) {
      return true;
    }

    if (!$this->hasActiveEnrollment($userId, $courseId)) {
      return false;
    }
    if ($quiz->quiz_type === 'exam') {
      return (new CourseProgressService())->isCourseComplete($courseId, $userId);
    }
    return true;
  }

  public function hasActiveEnrollment(int $userId, int $courseId): bool {
    if ($userId <= 0 || $courseId <= 0) {
      return false;
    }
    $rows = (new \Database())->query(
      'SELECT id FROM course_enroll
       WHERE user_id = :user_id AND course_id = :course_id AND disabled = 0
       LIMIT 1',
      ['user_id' => $userId, 'course_id' => $courseId]
    );
    return !empty($rows);
  }

  public function totalDurationMinutes(object $quiz, array $sections): int {
    $quizDuration = (int)($quiz->duration_minutes ?? 0);
    if ($quizDuration > 0) {
      return min($quizDuration, 1440);
    }
    $total = 0;
    foreach ($sections as $section) {
      $total += max(0, (int)($section->duration_minutes ?? 0));
    }
    return min($total, 1440);
  }

  public function guestToken(): string {
    if (!isset($_SESSION['quiz_guest_token']) || !is_string($_SESSION['quiz_guest_token'])
      || !preg_match('/^[a-f0-9]{64}$/', $_SESSION['quiz_guest_token'])) {
      $_SESSION['quiz_guest_token'] = bin2hex(random_bytes(32));
    }
    return hash('sha256', $_SESSION['quiz_guest_token']);
  }

  public function currentUserId(): ?int {
    if (!\Model\Auth::logged_in()) {
      return null;
    }
    $userId = filter_var(\Model\Auth::getId(), FILTER_VALIDATE_INT);
    return $userId !== false && $userId > 0 ? $userId : null;
  }

  public function csrfToken(): string {
    if (!isset($_SESSION['quiz_csrf_token']) || !is_string($_SESSION['quiz_csrf_token'])
      || !preg_match('/^[a-f0-9]{64}$/', $_SESSION['quiz_csrf_token'])) {
      $_SESSION['quiz_csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['quiz_csrf_token'];
  }

  public function validCsrf($token): bool {
    $sessionToken = $_SESSION['quiz_csrf_token'] ?? '';
    return is_string($token) && is_string($sessionToken) && $sessionToken !== ''
      && hash_equals($sessionToken, $token);
  }

  public function ownsAttempt(object $attempt): bool {
    $userId = $this->currentUserId();
    if ($userId !== null) {
      return (int)($attempt->user_id ?? 0) === $userId;
    }
    $sessionToken = $_SESSION['quiz_guest_token'] ?? '';
    $guestHash = is_string($sessionToken) && preg_match('/^[a-f0-9]{64}$/', $sessionToken)
      ? hash('sha256', $sessionToken)
      : '';
    return empty($attempt->user_id) && $guestHash !== ''
      && is_string($attempt->guest_token ?? null)
      && hash_equals($attempt->guest_token, $guestHash);
  }

  public function isAttemptExpired(object $attempt, object $quiz, array $sections): bool {
    $minutes = $this->totalDurationMinutes($quiz, $sections);
    $startedAt = strtotime((string)($attempt->started_at ?? ''));
    return $minutes <= 0 || $startedAt === false || time() >= $startedAt + ($minutes * 60);
  }

  private function optionalPositiveInt($value, string $label): ?int {
    if ($value === null || $value === '') {
      return null;
    }
    $integer = filter_var($value, FILTER_VALIDATE_INT);
    if ($integer === false || $integer <= 0) {
      throw new \InvalidArgumentException($label . ' must be a positive number.');
    }
    return $integer;
  }
}
