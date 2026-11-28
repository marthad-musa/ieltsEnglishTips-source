<?php $this->view('partials/public.header', $data) ?>
<?php $this->view('partials/public.navbar', $data) ?>

<main class="main">
  <section class="section light-background">
    <div class="container py-5">
      <h1 class="text-primary">Four-Skill Placement Assessment</h1>
      <p class="lead">Choose any skill to start. Each test is timed for up to 15 minutes. After your first choice, the remaining three skills are assigned in a random order.</p>
      <p class="text-muted">All published skill tests are available 24/7. Complete the assessment in one session; leaving it open does not pause a test timer.</p>
      <?php if (!empty($course_slug)): ?>
        <p>Course of interest: <strong><?=esc(str_replace('-', ' ', $course_slug))?></strong></p>
      <?php endif; ?>

      <?php if (!empty($active_run)): ?>
        <div class="alert alert-info" role="status">
          Your assessment is in progress. Your current test is <?=esc(ucfirst($active_run['skill']))?>.
          <a class="alert-link d-block mt-2" href="<?=ROOT?>/evaluation/take/<?=esc($active_run['token'])?>">Continue assessment</a>
        </div>
        <ol class="list-group list-group-numbered mb-4">
          <?php foreach (($active_run['steps'] ?? []) as $step): ?>
            <li class="list-group-item d-flex justify-content-between align-items-center">
              <?=esc(ucfirst($step->skill))?>
              <span class="badge text-bg-secondary"><?=esc(ucfirst(str_replace('_', ' ', $step->status)))?></span>
            </li>
          <?php endforeach; ?>
        </ol>
      <?php elseif (!empty($all_skills_complete)): ?>
        <div class="alert alert-success" role="status">
          All four skill tests are complete. Create an account to submit your answers for teacher review.
          <a class="alert-link d-block mt-2" href="<?=ROOT?>/signup">Create an account with the saved answers</a>
        </div>
      <?php elseif (empty($storage_ready)): ?>
        <div class="alert alert-warning">Assessment is temporarily unavailable. The administrator must apply the assessment migrations.</div>
      <?php elseif (count($available_tests ?? []) !== 4): ?>
        <div class="alert alert-info">All four skill tests will be available here after an administrator or teacher creates and publishes one test for Listening, Reading, Writing, and Speaking.</div>
      <?php else: ?>
        <form method="post" action="<?=ROOT?>/evaluation/start" class="card shadow-sm">
          <div class="card-body">
            <input type="hidden" name="evaluation_csrf" value="<?=esc($csrf_token)?>">
            <h2 class="h5">Choose your first skill</h2>
            <div class="row g-3">
              <?php foreach (($assessment_skills ?? []) as $skill): ?>
                <?php $test = $available_tests[$skill] ?? null; ?>
                <?php if ($test): ?>
                  <div class="col-md-6">
                    <label class="card h-100">
                      <div class="card-body">
                        <span class="d-flex align-items-center gap-2">
                          <input type="radio" name="first_skill" value="<?=esc($skill)?>" required>
                          <span>
                            <strong><?=esc(ucfirst($skill))?></strong>
                            <span class="d-block text-muted small"><?=esc($test->exam_title)?> · up to <?=esc($test->exam_duration)?> minutes</span>
                          </span>
                        </span>
                      </div>
                    </label>
                  </div>
                <?php endif; ?>
              <?php endforeach; ?>
            </div>
            <button type="submit" class="btn btn-primary mt-4">Start four-skill assessment</button>
          </div>
        </form>
      <?php endif; ?>
    </div>
  </section>
</main>

<?php $this->view('partials/public.footer', $data) ?>
