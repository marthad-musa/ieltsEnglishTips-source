<?php

namespace Model;

if (!defined('ROOT')) {
  die('direct script access denied!');
}

class Attempt_answer extends Model {
  protected $table = 'attempt_answers';

  protected $allowedColumns = [
    'attempt_id',
    'question_id',
    'selected_option_id',
    'answer_text',
    'word_count',
    'audio_response_url',
    'rubric_scores',
    'score_awarded',
    'evaluator_feedback',
  ];
}
