<?php

namespace Model;

if (!defined('ROOT')) {
  die('direct script access denied!');
}

class Quiz_attempt extends Model {
  protected $table = 'quiz_attempts';

  protected $allowedColumns = [
    'quiz_id',
    'user_id',
    'guest_token',
    'status',
    'started_at',
    'submitted_at',
    'raw_score',
    'total_marks',
    'ielts_band_score',
    'recommended_level',
  ];
}
