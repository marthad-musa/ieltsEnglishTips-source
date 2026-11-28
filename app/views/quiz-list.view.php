<?php $this->view('partials/public.header', $data); ?>
<?php $this->view('partials/public.navbar', $data); ?>

<main class="main" id="main">
  <section class="section py-5">
    <div class="container">
      <div class="section-title">
        <h2>Quick practice</h2>
        <p>Try a short quiz and check your skills.</p>
      </div>

      <?php if (!empty($error)): ?>
        <div class="alert alert-info" role="status"><?= htmlspecialchars((string)$error, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></div>
      <?php elseif (!empty($quizzes)): ?>
        <div class="row gy-4">
          <?php foreach ($quizzes as $quiz): ?>
            <?php $quizCta = renderQuizCtaLink($quiz); ?>
            <div class="col-md-6 col-lg-4">
              <article class="card h-100 shadow-sm">
                <div class="card-body d-flex flex-column">
                  <h3 class="h5 card-title"><?= htmlspecialchars((string)($quiz->title ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></h3>
                  <?php if (!empty($quiz->instructions)): ?>
                    <p class="card-text"><?= nl2br(htmlspecialchars((string)$quiz->instructions, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')) ?></p>
                  <?php endif; ?>
                  <p class="small text-muted mb-3">
                    <?= (int)($quiz->duration_minutes ?? 0) ?> minutes
                  </p>
                  <div class="mt-auto"><?= $quizCta ?></div>
                </div>
              </article>
            </div>
          <?php endforeach; ?>
        </div>
      <?php else: ?>
        <div class="alert alert-info" role="status">There are no public practice quizzes available yet.</div>
      <?php endif; ?>
    </div>
  </section>
</main>

<?php $this->view('partials/public.footer', $data); ?>
