<?php

namespace Service;

if (!defined('ROOT')) {
  die('direct script access denied!');
}

class QuizRunnerService {
  public function load(int $quizId): array {
    $db = new \Database();
    $sections = $db->query(
      'SELECT id, skill_type, section_order, title, duration_minutes, instructions
       FROM quiz_sections WHERE quiz_id = :quiz_id ORDER BY section_order',
      ['quiz_id' => $quizId]
    );
    if (!is_array($sections) || $sections === []) {
      return [];
    }

    $sectionIds = array_map(function ($section) {
      return (int)$section->id;
    }, $sections);
    $sectionParams = [];
    $sectionHolders = $this->placeholders($sectionIds, 'section', $sectionParams);

    $materials = $db->query(
      'SELECT id, section_id, material_type, title, content_text, media_url, max_plays
       FROM section_materials WHERE section_id IN (' . $sectionHolders . ') ORDER BY id',
      $sectionParams
    );
    $materialsBySection = [];
    foreach (is_array($materials) ? $materials : [] as $material) {
      $materialsBySection[(int)$material->section_id][] = $material;
    }

    $questions = $db->query(
      'SELECT id, section_id, material_id, question_type, question_order, prompt_text,
              cue_card_bullets, prep_seconds, speak_seconds, min_words, marks
       FROM questions WHERE section_id IN (' . $sectionHolders . ')
       ORDER BY section_id, question_order',
      $sectionParams
    );
    $questions = is_array($questions) ? $questions : [];
    $questionIds = array_map(function ($question) {
      return (int)$question->id;
    }, $questions);
    $optionsByQuestion = [];
    if ($questionIds !== []) {
      $optionParams = [];
      $optionHolders = $this->placeholders($questionIds, 'question', $optionParams);
      $options = $db->query(
        'SELECT id, question_id, option_label, option_text
         FROM question_options WHERE question_id IN (' . $optionHolders . ') ORDER BY id',
        $optionParams
      );
      foreach (is_array($options) ? $options : [] as $option) {
        $optionsByQuestion[(int)$option->question_id][] = $option;
      }
    }

    $questionsBySection = [];
    foreach ($questions as $question) {
      $question->options = $optionsByQuestion[(int)$question->id] ?? [];
      $question->cue_card_bullets = $this->decodeBullets($question->cue_card_bullets ?? null);
      $questionsBySection[(int)$question->section_id][] = $question;
    }
    foreach ($sections as $section) {
      $section->materials = $materialsBySection[(int)$section->id] ?? [];
      $section->questions = $questionsBySection[(int)$section->id] ?? [];
    }
    return $sections;
  }

  private function placeholders(array $ids, string $prefix, array &$parameters): string {
    $holders = [];
    foreach (array_values($ids) as $index => $id) {
      $key = $prefix . '_' . $index;
      $holders[] = ':' . $key;
      $parameters[$key] = (int)$id;
    }
    return implode(',', $holders);
  }

  private function decodeBullets($json): array {
    if (!is_string($json) || trim($json) === '') {
      return [];
    }
    try {
      $decoded = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
      if (!is_array($decoded)) {
        return [];
      }
      return array_values(array_filter($decoded, 'is_string'));
    } catch (\JsonException $error) {
      error_log('Quiz cue card could not be decoded: ' . $error->getMessage());
      return [];
    }
  }
}
