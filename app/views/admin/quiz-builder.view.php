<?php
$this->view('partials/private.header', $data);
$this->view('partials/private.nav', $data);
$escape = function ($value) {
  return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};
$formValues = $data['form_values'] ?? [];
$editQuiz = $data['edit_quiz'] ?? null;
$quizTypes = $data['quiz_types'] ?? [];
$tracks = $data['tracks'] ?? [];
$locations = $data['locations'] ?? [];
$quizDefinition = (string)($data['definition_json'] ?? '{"sections":[]}');
$quizType = (string)($formValues['quiz_type'] ?? $editQuiz->quiz_type ?? 'assessment');
$track = (string)($formValues['curriculum_track'] ?? $editQuiz->curriculum_track ?? 'ielts_academic');
$courseId = (string)($formValues['course_id'] ?? $editQuiz->course_id ?? '');
$quizId = (int)($editQuiz->id ?? 0);
$isPublished = array_key_exists('is_published', $formValues)
  ? !empty($formValues['is_published'])
  : (int)($editQuiz->is_published ?? 0) === 1;
?>

<main class="main" id="main">
  <div class="pagetitle">
    <h1><?= $escape($data['title'] ?? 'Quiz Builder') ?></h1>
    <nav>
      <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="<?= ROOT ?>/">Home</a></li>
        <li class="breadcrumb-item"><a href="<?= ROOT ?>/admin/dashboard">Dashboard</a></li>
        <li class="breadcrumb-item active">Quiz Builder</li>
      </ol>
    </nav>
  </div>

  <section class="section dashboard">
    <?php if (!empty($data['errors'])): ?>
      <div class="alert alert-danger" role="alert">
        <ul class="mb-0"><?php foreach ($data['errors'] as $error): ?><li><?= $escape($error) ?></li><?php endforeach; ?></ul>
      </div>
    <?php endif; ?>

    <?php if (empty($data['schema_ready'])): ?>
      <div class="alert alert-warning">Apply the new quiz migration before using this builder. Existing legacy exams remain unchanged.</div>
    <?php else: ?>
      <div class="card mb-4">
        <div class="card-header"><h2 class="h5 mb-0"><?= $quizId > 0 ? 'Edit Quiz' : 'Create Quiz' ?></h2></div>
        <div class="card-body">
          <form method="post" action="<?= ROOT ?>/admin/quiz-builder/save" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?= $escape($data['csrf_token'] ?? '') ?>">
            <input type="hidden" name="quiz_id" value="<?= $quizId ?>">

            <div class="row g-3">
              <div class="col-md-6">
                <label class="form-label" for="quiz-title">Title</label>
                <input class="form-control" id="quiz-title" name="title" maxlength="255" required
                  value="<?= $escape($formValues['title'] ?? $editQuiz->title ?? '') ?>">
              </div>
              <div class="col-md-3">
                <label class="form-label" for="quiz-track">Curriculum track</label>
                <select class="form-select" id="quiz-track" name="curriculum_track" required>
                  <?php foreach ($tracks as $value => $label): ?>
                    <option value="<?= $escape($value) ?>" <?= $track === (string)$value ? 'selected' : '' ?>><?= $escape($label) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="col-md-3">
                <label class="form-label" for="quiz-type">Quiz type</label>
                <select class="form-select" id="quiz-type" name="quiz_type" required>
                  <?php foreach ($quizTypes as $value => $definition): ?>
                    <option value="<?= $escape($value) ?>" <?= $quizType === (string)$value ? 'selected' : '' ?>>
                      <?= $escape($definition['label'] ?? $value) ?>
                    </option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="col-md-6">
                <label class="form-label" for="quiz-course">Course (optional for public/assessment quizzes)</label>
                <select class="form-select" id="quiz-course" name="course_id">
                  <option value="">No course</option>
                  <?php foreach (($data['courses'] ?? []) as $course): ?>
                    <option value="<?= (int)$course->id ?>" <?= $courseId === (string)$course->id ? 'selected' : '' ?>>
                      <?= $escape($course->title) ?>
                    </option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="col-md-3">
                <label class="form-label" for="quiz-chapter">Chapter / section ID (optional)</label>
                <input class="form-control" type="number" min="1" id="quiz-chapter" name="chapter_id"
                  value="<?= $escape($formValues['chapter_id'] ?? $editQuiz->chapter_id ?? '') ?>">
              </div>
              <div class="col-md-3">
                <label class="form-label" for="quiz-lesson">Lesson ID (optional)</label>
                <input class="form-control" type="number" min="1" id="quiz-lesson" name="lesson_id"
                  value="<?= $escape($formValues['lesson_id'] ?? $editQuiz->lesson_id ?? '') ?>">
              </div>
              <div class="col-md-4">
                <label class="form-label" for="quiz-location">Placement</label>
                <input class="form-control" id="quiz-location" readonly
                  value="<?= $escape($locations[$quizType] ?? '') ?>">
                <div class="form-text">The server enforces the location associated with the selected type.</div>
              </div>
              <div class="col-md-4">
                <label class="form-label" for="quiz-duration">Duration in minutes</label>
                <input class="form-control" type="number" min="0" max="1440" id="quiz-duration" name="duration_minutes"
                  value="<?= $escape($formValues['duration_minutes'] ?? $editQuiz->duration_minutes ?? '0') ?>">
              </div>
              <div class="col-md-4">
                <label class="form-label" for="quiz-passing-score">Passing score (%)</label>
                <input class="form-control" type="number" min="0" max="100" step="0.01" id="quiz-passing-score" name="passing_score"
                  value="<?= $escape($formValues['passing_score'] ?? $editQuiz->passing_score ?? '0') ?>">
              </div>
              <div class="col-12">
                <label class="form-label" for="quiz-instructions">Instructions</label>
                <textarea class="form-control" rows="3" id="quiz-instructions" name="instructions"><?= $escape($formValues['instructions'] ?? $editQuiz->instructions ?? '') ?></textarea>
              </div>
              <div class="col-12">
                <label class="form-label" for="quiz-definition">Sections, materials and questions (JSON)</label>
                <textarea class="form-control font-monospace" rows="26" id="quiz-definition" name="quiz_definition" required><?= $escape($quizDefinition) ?></textarea>
                <div class="form-text">
                  JSON structure: <code>{"sections":[{"skill_type":"reading","title":"Reading","materials":[{"material_type":"reading_passage","title":"Passage","content_text":"Paragraphs..."}],"questions":[{"question_type":"mcq","prompt_text":"Question","options":[{"option_label":"A","option_text":"Answer","is_correct":1},{"option_label":"B","option_text":"Answer","is_correct":0}]}]}]}</code>.
                  Add exactly two <code>essay_writing</code> questions to writing sections, at least five <code>speaking_card</code> questions to speaking sections (each with 3-12 <code>cue_card_bullets</code>), and a passage to each reading section.
                </div>
              </div>
              <div class="col-md-8">
                <label class="form-label" for="audio-materials">Listening audio files</label>
                <input class="form-control" type="file" id="audio-materials" name="audio_materials[]" multiple
                  accept="audio/mpeg,audio/mp3,audio/ogg,audio/wav">
                <div class="form-text">MP3, OGG, or WAV; up to 20 MB each. JSON audio materials use <code>audio_upload_index</code> values matching the file order (starting at 0).</div>
              </div>
              <div class="col-md-4 d-flex align-items-end">
                <div class="form-check mb-2">
                  <input class="form-check-input" type="checkbox" id="quiz-published" name="is_published" value="1"
                    <?= $isPublished ? 'checked' : '' ?>>
                  <label class="form-check-label" for="quiz-published">Publish quiz</label>
                </div>
              </div>
              <div class="col-12">
                <button class="btn btn-primary rounded-pill" type="submit">Save quiz</button>
                <?php if ($quizId > 0): ?><a class="btn btn-outline-secondary rounded-pill" href="<?= ROOT ?>/admin/quiz-builder">Cancel edit</a><?php endif; ?>
              </div>
            </div>
          </form>
        </div>
      </div>

      <div class="card mb-4">
        <div class="card-header"><h2 class="h5 mb-0">Quizzes</h2></div>
        <div class="card-body table-responsive">
          <table class="table table-striped align-middle">
            <thead><tr><th>Title</th><th>Type / placement</th><th>Track</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
              <?php foreach (($data['quizzes'] ?? []) as $quizRow): ?>
                <tr>
                  <td><?= $escape($quizRow->title) ?></td>
                  <td><?= $escape($quizRow->quiz_type) ?><br><small><?= $escape($quizRow->placement_location) ?></small></td>
                  <td><?= $escape($quizRow->curriculum_track) ?></td>
                  <td><?= (int)$quizRow->is_published === 1 ? 'Published' : 'Draft' ?></td>
                  <td class="text-nowrap">
                    <a class="btn btn-sm btn-outline-primary" href="<?= ROOT ?>/admin/quiz-builder/edit/<?= (int)$quizRow->id ?>">Edit</a>
                    <a class="btn btn-sm btn-outline-secondary" href="<?= ROOT ?>/quiz/<?= (int)$quizRow->id ?>" target="_blank" rel="noopener">Preview</a>
                    <form class="d-inline" method="post" action="<?= ROOT ?>/admin/quiz-builder/delete" onsubmit="return confirm('Delete this quiz and its attempts?');">
                      <input type="hidden" name="csrf_token" value="<?= $escape($data['csrf_token'] ?? '') ?>">
                      <input type="hidden" name="quiz_id" value="<?= (int)$quizRow->id ?>">
                      <button class="btn btn-sm btn-outline-danger" type="submit">Delete</button>
                    </form>
                  </td>
                </tr>
              <?php endforeach; ?>
              <?php if (empty($data['quizzes'])): ?><tr><td colspan="5" class="text-muted">No quizzes have been created.</td></tr><?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>

      <div class="card">
        <div class="card-header"><h2 class="h5 mb-0">Writing and speaking review</h2></div>
        <div class="card-body">
          <?php if (empty($data['review_queue'])): ?>
            <p class="mb-0 text-muted">No submitted responses are awaiting review.</p>
          <?php else: ?>
            <?php foreach ($data['review_queue'] as $answer): ?>
              <?php $isSpeaking = $answer->question_type === 'speaking_card'; ?>
              <?php
                $learnerName = trim((string)($answer->firstname ?? '') . ' ' . (string)($answer->lastname ?? ''));
                if ($learnerName === '') {
                  $learnerName = (string)($answer->email ?? 'Guest');
                }
              ?>
              <?php $criteria = $isSpeaking
                ? ['fluency_coherence' => 'Fluency & Coherence', 'lexical_resource' => 'Lexical Resource', 'grammatical_range' => 'Grammatical Range & Accuracy', 'pronunciation' => 'Pronunciation']
                : ['task_response' => 'Task Response', 'coherence_cohesion' => 'Coherence & Cohesion', 'lexical_resource' => 'Lexical Resource', 'grammatical_range' => 'Grammatical Range & Accuracy']; ?>
              <article class="border rounded p-3 mb-3">
                <h3 class="h6"><?= $escape($answer->quiz_title) ?> · <?= $escape($answer->question_type) ?></h3>
                <p><?= nl2br($escape($answer->prompt_text)) ?></p>
                <p class="small text-muted">Learner: <?= $escape($learnerName) ?>
                  <?php if ($answer->word_count !== null): ?> · <?= (int)$answer->word_count ?> words<?php endif; ?>
                </p>
                <?php if ($isSpeaking && !empty($answer->audio_response_url)): ?>
                  <audio class="w-100 mb-3" controls preload="none" src="<?= ROOT ?>/media/response/<?= (int)$answer->answer_id ?>">Audio response</audio>
                <?php endif; ?>
                <?php if (!$isSpeaking): ?><div class="border rounded p-3 mb-3"><?= nl2br($escape($answer->answer_text ?? '')) ?></div><?php endif; ?>
                <form method="post" action="<?= ROOT ?>/admin/quiz-builder/grade">
                  <input type="hidden" name="csrf_token" value="<?= $escape($data['csrf_token'] ?? '') ?>">
                  <input type="hidden" name="attempt_id" value="<?= (int)$answer->attempt_id ?>">
                  <input type="hidden" name="question_id" value="<?= (int)$answer->question_id ?>">
                  <div class="row g-2">
                    <?php foreach ($criteria as $key => $label): ?>
                      <div class="col-sm-6 col-lg-3">
                        <label class="form-label" for="rubric-<?= (int)$answer->answer_id ?>-<?= $escape($key) ?>"><?= $escape($label) ?></label>
                        <input class="form-control" type="number" min="0" max="9" step="0.5" required
                          id="rubric-<?= (int)$answer->answer_id ?>-<?= $escape($key) ?>"
                          name="rubric_scores[<?= $escape($key) ?>]">
                      </div>
                    <?php endforeach; ?>
                    <div class="col-12">
                      <label class="form-label" for="feedback-<?= (int)$answer->answer_id ?>">Evaluator feedback</label>
                      <textarea class="form-control" rows="2" maxlength="10000" id="feedback-<?= (int)$answer->answer_id ?>" name="evaluator_feedback"></textarea>
                    </div>
                    <div class="col-12"><button class="btn btn-primary rounded-pill" type="submit">Save evaluation</button></div>
                  </div>
                </form>
              </article>
            <?php endforeach; ?>
          <?php endif; ?>
        </div>
      </div>
    <?php endif; ?>
  </section>
</main>

<script>
(function () {
  const type = document.getElementById('quiz-type');
  const location = document.getElementById('quiz-location');
  const locations = <?= json_encode($locations, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
  if (type && location) {
    type.addEventListener('change', function () {
      location.value = locations[type.value] || '';
    });
  }
})();
</script>
