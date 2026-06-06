<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'staff') {
    header('Location: ../login.php');
    exit();
}
include('../db_connect.php');

$user_id = $_SESSION['user_id'];

// Check if staff record exists, if not create one
$staff_check = $conn->query("SELECT * FROM staff WHERE staff_id = $user_id");
if ($staff_check->num_rows === 0) {
    // Create staff record if it doesn't exist
    $user_info = $conn->query("SELECT full_name, phone FROM users WHERE user_id = $user_id")->fetch_assoc();
    $conn->query("INSERT INTO staff (staff_id, name, phone, position, status) VALUES ($user_id, '{$user_info['full_name']}', '{$user_info['phone']}', 'Collection Staff', 'Active')");
}

// Fetch staff's details
$staff = $conn->query("SELECT * FROM staff WHERE staff_id = $user_id")->fetch_assoc();
$truck_id = $staff['truck_id'];

// Fetch assignments
$assignments = $conn->query("
    SELECT a.assignment_id, wr.request_id, wr.waste_type, wr.quantity_kg, wr.address, wr.status AS request_status, a.status AS assignment_status
    FROM assignments a
    JOIN waste_requests wr ON a.request_id = wr.request_id
    WHERE a.staff_id = $user_id AND a.status IN ('Assigned', 'In Progress')
    ORDER BY a.assigned_date DESC
");

// Count statistics
$total_assigned = $conn->query("SELECT COUNT(*) as count FROM assignments WHERE staff_id = $user_id AND status = 'Assigned'")->fetch_assoc()['count'];
$in_progress = $conn->query("SELECT COUNT(*) as count FROM assignments WHERE staff_id = $user_id AND status = 'In Progress'")->fetch_assoc()['count'];
$completed_today = $conn->query("SELECT COUNT(*) as count FROM assignments WHERE staff_id = $user_id AND status = 'Completed' AND DATE(assigned_date) = CURDATE()")->fetch_assoc()['count'];

// Fetch truck details if assigned
$truck = null;
if ($truck_id) {
    $truck = $conn->query("SELECT * FROM trucks WHERE truck_id = $truck_id")->fetch_assoc();
}

// Handle status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $assignment_id = $_POST['assignment_id'];
    $new_status = $_POST['status'];

    $stmt = $conn->prepare("UPDATE assignments SET status = ? WHERE assignment_id = ?");
    $stmt->bind_param("si", $new_status, $assignment_id);
    $stmt->execute();

    if ($new_status === 'Completed') {
        $conn->query("UPDATE waste_requests SET status = 'Collected' WHERE request_id = (SELECT request_id FROM assignments WHERE assignment_id = $assignment_id)");
    }

    header("Location: dashboard.php?success=1");
    exit();
}

$success_msg = isset($_GET['success']) ? "Status updated successfully!" : "";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Staff Dashboard - Smart Waste Management</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="dashboard-page">
    <!-- Sidebar -->
    <aside class="sidebar">
        <div class="sidebar-header">
            <div class="logo">
                <i class="fas fa-recycle"></i>
                <span>SmartWaste</span>
            </div>
        </div>
        
        <nav class="sidebar-nav">
            <a href="dashboard.php" class="nav-item active">
                <i class="fas fa-tachometer-alt"></i>
                <span>Dashboard</span>
            </a>
            <a href="#" class="nav-item">
                <i class="fas fa-tasks"></i>
                <span>My Assignments</span>
            </a>
            <a href="#" class="nav-item">
                <i class="fas fa-truck"></i>
                <span>My Truck</span>
            </a>
            <a href="#" class="nav-item">
                <i class="fas fa-history"></i>
                <span>History</span>
            </a>
            <a href="#" class="nav-item">
                <i class="fas fa-user"></i>
                <span>Profile</span>
            </a>
        </nav>

        <div class="sidebar-footer">
            <a href="../logout.php" class="nav-item logout">
                <i class="fas fa-sign-out-alt"></i>
                <span>Logout</span>
            </a>
        </div>
    </aside>

    <!-- Main Content -->
    <main class="main-content">
        <!-- Top Bar -->
        <header class="top-bar">
            <div class="top-bar-left">
                <button class="menu-toggle" id="sidebarToggle">
                    <i class="fas fa-bars"></i>
                </button>
                <h1>Staff Dashboard</h1>
            </div>
            <div class="top-bar-right">
                <div class="user-info">
                    <div class="user-avatar">
                        <i class="fas fa-user-circle"></i>
                    </div>
                    <div class="user-details">
                        <span class="user-name"><?= htmlspecialchars($_SESSION['name']) ?></span>
                        <span class="user-role">Collection Staff</span>
                    </div>
                </div>
            </div>
        </header>

        <!-- Dashboard Content -->
        <div class="dashboard-container">
            <?php if ($success_msg): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    <?= htmlspecialchars($success_msg) ?>
                </div>
            <?php endif; ?>

            <!-- Statistics Cards -->
            <div class="stats-grid">
                <div class="stat-card stat-primary">
                    <div class="stat-icon">
                        <i class="fas fa-clipboard-list"></i>
                    </div>
                    <div class="stat-details">
                        <h3><?= $total_assigned ?></h3>
                        <p>Assigned Tasks</p>
                    </div>
                </div>

                <div class="stat-card stat-warning">
                    <div class="stat-icon">
                        <i class="fas fa-spinner"></i>
                    </div>
                    <div class="stat-details">
                        <h3><?= $in_progress ?></h3>
                        <p>In Progress</p>
                    </div>
                </div>

                <div class="stat-card stat-success">
                    <div class="stat-icon">
                        <i class="fas fa-check-double"></i>
                    </div>
                    <div class="stat-details">
                        <h3><?= $completed_today ?></h3>
                        <p>Completed Today</p>
                    </div>
                </div>

                <div class="stat-card stat-info">
                    <div class="stat-icon">
                        <i class="fas fa-truck"></i>
                    </div>
                    <div class="stat-details">
                        <h3><?= $truck ? htmlspecialchars($truck['truck_number']) : 'N/A' ?></h3>
                        <p>Assigned Truck</p>
                    </div>
                </div>
            </div>

            <!-- Truck Information Card -->
            <div class="card truck-info-card">
                <div class="card-header">
                    <h2><i class="fas fa-truck"></i> Assigned Truck Information</h2>
                </div>
                <div class="card-body">
                    <?php if ($truck): ?>
                        <div class="truck-details">
                            <div class="truck-detail-item">
                                <div class="detail-icon">
                                    <i class="fas fa-hashtag"></i>
                                </div>
                                <div class="detail-content">
                                    <span class="detail-label">Truck Number</span>
                                    <span class="detail-value"><?= htmlspecialchars($truck['truck_number']) ?></span>
                                </div>
                            </div>
                            <div class="truck-detail-item">
                                <div class="detail-icon">
                                    <i class="fas fa-user"></i>
                                </div>
                                <div class="detail-content">
                                    <span class="detail-label">Driver Name</span>
                                    <span class="detail-value"><?= htmlspecialchars($truck['driver_name']) ?></span>
                                </div>
                            </div>
                            <div class="truck-detail-item">
                                <div class="detail-icon">
                                    <i class="fas fa-weight"></i>
                                </div>
                                <div class="detail-content">
                                    <span class="detail-label">Capacity</span>
                                    <span class="detail-value"><?= number_format($truck['capacity_kg'], 2) ?> kg</span>
                                </div>
                            </div>
                            <div class="truck-detail-item">
                                <div class="detail-icon">
                                    <i class="fas fa-info-circle"></i>
                                </div>
                                <div class="detail-content">
                                    <span class="detail-label">Status</span>
                                    <span class="detail-value status-badge status-<?= strtolower($truck['status']) ?>">
                                        <?= htmlspecialchars($truck['status']) ?>
                                    </span>
                                </div>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="empty-state">
                            <i class="fas fa-truck-loading"></i>
                            <h3>No Truck Assigned</h3>
                            <p>Please contact your administrator to get a truck assigned to you.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Current Assignments -->
            <div class="card assignments-card">
                <div class="card-header">
                    <h2><i class="fas fa-tasks"></i> Current Assignments</h2>
                    <span class="badge"><?= $assignments->num_rows ?> Active</span>
                </div>
                <div class="card-body">
                    <?php if ($assignments->num_rows > 0): ?>
                        <div class="table-responsive">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Waste Type</th>
                                        <th>Quantity</th>
                                        <th>Address</th>
                                        <th>Request Status</th>
                                        <th>Assignment Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while($a = $assignments->fetch_assoc()): ?>
                                        <tr>
                                            <td data-label="ID">#<?= $a['request_id'] ?></td>
                                            <td data-label="Waste Type">
                                                <span class="waste-type">
                                                    <i class="fas fa-recycle"></i>
                                                    <?= htmlspecialchars($a['waste_type']) ?>
                                                </span>
                                            </td>
                                            <td data-label="Quantity"><?= number_format($a['quantity_kg'], 2) ?> kg</td>
                                            <td data-label="Address">
                                                <div class="address-cell">
                                                    <i class="fas fa-map-marker-alt"></i>
                                                    <?= htmlspecialchars($a['address']) ?>
                                                </div>
                                            </td>
                                            <td data-label="Request Status">
                                                <span class="status-badge status-<?= strtolower(str_replace(' ', '-', $a['request_status'])) ?>">
                                                    <?= htmlspecialchars($a['request_status']) ?>
                                                </span>
                                            </td>
                                            <td data-label="Assignment Status">
                                                <span class="status-badge status-<?= strtolower(str_replace(' ', '-', $a['assignment_status'])) ?>">
                                                    <?= htmlspecialchars($a['assignment_status']) ?>
                                                </span>
                                            </td>
                                            <td data-label="Actions">
                                                <form method="post" class="status-form">
                                                    <input type="hidden" name="assignment_id" value="<?= $a['assignment_id'] ?>">
                                                    <select name="status" class="status-select">
                                                        <option value="Assigned" <?= $a['assignment_status'] === 'Assigned' ? 'selected' : '' ?>>Assigned</option>
                                                        <option value="In Progress" <?= $a['assignment_status'] === 'In Progress' ? 'selected' : '' ?>>In Progress</option>
                                                        <option value="Completed" <?= $a['assignment_status'] === 'Completed' ? 'selected' : '' ?>>Completed</option>
                                                    </select>
                                                    <button type="submit" name="update_status" class="btn btn-update">
                                                        <i class="fas fa-save"></i> Update
                                                    </button>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="empty-state">
                            <i class="fas fa-inbox"></i>
                            <h3>No Active Assignments</h3>
                            <p>You don't have any active assignments at the moment. Check back later or contact your administrator.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </main>

    <script>
        // Sidebar toggle for mobile
        const sidebarToggle = document.getElementById('sidebarToggle');
        const sidebar = document.querySelector('.sidebar');
        const mainContent = document.querySelector('.main-content');

        sidebarToggle.addEventListener('click', () => {
            sidebar.classList.toggle('active');
            mainContent.classList.toggle('sidebar-active');
        });

        // Close sidebar when clicking outside on mobile
        document.addEventListener('click', (e) => {
            if (window.innerWidth <= 768) {
                if (!sidebar.contains(e.target) && !sidebarToggle.contains(e.target)) {
                    sidebar.classList.remove('active');
                    mainContent.classList.remove('sidebar-active');
                }
            }
        });

        // Auto-hide success message
        setTimeout(() => {
            const alert = document.querySelector('.alert-success');
            if (alert) {
                alert.style.opacity = '0';
                setTimeout(() => alert.remove(), 300);
            }
        }, 3000);
    </script>
</body>
</html>
