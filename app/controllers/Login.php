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
// if (!defined("ROOT")) die ("direct script access denied!");
// define("ABSPATH") ? "" : die();
# ------------|  ./SECURITY CHECK

use \Model\Auth;
use \Model\User;

/**
 * Login()
 * *
 * The Login Page
 */
class Login extends Controller {
  # -----| Index() | -----
  public function index() {
    # Properties  ---------------
    $data['errors'] = [];
    $assessmentSubmissions = $_SESSION['evaluation_submissions'] ?? [];
    $assessmentScores = is_array($assessmentSubmissions)
      ? \Model\Assessment_submission::scorePayload($assessmentSubmissions)
      : [];
    $data['assessment_scores_json'] = json_encode($assessmentScores, JSON_UNESCAPED_UNICODE);
    if ($data['assessment_scores_json'] === false) {
      $data['assessment_scores_json'] = '{}';
    }
    $user = new User();
    # ------------|  ./Properties
    
    if ($_SERVER['REQUEST_METHOD'] == "POST") {
      # ...| TRUE Block - VALIDATE
      $row = $user->first([
        'email'=>$_POST['email'],
      ]);

      if ($row) {
        # ...| TRUE Block
        if (password_verify($_POST['password'], $row->password)) {
          $assessmentStorageFailed = false;
          if (is_array($assessmentSubmissions) && !empty($assessmentSubmissions)) {
            $assessment = new \Model\Assessment_submission();
            if (!$assessment->ensureSchema()) {
              $data['errors']['assessment'] = 'Your assessment results could not be saved. Please try logging in again later.';
              $assessmentStorageFailed = true;
            } else {
              try {
                $user->transaction(function () use ($user, $assessment, $row, $assessmentSubmissions) {
                  foreach ($assessmentSubmissions as $submission) {
                    if (is_array($submission) && !empty($submission['skill']) && !empty($submission['answers'])) {
                      $assessment->attachToUser((int)$row->id, $submission);
                    }
                  }
                });
                unset($_SESSION['evaluation_submissions'], $_SESSION['evaluation_course_slug']);
              } catch (\Throwable $error) {
                error_log('Login assessment save failed: ' . $error->getMessage());
                $data['errors']['assessment'] = 'Your assessment results could not be saved. Please try logging in again later.';
                $assessmentStorageFailed = true;
              }
            }
          }

          if (!$assessmentStorageFailed) {
            # ...| TRUE Block | Get User ROLE Name |-----
            $query = "select role from roles where id = :id limit 1";
            $id = $row->role;

            $role = $user->query($query,['id'=>$id]);
            if ($role) {
              # ...| TRUE Block
              $row->role_name = $role[0]->role;
            } else {
              # ...| FALSE Block
              $row->role_name = '';
            }
            # ---| ./IF/ELSE(Role)

            # -----| AUTHENTICATE |-----
            Auth::authenticate($row);
            message("Login seccessful!");
            redirect('admin/dashboard');
            return;
          }
        }
        # ---| ./IF(Password)
      }
      # ---| ./IF($Row)

      if (empty($data['errors']['assessment'])) {
        $data['errors']['email'] = "Wrong E-mail or Password!";
      }
    }
    # ---| ./IF(POST)
    
    $data['title'] = "Login";

    $this->view('auth/login',$data);
  }
  # ---| ./Index()\. | ---
}
# -----| ./Login()
