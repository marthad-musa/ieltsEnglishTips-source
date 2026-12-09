<?php

namespace Service;

if (!defined('ROOT')) {
  die('direct script access denied!');
}

require_once __DIR__ . '/QuizPolicyService.php';
require_once __DIR__ . '/QuizMediaService.php';

class QuizBuilderService {
  private const SKILLS = ['listening', 'reading', 'writing', 'speaking', 'general'];
  private const MATERIAL_TYPES = ['audio', 'reading_passage', 'image_chart', 'instructions'];
  private const QUESTION_TYPES = [
    'mcq', 'multi_select', 'true_false_ng', 'matching',
    'fill_blank', 'short_answer', 'essay_writing', 'speaking_card',
  ];

  private QuizPolicyService $policy;
  private QuizMediaService $media;

  public function __construct() {
    $this->policy = new QuizPolicyService();
    $this->media = new QuizMediaService();
  }

  public function save(?int $quizId, array $metadata, array $definition, array $uploads): int {
    $quizData = $this->policy->normalize($metadata);
    $this->validateContext($quizData);
    $sections = $this->validateDefinition($definition);
    if ($quizData['quiz_type'] === 'assessment') {
      if ($quizData['duration_minutes'] > 60) {
        throw new \InvalidArgumentException('A four-skill assessment duration cannot exceed 60 minutes.');
      }
      foreach ($sections as $section) {
        if ($section['duration_minutes'] < 1 || $section['duration_minutes'] > 15) {
          throw new \InvalidArgumentException('Each assessment skill section must have a duration between 1 and 15 minutes.');
        }
      }
    }
    $files = $this->media->expandMultipleUpload($uploads);
    $uploadedKeys = [];
    $usedKeys = [];
    $oldKeys = $quizId !== null ? $this->audioKeysForQuiz($quizId) : [];

    try {
      $this->resolveMaterials($sections, $files, $uploadedKeys);
      $db = new \Database();
      $savedQuizId = $db->transaction(function () use ($db, $quizId, $quizData, $sections, &$usedKeys) {
        $quiz = new \Model\Quiz();
        if ($quizId !== null) {
          $existing = $db->query('SELECT id FROM quizzes WHERE id = :id LIMIT 1', ['id' => $quizId]);
          if (empty($existing)) {
            throw new \InvalidArgumentException('The quiz could not be found.');
          }
          $attempts = $db->query(
            'SELECT COUNT(*) AS attempt_count FROM quiz_attempts WHERE quiz_id = :quiz_id',
            ['quiz_id' => $quizId]
          );
          if (!empty($attempts) && (int)$attempts[0]->attempt_count > 0) {
            throw new \InvalidArgumentException('This quiz already has learner attempts. Create a new quiz version rather than replacing its questions.');
          }
          $quiz->update($quizId, $quizData);
          $db->query('DELETE FROM quiz_sections WHERE quiz_id = :quiz_id', ['quiz_id' => $quizId]);
          $savedQuizId = $quizId;
        } else {
          $quiz->insert($quizData);
          $savedQuizId = (int)$quiz->lastInsertId();
          if ($savedQuizId <= 0) {
            throw new \RuntimeException('The quiz could not be saved.');
          }
          (new \Model\Admin_activity())->record(
            'Quiz',
            $savedQuizId,
            (string)$quizData['title'],
            (int)$quizData['is_published'] === 1 ? 'Published' : 'Draft',
            (int)\Model\Auth::getId()
          );
        }

        foreach ($sections as $section) {
          $sectionModel = new \Model\Quiz_section();
          $sectionModel->insert([
            'quiz_id' => $savedQuizId,
            'skill_type' => $section['skill_type'],
            'section_order' => $section['section_order'],
            'title' => $section['title'],
            'duration_minutes' => $section['duration_minutes'],
            'instructions' => $section['instructions'],
          ]);
          $sectionId = (int)$sectionModel->lastInsertId();
          if ($sectionId <= 0) {
            throw new \RuntimeException('A quiz section could not be saved.');
          }

          $materialIds = [];
          foreach ($section['materials'] as $materialIndex => $material) {
            $materialModel = new \Model\Section_material();
            $materialModel->insert([
              'section_id' => $sectionId,
              'material_type' => $material['material_type'],
              'title' => $material['title'],
              'content_text' => $material['content_text'],
              'media_url' => $material['media_url'],
              'max_plays' => $material['max_plays'],
            ]);
            $materialId = (int)$materialModel->lastInsertId();
            if ($materialId <= 0) {
              throw new \RuntimeException('A section material could not be saved.');
            }
            $materialIds[$materialIndex] = $materialId;
            if ($material['media_url'] !== null) {
              $usedKeys[] = $material['media_url'];
            }
          }

          foreach ($section['questions'] as $question) {
            $questionModel = new \Model\Quiz_question();
            $questionModel->insert([
              'section_id' => $sectionId,
              'material_id' => $question['material_index'] === null
                ? null
                : ($materialIds[$question['material_index']] ?? null),
              'question_type' => $question['question_type'],
              'question_order' => $question['question_order'],
              'prompt_text' => $question['prompt_text'],
              'cue_card_bullets' => $question['cue_card_bullets'] === null
                ? null
                : json_encode($question['cue_card_bullets'], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
              'prep_seconds' => $question['prep_seconds'],
              'speak_seconds' => $question['speak_seconds'],
              'min_words' => $question['min_words'],
              'marks' => $question['marks'],
              'explanation' => $question['explanation'],
            ]);
            $questionId = (int)$questionModel->lastInsertId();
            if ($questionId <= 0) {
              throw new \RuntimeException('A quiz question could not be saved.');
            }
            foreach ($question['options'] as $option) {
              (new \Model\Quiz_question_option())->insert([
                'question_id' => $questionId,
                'option_label' => $option['option_label'],
                'option_text' => $option['option_text'],
                'is_correct' => $option['is_correct'],
                'match_pair_key' => $option['match_pair_key'],
              ]);
            }
          }
        }
        return $savedQuizId;
      });

      foreach (array_diff($oldKeys, $usedKeys) as $oldKey) {
        $this->media->deleteStoredKey($oldKey);
      }
      return (int)$savedQuizId;
    } catch (\Throwable $error) {
      foreach ($uploadedKeys as $key) {
        $this->media->deleteStoredKey($key);
      }
      throw $error;
    }
  }

  public function delete(int $quizId): void {
    $keys = $this->audioKeysForQuiz($quizId);
    $db = new \Database();
    $db->transaction(function () use ($db, $quizId) {
      $db->query('DELETE FROM quizzes WHERE id = :id', ['id' => $quizId]);
    });
    foreach ($keys as $key) {
      $this->media->deleteStoredKey($key);
    }
  }

  public function definitionForQuiz(int $quizId): array {
    $db = new \Database();
    $sections = $db->query(
      'SELECT id, skill_type, section_order, title, duration_minutes, instructions
       FROM quiz_sections WHERE quiz_id = :quiz_id ORDER BY section_order',
      ['quiz_id' => $quizId]
    );
    $definition = ['sections' => []];
    foreach (is_array($sections) ? $sections : [] as $section) {
      $materials = $db->query(
        'SELECT id, material_type, title, content_text, media_url, max_plays
         FROM section_materials WHERE section_id = :section_id ORDER BY id',
        ['section_id' => (int)$section->id]
      );
      $materialIndexById = [];
      $sectionData = [
        'skill_type' => $section->skill_type,
        'section_order' => (int)$section->section_order,
        'title' => $section->title,
        'duration_minutes' => (int)$section->duration_minutes,
        'instructions' => $section->instructions,
        'materials' => [],
        'questions' => [],
      ];
      foreach (is_array($materials) ? $materials : [] as $index => $material) {
        $materialIndexById[(int)$material->id] = $index;
        $sectionData['materials'][] = [
          'material_type' => $material->material_type,
          'title' => $material->title,
          'content_text' => $material->content_text,
          'media_url' => $material->media_url,
          'max_plays' => (int)$material->max_plays,
        ];
      }

      $questions = $db->query(
        'SELECT id, material_id, question_type, question_order, prompt_text,
                cue_card_bullets, prep_seconds, speak_seconds, min_words, marks, explanation
         FROM questions WHERE section_id = :section_id ORDER BY question_order',
        ['section_id' => (int)$section->id]
      );
      foreach (is_array($questions) ? $questions : [] as $question) {
        $options = $db->query(
          'SELECT option_label, option_text, is_correct, match_pair_key
           FROM question_options WHERE question_id = :question_id ORDER BY id',
          ['question_id' => (int)$question->id]
        );
        $bullets = null;
        if (is_string($question->cue_card_bullets) && $question->cue_card_bullets !== '') {
          try {
            $decoded = json_decode($question->cue_card_bullets, true, 512, JSON_THROW_ON_ERROR);
            $bullets = is_array($decoded) ? $decoded : null;
          } catch (\JsonException $error) {
            error_log('Invalid cue card data found for quiz question ' . (int)$question->id . '.');
          }
        }
        $sectionData['questions'][] = [
          'question_type' => $question->question_type,
          'question_order' => (int)$question->question_order,
          'prompt_text' => $question->prompt_text,
          'cue_card_bullets' => $bullets,
          'prep_seconds' => (int)$question->prep_seconds,
          'speak_seconds' => (int)$question->speak_seconds,
          'min_words' => $question->min_words === null ? null : (int)$question->min_words,
          'marks' => (float)$question->marks,
          'explanation' => $question->explanation,
          'material_index' => isset($materialIndexById[(int)$question->material_id])
            ? $materialIndexById[(int)$question->material_id]
            : null,
          'options' => array_map(function ($option) {
            return [
              'option_label' => $option->option_label,
              'option_text' => $option->option_text,
              'is_correct' => (int)$option->is_correct,
              'match_pair_key' => $option->match_pair_key,
            ];
          }, is_array($options) ? $options : []),
        ];
      }
      $definition['sections'][] = $sectionData;
    }
    return $definition;
  }

  private function validateContext(array $quizData): void {
    $db = new \Database();
    if ($quizData['course_id'] !== null) {
      $course = $db->query('SELECT id FROM courses WHERE id = :id LIMIT 1', ['id' => $quizData['course_id']]);
      if (empty($course)) {
        throw new \InvalidArgumentException('The selected course does not exist.');
      }
    }
    if ($quizData['chapter_id'] !== null) {
      if ($quizData['course_id'] === null) {
        throw new \InvalidArgumentException('A chapter/section must belong to a course.');
      }
      $section = $db->query(
        "SELECT unid FROM courses_meta
         WHERE unid = :unid AND course_id = :course_id
           AND tab = 'curriculum' AND data_type = 'curriculum' AND disabled = 0
         LIMIT 1",
        ['unid' => $quizData['chapter_id'], 'course_id' => $quizData['course_id']]
      );
      if (empty($section)) {
        throw new \InvalidArgumentException('The selected chapter/section is not in this course.');
      }
    }
    if ($quizData['lesson_id'] !== null) {
      if ($quizData['course_id'] === null) {
        throw new \InvalidArgumentException('A lesson must belong to a course.');
      }
      $lesson = $db->query(
        "SELECT cl.id FROM courses_lectures cl
         INNER JOIN courses_meta cm ON cm.unid = cl.unid
         WHERE cl.id = :lesson_id AND cm.course_id = :course_id
           AND cm.tab = 'curriculum' AND cm.disabled = 0 AND cl.disabled = 0
         LIMIT 1",
        ['lesson_id' => $quizData['lesson_id'], 'course_id' => $quizData['course_id']]
      );
      if (empty($lesson)) {
        throw new \InvalidArgumentException('The selected lesson is not in this course.');
      }
    }
  }

  private function validateDefinition(array $definition): array {
    $sections = $definition['sections'] ?? null;
    if (!is_array($sections) || count($sections) < 1 || count($sections) > 40) {
      throw new \InvalidArgumentException('Add between 1 and 40 quiz sections.');
    }

    $result = [];
    $questionCount = 0;
    foreach (array_values($sections) as $sectionIndex => $section) {
      if (!is_array($section)) {
        throw new \InvalidArgumentException('Each section must be an object.');
      }
      $skill = strtolower(trim((string)($section['skill_type'] ?? 'general')));
      if (!in_array($skill, self::SKILLS, true)) {
        throw new \InvalidArgumentException('A section has an unsupported skill type.');
      }
      $title = $this->requiredText($section['title'] ?? '', 'Section title', 255);
      $duration = $this->boundedInt($section['duration_minutes'] ?? 0, 0, 1440, 'Section duration');
      $materials = $this->normalizeMaterials($section['materials'] ?? []);
      $questions = $this->normalizeQuestions($section['questions'] ?? []);
      $questionCount += count($questions);
      if ($questionCount > 300) {
        throw new \InvalidArgumentException('A quiz can contain no more than 300 questions.');
      }

      if ($skill === 'listening'
        && !array_filter($materials, function ($material) { return $material['material_type'] === 'audio'; })) {
        throw new \InvalidArgumentException('Each listening section needs at least one audio material.');
      }
      if ($skill === 'reading'
        && !array_filter($materials, function ($material) { return $material['material_type'] === 'reading_passage'; })) {
        throw new \InvalidArgumentException('Each reading section needs a reading passage.');
      }
      if ($skill === 'writing') {
        $writingTasks = array_filter($questions, function ($question) { return $question['question_type'] === 'essay_writing'; });
        if (count($writingTasks) !== 2) {
          throw new \InvalidArgumentException('A writing section must contain Task 1 and Task 2 essay questions.');
        }
      }
      if ($skill === 'speaking') {
        $cueCards = array_filter($questions, function ($question) { return $question['question_type'] === 'speaking_card'; });
        if (count($cueCards) < 5) {
          throw new \InvalidArgumentException('A speaking section must contain at least five cue cards.');
        }
      }

      $result[] = [
        'skill_type' => $skill,
        'section_order' => $sectionIndex + 1,
        'title' => $title,
        'duration_minutes' => $duration,
        'instructions' => $this->longText($section['instructions'] ?? '', 'Section instructions', 500000),
        'materials' => $materials,
        'questions' => $questions,
      ];
    }
    if ($questionCount === 0) {
      throw new \InvalidArgumentException('Add at least one question to the quiz.');
    }
    return $result;
  }

  private function normalizeMaterials($materials): array {
    if (!is_array($materials) || count($materials) > 100) {
      throw new \InvalidArgumentException('A section can contain at most 100 materials.');
    }
    $result = [];
    foreach (array_values($materials) as $material) {
      if (!is_array($material)) {
        throw new \InvalidArgumentException('Each material must be an object.');
      }
      $type = strtolower(trim((string)($material['material_type'] ?? 'instructions')));
      if (!in_array($type, self::MATERIAL_TYPES, true)) {
        throw new \InvalidArgumentException('A material has an unsupported type.');
      }
      $result[] = [
        'material_type' => $type,
        'title' => $this->requiredText($material['title'] ?? 'Material', 'Material title', 255),
        'content_text' => $this->longText($material['content_text'] ?? '', 'Material text', 1000000),
        'media_url' => $this->safeMediaKey($material['media_url'] ?? null),
        'audio_upload_index' => $material['audio_upload_index'] ?? null,
        'max_plays' => $this->boundedInt($material['max_plays'] ?? 2, 1, 10, 'Audio play limit'),
      ];
    }
    return $result;
  }

  private function normalizeQuestions($questions): array {
    if (!is_array($questions) || count($questions) > 300) {
      throw new \InvalidArgumentException('A section can contain at most 300 questions.');
    }
    $result = [];
    foreach (array_values($questions) as $index => $question) {
      if (!is_array($question)) {
        throw new \InvalidArgumentException('Each question must be an object.');
      }
      $type = strtolower(trim((string)($question['question_type'] ?? '')));
      if (!in_array($type, self::QUESTION_TYPES, true)) {
        throw new \InvalidArgumentException('A question has an unsupported type.');
      }
      $bullets = $question['cue_card_bullets'] ?? null;
      if ($type === 'speaking_card') {
        if (!is_array($bullets) || count($bullets) < 3 || count($bullets) > 12) {
          throw new \InvalidArgumentException('Each speaking cue card needs between 3 and 12 bullet points.');
        }
        $bullets = array_map(function ($bullet) {
          return $this->requiredText($bullet, 'Cue card bullet', 500);
        }, array_values($bullets));
      } else {
        $bullets = null;
      }

      $options = $this->normalizeOptions($question['options'] ?? [], $type);
      $materialIndex = $question['material_index'] ?? null;
      if ($materialIndex !== null && $materialIndex !== '') {
        $materialIndex = filter_var($materialIndex, FILTER_VALIDATE_INT);
        if ($materialIndex === false || $materialIndex < 0) {
          throw new \InvalidArgumentException('A question references an invalid material index.');
        }
      } else {
        $materialIndex = null;
      }
      $minWords = $question['min_words'] ?? null;
      if ($minWords === '' || $minWords === null) {
        $minWords = null;
      } else {
        $minWords = $this->boundedInt($minWords, 1, 100000, 'Minimum word count');
      }

      $result[] = [
        'question_type' => $type,
        'question_order' => $index + 1,
        'prompt_text' => $this->requiredText($question['prompt_text'] ?? '', 'Question prompt', 100000),
        'cue_card_bullets' => $bullets,
        'prep_seconds' => $this->boundedInt($question['prep_seconds'] ?? 60, 1, 3600, 'Preparation time'),
        'speak_seconds' => $this->boundedInt($question['speak_seconds'] ?? 120, 1, 7200, 'Speaking time'),
        'min_words' => $minWords,
        'marks' => $this->boundedFloat($question['marks'] ?? 1, 0, 999.99, 'Question marks'),
        'explanation' => $this->longText($question['explanation'] ?? '', 'Explanation', 10000),
        'material_index' => $materialIndex,
        'options' => $options,
      ];
    }
    return $result;
  }

  private function normalizeOptions($options, string $type): array {
    if (!is_array($options) || count($options) > 100) {
      throw new \InvalidArgumentException('A question can contain at most 100 options.');
    }
    if (in_array($type, ['essay_writing', 'speaking_card'], true)) {
      if ($options !== []) {
        throw new \InvalidArgumentException('Writing and speaking prompts do not use answer options.');
      }
      return [];
    }

    $result = [];
    $correctCount = 0;
    foreach (array_values($options) as $option) {
      if (!is_array($option)) {
        throw new \InvalidArgumentException('Each answer option must be an object.');
      }
      $isCorrect = !empty($option['is_correct']) ? 1 : 0;
      $correctCount += $isCorrect;
      $result[] = [
        'option_label' => $this->requiredText($option['option_label'] ?? '', 'Option label', 255),
        'option_text' => $this->requiredText($option['option_text'] ?? '', 'Option text', 10000),
        'is_correct' => $isCorrect,
        'match_pair_key' => isset($option['match_pair_key']) && trim((string)$option['match_pair_key']) !== ''
          ? $this->requiredText($option['match_pair_key'], 'Matching pair key', 255)
          : null,
      ];
    }
    if (count($result) < 2 || $correctCount === 0) {
      throw new \InvalidArgumentException('Objective questions need at least two options and one correct answer.');
    }
    if (in_array($type, ['mcq', 'true_false_ng'], true) && $correctCount !== 1) {
      throw new \InvalidArgumentException('Single-answer questions must have exactly one correct option.');
    }
    if ($type === 'matching') {
      foreach ($result as $option) {
        if ($option['match_pair_key'] === null) {
          throw new \InvalidArgumentException('Every matching option needs a match-pair key.');
        }
      }
    }
    return $result;
  }

  private function resolveMaterials(array &$sections, array $files, array &$uploadedKeys): void {
    $nextAudioIndex = 0;
    foreach ($sections as &$section) {
      foreach ($section['materials'] as &$material) {
        if ($material['material_type'] !== 'audio') {
          $material['media_url'] = null;
          continue;
        }
        $index = $material['audio_upload_index'];
        if ($index === null || $index === '') {
          $index = $nextAudioIndex;
        }
        $index = filter_var($index, FILTER_VALIDATE_INT);
        if ($index === false || $index < 0) {
          throw new \InvalidArgumentException('Audio upload indexes must be zero or greater.');
        }
        $nextAudioIndex = max($nextAudioIndex, $index + 1);
        $file = $files[$index] ?? null;
        if ($file && ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
          $key = $this->media->uploadAudio($file);
          $uploadedKeys[] = $key;
          $material['media_url'] = $key;
        } elseif ($material['media_url'] !== null && $this->media->isStoredKey($material['media_url'])) {
          // Keep the existing private file when an edit does not replace it.
        } else {
          throw new \InvalidArgumentException('Upload an audio file for every audio material.');
        }
        unset($material['audio_upload_index']);
      }
      unset($material);
      foreach ($section['questions'] as $question) {
        if ($question['material_index'] !== null
          && !array_key_exists($question['material_index'], $section['materials'])) {
          throw new \InvalidArgumentException('A question references a material that does not exist.');
        }
      }
    }
    unset($section);
  }

  private function audioKeysForQuiz(int $quizId): array {
    $rows = (new \Database())->query(
      'SELECT m.media_url
       FROM section_materials m
       INNER JOIN quiz_sections s ON s.id = m.section_id
       WHERE s.quiz_id = :quiz_id AND m.material_type = "audio"',
      ['quiz_id' => $quizId]
    );
    $keys = [];
    foreach (is_array($rows) ? $rows : [] as $row) {
      if ($this->media->isStoredKey($row->media_url ?? null)) {
        $keys[] = $row->media_url;
      }
    }
    return array_values(array_unique($keys));
  }

  private function safeMediaKey($key): ?string {
    if ($key === null || $key === '') {
      return null;
    }
    if (!is_string($key)
      || (!preg_match('/^[a-f0-9]{64}\.(mp3|ogg|wav)$/', $key)
        && !preg_match('/^legacy:[A-Za-z0-9._-]+\.mp3$/', $key))) {
      throw new \InvalidArgumentException('An audio material has an invalid stored media reference.');
    }
    return $key;
  }

  private function requiredText($value, string $label, int $maxLength): string {
    if (!is_string($value) && !is_numeric($value)) {
      throw new \InvalidArgumentException($label . ' is required.');
    }
    $text = trim((string)$value);
    $length = function_exists('mb_strlen') ? mb_strlen($text, 'UTF-8') : strlen($text);
    if ($text === '' || $length > $maxLength) {
      throw new \InvalidArgumentException($label . ' is required and must be no longer than ' . $maxLength . ' characters.');
    }
    return $text;
  }

  private function longText($value, string $label, int $maxLength): string {
    if (!is_string($value) && !is_numeric($value)) {
      throw new \InvalidArgumentException($label . ' must be text.');
    }
    $text = (string)$value;
    $length = function_exists('mb_strlen') ? mb_strlen($text, 'UTF-8') : strlen($text);
    if ($length > $maxLength) {
      throw new \InvalidArgumentException($label . ' is too long.');
    }
    return $text;
  }

  private function boundedInt($value, int $minimum, int $maximum, string $label): int {
    $integer = filter_var($value, FILTER_VALIDATE_INT);
    if ($integer === false || $integer < $minimum || $integer > $maximum) {
      throw new \InvalidArgumentException($label . ' is outside the allowed range.');
    }
    return $integer;
  }

  private function boundedFloat($value, float $minimum, float $maximum, string $label): float {
    $number = filter_var($value, FILTER_VALIDATE_FLOAT);
    if ($number === false || $number < $minimum || $number > $maximum) {
      throw new \InvalidArgumentException($label . ' is outside the allowed range.');
    }
    return (float)$number;
  }
}
