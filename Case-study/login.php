<?php
session_start();

// Database connection
$host = "localhost";
$user = "root";   // palitan kung may ibang username ka
$pass = "";       // palitan kung may password ang MySQL mo
$db   = "attendance_db";

$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) {
    die("DB Connection failed: " . $conn->connect_error);
}

// REGISTER
if (isset($_POST['register'])) {
    $username     = $_POST['regUsername'];
    $password     = password_hash($_POST['regPassword'], PASSWORD_DEFAULT);
    $student_no   = $_POST['regStudentNo'];
    $student_name = $_POST['regStudentName'];
    $section      = $_POST['regSection'];

    $check = $conn->prepare("SELECT id FROM am_users WHERE username=? OR student_no=?");
    $check->bind_param("ss", $username, $student_no);
    $check->execute();
    $check->store_result();

    if ($check->num_rows > 0) {
        echo "<script>
            window.onload = function(){
                Swal.fire('Error','Username or Student Number already exists!','error');
            }
        </script>";
    } else {
        $stmt = $conn->prepare("INSERT INTO am_users (username,password,student_no,student_name,section) VALUES (?,?,?,?,?)");
        $stmt->bind_param("sssss", $username, $password, $student_no, $student_name, $section);
        if ($stmt->execute()) {
            echo "<script>
                window.onload = function(){
                    Swal.fire('Success','Registration successful! You can now login.','success');
                }
            </script>";
        } else {
            echo "<script>
                window.onload = function(){
                    Swal.fire('Error','Registration failed. Try again.','error');
                }
            </script>";
        }
    }
}

// LOGIN
if (isset($_POST['login'])) {
    $username = $_POST['loginUsername'];
    $password = $_POST['loginPassword'];

    $stmt = $conn->prepare("SELECT id, password, student_name, section FROM am_users WHERE username=?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $stmt->store_result();
    $stmt->bind_result($id, $hashed_pass, $student_name, $section);

    if ($stmt->num_rows > 0) {
        $stmt->fetch();
        if (password_verify($password, $hashed_pass)) {
            $_SESSION['user']    = $student_name;
            $_SESSION['section'] = $section;
            echo "<script>
                window.onload = function(){
                    Swal.fire({
                        icon: 'success',
                        title: 'Login Successful',
                        text: 'Welcome, $student_name!',
                        timer: 2000,
                        showConfirmButton: false
                    }).then(() => {
                        window.location.href = 'attendance.php';
                    });
                }
            </script>";
        } else {
            echo "<script>
                window.onload = function(){
                    Swal.fire('Error','Invalid password!','error');
                }
            </script>";
        }
    } else {
        echo "<script>
            window.onload = function(){
                Swal.fire('Error','User not found!','error');
            }
        </script>";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Attendance Monitoring System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="css/login.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body>
    <!-- === Navbar === -->
    <nav class="navbar navbar-expand-lg navbar-dark fixed-top navbar-custom">
        <div class="container">
            <a class="navbar-brand" href="#">
                <img src="assets/images/UCC_ICON.svg" id="ucc-logo">
                <span class="nav-title">ATTENDANCE MONITORING SYSTEM</span>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <button class="btn login-btn" data-bs-toggle="modal" data-bs-target="#loginModal">
                            <i class="bi bi-box-arrow-in-right"></i> Login
                        </button>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- === Hero Section === -->
    <div class="container">
        <div class="hero-section">
            <h1 class="display-4 fw-bold">UCC Attendance Monitoring System</h1>
            <p class="lead">Track and manage student attendance with our system</p>
            <button class="btn btn-light btn-lg mt-3" data-bs-toggle="modal" data-bs-target="#loginModal">
                Get Started <i class="bi bi-arrow-right"></i>
            </button>
        </div>

        <!-- === Features === -->
        <div class="features-section">
            <div class="row">
                <div class="col-md-4">
                    <div class="feature-card">
                        <div class="feature-icon"><i class="bi bi-clock-history"></i></div>
                        <h3>Real-time Tracking</h3>
                        <p>Monitor student attendance in real-time with our advanced system.</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="feature-card">
                        <div class="feature-icon"><i class="bi bi-bar-chart"></i></div>
                        <h3>Detailed Reports</h3>
                        <p>Generate comprehensive reports for analysis and record-keeping.</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="feature-card">
                        <div class="feature-icon"><i class="bi bi-shield-lock"></i></div>
                        <h3>Secure Access</h3>
                        <p>Role-based access ensures data security and privacy.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- === Login/Register Modal === -->
    <div class="modal fade" id="loginModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Login / Register</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <ul class="nav nav-tabs nav-justified mb-4">
                        <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#login">Login</button></li>
                        <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#register">Register</button></li>
                    </ul>
                    <div class="tab-content">
                        <!-- LOGIN -->
                        <div class="tab-pane fade show active" id="login">
                            <form method="POST">
                                <div class="mb-3">
                                    <label>Username</label>
                                    <input type="text" class="form-control" name="loginUsername" required>
                                </div>
                                <div class="mb-3">
                                    <label>Password</label>
                                    <input type="password" class="form-control" name="loginPassword" required>
                                </div>
                                <button type="submit" class="btn btn-green-primary w-100" name="login">Login</button>
                            </form>
                        </div>
                        <!-- REGISTER -->
                        <div class="tab-pane fade" id="register">
                            <form method="POST">
                                <div class="mb-3">
                                    <label>Full Name</label>
                                    <input type="text" class="form-control" name="regStudentName" required>
                                </div>
                                <div class="mb-3">
                                    <label>Username (Email)</label>
                                    <input type="email" class="form-control" name="regUsername" required>
                                </div>
                                <div class="mb-3">
                                    <label>Password</label>
                                    <input type="password" class="form-control" name="regPassword" required>
                                </div>
                                <div class="mb-3">
                                    <label>Student No.</label>
                                    <input type="text" class="form-control" name="regStudentNo" placeholder="20220532-S" required>
                                </div>
                                <div class="mb-3">
                                    <label>Section</label>
                                    <select class="form-control" name="regSection" required>
                                        <option value="BSIT-4A">BSIT-4A</option>
                                        <option value="BSIT-4B">BSIT-4B</option>
                                        <option value="BSIT-4C">BSIT-4C</option>
                                    </select>
                                </div>
                                <button type="submit" class="btn btn-green-primary w-100" name="register">Register</button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- === Footer === -->
    <footer class="text-center">
        <div class="container">
            <p>© 2025 University of Caloocan City - Attendance Monitoring System</p>
            <p>Contact: admin@ucc.edu.ph | Phone: (032) 255-7777</p>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
