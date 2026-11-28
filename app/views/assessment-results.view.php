<?php $this->view('partials/public.header', $data) ?>
<?php $this->view('partials/public.navbar', $data) ?>
<?php
$escape = function ($value) {
  return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};
$firstSkill = (string)($data['first_skill'] ?? 'listening');
$csrfToken = (string)($data['csrf_token'] ?? '');
$results = $data['results'] ?? [];
?>

<main class="main">
  <section class="section light-background py-5">
    <div class="container">
      <span class="badge text-bg-success mb-2">Assessment complete</span>
      <h1>Your IELTS assessment results</h1>
      <?php if (!empty($data['account_saved'])): ?>
        <p class="lead">Your answers and available scores are saved to your account.</p>
      <?php elseif (!empty($data['is_logged_in'])): ?>
        <p class="lead">Your answers and available scores are ready to be saved to your account.</p>
      <?php else: ?>
        <p class="lead">Your answers and available scores are saved in this browser session. Sign up to attach them to your account.</p>
      <?php endif; ?>
      <div class="card shadow-sm">
        <div class="list-group list-group-flush">
          <?php foreach (\Service\HardcodedIeltsAssessmentService::SKILLS as $skill): ?>
            <?php $result = $results[$skill] ?? []; $score = $result['score'] ?? null; ?>
            <div class="list-group-item d-flex flex-wrap align-items-center justify-content-between gap-2">
              <strong><?=$escape(ucfirst($skill))?></strong>
              <span>
                <?php if (is_array($score)): ?>
                  <?=$escape($score['score'])?> / <?=$escape($score['total'])?> correct (<?=$escape($score['percentage'])?>%)
                <?php else: ?>
                  Awaiting teacher review
                <?php endif; ?>
                <?php if (!empty($result['timed_out'])): ?>
                  <span class="badge text-bg-warning ms-2">Time expired</span>
                <?php endif; ?>
              </span>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
      <p class="small text-muted mt-3">These are internal placement results, not an official IELTS score or band estimate.</p>
      <?php if (!empty($data['save_error'])): ?>
        <div class="alert alert-danger" role="alert"><?=$escape($data['save_error'])?></div>
      <?php elseif (!empty($data['account_saved'])): ?>
        <div class="alert alert-success" role="status">Your assessment results have been saved to your account.</div>
      <?php endif; ?>
      <div class="d-flex flex-wrap gap-2 mt-4">
        <?php if (empty($data['is_logged_in'])): ?>
          <a class="btn btn-primary rounded-pill" href="<?=ROOT?>/signup">Sign up to save your results</a>
        <?php endif; ?>
        <form method="post" action="<?=ROOT?>/assessment/start" class="d-inline">
          <input type="hidden" name="csrf_token" value="<?=$escape($csrfToken)?>">
          <input type="hidden" name="first_skill" value="<?=$escape($firstSkill)?>">
          <button class="btn btn-outline-primary rounded-pill" type="submit">Retake the same assessment</button>
        </form>
        <a class="btn btn-outline-secondary rounded-pill" href="<?=ROOT?>/assessment">Back to assessments</a>
      </div>
    </div>
  </section>
</main>

<?php $this->view('partials/public.footer', $data) ?>
