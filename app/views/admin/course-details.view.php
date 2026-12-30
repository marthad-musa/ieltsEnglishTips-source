<?php $this->view('partials/private.header',$data) ?>
<?php $this->view('partials/private.nav',$data) ?>

<style>
  .course-details-video-panel {
    position: sticky;
    top: 1rem;
  }

  .course-details-video-panel video {
    width: 100%;
    max-height: 70vh;
    object-fit: contain;
    background: #000;
  }

  .course-details-video-panel audio {
    width: 100%;
  }

  .course-lesson-article {
    max-height: 65vh;
    overflow-y: auto;
  }

  .course-lesson-pdf {
    border: 0;
    height: 70vh;
    width: 100%;
  }

  .course-lesson-button {
    border: 0;
    background: transparent;
    color: inherit;
    display: flex;
    gap: .5rem;
    padding: .75rem 1rem;
    text-align: left;
    width: 100%;
  }

  .course-lesson-button:hover,
  .course-lesson-button:focus {
    background: #f1f3f5;
  }

  .course-section-description,
  .course-item-description {
    white-space: pre-line;
  }
</style>

<main class="main" id="main">
  <div class="pagetitle">
    <h1><?=esc($data['title'])?></h1>
    <nav>
      <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="<?=ROOT?>">Home</a></li>
        <li class="breadcrumb-item"><a href="<?=ROOT?>/admin/lessons">Lessons</a></li>
        <li class="breadcrumb-item active"><?=esc($course->slug)?></li>
      </ol>
    </nav>
  </div>

  <section class="section dashboard">
    <div class="row g-4">
      <div class="col-lg-4 col-sm-12">
        <div class="card">
          <div class="card-body">
            <h2 class="h5 card-title"><?=esc($course->title)?></h2>
            <?php if (!empty($course->description)): ?>
              <p class="text-muted"><?=nl2br(esc($course->description))?></p>
            <?php endif; ?>
            <h5 class="card-title">Course Sections</h5>

            <?php if (!empty($course_sections)): ?>
              <div class="accordion" id="course-sections">
                <?php foreach ($course_sections as $section_index => $section): ?>
                  <div class="accordion-item">
                    <h2 class="accordion-header" id="section-heading-<?=$section_index?>">
                      <button class="accordion-button <?=($section_index > 0) ? 'collapsed' : ''?>" type="button" data-bs-toggle="collapse" data-bs-target="#section-<?=$section_index?>">
                        <?=esc($section->value ?: 'Untitled section')?>
                      </button>
                    </h2>
                    <div id="section-<?=$section_index?>" class="accordion-collapse collapse <?=($section_index === 0) ? 'show' : ''?>" data-bs-parent="#course-sections">
                      <?php if (!empty($section->description)): ?>
                        <p class="course-section-description p-3 pb-0 mb-0"><?=esc($section->description)?></p>
                      <?php endif; ?>
                      <?php
                        $lectures = array_filter($section->lectures_row ?? [], function ($lecture) {
                          return (int)($lecture->disabled ?? 0) === 0;
                        });
                      ?>
                      <?php if (!empty($lectures)): ?>
                        <div class="list-group list-group-flush">
                          <?php foreach ($lectures as $lecture): ?>
                            <?php
                              $item_type = $lecture->item_type ?? 'video';
                              $item_type_labels = [
                                'video' => 'Video lesson',
                                'audio' => 'Audio lesson',
                                'pdf' => 'PDF lesson',
                                'article' => 'Article',
                                'reading' => 'Reading',
                                'quiz' => 'Quiz',
                                'assignment' => 'Assignment',
                              ];
                              $item_type_label = $item_type_labels[$item_type] ?? 'Course item';
                              $has_lesson_file = !empty($lecture->file)
                                && is_file($lecture->file)
                                && is_readable($lecture->file);
                              $lesson_file = $has_lesson_file
                                ? ROOT . '/admin/lesson_media/' . (int)$lecture->id
                                : '';
                              $article_html = $item_type === 'article' && !empty($lecture->content_html)
                                ? \Model\Cms_page_block::sanitizeRichText($lecture->content_html)
                                : '';
                              $article_text = $article_html === null && $item_type === 'article'
                                ? strip_tags((string)($lecture->content_html ?? ''))
                                : '';
                              $homework_links = $lesson_homework[(int)$lecture->id] ?? [];
                              $homework_links_json = json_encode(
                                $homework_links,
                                JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT
                              );
                              $lesson_materials = [];
                              foreach (($lecture->materials ?? []) as $lesson_material) {
                                $lesson_materials[] = [
                                  'id' => (int)$lesson_material->id,
                                  'type' => (string)$lesson_material->material_type,
                                  'title' => (string)$lesson_material->title,
                                  'file' => !empty($lesson_material->file)
                                    ? ROOT . '/admin/lesson_material_media/' . (int)$lesson_material->id
                                    : '',
                                  'extension' => strtolower(pathinfo((string)($lesson_material->file ?? ''), PATHINFO_EXTENSION)),
                                  'url' => (string)($lesson_material->external_url ?? ''),
                                  'quiz_id' => (int)($lesson_material->quiz_id ?? 0),
                                  'article' => ($lesson_material->material_type ?? '') === 'article'
                                    ? (\Model\Cms_page_block::sanitizeRichText($lesson_material->content_html ?? '', true) ?? '')
                                    : '',
                                ];
                              }
                              $lesson_materials_json = json_encode(
                                $lesson_materials,
                                JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT
                              );
                            ?>
                            <div class="list-group-item">
                              <button
                                type="button"
                                class="course-lesson-button course-lesson-select"
                                data-title="<?=esc($lecture->title)?>"
                                data-lesson-id="<?=(int)$lecture->id?>"
                                data-completed="<?=in_array((int)$lecture->id, $completed_lesson_ids ?? [], true) ? '1' : '0'?>"
                                data-type="<?=esc($item_type_label)?>"
                                data-description="<?=esc($lecture->description ?? '')?>"
                                data-format="<?=esc($item_type)?>"
                                data-file="<?=esc($lesson_file)?>"
                                data-article="<?=htmlspecialchars((string)($article_html ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')?>"
                                data-article-text="<?=esc($article_text)?>"
                                data-homework-links="<?=esc($homework_links_json === false ? '[]' : $homework_links_json)?>"
                                data-materials="<?=esc($lesson_materials_json === false ? '[]' : $lesson_materials_json)?>"
                              >
                                <i class="bi <?=in_array($item_type, ['video', 'audio'], true) ? 'bi-play-circle' : 'bi-file-text'?>" aria-hidden="true"></i>
                                <span>
                                  <strong><?=esc($lecture->title)?></strong>
                                  <small class="d-block text-muted">
                                    <?=esc($item_type_label)?>
                                    <?php if (!empty($lecture->duration_minutes)): ?>
                                      &middot; <?=esc($lecture->duration_minutes)?> min
                                    <?php endif; ?>
                                  </small>
                                </span>
                              </button>
                            </div>
                          <?php endforeach; ?>
                        </div>
                      <?php else: ?>
                        <p class="text-muted p-3 mb-0">No curriculum items in this section yet.</p>
                      <?php endif; ?>
                      <?php foreach (($section_tests[(string)$section->unid] ?? []) as $section_test): ?>
                        <div class="p-3 border-top">
                          <?php if (!empty($section_test['url'])): ?>
                            <?=renderQuizCtaLink((object)$section_test)?>
                          <?php else: ?>
                            <a class="btn btn-primary rounded-pill" href="<?=ROOT?>/exam/take/<?=esc($section_test['id'])?>">
                              Take section test: <?=esc($section_test['title'])?>
                            </a>
                          <?php endif; ?>
                        </div>
                      <?php endforeach; ?>
                    </div>
                  </div>
                <?php endforeach; ?>
              </div>
            <?php else: ?>
              <div class="alert alert-warning mb-0">No course sections are available.</div>
            <?php endif; ?>
          </div>
        </div>
      </div>

      <div class="col-lg-8 col-sm-12">
        <div class="card course-details-video-panel">
          <div class="card-body">
            <h5 id="selected-lesson-title" class="card-title">Course Details</h5>
            <?php $promo_video = !empty($course->course_promo_video) ? get_video($course->course_promo_video) : ''; ?>
            <video id="course-video" controls preload="metadata" <?=empty($promo_video) ? 'hidden' : ''?>>
              <source id="course-video-source" src="<?=esc($promo_video)?>" type="video/mp4">
              Your browser does not support video playback.
            </video>
            <audio id="course-audio" controls preload="metadata" hidden>
              <source id="course-audio-source">
              Your browser does not support audio playback.
            </audio>
            <iframe id="course-pdf" class="course-lesson-pdf" title="Selected lesson PDF" hidden></iframe>
            <a id="course-file-link" class="btn btn-outline-primary" href="#" target="_blank" rel="noopener" hidden>Open lesson material</a>
            <div id="course-article" class="course-lesson-article" hidden></div>
            <div id="selected-lesson-materials" class="mt-3"></div>
            <p id="selected-lesson-type" class="small text-muted mt-2 mb-0"><?= $promo_video ? 'Course promo video' : 'Select a lesson to begin' ?></p>
            <p id="selected-lesson-description" class="small text-muted mt-2 mb-0"></p>
            <div id="selected-lesson-homework" class="mt-3" aria-live="polite"></div>
            <?php if (!empty($can_mark_lesson_complete) && !empty($course_progress_available)): ?>
              <div class="mt-3">
                <button type="button" class="btn btn-outline-primary rounded-pill"
                  id="mark-lesson-complete" disabled>Mark lesson complete</button>
                <p id="lesson-completion-status" class="small mt-2 mb-0" aria-live="polite"></p>
              </div>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </div>

    <?php if (!empty($course_progress_available) && is_array($course_completion)): ?>
      <div class="card mt-4" id="course-progress"
        data-complete="<?=!empty($course_completion['is_complete']) ? '1' : '0'?>">
        <div class="card-body">
          <h2 class="h5">Course progress</h2>
          <p class="mb-2" id="course-progress-count">
            Lessons: <?= (int)$course_completion['lessons_completed'] ?> / <?= (int)$course_completion['lessons_total'] ?> complete
            &middot;
            Homework: <?= (int)$course_completion['homework_completed'] ?> / <?= (int)$course_completion['homework_total'] ?> submitted
          </p>
          <div class="progress" role="progressbar" aria-label="Course lesson progress"
            aria-valuemin="0" aria-valuemax="<?=max(1, (int)$course_completion['lessons_total'])?>"
            aria-valuenow="<?=(int)$course_completion['lessons_completed']?>">
            <div class="progress-bar" id="course-progress-bar"
              style="width: <?=empty($course_completion['lessons_total']) ? 0 : min(100, (int)round(100 * $course_completion['lessons_completed'] / $course_completion['lessons_total']))?>%">
            </div>
          </div>
          <p class="small text-muted mt-2 mb-0">
            Complete all lessons and submit every assigned homework to unlock the course-end exam. Homework does not block lesson progress; refresh this page after submitting homework to update exam access.
          </p>
        </div>
      </div>
    <?php elseif ((!empty($skill_course_exams) || !empty($course_exams)) && empty($can_manage_course)): ?>
      <div class="alert alert-warning mt-4" role="status">
        Course completion tracking is unavailable. Apply the course completion migration before enabling course-end exams.
      </div>
    <?php endif; ?>

    <?php if (!empty($course_exams) || !empty($skill_course_exams)): ?>
      <div class="card mt-4">
        <div class="card-body">
          <h2 class="h5">Course-end exam</h2>
          <p class="text-muted">Complete every lesson and assigned homework to unlock new course-end exams.</p>
          <?php if (!empty($course_exams)): ?>
            <?php $legacy_exams_unlocked = !empty($can_manage_course)
              || (!empty($course_progress_available) && !empty($course_completion['is_complete'])); ?>
            <div id="legacy-course-exams-locked" class="<?=$legacy_exams_unlocked ? 'd-none' : ''?>">
              <div class="alert alert-info mb-3">
                Finish all lessons and submit all assigned homework before taking the final exam.
              </div>
            </div>
            <div id="legacy-course-exams-unlocked" class="<?=$legacy_exams_unlocked ? '' : 'd-none'?>">
              <?php foreach ($course_exams as $course_exam): ?>
                <a class="btn btn-primary rounded-pill me-2 mb-2" href="<?=ROOT?>/exam/take/<?=esc($course_exam['id'])?>">
                  Take final exam: <?=esc($course_exam['title'])?>
                </a>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
          <?php if (!empty($skill_course_exams)): ?>
            <?php $skill_exams_unlocked = !empty($course_progress_available)
              && !empty($course_completion['is_complete']); ?>
            <div id="skill-course-exams-locked" class="<?=$skill_exams_unlocked ? 'd-none' : ''?>">
              <div class="alert alert-info mb-3">
                <?=!empty($course_progress_available)
                  ? 'Finish all lessons and submit all assigned homework before taking the final exam.'
                  : 'The course completion tracker is not ready yet; the final exam remains locked.'?>
              </div>
            </div>
            <div id="skill-course-exams-unlocked" class="<?=$skill_exams_unlocked ? '' : 'd-none'?>">
              <?php foreach ($skill_course_exams as $course_exam): ?>
                <?=renderQuizCtaLink((object)$course_exam)?>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>
      </div>
    <?php endif; ?>
  </section>
</main>

<script>
  (function() {
    const video = document.getElementById('course-video');
    const audio = document.getElementById('course-audio');
    const pdf = document.getElementById('course-pdf');
    const fileLink = document.getElementById('course-file-link');
    const article = document.getElementById('course-article');
    const title = document.getElementById('selected-lesson-title');
    const type = document.getElementById('selected-lesson-type');
    const description = document.getElementById('selected-lesson-description');
    const homework = document.getElementById('selected-lesson-homework');
    const additionalMaterials = document.getElementById('selected-lesson-materials');
    const videoSource = document.getElementById('course-video-source');
    const audioSource = document.getElementById('course-audio-source');
    const completionButton = document.getElementById('mark-lesson-complete');
    const completionStatus = document.getElementById('lesson-completion-status');
    const progressCard = document.getElementById('course-progress');
    let selectedLessonId = 0;

    function setCompletionState(isComplete) {
      if (!completionButton) {
        return;
      }
      completionButton.disabled = !selectedLessonId || isComplete;
      completionButton.textContent = isComplete ? 'Lesson completed' : 'Mark lesson complete';
    }

    if (completionButton) {
      completionButton.addEventListener('click', async function() {
        if (!selectedLessonId || completionButton.disabled) {
          return;
        }
        completionButton.disabled = true;
        completionStatus.textContent = 'Saving lesson progress...';
        completionStatus.className = 'small text-muted mt-2';

        const body = new URLSearchParams({
          csrf_token: <?=json_encode((string)($progress_csrf_token ?? ''), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT)?>,
          course_id: <?=json_encode((int)$course->id)?>,
          lesson_id: String(selectedLessonId)
        });

        try {
          const response = await fetch(<?=json_encode(ROOT . '/api/course-progress/complete', JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT)?>, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8'},
            body: body.toString()
          });
          const result = await response.json();
          if (!response.ok || !result.success || !result.summary) {
            throw new Error(result.message || 'Could not save lesson progress.');
          }

          const lessonButton = document.querySelector('.course-lesson-select[data-lesson-id="' + selectedLessonId + '"]');
          if (lessonButton) {
            lessonButton.dataset.completed = '1';
          }
          setCompletionState(true);
          completionStatus.textContent = 'Lesson marked complete.';
          completionStatus.className = 'small text-success mt-2';

          const summary = result.summary;
          if (progressCard) {
            progressCard.dataset.complete = summary.is_complete ? '1' : '0';
            document.getElementById('course-progress-count').textContent =
              'Lessons: ' + summary.lessons_completed + ' / ' + summary.lessons_total + ' complete'
              + ' · Homework: ' + summary.homework_completed + ' / ' + summary.homework_total + ' submitted';
            const progress = progressCard.querySelector('.progress');
            const progressBar = document.getElementById('course-progress-bar');
            const totalLessons = Math.max(1, Number(summary.lessons_total) || 0);
            progress.setAttribute('aria-valuemax', String(totalLessons));
            progress.setAttribute('aria-valuenow', String(summary.lessons_completed));
            progressBar.style.width = (summary.lessons_total
              ? Math.min(100, Math.round(100 * summary.lessons_completed / summary.lessons_total))
              : 0) + '%';
          }
          if (summary.is_complete) {
            ['legacy', 'skill'].forEach(function(type) {
              const lockedExams = document.getElementById(type + '-course-exams-locked');
              const unlockedExams = document.getElementById(type + '-course-exams-unlocked');
              if (lockedExams) {
                lockedExams.classList.add('d-none');
              }
              if (unlockedExams) {
                unlockedExams.classList.remove('d-none');
              }
            });
          }
        } catch (error) {
          completionStatus.textContent = error.message || 'Could not save lesson progress. Try again.';
          completionStatus.className = 'small text-danger mt-2';
          setCompletionState(false);
        }
      });
    }

    document.querySelectorAll('.course-lesson-select').forEach(function(button) {
      button.addEventListener('click', function() {
        selectedLessonId = Number(button.dataset.lessonId) || 0;
        setCompletionState(button.dataset.completed === '1');
        if (completionStatus) {
          completionStatus.textContent = '';
        }
        const format = button.dataset.format;
        const fileUrl = button.dataset.file || '';
        const extension = fileUrl.split('.').pop().toLowerCase();

        video.pause();
        audio.pause();
        video.hidden = true;
        audio.hidden = true;
        pdf.hidden = true;
        pdf.removeAttribute('src');
        fileLink.hidden = true;
        fileLink.removeAttribute('href');
        article.hidden = true;
        article.replaceChildren();
        additionalMaterials.replaceChildren();
        title.textContent = button.dataset.title || 'Selected lesson';
        type.textContent = button.dataset.type || '';
        description.textContent = button.dataset.description || '';
        homework.replaceChildren();

        let homeworkLinks = [];
        try {
          homeworkLinks = JSON.parse(button.dataset.homeworkLinks || '[]');
        } catch (error) {
          console.error('Could not read lesson homework links.', error);
        }
        homeworkLinks.forEach(function(link) {
          const anchor = document.createElement('a');
          anchor.className = 'btn btn-primary rounded-pill me-2 mb-2';
          anchor.href = link.url || '<?=ROOT?>/exam/take/' + encodeURIComponent(link.id);
          anchor.textContent = 'Homework (Optional): ' + link.title;
          if (link.curriculum_track) {
            const badge = document.createElement('span');
            badge.className = 'badge rounded-pill text-bg-light ms-1';
            badge.textContent = link.curriculum_track.replace(/_/g, ' ');
            anchor.appendChild(badge);
          }
          if (link.url) {
            const optionalBadge = document.createElement('span');
            optionalBadge.className = 'badge rounded-pill text-bg-light ms-1';
            optionalBadge.textContent = 'Optional';
            anchor.appendChild(optionalBadge);
          }
          homework.appendChild(anchor);
        });

        let materials = [];
        try {
          materials = JSON.parse(button.dataset.materials || '[]');
        } catch (error) {
          console.error('Could not read lesson materials.', error);
        }
        materials.forEach(function(material) {
          const item = document.createElement('div');
          item.className = 'border-top mt-3 pt-3';
          const heading = document.createElement('h6');
          heading.textContent = material.title || 'Lesson material';
          item.appendChild(heading);

          if (material.type === 'video' && material.file) {
            const player = document.createElement('video');
            player.className = 'w-100';
            player.controls = true;
            player.preload = 'metadata';
            const source = document.createElement('source');
            source.src = material.file;
            source.type = {
              mp4: 'video/mp4',
              webm: 'video/webm',
              ogv: 'video/ogg'
            }[material.extension] || '';
            player.appendChild(source);
            item.appendChild(player);
          } else if (material.type === 'audio' && material.file) {
            const player = document.createElement('audio');
            player.className = 'w-100';
            player.controls = true;
            player.preload = 'metadata';
            const source = document.createElement('source');
            source.src = material.file;
            source.type = {
              mp3: 'audio/mpeg',
              m4a: 'audio/mp4',
              wav: 'audio/wav',
              ogg: 'audio/ogg',
              oga: 'audio/ogg'
            }[material.extension] || '';
            player.appendChild(source);
            item.appendChild(player);
          } else if (material.type === 'pdf' && material.file) {
            const link = document.createElement('a');
            link.className = 'btn btn-sm btn-outline-primary';
            link.href = material.file;
            link.target = '_blank';
            link.rel = 'noopener';
            link.textContent = 'View or download PDF';
            item.appendChild(link);
          } else if (material.type === 'presentation' && material.file) {
            const link = document.createElement('a');
            link.className = 'btn btn-sm btn-outline-primary';
            link.href = material.file;
            link.textContent = 'Download presentation';
            item.appendChild(link);
          } else if (material.type === 'link' && material.url) {
            const link = document.createElement('a');
            link.className = 'btn btn-sm btn-outline-primary';
            link.href = material.url;
            link.target = '_blank';
            link.rel = 'noopener noreferrer';
            link.textContent = 'Open website';
            item.appendChild(link);
          } else if (material.type === 'quiz' && material.quiz_id) {
            const link = document.createElement('a');
            link.className = 'btn btn-sm btn-outline-primary';
            link.href = '<?=ROOT?>/exam/take/' + encodeURIComponent(material.quiz_id);
            link.textContent = 'Take course exam';
            item.appendChild(link);
          } else if (material.type === 'article' && material.article) {
            const content = document.createElement('div');
            content.className = 'course-lesson-article';
            content.innerHTML = material.article;
            item.appendChild(content);
          }
          additionalMaterials.appendChild(item);
        });

        if (format === 'video' && fileUrl) {
          videoSource.src = fileUrl;
          videoSource.type = {
            mp4: 'video/mp4',
            webm: 'video/webm',
            ogv: 'video/ogg'
          }[extension] || '';
          video.hidden = false;
          video.load();
        } else if (format === 'audio' && fileUrl) {
          audioSource.src = fileUrl;
          audioSource.type = {
            mp3: 'audio/mpeg',
            m4a: 'audio/mp4',
            wav: 'audio/wav',
            ogg: 'audio/ogg',
            oga: 'audio/ogg'
          }[extension] || '';
          audio.hidden = false;
          audio.load();
        } else if (format === 'article') {
          if (button.dataset.article) {
            article.innerHTML = button.dataset.article;
          } else {
            article.textContent = button.dataset.articleText || '';
          }
          article.hidden = false;
        } else if (format === 'pdf' && fileUrl) {
          pdf.src = fileUrl;
          pdf.hidden = false;
          fileLink.href = fileUrl;
          fileLink.hidden = false;
        } else if (fileUrl) {
          fileLink.href = fileUrl;
          fileLink.hidden = false;
        }
      });
    });
  })();
</script>

<?php $this->view('partials/private.footer',$data) ?>
