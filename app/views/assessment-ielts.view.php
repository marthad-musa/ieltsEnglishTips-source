<?php $this->view('partials/public.header', $data) ?>
<?php $this->view('partials/public.navbar', $data) ?>
<?php
$run = $data['run'] ?? null;
$runToken = (string)($data['run_token'] ?? '');
$skills = $data['skills'] ?? [];
$escape = function ($value) {
  return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};
?>

<main class="main">
  <section class="section light-background py-5">
    <div class="container">
      <nav aria-label="Breadcrumb" class="mb-3">
        <a href="<?=ROOT?>/assessment">Assessments</a> <span aria-hidden="true">/</span> IELTS
      </nav>
      <h1>IELTS Skills Assessment</h1>
      <p class="lead">Choose a skill to begin. After you submit or finish the first test, the other three start one at a time in the listed order.</p>
      <p class="text-muted">Each skill is timed separately and has a 15-minute maximum. Your progress is kept in this browser session.</p>

      <?php if (is_array($run) && ($run['status'] ?? '') === 'in_progress'): ?>
        <?php $activeSkill = $run['sequence'][$run['current_index']] ?? ''; ?>
        <div class="alert alert-info" role="status">
          Your assessment is in progress. The current skill is <strong><?=$escape(ucfirst($activeSkill))?></strong>.
          <a class="alert-link d-block mt-2" href="<?=ROOT?>/assessment/take/<?=$escape($runToken)?>">Continue assessment</a>
        </div>
        <ol class="list-group list-group-numbered">
          <?php foreach (($run['sequence'] ?? []) as $index => $skill): ?>
            <?php $status = $index < (int)($run['current_index'] ?? 0) ? 'Completed' : ($index === (int)($run['current_index'] ?? 0) ? 'In progress' : 'Next'); ?>
            <li class="list-group-item d-flex justify-content-between align-items-center">
              <?=$escape(ucfirst($skill))?>
              <span class="badge text-bg-light"><?=$escape($status)?></span>
            </li>
          <?php endforeach; ?>
        </ol>
      <?php elseif (is_array($run) && ($run['status'] ?? '') === 'complete'): ?>
        <div class="alert alert-success">
          Your four-skill assessment is complete.
          <a class="alert-link d-block mt-2" href="<?=ROOT?>/assessment/results">View results</a>
        </div>
      <?php else: ?>
        <form method="post" action="<?=ROOT?>/assessment/start" class="card shadow-sm">
          <div class="card-body p-4">
            <input type="hidden" name="csrf_token" value="<?=$escape($data['csrf_token'] ?? '')?>">
            <fieldset>
              <legend class="h2">Choose your first skill</legend>
              <div class="row g-3">
                <?php foreach ($skills as $skill): ?>
                  <div class="col-sm-6">
                    <label class="card h-100 assessment-skill-choice">
                      <span class="card-body d-flex align-items-start gap-3">
                        <input class="form-check-input mt-1" type="radio" name="first_skill" value="<?=$escape($skill)?>" required>
                        <span>
                          <strong class="d-block"><?=$escape(ucfirst($skill))?></strong>
                          <small class="text-muted">Hard-coded IELTS placement test · up to 15 minutes</small>
                        </span>
                      </span>
                    </label>
                  </div>
                <?php endforeach; ?>
              </div>
            </fieldset>
            <button type="submit" class="btn btn-primary rounded-pill mt-4">Start four-skill assessment</button>
          </div>
        </form>
      <?php endif; ?>
    </div>
  </section>
</main>

<?php $this->view('partials/public.footer', $data) ?>
