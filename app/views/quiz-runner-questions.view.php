<?php foreach (($section->questions ?? []) as $question): ?>
  <article class="quiz-question border rounded p-3 mb-3"
    data-question-id="<?= (int)$question->id ?>"
    data-question-type="<?= $quizEscape($question->question_type) ?>">
    <h3 class="h6">Question <?= (int)$question->question_order ?></h3>
    <div class="mb-3"><?= nl2br($quizEscape($question->prompt_text)) ?></div>

    <?php if ($question->question_type === 'speaking_card'): ?>
      <div class="quiz-cue-card bg-light rounded p-3 mb-3">
        <ul class="mb-0">
          <?php foreach ($question->cue_card_bullets as $bullet): ?>
            <li><?= $quizEscape($bullet) ?></li>
          <?php endforeach; ?>
        </ul>
      </div>
      <p class="small text-muted">Prepare for <?= (int)$question->prep_seconds ?> seconds, then speak for up to <?= (int)$question->speak_seconds ?> seconds.</p>
      <div class="d-flex flex-wrap gap-2 align-items-center mb-3">
        <button type="button" class="btn btn-outline-primary btn-sm cue-timer-button"
          data-prep-seconds="<?= (int)$question->prep_seconds ?>"
          data-speak-seconds="<?= (int)$question->speak_seconds ?>">Start preparation</button>
        <span class="cue-timer-status" aria-live="polite"></span>
      </div>
      <div class="d-flex flex-wrap gap-2 align-items-center mb-2">
        <button type="button" class="btn btn-outline-secondary btn-sm record-audio-button">Record response</button>
        <span class="record-status small text-muted" aria-live="polite"></span>
      </div>
      <label class="form-label small" for="speaking-audio-<?= (int)$question->id ?>">Or upload an MP3, OGG, or WAV response (20 MB max)</label>
      <input id="speaking-audio-<?= (int)$question->id ?>" class="form-control form-control-sm quiz-audio-response"
        type="file" accept="audio/mpeg,audio/mp3,audio/ogg,audio/wav">
      <textarea class="form-control mt-3 quiz-answer-text" rows="3" placeholder="Optional notes about your response"></textarea>
    <?php elseif ($question->question_type === 'essay_writing'): ?>
      <textarea class="form-control quiz-answer-text quiz-writing" rows="10"
        data-min-words="<?= (int)($question->min_words ?? 0) ?>"
        placeholder="Write your response here"></textarea>
      <div class="small mt-1 word-count" aria-live="polite">
        <span class="word-count-value">0</span> words
        <?php if (!empty($question->min_words)): ?>
          <span class="text-muted"> · minimum <?= (int)$question->min_words ?></span>
        <?php endif; ?>
      </div>
    <?php elseif ($question->question_type === 'multi_select'): ?>
      <?php foreach ($question->options as $option): ?>
        <div class="form-check">
          <input class="form-check-input quiz-multi-option" type="checkbox"
            id="option-<?= (int)$option->id ?>" value="<?= (int)$option->id ?>">
          <label class="form-check-label" for="option-<?= (int)$option->id ?>">
            <?= $quizEscape($option->option_label) ?>. <?= $quizEscape($option->option_text) ?>
          </label>
        </div>
      <?php endforeach; ?>
    <?php elseif ($question->question_type === 'matching'): ?>
      <?php foreach ($question->options as $option): ?>
        <label class="form-label d-block">
          <?= $quizEscape($option->option_label) ?>. <?= $quizEscape($option->option_text) ?>
          <input class="form-control quiz-match" type="text"
            data-label="<?= $quizEscape($option->option_label) ?>"
            placeholder="Enter the matching key">
        </label>
      <?php endforeach; ?>
    <?php elseif (in_array($question->question_type, ['mcq', 'true_false_ng'], true)): ?>
      <?php foreach ($question->options as $option): ?>
        <div class="form-check">
          <input class="form-check-input quiz-single-option" type="radio"
            name="question-<?= (int)$question->id ?>" id="option-<?= (int)$option->id ?>"
            value="<?= (int)$option->id ?>">
          <label class="form-check-label" for="option-<?= (int)$option->id ?>">
            <?= $quizEscape($option->option_label) ?>. <?= $quizEscape($option->option_text) ?>
          </label>
        </div>
      <?php endforeach; ?>
    <?php else: ?>
      <input class="form-control quiz-answer-text" type="text" placeholder="Your answer">
    <?php endif; ?>
    <div class="small text-danger quiz-save-error" role="status" hidden></div>
  </article>
<?php endforeach; ?>
