<?php $this->view('partials/public.header', $data) ?>
<?php $this->view('partials/public.navbar', $data) ?>

<main class="main">
  <section class="section py-5">
    <div class="container">
      <div class="d-flex flex-column flex-md-row justify-content-between gap-3 mb-4">
        <div>
          <span class="badge text-bg-primary">Placement assessment · <?=esc(ucfirst($assessment_skill))?></span>
          <h1 class="h2 mt-2"><?=esc($exam->exam_title ?? ucfirst($assessment_skill) . ' assessment')?></h1>
          <?php if (!empty($exam->exam_description)): ?>
            <p class="text-muted"><?=nl2br(esc($exam->exam_description))?></p>
          <?php endif; ?>
        </div>
        <div class="text-md-end">
          <span class="small text-muted">Time remaining</span>
          <div class="fs-3 fw-bold" id="assessment-countdown" role="timer" aria-live="polite">--:--</div>
          <span class="small text-muted">Maximum 15 minutes</span>
        </div>
      </div>

      <ol class="list-group list-group-numbered mb-4">
        <?php foreach (($assessment_progress ?? []) as $step): ?>
          <li class="list-group-item d-flex justify-content-between align-items-center">
            <?=esc(ucfirst($step->skill))?>
            <span class="badge text-bg-secondary"><?=esc(ucfirst(str_replace('_', ' ', $step->status)))?></span>
          </li>
        <?php endforeach; ?>
      </ol>

      <form method="post" action="<?=ROOT?>/evaluation/submitSkill" id="assessment-form">
        <input type="hidden" name="evaluation_csrf" value="<?=esc($csrf_token)?>">
        <input type="hidden" name="run_token" value="<?=esc($assessment_run_token)?>">
        <input type="hidden" name="assessment_skill" value="<?=esc($assessment_skill)?>">
        <input type="hidden" name="assessment_step_id" value="<?=esc($assessment_step_id)?>">
        <?php foreach ($questions as $index => $question): ?>
          <?php
            $payload = $question_model->decode_question_data($question);
            $question_type = $question_model->normalize_question_type($payload['question_type'] ?? ($question->question_type ?? 'multiple_choice'));
            $question_id = (int)($question->id ?? 0);
            $options = [];
            if (is_array($payload['options'] ?? null)) {
              $options = $payload['options'];
            } else {
              $option_rows = (new \Database())->query(
                'SELECT * FROM question_option WHERE question_id = :question_id ORDER BY option_number ASC',
                ['question_id' => $question_id],
                'array'
              );
              if (is_array($option_rows)) {
                foreach ($option_rows as $option_row) {
                  $options[(int)($option_row['option_number'] ?? 0)] = $option_row['option_title'] ?? '';
                }
              }
            }
          ?>
          <div class="card shadow-sm border-0 mb-4">
            <div class="card-body p-4">
              <h2 class="h5">Question <?=((int)$index + 1)?></h2>
              <?=$question_model->render_question_html($question, false)?>

              <?php if (in_array($question_type, ['multiple_choice', 'true_false', 'yes_no'], true) && !empty($options)): ?>
                <?php foreach ($options as $option_number => $option_text): ?>
                  <label class="d-flex align-items-center gap-2 border rounded p-2 mb-2">
                    <input type="radio" name="answers[<?=$question_id?>]" value="<?=esc((string)$option_number)?>">
                    <span><?=esc((string)$option_text)?></span>
                  </label>
                <?php endforeach; ?>
              <?php elseif (in_array($question_type, ['short_answer', 'sentence_completion', 'summary_completion', 'matching', 'diagram', 'audio_completion', 'map_picture', 'writing_prompt', 'speaking_prompt'], true)): ?>
                <label class="form-label" for="answer-<?=$question_id?>">Your answer</label>
                <textarea id="answer-<?=$question_id?>" name="answers[<?=$question_id?>]" class="form-control" rows="<?=in_array($question_type, ['writing_prompt', 'speaking_prompt'], true) ? '8' : '4'?>" maxlength="5000"></textarea>
              <?php endif; ?>
            </div>
          </div>
        <?php endforeach; ?>

        <button type="submit" class="btn btn-primary btn-lg" id="assessment-submit">Submit this skill and continue</button>
      </form>
    </div>
  </section>
</main>

<script>
  (function() {
    const form = document.getElementById('assessment-form');
    const display = document.getElementById('assessment-countdown');
    const submit = document.getElementById('assessment-submit');
    let remaining = Math.max(0, <?=max(0, (int)($assessment_expires_at ?? 0) - time())?>);

    function renderTime() {
      const minutes = Math.floor(remaining / 60);
      const seconds = remaining % 60;
      display.textContent = String(minutes).padStart(2, '0') + ':' + String(seconds).padStart(2, '0');
    }

    renderTime();
    const timer = window.setInterval(function() {
      remaining = Math.max(0, remaining - 1);
      renderTime();
      if (remaining === 0) {
        window.clearInterval(timer);
        submit.disabled = true;
        form.submit();
      }
    }, 1000);
  })();
</script>

<?php $this->view('partials/public.footer', $data) ?>
