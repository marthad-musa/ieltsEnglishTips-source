<?php

namespace Model;

if (!defined('ROOT')) {
  die('direct script access denied!');
}

class Quiz_question_option extends Model {
  protected $table = 'question_options';

  protected $allowedColumns = [
    'question_id',
    'option_label',
    'option_text',
    'is_correct',
    'match_pair_key',
  ];
}
