<?php $this->view('partials/public.header', $data); ?>
<?php $this->view('partials/public.navbar', $data); ?>
<?php
$quiz = $data['quiz'] ?? null;
$quizEscape = function ($value) {
  return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};
?>

<style>
  .quiz-reading-layout { display:grid; grid-template-columns:minmax(0,1fr) minmax(0,1fr); gap:1.25rem; }
  .quiz-reading-pane { max-height:65vh; overflow:auto; white-space:normal; }
  .quiz-question { scroll-margin-top:1rem; }
  .quiz-timer { font-variant-numeric:tabular-nums; }
  .quiz-cue-card { border-left:4px solid var(--bs-primary); }
  @media (max-width:767.98px) { .quiz-reading-layout { grid-template-columns:1fr; } .quiz-reading-pane { max-height:40vh; } }
</style>

<main class="main" id="main">
  <section class="section py-5">
    <div class="container">
      <?php if (!empty($error)): ?>
        <div class="alert alert-info" role="status"><?= $quizEscape($error) ?></div>
        <a class="btn btn-primary rounded-pill" href="<?= ROOT ?>/quiz">Browse public practice</a>
      <?php elseif ($quiz): ?>
        <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
          <div>
            <span class="badge rounded-pill text-bg-primary"><?= $quizEscape(ucwords(str_replace('_', ' ', (string)$quiz->curriculum_track))) ?></span>
            <h1 class="mt-2"><?= $quizEscape($quiz->title) ?></h1>
            <?php if (!empty($quiz->instructions)): ?>
              <div><?= nl2br($quizEscape($quiz->instructions)) ?></div>
            <?php endif; ?>
          </div>
          <?php if ($data['can_start'] ?? false): ?>
            <div class="quiz-timer badge text-bg-dark fs-6" id="quiz-timer" hidden>--:--</div>
          <?php endif; ?>
        </div>

        <?php if (!($data['can_start'] ?? false)): ?>
          <div class="alert alert-warning">
            <?= $quizEscape($data['access_message'] ?? 'This quiz is not available to your account.') ?>
            <?php if (!empty($data['show_sign_in_link'])): ?>
              <a href="<?= ROOT ?>/login">Sign in</a> to continue.
            <?php endif; ?>
          </div>
        <?php elseif (empty($sections)): ?>
          <div class="alert alert-warning">This quiz has no sections yet.</div>
        <?php else: ?>
          <div id="quiz-start-panel" class="card mb-4">
            <div class="card-body">
              <p class="mb-3">Time limit: <?= (int)($data['duration_minutes'] ?? 0) ?> minutes. Your answers are saved as you work.</p>
              <button type="button" class="btn btn-primary rounded-pill" id="quiz-start-button">Start quiz</button>
              <div class="text-danger mt-2" id="quiz-error" role="alert" hidden></div>
            </div>
          </div>

          <div id="quiz-exam" hidden>
            <?php foreach ($sections as $section): ?>
              <?php
                $readingMaterials = array_values(array_filter($section->materials, function ($material) {
                  return $material->material_type === 'reading_passage';
                }));
              ?>
              <section class="card mb-4" data-section-id="<?= (int)$section->id ?>"
                data-section-duration="<?= (int)$section->duration_minutes ?>">
                <div class="card-header">
                  <div class="d-flex flex-wrap justify-content-between gap-2">
                    <h2 class="h5 mb-0"><?= $quizEscape($section->title) ?> <span class="badge text-bg-light"><?= $quizEscape(ucfirst($section->skill_type)) ?></span></h2>
                    <?php if ($quiz->quiz_type === 'assessment'): ?>
                      <span class="badge text-bg-dark quiz-section-timer" aria-live="polite">--:--</span>
                    <?php endif; ?>
                  </div>
                  <?php if (!empty($section->instructions)): ?>
                    <p class="mb-0 mt-2"><?= nl2br($quizEscape($section->instructions)) ?></p>
                  <?php endif; ?>
                </div>
                <div class="card-body">
                  <?php if ($section->skill_type === 'reading' && $readingMaterials !== []): ?>
                    <div class="quiz-reading-layout">
                      <aside class="quiz-reading-pane border rounded p-3" aria-label="Reading passage">
                        <?php foreach ($readingMaterials as $material): ?>
                          <h3 class="h6"><?= $quizEscape($material->title) ?></h3>
                          <div><?= nl2br($quizEscape($material->content_text ?? '')) ?></div>
                        <?php endforeach; ?>
                      </aside>
                      <div class="quiz-question-pane">
                        <?php $this->view('quiz-runner-questions', ['section' => $section, 'quizEscape' => $quizEscape]); ?>
                      </div>
                    </div>
                  <?php else: ?>
                    <?php foreach ($section->materials as $material): ?>
                      <?php if ($material->material_type === 'audio'): ?>
                        <div class="mb-4">
                          <h3 class="h6"><?= $quizEscape($material->title) ?></h3>
                          <audio class="quiz-prompt-audio w-100" controls preload="none"
                            data-material-id="<?= (int)$material->id ?>"
                            data-max-plays="<?= (int)$material->max_plays ?>"
                            aria-label="<?= $quizEscape($material->title) ?>">
                            Your browser does not support audio playback.
                          </audio>
                          <small class="text-muted">Maximum plays: <?= (int)$material->max_plays ?></small>
                        </div>
                      <?php elseif ($material->material_type === 'reading_passage' || $material->material_type === 'instructions'): ?>
                        <div class="border rounded p-3 mb-4">
                          <h3 class="h6"><?= $quizEscape($material->title) ?></h3>
                          <div><?= nl2br($quizEscape($material->content_text ?? '')) ?></div>
                        </div>
                      <?php elseif ($material->material_type === 'image_chart' && !empty($material->media_url)): ?>
                        <?php
                          $chartUrl = (string)$material->media_url;
                          $safeChartUrl = preg_match('/^https?:\/\//i', $chartUrl) ? $chartUrl : '';
                        ?>
                        <?php if ($safeChartUrl !== ''): ?>
                          <figure class="mb-4">
                            <img class="img-fluid" src="<?= $quizEscape($safeChartUrl) ?>" alt="<?= $quizEscape($material->title) ?>">
                            <figcaption><?= $quizEscape($material->content_text ?? '') ?></figcaption>
                          </figure>
                        <?php endif; ?>
                      <?php endif; ?>
                    <?php endforeach; ?>
                    <?php $this->view('quiz-runner-questions', ['section' => $section, 'quizEscape' => $quizEscape]); ?>
                  <?php endif; ?>
                </div>
              </section>
            <?php endforeach; ?>

            <button type="button" class="btn btn-primary rounded-pill btn-lg" id="quiz-submit-button">Submit quiz</button>
            <div class="alert mt-3" id="quiz-result" role="status" hidden></div>
          </div>
        <?php endif; ?>
      <?php endif; ?>
    </div>
  </section>
</main>

<?php if ($quiz && !empty($sections) && ($data['can_start'] ?? false)): ?>
  <script>
  (function () {
    const root = document.getElementById('quiz-exam');
    const startPanel = document.getElementById('quiz-start-panel');
    const startButton = document.getElementById('quiz-start-button');
    const submitButton = document.getElementById('quiz-submit-button');
    const timer = document.getElementById('quiz-timer');
    const errorBox = document.getElementById('quiz-error');
    const resultBox = document.getElementById('quiz-result');
    const csrf = <?= json_encode($csrf_token, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    const rootUrl = <?= json_encode(ROOT, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    const quizType = <?= json_encode((string)$quiz->quiz_type, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    let attemptId = 0;
    let expiresAt = 0;
    let timerInterval = null;
    let sectionTimerInterval = null;
    let submitting = false;
    const saveTimers = new Map();
    const audioPlayCounts = new Map();

    function showError(message) {
      if (!errorBox) return;
      errorBox.textContent = message;
      errorBox.hidden = false;
    }

    function post(data, file) {
      const body = new FormData();
      Object.keys(data).forEach(function (key) { body.append(key, data[key]); });
      body.append('csrf_token', csrf);
      if (file) body.append('audio_response', file);
      return fetch(rootUrl + '/api/exam/' + data.action, {
        method: 'POST',
        body: body,
        headers: {'X-Requested-With': 'XMLHttpRequest'}
      }).then(function (response) {
        return response.json().then(function (payload) {
          if (!response.ok || !payload.success) {
            throw new Error(payload.message || 'The request could not be completed.');
          }
          return payload;
        });
      });
    }

    function startTimer() {
      if (!timer || !expiresAt) return;
      timer.hidden = false;
      function tick() {
        const remaining = Math.max(0, expiresAt - Math.floor(Date.now() / 1000));
        const minutes = Math.floor(remaining / 60);
        const seconds = remaining % 60;
        timer.textContent = String(minutes).padStart(2, '0') + ':' + String(seconds).padStart(2, '0');
        if (remaining <= 0) {
          clearInterval(timerInterval);
          submitQuiz(true);
        }
      }
      tick();
      timerInterval = setInterval(tick, 1000);
    }

    function startAssessmentSections(elapsedSeconds) {
      const sections = Array.from(root.querySelectorAll('[data-section-id]'));
      let sectionIndex = 0;
      let elapsed = Math.max(0, parseInt(elapsedSeconds || 0, 10));
      while (sectionIndex < sections.length) {
        const duration = parseInt(sections[sectionIndex].dataset.sectionDuration || '0', 10) * 60;
        if (duration <= 0) {
          showError('Assessment skill sections need a valid time limit.');
          return;
        }
        if (elapsed < duration) break;
        sections[sectionIndex].hidden = true;
        elapsed -= duration;
        sectionIndex++;
      }
      if (sectionIndex >= sections.length) {
        submitQuiz(true);
        return;
      }
      sections.forEach(function (section, index) {
        section.hidden = index !== sectionIndex;
      });

      function runSection(index, remaining) {
        const section = sections[index];
        const display = section.querySelector('.quiz-section-timer');
        function tick() {
          const minutes = Math.floor(remaining / 60);
          const seconds = remaining % 60;
          if (display) display.textContent = String(minutes).padStart(2, '0') + ':' + String(seconds).padStart(2, '0');
          if (remaining <= 0) {
            clearInterval(sectionTimerInterval);
            const saves = Array.from(section.querySelectorAll('.quiz-question')).map(function (question) {
              clearTimeout(saveTimers.get(question));
              return saveQuestion(question);
            });
            Promise.all(saves).then(function () {
              section.hidden = true;
              if (index + 1 < sections.length) {
                sections[index + 1].hidden = false;
                runSection(index + 1, parseInt(sections[index + 1].dataset.sectionDuration || '0', 10) * 60);
              } else {
                submitQuiz(true);
              }
            });
            return;
          }
          remaining--;
        }
        tick();
        sectionTimerInterval = setInterval(tick, 1000);
      }
      runSection(sectionIndex, parseInt(sections[sectionIndex].dataset.sectionDuration || '0', 10) * 60 - elapsed);
    }

    function restoreAnswers(answers) {
      Object.keys(answers || {}).forEach(function (questionId) {
        const question = root.querySelector('[data-question-id="' + questionId + '"]');
        if (!question) return;
        const answer = answers[questionId] || {};
        const type = question.dataset.questionType;
        if ((type === 'mcq' || type === 'true_false_ng') && answer.selected_option_id) {
          const option = question.querySelector('.quiz-single-option[value="' + answer.selected_option_id + '"]');
          if (option) option.checked = true;
        } else if (type === 'multi_select') {
          try {
            const selectedIds = JSON.parse(answer.answer_text || '[]');
            selectedIds.forEach(function (optionId) {
              const option = question.querySelector('.quiz-multi-option[value="' + optionId + '"]');
              if (option) option.checked = true;
            });
          } catch (error) {
            console.error('Could not restore a saved multi-select answer.', error);
          }
        } else if (type === 'matching') {
          try {
            const pairs = JSON.parse(answer.answer_text || '{}');
            question.querySelectorAll('.quiz-match').forEach(function (input) {
              input.value = pairs[input.dataset.label] || '';
            });
          } catch (error) {
            console.error('Could not restore a saved matching answer.', error);
          }
        } else {
          const text = question.querySelector('.quiz-answer-text');
          if (text) text.value = answer.answer_text || '';
        }
        const writing = question.querySelector('.quiz-writing');
        if (writing) {
          const wordCount = (writing.value.trim().match(/\S+/g) || []).length;
          const countTarget = question.querySelector('.word-count-value');
          if (countTarget) countTarget.textContent = String(wordCount);
        }
      });
    }

    if (startButton) {
      startButton.addEventListener('click', function () {
        startButton.disabled = true;
        post({action: 'start', quiz_id: <?= (int)$quiz->id ?>})
          .then(function (response) {
            attemptId = response.attempt_id;
            expiresAt = response.expires_at;
            restoreAnswers(response.answers || {});
            document.querySelectorAll('.quiz-prompt-audio').forEach(function (audio) {
              const materialId = audio.dataset.materialId;
              audio.src = rootUrl + '/media/audio/' + encodeURIComponent(materialId) + '/' + encodeURIComponent(attemptId);
              audio.addEventListener('play', function () {
                const count = audioPlayCounts.get(materialId) || 0;
                const max = parseInt(audio.dataset.maxPlays || '2', 10);
                if (audio.currentTime > 0 && !audio.ended) return;
                if (count >= max) {
                  audio.pause();
                  showError('The listening audio play limit has been reached.');
                  return;
                }
                audioPlayCounts.set(materialId, count + 1);
              });
            });
            startPanel.hidden = true;
            root.hidden = false;
            startTimer();
            if (quizType === 'assessment') {
              startAssessmentSections(response.elapsed_seconds || 0);
            }
          })
          .catch(function (error) {
            showError(error.message);
            startButton.disabled = false;
          });
      });
    }

    function collectAnswer(question) {
      const id = question.dataset.questionId;
      const type = question.dataset.questionType;
      const data = {action: 'save-answer', attempt_id: attemptId, question_id: id};
      let file = null;
      if (type === 'mcq' || type === 'true_false_ng') {
        const selected = question.querySelector('.quiz-single-option:checked');
        if (selected) data.selected_option_id = selected.value;
      } else if (type === 'multi_select') {
        data.answer_text = JSON.stringify(Array.from(question.querySelectorAll('.quiz-multi-option:checked')).map(function (input) {
          return parseInt(input.value, 10);
        }));
      } else if (type === 'matching') {
        const pairs = {};
        question.querySelectorAll('.quiz-match').forEach(function (input) {
          if (input.value.trim()) pairs[input.dataset.label] = input.value.trim();
        });
        data.answer_text = JSON.stringify(pairs);
      } else {
        const text = question.querySelector('.quiz-answer-text');
        data.answer_text = text ? text.value : '';
      }
      const audioInput = question.querySelector('.quiz-audio-response');
      if (audioInput && audioInput.files && audioInput.files[0]) {
        file = audioInput.files[0];
      }
      return {data: data, file: file};
    }

    function saveQuestion(question) {
      if (!attemptId) return Promise.resolve();
      const collected = collectAnswer(question);
      return post(collected.data, collected.file)
        .then(function (response) {
          const count = question.querySelector('.word-count-value');
          if (count && response.word_count !== null) count.textContent = response.word_count;
          const error = question.querySelector('.quiz-save-error');
          if (error) error.hidden = true;
          if (collected.file) {
            const input = question.querySelector('.quiz-audio-response');
            if (input) input.value = '';
          }
        })
        .catch(function (error) {
          const errorBoxForQuestion = question.querySelector('.quiz-save-error');
          if (errorBoxForQuestion) {
            errorBoxForQuestion.textContent = error.message;
            errorBoxForQuestion.hidden = false;
          }
        });
    }

    function queueSave(question) {
      clearTimeout(saveTimers.get(question));
      saveTimers.set(question, setTimeout(function () { saveQuestion(question); }, 700));
    }

    function bindInputs() {
      root.querySelectorAll('.quiz-question').forEach(function (question) {
        question.querySelectorAll('input, textarea, select').forEach(function (input) {
          const eventName = input.type === 'file' || input.type === 'radio' || input.type === 'checkbox' || input.tagName === 'SELECT'
            ? 'change' : 'input';
          input.addEventListener(eventName, function () {
            const writing = question.querySelector('.quiz-writing');
            if (writing) {
              const count = (writing.value.trim().match(/\S+/g) || []).length;
              const countTarget = question.querySelector('.word-count-value');
              if (countTarget) countTarget.textContent = String(count);
            }
            if (input.type === 'file') {
              saveQuestion(question);
            } else {
              queueSave(question);
            }
          });
        });
      });
    }

    function submitQuiz(automatic) {
      if (!attemptId || submitting) return;
      if (!automatic && !confirm('Submit this quiz now?')) return;
      submitting = true;
      if (submitButton) submitButton.disabled = true;
      post({action: 'submit', attempt_id: attemptId})
        .then(function (response) {
          if (timerInterval) clearInterval(timerInterval);
          const result = response.result || {};
          resultBox.className = 'alert alert-success mt-3';
          resultBox.textContent = response.message
            + (result.ielts_band_score !== null && result.ielts_band_score !== undefined
              ? ' Estimated IELTS band: ' + result.ielts_band_score + '.'
              : '')
            + (result.recommended_level ? ' Recommended level: ' + result.recommended_level + '.' : '');
          resultBox.hidden = false;
          root.querySelectorAll('input, textarea, select, button').forEach(function (control) {
            control.disabled = true;
          });
          if (submitButton) submitButton.hidden = true;
        })
        .catch(function (error) {
          submitting = false;
          showError(error.message);
          if (submitButton) submitButton.disabled = false;
        });
    }

    root.addEventListener('click', function (event) {
      const timerButton = event.target.closest('.cue-timer-button');
      if (timerButton && !timerButton.disabled) {
        timerButton.disabled = true;
        const status = timerButton.parentElement.querySelector('.cue-timer-status');
        let remaining = parseInt(timerButton.dataset.prepSeconds || '60', 10);
        const speakSeconds = parseInt(timerButton.dataset.speakSeconds || '120', 10);
        const countDown = function (label, seconds, next) {
          let left = seconds;
          const interval = setInterval(function () {
            if (status) status.textContent = label + ': ' + left + 's';
            left--;
            if (left < 0) {
              clearInterval(interval);
              if (next) next();
            }
          }, 1000);
        };
        countDown('Prepare', remaining, function () {
          countDown('Speak', speakSeconds, function () {
            if (status) status.textContent = 'Speaking time is complete.';
          });
        });
      }

      const recordButton = event.target.closest('.record-audio-button');
      if (recordButton && !recordButton.disabled) {
        const question = recordButton.closest('.quiz-question');
        const status = question.querySelector('.record-status');
        const oggType = 'audio/ogg;codecs=opus';
        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia || !window.MediaRecorder
          || typeof MediaRecorder.isTypeSupported !== 'function'
          || !MediaRecorder.isTypeSupported(oggType)) {
          if (status) status.textContent = 'Recording is not supported by this browser. Upload an MP3, OGG, or WAV file instead.';
          return;
        }
        recordButton.disabled = true;
        navigator.mediaDevices.getUserMedia({audio: true}).then(function (stream) {
          const recorder = new MediaRecorder(stream, {mimeType: oggType});
          const chunks = [];
          recorder.ondataavailable = function (item) { if (item.data.size > 0) chunks.push(item.data); };
          recorder.onstop = function () {
            stream.getTracks().forEach(function (track) { track.stop(); });
            const audio = new File(chunks, 'speaking-response.ogg', {type: 'audio/ogg'});
            const collected = collectAnswer(question);
            post(collected.data, audio).then(function () {
              if (status) status.textContent = 'Audio response saved.';
              recordButton.disabled = false;
            }).catch(function (error) {
              if (status) status.textContent = error.message;
              recordButton.disabled = false;
            });
          };
          recorder.start();
          if (status) status.textContent = 'Recording. Select Stop recording when finished.';
          recordButton.textContent = 'Stop recording';
          recordButton.disabled = false;
          recordButton.onclick = function () {
            if (recorder.state === 'recording') {
              recorder.stop();
              recordButton.disabled = true;
              recordButton.textContent = 'Record response';
            }
          };
        }).catch(function (error) {
          console.error('Microphone access failed:', error);
          if (status) status.textContent = 'Microphone access was not available. Upload an audio response instead.';
          recordButton.disabled = false;
        });
      }
    });

    if (submitButton) submitButton.addEventListener('click', function () { submitQuiz(false); });
    if (root) bindInputs();
  })();
  </script>
<?php endif; ?>

<?php $this->view('partials/public.footer', $data); ?>
