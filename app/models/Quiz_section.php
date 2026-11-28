<?php

namespace Model;

if (!defined('ROOT')) {
  die('direct script access denied!');
}

class Quiz_section extends Model {
  protected $table = 'quiz_sections';

  protected $allowedColumns = [
    'quiz_id',
    'skill_type',
    'section_order',
    'title',
    'duration_minutes',
    'instructions',
  ];
}
