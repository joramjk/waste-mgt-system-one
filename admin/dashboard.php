<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit();
}
include('../db_connect.php');

// Fetch dashboard statistics
$total_requests = $conn->query('SELECT COUNT(*) AS c FROM waste_requests')->fetch_assoc()['c'] ?? 0;
$pending_requests = $conn->query("SELECT COUNT(*) AS c FROM waste_requests WHERE status='Pending'")->fetch_assoc()['c'] ?? 0;
$total_collected = $conn->query("SELECT IFNULL(SUM(quantity_kg),0) AS s FROM waste_requests WHERE status='Collected'")->fetch_assoc()['s'] ?? 0;
$total_payments = $conn->query('SELECT IFNULL(SUM(amount),0) AS s FROM payments')->fetch_assoc()['s'] ?? 0;
$total_users = $conn->query("SELECT COUNT(*) AS c FROM users WHERE role='user'")->fetch_assoc()['c'] ?? 0;
$active_staff = $conn->query("SELECT COUNT(*) AS c FROM staff WHERE status='Active'")->fetch_assoc()['c'] ?? 0;
$available_trucks = $conn->query("SELECT COUNT(*) AS c FROM trucks WHERE status='Available'")->fetch_assoc()['c'] ?? 0;
$busy_trucks = $conn->query("SELECT COUNT(*) AS c FROM trucks WHERE status='Busy'")->fetch_assoc()['c'] ?? 0;

// Fetch recent requests
$requests_res = $conn->query("
    SELECT wr.request_id, u.full_name, wr.waste_type, wr.quantity_kg, wr.address, wr.status, wr.request_date
    FROM waste_requests wr
    JOIN users u ON wr.user_id = u.user_id
    ORDER BY wr.request_date DESC
    LIMIT 8
");

// Fetch chart data for waste types
$waste_types = $conn->query("SELECT waste_type, COUNT(*) AS count FROM waste_requests GROUP BY waste_type")->fetch_all(MYSQLI_ASSOC);

// Fetch status distribution
$status_data = $conn->query("SELECT status, COUNT(*) AS count FROM waste_requests GROUP BY status")->fetch_all(MYSQLI_ASSOC);

// Fetch recent payments
$recent_payments = $conn->query("
    SELECT p.payment_id, u.full_name, p.amount, p.payment_method, p.payment_status, p.payment_date
    FROM payments p
    JOIN users u ON p.user_id = u.user_id
    ORDER BY p.payment_date DESC
    LIMIT 5
");
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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

        .header-top {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 1rem;
            margin-bottom: 1.5rem;
        }

        .header-left h1 {
            font-size: 2rem;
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

        .logout-btn {
            background: white;
            color: #667eea;
            padding: 0.6rem 1.5rem;
            border-radius: 6px;
            text-decoration: none;
            font-weight: 600;
            transition: transform 0.2s;
            display: inline-block;
        }

        .logout-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2);
        }

        .admin-nav {
            display: flex;
            gap: 0.8rem;
            flex-wrap: wrap;
            margin-top: 1.5rem;
            padding-top: 1rem;
            border-top: 1px solid rgba(255, 255, 255, 0.2);
        }

        .nav-btn {
            background: #28a745;
            color: white;
            border: 2px solid #28a745;
            padding: 0.7rem 1.3rem;
            border-radius: 8px;
            cursor: pointer;
            font-size: 0.9rem;
            transition: all 0.3s;
            font-weight: 600;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.2);
        }

        .nav-btn:hover {
            background: #218838;
            border-color: #218838;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.3);
        }

        .nav-btn.active {
            background: #ffc107;
            color: #000;
            border-color: #ffc107;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.3);
        }

        .nav-btn i {
            margin-right: 0.5rem;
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

        .card-requests {
            border-left-color: #3498db;
        }

        .card-requests .stat-icon {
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

        .card-collected {
            border-left-color: #27ae60;
        }

        .card-collected .stat-icon {
            background: #e8f5e9;
            color: #27ae60;
        }

        .card-payments {
            border-left-color: #9b59b6;
        }

        .card-payments .stat-icon {
            background: #f3e5f5;
            color: #9b59b6;
        }

        .card-users {
            border-left-color: #e74c3c;
        }

        .card-users .stat-icon {
            background: #ffebee;
            color: #e74c3c;
        }

        .card-staff {
            border-left-color: #16a085;
        }

        .card-staff .stat-icon {
            background: #e0f2f1;
            color: #16a085;
        }

        .card-trucks-available {
            border-left-color: #2ecc71;
        }

        .card-trucks-available .stat-icon {
            background: #d5f4e6;
            color: #2ecc71;
        }

        .card-trucks-busy {
            border-left-color: #e67e22;
        }

        .card-trucks-busy .stat-icon {
            background: #fdeaea;
            color: #e67e22;
        }

        .content-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .chart-card {
            background: white;
            padding: 1.5rem;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
        }

        .chart-card h2 {
            font-size: 1.2rem;
            margin-bottom: 1rem;
            color: #2d3436;
        }

        .chart-container {
            position: relative;
            height: 300px;
        }

        .table-card {
            background: white;
            padding: 1.5rem;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
            overflow-x: auto;
        }

        .table-card h2 {
            font-size: 1.2rem;
            margin-bottom: 1rem;
            color: #2d3436;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th,
        td {
            padding: 0.9rem;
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

        .status-Pending {
            background: #fff3cd;
            color: #856404;
        }

        .status-Approved {
            background: #d4edda;
            color: #155724;
        }

        .status-In.Progress {
            background: #d1ecf1;
            color: #0c5460;
        }

        .status-Collected {
            background: #d6d8db;
            color: #383d41;
        }

        .status-Rejected {
            background: #f8d7da;
            color: #721c24;
        }

        .status-Paid {
            background: #d4edda;
            color: #155724;
        }

        .status-Pending {
            background: #fff3cd;
            color: #856404;
        }

        .status-Failed {
            background: #f8d7da;
            color: #721c24;
        }

        .no-data {
            text-align: center;
            padding: 2rem;
            color: #999;
        }

        @media (max-width: 1024px) {
            .content-grid {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 768px) {
            .dashboard-header {
                padding: 1rem;
            }

            .header-left h1 {
                font-size: 1.5rem;
            }

            main {
                padding: 1rem;
            }

            .stats-grid {
                grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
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

            .admin-nav {
                gap: 0.5rem;
            }

            .nav-btn {
                font-size: 0.8rem;
                padding: 0.5rem 0.8rem;
            }
        }
    </style>
</head>

<body>
    <header class="dashboard-header">
        <div class="header-top">
            <div class="header-left">
                <h1><i class="fas fa-tachometer-alt"></i> Admin Dashboard</h1>
                <div class="admin-info">Welcome, <?= htmlspecialchars($_SESSION['name'] ?? 'Admin') ?></div>
            </div>
            <div class="dashboard-clock" id="dashboardClock"></div>
            <a href="../logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </div>
        <nav class="admin-nav">
            <button class="nav-btn active" onclick="location.href='dashboard.php'"><i class="fas fa-home"></i> Dashboard</button>
            <button class="nav-btn" onclick="location.href='manage_trucks.php'"><i class="fas fa-truck"></i> Trucks</button>
            <button class="nav-btn" onclick="location.href='manage_staff.php'"><i class="fas fa-users"></i> Staff</button>
            <button class="nav-btn" onclick="location.href='assign_tast.php'"><i class="fas fa-tasks"></i> Assign Tasks</button>
            <button class="nav-btn" onclick="location.href='view_requests.php'"><i class="fas fa-list"></i> Requests</button>
            <button class="nav-btn" onclick="location.href='reports.php'"><i class="fas fa-chart-bar"></i> Reports</button>
        </nav>
    </header>

    <main>
        <!-- Statistics Cards -->
        <div class="stats-grid">
            <div class="stat-card card-requests">
                <div class="stat-icon"><i class="fas fa-clipboard-list"></i></div>
                <div class="stat-content">
                    <h3><?= number_format($total_requests) ?></h3>
                    <p>Total Requests</p>
                </div>
            </div>
            <div class="stat-card card-pending">
                <div class="stat-icon"><i class="fas fa-clock"></i></div>
                <div class="stat-content">
                    <h3><?= number_format($pending_requests) ?></h3>
                    <p>Pending Requests</p>
                </div>
            </div>
            <div class="stat-card card-collected">
                <div class="stat-icon"><i class="fas fa-recycle"></i></div>
                <div class="stat-content">
                    <h3><?= number_format($total_collected, 1) ?> kg</h3>
                    <p>Total Collected</p>
                </div>
            </div>
            <div class="stat-card card-payments">
                <div class="stat-icon"><i class="fas fa-money-bill-wave"></i></div>
                <div class="stat-content">
                    <h3>UGX <?= number_format($total_payments, 0) ?></h3>
                    <p>Total Payments</p>
                </div>
            </div>
            <div class="stat-card card-users">
                <div class="stat-icon"><i class="fas fa-user-friends"></i></div>
                <div class="stat-content">
                    <h3><?= number_format($total_users) ?></h3>
                    <p>Registered Users</p>
                </div>
            </div>
            <div class="stat-card card-staff">
                <div class="stat-icon"><i class="fas fa-user-tie"></i></div>
                <div class="stat-content">
                    <h3><?= number_format($active_staff) ?></h3>
                    <p>Active Staff</p>
                </div>
            </div>
            <div class="stat-card card-trucks-available">
                <div class="stat-icon"><i class="fas fa-truck-loading"></i></div>
                <div class="stat-content">
                    <h3><?= number_format($available_trucks) ?></h3>
                    <p>Available Trucks</p>
                </div>
            </div>
            <div class="stat-card card-trucks-busy">
                <div class="stat-icon"><i class="fas fa-truck-moving"></i></div>
                <div class="stat-content">
                    <h3><?= number_format($busy_trucks) ?></h3>
                    <p>Busy Trucks</p>
                </div>
            </div>
        </div>

        <!-- Charts -->
        <div class="content-grid">
            <div class="chart-card">
                <h2><i class="fas fa-chart-pie"></i> Waste Types Distribution</h2>
                <div class="chart-container">
                    <canvas id="wasteTypeChart"></canvas>
                </div>
            </div>
            <div class="chart-card">
                <h2><i class="fas fa-chart-doughnut"></i> Request Status</h2>
                <div class="chart-container">
                    <canvas id="statusChart"></canvas>
                </div>
            </div>
        </div>

        <!-- Recent Requests -->
        <div class="table-card">
            <h2><i class="fas fa-clock"></i> Recent Waste Requests</h2>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>User</th>
                        <th>Waste Type</th>
                        <th>Quantity (kg)</th>
                        <th>Address</th>
                        <th>Status</th>
                        <th>Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($requests_res && $requests_res->num_rows > 0): ?>
                        <?php while ($row = $requests_res->fetch_assoc()): ?>
                            <tr>
                                <td><?= htmlspecialchars($row['request_id']) ?></td>
                                <td><?= htmlspecialchars($row['full_name']) ?></td>
                                <td><?= htmlspecialchars($row['waste_type']) ?></td>
                                <td><?= htmlspecialchars($row['quantity_kg']) ?></td>
                                <td><?= htmlspecialchars($row['address']) ?></td>
                                <td>
                                    <span class="status-badge status-<?= str_replace(' ', '.', $row['status']) ?>">
                                        <?= htmlspecialchars($row['status']) ?>
                                    </span>
                                </td>
                                <td><?= date('M d, Y', strtotime($row['request_date'])) ?></td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" class="no-data">No recent requests found.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Recent Payments -->
        <div class="table-card" style="margin-top: 1.5rem;">
            <h2><i class="fas fa-money-check-alt"></i> Recent Payments</h2>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>User</th>
                        <th>Amount (UGX)</th>
                        <th>Method</th>
                        <th>Status</th>
                        <th>Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($recent_payments && $recent_payments->num_rows > 0): ?>
                        <?php while ($row = $recent_payments->fetch_assoc()): ?>
                            <tr>
                                <td><?= htmlspecialchars($row['payment_id']) ?></td>
                                <td><?= htmlspecialchars($row['full_name']) ?></td>
                                <td>UGX <?= number_format($row['amount'], 0) ?></td>
                                <td><?= htmlspecialchars($row['payment_method']) ?></td>
                                <td>
                                    <span class="status-badge status-<?= $row['payment_status'] ?>">
                                        <?= htmlspecialchars($row['payment_status']) ?>
                                    </span>
                                </td>
                                <td><?= date('M d, Y', strtotime($row['payment_date'])) ?></td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" class="no-data">No recent payments found.</td>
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

        // Chart.js configurations
        Chart.defaults.font.family = "'Segoe UI', Tahoma, Geneva, Verdana, sans-serif";
        Chart.defaults.color = '#636e72';

        // Waste Type Chart
        const wasteCtx = document.getElementById('wasteTypeChart').getContext('2d');
        new Chart(wasteCtx, {
            type: 'pie',
            data: {
                labels: <?= json_encode(array_column($waste_types, 'waste_type')) ?>,
                datasets: [{
                    data: <?= json_encode(array_column($waste_types, 'count')) ?>,
                    backgroundColor: [
                        '#4caf50', '#2196f3', '#ff9800', '#e91e63',
                        '#9c27b0', '#00bcd4', '#ffeb3b'
                    ],
                    borderWidth: 2,
                    borderColor: '#fff'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            padding: 10
                        }
                    }
                }
            }
        });

        // Status Chart
        const statusCtx = document.getElementById('statusChart').getContext('2d');
        new Chart(statusCtx, {
            type: 'doughnut',
            data: {
                labels: <?= json_encode(array_column($status_data, 'status')) ?>,
                datasets: [{
                    data: <?= json_encode(array_column($status_data, 'count')) ?>,
                    backgroundColor: [
                        '#ffc107', '#4caf50', '#2196f3',
                        '#9e9e9e', '#f44336', '#607d8b'
                    ],
                    borderWidth: 2,
                    borderColor: '#fff'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            padding: 10
                        }
                    }
                }
            }
        });
    </script>
</body>

</html>
<?php $conn->close(); ?>