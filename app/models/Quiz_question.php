<?php

namespace Model;

if (!defined('ROOT')) {
  die('direct script access denied!');
}

class Quiz_question extends Model {
  protected $table = 'questions';

  protected $allowedColumns = [
    'section_id',
    'material_id',
    'question_type',
    'question_order',
    'prompt_text',
    'cue_card_bullets',
    'prep_seconds',
    'speak_seconds',
    'min_words',
    'marks',
    'explanation',
  ];
}
