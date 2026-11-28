<?php $this->view('partials/public.header', $data) ?>
<?php $this->view('partials/public.navbar', $data) ?>
<?php
$escape = function ($value) {
  return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};
$test = $data['test'] ?? [];
$skill = (string)($data['skill'] ?? '');
$questions = $test['questions'] ?? [];
$minutes = \Service\HardcodedIeltsAssessmentService::DURATION_MINUTES;
$writingTasks = $test['tasks'] ?? [];
$firstWritingTask = is_array($writingTasks) ? reset($writingTasks) : null;
$checkedAnswers = is_array($data['checked_answers'] ?? null) ? $data['checked_answers'] : [];
$checkedFeedback = is_array($data['checked_feedback'] ?? null) ? $data['checked_feedback'] : [];
$checkedScore = $data['checked_score'] ?? null;
$listeningAnswerKey = $skill === 'listening'
  ? \Service\HardcodedIeltsAssessmentService::answerKey('listening')
  : [];
$nextButtonLabel = (int)($data['current_index'] ?? 0) + 1 >= count($data['sequence'] ?? [])
  ? 'Finish assessment'
  : 'Next';
?>

<style>
  .assessment-passage { max-height: 65vh; overflow-y: auto; white-space: pre-line; }
  .assessment-question { scroll-margin-top: 1rem; }
  .assessment-timer { font-variant-numeric: tabular-nums; }
  .assessment-writing-prompt { border-left: .25rem solid var(--bs-primary); }
  @media (max-width: 767.98px) { .assessment-passage { max-height: 40vh; } }
</style>

<main class="main">
  <section class="section py-5">
    <div class="container">
      <div class="d-flex flex-wrap align-items-start justify-content-between gap-3 mb-4">
        <div>
          <nav aria-label="Assessment progress" class="small mb-2">
            <a href="<?=ROOT?>/assessment/ielts">IELTS Assessment</a>
            <span aria-hidden="true">/</span> Skill <?=((int)($data['current_index'] ?? 0) + 1)?> of <?=count($data['sequence'] ?? [])?>
          </nav>
          <span class="badge text-bg-primary">IELTS · <?=$escape(ucfirst($skill))?></span>
          <h1 class="mt-2"><?=$escape($test['title'] ?? 'Skill')?> Test</h1>
          <p class="text-muted mb-0"><?=$escape($test['instructions'] ?? '')?></p>
        </div>
        <div class="assessment-timer text-center border rounded p-3" aria-live="polite">
          <span class="small text-muted d-block">Time remaining</span>
          <strong class="fs-3" id="assessment-countdown">--:--</strong>
          <span class="small text-muted d-block">Maximum <?=$minutes?> minutes</span>
        </div>
      </div>

      <ol class="list-group list-group-horizontal-md mb-4">
        <?php foreach (($data['sequence'] ?? []) as $index => $sequenceSkill): ?>
          <li class="list-group-item flex-fill <?=$index === (int)($data['current_index'] ?? 0) ? 'active' : ''?>">
            <?=((int)$index + 1)?>. <?=$escape(ucfirst($sequenceSkill))?>
          </li>
        <?php endforeach; ?>
      </ol>

      <form method="post" action="<?=ROOT?>/assessment/submit" id="assessment-form">
        <input type="hidden" name="csrf_token" value="<?=$escape($data['csrf_token'] ?? '')?>">
        <input type="hidden" name="run_token" value="<?=$escape($data['run_token'] ?? '')?>">
        <input type="hidden" name="skill" value="<?=$escape($skill)?>">

        <?php if ($skill === 'listening'): ?>
          <section class="card shadow-sm mb-4">
            <div class="card-header"><h2 class="h5 mb-0">Listening recording</h2></div>
            <div class="card-body">
              <audio class="w-100" controls preload="metadata" controlsList="nodownload">
                <source src="<?=$escape($test['audio'] ?? '')?>" type="audio/mpeg">
                Your browser does not support audio playback.
              </audio>
            </div>
          </section>
          <section class="card shadow-sm mb-4">
            <div class="card-header">
              <h2 class="h5 mb-1">Questions 1-5</h2>
              <p class="mb-0 small">Complete the information. Write no more than one word or a number for each answer.</p>
            </div>
            <div class="table-responsive">
              <table class="table table-bordered align-middle mb-0">
                <thead><tr><th scope="col">Apartment for rent</th><th scope="col">Your answer</th></tr></thead>
                <tbody>
                  <tr>
                    <th scope="row">Street</th>
                    <td><strong><span class="text-decoration-underline">Bridge</span> street</strong></td>
                  </tr>
                  <?php foreach (array_slice($questions, 0, 5) as $question): ?>
                    <tr class="assessment-question">
                      <th scope="row"><?=$escape($question['label'])?></th>
                      <td><label class="visually-hidden" for="<?=$escape($question['id'])?>">Question <?=substr($question['id'], 1)?> answer</label>
                        <input class="form-control" id="<?=$escape($question['id'])?>" name="answers[<?=$escape($question['id'])?>]" value="<?=$escape($checkedAnswers[$question['id']] ?? '')?>" maxlength="100" autocomplete="off"></td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          </section>
          <fieldset class="card shadow-sm mb-4">
            <?php $multiQuestion = $questions[5]; ?>
            <div class="card-header">
              <legend class="h5 mb-1"><?=$escape($multiQuestion['label'])?></legend>
              <p class="mb-0 small">Questions 6-8: choose THREE letters.</p>
            </div>
            <div class="card-body">
              <p class="small text-muted" id="multi-select-hint" aria-live="polite">0 of 3 options selected.</p>
              <?php $checkedMultiOptions = is_array($checkedAnswers['q6_8'] ?? null) ? $checkedAnswers['q6_8'] : []; ?>
              <?php foreach ($multiQuestion['options'] as $letter => $option): ?>
                <label class="d-flex gap-2 align-items-start border rounded p-2 mb-2">
                  <input class="form-check-input listening-multi-option" type="checkbox" name="answers[q6_8][]" value="<?=$escape($letter)?>" <?=in_array($letter, $checkedMultiOptions, true) ? 'checked' : ''?>>
                  <span><strong><?=$escape($letter)?>.</strong> <?=$escape($option)?></span>
                </label>
              <?php endforeach; ?>
            </div>
          </fieldset>
          <?php foreach (array_slice($questions, 6) as $question): ?>
            <fieldset class="card shadow-sm mb-4 assessment-question">
              <div class="card-header"><legend class="h5 mb-0">Question <?=substr($question['id'], 1)?></legend></div>
              <div class="card-body">
                <p><?=$escape($question['label'])?></p>
                <?php foreach ($question['options'] as $letter => $option): ?>
                  <label class="d-flex gap-2 align-items-start border rounded p-2 mb-2">
                    <input class="form-check-input" type="radio" name="answers[<?=$escape($question['id'])?>]" value="<?=$escape($letter)?>" <?=($checkedAnswers[$question['id']] ?? '') === $letter ? 'checked' : ''?>>
                    <span><strong><?=$escape($letter)?>.</strong> <?=$escape($option)?></span>
                  </label>
                <?php endforeach; ?>
              </div>
            </fieldset>
          <?php endforeach; ?>

        <?php elseif ($skill === 'reading'): ?>
          <div class="row g-4">
            <div class="col-lg-6">
              <article class="card shadow-sm h-100">
                <div class="card-header"><h2 class="h5 mb-0">Reading passage</h2></div>
                <div class="card-body assessment-passage">
                  <h3 class="h6 text-center fw-bold"><?=$escape($test['passage_title'] ?? '')?></h3>
                  <?=$escape($test['passage'] ?? '')?>
                </div>
              </article>
            </div>
            <div class="col-lg-6">
              <div class="card shadow-sm">
                <div class="card-header">
                  <h2 class="h5 mb-1">Questions 1-10</h2>
                  <p class="small mb-0">Questions 1-5: choose TRUE, FALSE or NOT GIVEN. Questions 6-10: choose A, B or C.</p>
                </div>
                <div class="card-body">
                  <?php foreach ($questions as $question): ?>
                    <fieldset class="border-bottom pb-3 mb-3 assessment-question">
                      <legend class="h6">Question <?=substr($question['id'], 1)?></legend>
                      <p><?=$escape($question['label'])?></p>
                      <?php foreach ($question['options'] as $value => $label): ?>
                        <label class="d-flex gap-2 align-items-start mb-2">
                          <input class="form-check-input" type="radio" name="answers[<?=$escape($question['id'])?>]" value="<?=$escape($value)?>">
                          <span><?=$escape($label)?></span>
                        </label>
                      <?php endforeach; ?>
                    </fieldset>
                  <?php endforeach; ?>
                </div>
              </div>
            </div>
          </div>

        <?php elseif ($skill === 'writing'): ?>
          <fieldset class="card shadow-sm mb-4">
            <div class="card-header"><h2 class="h5 mb-0">Choose one writing task</h2></div>
            <div class="card-body">
              <?php foreach ($writingTasks as $taskId => $task): ?>
                <label class="d-flex gap-2 align-items-start border rounded p-3 mb-2">
                  <input class="form-check-input writing-task-choice" type="radio" name="answers[task]" value="<?=$escape($taskId)?>" data-prompt="<?=$escape($task['prompt'])?>" <?=$taskId === 'working_home' ? 'checked' : ''?>>
                  <span><strong><?=$escape($task['title'])?></strong><span class="d-block small text-muted">Use the prompt below for your response.</span></span>
                </label>
              <?php endforeach; ?>
            </div>
          </fieldset>
          <section class="card assessment-writing-prompt mb-4">
            <div class="card-body">
              <h2 class="h5">Writing prompt</h2>
              <p class="mb-0" id="writing-prompt"><?=$escape($firstWritingTask['prompt'] ?? '')?></p>
            </div>
          </section>
          <div class="card shadow-sm">
            <div class="card-body">
              <label for="writing-response" class="form-label fw-semibold">Your response</label>
              <textarea class="form-control" id="writing-response" name="answers[response]" rows="14" maxlength="10000" placeholder="Write your response here."></textarea>
              <div class="d-flex justify-content-between mt-2 small text-muted">
                <span>Your teacher will review this response.</span>
                <span><strong id="writing-word-count">0</strong> words</span>
              </div>
            </div>
          </div>

        <?php elseif ($skill === 'speaking'): ?>
          <div class="alert alert-info">
            Speak your answers aloud. Note fields are optional and provided for your teacher; typed notes cannot assess pronunciation or fluency.
          </div>
          <?php $questionNumber = 0; ?>
          <?php foreach (($test['parts'] ?? []) as $part => $prompts): ?>
            <section class="card shadow-sm mb-4">
              <div class="card-header"><h2 class="h5 mb-0"><?=$escape($part)?></h2></div>
              <div class="card-body">
                <?php foreach ($prompts as $prompt): ?>
                  <?php $questionNumber++; $questionId = 'q' . $questionNumber; ?>
                  <div class="mb-3">
                    <label for="<?=$questionId?>" class="form-label">
                      <strong><?=$questionNumber?>.</strong> <?=$escape($prompt)?>
                    </label>
                    <textarea class="form-control" id="<?=$questionId?>" name="answers[<?=$questionId?>]" rows="<?=$questionNumber === 16 ? 4 : 2?>" maxlength="10000" placeholder="Optional notes for your teacher"></textarea>
                  </div>
                  <?php if ($questionNumber === 16): ?>
                    <div class="d-flex flex-wrap align-items-center gap-2">
                      <button type="button" class="btn btn-outline-primary btn-sm" id="speaking-challenge-start">Start one-minute challenge</button>
                      <span class="badge text-bg-secondary" id="speaking-challenge-timer" aria-live="polite">01:00</span>
                    </div>
                  <?php endif; ?>
                <?php endforeach; ?>
              </div>
            </section>
          <?php endforeach; ?>
          <section class="card border-secondary mb-4">
            <div class="card-body">
              <h2 class="h5">Evaluator rubric</h2>
              <p class="mb-0">The supplied rubric assesses fluency and confidence, grammar, vocabulary, and pronunciation. A teacher must score these areas; this online test does not assign a speaking score automatically.</p>
            </div>
          </section>
        <?php endif; ?>

        <input type="hidden" name="intent" id="assessment-intent" value="next">
        <div class="d-flex flex-wrap align-items-center gap-2 mt-4">
          <button type="submit" class="btn btn-primary btn-lg rounded-pill" id="assessment-submit" data-assessment-intent="next"><?=$escape($nextButtonLabel)?></button>
          <?php if ($skill === 'listening'): ?>
            <button type="submit" class="btn btn-outline-primary rounded-pill" data-assessment-intent="check">Check</button>
            <button type="button" class="btn btn-outline-secondary rounded-pill" id="show-listening-answers" aria-expanded="false">Show answers</button>
          <?php endif; ?>
          <button type="submit" class="btn btn-outline-danger rounded-pill" data-assessment-intent="exit">Exit</button>
          <span class="small text-muted"><?=$nextButtonLabel === 'Finish assessment' ? 'Submitting completes the assessment.' : 'Submitting starts the next test.'?></span>
        </div>
      </form>
      <?php if ($skill === 'listening'): ?>
        <?php if (is_array($checkedScore)): ?>
          <section class="alert alert-info mt-3" id="listening-check-results" role="status">
            <h2 class="h6">Your result: <?=$escape($checkedScore['score'] ?? 0)?>/<?=$escape($checkedScore['total'] ?? 10)?></h2>
            <ul class="mb-0">
              <?php foreach ($checkedFeedback as $questionId => $feedback): ?>
                <?php if ($questionId === 'q6_8'): ?>
                  <li>Questions 6-8: <?=$escape($feedback)?>/3 points</li>
                <?php else: ?>
                  <li>Question <?=substr((string)$questionId, 1)?>: <?=$feedback ? 'Correct' : 'Incorrect'?></li>
                <?php endif; ?>
              <?php endforeach; ?>
            </ul>
          </section>
        <?php endif; ?>
        <section class="card mt-3" id="listening-answer-key" hidden>
          <div class="card-body">
            <h2 class="h5">Correct answers</h2>
            <ul class="mb-0">
              <?php foreach ($listeningAnswerKey ?? [] as $questionId => $accepted): ?>
                <?php
                  $answerLabel = $questionId === 'q6_8'
                    ? strtoupper(implode(', ', $accepted))
                    : (in_array($questionId, ['q9', 'q10'], true)
                      ? strtoupper($accepted[0])
                      : ucfirst($accepted[0]));
                  $questionLabel = $questionId === 'q6_8'
                    ? 'Questions 6-8'
                    : 'Question ' . substr($questionId, 1);
                ?>
                <li><strong><?=$escape($questionLabel)?>:</strong> <?=$escape($answerLabel)?></li>
              <?php endforeach; ?>
            </ul>
          </div>
        </section>
      <?php endif; ?>
      <div class="alert alert-danger mt-3" id="assessment-error" role="alert" hidden></div>
    </div>
  </section>
</main>

<script>
(function() {
  const form = document.getElementById('assessment-form');
  const timer = document.getElementById('assessment-countdown');
  const error = document.getElementById('assessment-error');
  const intentInput = document.getElementById('assessment-intent');
  const isListening = <?=json_encode($skill === 'listening')?>;
  let seconds = Math.max(0, <?=max(0, (int)($data['expires_at'] ?? 0) - time())?>);

  function renderTimer() {
    const minutes = Math.floor(seconds / 60);
    const remaining = seconds % 60;
    timer.textContent = String(minutes).padStart(2, '0') + ':' + String(remaining).padStart(2, '0');
  }
  renderTimer();
  const interval = window.setInterval(function() {
    seconds = Math.max(0, seconds - 1);
    renderTimer();
    if (seconds === 0) {
      window.clearInterval(interval);
      form.submit();
    }
  }, 1000);

  document.querySelectorAll('[data-assessment-intent]').forEach(function(button) {
    button.addEventListener('click', function() {
      intentInput.value = button.dataset.assessmentIntent;
    });
  });

  function hasMissingListeningAnswers() {
    for (let question = 1; question <= 5; question++) {
      const input = document.getElementById('q' + question);
      if (!input || input.value.trim() === '') {
        return true;
      }
    }

    const multiSelected = form.querySelectorAll('.listening-multi-option:checked').length;
    if (multiSelected < 3) {
      return true;
    }

    return !form.querySelector('input[name="answers[q9]"]:checked')
      || !form.querySelector('input[name="answers[q10]"]:checked');
  }

  form.addEventListener('submit', function(event) {
    if (intentInput.value === 'exit') {
      if (!window.confirm('Exit and cancel this assessment attempt?')) {
        event.preventDefault();
        intentInput.value = 'next';
      }
      return;
    }

    if (isListening && intentInput.value === 'next' && hasMissingListeningAnswers()
      && !window.confirm('Some answers are blank or incomplete. Choose Cancel to stay and complete them, or OK to continue to the next test. Blank answers will receive 0 marks.')) {
      event.preventDefault();
      intentInput.value = 'next';
    }
  });

  const answerKeyButton = document.getElementById('show-listening-answers');
  const answerKeyPanel = document.getElementById('listening-answer-key');
  if (answerKeyButton && answerKeyPanel) {
    answerKeyButton.addEventListener('click', function() {
      answerKeyPanel.hidden = !answerKeyPanel.hidden;
      answerKeyButton.setAttribute('aria-expanded', String(!answerKeyPanel.hidden));
      answerKeyButton.textContent = answerKeyPanel.hidden ? 'Show answers' : 'Hide answers';
    });
  }

  const checkResults = document.getElementById('listening-check-results');
  if (checkResults) {
    form.querySelectorAll('[name^="answers["]').forEach(function(input) {
      input.addEventListener('input', function() {
        checkResults.hidden = true;
      });
      input.addEventListener('change', function() {
        checkResults.hidden = true;
      });
    });
  }

  document.querySelectorAll('.listening-multi-option').forEach(function(input) {
    input.addEventListener('change', function() {
      const selected = Array.from(document.querySelectorAll('.listening-multi-option:checked'));
      if (selected.length > 3) {
        input.checked = false;
        error.hidden = false;
        error.textContent = 'Choose no more than three options.';
        return;
      }
      error.hidden = true;
      document.getElementById('multi-select-hint').textContent = selected.length + ' of 3 options selected.';
    });
  });
  const selectedMultiCount = document.querySelectorAll('.listening-multi-option:checked').length;
  const multiSelectHint = document.getElementById('multi-select-hint');
  if (multiSelectHint) {
    multiSelectHint.textContent = selectedMultiCount + ' of 3 options selected.';
  }

  const writingResponse = document.getElementById('writing-response');
  if (writingResponse) {
    writingResponse.addEventListener('input', function() {
      const words = writingResponse.value.trim().match(/\S+/g);
      document.getElementById('writing-word-count').textContent = words ? words.length : 0;
    });
    document.querySelectorAll('.writing-task-choice').forEach(function(input) {
      input.addEventListener('change', function() {
        document.getElementById('writing-prompt').textContent = input.dataset.prompt || '';
      });
    });
  }

  const challengeButton = document.getElementById('speaking-challenge-start');
  if (challengeButton) {
    const challengeTimer = document.getElementById('speaking-challenge-timer');
    let challengeInterval = null;
    challengeButton.addEventListener('click', function() {
      if (challengeInterval !== null) {
        return;
      }
      challengeButton.disabled = true;
      let challengeSeconds = 60;
      challengeInterval = window.setInterval(function() {
        challengeSeconds = Math.max(0, challengeSeconds - 1);
        challengeTimer.textContent = '00:' + String(challengeSeconds).padStart(2, '0');
        if (challengeSeconds === 0) {
          window.clearInterval(challengeInterval);
          challengeTimer.textContent = 'Time is up';
        }
      }, 1000);
    });
  }
})();
</script>

<?php $this->view('partials/public.footer', $data) ?>
