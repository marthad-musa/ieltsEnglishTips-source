<?php

namespace Model;

if (!defined('ROOT')) {
  die('direct script access denied!');
}

class Section_material extends Model {
  protected $table = 'section_materials';

  protected $allowedColumns = [
    'section_id',
    'material_type',
    'title',
    'content_text',
    'media_url',
    'max_plays',
  ];
}
