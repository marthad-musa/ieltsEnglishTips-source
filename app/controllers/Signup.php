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


/**
 * Signup()
 * *
 * The Signup Page
 */
class Signup extends Controller {
  # -----| Index() | -----
  public function index() {
    # Properties  ---------------
    $data['errors'] = [];
    $data['assessment_submissions'] = $_SESSION['evaluation_submissions'] ?? [];
    $assessmentScores = is_array($data['assessment_submissions'])
      ? \Model\Assessment_submission::scorePayload($data['assessment_submissions'])
      : [];
    $data['assessment_scores_json'] = json_encode($assessmentScores, JSON_UNESCAPED_UNICODE);
    if ($data['assessment_scores_json'] === false) {
      $data['assessment_scores_json'] = '{}';
    }
    $user = new \Model\User();
    # ------------|  ./Properties

    if ($_SERVER['REQUEST_METHOD'] == "POST") {
      # ...| TRUE Block
      if ($user->validate($_POST)) {
        # ...| TRUE Block
        $_POST['date'] = date("Y-m-d H:i:s");
        $_POST['role'] = 1; /*3=>Admin | 2=>Teacher | 1=>User*/
        $_POST['image'] = "assets/img/noimage.jpg";
        $_POST['password'] = password_hash($_POST['password'], PASSWORD_DEFAULT);

        if (!empty($data['assessment_submissions'])) {
          $assessment = new \Model\Assessment_submission();
          if (!$assessment->ensureSchema()) {
            $data['errors']['assessment'] = 'Your assessment could not be attached because its storage is unavailable. Please try again later.';
            $_POST['password'] = '';
            $_POST['retype_password'] = '';
          } else {
            try {
              $user_id = 0;
              $user->transaction(function () use ($user, $assessment, &$user_id, $data) {
                $user->insert($_POST);
                $user_id = (int)$user->lastInsertId();
                if ($user_id < 1) {
                  throw new \RuntimeException('User creation did not return an ID.');
                }
                (new \Model\Admin_activity())->record(
                  'User',
                  $user_id,
                  trim((string)$_POST['firstname'] . ' ' . (string)$_POST['lastname']),
                  'Created',
                  $user_id
                );

                foreach ($data['assessment_submissions'] as $submission) {
                  if (is_array($submission) && !empty($submission['skill']) && !empty($submission['answers'])) {
                    $assessment->attachToUser($user_id, $submission);
                  }
                }
              });

              unset($_SESSION['evaluation_submissions'], $_SESSION['evaluation_course_slug']);
              message("Your profile was successfully created. Your assessment is pending teacher review. Please, log in.");
              redirect('login');
            } catch (\Throwable $error) {
              error_log('Signup with assessment failed: ' . $error->getMessage());
              $data['errors']['assessment'] = 'Your account and assessment could not be saved. Please try again.';
              $_POST['password'] = '';
              $_POST['retype_password'] = '';
            }
          }
        } else {
          $user->insert($_POST);
          $newUserId = (int)$user->lastInsertId();
          (new \Model\Admin_activity())->record(
            'User',
            $newUserId,
            trim((string)$_POST['firstname'] . ' ' . (string)$_POST['lastname']),
            'Created',
            $newUserId
          );
          message("Your profile was successfully created! Please, login.");
          redirect('login');
        }
      }
      # ---| ./IF(VALIDATE)
    }
    # ---| ./IF(POST)

    /**
     * Show FORM INPUTS
     */
    // show($_POST);

    $data['errors'] = array_merge($user->errors, $data['errors']);
    $data['title'] = "Signup";

    $this->view('auth/signup',$data);
  }
  # ---| ./Index()\. | ---
}
# -----| ./Signup()
