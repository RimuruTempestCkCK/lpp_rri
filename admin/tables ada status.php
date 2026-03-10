<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8" />
  <meta http-equiv="X-UA-Compatible" content="IE=edge" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <link rel="shortcut icon" href="assets/images/favicon.svg" type="image/x-icon" />
  <title>PlainAdmin Demo | Bootstrap 5 Admin Template</title>

  <!-- ========== All CSS files linkup ========= -->
  <link rel="stylesheet" href="../assets/css/bootstrap.min.css" />
  <link rel="stylesheet" href="../assets/css/lineicons.css" rel="stylesheet" type="text/css" />
  <link rel="stylesheet" href="../assets/css/materialdesignicons.min.css" rel="stylesheet" type="text/css" />
  <link rel="stylesheet" href="../assets/css/fullcalendar.css" />
  <link rel="stylesheet" href="../assets/css/fullcalendar.css" />
  <link rel="stylesheet" href="../assets/css/main.css" />
</head>

<body>
  <!-- ======== Preloader =========== -->
  <div id="preloader">
    <div class="spinner"></div>
  </div>
  <!-- ======== Preloader =========== -->

  <?php include '../sidebar.php'; ?>


  <!-- ======== main-wrapper start =========== -->
  <main class="main-wrapper">

    <?php include '../header.php'; ?>


    <!-- ========== table components start ========== -->
    <section class="table-components">
      <div class="container-fluid">
        <!-- ========== title-wrapper start ========== -->
        <div class="title-wrapper pt-30">
          <div class="row align-items-center">
            <div class="col-md-6">
              <div class="title">
                <h2>Tables</h2>
              </div>
            </div>
            <!-- end col -->
          </div>
          <!-- end row -->
        </div>
        <!-- ========== title-wrapper end ========== -->

        <!-- ========== tables-wrapper start ========== -->
        <div class="tables-wrapper">
          <div class="row">
            <div class="col-lg-12">
              <div class="card-style mb-30">
                <h6 class="mb-10">Data Table</h6>
                <p class="text-sm mb-20">
                  For basic styling—light padding and only horizontal
                  dividers—use the class table.
                </p>
                <div class="table-wrapper table-responsive">
                  <table class="table">
                    <thead>
                      <tr>
                        <th>
                          <h6>#</h6>
                        </th>
                        <th>
                          <h6>Name</h6>
                        </th>
                        <th>
                          <h6>Email</h6>
                        </th>
                        <th>
                          <h6>Project</h6>
                        </th>
                        <th>
                          <h6>Status</h6>
                        </th>
                        <th>
                          <h6>Action</h6>
                        </th>
                      </tr>
                      <!-- end table row-->
                    </thead>
                    <tbody>
                      <tr>
                        <td>
                          <div class="employee-image">
                            <img src="assets/images/lead/lead-1.png" alt="" />
                          </div>
                        </td>
                        <td class="min-width">
                          <p>Esther Howard</p>
                        </td>
                        <td class="min-width">
                          <p><a href="#0">yourmail@gmail.com</a></p>
                        </td>
                        <td class="min-width">
                          <p>Admin Dashboard Design</p>
                        </td>
                        <td class="min-width">
                          <span class="status-btn active-btn">Active</span>
                        </td>
                        <td>
                          <div class="action">
                            <button class="text-danger">
                              <i class="lni lni-trash-can"></i>
                            </button>
                          </div>
                        </td>
                      </tr>
                      <!-- end table row -->
                      <tr>
                        <td>
                          <div class="employee-image">
                            <img src="assets/images/lead/lead-2.png" alt="" />
                          </div>
                        </td>
                        <td class="min-width">
                          <p>D. Jonathon</p>
                        </td>
                        <td class="min-width">
                          <p><a href="#0">yourmail@gmail.com</a></p>
                        </td>
                        <td class="min-width">
                          <p>React Dashboard</p>
                        </td>
                        <td class="min-width">
                          <span class="status-btn active-btn">Active</span>
                        </td>
                        <td>
                          <div class="action">
                            <button class="text-danger">
                              <i class="lni lni-trash-can"></i>
                            </button>
                          </div>
                        </td>
                      </tr>
                      <!-- end table row -->
                      <tr>
                        <td>
                          <div class="employee-image">
                            <img src="assets/images/lead/lead-3.png" alt="" />
                          </div>
                        </td>
                        <td>
                          <p>John Doe</p>
                        </td>
                        <td>
                          <p><a href="#0">yourmail@gmail.com</a></p>
                        </td>
                        <td>
                          <p>Bootstrap Template</p>
                        </td>
                        <td>
                          <span class="status-btn success-btn">Done</span>
                        </td>
                        <td>
                          <div class="action">
                            <button class="text-danger">
                              <i class="lni lni-trash-can"></i>
                            </button>
                          </div>
                        </td>
                      </tr>
                      <!-- end table row -->
                      <tr>
                        <td>
                          <div class="employee-image">
                            <img src="assets/images/lead/lead-4.png" alt="" />
                          </div>
                        </td>
                        <td>
                          <p>Rayhan Jamil</p>
                        </td>
                        <td>
                          <p><a href="#0">yourmail@gmail.com</a></p>
                        </td>
                        <td>
                          <p>Css Grid Template</p>
                        </td>
                        <td>
                          <span class="status-btn info-btn">Pending</span>
                        </td>
                        <td>
                          <div class="action">
                            <button class="text-danger">
                              <i class="lni lni-trash-can"></i>
                            </button>
                          </div>
                        </td>
                      </tr>
                      <!-- end table row -->
                      <tr>
                        <td>
                          <div class="employee-image">
                            <img src="assets/images/lead/lead-5.png" alt="" />
                          </div>
                        </td>
                        <td>
                          <p>Esther Howard</p>
                        </td>
                        <td>
                          <p><a href="#0">yourmail@gmail.com</a></p>
                        </td>
                        <td>
                          <p>Admin Dashboard Design</p>
                        </td>
                        <td>
                          <span class="status-btn close-btn">Close</span>
                        </td>
                        <td>
                          <div class="action">
                            <button class="text-danger">
                              <i class="lni lni-trash-can"></i>
                            </button>
                          </div>
                        </td>
                      </tr>
                      <!-- end table row -->
                      <tr>
                        <td>
                          <div class="employee-image">
                            <img src="assets/images/lead/lead-6.png" alt="" />
                          </div>
                        </td>
                        <td>
                          <p>Anee Doe</p>
                        </td>
                        <td>
                          <p><a href="#0">yourmail@gmail.com</a></p>
                        </td>
                        <td>
                          <p>Space Template Update</p>
                        </td>
                        <td>
                          <span class="status-btn active-btn">Active</span>
                        </td>
                        <td>
                          <div class="action">
                            <button class="text-danger">
                              <i class="lni lni-trash-can"></i>
                            </button>
                          </div>
                        </td>
                      </tr>
                      <!-- end table row -->
                    </tbody>
                  </table>
                  <!-- end table -->
                </div>
              </div>
              <!-- end card -->
            </div>
            <!-- end col -->
          </div>
          <!-- end row -->
        </div>
        <!-- ========== tables-wrapper end ========== -->
      </div>
      <!-- end container -->
    </section>
    <!-- ========== table components end ========== -->

  </main>
  <!-- ======== main-wrapper end =========== -->

  <!-- ========= All Javascript files linkup ======== -->
  <script src="../assets/js/bootstrap.bundle.min.js"></script>
  <script src="../assets/js/Chart.min.js"></script>
  <script src="../assets/js/dynamic-pie-chart.js"></script>
  <script src="../assets/js/moment.min.js"></script>
  <script src="../assets/js/fullcalendar.js"></script>
  <script src="../assets/js/jvectormap.min.js"></script>
  <script src="../assets/js/world-merc.js"></script>
  <script src="../assets/js/polyfill.js"></script>
  <script src="../assets/js/main.js"></script>
</body>

</html>