<?php $this->view('partials/private.header',$data) ?>
<?php $this->view('partials/private.nav',$data) ?>
<?php
$escape = function ($value) {
  return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};
$dashboardTables = [
  'Courses' => $data['dashboard_courses'] ?? [],
  'Quizzes' => $data['dashboard_quizzes'] ?? [],
  'Users' => $data['dashboard_users'] ?? [],
];
$formatDashboardDate = function ($value) {
  $timestamp = is_string($value) && $value !== '' ? strtotime($value) : false;
  return $timestamp === false ? '-' : date('M j, Y H:i', $timestamp);
};
?>

<!-- ---------| Main |--------- -->
<main id="main" class="main">

  <!-- ---------| Page Title |--------- -->
  <div class="pagetitle">
    <h1 class=""><?=$data['title']?></h1>
    <nav>
      <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="<?=ROOT?>">Home</a></li>
        <li class="breadcrumb-item active"><?=$data['title']?></li>
      </ol>
    </nav>
  </div>
  <!-- -------| ./Page Title\. |------- -->
  
  <!-- ---------| Main Content |--------- -->
  <?php if ($uid->role_id == 3): ?>
    <section class="section dashboard">
      <!-- TOP side columns -->
      <div class="col-lg-12">
        <div class="row">

          <!-- Courses Card -->
          <div class="col-xxl-3 col-lg-3">
            <div class="card info-card sales-card">

              <div class="card-body">
                <h5 class="card-title">Courses</h5>

                <div class="d-flex align-items-center">
                  <div class="card-icon rounded-circle d-flex align-items-center justify-content-center">
                    <i class="bi bi-mortarboard"></i>
                  </div>
                  <div class="ps-3">
                    <h6><?=count($courses) ?: '0 <sub>Empty</sub>'?></h6>
                  </div>
                </div>
              </div>

            </div>
          </div>
          <!-- End Courses Card -->

          <!-- Tests Card -->
          <div class="col-xxl-3 col-lg-3">
            <div class="card info-card revenue-card">

              <div class="card-body">
                <h5 class="card-title">Quizzes</h5>

                <div class="d-flex align-items-center">
                  <div class="card-icon rounded-circle d-flex align-items-center justify-content-center">
                    <i class="fa fa-circle-question"></i>
                  </div>
                  <div class="ps-3">
                    <h6><?=count($exams) ?: '0 <sub>Empty</sub>'?></h6>
                  </div>
                </div>
              </div>

            </div>
          </div>
          <!-- End Tests Card -->

          <!-- teachers Card -->
          <div class="col-xxl-3 col-lg-3">

            <div class="card info-card customers-card">

              <div class="card-body">
                <h5 class="card-title">Teachers</h5>

                <div class="d-flex align-items-center">
                  <div class="card-icon rounded-circle d-flex align-items-center justify-content-center">
                    <i class="bi bi-people"></i>
                  </div>
                  <div class="ps-3">
                    <h6><?=count($teachers) ?: '0 <sub>Empty</sub>'?></h6>
                  </div>
                </div>

              </div>
            </div>

          </div>
          <!-- End Teachers Card -->

          <!-- Students Card -->
          <div class="col-xxl-3 col-lg-3">

            <div class="card info-card customers-card">

              <div class="card-body">
                <h5 class="card-title">Students</h5>

                <div class="d-flex align-items-center">
                  <div class="card-icon rounded-circle d-flex align-items-center justify-content-center">
                    <i class="bi bi-people"></i>
                  </div>
                  <div class="ps-3">
                    <h6><?=count($students) ?: '0 <sub>Empty</sub>'?></h6>
                  </div>
                </div>

              </div>
            </div>

          </div>
          <!-- End Students Card -->

        </div>
      </div>
      <!-- End TOP side columns -->
      <?php if (!empty($data['dashboard_data_error'])): ?>
        <div class="alert alert-warning" role="status"><?=$escape($data['dashboard_data_error'])?></div>
      <?php endif; ?>

      <div class="row">
        
        <!-- Left side columns -->
        <div class="col-lg-8">
          <?php foreach ($dashboardTables as $tableTitle => $records): ?>
            <div class="card recent-sales overflow-auto mb-4">
              <div class="card-body">
                <h5 class="card-title"><?=$escape($tableTitle)?></h5>
                <table class="table table-borderless">
                  <thead>
                    <tr>
                      <th scope="col">ID</th>
                      <th scope="col">Name</th>
                      <?php if ($tableTitle === 'Users'): ?>
                        <th scope="col">Role</th>
                      <?php endif; ?>
                      <th scope="col">Create date</th>
                      <th scope="col">Status</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php if (empty($records)): ?>
                      <tr><td colspan="<?=$tableTitle === 'Users' ? '5' : '4'?>" class="text-center text-muted">No records found.</td></tr>
                    <?php else: ?>
                      <?php foreach (array_reverse($records) as $record): ?>
                        <?php $displayId = $tableTitle === 'Quizzes'
                          ? (string)($record->source ?? 'Quiz') . ' #' . (string)($record->id ?? '')
                          : (string)($record->id ?? ''); ?>
                        <tr>
                          <th scope="row"><?=$escape($displayId)?></th>
                          <td><?=$escape($record->name ?? '')?></td>
                          <?php if ($tableTitle === 'Users'): ?>
                            <td><?=$escape($record->status ?? 'Unknown')?></td>
                          <?php endif; ?>
                          <td><?=$escape($formatDashboardDate($record->created_at ?? null))?></td>
                          <td><span class="badge <?=$escape($record->status_class ?? 'bg-secondary')?>"><?=$escape($record->status ?? 'Unknown')?></span></td>
                        </tr>
                      <?php endforeach; ?>
                    <?php endif; ?>
                  </tbody>
                </table>
                <?php if ($tableTitle === 'Quizzes' && array_key_exists('quiz_schema_ready', $data) && !$data['quiz_schema_ready']): ?>
                  <p class="small text-warning mb-0">New quiz builder table is unavailable. Apply the skill quizzes migration to include those quizzes.</p>
                <?php endif; ?>
              </div>
            </div>
          <?php endforeach; ?>
          <!-- End Row -->
        </div>
        <!-- End Left side columns -->

        <!-- Right side columns -->
        <div class="col-lg-4">

          <!-- Recent Events -->
          <div class="card">
            <div class="filter">
              <a class="icon" href="#" data-bs-toggle="dropdown"><i class="bi bi-three-dots"></i></a>
              <ul class="dropdown-menu dropdown-menu-end dropdown-menu-arrow">
                <li class="dropdown-header text-start">
                  <h6>Filter</h6>
                </li>

                <li><a class="dropdown-item" href="#">Today</a></li>
                <li><a class="dropdown-item" href="#">This Month</a></li>
                <li><a class="dropdown-item" href="#">This Year</a></li>
              </ul>
            </div>

            <div class="card-body">
              <h5 class="card-title">Recent Events</h5>

              <div class="activity">
                <?php if (empty($data['activity_log_ready'])): ?>
                  <div class="alert alert-warning mb-0">
                    Apply <code>database/migrations/20261207_create_admin_activity_log.sql</code> to enable persistent creation events.
                  </div>
                <?php elseif (empty($data['dashboard_activity'])): ?>
                  <p class="text-muted mb-0">No creation events recorded yet.</p>
                <?php else: ?>
                  <?php foreach ($data['dashboard_activity'] as $event): ?>
                    <?php
                      $eventType = (string)($event->entity_type ?? '');
                      $eventClass = $eventType === 'Course'
                        ? 'text-primary'
                        : ($eventType === 'Quiz' ? 'text-info' : 'text-success');
                    ?>
                    <div class="activity-item d-flex">
                      <div class="activite-label"><?=$escape($formatDashboardDate($event->created_at ?? null))?></div>
                      <i class="bi bi-circle-fill activity-badge <?=$escape($eventClass)?> align-self-start"></i>
                      <div class="activity-content">
                        <?php $eventBadgeClass = $eventType === 'Course'
                          ? 'text-bg-primary'
                          : ($eventType === 'Quiz' ? 'text-bg-info' : 'text-bg-success'); ?>
                        <span class="badge <?=$eventBadgeClass?>"><?=$escape($eventType)?></span>
                        <span class="badge text-bg-success"><?=$escape($event->status ?? 'Created')?></span>
                        <span class="fw-bold text-dark"><?=$escape($event->entity_name ?? '')?></span>
                        <span class="small text-muted">#<?=$escape($event->entity_id ?? '')?></span>
                      </div>
                    </div>
                  <?php endforeach; ?>
                <?php endif; ?>
              </div>

            </div>
          </div><!-- End Recent Events -->

        </div><!-- End Right side columns -->

      </div>
    </section>
  <?php elseif ($uid->role_id == 2): ?>
    <div class="alert alert-dark"><?=ucfirst($uid->role_name)?> Nothing to show</div>
  <?php elseif ($uid->role_id == 1): ?>
    <div class="alert alert-info"><?=ucfirst($uid->role_name)?> Nothing to show</div>
  <?php endif; ?>
  <!-- -------| ./Main Content\. |------- -->

</main>
<!-- -------| ./Main\. |------- -->

<?php $this->view('partials/private.footer',$data) ?>
