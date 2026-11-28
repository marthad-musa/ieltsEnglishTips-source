<?php

namespace Model;

if (!defined("ROOT")) die ("direct script access denied!");

class Quiz_type {
  private const TYPES = [
    'assessment' => [
      'label' => 'Assessment / Evaluation',
      'location' => 'pre_enrollment',
      'location_label' => 'Before enrolling in a course',
    ],
    'homework' => [
      'label' => 'Homework',
      'location' => 'lesson_end',
      'location_label' => 'At the end of a lesson (optional)',
    ],
    'test' => [
      'label' => 'Test',
      'location' => 'section_end',
      'location_label' => 'At the end of a chapter / section',
    ],
    'quiz' => [
      'label' => 'Quiz',
      'location' => 'random',
      'location_label' => 'Public pop-quiz placement',
    ],
    'exam' => [
      'label' => 'Exam',
      'location' => 'course_end',
      'location_label' => 'At the end of a course',
    ],
  ];

  public static function definitions(): array {
    return self::TYPES;
  }

  public static function assessmentSkills(): array {
    return ['listening', 'reading', 'writing', 'speaking'];
  }

  public static function normalizeAssessmentSkill($skill): ?string {
    if (!is_string($skill)) {
      return null;
    }

    $skill = strtolower(trim($skill));
    return in_array($skill, self::assessmentSkills(), true) ? $skill : null;
  }

  public static function normalize($type): ?string {
    if (!is_string($type)) {
      return null;
    }

    $type = strtolower(trim($type));
    return array_key_exists($type, self::TYPES) ? $type : null;
  }

  public static function definition($type): ?array {
    $type = self::normalize($type);
    return $type !== null ? self::TYPES[$type] : null;
  }

  public static function isValidReference(string $type, $reference): bool {
    if (self::normalize($type) === null) {
      return false;
    }

    if ($type === 'assessment') {
      return $reference === null || $reference === '';
    }

    if ($type === 'quiz') {
      return is_string($reference)
        && in_array($reference, ['home', 'courses', 'both'], true);
    }

    return (is_string($reference) || is_int($reference))
      && ctype_digit((string)$reference)
      && (int)$reference > 0;
  }

  public static function assignment(string $type): ?array {
    $definition = self::definition($type);
    if ($definition === null) {
      return null;
    }

    return [
      'quiz_type' => self::normalize($type),
      'location_context' => $definition['location'],
      'location_label' => $definition['location_label'],
    ];
  }
}
