<?php $this->view('partials/public.header', $data) ?>
<?php $this->view('partials/public.navbar', $data) ?>

<main class="main">
  <section class="section light-background">
    <div class="container py-5">
      <h1 class="text-primary"><?=$skill === 'listening' ? 'Listening' : 'Speaking'?> Placement Test</h1>
      <p class="text-muted">Placement assessment | A1–A2 level | <?=$duration?></p>
      <p class="fw-bold">Answer the following questions. Your responses will be scored automatically once you sign up.</p>
      <?php if ($skill === 'speaking'): ?>
        <p class="small text-muted fw-bold">This form collects written responses and cannot measure spoken fluency or pronunciation.</p>
      <?php endif; ?>

      <?php if ($skill === 'listening'): ?>
        <div class="card mb-4">
          <div class="card-body">
            <h2 class="h5">Listening audio</h2>
            <audio controls preload="metadata" class="w-100">
              <source src="<?=ROOT?>/evaluation/audio" type="audio/mpeg">
              Your browser does not support audio playback.
            </audio>
            <p class="small text-muted mb-0">Listen to the recording and answer the questions.</p>
          </div>
        </div>
      <?php endif; ?>

      <?php if (!empty($errors['general'])): ?>
        <div class="alert alert-danger" role="alert"><?=esc($errors['general'])?></div>
      <?php endif; ?>

      <form method="post" action="<?=ROOT?>/evaluation/submit" class="card shadow-sm">
        <div class="card-body">
          <input type="hidden" name="evaluation_csrf" value="<?=esc($csrf_token)?>">
          <input type="hidden" name="skill" value="<?=esc($skill)?>">

          <?php foreach ($sections as $section): ?>
            <fieldset class="mb-4">
              <legend class="h5"><?=$section['title']?></legend>
              <?php if (!empty($section['instructions'])): ?>
                <p class="text-muted fw-bold"><?=esc($section['instructions'])?></p>
              <?php endif; ?>
              <?php foreach ($section['questions'] as $question): ?>
                <?php
                  $key = $question['key'];
                  $value = $values[$key] ?? '';
                  if (!is_string($value)) {
                    $value = '';
                  }
                  $has_error = !empty($errors[$key]);
                ?>
                <div class="mb-3">
                  <label for="<?=esc($key)?>" class="form-label"><?=esc($question['label'])?></label>
                  <?php if (!empty($question['multiline'])): ?>
                    <textarea id="<?=esc($key)?>" name="answers[<?=esc($key)?>]" class="form-control<?=$has_error ? ' is-invalid' : ''?>" rows="5" maxlength="5000" required><?=esc($value)?></textarea>
                  <?php else: ?>
                    <input type="text" id="<?=esc($key)?>" name="answers[<?=esc($key)?>]" class="form-control<?=$has_error ? ' is-invalid' : ''?>" value="<?=esc($value)?>" maxlength="5000" required>
                  <?php endif; ?>
                  <?php if ($has_error): ?>
                    <div class="invalid-feedback"><?=esc($errors[$key])?></div>
                  <?php endif; ?>
                </div>
              <?php endforeach; ?>
            </fieldset>
          <?php endforeach; ?>

          <button type="submit" class="btn btn-primary">Save answers and continue to signup</button>
          <a class="btn btn-outline-secondary ms-2" href="<?=ROOT?>/evaluation">Choose another skill</a>
        </div>
      </form>
    </div>
  </section>
</main>

<?php $this->view('partials/public.footer', $data) ?>
