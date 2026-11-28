<?php
$this->view('partials/private.header', $data);
$this->view('partials/private.nav', $data);

$roleId = (int)($uid->role_id ?? 0);
$row = $data['row'] ?? null;
$quizSettings = $data['quiz_settings'] ?? [];
$posted = $_SERVER['REQUEST_METHOD'] === 'POST' ? $_POST : [];
$quizType = \Model\Quiz_type::normalize(
  $posted['quiz_type'] ?? $quizSettings['quiz_type'] ?? 'exam'
) ?? 'exam';
$courseId = (int)($posted['course_id'] ?? $row->course_id ?? 0);
$locationRef = (string)($posted['location_ref'] ?? $quizSettings['location_ref'] ?? ($row->course_id ?? ''));
$assessmentSkill = \Model\Quiz_type::normalizeAssessmentSkill(
  $posted['assessment_skill'] ?? $quizSettings['assessment_skill'] ?? null
) ?? '';
$quizTypes = $data['quiz_types'] ?? \Model\Quiz_type::definitions();
$assessmentSkills = $data['assessment_skills'] ?? \Model\Quiz_type::assessmentSkills();
$placementOptions = $data['placement_options'] ?? [];
$courses = $data['courses'] ?? [];
$isFormAction = in_array($data['action'] ?? '', ['add', 'edit', 'view'], true);
$formTitle = (string)($posted['exam_title'] ?? $row->exam_title ?? '');
$formDate = (string)($posted['exam_datetime'] ?? $row->exam_datetime ?? '');
if ($formDate !== '') {
  $formDate = str_replace(' ', 'T', substr($formDate, 0, 16));
}
$formDuration = (string)($posted['exam_duration'] ?? $row->exam_duration ?? '60');
$formQuestionCount = (string)($posted['total_question'] ?? $row->total_question ?? '1');
$formRightMark = (string)($posted['right_answer_mark'] ?? $row->right_answer_mark ?? '1');
$formWrongMark = (string)($posted['wrong_answer_mark'] ?? $row->wrong_answer_mark ?? '0');
$formDescription = (string)($posted['exam_description'] ?? $row->exam_description ?? '');
$errors = $data['errors'] ?? [];
?>

<main class="main" id="main">
  <div class="pagetitle">
    <h1><?= htmlspecialchars((string)($data['title'] ?? 'Exams'), ENT_QUOTES, 'UTF-8') ?></h1>
    <nav>
      <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="<?= ROOT ?>/">Home</a></li>
        <li class="breadcrumb-item"><a href="<?= ROOT ?>/admin/dashboard">Dashboard</a></li>
        <li class="breadcrumb-item active"><?= htmlspecialchars((string)($data['title'] ?? 'Exams'), ENT_QUOTES, 'UTF-8') ?></li>
      </ol>
    </nav>
  </div>

  <section class="section dashboard">
    <div class="row">
      <div class="col-12">
        <?php if ($roleId === 3 && !empty($data['pending_exams'])): ?>
          <div class="card mb-4">
            <div class="card-header bg-danger text-white">
              <h5 class="mb-0"><i class="bi bi-exclamation-triangle"></i> Pending Exam Approvals</h5>
            </div>
            <div class="card-body">
              <div class="table-responsive">
                <table class="table table-hover">
                  <thead class="table-light">
                    <tr><th>Title</th><th>Type</th><th>Created By</th><th>Created</th><th>Actions</th></tr>
                  </thead>
                  <tbody>
                    <?php foreach ($data['pending_exams'] as $pendingExam): ?>
                      <?php $pendingDefinition = \Model\Quiz_type::definition($pendingExam->quiz_type ?? 'exam'); ?>
                      <tr>
                        <td><?= htmlspecialchars((string)($pendingExam->exam_title ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars((string)($pendingDefinition['label'] ?? 'Exam'), ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars((string)($pendingExam->created_by ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars((string)($pendingExam->exam_created_on ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="text-nowrap">
                          <a href="<?= ROOT ?>/admin/question/<?= (int)$pendingExam->id ?>" class="btn btn-sm btn-outline-info">
                            <i class="bi bi-question-circle"></i> Questions
                          </a>
                          <button type="button" class="btn btn-sm btn-outline-success publish-exam" data-exam-id="<?= (int)$pendingExam->id ?>">
                            <i class="bi bi-check-circle"></i> Publish
                          </button>
                        </td>
                      </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div>
            </div>
          </div>
        <?php endif; ?>

        <?php if ($isFormAction): ?>
          <?php if (in_array($data['action'], ['edit', 'view'], true) && empty($row)): ?>
            <div class="alert alert-danger">Exam not found.</div>
            <a href="<?= ROOT ?>/admin/exams" class="btn btn-secondary"><i class="bi bi-arrow-left"></i> Back</a>
          <?php else: ?>
            <div class="card">
              <div class="card-header">
                <h5 class="mb-0">
                  <i class="bi bi-<?= $data['action'] === 'add' ? 'plus-circle' : 'pencil-square' ?>"></i>
                  <?= $data['action'] === 'add' ? 'Create New Exam' : htmlspecialchars(ucfirst((string)$data['action']) . ' Exam', ENT_QUOTES, 'UTF-8') ?>
                </h5>
              </div>
              <div class="card-body">
                <?php if (!empty($errors)): ?>
                  <div class="alert alert-danger">
                    <ul class="mb-0">
                      <?php foreach ($errors as $error): ?>
                        <li><?= htmlspecialchars((string)$error, ENT_QUOTES, 'UTF-8') ?></li>
                      <?php endforeach; ?>
                    </ul>
                  </div>
                <?php endif; ?>

                <?php if (empty($data['quiz_schema_ready'])): ?>
                  <div class="alert alert-warning">
                    Quiz type settings are unavailable. Apply the quiz-settings migration before creating or editing quizzes.
                  </div>
                <?php endif; ?>

                <form method="POST" action="" class="needs-validation" novalidate>
                  <div class="row mb-3">
                    <div class="col-md-6">
                      <label for="exam_title" class="form-label">Title <span class="text-danger">*</span></label>
                      <input type="text" id="exam_title" name="exam_title" class="form-control" value="<?= htmlspecialchars($formTitle, ENT_QUOTES, 'UTF-8') ?>" required>
                    </div>
                    <div class="col-md-6">
                      <label for="course_id" class="form-label">Course <span class="text-danger">*</span></label>
                      <select id="course_id" name="course_id" class="form-select" required>
                        <option value="">-- Select Course --</option>
                        <?php foreach ($courses as $course): ?>
                          <?php $thisCourseId = (int)($course->id ?? 0); ?>
                          <option value="<?= $thisCourseId ?>" <?= $courseId === $thisCourseId ? 'selected' : '' ?>>
                            <?= htmlspecialchars((string)($course->title ?? ''), ENT_QUOTES, 'UTF-8') ?>
                          </option>
                        <?php endforeach; ?>
                      </select>
                    </div>
                  </div>

                  <div class="row mb-3">
                    <div class="col-md-6">
                      <label for="quiz_type" class="form-label">Quiz Type <span class="text-danger">*</span></label>
                      <select id="quiz_type" name="quiz_type" class="form-select" required>
                        <?php foreach ($quizTypes as $type => $definition): ?>
                          <option value="<?= htmlspecialchars((string)$type, ENT_QUOTES, 'UTF-8') ?>" <?= $quizType === $type ? 'selected' : '' ?>>
                            <?= htmlspecialchars((string)($definition['label'] ?? $type), ENT_QUOTES, 'UTF-8') ?>
                          </option>
                        <?php endforeach; ?>
                      </select>
                    </div>
                    <div class="col-md-6">
                      <label for="location_ref" class="form-label">Quiz Location <span class="text-danger">*</span></label>
                      <select id="location_ref" name="location_ref" class="form-select" required>
                        <option value="" data-kind="assessment">Not applicable (pre-enrollment)</option>
                        <option value="" data-kind="placeholder">-- Select a location --</option>
                        <option value="home" data-kind="quiz">Home page</option>
                        <option value="courses" data-kind="quiz">Courses page</option>
                        <option value="both" data-kind="quiz">Home and Courses pages</option>
                        <?php
                          $seenSections = [];
                          $seenLessons = [];
                          foreach ($placementOptions as $placement):
                            $placementCourseId = (int)($placement->course_id ?? 0);
                            $sectionId = (string)($placement->section_id ?? '');
                            $lessonId = (string)($placement->lesson_id ?? '');
                            if ($sectionId !== '' && !isset($seenSections[$sectionId])):
                              $seenSections[$sectionId] = true;
                        ?>
                          <option value="<?= htmlspecialchars($sectionId, ENT_QUOTES, 'UTF-8') ?>" data-kind="test" data-course-id="<?= $placementCourseId ?>">
                            <?= htmlspecialchars((string)($placement->section_title ?? 'Chapter / section'), ENT_QUOTES, 'UTF-8') ?>
                          </option>
                        <?php
                            endif;
                            if ($lessonId !== '' && !isset($seenLessons[$lessonId])):
                              $seenLessons[$lessonId] = true;
                        ?>
                          <option value="<?= htmlspecialchars($lessonId, ENT_QUOTES, 'UTF-8') ?>" data-kind="homework" data-course-id="<?= $placementCourseId ?>">
                            <?= htmlspecialchars((string)($placement->lesson_title ?? 'Lesson'), ENT_QUOTES, 'UTF-8') ?>
                          </option>
                        <?php
                            endif;
                          endforeach;
                          foreach ($courses as $course):
                            $optionCourseId = (int)($course->id ?? 0);
                        ?>
                          <option value="<?= $optionCourseId ?>" data-kind="exam" data-course-id="<?= $optionCourseId ?>">
                            <?= htmlspecialchars((string)($course->title ?? 'Course'), ENT_QUOTES, 'UTF-8') ?> — course completion
                          </option>
                        <?php endforeach; ?>
                      </select>
                      <small id="location-help" class="form-text text-muted"></small>
                    </div>
                  </div>

                  <div id="assessment-skill-row" class="row mb-3">
                    <div class="col-md-6">
                      <label for="assessment_skill" class="form-label">Assessment Skill <span class="text-danger">*</span></label>
                      <select id="assessment_skill" name="assessment_skill" class="form-select">
                        <option value="">-- Select Skill --</option>
                        <?php foreach ($assessmentSkills as $skill): ?>
                          <option value="<?= htmlspecialchars((string)$skill, ENT_QUOTES, 'UTF-8') ?>" <?= $assessmentSkill === $skill ? 'selected' : '' ?>>
                            <?= htmlspecialchars(ucfirst((string)$skill), ENT_QUOTES, 'UTF-8') ?>
                          </option>
                        <?php endforeach; ?>
                      </select>
                      <small class="form-text text-muted">Each assessment skill is available at any time and is limited to 15 minutes.</small>
                    </div>
                  </div>

                  <div class="row mb-3">
                    <div class="col-md-6" id="exam-date-row">
                      <label for="exam_datetime" class="form-label">Date &amp; Time <span class="text-danger date-required">*</span></label>
                      <input type="datetime-local" id="exam_datetime" name="exam_datetime" class="form-control" value="<?= htmlspecialchars($formDate, ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                    <div class="col-md-6">
                      <label for="exam_duration" class="form-label">Duration (minutes) <span class="text-danger">*</span></label>
                      <input type="number" id="exam_duration" name="exam_duration" class="form-control" min="1" value="<?= htmlspecialchars($formDuration, ENT_QUOTES, 'UTF-8') ?>" required>
                    </div>
                  </div>

                  <div class="row mb-3">
                    <div class="col-md-4">
                      <label for="total_question" class="form-label">Total Questions <span class="text-danger">*</span></label>
                      <input type="number" id="total_question" name="total_question" class="form-control" min="1" value="<?= htmlspecialchars($formQuestionCount, ENT_QUOTES, 'UTF-8') ?>" required>
                    </div>
                    <div class="col-md-4">
                      <label for="right_answer_mark" class="form-label">Right Answer Mark <span class="text-danger">*</span></label>
                      <input type="number" id="right_answer_mark" name="right_answer_mark" step="0.01" class="form-control" value="<?= htmlspecialchars($formRightMark, ENT_QUOTES, 'UTF-8') ?>" required>
                    </div>
                    <div class="col-md-4">
                      <label for="wrong_answer_mark" class="form-label">Wrong Answer Mark <span class="text-danger">*</span></label>
                      <input type="number" id="wrong_answer_mark" name="wrong_answer_mark" step="0.01" class="form-control" value="<?= htmlspecialchars($formWrongMark, ENT_QUOTES, 'UTF-8') ?>" required>
                    </div>
                  </div>

                  <div class="mb-3">
                    <label for="exam_description" class="form-label">Description</label>
                    <textarea id="exam_description" name="exam_description" class="form-control" rows="4"><?= htmlspecialchars($formDescription, ENT_QUOTES, 'UTF-8') ?></textarea>
                  </div>

                  <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary" <?= empty($data['quiz_schema_ready']) ? 'disabled' : '' ?>>
                      <i class="bi bi-check-circle"></i> <?= $data['action'] === 'add' ? 'Create Quiz' : 'Save Changes' ?>
                    </button>
                    <a href="<?= ROOT ?>/admin/exams" class="btn btn-secondary"><i class="bi bi-arrow-left"></i> Back</a>
                  </div>
                </form>
              </div>
            </div>
          <?php endif; ?>

        <?php elseif (($data['action'] ?? '') === 'delete'): ?>
          <div class="card">
            <div class="card-header bg-danger text-white"><h5 class="mb-0"><i class="bi bi-trash"></i> Delete Exam</h5></div>
            <div class="card-body">
              <?php if (!empty($row)): ?>
                <p class="text-danger fs-5">Are you sure you want to delete this exam?</p>
                <p><strong>Title:</strong> <?= htmlspecialchars((string)($row->exam_title ?? ''), ENT_QUOTES, 'UTF-8') ?></p>
                <form method="POST" action="">
                  <button type="submit" class="btn btn-danger"><i class="bi bi-trash"></i> Delete</button>
                  <a href="<?= ROOT ?>/admin/exams" class="btn btn-secondary">Cancel</a>
                </form>
              <?php else: ?>
                <div class="alert alert-danger">Exam not found.</div>
                <a href="<?= ROOT ?>/admin/exams" class="btn btn-secondary">Back</a>
              <?php endif; ?>
            </div>
          </div>

        <?php else: ?>
          <?php if (!empty($data['teacher_exams'])): ?>
            <div class="card mb-4">
              <div class="card-header bg-info text-white"><h5 class="mb-0"><i class="bi bi-pencil-square"></i> My Exams</h5></div>
              <div class="card-body">
                <div class="table-responsive">
                  <table class="table table-hover align-middle">
                    <thead class="table-light">
                      <tr><th>Title</th><th>Type / Location</th><th>Status</th><th>Date &amp; Time</th><th>Duration</th><th>Actions</th></tr>
                    </thead>
                    <tbody>
                      <?php foreach ($data['teacher_exams'] as $teacherExam): ?>
                        <?php $teacherDefinition = \Model\Quiz_type::definition($teacherExam->quiz_type ?? 'exam'); ?>
                        <tr>
                          <td><?= htmlspecialchars((string)($teacherExam->exam_title ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                          <td>
                            <?= htmlspecialchars((string)($teacherDefinition['label'] ?? 'Exam'), ENT_QUOTES, 'UTF-8') ?>
                            <?php if (!empty($teacherExam->assessment_skill)): ?>
                              <span class="badge bg-info"><?= htmlspecialchars(ucfirst((string)$teacherExam->assessment_skill), ENT_QUOTES, 'UTF-8') ?></span>
                            <?php endif; ?>
                            <small class="d-block text-muted"><?= htmlspecialchars((string)($teacherDefinition['location_label'] ?? 'At the end of a course'), ENT_QUOTES, 'UTF-8') ?></small>
                          </td>
                          <td>
                            <?php if ((int)($teacherExam->approved ?? 0) === 1 && (int)($teacherExam->published ?? 0) === 1): ?>
                              <span class="badge bg-success">Published</span>
                            <?php elseif ((int)($teacherExam->approved ?? 0) === 0): ?>
                              <span class="badge bg-warning text-dark">Pending Approval</span>
                            <?php else: ?>
                              <span class="badge bg-secondary">Draft</span>
                            <?php endif; ?>
                          </td>
                          <td><?= htmlspecialchars((string)($teacherExam->exam_datetime ?? 'Available anytime'), ENT_QUOTES, 'UTF-8') ?></td>
                          <td><?= htmlspecialchars((string)($teacherExam->exam_duration ?? ''), ENT_QUOTES, 'UTF-8') ?> min</td>
                          <td class="text-nowrap">
                            <a href="<?= ROOT ?>/admin/exams/view/<?= (int)$teacherExam->id ?>" class="btn btn-sm btn-outline-primary" aria-label="View exam"><i class="bi bi-eye"></i></a>
                            <a href="<?= ROOT ?>/admin/exams/edit/<?= (int)$teacherExam->id ?>" class="btn btn-sm btn-outline-secondary" aria-label="Edit exam"><i class="bi bi-pencil"></i></a>
                            <a href="<?= ROOT ?>/admin/exams/delete/<?= (int)$teacherExam->id ?>" class="btn btn-sm btn-outline-danger" aria-label="Delete exam"><i class="bi bi-trash"></i></a>
                            <a href="<?= ROOT ?>/admin/question/<?= (int)$teacherExam->id ?>" class="btn btn-sm btn-outline-info"><i class="bi bi-question-circle"></i> Questions</a>
                          </td>
                        </tr>
                      <?php endforeach; ?>
                    </tbody>
                  </table>
                </div>
              </div>
            </div>

            <div class="card mb-4">
              <div class="card-header bg-primary text-white"><h5 class="mb-0"><i class="bi bi-people"></i> Student Enrollment Requests</h5></div>
              <div class="card-body">
                <label for="select-exam" class="form-label">Select an exam to review requests</label>
                <select id="select-exam" class="form-select">
                  <option value="">-- Choose an exam --</option>
                  <?php foreach ($data['teacher_exams'] as $teacherExam): ?>
                    <option value="<?= (int)$teacherExam->id ?>"><?= htmlspecialchars((string)($teacherExam->exam_title ?? ''), ENT_QUOTES, 'UTF-8') ?></option>
                  <?php endforeach; ?>
                </select>
                <div id="requests-panel" class="table-responsive mt-3" style="display:none">
                  <table class="table table-striped">
                    <thead class="table-light"><tr><th>Student</th><th>Email</th><th>Status</th><th>Action</th></tr></thead>
                    <tbody id="requests-tbody"><tr><td colspan="4" class="text-center text-muted">Select an exam to load requests.</td></tr></tbody>
                  </table>
                </div>
              </div>
            </div>
          <?php endif; ?>

          <?php if ($roleId === 1): ?>
            <div class="card mb-4">
              <div class="card-header bg-success text-white"><h5 class="mb-0"><i class="bi bi-journal-check"></i> Published Exams</h5></div>
              <div class="card-body">
                <?php if (!empty($data['published_exams'])): ?>
                  <div class="table-responsive">
                    <table class="table table-hover align-middle">
                      <thead class="table-light"><tr><th>Exam</th><th>Date &amp; Time</th><th>Duration</th><th>Enrollment</th></tr></thead>
                      <tbody>
                        <?php foreach ($data['published_exams'] as $publishedExam): ?>
                          <?php
                            $publishedExamId = (int)($publishedExam->id ?? 0);
                            $requestStatus = $data['student_exam_requests'][$publishedExamId] ?? '';
                            $isEnrolled = !empty($data['student_enrolled_exam_ids'][$publishedExamId]);
                          ?>
                          <tr>
                            <td><?= htmlspecialchars((string)($publishedExam->exam_title ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars((string)($publishedExam->exam_datetime ?? 'Not scheduled'), ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars((string)($publishedExam->exam_duration ?? ''), ENT_QUOTES, 'UTF-8') ?> min</td>
                            <td>
                              <?php if ($isEnrolled): ?>
                                <span class="badge bg-success me-2">Enrolled</span>
                                <a class="btn btn-sm btn-outline-primary" href="<?= ROOT ?>/exam/take/<?= $publishedExamId ?>">Take exam</a>
                              <?php elseif ($requestStatus === 'Pending'): ?>
                                <span class="badge bg-warning text-dark">Request pending</span>
                              <?php elseif ($requestStatus === 'Approved'): ?>
                                <span class="badge bg-info text-dark">Request approved</span>
                              <?php else: ?>
                                <?php if ($requestStatus === 'Rejected'): ?><span class="badge bg-secondary me-2">Previously declined</span><?php endif; ?>
                                <button type="button" class="btn btn-sm btn-primary request-enrollment" data-exam-id="<?= $publishedExamId ?>">Request enrollment</button>
                              <?php endif; ?>
                            </td>
                          </tr>
                        <?php endforeach; ?>
                      </tbody>
                    </table>
                  </div>
                <?php else: ?>
                  <div class="alert alert-info mb-0">There are no published exams available right now.</div>
                <?php endif; ?>
              </div>
            </div>
          <?php else: ?>
            <div class="card">
              <div class="card-header">
                <h5 class="mb-0">
                  <i class="bi bi-card-checklist"></i> Exams Management
                  <?php if (in_array($roleId, [2, 3], true)): ?>
                    <a href="<?= ROOT ?>/admin/exams/add" class="btn btn-outline-primary btn-sm float-end"><i class="bi bi-plus-circle"></i> New Exam</a>
                  <?php endif; ?>
                </h5>
              </div>
              <div class="card-body">
                <?php if ($roleId === 3): ?>
                  <div class="alert alert-info mb-0">Pending exams awaiting approval are listed above.</div>
                <?php elseif (empty($data['teacher_exams'])): ?>
                  <div class="alert alert-info mb-0">No exams to show.</div>
                <?php endif; ?>
              </div>
            </div>
          <?php endif; ?>
        <?php endif; ?>
      </div>
    </div>
  </section>
</main>

<script>
document.addEventListener('DOMContentLoaded', function () {
  const typeSelect = document.getElementById('quiz_type');
  const courseSelect = document.getElementById('course_id');
  const locationSelect = document.getElementById('location_ref');
  const skillRow = document.getElementById('assessment-skill-row');
  const skillSelect = document.getElementById('assessment_skill');
  const dateRow = document.getElementById('exam-date-row');
  const dateInput = document.getElementById('exam_datetime');
  const durationInput = document.getElementById('exam_duration');
  const locationHelp = document.getElementById('location-help');

  function updateQuizFields() {
    if (!typeSelect) return;
    const type = typeSelect.value;
    const courseId = courseSelect ? courseSelect.value : '';
    const assessment = type === 'assessment';
    const help = {
      assessment: 'This assessment is shown before enrollment and has no scheduled date.',
      homework: 'Homework is optional and appears at the end of the selected lesson.',
      test: 'The test appears at the end of the selected chapter or section.',
      quiz: 'Choose which public page displays this pop-quiz.',
      exam: 'The exam is unlocked at the end of the selected course.'
    };

    if (skillRow) skillRow.hidden = !assessment;
    if (skillSelect) skillSelect.required = assessment;
    if (dateRow) dateRow.hidden = assessment;
    if (dateInput) {
      dateInput.required = !assessment;
      dateInput.disabled = assessment;
    }
    if (durationInput) {
      durationInput.min = assessment ? '1' : '1';
      if (assessment) {
        durationInput.max = '15';
        durationInput.setAttribute('max', '15');
      } else {
        durationInput.removeAttribute('max');
      }
    }
    if (locationHelp) locationHelp.textContent = help[type] || '';

    if (locationSelect) {
      const currentValue = locationSelect.value;
      let firstAvailable = null;
      Array.from(locationSelect.options).forEach(function (option) {
        const kind = option.dataset.kind || '';
        const matchesType = kind === type || kind === 'placeholder';
        const matchesCourse = !['homework', 'test', 'exam'].includes(type)
          || !courseId
          || option.dataset.courseId === courseId;
        const visible = matchesType && matchesCourse;
        option.hidden = !visible;
        option.disabled = !visible;
        if (visible && kind !== 'placeholder' && firstAvailable === null) {
          firstAvailable = option;
        }
      });

      const currentOption = Array.from(locationSelect.options).find(function (option) {
        return option.value === currentValue && !option.disabled && option.dataset.kind !== 'placeholder';
      });
      if (assessment) {
        locationSelect.value = '';
        locationSelect.required = false;
        locationSelect.disabled = true;
      } else {
        locationSelect.disabled = false;
        locationSelect.required = true;
        if (type === 'exam' && courseId) {
          locationSelect.value = courseId;
        } else if (currentOption) {
          locationSelect.value = currentOption.value;
        } else if (firstAvailable) {
          locationSelect.value = firstAvailable.value;
        } else {
          locationSelect.value = '';
        }
      }
    }
  }

  if (typeSelect) typeSelect.addEventListener('change', updateQuizFields);
  if (courseSelect) courseSelect.addEventListener('change', updateQuizFields);
  updateQuizFields();

  function postForm(data) {
    return fetch('<?= ROOT ?>/admin/exams', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8',
        'X-Requested-With': 'XMLHttpRequest'
      },
      body: new URLSearchParams(data)
    }).then(function (response) {
      if (!response.ok) throw new Error('Request failed with status ' + response.status);
      return response.json();
    });
  }

  document.querySelectorAll('.request-enrollment').forEach(function (button) {
    button.addEventListener('click', function () {
      const examId = this.dataset.examId;
      this.disabled = true;
      postForm({exam_id: examId, ajax: 'request_exam_enrollment'})
        .then(function (result) {
          alert(result.message || 'Enrollment request submitted.');
          if (result.success) location.reload();
          else button.disabled = false;
        })
        .catch(function (error) {
          console.error('Enrollment request failed:', error);
          alert('The enrollment request could not be submitted. Please try again.');
          button.disabled = false;
        });
    });
  });

  const examPicker = document.getElementById('select-exam');
  if (examPicker) {
    examPicker.addEventListener('change', function () {
      const panel = document.getElementById('requests-panel');
      if (!this.value) {
        if (panel) panel.style.display = 'none';
        return;
      }
      postForm({exam_id: this.value, ajax: 'load_exam_requests'})
        .then(function (result) {
          if (!result.success) throw new Error(result.message || 'Could not load requests.');
          const tbody = document.getElementById('requests-tbody');
          if (tbody) tbody.innerHTML = result.html;
          if (panel) panel.style.display = 'block';
          bindRequestForms(examPicker.value);
        })
        .catch(function (error) {
          console.error('Loading enrollment requests failed:', error);
          alert('Enrollment requests could not be loaded.');
        });
    });
  }

  function bindRequestForms(examId) {
    document.querySelectorAll('.request-form select').forEach(function (select) {
      select.addEventListener('change', function () {
        const form = this.closest('.request-form');
        if (!form || !this.value) return;
        postForm({
          exam_id: examId,
          user_id: form.dataset.userId,
          status: this.value,
          ajax: 'update_request_status'
        }).then(function (result) {
          if (!result.success) throw new Error(result.message || 'Could not update request.');
          examPicker.dispatchEvent(new Event('change'));
        }).catch(function (error) {
          console.error('Updating enrollment request failed:', error);
          alert('The enrollment request could not be updated.');
        });
      });
    });
  }

  document.querySelectorAll('.publish-exam').forEach(function (button) {
    button.addEventListener('click', function () {
      if (!confirm('Publish this exam? Students will be able to access it.')) return;
      button.disabled = true;
      postForm({exam_id: button.dataset.examId, ajax: 'publish_exam'})
        .then(function (result) {
          if (!result.success) throw new Error(result.message || 'Could not publish exam.');
          alert(result.message || 'Exam published.');
          location.reload();
        })
        .catch(function (error) {
          console.error('Publishing exam failed:', error);
          alert(error.message || 'The exam could not be published.');
          button.disabled = false;
        });
    });
  });
});
</script>

<?php $this->view('partials/private.footer', $data); ?>
