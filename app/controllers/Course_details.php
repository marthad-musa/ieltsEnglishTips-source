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
 * Course-details()
 * *
 * The Single-Course Page
 */
class Course_details extends Controller {
  # -----| Index() | -----
  public function index($slug = null) {
    $course = new \Model\Course();
    $course_meta = new \Model\Course_meta();

    $data['title'] = "Course Details";
 
    # ...| READ ALL Courses
    $course_rows = $course->where(['approved'=>1,'published'=>1], 'desc', 10);
    $data['rows'] = is_array($course_rows) ? array_reverse($course_rows) : [];

    # ...| READ The Course Data
    $data['row'] = $row = $course->first(['slug'=>$slug]);
    $data['promo_videos'] = [];
    if (!empty($row->id)) {
      $promo_video_model = new \Model\Course_promo_video();
      if ($promo_video_model->schemaReady()) {
        try {
          $data['promo_videos'] = $promo_video_model->forCourse((int)$row->id);
        } catch (\PDOException $error) {
          error_log('Course promotional videos unavailable; rendering the existing course preview: ' . $error->getMessage());
        }
      }
    }

    $data['cms_blocks'] = [];
    if (!empty($row->id)) {
      try {
        $cms_pages = new \Model\Cms_page();
        if ($cms_pages->courseTargetSchemaReady()) {
          $data['cms_blocks'] = $cms_pages->publishedBlocksForCourse($row->id);
        }
      } catch (\PDOException $error) {
        error_log('Course CMS blocks unavailable; rendering the existing course page: ' . $error->getMessage());
      }
    }

    $data['assessment_quizzes'] = [];
    if (!empty($row->id)) {
      try {
        require_once __DIR__ . '/../services/QuizPolicyService.php';
        $skillQuizModel = new \Model\Quiz();
        if ($skillQuizModel->schemaReady()) {
          $policy = new \Service\QuizPolicyService();
          foreach ($skillQuizModel->publishedForCourse((int)$row->id) as $quiz) {
            if ($quiz->quiz_type === 'assessment'
              && $policy->expectedLocation((string)$quiz->quiz_type) === (string)$quiz->placement_location) {
              $data['assessment_quizzes'][] = $quiz;
            }
          }
        }
      } catch (\Throwable $error) {
        error_log('Course placement assessments unavailable: ' . $error->getMessage());
      }
    }

    # ...| READ ALL Courses Metas
    $course_meta_rows = $course_meta->where(['disabled'=>0,'course_id'=>$row->id ?? null], 'desc');
    $coursesMetas = is_array($course_meta_rows) ? array_reverse($course_meta_rows) : [];
    if ($coursesMetas) {
      # ...| TRUE Block
      $data['coursesMeta'] = $coursesMetas;
    }
    # ---| ./IF(Courses Metas)

    # ...| READ ALL Courses Order by Trending Value
    $query = "select * from courses where approved = 0 order by trending desc limit 5";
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

    $this->view('course-details',$data);
  }
  # ---| ./Index()\. | ---
  
  # -----| Enroll() |-----
  public function enroll($slug = null) {
    if (!\Model\Auth::logged_in()) {
      message('Please, log in!');
      redirect('login');
    }

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
      redirect('course_details/'.$slug);
    }

    if (($_POST['csrf_code'] ?? '') !== ($_SESSION['csrf_code'] ?? '')) {
      message('Security check failed.');
      redirect('course_details/'.$slug);
    }

    $course = new \Model\Course();
    $row = $course->first([
      'slug' => $slug,
      'approved' => 1,
      'published' => 1
    ]);

    if (!$row) {
      message('Course not found.');
      redirect('courses');
    }

    $user = new \Model\User();
    $currentUser = $user->first(['id' => \Model\Auth::getId()]);

    if (!$currentUser || (int)$currentUser->role_id !== 1) {
      redirect('admin/lessons');
    }

    $enrollment = new \Model\Enrollment();
    $existing = $enrollment->first([
      'user_id' => $currentUser->id,
      'course_id' => $row->id
    ]);

    if ($existing) {
      if ((int)$existing->disabled === 1) {
        $enrollment->update($existing->id, ['disabled' => 0]);
      }
    } else {
      $enrollment->insert([
        'user_id' => $currentUser->id,
        'course_id' => $row->id,
        'disabled' => 0
      ]);
    }

    message($row->welcome_message ?: 'You have been enrolled successfully.');
    redirect('admin/course-details/'.$row->slug);
  }
  # ---| ./Enroll()\. | ---

  # -----| Constructor |-----
  // function __construct() {
  //   echo "Home Page";
  // }
  # ---| ./Constructor\. |---
}
# -----| ./Course-details()
