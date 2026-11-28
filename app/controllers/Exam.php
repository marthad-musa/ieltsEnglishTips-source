<?php

/**
 * User: TECH-Tag
 * Date: 08/16/2025
 * Time: 07:37 PM
 * * *
 * @author  Marthad Musa <marthad.musa@gmail.com>
 * @package https://marthadmusa.blogger.com
 */

# NameSpace  ---------------
namespace Controller;
# ------------|  ./NameSpace

# SECURITY CHECK  ---------------
if (!defined("ROOT")) die ("direct script access denied!");
// define("ABSPATH") ? "" : die();
# ------------|  ./SECURITY CHECK


/**
 * Exam()
 * *
 * The Exam Page
 */
class Exam extends Controller {
  # -----| Index() | -----
  public function index($slug = null) {
    $course = new \Model\Course();
    $course_meta = new \Model\Course_meta();

    $data['title'] = "Exam";
 
    # ...| READ ALL Courses
    $data['rows'] = $course->where(['approved'=>1,'published'=>1], 'desc', 10);

    # ...| READ The Course Data
    $data['row'] = $row = $course->first(['slug'=>$slug]);

    # ...| READ ALL Courses Metas
    $coursesMetas = $course_meta->where(['disabled'=>0,'course_id'=>$row->id ?? null], 'desc');
    if ($coursesMetas) {
      # ...| TRUE Block
      $data['coursesMeta'] = $coursesMetas;
    }
    # ---| ./IF(Courses Metas)

    # ...| READ ALL Courses Order by Trending Value
    $query = "select * from courses where approved = 1 and published = 1 order by trending desc limit 5";
    $data['trending'] = $course->query($query);

    if ($data['rows']) {
      # ...| TRUE Block
      $data['first_row'] = $data['rows'][0];
      unset($data['rows'][0]);

      $total_rows = count($data['rows']);
      $half_rows = round($total_rows / 2);

      /**
       * Splice()
       * *
       * a method that split an array() acourding to it's offset
       * and the data it removes will be excluded from the whole array.
       */
      $data['rows1'] = array_splice($data['rows'], 0, $half_rows);
      $data['rows2'] = $data['rows'];
    }
    # ---| ./IF(Rows)

    $this->view('exam',$data);
  }
  # ---| ./Index()\. | ---

  public function take($exam_id = null) {
    $exam_id = (int)$exam_id;
    if ($exam_id <= 0) {
      message('Exam not found.');
      redirect('admin/exams');
      return;
    }

    $exam = new \Model\Exam();
    $question = new \Model\Question();
    $exam_row = $exam->first(['id' => $exam_id]);
    if (!$exam_row) {
      message('Exam not found.');
      redirect('admin/exams');
      return;
    }

    $quiz_setting = new \Model\Exam_quiz_setting();
    $settings_available = $quiz_setting->schemaReady();
    $setting = $settings_available ? $quiz_setting->getForExam($exam_id) : null;
    $quiz_type = \Model\Quiz_type::normalize($setting->quiz_type ?? null);

    if ($quiz_type === 'assessment') {
      if (($setting->location_context ?? '') !== 'pre_enrollment') {
        http_response_code(404);
        echo 'Assessment location is invalid.';
        return;
      }
      $course = (new \Model\Course())->first(['id' => (int)$exam_row->course_id]);
      if (!$course || empty($course->slug)) {
        http_response_code(404);
        echo 'Assessment course not found.';
        return;
      }
      redirect('evaluation?course=' . rawurlencode($course->slug));
      return;
    }

    $public_quiz = $quiz_type === 'quiz'
      && ($setting->location_context ?? '') === 'random'
      && in_array($setting->location_ref ?? '', ['home', 'courses', 'both'], true)
      && (int)($exam_row->approved ?? 0) === 1
      && (int)($exam_row->published ?? 0) === 1
      && (int)($exam_row->disabled ?? 0) === 0;

    if ($quiz_type === 'quiz' && !$public_quiz) {
      http_response_code(404);
      echo 'Quiz not found.';
      return;
    }

    $user_id = \Model\Auth::logged_in() ? (int)\Model\Auth::getId() : 0;
    $uid = $user_id > 0 ? (new \Model\User())->first(['id' => $user_id]) : null;

    if (!$public_quiz) {
      if ($user_id <= 0) {
        message('Please log in to access this exam.');
        redirect('login');
        return;
      }

      if ($setting && in_array($quiz_type, ['homework', 'test', 'exam'], true)) {
        if ((int)($exam_row->approved ?? 0) !== 1
          || (int)($exam_row->published ?? 0) !== 1
          || (int)($exam_row->disabled ?? 0) !== 0) {
          http_response_code(404);
          echo 'Quiz not found.';
          return;
        }
        $definition = \Model\Quiz_type::definition($quiz_type);
        $location_ref = (string)($setting->location_ref ?? '');
        if ($definition === null
          || ($setting->location_context ?? '') !== $definition['location']
          || !$quiz_setting->validateAssignment(
            (int)($exam_row->course_id ?? 0),
            $quiz_type,
            $location_ref === '' ? null : $location_ref
          )) {
          http_response_code(404);
          echo 'Quiz location is invalid.';
          return;
        }

        $course = (new \Model\Course())->first(['id' => (int)$exam_row->course_id]);
        $is_course_owner = (int)($course->user_id ?? 0) === $user_id;
        $is_admin = (int)($uid->role_id ?? 0) === 3;
        $is_enrolled = (new \Model\Enrollment())->first([
          'user_id' => $user_id,
          'course_id' => (int)$exam_row->course_id,
          'disabled' => 0,
        ]);
        if (!$is_course_owner && !$is_admin && !$is_enrolled) {
          message('Enroll in the course to access this quiz.');
          redirect('courses');
          return;
        }
        if ($quiz_type === 'exam'
          && ($setting->location_context ?? '') === 'course_end'
          && !$is_course_owner && !$is_admin) {
          require_once __DIR__ . '/../services/CourseProgressService.php';
          $progress = new \Service\CourseProgressService();
          $courseDetailsUrl = 'admin/course_details/' . rawurlencode((string)($course->slug ?? ''));
          if (!$progress->schemaReady()) {
            message('The course completion tracker is not ready. Please try again later.');
            redirect($courseDetailsUrl);
            return;
          }
          try {
            if (!$progress->isCourseComplete((int)$exam_row->course_id, $user_id)) {
              message('Complete all course lessons and submit every assigned homework before taking the final exam.');
              redirect($courseDetailsUrl);
              return;
            }
          } catch (\Throwable $error) {
            error_log('Legacy course-end exam access check failed: ' . $error->getMessage());
            message('Final exam access is temporarily unavailable. Please try again later.');
            redirect($courseDetailsUrl);
            return;
          }
        }
      } else {
        $enroll = new \Model\Exam_enroll();
        if (!$enroll->exists($user_id, $exam_id)) {
          message('You must be enrolled in this exam before you can take it.');
          redirect('admin/exams');
          return;
        }
      }
    }

    $questions = $question->where(['exam_id' => $exam_id]);
    $data = [
      'title' => $public_quiz ? 'Free Pop Quiz' : 'Student Exam',
      'exam' => $exam_row,
      'questions' => is_array($questions) ? $questions : [],
      'question_model' => $question,
      'uid' => $uid,
      'quiz_type' => $quiz_type ?? 'exam',
      'quiz_definition' => \Model\Quiz_type::definition($quiz_type ?? 'exam'),
      'public_quiz' => $public_quiz,
    ];

    $this->view('exam_take', $data);
  }

  # -----| Constructor |-----
  // function __construct() {
  //   echo "Exam Page";
  // }
  # ---| ./Constructor\. |---
}
# -----| ./Exam()
