<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit();
}

include('../db_connect.php');

$msg = '';
$msgType = '';

// Handle assignment submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['assign'])) {
    $request_id = intval($_POST['request_id']);
    $staff_id = intval($_POST['staff_id']);
    $truck_id = intval($_POST['truck_id']);
    $assigned_by = $_SESSION['user_id'];

    // Check if request is already assigned
    $check = $conn->prepare("SELECT assignment_id FROM assignments WHERE request_id = ?");
    $check->bind_param('i', $request_id);
    $check->execute();
    $checkRes = $check->get_result();

    if ($checkRes->num_rows > 0) {
        $msg = "This request has already been assigned!";
        $msgType = "error";
    } else {
        // Insert new assignment
        $stmt = $conn->prepare("INSERT INTO assignments (request_id, truck_id, staff_id, assigned_by) VALUES (?, ?, ?, ?)");
        $stmt->bind_param('iiii', $request_id, $truck_id, $staff_id, $assigned_by);
        if ($stmt->execute()) {
            // Update truck status to "Busy"
            $stmt2 = $conn->prepare("UPDATE trucks SET status='Busy' WHERE truck_id = ?");
            $stmt2->bind_param('i', $truck_id);
            $stmt2->execute();

            // Update request status to "Approved"
            $stmt3 = $conn->prepare("UPDATE waste_requests SET status='Approved' WHERE request_id = ?");
            $stmt3->bind_param('i', $request_id);
            $stmt3->execute();

            $msg = "Assignment successful!";
            $msgType = "success";
        } else {
            $msg = "Error assigning request: " . $stmt->error;
            $msgType = "error";
        }
    }
}

// Handle assignment completion
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['complete'])) {
    $assignment_id = intval($_POST['assignment_id']);

    // Get truck_id from assignment
    $getTruck = $conn->prepare("SELECT truck_id, request_id FROM assignments WHERE assignment_id = ?");
    $getTruck->bind_param('i', $assignment_id);
    $getTruck->execute();
    $result = $getTruck->get_result()->fetch_assoc();

    if ($result) {
        // Update assignment status
        $stmt = $conn->prepare("UPDATE assignments SET status='Completed' WHERE assignment_id = ?");
        $stmt->bind_param('i', $assignment_id);
        $stmt->execute();

        // Update truck status to Available
        $stmt2 = $conn->prepare("UPDATE trucks SET status='Available' WHERE truck_id = ?");
        $stmt2->bind_param('i', $result['truck_id']);
        $stmt2->execute();

        // Update request status to Collected
        $stmt3 = $conn->prepare("UPDATE waste_requests SET status='Collected' WHERE request_id = ?");
        $stmt3->bind_param('i', $result['request_id']);
        $stmt3->execute();

        $msg = "Assignment marked as completed!";
        $msgType = "success";
    }
}

// Fetch data for dropdowns
$pendingRequests = $conn->query("
    SELECT wr.request_id, wr.waste_type, wr.quantity_kg, wr.address, u.full_name 
    FROM waste_requests wr
    JOIN users u ON wr.user_id = u.user_id
    WHERE wr.status='Pending' 
    ORDER BY wr.request_date DESC
");
$availableStaff = $conn->query("SELECT staff_id, name, phone, position FROM staff WHERE status='Active' ORDER BY name");
$availableTrucks = $conn->query("SELECT truck_id, truck_number, capacity_kg FROM trucks WHERE status='Available' ORDER BY truck_number");

// Fetch all assignments with details
$assignments = $conn->query("
    SELECT a.assignment_id, wr.request_id, wr.waste_type, wr.quantity_kg, wr.address, 
           u.full_name AS requester_name, s.name AS staff_name, t.truck_number, 
           a.status AS assignment_status, wr.status AS request_status, a.assigned_date
    FROM assignments a
    JOIN waste_requests wr ON a.request_id = wr.request_id
    JOIN users u ON wr.user_id = u.user_id
    LEFT JOIN staff s ON a.staff_id = s.staff_id
    LEFT JOIN trucks t ON a.truck_id = t.truck_id
    ORDER BY a.assigned_date DESC
    LIMIT 20
");

// Fetch statistics
$total_assignments = $conn->query("SELECT COUNT(*) AS c FROM assignments")->fetch_assoc()['c'] ?? 0;
$pending_assignments = $conn->query("SELECT COUNT(*) AS c FROM assignments WHERE status='Assigned'")->fetch_assoc()['c'] ?? 0;
$completed_assignments = $conn->query("SELECT COUNT(*) AS c FROM assignments WHERE status='Completed'")->fetch_assoc()['c'] ?? 0;
$pending_requests = $conn->query("SELECT COUNT(*) AS c FROM waste_requests WHERE status='Pending'")->fetch_assoc()['c'] ?? 0;
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Assign Collection Tasks</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f5f7fa;
        }

        .dashboard-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 1.5rem 2rem;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }

        .header-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 1rem;
        }

        .header-left h1 {
            font-size: 1.8rem;
            margin-bottom: 0.3rem;
        }

        .admin-info {
            font-size: 0.9rem;
            opacity: 0.95;
        }

        .dashboard-clock {
            font-size: 0.95rem;
            font-weight: 500;
        }

        .btn {
            background: white;
            color: #667eea;
            padding: 0.6rem 1.2rem;
            border-radius: 6px;
            text-decoration: none;
            font-weight: 600;
            transition: transform 0.2s;
            display: inline-block;
            border: none;
            cursor: pointer;
        }

        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
        }

        main {
            padding: 2rem;
            max-width: 1400px;
            margin: 0 auto;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: white;
            padding: 1.5rem;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
            display: flex;
            align-items: center;
            gap: 1rem;
            transition: transform 0.2s;
            border-left: 4px solid;
        }

        .stat-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 4px 16px rgba(0, 0, 0, 0.12);
        }

        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.8rem;
            flex-shrink: 0;
        }

        .stat-content h3 {
            font-size: 2rem;
            color: #2d3436;
            margin-bottom: 0.3rem;
        }

        .stat-content p {
            color: #636e72;
            font-size: 0.85rem;
            font-weight: 500;
        }

        .card-total {
            border-left-color: #3498db;
        }

        .card-total .stat-icon {
            background: #e3f2fd;
            color: #3498db;
        }

        .card-pending {
            border-left-color: #f39c12;
        }

        .card-pending .stat-icon {
            background: #fff3e0;
            color: #f39c12;
        }

        .card-completed {
            border-left-color: #27ae60;
        }

        .card-completed .stat-icon {
            background: #e8f5e9;
            color: #27ae60;
        }

        .card-requests {
            border-left-color: #e74c3c;
        }

        .card-requests .stat-icon {
            background: #ffebee;
            color: #e74c3c;
        }

        .alert {
            padding: 1rem 1.5rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        .form-card {
            background: white;
            padding: 2rem;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
            margin-bottom: 2rem;
        }

        .form-card h2 {
            font-size: 1.3rem;
            margin-bottom: 1.5rem;
            color: #2d3436;
        }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 1rem;
        }

        .form-group {
            margin-bottom: 1rem;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 600;
            color: #2d3436;
            font-size: 0.9rem;
        }

        .form-group select {
            width: 100%;
            padding: 0.75rem;
            border: 1px solid #ddd;
            border-radius: 6px;
            font-size: 0.95rem;
        }

        .form-group select:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 0.75rem 1.5rem;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 600;
            font-size: 0.95rem;
            transition: transform 0.2s;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(102, 126, 234, 0.4);
        }

        .table-card {
            background: white;
            padding: 1.5rem;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
            overflow-x: auto;
        }

        .table-card h2 {
            font-size: 1.3rem;
            margin-bottom: 1rem;
            color: #2d3436;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th,
        td {
            padding: 1rem;
            text-align: left;
            border-bottom: 1px solid #eee;
        }

        th {
            background: #f8f9fa;
            font-weight: 600;
            color: #2d3436;
            font-size: 0.85rem;
        }

        tr:hover {
            background: #f8f9fa;
        }

        .status-badge {
            padding: 0.3rem 0.8rem;
            border-radius: 12px;
            font-size: 0.75rem;
            font-weight: 600;
            display: inline-block;
        }

        .status-Assigned {
            background: #fff3cd;
            color: #856404;
        }

        .status-Completed {
            background: #d4edda;
            color: #155724;
        }

        .status-Canceled {
            background: #f8d7da;
            color: #721c24;
        }

        .status-Pending {
            background: #e3f2fd;
            color: #0c5460;
        }

        .status-Approved {
            background: #d1ecf1;
            color: #0c5460;
        }

        .status-Collected {
            background: #d6d8db;
            color: #383d41;
        }

        .btn-complete {
            background: #28a745;
            color: white;
            padding: 0.4rem 0.8rem;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 0.85rem;
        }

        .btn-complete:hover {
            background: #218838;
        }

        .no-data {
            text-align: center;
            padding: 2rem;
            color: #999;
        }

        @media (max-width: 768px) {
            .dashboard-header {
                padding: 1rem;
            }

            .header-left h1 {
                font-size: 1.4rem;
            }

            main {
                padding: 1rem;
            }

            .stats-grid {
                grid-template-columns: 1fr;
            }

            .form-grid {
                grid-template-columns: 1fr;
            }

            .stat-card {
                padding: 1rem;
            }

            .stat-icon {
                width: 50px;
                height: 50px;
                font-size: 1.4rem;
            }

            .stat-content h3 {
                font-size: 1.5rem;
            }

            table {
                font-size: 0.85rem;
            }

            th,
            td {
                padding: 0.75rem 0.5rem;
            }
        }
    </style>
</head>

<body>
    <header class="dashboard-header">
        <div class="header-content">
            <div class="header-left">
                <h1><i class="fas fa-tasks"></i> Assign Collection Tasks</h1>
                <div class="admin-info">Admin: <?= htmlspecialchars($_SESSION['name'] ?? 'Guest') ?></div>
            </div>
            <div class="dashboard-clock" id="dashboardClock"></div>
            <a href="dashboard.php" class="btn"><i class="fas fa-arrow-left"></i> Back to Dashboard</a>
        </div>
    </header>

    <main>
        <?php if (!empty($msg)): ?>
            <div class="alert alert-<?= $msgType ?>">
                <i class="fas fa-<?= $msgType === 'success' ? 'check-circle' : 'exclamation-triangle' ?>"></i>
                <?= htmlspecialchars($msg) ?>
            </div>
        <?php endif; ?>

        <!-- Statistics Cards -->
        <div class="stats-grid">
            <div class="stat-card card-total">
                <div class="stat-icon"><i class="fas fa-clipboard-list"></i></div>
                <div class="stat-content">
                    <h3><?= number_format($total_assignments) ?></h3>
                    <p>Total Assignments</p>
                </div>
            </div>
            <div class="stat-card card-pending">
                <div class="stat-icon"><i class="fas fa-clock"></i></div>
                <div class="stat-content">
                    <h3><?= number_format($pending_assignments) ?></h3>
                    <p>Pending Tasks</p>
                </div>
            </div>
            <div class="stat-card card-completed">
                <div class="stat-icon"><i class="fas fa-check-circle"></i></div>
                <div class="stat-content">
                    <h3><?= number_format($completed_assignments) ?></h3>
                    <p>Completed Tasks</p>
                </div>
            </div>
            <div class="stat-card card-requests">
                <div class="stat-icon"><i class="fas fa-exclamation-circle"></i></div>
                <div class="stat-content">
                    <h3><?= number_format($pending_requests) ?></h3>
                    <p>Unassigned Requests</p>
                </div>
            </div>
        </div>

        <!-- Assignment Form -->
        <div class="form-card">
            <h2><i class="fas fa-plus-circle"></i> Create New Assignment</h2>
            <form method="post">
                <div class="form-grid">
                    <div class="form-group">
                        <label for="request_id"><i class="fas fa-file-alt"></i> Select Request</label>
                        <select name="request_id" id="request_id" required>
                            <option value="">-- Select Request --</option>
                            <?php while ($req = $pendingRequests->fetch_assoc()): ?>
                                <option value="<?= $req['request_id'] ?>">
                                    #<?= $req['request_id'] ?> - <?= htmlspecialchars($req['full_name']) ?> |
                                    <?= htmlspecialchars($req['waste_type']) ?> (<?= htmlspecialchars($req['quantity_kg']) ?> kg) -
                                    <?= htmlspecialchars($req['address']) ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="staff_id"><i class="fas fa-user"></i> Assign Staff Member</label>
                        <select name="staff_id" id="staff_id" required>
                            <option value="">-- Select Staff --</option>
                            <?php while ($s = $availableStaff->fetch_assoc()): ?>
                                <option value="<?= $s['staff_id'] ?>">
                                    <?= htmlspecialchars($s['name']) ?> - <?= htmlspecialchars($s['position'] ?? 'Staff') ?>
                                    <?= $s['phone'] ? ' (' . htmlspecialchars($s['phone']) . ')' : '' ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="truck_id"><i class="fas fa-truck"></i> Assign Truck</label>
                        <select name="truck_id" id="truck_id" required>
                            <option value="">-- Select Truck --</option>
                            <?php while ($t = $availableTrucks->fetch_assoc()): ?>
                                <option value="<?= $t['truck_id'] ?>">
                                    <?= htmlspecialchars($t['truck_number']) ?>
                                    (Capacity: <?= number_format($t['capacity_kg']) ?> kg)
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                </div>
                <button type="submit" name="assign" class="btn-primary">
                    <i class="fas fa-plus"></i> Create Assignment
                </button>
            </form>
        </div>

        <!-- Current Assignments -->
        <div class="table-card">
            <h2><i class="fas fa-list"></i> Recent Assignments</h2>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Request</th>
                        <th>Requester</th>
                        <th>Waste Type</th>
                        <th>Quantity</th>
                        <th>Staff</th>
                        <th>Truck</th>
                        <th>Assignment Status</th>
                        <th>Request Status</th>
                        <th>Date</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($assignments->num_rows > 0): ?>
                        <?php while ($a = $assignments->fetch_assoc()): ?>
                            <tr>
                                <td><?= $a['assignment_id'] ?></td>
                                <td><strong>#<?= $a['request_id'] ?></strong></td>
                                <td><?= htmlspecialchars($a['requester_name']) ?></td>
                                <td><?= htmlspecialchars($a['waste_type']) ?></td>
                                <td><?= htmlspecialchars($a['quantity_kg']) ?> kg</td>
                                <td><?= htmlspecialchars($a['staff_name']) ?></td>
                                <td><?= htmlspecialchars($a['truck_number']) ?></td>
                                <td>
                                    <span class="status-badge status-<?= $a['assignment_status'] ?>">
                                        <?= htmlspecialchars($a['assignment_status']) ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="status-badge status-<?= $a['request_status'] ?>">
                                        <?= htmlspecialchars($a['request_status']) ?>
                                    </span>
                                </td>
                                <td><?= date('M d, Y', strtotime($a['assigned_date'])) ?></td>
                                <td>
                                    <?php if ($a['assignment_status'] === 'Assigned'): ?>
                                        <form method="post" style="display:inline;">
                                            <input type="hidden" name="assignment_id" value="<?= $a['assignment_id'] ?>">
                                            <button type="submit" name="complete" class="btn-complete"
                                                onclick="return confirm('Mark this assignment as completed?')">
                                                <i class="fas fa-check"></i> Complete
                                            </button>
                                        </form>
                                    <?php else: ?>
                                        <span style="color: #999; font-size: 0.85rem;">Completed</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="11" class="no-data">No assignments found.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </main>

    <script>
        // Clock Update
        function updateClock() {
            const now = new Date();
            const options = {
                weekday: 'long',
                year: 'numeric',
                month: 'long',
                day: 'numeric'
            };
            const date = now.toLocaleDateString(undefined, options);
            const time = now.toLocaleTimeString();
            document.getElementById('dashboardClock').innerHTML = `${date} | ${time}`;
        }
        setInterval(updateClock, 1000);
        updateClock();
    </script>
</body>

</html>
<?php $conn->close(); ?>