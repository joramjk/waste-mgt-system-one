<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit();
}
include('../db_connect.php');

$msg = '';
$msgType = '';

// Handle staff actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_staff'])) {
        $name = $_POST['name'];
        $phone = $_POST['phone'];
        $position = $_POST['position'];
        $truck_id = $_POST['truck_id'] ?: NULL;
        $status = $_POST['status'];

        $stmt = $conn->prepare("INSERT INTO staff (name, phone, position, truck_id, status) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("sssis", $name, $phone, $position, $truck_id, $status);

        if ($stmt->execute()) {
            $msg = "Staff member added successfully!";
            $msgType = "success";
        } else {
            $msg = "Error: " . $stmt->error;
            $msgType = "error";
        }
    } elseif (isset($_POST['update_staff'])) {
        $staff_id = $_POST['staff_id'];
        $name = $_POST['name'];
        $phone = $_POST['phone'];
        $position = $_POST['position'];
        $truck_id = $_POST['truck_id'] ?: NULL;
        $status = $_POST['status'];

        $stmt = $conn->prepare("UPDATE staff SET name=?, phone=?, position=?, truck_id=?, status=? WHERE staff_id=?");
        $stmt->bind_param("sssisi", $name, $phone, $position, $truck_id, $status, $staff_id);

        if ($stmt->execute()) {
            $msg = "Staff member updated successfully!";
            $msgType = "success";
        } else {
            $msg = "Error: " . $stmt->error;
            $msgType = "error";
        }
    } elseif (isset($_POST['delete_staff'])) {
        $staff_id = $_POST['staff_id'];

        // Check if staff is assigned to any active assignments
        $check = $conn->prepare("SELECT COUNT(*) AS cnt FROM assignments WHERE staff_id = ? AND status='Assigned'");
        $check->bind_param("i", $staff_id);
        $check->execute();
        $count = $check->get_result()->fetch_assoc()['cnt'];

        if ($count > 0) {
            $msg = "Cannot delete staff: They have active assignments.";
            $msgType = "error";
        } else {
            $stmt = $conn->prepare("DELETE FROM staff WHERE staff_id = ?");
            $stmt->bind_param("i", $staff_id);
            if ($stmt->execute()) {
                $msg = "Staff member deleted successfully!";
                $msgType = "success";
            } else {
                $msg = "Error: " . $stmt->error;
                $msgType = "error";
            }
        }
    }
}

// Fetch all staff with truck information
$staff = $conn->query("
    SELECT s.*, t.truck_number 
    FROM staff s 
    LEFT JOIN trucks t ON s.truck_id = t.truck_id 
    ORDER BY s.name
");

// Fetch available trucks
$trucks = $conn->query("SELECT truck_id, truck_number, status FROM trucks ORDER BY truck_number");

// Fetch statistics
$total_staff = $conn->query("SELECT COUNT(*) AS c FROM staff")->fetch_assoc()['c'] ?? 0;
$active_staff = $conn->query("SELECT COUNT(*) AS c FROM staff WHERE status='Active'")->fetch_assoc()['c'] ?? 0;
$inactive_staff = $conn->query("SELECT COUNT(*) AS c FROM staff WHERE status='Inactive'")->fetch_assoc()['c'] ?? 0;
$assigned_staff = $conn->query("SELECT COUNT(DISTINCT staff_id) AS c FROM assignments WHERE status='Assigned'")->fetch_assoc()['c'] ?? 0;
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Staff</title>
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

        .card-active {
            border-left-color: #27ae60;
        }

        .card-active .stat-icon {
            background: #e8f5e9;
            color: #27ae60;
        }

        .card-inactive {
            border-left-color: #e74c3c;
        }

        .card-inactive .stat-icon {
            background: #ffebee;
            color: #e74c3c;
        }

        .card-assigned {
            border-left-color: #f39c12;
        }

        .card-assigned .stat-icon {
            background: #fff3e0;
            color: #f39c12;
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
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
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

        .form-group input,
        .form-group select {
            width: 100%;
            padding: 0.75rem;
            border: 1px solid #ddd;
            border-radius: 6px;
            font-size: 0.95rem;
        }

        .form-group input:focus,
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

        .status-Active {
            background: #d4edda;
            color: #155724;
        }

        .status-Inactive {
            background: #f8d7da;
            color: #721c24;
        }

        .action-buttons {
            display: flex;
            gap: 0.5rem;
        }

        .btn-edit {
            background: #2196f3;
            color: white;
            padding: 0.4rem 0.8rem;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 0.85rem;
        }

        .btn-delete {
            background: #f44336;
            color: white;
            padding: 0.4rem 0.8rem;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 0.85rem;
        }

        .btn-edit:hover {
            background: #1976d2;
        }

        .btn-delete:hover {
            background: #d32f2f;
        }

        .no-data {
            text-align: center;
            padding: 2rem;
            color: #999;
        }

        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
        }

        .modal-content {
            background: white;
            margin: 5% auto;
            padding: 2rem;
            border-radius: 12px;
            max-width: 600px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.3);
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
        }

        .close {
            cursor: pointer;
            font-size: 1.5rem;
            color: #999;
        }

        .close:hover {
            color: #333;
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

            .action-buttons {
                flex-direction: column;
            }
        }
    </style>
</head>

<body>
    <header class="dashboard-header">
        <div class="header-content">
            <div class="header-left">
                <h1><i class="fas fa-users"></i> Manage Staff</h1>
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
                <div class="stat-icon"><i class="fas fa-user-friends"></i></div>
                <div class="stat-content">
                    <h3><?= number_format($total_staff) ?></h3>
                    <p>Total Staff</p>
                </div>
            </div>
            <div class="stat-card card-active">
                <div class="stat-icon"><i class="fas fa-user-check"></i></div>
                <div class="stat-content">
                    <h3><?= number_format($active_staff) ?></h3>
                    <p>Active Staff</p>
                </div>
            </div>
            <div class="stat-card card-inactive">
                <div class="stat-icon"><i class="fas fa-user-times"></i></div>
                <div class="stat-content">
                    <h3><?= number_format($inactive_staff) ?></h3>
                    <p>Inactive Staff</p>
                </div>
            </div>
            <div class="stat-card card-assigned">
                <div class="stat-icon"><i class="fas fa-clipboard-check"></i></div>
                <div class="stat-content">
                    <h3><?= number_format($assigned_staff) ?></h3>
                    <p>On Assignment</p>
                </div>
            </div>
        </div>

        <!-- Add Staff Form -->
        <div class="form-card">
            <h2><i class="fas fa-user-plus"></i> Add New Staff Member</h2>
            <form method="post">
                <div class="form-grid">
                    <div class="form-group">
                        <label for="name"><i class="fas fa-user"></i> Full Name</label>
                        <input type="text" name="name" id="name" placeholder="keneth" required>
                    </div>
                    <div class="form-group">
                        <label for="phone"><i class="fas fa-phone"></i> Phone Number</label>
                        <input type="tel" name="phone" id="phone" placeholder="+256 700 000000">
                    </div>
                    <div class="form-group">
                        <label for="position"><i class="fas fa-briefcase"></i> Position</label>
                        <input type="text" name="position" id="position" placeholder="Waste Collector">
                    </div>
                    <div class="form-group">
                        <label for="truck_id"><i class="fas fa-truck"></i> Assign Truck (Optional)</label>
                        <select name="truck_id" id="truck_id">
                            <option value="">-- No Truck --</option>
                            <?php
                            $trucks->data_seek(0);
                            while ($t = $trucks->fetch_assoc()):
                            ?>
                                <option value="<?= $t['truck_id'] ?>">
                                    <?= htmlspecialchars($t['truck_number']) ?> (<?= $t['status'] ?>)
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="status"><i class="fas fa-info-circle"></i> Status</label>
                        <select name="status" id="status" required>
                            <option value="Active">Active</option>
                            <option value="Inactive">Inactive</option>
                        </select>
                    </div>
                </div>
                <button type="submit" name="add_staff" class="btn-primary">
                    <i class="fas fa-plus"></i> Add Staff Member
                </button>
            </form>
        </div>

        <!-- Staff List -->
        <div class="table-card">
            <h2><i class="fas fa-list"></i> Staff List</h2>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Phone</th>
                        <th>Position</th>
                        <th>Assigned Truck</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($staff->num_rows > 0): ?>
                        <?php while ($s = $staff->fetch_assoc()): ?>
                            <tr>
                                <td><?= $s['staff_id'] ?></td>
                                <td><strong><?= htmlspecialchars($s['name']) ?></strong></td>
                                <td><?= htmlspecialchars($s['phone'] ?? 'N/A') ?></td>
                                <td><?= htmlspecialchars($s['position'] ?? 'N/A') ?></td>
                                <td><?= htmlspecialchars($s['truck_number'] ?? 'Not Assigned') ?></td>
                                <td>
                                    <span class="status-badge status-<?= $s['status'] ?>">
                                        <?= htmlspecialchars($s['status']) ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="action-buttons">
                                        <button class="btn-edit" onclick="editStaff(<?= htmlspecialchars(json_encode($s)) ?>)">
                                            <i class="fas fa-edit"></i> Edit
                                        </button>
                                        <form method="post" style="display:inline;" onsubmit="return confirm('Are you sure you want to delete this staff member?')">
                                            <input type="hidden" name="staff_id" value="<?= $s['staff_id'] ?>">
                                            <button type="submit" name="delete_staff" class="btn-delete">
                                                <i class="fas fa-trash"></i> Delete
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" class="no-data">No staff members found.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </main>

    <!-- Edit Modal -->
    <div id="editModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2><i class="fas fa-edit"></i> Edit Staff Member</h2>
                <span class="close" onclick="closeModal()">&times;</span>
            </div>
            <form method="post">
                <input type="hidden" name="staff_id" id="edit_staff_id">
                <div class="form-grid">
                    <div class="form-group">
                        <label for="edit_name">Full Name</label>
                        <input type="text" name="name" id="edit_name" required>
                    </div>
                    <div class="form-group">
                        <label for="edit_phone">Phone Number</label>
                        <input type="tel" name="phone" id="edit_phone">
                    </div>
                    <div class="form-group">
                        <label for="edit_position">Position</label>
                        <input type="text" name="position" id="edit_position">
                    </div>
                    <div class="form-group">
                        <label for="edit_truck_id">Assign Truck</label>
                        <select name="truck_id" id="edit_truck_id">
                            <option value="">-- No Truck --</option>
                            <?php
                            $trucks->data_seek(0);
                            while ($t = $trucks->fetch_assoc()):
                            ?>
                                <option value="<?= $t['truck_id'] ?>">
                                    <?= htmlspecialchars($t['truck_number']) ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="edit_status">Status</label>
                        <select name="status" id="edit_status" required>
                            <option value="Active">Active</option>
                            <option value="Inactive">Inactive</option>
                        </select>
                    </div>
                </div>
                <button type="submit" name="update_staff" class="btn-primary">
                    <i class="fas fa-save"></i> Update Staff Member
                </button>
            </form>
        </div>
    </div>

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

        // Edit Modal Functions
        function editStaff(staff) {
            document.getElementById('edit_staff_id').value = staff.staff_id;
            document.getElementById('edit_name').value = staff.name;
            document.getElementById('edit_phone').value = staff.phone || '';
            document.getElementById('edit_position').value = staff.position || '';
            document.getElementById('edit_truck_id').value = staff.truck_id || '';
            document.getElementById('edit_status').value = staff.status;
            document.getElementById('editModal').style.display = 'block';
        }

        function closeModal() {
            document.getElementById('editModal').style.display = 'none';
        }

        window.onclick = function(event) {
            const modal = document.getElementById('editModal');
            if (event.target == modal) {
                modal.style.display = 'none';
            }
        }
    </script>
</body>

</html>
<?php $conn->close(); ?>