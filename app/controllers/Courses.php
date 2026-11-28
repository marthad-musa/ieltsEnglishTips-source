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
 * Courses()
 * *
 * The All-Courses Page
 */
class Courses extends Controller {
  # -----| Index() | -----
  public function index($slug = null, $action = null) {
    $course = new \Model\Course();
    $course_meta = new \Model\Course_meta();

    $data['title'] = "Courses";
    // $data['action'] = $action;
 
    # ...| READ ALL Courses
    $rows = $course->where(['approved'=>1,'published'=>1], 'desc');
    $data['rows'] = array_reverse($rows);

    $quiz_setting = new \Model\Exam_quiz_setting();
    $data['public_quizzes'] = [];
    if ($quiz_setting->schemaReady()) {
      try {
        $data['public_quizzes'] = $quiz_setting->publishedByLocation('random', 'courses');
      } catch (\PDOException $error) {
        error_log('Courses pop quizzes unavailable: ' . $error->getMessage());
      }
    }

    # ...| READ The Course Data
    // $data['row'] = $row = $course->first(['slug'=>$slug]);

    # ...| READ ALL Courses Metas
    $coursesMetas = $course_meta->where(['disabled'=>0,'course_id'=>$row->id ?? null], 'desc');
    if ($coursesMetas) {
      # ...| TRUE Block
      $data['coursesMeta'] = $coursesMetas;
    }
    # ---| ./IF(Courses Metas)

    $this->view('courses',$data);
  }
  # ---| ./Index()\. | ---

  # -----| Constructor |-----
  // function __construct() {
  //   echo "Courses Page";
  // }
  # ---| ./Constructor\. |---
}
# -----| ./Courses()
