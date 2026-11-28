<?php $this->view('partials/public.header', $data) ?>
<?php $this->view('partials/public.navbar', $data) ?>

<main class="main">
  <section class="section light-background py-5">
    <div class="container">
      <header class="mb-4">
        <p class="text-uppercase text-primary fw-semibold mb-2">IELTS English Tips</p>
        <h1>Choose an assessment</h1>
        <p class="lead mb-0">Try a short assessment before choosing a course.</p>
        <?php if (!empty($course_slug)): ?>
          <p class="text-muted mt-2">You came from the <?=esc($course_slug === 'headway-curriculum' ? 'Headway' : 'IELTS')?> course.</p>
        <?php endif; ?>
      </header>

      <div class="row g-4">
        <div class="col-md-6">
          <article class="card h-100 shadow-sm border-0">
            <div class="card-body p-4 d-flex flex-column">
              <span class="badge text-bg-primary align-self-start mb-3">4 skills</span>
              <h2 class="h3">IELTS Assessment</h2>
              <p class="text-muted">Complete Listening, Reading, Writing and Speaking. Choose which skill to start with; the other three follow in sequence.</p>
              <p class="small text-muted">Each skill has a maximum time of 15 minutes.</p>
              <a class="btn btn-primary rounded-pill mt-auto align-self-start" href="<?=ROOT?>/assessment/ielts">Try IELTS Assessment</a>
            </div>
          </article>
        </div>
        <div class="col-md-6">
          <article class="card h-100 shadow-sm border-0">
            <div class="card-body p-4 d-flex flex-column">
              <span class="badge text-bg-secondary align-self-start mb-3">Coming soon</span>
              <h2 class="h3">Headway Assessment</h2>
              <p class="text-muted">The Headway assessment will be available when its test material is ready.</p>
              <button type="button" class="btn btn-outline-secondary rounded-pill mt-auto align-self-start" disabled>Coming Soon</button>
            </div>
          </article>
        </div>
      </div>
    </div>
  </section>
</main>

<?php $this->view('partials/public.footer', $data) ?>
