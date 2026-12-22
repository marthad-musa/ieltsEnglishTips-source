<?php $this->view('partials/private.header',$data) ?>
<?php $this->view('partials/private.nav',$data) ?>

  <style>
    .tabs-holder {
      display: flex;
      margin-top: 10px;
      margin-bottom: 10px;
      justify-content: center;
      text-align: center;
      flex-wrap: wrap;
    }

    .my-tab {
      flex: 1;
      border-bottom: 2px solid #e2e2e2ff;
      padding-top: 10px;
      padding-bottom: 10px;
      cursor: pointer;
      user-select: none;
      min-width: 150px;
    }

    .my-tab:hover {
      color: #4154f1;
      transition: smooth;
    }

    .active-tab {
      color: #4154f1;
      border-bottom: 2px solid #4154f1;
    }

    .hide {
      display: none;
    }

    .loader {
      position: relative;
      width: 200px;
      height: 150px;
      left: 50%;
      top: 50%;
      transform: translateX(-50%);
      opacity: 0.9;
      user-select: none;
    }

  </style>

  <!-- ---------| Course Details Modal |--------- -->
  <div class="modal fade" id="detailsModal" tabindex="-1">
    <div class="modal-dialog modal-sm">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title">Course Details</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <div class="pricing-card">
            <!-- <img src="<?=ROOT?>/assets/img/course-1.png" class="w-50" alt=""> -->
            <span class="h5">$199/course</span>
          
            <div class="course-features">
              <div class="feature"><i class="bi bi-clock"></i> <span>40 hours of content</span></div>
              <div class="feature"><i class="bi bi-trophy"></i> <span>Certificate of completion</span></div>
              <div class="feature"><i class="bi bi-phone"></i> <span>Mobile and desktop access</span></div>
              <div class="feature"><i class="bi bi-infinity"></i> <span>Lifetime access</span></div>
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <span class="datte">2026/07/03</span>
        </div>
      </div>
    </div>
  </div>
  <!-- -------| ./Course Details Modal\. |------- -->

  <div style="display:none"><?php csrf() ?></div>

  <!-- ---------| MAIN |--------- -->
  <main id="main" class="main">
    <?php if ($action == 'add'): ?>
      <?php if ($uid->role_id == '3' || $uid->role_id == '2'): ?>
        <div class="pagetitle">
          <h1 class="fontClarity"><?=$data['title']?></h1>
          <nav>
            <ol class="breadcrumb">
              <li class="breadcrumb-item"><a href="<?=ROOT?>/">Home</a></li>
              <li class="breadcrumb-item"><a href="<?=ROOT?>/admin/dashboard">Dashboard</a></li>
              <li class="breadcrumb-item"><?=$data['title']?></li>
              <li class="breadcrumb-item active"><?=$data['action']?></li>
            </ol>
          </nav>
        </div><!-- End Page Title -->

        <section class="section dashboard">
          <div class="row">

            <!-- Left side columns -->
            <div class="row mb-5">

              <!-- Customers Card -->
              <div class="col-xxl-12 col-xl-12 row">

                <!-- ---------- New-Course ---------- -->
                <div class="card col-md-5 mx-auto">
                  <div class="card-body">
                    <h5 class="card-title fontClarity"><i class="bx bxs-video-plus fs-5"></i>&nbsp;<?=ucfirst($data['action'])?>&nbsp;Course</h5>

                    <!-- Form with No Lables -->
                    <form class="row g-3" method="post">
                      <div class="col-md-12">
                        <input type="text" name="title" value="<?=set_value('title')?>" class="form-control <?=!empty($errors['title']) ? 'border-danger' : '';?> fontClarity" placeholder="Course Title">
                        <!-- ---- COURSE Title Error ---- -->
                        <?php if(!empty($errors['title'])):?>
                          <small class="text-danger fontClarity"><?=$errors['title']?>.</small>
                        <?php endif;?>
                        <!-- -| ./COURSE Title Error\. |- -->
                      </div>
                      <div class="col-md-12">
                        <input type="text" name="primary_subject" value="<?=set_value('primary_subject')?>" class="form-control <?=!empty($errors['primary_subject']) ? 'border-danger' : '';?> fontClarity" placeholder="Primary subject e.g. Photography or Design">
                        <!-- ---- COURSE Primary-Subject Error ---- -->
                        <?php if(!empty($errors['primary_subject'])):?>
                          <small class="text-danger fontClarity"><?=$errors['primary_subject']?>.</small>
                        <?php endif;?>
                        <!-- -| ./COURSE Primary-Subject Error\. |- -->
                      </div>
                      <div class="col-md-12">
                        <select name="category_id" id="inputState" class="form-select <?=!empty($errors['category_id']) ? 'border-danger' : '';?> fontClarity">
                          <option value="" selected="" disabled>Course Category...</option>
                          <?php if(!empty($categories)): ?>
                            <?php foreach($categories as $cat): ?>
                              <option <?=set_select('category_id',$cat->id)?> value="<?=$cat->id?>"><?=esc($cat->category)?></option>
                            <?php endforeach; ?>
                          <?php endif; ?>
                        </select>
                        <!-- ---- COURSE Category_ID Error ---- -->
                        <?php if(!empty($errors['category_id'])):?>
                          <small class="text-danger fontClarity"><?=$errors['category_id']?>.</small>
                        <?php endif;?>
                        <!-- -| ./COURSE Category_ID Error\. |- -->
                      </div>
                      <div class="text-center fontClarity">
                        <button type="submit" class="btn btn-outline-primary "><i class="bx bx-save"></i> Save</button>
                        <a href="<?=ROOT?>/admin/courses">
                          <button type="button" class="mx-3 btn btn-secondary "><i class="bi bi-box-arrow-left"></i> Back</button>
                        </a>
                      </div>
                    </form>
                    <!-- End Form with No Lables -->
                  </div>
                  <!-- -| ./Card-Body\. |- -->
                </div>
                <!-- -------| ./New-Course\. |------- -->
              </div>
              <!-- End Customers Card -->
            </div>
            <!-- End Left side columns -->
          </div>
        </section>
      <?php else: ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
          <span class="fs-3 d-block my-2"><i class="bi bi-emoji-frown"></i> Oh, no! You're not allowed here!</span>
          <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
      <?php endif; ?>

    <?php elseif ($action == 'delete'): ?>
      <div class="pagetitle">
        <h1><?=$data['title']?></h1>
        <nav>
          <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="<?=ROOT?>/">Home</a></li>
            <li class="breadcrumb-item"><a href="<?=ROOT?>/admin/dashboard">Dashboard</a></li>
            <li class="breadcrumb-item"><?=$data['title']?></li>
            <li class="breadcrumb-item active"><?=$data['action']?></li>
            <li class="breadcrumb-item"><?=$data['id']?></li>
          </ol>
        </nav>
      </div>
      <!-- End Page Title -->

      <section class="section dashboard">
        <div class="row">

          <?php if ($uid->role_id == 3): ?>
            <!-- Left side columns -->
            <div class="row">

              <!-- Customers Card -->
              <div class="col-xxl-12 col-xl-12">

                <!-- -----| Delete Course Tabs |----- -->
                <div class="card col-md-8 mx-auto">
                  <div class="card-body">
                    <?php if (!empty($row)) :?>
                      <h5 class="card-title text-danger"><i class="bi bi-trash fs-5"></i> Are you sure you want to&nbsp;<?=$data['action']?>&nbsp;this record&quest;</h5>
                      <form method="POST">
                        <div class="mt-3 float-end fontClarity">
                          <button class="btn btn-outline-danger"><i class="bi bi-trash"></i> Delete</button>
                          <a href="<?=ROOT?>/admin/courses">
                            <button class="btn btn-secondary"><i class="bi bi-box-arrow-left"></i> Back</button>
                          </a>
                        </div>
                        <p class="">Course Title&colon;&nbsp;<span class="text-primary fs-5"><?=esc($row->title)?></span></p>
                        <p class="">Primary Subject&colon;&nbsp;<?=esc($row->primary_subject)?></p>
                        <p class="">Category&colon;&nbsp;<?=esc($row->category_row->category)?></p>
                        <p class="">Date created&colon;&nbsp;<?=get_date($row->date)?></p>
                      </form>
                    <?php else:?>
                      <div class="text-center fontClarity">
                        <h5 class="alert alert-danger"><i class="bi bi-emoji-frown"></i> Oh, no! Record not found.</h5>
                        <a href="<?=ROOT?>/admin/courses">
                          <button class="btn btn-secondary"><i class="bi bi-box-arrow-left"></i> Back</button>
                        </a>
                      </div>
                    <?php endif;?>
                  </div>
                </div>
                <!-- ---| ./Delete Course Tabs\. |--- -->

              </div>
              <!-- End Customers Card -->
            </div>
            <!-- End Left side columns -->
          <?php else: ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
              <span class="fs-3 d-block my-2"><i class="bi bi-emoji-frown"></i> Oh, no! You're not allowed here!</span>
              <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
          <?php endif; ?>

        </div>
        <!-- End Row -->
      </section>

    <?php elseif ($action == 'edit'): ?>
      <div class="pagetitle">
        <h1><?=$data['title']?></h1>
        <nav>
          <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="<?=ROOT?>/">Home</a></li>
            <li class="breadcrumb-item"><a href="<?=ROOT?>/admin/dashboard">Dashboard</a></li>
            <li class="breadcrumb-item"><?=$data['title']?></li>
            <li class="breadcrumb-item active"><?=$data['action']?></li>
            <li class="breadcrumb-item"><?=$data['id']?></li>
          </ol>
        </nav>
      </div>
      <!-- End Page Title -->

      <section class="section dashboard">
        <div class="row">

          <!-- Left side columns -->
          <div class="row">

            <!-- Customers Card -->
            <div class="col-xxl-12 col-xl-12">

              <!-- -----| Edit Course Tabs |----- -->
              <div class="card">
                <div class="card-body">
                  <?php if (!empty($row)) :?>
                    <div class="mt-3 float-end fontClarity">
                      <button onclick="save_content()" class="js-save-button btn btn-secondary disabled"><i class="ri-save-3-fill"></i> Save</button>
                      <a href="<?=ROOT?>/admin/courses">
                        <button class="btn btn-outline-secondary"><i class="bi bi-box-arrow-left"></i> Back</button>
                      </a>
                    </div>
                    <!-- <h5 class="card-title text-success"><i class="bx bx-pencil fs-5"></i>&nbsp;<?php //ucfirst($data['action'])?>&nbsp;Course &dash; <?=esc($row->title)?></h5> -->
                    <h5 class="card-title text-success"><i class="bx bx-pencil fs-5"></i>&nbsp;<?=esc($row->title)?></h5>

                    <!-- ---- Progress-Bar ---- -->
                    <div class="progress my-2 js-save-progress hide">
                      <div class="progress-bar progress-bar-video js-save-progress-inner" role="progressbar" style="width: 0%" aria-valuenow="0" aria-valuemin="0" aria-valuemax="100">0%</div>
                    </div>
                    <!-- -| ./Progress-Bar\. |- -->

                    <!-- ---- Tabs ---- -->
                    <div class="tabs-holder">
                      <div onclick="set_tab(this.id,this)" id="intended-learners" class="my-tab active-tab">Intended learners</div>
                      <div onclick="set_tab(this.id,this)" id="curriculum" class="my-tab">Curriculum</div>
                      <div onclick="set_tab(this.id,this)" id="course-landing-page" class="my-tab">Course landing page</div>
                      <div onclick="set_tab(this.id,this)" id="course-duration" class="my-tab">Course Duration</div>
                      <div onclick="set_tab(this.id,this)" id="course-messages" class="my-tab">Course messages</div>
                    </div>
                    <!-- -| ./Tabs\. |- -->

                    <!-- ---- Div-Tabs ---- -->
                    <div oninput="something_changed(event)" onchange="something_changed(event)" class="">
                      <div id="tabs-content">
                        <!-- ---- ./Loader\. ---- -->
                      </div>
                    </div>
                    <!-- -| ./Div-Tabs\. |- -->
                  <?php else:?>
                    <div class="text-center fontClarity">
                      <h5 class="alert alert-danger"><i class="bi bi-emoji-frown"></i> Oh, no! Record not found.</h5>
                      <a href="<?=ROOT?>/admin/courses">
                        <button class="btn btn-secondary"><i class="bi bi-box-arrow-left"></i> Back</button>
                      </a>
                    </div>
                  <?php endif;?>
                </div>
              </div>
              <!-- ---| ./Edit Course Tabs\. |--- -->

            </div>
            <!-- End Customers Card -->
          </div>
          <!-- End Left side columns -->
        </div>
      </section>

    <?php else: ?>
      <!-- ---------| Action=>'READ' |--------- -->
      <div class="pagetitle row">
        <div class="col-md-6">
          <h1 class=""><?=$data['title']?></h1>
          <nav>
            <ol class="breadcrumb">
              <li class="breadcrumb-item"><a href="<?=ROOT?>/">Home</a></li>
              <li class="breadcrumb-item"><a href="<?=ROOT?>/admin/dashboard">Dashboard</a></li>
              <li class="breadcrumb-item active"><?=$data['title']?></li>
            </ol>
          </nav>
        </div>
        <div class="col-md-6 w-50">
          <!-- ---- CHECK Page MESSAGES ---- -->
          <!-- <div class="<?=!message() ? 'd-none' : ''?> text-center my-4">
            <?php if(message()):?>
              <span class="alert alert-warning">
                <i class="bi bi-envelope-dash"></i>
                  <span class=""><?=message('',true)?></span>
              </span>
            <?php endif;?>
          </div> -->
          <!-- -| ./CHECK Page MESSAGES\. |- -->
        </div>
      </div>
      <!-- End Page Title -->

      <!-- ---- Approved Courses ---- -->
      <?php // if ($uid->role_id == '2' || $uid->role_id == '3'): ?>
      <?php if (in_array((int)$uid->role_id, [1, 2, 3], true)): ?>
        <div class="row">
          <?php if ($approved_courses): ?>
            <div class="col-md-12 row">
              <?php foreach ($approved_courses as $app_course): ?>
                <div class="card col-md-4 col-xl-3 mx-1">
                  <div class="card-header">
                    <img src="<?=get_image($app_course->course_image)?>" alt="<?=esc($app_course->title)?>" class="card-img-top">
                  </div>
                  <div class="card-body">
                    <h5 class="card-title" data-bs-toggle="modal" data-bs-target="#detailsModal">
                      <?=esc($app_course->title)?>
                      <span class="badge rounded-pill bg-secondary text-white"><?=esc($app_course->category_row->category)?></span>
                    </h5>
                    <p class="card-text"><?=esc($app_course->description)?></p>
                    <p class="card-text">Price: <?=esc($app_course->price_row->name)?> <sup><?=esc($app_course->currency_row->currency)?></sup></p>
                    <p class="card-text">Active students: <?=esc($app_course->active_enrollment_count)?> students</p>
                    <?php if ($app_course->course_duration !== null && $app_course->course_duration !== ''): ?>
                      <p class="card-text">Course length: <?=esc($app_course->course_duration)?> weeks</p>
                    <?php endif; ?>
                    <?php if ($app_course->course_timeline !== null && $app_course->course_timeline !== ''): ?>
                      <p class="card-text">Video/content time: <?=esc($app_course->course_timeline)?> hours</p>
                    <?php endif; ?>
                  </div>
                  <div class="card-footer">
                    <?php if (!empty($app_course->start_date)): ?>
                      <span class="date"><i class="bi bi-calendar2"></i> Starts: <?=get_date($app_course->start_date)?></span><br>
                    <?php endif; ?>
                    <?php if (!empty($app_course->end_date)): ?>
                      <span class="date"><i class="bi bi-calendar2-check"></i> Ends: <?=get_date($app_course->end_date)?></span><br>
                    <?php endif; ?>
                    <!-- <button class="btn btn-outline-primary m-1 float-end"><i class="bi bi-box-arrow-in-right"></i> Join now!</button> -->
                    <?php if (in_array((int)$uid->role_id, [2, 3], true)): ?>
                      <a href="<?=ROOT?>/admin/lessons" class="btn btn-outline-primary m-1 float-end">
                        <i class="bi bi-box-arrow-in-right"></i> Join now!
                      </a>
                    <?php elseif ((int)$uid->role_id === 1): ?>
                      <form method="post"
                            action="<?=ROOT?>/course_details/enroll/<?=esc($app_course->slug)?>"
                            class="d-inline">
                        <input type="hidden"
                              name="csrf_code"
                              value="<?=esc($_SESSION['csrf_code'] ?? '')?>">
                        <button type="submit" class="btn btn-outline-primary m-1 float-end">
                          <i class="bi bi-box-arrow-in-right"></i> Join now!
                        </button>
                      </form>
                    <?php endif; ?>
                  </div>
                </div>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>
      <?php endif; ?>
      <!-- -| ./Approved Courses\. |- -->

      <section class="section dashboard">
        <div class="row">

          <!-- Left side columns -->
          <div class="row">

            <!-- Courses View -->
            <div class="col-xxl-12 col-xl-12">

              <?php if ($uid->role_id == 1): ?>
                <!-- <div class="alert alert-danger alert-dismissible fade show" role="alert">
                  <span class="fs-3 d-block my-2">
                    <i class="bi bi-x-octagon"></i>
                    As a <?=esc(ucfirst($uid->role_name))?>&comma; you're not allowed here.
                  </span>
                  <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div> -->
              <?php elseif ($uid->role_id == 2): ?>
                <div class="card">
                  <div class="card-body">
                    <h5 class="card-title">
                      <i class="bi bi-mortarboard fs-5"></i> My <?=ucfirst($title)?> <span>| <?=esc(ucfirst($uid->role_name))?></span>
                      <a href="<?=ROOT?>/admin/courses/add" class="fontAlido">
                        <button class="btn btn-outline-primary float-end fontClarity"><i class="bx bxs-video-plus"></i> New Course</button>
                      </a>
                    </h5>

                    <!-- ---| Table with stripped rows |--- -->
                    <div class="card-body">
                      <table class="table table-border">
                        <thead>
                          <tr>
                            <th class="bg-light" scope="col">#</th>
                            <th class="bg-light" scope="col">Title</th>
                            <th class="bg-light" scope="col">Category</th>
                            <th class="bg-light" scope="col">Price</th>
                            <th class="bg-light" scope="col">Date</th>
                            <th class="bg-light" scope="col">Status</th>
                            <th class="bg-light" scope="col">Action</th>
                          </tr>
                        </thead>
                        <?php if(!empty($rows)):?>
                          <tbody>
                            <?php foreach($rows as $row):?>
                              <tr>
                                <th scope="row"><?=$row->id?></th>
                                <td>
                                  <span class="text-primary" data-bs-toggle="modal" data-bs-target="#detailsModal">
                                    <?=esc($row->title)?>
                                  </span>
                                </td>
                                <td><?=esc($row->category_row->category)?></td>
                                <td><?=esc($row->price_row->name.' '.$row->currency_row->currency)?></td>
                                <td><span class=""><?=get_date($row->start_date)?></span></td>
                                <td><span class="badge bg-<?=get_badge(course_status($row))?>"><?=course_status($row)?></span></td>
                                <td>
                                  <a href="<?=ROOT?>/admin/courses/edit/<?=$row->id?>">
                                    <i class="bx bx-pencil fs-5 text-success"></i> 
                                  </a>
                                  <a href="<?=ROOT?>/admin/courses/delete/<?=$row->id?>">
                                    <i class="bx bx-trash fs-5 text-danger"></i>
                                  </a>
                                  <form method="post" action="<?=ROOT?>/admin/courses/status/<?=$row->id?>" style="display:inline-block;margin-left:8px">
                                    <select
                                      name="status"
                                      class="form-select form-select-sm d-inline-block course-status-select"
                                      data-course-id="<?=esc($row->id)?>"
                                      data-current-status="<?=esc(course_status($row))?>"
                                      style="width:120px;display:inline-block"
                                    >
                                      <?php $current = course_status($row); $options = ['Created','Approved','Published','Pending','On Going','Finished','Rejected']; ?>
                                      <?php foreach($options as $opt): ?>
                                        <option <?=($current == $opt) ? 'selected' : ''?>><?=$opt?></option>
                                      <?php endforeach; ?>
                                    </select>
                                    <div class="course-status-update-status text-muted small mt-1"></div>
                                  </form>
                                </td>
                              </tr>
                            <?php endforeach;?>
                          </tbody>
                        <?php else:?>
                          <tbody>
                            <tr>
                              <td class="text-center text-danger" colspan="10">
                                <span class="fs-3 d-block my-2"><i class="bi bi-emoji-frown"></i> Oh, no! No record found.</span>
                                <a href="<?=ROOT?>/admin/courses">
                                  <button class="btn btn-secondary"><i class="bi bi-box-arrow-left"></i> Back</button>
                                </a>
                              </td>
                            </tr>
                          </tbody>
                        <?php endif;?>
                      </table>
                    </div>
                    <!-- -| ./Table with stripped rows\. |- -->

                  </div>
                </div>
              <?php elseif ($uid->role_id == 3): ?>
                <div class="card">
                  <div class="card-body">
                    <h5 class="card-title">
                      <i class="bi bi-mortarboard fs-5"></i> <?=ucfirst($title)?> <span>| <?=esc(ucfirst($uid->role_name))?></span>
                      <a href="<?=ROOT?>/admin/courses/add" class="fontAlido">
                        <button class="btn btn-outline-primary float-end fontClarity"><i class="bx bxs-video-plus"></i> New Course</button>
                      </a>
                    </h5>

                    <!-- ---| Table with stripped rows |--- -->
                    <div class="card-body">
                      <table class="table table-border">
                        <thead>
                          <tr>
                            <th class="bg-light" scope="col">#</th>
                            <th class="bg-light" scope="col">Title</th>
                            <th class="bg-light" scope="col">Category</th>
                            <th class="bg-light" scope="col">Price</th>
                            <th class="bg-light" scope="col">Date</th>
                            <th class="bg-light" scope="col">Status</th>
                            <th class="bg-light" scope="col">Action</th>
                          </tr>
                        </thead>
                        <?php if(!empty($rows)):?>
                          <tbody>
                            <?php foreach($rows as $row):?>
                              <tr>
                                <th scope="row"><?=$row->id?></th>
                                <td>
                                  <span class="text-primary" data-bs-toggle="modal" data-bs-target="#detailsModal">
                                    <?=esc($row->title)?>
                                  </span>
                                </td>
                                <td><?=esc($row->category_row->category)?></td>
                                <td><?=esc($row->price_row->name.' '.$row->currency_row->currency)?></td>
                                <td><span class=""><?=get_date($row->start_date)?></span></td>
                                <td><span class="badge bg-<?=get_badge(course_status($row))?>"><?=course_status($row)?></span></td>
                                <td>
                                  <a href="<?=ROOT?>/admin/courses/edit/<?=$row->id?>">
                                    <i class="bx bx-pencil fs-5 text-success"></i> 
                                  </a>
                                  <a href="<?=ROOT?>/admin/courses/delete/<?=$row->id?>">
                                    <i class="bx bx-trash fs-5 text-danger"></i>
                                  </a>
                                  <form method="post" action="<?=ROOT?>/admin/courses/status/<?=$row->id?>" style="display:inline-block;margin-left:8px">
                                    <select
                                      name="status"
                                      class="form-select form-select-sm d-inline-block course-status-select"
                                      data-course-id="<?=esc($row->id)?>"
                                      data-current-status="<?=esc(course_status($row))?>"
                                      style="width:120px;display:inline-block"
                                    >
                                      <?php $current = course_status($row); $options = ['Created','Approved','Published','Pending','On Going','Finished','Rejected']; ?>
                                      <?php foreach($options as $opt): ?>
                                        <option <?=($current == $opt) ? 'selected' : ''?>><?=$opt?></option>
                                      <?php endforeach; ?>
                                    </select>
                                    <div class="course-status-update-status text-muted small mt-1"></div>
                                  </form>
                                </td>
                              </tr>
                            <?php endforeach;?>
                          </tbody>
                        <?php else:?>
                          <tbody>
                            <tr>
                              <td class="text-center text-danger" colspan="10">
                                <span class="fs-3 d-block my-2"><i class="bi bi-emoji-frown"></i> Oh, no! No record found.</span>
                                <a href="<?=ROOT?>/admin/courses">
                                  <button class="btn btn-secondary"><i class="bi bi-box-arrow-left"></i> Back</button>
                                </a>
                              </td>
                            </tr>
                          </tbody>
                        <?php endif;?>
                      </table>
                    </div>
                    <!-- -| ./Table with stripped rows\. |- -->

                  </div>
                </div>
              <?php else: ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                  <span class="fs-3 d-block my-2">
                    <i class="bi bi-x-octagon"></i>
                    As a <?=esc(ucfirst($uid->role_name))?>&comma; You're not allowed here.
                  </span>
                  <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
              <?php endif; ?>
            </div>
            <!-- End Courses View -->
          </div>
          <!-- End Left side columns -->
        </div>
      </section>
      <!-- -------| ./Action=>'READ'\. |------- -->
    <?php endif; ?>
  </main>
  <!-- -------| ./MAIN\. |------- -->

  <!-- ---- SCRIPTS ---- -->
  <script>
    // Variables  ---------------
    var tab = sessionStorage.getItem("tab") ? sessionStorage.getItem("tab") : "intended-learners";
    var dirty = false;
    var dirtyLandingFields = {};
    var get_meta = true;
    // ------------|  ./Variables

    function show_tab(tab_name){
      var contentDiv = document.querySelector("#tabs-content");
      show_loader(contentDiv);

      /**
       * Private Code
       * *
       * ----------|Changing ACTIVE Tabs|----------
       */
      var div = document.querySelector("#"+tab_name);
      var children = div.parentNode.children;

      /** ---|Removing ACTIVE Feature|--- **/
      for (var i = 0; i < children.length; i++) {
        children[i].classList.remove("active-tab");
      }
      // ---| ./FOR() | Removing ACTIVE Feature

      div.classList.add("active-tab");

      /* -----|Load Tab Information|----- */
      send_data({
        tab_name:tab,
        data_type:"read",
      });
      /** -------| ./Changing ACTIVE Tabs\. |------- **/

      disable_save_button(false);
    }
    // ---| ./Show_Tab()

    function send_data(obj) {
      if (window.tinymce) {
        window.tinymce.triggerSave();
      }
      var myform = new FormData();
      for (key in obj){
        myform.append(key,obj[key]);
      }
      // ---| ./FOR()

      var ajax = new XMLHttpRequest();

      /**
       * ----------------
       * | Progress Bar |
       * ----------------
       */
      document.querySelector(".js-save-progress-inner").style.width = 0 + "%";
      document.querySelector(".js-save-progress-inner").innerHTML = 0 + "%";
      document.querySelector(".js-save-progress").classList.remove("hide");
      ajax.upload.addEventListener('progress',function(e){
        // ...| Calculate Pregress Precentage
        var percent = Math.round((e.loaded / e.total) * 100);
        document.querySelector(".js-save-progress-inner").style.width = percent + "%";
        document.querySelector(".js-save-progress-inner").innerHTML = percent + "%";
      });
      // ---| ./Progress Bar

      ajax.addEventListener('readystatechange',function(){
        if (ajax.readyState == 4){
          // ...| TRUE Block
          if (ajax.status == 200){
            // ...| TRUE Block | Success!
            // alert("Upload Complete!");
            document.querySelector(".js-save-progress").classList.add("hide");
            handle_result(ajax.responseText);
            // window.location.reload();
          } else {
            //  ...| FALSE Block | Error!
            alert("Oh, no! Error Occurred.");
          }
          // ---| ./IF/ELSE(AJAX.Status)
        }
        // ---| ./IF(AJAX.ReadyState)
      });
      
      ajax.open('post','',true);
      // ajax.open('post','');
      ajax.send(myform);
    }
    // ---| ./Send_Data()

    function handle_result(result) {
      // console.log(result);
      if (result.substr(0,2) == '{"') {
        // ...| TRUE Block
        var obj = JSON.parse(result);
        if (typeof obj == 'object') {
          // ...| TRUE Block
          if (obj.data_type == "save") {
            // ...| SAVE Block
            // alert(obj.data);

            /* -----|Clear All ERRORS|----- */
            var error_containers = document.querySelectorAll(".error");
            for (var i = 0; i < error_containers.length; i++) {
              error_containers[i].innerHTML = "";
            }
            /* ---| ./FOR(Error Containers)\. |--- */

            /* -----|Show Any Errors|----- */
            if (typeof obj.errors == 'object') {
              // ...| TRUE Block
              for (key in obj.errors) {
                document.querySelector(".error-"+key).innerHTML = obj.errors[key];
              }
              // ---| ./FOR(Object Keys)
            } else {
              // ...| FALSE Block
              disable_save_button(false);
              dirty = false;
              dirtyLandingFields = {};
              alert(obj.data);
              window.location.reload();
            }
            /* ---| ./IF/ELSE(OBJECT-Errors)\. |--- */
          } else 
          if (obj.data_type == "get-meta") {
            // ...| GET-Meta Block
            var obj_name = tab.replace("-","_");
            window[obj_name].handle_result(obj.data, obj.published_quizzes || []);
          }
          // ---|./IF/ELSE/IF(Data_type)
        }
        // ---| ./IF(OBJECT)
      } else {
        // ...| FALSE Block | LOAD TAB CONTENT
        var contentDiv = document.querySelector("#tabs-content");
        contentDiv.innerHTML = result;
        if (tab == "course-landing-page") {
          initialize_course_subcategory_options();
        }

        // -----| Do Stuff After TAB is Loaded |-----
        var obj_name = tab.replace("-","_");

        if (get_meta) {
          // ...| TRUE Block
          get_meta = false;
          if (window[obj_name] && typeof window[obj_name].get_meta == "function") {
            window[obj_name].get_meta(<?=$row->id?>);
          }
        }
        // ---| ./IF(Get_Meta)
      }
      // ---| ./IF/ELSE(SubString)
    }
    // ---| ./Handle_Result()

    function set_tab(tab_name){
      if (dirty) {
        // ...| TRUE Block | Ask User to SAVE when switching Tabs |-----
        if (!confirm("If you don\'t save, your changes will be lost. Save?")) {
          // ...| TRUE Block
          return;
        }
        // ---| ./IF(Confirm)
      }
      // ---| ./IF(Dirty=>'Change')

      get_meta = true;
      tab = tab_name;
      sessionStorage.setItem("tab", tab_name);

      dirty = false;
      dirtyLandingFields = {};
      show_tab(tab_name);
    }
    // ---| ./Set_Tab()

    function something_changed(e) {
      /** 
       * if an input was edited in a tab, we must locate it
       */
      dirty = tab;
      if (tab == "course-landing-page" && e.target && e.target.name) {
        dirtyLandingFields[e.target.name] = true;
      }
      disable_save_button(true);
    }
    // ---| ./Something_Changed()

    function initialize_course_subcategory_options() {
      var categorySelect = document.querySelector("#course-category-select");
      var subcategorySelect = document.querySelector("#course-subcategory-select");
      if (!categorySelect || !subcategorySelect) {
        return;
      }

      var categoryOption = categorySelect.options[categorySelect.selectedIndex];
      var categoryName = categoryOption ? (categoryOption.dataset.category || "").toLowerCase() : "";
      var isIelts = categoryName == "ielts preparation";
      var isEnglish = categoryName == "english course";
      var isIt = categoryName == "it & software";
      var hasSubcategories = isIelts || isEnglish;
      var selectedSubcategoryAllowed = false;

      Array.prototype.forEach.call(subcategorySelect.options, function(option) {
        if (!option.value) {
          option.hidden = false;
          return;
        }

        var subcategoryName = (option.dataset.subcategory || "").toLowerCase();
        var allowed = isIelts
          ? ["academic", "general training"].includes(subcategoryName)
          : (isEnglish
            ? ["beginner", "elementary", "pre-intermediate", "intermediate", "upper-intermediate", "advance"].includes(subcategoryName)
            : false);
        option.hidden = !allowed;
        option.disabled = !allowed;
        if (option.selected && allowed) {
          selectedSubcategoryAllowed = true;
        }
      });

      subcategorySelect.disabled = isIt || !hasSubcategories;
      subcategorySelect.options[0].textContent = isIt
        ? "No subcategory for IT & Software"
        : (hasSubcategories ? "Select a course subcategory" : "Choose a category first");

      if (!selectedSubcategoryAllowed) {
        subcategorySelect.value = "";
      }
    }

    function course_category_changed(select) {
      initialize_course_subcategory_options();
      dirtyLandingFields.category_id = true;
      dirtyLandingFields.sub_category_id = true;
      dirty = tab;
      disable_save_button(true);
    }

    function disable_save_button(status = false) {
      if (status) {
        // ...| TRUE Block
        document.querySelector(".js-save-button").classList.remove("disabled");
        document.querySelector(".js-save-button").classList.remove("btn-secondary");
        document.querySelector(".js-save-button").classList.add("btn-outline-success");
      } else {
        // ...| FALSE Block
        document.querySelector(".js-save-button").classList.add("disabled");
        document.querySelector(".js-save-button").classList.add("btn-secondary");
      }
      // ---| ./IF/ELSE(Status)
    }
    // ---| ./Disable_Save_Button()

    function show_loader(item) {
      item.innerHTML = '<img class="loader" src="<?=ROOT?>/assets/img/loading.gif">';
    }
    // ---| ./Show_Loader()

    /**
     * -----------------------
     * | Saving Tab Contents |
     * -----------------------
     */
    function save_content() {
      var content = document.querySelector("#tabs-content");
      var inputs = content.querySelectorAll("input,textarea,select");

      if (window.tinymce) {
        window.tinymce.triggerSave();
      }

      var obj = {};
      obj.data_type = "save";
      obj.tab_name = tab;

      if (tab == "course-landing-page") {
        obj.csrf_code = content.querySelector(".js-csrf_code").value;
        Object.keys(dirtyLandingFields).forEach(function(key) {
          var input = content.querySelector('[name="' + key + '"]');
          if (input) {
            obj[key] = input.value;
          }
        });
        content.querySelectorAll('[name^="promo_video_title["], [name^="promo_video_caption["]').forEach(function(input) {
          obj[input.name] = input.value;
        });
      } else {
        for (var i = 0; i < inputs.length; i++) {
          var key = inputs[i].name;
          obj[key] = inputs[i].type == 'checkbox'
            ? (inputs[i].checked ? '1' : '0')
            : inputs[i].value;

          if (inputs[i].type == 'file')
            obj[key] = inputs[i].files[0];

          if (inputs[i].getAttribute('unid'))
            obj['unid_'+key] = inputs[i].getAttribute('unid');
        }
      }
      // ---| ./FOR(Inputs)

      send_data(obj);
    }
    // ---| ./Save_Content()

    /* ------------| Add Image |------------ */
    var course_image_uploading = false;
    var ajax_course_image = null;

    function upload_course_image(file, input) {
      if (!file || !input) {
        return;
      }

      if(course_image_uploading) {
        // ...| TRUE Block
        alert('Please, wait while the other image uploads!');
        return;
      }
      // ---| ./IF(Course_Image_Uploading)

      // ------| Validating Extensions & Accepting IMAGE |------
      var allowed_types = ['jpg','jpeg','png'];
      var ext = file.name.split(".").pop();
      ext = ext.toLowerCase();

      if (!allowed_types.includes(ext)) {
        // ...| TRUE Block
        alert("Only these types are allowed: "+allowed_types.toString(","));
        return;
      }
      // ---| ./IF() | Validating Extensions & Accepting IMAGE\.

      var uploadForm = input.closest('form');
      var csrfInput = uploadForm ? uploadForm.querySelector('input[name="csrf_code"]') : null;
      if (!csrfInput || !csrfInput.value) {
        alert("The security token is missing. Refresh the course editor and try again.");
        input.value = '';
        return;
      }

      /* ----| Display Image Preview |---- */
      var img = document.querySelector(".js-image-upload-preview");
      var previousImageSrc = img.src;
      var link = URL.createObjectURL(file);
      img.src = link;
      /* --| ./Display Image Preview\. |-- */
      
      // ------| Begin Uploading |------
      course_image_uploading = true;

      document.querySelector(".js-image-upload-info").innerHTML = file.name;
      document.querySelector(".js-image-upload-info").classList.remove("hide");
      document.querySelector(".js-image-upload-input").classList.add("hide");
      document.querySelector(".js-image-upload-cancel-button").classList.remove("hide");
      document.querySelector(".js-image-upload-progress-container").classList.remove("hide");

      var myform = new FormData();
      ajax_course_image = new XMLHttpRequest();

      ajax_course_image.addEventListener('readystatechange',function(){
        if (ajax_course_image.readyState == 4){
          if (ajax_course_image.status === 0) {
            return;
          }

          var result;
          try {
            result = JSON.parse(ajax_course_image.responseText);
          } catch (error) {
            result = {success: false, message: "The server returned an invalid image upload response."};
          }

          if (ajax_course_image.status == 200 && result.success && result.image){
            img.src = result.image;
            dirty = tab;
            disable_save_button(true);
          } else {
            img.src = previousImageSrc;
            alert(result.message || "The course image could not be uploaded.");
          }
          URL.revokeObjectURL(link);

          course_image_uploading = false;
          document.querySelector(".js-image-upload-info").classList.add("hide");
          document.querySelector(".js-image-upload-input").classList.remove("hide");
          document.querySelector(".js-image-upload-cancel-button").classList.add("hide");
          document.querySelector(".js-image-upload-progress-container").classList.add("hide");
        }
        // ---| ./IF(AJAX.ReadyState)
      });

      ajax_course_image.addEventListener('error',function(){
        course_image_uploading = false;
        document.querySelector(".js-image-upload-info").classList.add("hide");
        document.querySelector(".js-image-upload-input").classList.remove("hide");
        document.querySelector(".js-image-upload-cancel-button").classList.add("hide");
        document.querySelector(".js-image-upload-progress-container").classList.add("hide");
        img.src = previousImageSrc;
        URL.revokeObjectURL(link);
        alert("Oh, NO! An error Occurred.");
      });

      ajax_course_image.addEventListener('abort',function(){
        course_image_uploading = false;
        document.querySelector(".js-image-upload-info").classList.add("hide");
        document.querySelector(".js-image-upload-input").classList.remove("hide");
        document.querySelector(".js-image-upload-cancel-button").classList.add("hide");
        document.querySelector(".js-image-upload-progress-container").classList.add("hide");
        img.src = previousImageSrc;
        URL.revokeObjectURL(link);
        alert("Upload aborted!");
      });

      ajax_course_image.upload.addEventListener('progress',function(e){
        // ...| Calculate Pregress Precentage
        var percent = Math.round((e.loaded / e.total) * 100);
        document.querySelector(".progress-bar-image").style.width = percent + "%";
        document.querySelector(".progress-bar-image").innerHTML = percent + "%";
      });

      myform.append('data_type','upload_course_image');
      myform.append('tab_name',tab);
      myform.append('image',file);
      myform.append('csrf_code',csrfInput.value);
      // ----| ./Uploading\. |----

      ajax_course_image.open('post','',true);
      ajax_course_image.send(myform);
    }
    // ---| ./Upload_Course_Image() | Add Image\.

    function ajax_course_image_cancel() {
      ajax_course_image.abort();
    }
    // ---| ./AJAX_Course_Image_Cancel()

    var course_hero_image_uploading = false;

    function upload_course_hero_image(file) {
      if (!file || course_hero_image_uploading) {
        return;
      }

      var extension = file.name.split(".").pop().toLowerCase();
      if (!["jpg", "jpeg", "png", "webp"].includes(extension)) {
        alert("Choose a JPG, PNG, or WebP image.");
        return;
      }

      course_hero_image_uploading = true;
      var form = new FormData();
      form.append("data_type", "upload_course_hero_image");
      form.append("tab_name", "course-landing-page");
      form.append("hero_image", file);
      form.append("csrf_code", document.querySelector(".js-csrf_code").value);

      var request = new XMLHttpRequest();
      var info = document.querySelector(".js-hero-image-upload-info");
      var input = document.querySelector(".js-hero-image-input");
      var progress = document.querySelector(".js-hero-image-progress");
      document.querySelector(".js-hero-image-progress-container").classList.remove("hide");
      info.textContent = file.name;
      info.classList.remove("hide");
      input.disabled = true;

      request.upload.addEventListener("progress", function(event) {
        if (event.lengthComputable) {
          var percent = Math.round((event.loaded / event.total) * 100);
          progress.style.width = percent + "%";
          progress.textContent = percent + "%";
        }
      });

      request.addEventListener("load", function() {
        course_hero_image_uploading = false;
        input.disabled = false;
        info.classList.add("hide");
        document.querySelector(".js-hero-image-progress-container").classList.add("hide");

        var result;
        try {
          result = JSON.parse(request.responseText);
        } catch (error) {
          alert("The hero image upload returned an invalid response.");
          return;
        }

        if (request.status < 200 || request.status >= 300 || !result.success) {
          alert(result.message || "Hero image upload failed.");
          return;
        }

        document.querySelector(".js-hero-image-preview").src = result.image;
        progress.style.width = "0%";
        progress.textContent = "0%";
        input.value = "";
        alert(result.message);
      });

      request.addEventListener("error", function() {
        course_hero_image_uploading = false;
        input.disabled = false;
        info.classList.add("hide");
        document.querySelector(".js-hero-image-progress-container").classList.add("hide");
        alert("Hero image upload failed because of a network error.");
      });

      request.open("POST", "");
      request.send(form);
    }

    /* ------------| Add Video |------------ */
    var course_video_uploading = false;
    var ajax_course_video = null;

    function upload_course_video(file) {
      if(course_video_uploading) {
        // ...| TRUE Block
        alert('Please, wait while the other video uploads!');
        return;
      }
      // ---| ./IF(Course_Video_Uploading)

      // ------| Validating Extensions & Accepting VIDEO |------
      var allowed_types = ['mp4'];
      var ext = file.name.split(".").pop();
      ext = ext.toLowerCase();

      if (!allowed_types.includes(ext)) {
        // ...| TRUE Block
        alert("Only this type is allowed: "+allowed_types.toString(","));
        return;
      } // ---| ./IF()
      // ----| ./Validating Extensions & Accepting VIDEO\. |----

      /* ----| Display Video Preview |---- */
      var vdo = document.querySelector(".js-video-upload-preview");
      var link = URL.createObjectURL(file);
      vdo.src = link;
      /* --| ./Display Video Preview\. |-- */
      
      // ------| Begin Uploading |------
      course_video_uploading = true;

      document.querySelector(".js-video-upload-info").innerHTML = file.name;
      document.querySelector(".js-video-upload-info").classList.remove("hide");
      document.querySelector(".js-video-upload-input").classList.add("hide");
      document.querySelector(".js-video-upload-cancel-button").classList.remove("hide");
      document.querySelector(".js-video-upload-progress-container").classList.remove("hide");

      var myform = new FormData();
      ajax_course_video = new XMLHttpRequest();

      ajax_course_video.addEventListener('readystatechange',function(){
        if (ajax_course_video.readyState == 4){
          // ...| TRUE Block
          if (ajax_course_video.status == 200){
            // ...| TRUE Block | Success!
            // alert("Upload Complete!");
            // window.location.reload();
            // alert(ajax_course_video.responseText);
          }
          // ---| ./IF(AJAX.Status)

          course_video_uploading = false;
          document.querySelector(".js-video-upload-info").classList.add("hide");
          document.querySelector(".js-video-upload-input").classList.remove("hide");
          document.querySelector(".js-video-upload-cancel-button").classList.add("hide");
          document.querySelector(".js-video-upload-progress-container").classList.add("hide");
        }
        // ---| ./IF(AJAX.ReadyState)
      });

      ajax_course_video.addEventListener('error',function(){
        course_video_uploading = false;
        document.querySelector(".js-video-upload-info").classList.add("hide");
        document.querySelector(".js-video-upload-input").classList.remove("hide");
        document.querySelector(".js-video-upload-cancel-button").classList.add("hide");
        document.querySelector(".js-video-upload-progress-container").classList.add("hide");
        alert("Oh, NO! An error Occurred.");
      });

      ajax_course_video.addEventListener('abort',function(){
        course_video_uploading = false;
        document.querySelector(".js-video-upload-info").classList.add("hide");
        document.querySelector(".js-video-upload-input").classList.remove("hide");
        document.querySelector(".js-video-upload-cancel-button").classList.add("hide");
        document.querySelector(".js-video-upload-progress-container").classList.add("hide");
        alert("Upload aborted!");
      });

      ajax_course_video.upload.addEventListener('progress',function(e){
        // ...| Calculate Pregress Precentage
        var percent = Math.round((e.loaded / e.total) * 100);
        document.querySelector(".progress-bar-video").style.width = percent + "%";
        document.querySelector(".progress-bar-video").innerHTML = percent + "%";
      });

      myform.append('data_type','upload_course_video');
      myform.append('tab_name',tab);
      myform.append('video',file);
      myform.append('csrf_code',document.querySelector(".js-csrf_code").value);
      // ----| ./Uploading\. |----

      ajax_course_video.open('post','',true);
      ajax_course_video.send(myform);
    }
    // ---| ./Upload_Course_Video() | ./______Add Video______\.

    function ajax_course_video_cancel() {
      ajax_course_video.abort();
    }
    // ---| ./AJAX_Course_Video_Cancel()

    function upload_additional_course_video(input, videoSlot) {
      var file = input.files && input.files[0];
      if (!file) {
        return;
      }

      var editor = input.closest('.promo-video-editor');
      var info = editor.querySelector('.js-additional-video-info');
      var progressContainer = editor.querySelector('.js-additional-video-progress-container');
      var progressBar = editor.querySelector('.js-additional-video-progress');
      var preview = editor.querySelector('.js-additional-video-preview');
      var emptyMessage = editor.querySelector('.js-additional-video-empty');
      var uploadForm = editor.closest('form');
      var csrfInput = uploadForm ? uploadForm.querySelector('input[name="csrf_code"]') : null;
      var extension = file.name.split('.').pop().toLowerCase();

      if (!csrfInput || !csrfInput.value) {
        alert('The security token is missing. Refresh the course editor and try again.');
        input.value = '';
        return;
      }

      if (extension !== 'mp4' || (file.type && file.type !== 'video/mp4')) {
        alert('Please select a valid MP4 video.');
        input.value = '';
        return;
      }
      if (file.size > 100 * 1024 * 1024) {
        alert('Promotional videos must be smaller than 100 MB.');
        input.value = '';
        return;
      }

      var form = new FormData();
      form.append('data_type', 'upload_course_additional_video');
      form.append('tab_name', tab);
      form.append('video_slot', videoSlot);
      form.append('video', file);
      form.append('csrf_code', csrfInput.value);

      input.disabled = true;
      progressContainer.hidden = false;
      info.textContent = 'Uploading ' + file.name;

      var request = new XMLHttpRequest();
      request.open('POST', '', true);
      request.upload.addEventListener('progress', function(event) {
        if (event.lengthComputable) {
          var percent = Math.round((event.loaded / event.total) * 100);
          progressBar.style.width = percent + '%';
          progressBar.textContent = percent + '%';
          progressBar.setAttribute('aria-valuenow', percent);
        }
      });

      request.addEventListener('load', function() {
        var result;
        try {
          result = JSON.parse(request.responseText);
        } catch (error) {
          result = {success: false, message: 'The server returned an invalid upload response.'};
        }

        input.disabled = false;
        progressContainer.hidden = true;
        info.textContent = result.message || '';
        if (request.status >= 200 && request.status < 300 && result.success && result.video) {
          preview.innerHTML = '<source src="' + result.video + '" type="video/mp4">';
          preview.hidden = false;
          preview.load();
          emptyMessage.hidden = true;
          input.value = '';
        } else {
          alert(result.message || 'The promotional video upload failed.');
        }
      });

      request.addEventListener('error', function() {
        input.disabled = false;
        progressContainer.hidden = true;
        info.textContent = '';
        alert('The promotional video upload failed because of a network error.');
      });

      request.send(form);
    }

    function show_name() {
      alert(document.querySelector("#test-card").name);
    }
    // ---| ./SHOW_NAME()

    show_tab(tab);
    // --| ./SHOW Selected Tab
  </script>

  <script>
    document.addEventListener('DOMContentLoaded', function() {
      const csrfInput = document.querySelector('.js-csrf_code');

      if (!csrfInput) {
        return;
      }

      document.querySelectorAll('.course-status-select').forEach(function(select) {
        const status = select.closest('form').querySelector('.course-status-update-status');
        const originalStatus = select.dataset.currentStatus;

        select.addEventListener('change', function() {
          const courseId = select.dataset.courseId;
          const newStatus = select.value;
          const payload = new URLSearchParams();

          payload.append('ajax', '1');
          payload.append('action', 'set_course_status');
          payload.append('course_id', courseId);
          payload.append('status', newStatus);
          payload.append('csrf_code', csrfInput.value);

          select.disabled = true;
          status.textContent = 'Saving...';
          status.classList.remove('text-danger', 'text-success');

          fetch(window.location.href, {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: payload.toString()
          })
          .then(function(response) {
            return response.json();
          })
          .then(function(data) {
            if (data.success) {
              status.textContent = data.message;
              status.classList.add('text-success');
              select.dataset.currentStatus = newStatus;
            } else {
              status.textContent = data.message;
              status.classList.add('text-danger');
              select.value = originalStatus;
            }
          })
          .catch(function() {
            status.textContent = 'Save failed. Try again.';
            status.classList.add('text-danger');
            select.value = originalStatus;
          })
          .finally(function() {
            select.disabled = false;
          });
        });
      });
    });
  </script>

  <script>
    var intended_learners = {
      students_learn: {
        minimum_input: 4,
        inputs_count: 0,
      },
      prerequisites: {
        minimum_input: 1,
        inputs_count: 0,
      },
      description: {
        minimum_input: 1,
        inputs_count: 0,
      },
      item_to_drag: null,
      item_to_drag_to: null,

      /**
       * Add_NEW()
       * *
       * To add a new input field to the FORM
       */
      add_new: function(section,obj){
        var id = section.replace("js-","");
        id = id.replaceAll("-","_");
        /**
         * Create a div similar to:
         * myDIV = <div class="js-input input-group mb-3">
         */
        var mydiv = document.createElement('div');
        mydiv.classList.add('js-input');
        mydiv.classList.add('input-group');
        mydiv.classList.add('mb-3');
        mydiv.setAttribute('onclick','intended_learners.tab_action(event)');
        mydiv.setAttribute('ondragstart','intended_learners.tab_dragstart(event)');
        mydiv.setAttribute('ondragover','intended_learners.tab_dragover(event)');
        mydiv.setAttribute('ondragend','intended_learners.tab_drop(event)');
        mydiv.setAttribute('draggable','true');

        var min = 1;
        if (section == "js-students-learn") {
          // ...| JS-Students-Learn Block
          min = intended_learners.students_learn.minimum_input;
        } else
        if (section == "js-prerequisites") {
          // ...| JS-Prerequisites Block
          min = intended_learners.prerequisites.minimum_input;
        } else
        if (section == "js-description") {
          // ...| JS-Description Block
          min = intended_learners.description.minimum_input;
        }
        // ---| ./IF/ELSE/IF(Section)

        /**
         * ------------------------------
         * |Add a VALUE if() none exists|
         * ------------------------------
         */
        if (typeof obj.value == 'undefined') {
          // ...| TRUE Block
          obj.value = "";
        }
        // ---| ./IF(VALUE)

        mydiv.innerHTML += `
          <!-- ---------| FORM Input |--------- -->
          <input type="text" value="${obj.value}" name="${obj.name}_${intended_learners[id].inputs_count}" class="form-control" placeholder="${obj.placeHolder}" autofocus>
          <span id="delete" min="${min}" class="input-group-text" style="cursor:pointer;">
            <i id="delete" min="${min}" class="bi bi-trash-fill text-danger"></i>
          </span>
          <span class="input-group-text" style="cursor:pointer;">
            <i id="move-up" class="bi bi-caret-up-fill"></i>
            <i id="move-down" class="bi bi-caret-down-fill"></i>
          </span>
          <span id="move" class="input-group-text" style="cursor:pointer;">
            <i class="bi bi-arrows-move"></i>
          </span>
          <!-- -------| ./FORM Input\. |------- -->
        `;
        document.querySelector('.'+section).appendChild(mydiv);
        intended_learners[id].inputs_count++;
      },
      // ---| ./Add_New()

      tab_action: function(e) {
        // Variables  ---------------
        var action = e.target.id;
        var min = parseInt(e.target.getAttribute("min"));
        // ------------|  ./Variables

        if (action == "delete") {
          // ...| DELETE Block
          if (e.currentTarget.parentNode.children.length <= min) {
            // ...| TRUE BLock
            alert(`You must provide at least ${min} item.`);
            return;
          }
          // ---| ./IF(Students_Learn_Minimum_Input)

          if (!confirm("Sure you want to delete this item?")) {
            // ...| TRUE Block
            return;
          }
          // ---| ./IF(Confirm)

          e.currentTarget.remove();
          something_changed(e);
        } else
        if (action == "move-up") {
          // ...| Move UP Block
          var to_move = e.currentTarget;
          var move_to = e.currentTarget.previousElementSibling;
          var container = e.currentTarget.parentNode;

          if (move_to) {
            // ...| TRUE Block
            container.insertBefore(to_move, move_to);
            something_changed(e);
          }
          // ---| IF(Move_To)
        } else
        if (action == "move-down") {
          // ...| Move DOWN Block
          var to_move = e.currentTarget;
          var move_to = e.currentTarget.nextElementSibling.nextElementSibling;
          var container = e.currentTarget.parentNode;

          container.insertBefore(to_move, move_to);
          something_changed(e);
        }
        // ---| ./IF/ELSE/IF(Action)
      },
      // ---| ./Tab_Action()
      
      handle_result: function(result) {
        intended_learners.load_inputs(result);
      },
      // ---| ./Handle_Result()

      get_meta: function(course_id) {
        var obj = {};
        obj.data_type = "get-meta";
        obj.tab_name = tab;
        obj.course_id = course_id;

        send_data(obj);
      },
      // ---| ./Get_Meta()

      load_inputs: function(data = []) {
        // -----| Students-Learn |-----
        if (data.length == 0) {
          // ...| TRUE Block
          for (var i = 0; i < intended_learners.students_learn.minimum_input; i++) {
            intended_learners.add_new('js-students-learn',{
              placeHolder:'Example&colon;&nbsp;Define the roles and responsibilities of a project manager',
              name:'students-learn'
            });
          } // ---| ./FOR()
          // ---| ./Students-Learn\. |---

          // -----| Prerequisites |-----
          for (var i = 0; i < intended_learners.prerequisites.minimum_input; i++) {
            intended_learners.add_new('js-prerequisites',{
              placeHolder:'Example&colon;&nbsp;No programming experience needed. You will learn everything you need to know',
              name:'prerequisites',
            });
          }
          // ---| ./Prerequisites\. |---

          // -----| Description |-----
          for (var i = 0; i < intended_learners.description.minimum_input; i++) {
            intended_learners.add_new('js-description',{
              placeHolder:'Example&colon;&nbsp;Begginer Python developers curious about data science',
              name:'description',
            });
          }
          // ---| ./Description\. |---
        } else {
          // ...| FALSE Block
          let max = data.length;
          for (var i = max - 1; i >= 0; i--) {
            // -----| Students-Learn |-----
            if (data[i].data_type == 'students-learn') {
              intended_learners.add_new('js-students-learn',{
                placeHolder:'Example&colon;&nbsp;Define the roles and responsibilities of a project manager',
                name:'students-learn',
                value:data[i].value,
              });
            }
            // ---| ./IF(Data_Type) | ./Students-Learn\. |---

            // -----| Prerequisites |-----
            if (data[i].data_type == 'prerequisites') {
              intended_learners.add_new('js-prerequisites',{
                placeHolder:'Example&colon;&nbsp;No programming experience needed. You will learn everything you need to know',
                name:'prerequisites',
                value:data[i].value,
              });
            }
            // ---| ./IF(Data_Type) | ./Prerequisites\. |---

            // -----| Description |-----
            if (data[i].data_type == 'description') {
              intended_learners.add_new('js-description',{
                placeHolder:'Example&colon;&nbsp;Begginer Python developers curious about data science',
                name:'description',
                value:data[i].value,
              });
            }
            // ---| ./IF(Data_Type) | ./Description\. |---
          }
          // ---| ./FOR()
        }
        // ---| ./IF/ELSE(Data)
      },
      // ---| ./Load_Inputs()

      tab_dragstart: function(e) {
        intended_learners.item_to_drag = e.currentTarget;
      },
      // ---| ./Tab_DragStart()

      tab_dragover: function(e) {
        intended_learners.item_to_drag_to = e.currentTarget;
      },
      // ---| ./Intended_Learners_Tab_DragOver()

      tab_drop: function(e) {
        intended_learners.item_to_drag_to.parentNode.insertBefore(intended_learners.item_to_drag, intended_learners.item_to_drag_to.nextElementSibling);
        something_changed(e);
      },
      // ---| ./Intended_Learners_Tab_Drop()
    }
    // ---| ./Intended_Learners
  </script>

  <script>
    var curriculum = {
      curriculum: {
        minimum_input: 0,
        inputs_count: 0,
      },
      item_to_drag: null,
      item_to_drag_to: null,

      /**
       * Add_NEW()
       * *
       * To add a new input field to the FORM
       */
      add_new: function(section,obj){
        // console.log(obj);
        var id = section.replace("js-","");
        id = id.replaceAll("-","_");
        /**
         * Create a div similar to:
         * myDIV = <div class="js-input input-group mb-3">
         */
        var mydiv = document.createElement('div');
        mydiv.classList.add('js-input');
        mydiv.classList.add('input-group');
        mydiv.classList.add('mb-3');
        mydiv.setAttribute('onclick','curriculum.tab_action(event)');
        mydiv.setAttribute('ondragstart','curriculum.tab_dragstart(event)');
        mydiv.setAttribute('ondragover','curriculum.tab_dragover(event)');
        mydiv.setAttribute('ondragend','curriculum.tab_drop(event)');
        mydiv.setAttribute('draggable','true');

        var min = 1;
        if (section == "js-curriculum") {
          // ...| JS-Curriculum Block
          min = curriculum.curriculum.minimum_input;
        }
        // ---| ./IF(Section)

        /**
         * ------------------------------
         * |Add a VALUE if() none exists|
         * ------------------------------
         */
        if (typeof obj.value == 'undefined') {
          // ...| TRUE Block
          obj.value = "";
        }
        // ---| ./IF(VALUE)

        if (typeof obj.unid == 'undefined') {
          // ...| TRUE Block
          obj.unid = "";
        }
        // ---| ./IF(UniqueID)

        if (typeof obj.description == 'undefined') {
          // ...| TRUE Block
          obj.description = "";
        }
        // ---| ./IF(Description)

        mydiv.innerHTML += `
          <!-- ---------| FORM Input |--------- -->
          <span id="delete" min="${min}" class="input-group-text" style="cursor:pointer;">
            <i id="delete" min="${min}" class="bi bi-trash-fill text-danger"></i>
          </span>
          <span class="input-group-text" style="cursor:pointer;">
            <i id="move-up" class="bi bi-caret-up-fill"></i>
            <i id="move-down" class="bi bi-caret-down-fill"></i>
          </span>
          <span id="move" class="input-group-text" style="cursor:pointer;">
            <i class="bi bi-arrows-move"></i>
          </span>
          <span class="col-8 g-3">
            <input type="text" value="${obj.value}" unid="${obj.unid}" index="${curriculum[id].inputs_count}" name="${obj.name}_${curriculum[id].inputs_count}" class="form-control w-100" placeholder="${obj.placeHolder}" autofocus>
            <input type="text" value="${obj.description}" name="description_${obj.name}_${curriculum[id].inputs_count}" class="form-control" placeholder="Enter a description">
          </span>
          <hr>
          <div>
            <h6 class="fs-6 fontAlido">Lecture&colon;</h6>
            <div class="col-12 js-lecture-${curriculum.curriculum.inputs_count}">

            </div>
          </div>
          <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mt-3 pt-3 border-top">
            <span class="small text-muted">Add a lesson to this section</span>
            <button type="button" onclick="lecture.add_new('js-lecture-${curriculum.curriculum.inputs_count}',{placeHolder:'Enter lecture title',name:'lecture',unid:'${obj.unid}',index:'${curriculum[id].inputs_count}'})" class="btn btn-outline-primary btn-sm rounded-pill px-3 js-lecture-add fontClarity"><i class="bi bi-plus-circle me-1" aria-hidden="true"></i> Add lesson</button>
          </div>
          <!-- -------| ./FORM Input\. |------- -->
        `;

        /**
         * ------------------------------------------
         * | Add Lectures Input Data if() Available |
         * ------------------------------------------
         */
        lecture.curriculum_id = curriculum.curriculum.inputs_count;

        document.querySelector('.'+section).appendChild(mydiv);
        curriculum[id].inputs_count++;

        // console.log(obj.data);
        if (typeof obj.data == 'object') {
          lecture.load_inputs(obj.data);
        }
        // ---| ./IF(TypeOF Object)
      },
      // ---| ./Add_New()

      tab_action: function(e) {
        // Variables  ---------------
        var action = e.target.id;
        var min = parseInt(e.target.getAttribute("min"));
        // ------------|  ./Variables

        if (action == "delete") {
          // ...| DELETE Block
          if (e.currentTarget.parentNode.children.length <= min) {
            // ...| TRUE BLock
            alert(`You must provide at least ${min} item.`);
            return;
          }
          // ---| ./IF(Students_Learn_Minimum_Input)

          if (!confirm("Sure you want to delete this item?")) {
            // ...| TRUE Block
            return;
          }
          // ---| ./IF(Confirm)

          e.currentTarget.remove();
          something_changed(e);
        } else
        if (action == "move-up") {
          // ...| Move UP Block
          var to_move = e.currentTarget;
          var move_to = e.currentTarget.previousElementSibling;
          var container = e.currentTarget.parentNode;

          if (move_to) {
            // ...| TRUE Block
            container.insertBefore(to_move, move_to);
            something_changed(e);
          }
          // ---| IF(Move_To)
        } else
        if (action == "move-down") {
          // ...| Move DOWN Block
          var to_move = e.currentTarget;
          var move_to = e.currentTarget.nextElementSibling.nextElementSibling;
          var container = e.currentTarget.parentNode;

          container.insertBefore(to_move, move_to);
          something_changed(e);
        }
        // ---| ./IF/ELSE/IF(Action)
      },
      // ---| ./Tab_Action()
      
      handle_result: function(result) {
        curriculum.load_inputs(result);
      },
      // ---| ./Handle_Result()

      get_meta: function(course_id) {
        var obj = {};
        obj.data_type = "get-meta";
        obj.tab_name = tab;
        obj.course_id = course_id;

        send_data(obj);
      },
      // ---| ./Get_Meta()

      load_inputs: function(data = []) {
        // -----| Curriculum |-----
        // console.log(data);
        if (data.length == 0) {
          // ...| TRUE Block
          for (var i = 0; i < curriculum.curriculum.minimum_input; i++) {
            curriculum.add_new('js-curriculum',{
              placeHolder:'Enter a title',
              name:'curriculum'
            });
          } // ---| ./FOR()
          // ---| ./Curriculum\. |---
        } else {
          // ...| FALSE Block
          let max = data.length;
          for (var i = max - 1; i >= 0; i--) {
            // -----| Curriculum |-----
            if (data[i].data_type == 'curriculum') {
              curriculum.add_new('js-curriculum',{
                placeHolder:'Enter a title',
                name:'curriculum',
                value:data[i].value,
                unid:data[i].unid,
                description:data[i].description,
                data:data[i].lectures || false,
              });
            }
            // ---| ./IF(Data_Type) | ./Curriculum\. |---
          }
          // ---| ./FOR()
        }
        // ---| ./IF/ELSE(Data)
      },
      // ---| ./Load_Inputs()

      tab_dragstart: function(e) {
        curriculum.item_to_drag = e.currentTarget;
      },
      // ---| ./Tab_DragStart()

      tab_dragover: function(e) {
        curriculum.item_to_drag_to = e.currentTarget;
      },
      // ---| ./Curriculum_Tab_DragOver()

      tab_drop: function(e) {
        curriculum.item_to_drag_to.parentNode.insertBefore(curriculum.item_to_drag, curriculum.item_to_drag_to.nextElementSibling);
        something_changed(e);
      },
      // ---| ./Curriculum_Tab_Drop()
    }
    // ---| ./Curriculum
  </script>

  <script>
    var lecture = {
      root: '<?=ROOT?>',
      lecture: {
        minimum_input: 0,
        inputs_count: 0,
      },
      curriculum_id: 0,
      prev_curriculum_id: 0,
      item_to_drag: null,
      item_to_drag_to: null,

      /**
       * Add_NEW()
       * *
       * To add a new input field to the FORM
       */
      add_new: function(section,obj){
        var id = section.replace("js-","");
        id = id.replaceAll("-","_");
        /**
         * Create a div similar to:
         * myDIV = <div class="js-input input-group mb-3">
         */
        var mydiv = document.createElement('div');
        mydiv.classList.add('js-input');
        mydiv.classList.add('input-group');
        mydiv.classList.add('mb-3');
        mydiv.setAttribute('onclick','lecture.tab_action(event)');
        mydiv.setAttribute('ondragstart','lecture.tab_dragstart(event)');
        mydiv.setAttribute('ondragover','lecture.tab_dragover(event)');
        mydiv.setAttribute('ondragend','lecture.tab_drop(event)');
        mydiv.setAttribute('draggable','true');

        var min = 1;
        min = lecture.lecture.minimum_input;

        if (lecture.prev_curriculum_id != lecture.curriculum_id) {
          // ...| TRUE Block
          lecture['lecture'].inputs_count = 0;
        }
        // ---| ./IF(Curriculum ID)

        /**
         * --------------------------------
         * | Add a VALUE if() none exists |
         * --------------------------------
         */
        if (typeof obj.value == 'undefined') {
          // ...| TRUE Block
          obj.value = "";
        }
        // ---| ./IF(VALUE)

        if (typeof obj.unid == 'undefined') {
          // ...| TRUE Block
          obj.unid = "";
        }
        // ---| ./IF(UniqueID)

        if (typeof obj.index == 'undefined') {
          // ...| TRUE Block
          obj.index = "";
        }
        // ---| ./IF(INDEX)

        if (typeof obj.description == 'undefined') {
          // ...| TRUE Block
          obj.description = "";
        }
        // ---| ./IF(Description)

        if (typeof obj.file == 'undefined') {
          // ...| TRUE Block
          obj.file = "";
        }
        // ---| ./IF(Video)

        if (typeof obj.base_file == 'undefined') {
          // ...| TRUE Block
          obj.base_file = "";
        }
        // ---| ./IF(Video Path)

        if (typeof obj.item_type == 'undefined') {
          obj.item_type = "video";
        }
        if (typeof obj.duration_minutes == 'undefined') {
          obj.duration_minutes = "";
        }
        if (typeof obj.is_preview == 'undefined') {
          obj.is_preview = 0;
        }
        if (typeof obj.content_html == 'undefined') {
          obj.content_html = "";
        }

        var item_input_index = lecture['lecture'].inputs_count;
        var article_editor_id = 'article_' + obj.index + '_' + item_input_index;

        mydiv.innerHTML = `
          <!-- ---------| FORM Input |--------- -->
          <span class="d-flex">
            <span id="delete" min="${min}" class="input-group-text" style="cursor:pointer;">
              <i id="delete" min="${min}" class="bi bi-trash-fill text-danger"></i>
            </span>
            <span class="input-group-text" style="cursor:pointer;">
              <i id="move-up" class="bi bi-caret-up-fill"></i>
              <i id="move-down" class="bi bi-caret-down-fill"></i>
            </span>
            <span id="move" class="input-group-text" style="cursor:pointer;">
              <i class="bi bi-arrows-move"></i>
            </span>
          </span>
          <span class="col-8 g-3">
            <input type="text" value="${obj.value}" unid="${obj.unid}" index="${obj.index}" name="${obj.name}_${lecture['lecture'].inputs_count}_curriculum_${obj.index}" class="form-control" placeholder="${obj.placeHolder}" autofocus>
            <input type="text" value="${obj.description}" name="description_${obj.name}_${lecture['lecture'].inputs_count}_curriculum_${obj.index}" class="form-control" placeholder="Enter a description">
            <label class="form-label mt-2">Curriculum item type</label>
            <select name="item_type_${obj.name}_${lecture['lecture'].inputs_count}_curriculum_${obj.index}" class="form-select">
              <option value="video" ${obj.item_type == "video" ? "selected" : ""}>Video lesson</option>
              <option value="audio" ${obj.item_type == "audio" ? "selected" : ""}>Audio lesson</option>
              <option value="pdf" ${obj.item_type == "pdf" ? "selected" : ""}>PDF lesson / homework</option>
              <option value="article" ${obj.item_type == "article" ? "selected" : ""}>Authored article</option>
              <option value="reading" ${obj.item_type == "reading" ? "selected" : ""}>Reading</option>
              <option value="quiz" ${obj.item_type == "quiz" ? "selected" : ""}>Quiz</option>
              <option value="assignment" ${obj.item_type == "assignment" ? "selected" : ""}>Assignment</option>
            </select>
            <label class="form-label mt-2">Manual lesson duration (minutes; for non-video items)</label>
            <input type="number" min="0" step="1" value="${obj.duration_minutes}" name="duration_minutes_${obj.name}_${lecture['lecture'].inputs_count}_curriculum_${obj.index}" class="form-control" placeholder="Optional duration">
            <label class="form-check mt-2">
              <input type="checkbox" class="form-check-input" value="1" name="is_preview_${obj.name}_${lecture['lecture'].inputs_count}_curriculum_${obj.index}" ${Number(obj.is_preview) === 1 ? "checked" : ""}>
              <span class="form-check-label">Available as a public preview</span>
            </label>
            <input type="file" name="new_file_${obj.name}_${lecture['lecture'].inputs_count}_curriculum_${obj.index}" class="form-control lesson-file-input">
            <div class="lesson-file-preview mt-2"></div>
            <div class="lesson-article-editor mt-2">
              <label class="form-label" for="${article_editor_id}">Article content</label>
              <textarea id="${article_editor_id}" name="content_html_${obj.name}_${lecture['lecture'].inputs_count}_curriculum_${obj.index}" class="form-control lesson-article-content"></textarea>
            </div>
            <div class="container col-8 g-3">
        `;

        mydiv.innerHTML += `
            </div>
          </span>
          <hr>
          <!-- -------| ./FORM Input\. |------- -->
        `;

        document.querySelector('.'+section).appendChild(mydiv);
        var materials_panel = document.createElement('div');
        materials_panel.className = 'w-100 lesson-materials border rounded p-3 mt-3';
        materials_panel.innerHTML = '<h6>Additional lesson materials</h6><input type="hidden" name="materials_present_lecture_' + item_input_index + '_lesson_' + item_input_index + '_curriculum_' + obj.index + '" value="1"><div class="lesson-material-list"></div><button type="button" class="btn btn-outline-primary btn-sm lesson-material-add"><i class="bi bi-plus-circle me-1"></i>Add material</button>';
        mydiv.appendChild(materials_panel);
        mydiv.dataset.sectionIndex = String(obj.index);
        mydiv.dataset.lessonIndex = String(item_input_index);
        mydiv.dataset.materialCount = '0';
        materials_panel.querySelector('.lesson-material-add').addEventListener('click', function(event) {
          event.preventDefault();
          event.stopPropagation();
          lecture.material_add_new(mydiv, {});
        });
        (Array.isArray(obj.materials) ? obj.materials : []).forEach(function(material) {
          lecture.material_add_new(mydiv, material);
        });
        var article_editor = mydiv.querySelector('.lesson-article-content');
        article_editor.value = obj.content_html || '';
        var type_select = mydiv.querySelector('select[name^="item_type_"]');
        var file_input = mydiv.querySelector('.lesson-file-input');
        var article_editor_panel = mydiv.querySelector('.lesson-article-editor');
        var file_preview = mydiv.querySelector('.lesson-file-preview');
        var type_accept = {
          video: '.mp4,.webm,.ogv',
          audio: '.mp3,.m4a,.wav,.ogg,.oga',
          pdf: '.pdf',
          reading: '.pdf',
          quiz: '.pdf',
          assignment: '.pdf'
        };
        var update_lesson_format = function() {
          var selected_type = type_select.value;
          file_input.accept = type_accept[selected_type] || '';
          file_input.hidden = selected_type === 'article';
          article_editor_panel.hidden = selected_type !== 'article';
          file_preview.replaceChildren();
          file_preview.hidden = selected_type === 'article' || !obj.file || !obj.base_file;
          if (!file_preview.hidden) {
            var extension = obj.base_file.split('.').pop().toLowerCase();
            var player = null;
            if (selected_type === 'video' && ['mp4', 'webm', 'ogv'].includes(extension)) {
              player = document.createElement('video');
              player.controls = true;
              player.preload = 'metadata';
              player.className = 'w-100 rounded border';
              player.style.maxHeight = '360px';
              var video_source = document.createElement('source');
              video_source.src = obj.file;
              video_source.type = {
                mp4: 'video/mp4',
                webm: 'video/webm',
                ogv: 'video/ogg'
              }[extension];
              player.appendChild(video_source);
            } else if (selected_type === 'audio' && ['mp3', 'm4a', 'wav', 'ogg', 'oga'].includes(extension)) {
              player = document.createElement('audio');
              player.controls = true;
              player.preload = 'metadata';
              player.className = 'w-100';
              var audio_source = document.createElement('source');
              audio_source.src = obj.file;
              audio_source.type = {
                mp3: 'audio/mpeg',
                m4a: 'audio/mp4',
                wav: 'audio/wav',
                ogg: 'audio/ogg',
                oga: 'audio/ogg'
              }[extension];
              player.appendChild(audio_source);
            }
            if (player) {
              file_preview.appendChild(player);
            }
            var file_link = document.createElement('a');
            file_link.href = obj.file;
            file_link.textContent = selected_type === 'pdf' || extension === 'pdf'
              ? 'Open current PDF'
              : (player ? 'Open lesson file in a new tab' : 'Open current lesson file');
            file_link.target = '_blank';
            file_link.rel = 'noopener';
            file_link.className = 'd-inline-block mt-2';
            file_preview.appendChild(file_link);
          }
          if (selected_type === 'article' && window.tinymce && !window.tinymce.get(article_editor_id)) {
            window.tinymce.init({
              target: article_editor,
              menubar: false,
              height: 220,
              plugins: 'lists link table',
              toolbar: 'undo redo | blocks fontsize | bold italic underline | bullist numlist | link table',
              font_size_formats: '12px 14px 16px 18px 24px 32px',
              setup: function(editor) {
                editor.on('change keyup', function() {
                  something_changed({target: article_editor});
                });
              }
            });
          }
        };
        type_select.addEventListener('change', function(e) {
          update_lesson_format();
          something_changed(e);
        });
        article_editor.addEventListener('input', function(e) {
          something_changed(e);
        });
        update_lesson_format();
        lecture['lecture'].inputs_count++;

        lecture.prev_curriculum_id = lecture.curriculum_id;
        console.log(lecture['lecture'].inputs_count);
      },
      // ---| ./Add_New()

      tab_action: function(e) {
        /**
         * -----------------------------
         * | Stop Bubbling Propagation |
         * -----------------------------
         */
        e.stopPropagation();

        // Variables  ---------------
        var action = e.target.id;
        var min = parseInt(e.target.getAttribute("min"));
        // ------------|  ./Variables

        if (action == "delete") {
          // ...| DELETE Block
          if (e.currentTarget.parentNode.children.length <= min) {
            // ...| TRUE BLock
            alert(`You must provide at least ${min} item.`);
            return;
          }
          // ---| ./IF(Students_Learn_Minimum_Input)

          if (!confirm("Sure you want to delete this item?")) {
            // ...| TRUE Block
            return;
          }
          // ---| ./IF(Confirm)

          e.currentTarget.remove();
          something_changed(e);
        } else
        if (action == "move-up") {
          // ...| Move UP Block
          var to_move = e.currentTarget;
          var move_to = e.currentTarget.previousElementSibling;
          var container = e.currentTarget.parentNode;

          if (move_to) {
            // ...| TRUE Block
            container.insertBefore(to_move, move_to);
            something_changed(e);
          }
          // ---| IF(Move_To)
        } else
        if (action == "move-down") {
          // ...| Move DOWN Block
          var to_move = e.currentTarget;
          var move_to = e.currentTarget.nextElementSibling.nextElementSibling;
          var container = e.currentTarget.parentNode;

          container.insertBefore(to_move, move_to);
          something_changed(e);
        }
        // ---| ./IF/ELSE/IF(Action)
      },
      // ---| ./Tab_Action()
      
      handle_result: function(result, quizzes = []) {
        lecture.publishedQuizzes = Array.isArray(quizzes) ? quizzes : [];
        lecture.load_inputs(result);
      },
      // ---| ./Handle_Result()

      get_meta: function(course_id) {
        var obj = {};
        obj.data_type = "get-meta";
        obj.tab_name = tab;
        obj.course_id = course_id;

        send_data(obj);
      },
      // ---| ./Get_Meta()

      load_inputs: function(data = []) {
        // console.log(data);
        // -----| Lecture |-----
        if (data.length == 0) {
          // ...| TRUE Block
          for (var i = 0; i < lecture.lecture.minimum_input; i++) {
            lecture.add_new('js-lecture-'+lecture.curriculum_id,{
              placeHolder:'Enter lecture title',
              name:'lecture'
            });
          } // ---| ./FOR()
          // ---| ./Lecture\. |---
        } else {
          // ...| FALSE Block
          let max = data.length;
          for (var i = max - 1; i >= 0; i--) {
            // -----| Lecture |-----
            lecture.add_new('js-lecture-'+lecture.curriculum_id,{
              placeHolder:'Enter lecture title',
              name:'lecture',
              index:lecture.curriculum_id,
              description:data[i].description,
              value:data[i].title,
              unid:data[i].unid,
              file:data[i].file,
              base_file:data[i].base_file,
              item_type:data[i].item_type || "video",
              duration_minutes:data[i].duration_minutes || "",
              is_preview:data[i].is_preview || 0,
              content_html:data[i].content_html || "",
              materials:data[i].materials || [],
            });
            // ---| ./Lecture\. |---
          }
          // ---| ./FOR()
        }
        // ---| ./IF/ELSE(Data)
      },
      // ---| ./Load_Inputs()

      publishedQuizzes: [],

      material_add_new: function(lesson_element, material) {
        var section_index = lesson_element.dataset.sectionIndex;
        var lesson_index = lesson_element.dataset.lessonIndex;
        var material_index = Number(lesson_element.dataset.materialCount || 0);
        lesson_element.dataset.materialCount = String(material_index + 1);
        var prefix = 'material_';
        var suffix = '_lecture_' + material_index + '_lesson_' + lesson_index + '_curriculum_' + section_index;
        var item = document.createElement('div');
        item.className = 'lesson-material-item border-top mt-3 pt-3';
        item.innerHTML = `
          <div class="d-flex justify-content-between align-items-center mb-2">
            <strong>Material ${material_index + 1}</strong>
            <span class="d-flex gap-1">
              <button type="button" class="btn btn-sm btn-outline-secondary lesson-material-up" aria-label="Move material up"><i class="bi bi-arrow-up"></i></button>
              <button type="button" class="btn btn-sm btn-outline-secondary lesson-material-down" aria-label="Move material down"><i class="bi bi-arrow-down"></i></button>
            <button type="button" class="btn btn-sm btn-outline-danger lesson-material-remove">Remove</button>
            </span>
          </div>
          <input type="hidden" name="${prefix}id${suffix}" value="">
          <input type="hidden" class="lesson-material-order" name="${prefix}order${suffix}" value="${material_index}">
          <label class="form-label">Material type</label>
          <select class="form-select lesson-material-type" name="${prefix}type${suffix}">
            <option value="video">Video</option>
            <option value="audio">Audio</option>
            <option value="presentation">PowerPoint / presentation</option>
            <option value="pdf">PDF / assignment</option>
            <option value="link">Website link</option>
            <option value="quiz">Published course exam</option>
            <option value="article">Authored article</option>
          </select>
          <label class="form-label mt-2">Material title</label>
          <input class="form-control lesson-material-title" name="${prefix}title${suffix}" maxlength="255" required>
          <div class="lesson-material-file-group mt-2">
            <label class="form-label">File</label>
            <input type="file" class="form-control lesson-material-file" name="${prefix}file${suffix}">
            <div class="small text-muted lesson-material-current-file"></div>
          </div>
          <div class="lesson-material-url-group mt-2" hidden>
            <label class="form-label">Website URL (HTTP or HTTPS)</label>
            <input type="url" class="form-control" name="${prefix}url${suffix}" maxlength="2048">
          </div>
          <div class="lesson-material-quiz-group mt-2" hidden>
            <label class="form-label">Published legacy exam for this course</label>
            <select class="form-select" name="${prefix}quiz_id${suffix}">
              <option value="">Select a published exam</option>
            </select>
          </div>
          <div class="lesson-material-article-group mt-2" hidden>
            <label class="form-label">Article content</label>
            <textarea class="form-control lesson-material-article"></textarea>
          </div>
          <label class="form-check mt-2">
            <input type="checkbox" class="form-check-input" value="1" name="${prefix}is_preview${suffix}">
            <span class="form-check-label">Available as a public preview</span>
          </label>
        `;

        var list = lesson_element.querySelector('.lesson-material-list');
        list.appendChild(item);
        var hiddenId = item.querySelector('input[type="hidden"]');
        hiddenId.value = material.id || '';
        item.querySelector('.lesson-material-title').value = material.title || '';
        var typeSelect = item.querySelector('.lesson-material-type');
        typeSelect.value = material.material_type || 'video';
        item.querySelector('input[name="' + prefix + 'url' + suffix + '"]').value = material.external_url || '';
        item.querySelector('input[type="checkbox"]').checked = Number(material.is_preview) === 1;
        var quizSelect = item.querySelector('select[name="' + prefix + 'quiz_id' + suffix + '"]');
        lecture.publishedQuizzes.forEach(function(quiz) {
          var option = document.createElement('option');
          option.value = quiz.id;
          option.textContent = quiz.exam_title;
          quizSelect.appendChild(option);
        });
        quizSelect.value = material.quiz_id || '';
        var currentFile = item.querySelector('.lesson-material-current-file');
        if (material.file_url) {
          var fileLink = document.createElement('a');
          fileLink.href = material.file_url;
          fileLink.target = '_blank';
          fileLink.rel = 'noopener';
          fileLink.textContent = 'Open current file';
          currentFile.appendChild(fileLink);
        }

        var article = item.querySelector('.lesson-material-article');
        var articleId = 'lesson_material_article_' + section_index + '_' + lesson_index + '_' + material_index;
        article.id = articleId;
        article.name = prefix + 'content_html' + suffix;
        article.value = material.content_html || '';
        var updateMaterialFields = function() {
          var type = typeSelect.value;
          var isFile = ['video', 'audio', 'presentation', 'pdf'].includes(type);
          item.querySelector('.lesson-material-file-group').hidden = !isFile;
          item.querySelector('.lesson-material-url-group').hidden = type !== 'link';
          item.querySelector('.lesson-material-quiz-group').hidden = type !== 'quiz';
          item.querySelector('.lesson-material-article-group').hidden = type !== 'article';
          item.querySelector('.lesson-material-file').accept = {
            video: '.mp4,.webm,.ogv',
            audio: '.mp3,.m4a,.wav,.ogg,.oga',
            presentation: '.ppt,.pptx',
            pdf: '.pdf'
          }[type] || '';
          if (type === 'article' && window.tinymce && !window.tinymce.get(articleId)) {
            window.tinymce.init({
              target: article,
              menubar: false,
              height: 260,
              plugins: 'lists link table',
              toolbar: 'undo redo | blocks fontsize | bold italic underline | bullist numlist | link table',
              font_size_formats: '12px 14px 16px 18px 24px 32px',
              setup: function(editor) {
                editor.on('change keyup', function() {
                  something_changed({target: article});
                });
              }
            });
          }
        };
        typeSelect.addEventListener('change', function(event) {
          updateMaterialFields();
          something_changed(event);
        });
        item.querySelector('.lesson-material-remove').addEventListener('click', function(event) {
          event.preventDefault();
          event.stopPropagation();
          if (window.tinymce && window.tinymce.get(articleId)) {
            window.tinymce.get(articleId).remove();
          }
          item.remove();
          lecture.refresh_material_positions(list);
          something_changed(event);
        });
        item.querySelector('.lesson-material-up').addEventListener('click', function(event) {
          event.preventDefault();
          event.stopPropagation();
          var previous = item.previousElementSibling;
          if (previous) {
            list.insertBefore(item, previous);
            lecture.refresh_material_positions(list);
            something_changed(event);
          }
        });
        item.querySelector('.lesson-material-down').addEventListener('click', function(event) {
          event.preventDefault();
          event.stopPropagation();
          var next = item.nextElementSibling;
          if (next) {
            list.insertBefore(next, item);
            lecture.refresh_material_positions(list);
            something_changed(event);
          }
        });
        item.querySelectorAll('input, select, textarea').forEach(function(field) {
          field.addEventListener('change', function(event) {
            something_changed(event);
          });
        });
        updateMaterialFields();
        lecture.refresh_material_positions(list);
      },

      refresh_material_positions: function(list) {
        Array.from(list.children).forEach(function(item, index) {
          item.querySelector('.lesson-material-order').value = String(index);
          item.querySelector('strong').textContent = 'Material ' + (index + 1);
          item.querySelector('.lesson-material-up').disabled = index === 0;
          item.querySelector('.lesson-material-down').disabled = index === list.children.length - 1;
        });
      },

      tab_dragstart: function(e) {
        lecture.item_to_drag = e.currentTarget;
      },
      // ---| ./Tab_DragStart()

      tab_dragover: function(e) {
        lecture.item_to_drag_to = e.currentTarget;
      },
      // ---| ./Lecture_Tab_DragOver()

      tab_drop: function(e) {
        lecture.item_to_drag_to.parentNode.insertBefore(lecture.item_to_drag, lecture.item_to_drag_to.nextElementSibling);
        something_changed(e);
      },
      // ---| ./Lecture_Tab_Drop()
    }
    // ---| ./Lecture
  </script>

  <script>
    const xhr = new XMLHttpRequest();
    xhr.open('POST', '', true);
    xhr.onreadystatechange = fucntion() {
      if (xhr.readyState === 4) {
        console.log(xhr.responseText);
      }
    };
  </script>

  <!-- -| ./SCRIPTS\. |- -->

<!-- ======= Footer ======= -->
<?php $this->view('partials/private.footer',$data) ?>