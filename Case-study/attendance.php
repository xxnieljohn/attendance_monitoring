<?php
session_start();
if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit();
}

// Database connection
$host = "localhost";
$user = "root";
$pass = "";
$db   = "attendance_db";

$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) {
    die("DB Connection failed: " . $conn->connect_error);
}

$student_name = $_SESSION['user'];
$section = $_SESSION['section'];

// Check if attendance_records table exists, if not create it
$table_check = $conn->query("SHOW TABLES LIKE 'attendance_records'");
if ($table_check->num_rows == 0) {
    $create_table = "CREATE TABLE attendance_records (
        id INT(11) AUTO_INCREMENT PRIMARY KEY,
        student_no VARCHAR(20) NOT NULL,
        student_name VARCHAR(50) NOT NULL,
        section VARCHAR(50) NOT NULL,
        action VARCHAR(10) NOT NULL,
        timestamp DATETIME NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )";
    $conn->query($create_table);
}

// Fetch student number for QR code
$stmt = $conn->prepare("SELECT student_no FROM am_users WHERE student_name = ?");
$stmt->bind_param("s", $student_name);
$stmt->execute();
$stmt->bind_result($student_no);
$stmt->fetch();
$stmt->close();

// Handle QR attendance via AJAX
if (isset($_POST['qr_scan'])) {
    $scanned_no = $_POST['qr_scan'];
    $current_time = date('Y-m-d H:i:s');

    // check if student exists
    $check = $conn->prepare("SELECT student_name, section FROM am_users WHERE student_no = ?");
    $check->bind_param("s", $scanned_no);
    $check->execute();
    $check->store_result();

    if ($check->num_rows > 0) {
        $check->bind_result($scanned_name, $scanned_section);
        $check->fetch();

        // check last action today
        $today = date('Y-m-d');
        $stmt = $conn->prepare("SELECT action FROM attendance_records 
                                WHERE student_no=? AND DATE(timestamp)=? 
                                ORDER BY timestamp DESC LIMIT 1");
        $stmt->bind_param("ss", $scanned_no, $today);
        $stmt->execute();
        $result = $stmt->get_result();
        $lastAction = $result->fetch_assoc();

        $action = "Time In";
        if ($lastAction && $lastAction['action'] === "Time In") {
            $action = "Time Out";
        }

        // insert record
        $insert = $conn->prepare("INSERT INTO attendance_records (student_no, student_name, section, action, timestamp) 
                                  VALUES (?,?,?,?,?)");
        $insert->bind_param("sssss", $scanned_no, $scanned_name, $scanned_section, $action, $current_time);
        if ($insert->execute()) {
            echo json_encode(["status"=>"success","action"=>$action,"time"=>date('h:i A')]);
        } else {
            echo json_encode(["status"=>"error","msg"=>"DB insert failed"]);
        }
    } else {
        echo json_encode(["status"=>"error","msg"=>"Student not found"]);
    }
    exit();
}

// Fetch attendance history
$history_stmt = $conn->prepare("SELECT action, timestamp FROM attendance_records WHERE student_no = ? ORDER BY timestamp DESC LIMIT 10");
$history_stmt->bind_param("s", $student_no);
$history_stmt->execute();
$history_result = $history_stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Attendance - UCC AMS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html5-qrcode/2.3.4/html5-qrcode.min.js"></script>
    <style>
        :root {
            --ucc-green-primary: #388e3c;
            --ucc-green: #28a745;
            --ucc-light: #f8f9fa;
        }
        .navbar-custom {
            background: linear-gradient(135deg, var(--ucc-green-primary));
        }
        .attendance-card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }
        .section-badge {
            background: var(--ucc-green-primary);
            color: white;
            padding: 8px 15px;
            border-radius: 20px;
            font-size: 0.9em;
        }
        #qr-scanner {
            width: 100%;
            max-width: 400px;
            margin: 0 auto;
            border: 2px dashed #ccc;
            border-radius: 10px;
            padding: 20px;
        }
        .history-item {
            border-left: 4px solid var(--ucc-green);
            padding-left: 15px;
            margin-bottom: 10px;
        }
        .time-in { border-left-color: var(--ucc-green); }
        .time-out { border-left-color: #dc3545; }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark navbar-custom">
        <div class="container">
            <a class="navbar-brand" href="#">
                <img src="assets/images/UCC_ICON.svg" height="40" class="d-inline-block align-top" alt="UCC Logo">
                <span class="nav-title">ATTENDANCE MONITORING SYSTEM</span>
            </a>
            <div class="navbar-nav ms-auto">
                <span class="navbar-text me-3">
                    Welcome, <strong><?php echo $student_name; ?></strong>
                </span>
                <a href="logout.php" class="btn btn-outline-light btn-sm">
                    <i class="bi bi-box-arrow-right"></i> Logout
                </a>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <!-- Welcome Section -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="card attendance-card">
                    <div class="card-body text-center">
                        <h2>Welcome, <?php echo $student_name; ?>!</h2>
                        <span class="section-badge"><?php echo $section; ?></span>
                        <p class="text-muted mt-2">Student No: <?php echo $student_no; ?></p>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <!-- Left Column - QR Scanner -->
            <div class="col-md-6">
                <div class="card attendance-card">
                    <div class="card-header">
                        <h4 class="mb-0"><i class="bi bi-qr-code-scan"></i> Scan QR Code</h4>
                    </div>
                    <div class="card-body text-center">
                        <div id="qr-scanner" class="mb-3"></div>
                        <button onclick="startScanner()" class="btn btn-success btn-sm">
                            <i class="bi bi-camera"></i> Start Scanner
                        </button>
                        <button onclick="stopScanner()" class="btn btn-secondary btn-sm">
                            <i class="bi bi-stop-circle"></i> Stop Scanner
                        </button>
                        <p class="text-muted mt-2">Current Time: <span id="current-time"><?php echo date('h:i A'); ?></span></p>
                    </div>
                </div>
            </div>

            <!-- Right Column - History & Section -->
            <div class="col-md-6">
                <div class="card attendance-card">
                    <div class="card-header">
                        <h4 class="mb-0"><i class="bi bi-list-check"></i> Recent Attendance</h4>
                    </div>
                    <div class="card-body">
                        <?php if ($history_result->num_rows > 0): ?>
                            <div class="history-list">
                                <?php while($row = $history_result->fetch_assoc()): ?>
                                    <div class="history-item <?php echo strtolower(str_replace(' ', '-', $row['action'])); ?>">
                                        <div class="d-flex justify-content-between">
                                            <strong><?php echo $row['action']; ?></strong>
                                            <span class="text-muted"><?php echo date('M j, h:i A', strtotime($row['timestamp'])); ?></span>
                                        </div>
                                        <small class="text-muted"><?php echo date('F j, Y', strtotime($row['timestamp'])); ?></small>
                                    </div>
                                <?php endwhile; ?>
                            </div>
                        <?php else: ?>
                            <p class="text-muted text-center">No attendance records found.</p>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Section Attendance Summary -->
<!-- Section Attendance Summary -->
<div class="card attendance-card mt-4">
    <div class="card-header">
        <h4 class="mb-0"><i class="bi bi-people"></i> <?php echo $section; ?> Attendance Today</h4>
    </div>
    <div class="card-body">
        <?php
        $today = date('Y-m-d');
        $section_stmt = $conn->prepare("
            SELECT student_no, student_name, 
                   MAX(CASE WHEN action = 'Time In' THEN TIME(timestamp) END) as time_in,
                   MAX(CASE WHEN action = 'Time Out' THEN TIME(timestamp) END) as time_out
            FROM attendance_records 
            WHERE section = ? AND DATE(timestamp) = ?
            GROUP BY student_no, student_name
            ORDER BY time_in DESC
        ");
        $section_stmt->bind_param("ss", $section, $today);
        $section_stmt->execute();
        $section_result = $section_stmt->get_result();
        ?>
        
        <div class="table-responsive">
            <table class="table table-sm">
                <thead>
                    <tr>
                        <th>Student No</th>
                        <th>Student</th>
                        <th>Time In</th>
                        <th>Time Out</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($student = $section_result->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo $student['student_no']; ?></td>
                            <td><?php echo $student['student_name']; ?></td>
                            <td>
                                <span class="badge bg-success">
                                    <?php echo $student['time_in'] ? date('h:i A', strtotime($student['time_in'])) : '-'; ?>
                                </span>
                            </td>
                            <td>
                                <span class="badge bg-danger">
                                    <?php echo $student['time_out'] ? date('h:i A', strtotime($student['time_out'])) : '-'; ?>
                                </span>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Update current time
        function updateTime() {
            const now = new Date();
            document.getElementById('current-time').textContent = 
                now.toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit' });
        }
        setInterval(updateTime, 1000);

        // QR Scanner functionality
        let html5QrcodeScanner;
        function startScanner() {
            html5QrcodeScanner = new Html5QrcodeScanner("qr-scanner", { fps: 10, qrbox: 250 });
            html5QrcodeScanner.render((decodedText) => {
                fetch("attendance.php", {
                    method: "POST",
                    headers: { "Content-Type": "application/x-www-form-urlencoded" },
                    body: "qr_scan=" + encodeURIComponent(decodedText)
                })
                .then(res => res.json())
                .then(data => {
                    if (data.status === "success") {
                        Swal.fire({
                            icon: "success",
                            title: data.action + " Recorded",
                            text: "at " + data.time,
                            timer: 2000,
                            showConfirmButton: false
                        }).then(() => location.reload());
                    } else {
                        Swal.fire({
                            icon: "error",
                            title: "Failed",
                            text: data.msg
                        });
                    }
                })
                .catch(err => console.error(err));

                stopScanner();
            });
        }
        function stopScanner() {
            if (html5QrcodeScanner) {
                html5QrcodeScanner.clear().catch(error => {
                    console.error("Failed to clear QR scanner", error);
                });
            }
        }
    </script>
</body>
</html>
