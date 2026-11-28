<?php

/**
 * User: TECH-Tag
 * Date: 08/16/2025
 * @author Marthad Musa <marthad.musa@gmail.com>
 */

namespace Model;

if (!defined("ROOT")) die ("direct script access denied!");

class Exam extends Model {
  public $errors = [];
  protected $table = "exam";

  protected $afterSelect = [
    'get_user',
    'get_course',
  ];

  protected $beforeUpdate = [];

  protected $allowedColumns = [
    'id',
    'user_id',
    'exam_title',
    'exam_description',
    'exam_datetime',
    'exam_duration',
    'total_question',
    'right_answer_mark',
    'wrong_answer_mark',
    'exam_created_on',
    'exam_status',
    'created_by',
    'course_id',
    'approved',
    'published',
    'csrf_code',
    'disabled',
  ];

  public function validate($data) {
    $this->errors = [];

    if (empty($data['exam_title'])) {
      $this->errors['exam_title'] = "Exam title is required!";
    } elseif (!preg_match("/^[a-zA-Z0-9 \-\_\&\!\#\$\%\?\.\(\)\{\}\[\]\'\"\/\,]+$/", trim((string)$data['exam_title']))) {
      $this->errors['exam_title'] = "Invalid Charactors!";
    }

    if (empty($data['course_id'])) {
      $this->errors['course_id'] = "Course is required!";
    }

    if (Quiz_type::normalize($data['quiz_type'] ?? 'exam') === null) {
      $this->errors['quiz_type'] = 'Choose one of the available quiz types.';
    }

    return empty($this->errors);
  }

  public function edit_validate($data, $id = null) {
    $this->errors = [];

    if (empty($data['exam_title'])) {
      $this->errors['exam_title'] = "Exam title is required!";
    } elseif (!preg_match("/^[a-zA-Z0-9 \-\_\&\!\#\$\%\?\.\(\)\{\}\[\]\'\"\/\,]+$/", trim((string)$data['exam_title']))) {
      $this->errors['exam_title'] = "Invalid Charactors!";
    }

    if (empty($data['course_id'])) {
      $this->errors['course_id'] = "Course is required!";
    }

    if (Quiz_type::normalize($data['quiz_type'] ?? 'exam') === null) {
      $this->errors['quiz_type'] = 'Choose one of the available quiz types.';
    }

    if (empty($data['exam_datetime']) && Quiz_type::normalize($data['quiz_type'] ?? 'exam') !== 'assessment') {
      $this->errors['exam_datetime'] = "Set Date &amp; Time for exam!";
    }
    if (empty($data['exam_duration'])) {
      $this->errors['exam_duration'] = "Set Duration Time for exam!";
    }
    if (empty($data['total_question'])) {
      $this->errors['total_question'] = "Set total number of question for exam!";
    }
    if (empty($data['right_answer_mark'])) {
      $this->errors['right_answer_mark'] = "Set right answer mark for exam!";
    }
    if (empty($data['wrong_answer_mark'])) {
      $this->errors['wrong_answer_mark'] = "Set wrong answer mark for exam!";
    }
    if (empty($data['exam_status'])) {
      $this->errors['exam_status'] = "Set status for exam!";
    }

    return empty($this->errors);
  }

  protected function get_user($rows) {
    $db = new \Database();
    if (!empty($rows[0]->user_id)) {
      foreach ($rows as $key => $row) {
        $user = $db->query(
          "SELECT firstname, lastname, role_id, image FROM users WHERE id = :id LIMIT 1",
          ['id' => $row->user_id]
        );
        if (!empty($user)) {
          $user[0]->name = $user[0]->firstname . ' ' . $user[0]->lastname;
          $rows[$key]->user_row = $user[0];
        }
      }
    }
    return $rows;
  }

  protected function get_course($rows) {
    $db = new \Database();
    if (!empty($rows[0]->course_id)) {
      foreach ($rows as $key => $row) {
        $course = $db->query(
          "SELECT * FROM courses WHERE id = :id LIMIT 1",
          ['id' => $row->course_id]
        );
        if (!empty($course)) {
          $rows[$key]->course_row = $course[0];
        }
      }
    }
    return $rows;
  }

  public function exam_not_started(int $id): bool {
    $rows = $this->query("SELECT exam_datetime FROM exam WHERE id = :id", ['id' => $id]);
    if (empty($rows) || empty($rows[0]->exam_datetime)) {
      return false;
    }
    $exam_datetime = strtotime($rows[0]->exam_datetime);
    return $exam_datetime !== false && $exam_datetime > time();
  }

  public function get_exam_question_limit(int $id): mixed {
    $rows = $this->query("SELECT total_question FROM exam WHERE id = :id", ['id' => $id]);
    return !empty($rows) ? (int)$rows[0]->total_question : 0;
  }

  public function Get_total_question(int $id): mixed {
    $rows = $this->query(
      "SELECT COUNT(*) AS total FROM question WHERE exam_id = :exam_id",
      ['exam_id' => $id]
    );
    return (int)($rows[0]->total ?? 0);
  }

  public function allowed_question_add(int $id): bool {
    return $this->Get_total_question($id) < $this->get_exam_question_limit($id);
  }

  public function Get_id(int $csrf_code): mixed {
    $rows = $this->query("SELECT id FROM exam WHERE csrf_code = :csrf_code", ['csrf_code' => $csrf_code]);
    return !empty($rows) ? (int)$rows[0]->id : null;
  }

  public function Fill_exam_list(): string {
    $rows = $this->query(
      "SELECT id, exam_title FROM exam
       WHERE exam_status IN ('Created', 'Pending')
       ORDER BY exam_title ASC"
    );
    $output = '';
    foreach (is_array($rows) ? $rows : [] as $row) {
      $output .= '<option value="' . (int)$row->id . '">' .
        htmlspecialchars($row->exam_title, ENT_QUOTES, 'UTF-8') . '</option>';
    }
    return $output;
  }

  public function get_pending_approvals() {
    return $this->query(
      "SELECT id, exam_title, created_by, exam_created_on
       FROM exam
       WHERE approved = 0 AND published = 0 AND disabled = 0
       ORDER BY exam_created_on DESC"
    );
  }

  public function publish_exam($id) {
    return $this->query(
      "UPDATE exam SET approved = 1, published = 1 WHERE id = :id",
      ['id' => $id]
    );
  }

  public function get_published_exams() {
    return $this->query(
      "SELECT id, exam_title, exam_datetime, exam_duration, course_id
       FROM exam
       WHERE approved = 1 AND published = 1 AND disabled = 0
       ORDER BY exam_datetime ASC"
    );
  }

  public function get_teacher_exams($teacher_id) {
    return $this->query(
      "SELECT id, exam_title, exam_datetime, exam_duration, approved, published, exam_created_on
       FROM exam
       WHERE (created_by = :created_by OR user_id = :user_id) AND disabled = 0
       ORDER BY exam_created_on DESC",
      ['created_by' => $teacher_id, 'user_id' => $teacher_id]
    );
  }

  public function get_exam_results($exam_id) {
    return $this->query(
      "SELECT er.*, u.firstname, u.lastname, u.email
       FROM exam_results er
       JOIN users u ON er.user_id = u.id
       WHERE er.exam_id = :exam_id AND er.disabled = 0
       ORDER BY er.submitted_at DESC",
      ['exam_id' => $exam_id]
    );
  }

  public function allow_retake($exam_id, $user_id) {
    return $this->query(
      "UPDATE exam_results SET retake_allowed = 1
       WHERE exam_id = :exam_id AND user_id = :user_id",
      ['exam_id' => $exam_id, 'user_id' => $user_id]
    );
  }
}
