<?php

namespace Model;

class Course_lecture_material extends Model {
  protected $table = "course_lecture_materials";
  protected $allowedColumns = [
    'lecture_id',
    'material_type',
    'title',
    'file',
    'external_url',
    'quiz_id',
    'content_html',
    'duration_seconds',
    'sort_order',
    'is_preview',
    'disabled',
  ];

  public function schemaReady() {
    try {
      $rows = $this->query(
        "SELECT COUNT(*) AS `available`
         FROM `information_schema`.`tables`
         WHERE `table_schema` = DATABASE()
           AND `table_name` = 'course_lecture_materials'"
      );
      return !empty($rows) && (int)$rows[0]->available === 1;
    } catch (\PDOException $error) {
      error_log('Could not check the course lecture materials schema: ' . $error->getMessage());
      return false;
    }
  }

  public function forLecture($lecture_id) {
    return $this->query(
      "SELECT * FROM `course_lecture_materials`
       WHERE `lecture_id` = :lecture_id AND `disabled` = 0
       ORDER BY `sort_order` ASC, `id` ASC",
      ['lecture_id' => (int)$lecture_id]
    ) ?: [];
  }
}
