<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php'); 
    exit();
}
include('../db_connect.php');
$user_id = $_SESSION['user_id'];

// Fetch user details
$user = $conn->query("SELECT full_name, email, phone FROM users WHERE user_id=$user_id")->fetch_assoc();

// Fetch user requests
$requests_res = $conn->query("
    SELECT request_id, waste_type, quantity_kg, status, request_date, address
    FROM waste_requests
    WHERE user_id=$user_id
    ORDER BY request_date DESC
    LIMIT 10
");

// Summary statistics
$total_requests = $conn->query("SELECT COUNT(*) AS c FROM waste_requests WHERE user_id=$user_id")->fetch_assoc()['c'];
$total_collected = $conn->query("SELECT IFNULL(SUM(quantity_kg),0) AS s FROM waste_requests WHERE user_id=$user_id AND status='Collected'")->fetch_assoc()['s'];
$pending_requests = $conn->query("SELECT COUNT(*) AS c FROM waste_requests WHERE user_id=$user_id AND status='Pending'")->fetch_assoc()['c'];
$approved_requests = $conn->query("SELECT COUNT(*) AS c FROM waste_requests WHERE user_id=$user_id AND status='Approved'")->fetch_assoc()['c'];

// Get payments
$total_paid = $conn->query("SELECT IFNULL(SUM(amount),0) AS s FROM payments WHERE user_id=$user_id AND payment_status='Paid'")->fetch_assoc()['s'];
$pending_payments = $conn->query("SELECT COUNT(*) AS c FROM payments WHERE user_id=$user_id AND payment_status='Pending'")->fetch_assoc()['c'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Dashboard - Smart Waste Management</title>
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

        /* Header */
        .user-header {
            background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);
            color: white;
            padding: 1.5rem 2rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .header-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 1rem;
            max-width: 1400px;
            margin: 0 auto;
        }

        .header-left h1 {
            font-size: 1.8rem;
            margin-bottom: 0.3rem;
        }

        .welcome-text {
            font-size: 1rem;
            opacity: 0.95;
        }

        .dashboard-clock {
            font-size: 0.95rem;
            font-weight: 500;
        }

        .user-avatar {
            width: 50px;
            height: 50px;
            background: white;
            color: #11998e;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            font-weight: 700;
            box-shadow: 0 4px 12px rgba(0,0,0,0.2);
        }

        /* Navigation */
        .user-nav {
            background: white;
            padding: 0;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
            position: sticky;
            top: 0;
            z-index: 100;
        }

        .nav-container {
            max-width: 1400px;
            margin: 0 auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0 2rem;
        }

        .nav-links {
            display: flex;
            gap: 0.5rem;
        }

        .nav-btn {
            padding: 1rem 1.5rem;
            background: transparent;
            color: #2d3436;
            border: none;
            cursor: pointer;
            font-size: 0.95rem;
            font-weight: 500;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            text-decoration: none;
            position: relative;
        }

        .nav-btn::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 50%;
            width: 0;
            height: 3px;
            background: #11998e;
            transition: all 0.3s;
            transform: translateX(-50%);
        }

        .nav-btn:hover,
        .nav-btn.active {
            color: #11998e;
        }

        .nav-btn:hover::after,
        .nav-btn.active::after {
            width: 100%;
        }

        .logout-btn {
            background: #dc3545;
            color: white;
            padding: 0.6rem 1.2rem;
            border-radius: 8px;
        }

        .logout-btn:hover {
            background: #c82333;
        }

        .logout-btn::after {
            display: none;
        }

        /* Main Content */
        main {
            max-width: 1400px;
            margin: 0 auto;
            padding: 2rem;
        }

        /* Stats Grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: white;
            padding: 1.8rem;
            border-radius: 16px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
            display: flex;
            align-items: center;
            gap: 1.2rem;
            transition: transform 0.3s, box-shadow 0.3s;
            border-left: 4px solid;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 20px rgba(0,0,0,0.12);
        }

        .stat-icon {
            width: 65px;
            height: 65px;
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2rem;
            flex-shrink: 0;
        }

        .stat-content h3 {
            font-size: 2.2rem;
            color: #2d3436;
            margin-bottom: 0.3rem;
            font-weight: 700;
        }

        .stat-content p {
            color: #636e72;
            font-size: 0.9rem;
            font-weight: 500;
        }

        .card-total { border-left-color: #3498db; }
        .card-total .stat-icon { background: #e3f2fd; color: #3498db; }

        .card-collected { border-left-color: #27ae60; }
        .card-collected .stat-icon { background: #e8f5e9; color: #27ae60; }

        .card-pending { border-left-color: #f39c12; }
        .card-pending .stat-icon { background: #fff3e0; color: #f39c12; }

        .card-approved { border-left-color: #9b59b6; }
        .card-approved .stat-icon { background: #f3e5f5; color: #9b59b6; }

        .card-paid { border-left-color: #16a085; }
        .card-paid .stat-icon { background: #e0f2f1; color: #16a085; }

        .card-payment-pending { border-left-color: #e67e22; }
        .card-payment-pending .stat-icon { background: #fdeaea; color: #e67e22; }

        /* Quick Actions */
        .quick-actions {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .action-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 2rem;
            border-radius: 16px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s;
            text-decoration: none;
            display: block;
        }

        .action-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(102, 126, 234, 0.4);
        }

        .action-card i {
            font-size: 3rem;
            margin-bottom: 1rem;
            display: block;
        }

        .action-card h3 {
            font-size: 1.3rem;
            margin-bottom: 0.5rem;
        }

        .action-card p {
            font-size: 0.9rem;
            opacity: 0.9;
        }

        .action-card.green {
            background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);
        }

        .action-card.orange {
            background: linear-gradient(135deg, #f39c12 0%, #f1c40f 100%);
        }

        /* Recent Requests Table */
        .table-card {
            background: white;
            padding: 1.5rem;
            border-radius: 16px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
            overflow-x: auto;
        }

        .table-card h2 {
            font-size: 1.4rem;
            margin-bottom: 1.5rem;
            color: #2d3436;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th, td {
            padding: 1rem;
            text-align: left;
            border-bottom: 1px solid #eee;
        }

        th {
            background: #f8f9fa;
            font-weight: 600;
            color: #2d3436;
            font-size: 0.9rem;
        }

        tr:hover {
            background: #f8f9fa;
        }

        .status-badge {
            padding: 0.4rem 0.9rem;
            border-radius: 12px;
            font-size: 0.8rem;
            font-weight: 600;
            display: inline-block;
        }

        .status-Pending { background: #fff3cd; color: #856404; }
        .status-Approved { background: #d4edda; color: #155724; }
        .status-In.Progress { background: #d1ecf1; color: #0c5460; }
        .status-Collected { background: #d6d8db; color: #383d41; }
        .status-Rejected { background: #f8d7da; color: #721c24; }

        .no-data {
            text-align: center;
            padding: 3rem;
            color: #999;
        }

        /* Mobile Menu Toggle */
        .mobile-menu-toggle {
            display: none;
            background: none;
            border: none;
            font-size: 1.5rem;
            color: #2d3436;
            cursor: pointer;
        }

        /* Responsive Design */
        @media (max-width: 992px) {
            .header-content {
                flex-direction: column;
                align-items: flex-start;
            }

            .nav-links {
                display: none;
                flex-direction: column;
                position: absolute;
                top: 100%;
                left: 0;
                right: 0;
                background: white;
                box-shadow: 0 4px 12px rgba(0,0,0,0.1);
                padding: 1rem;
                gap: 0;
            }

            .nav-links.show {
                display: flex;
            }

            .nav-btn {
                width: 100%;
                padding: 1rem;
                justify-content: flex-start;
            }

            .mobile-menu-toggle {
                display: block;
            }
        }

        @media (max-width: 768px) {
            .user-header {
                padding: 1rem 1.5rem;
            }

            .header-left h1 {
                font-size: 1.5rem;
            }

            main {
                padding: 1rem;
            }

            .stats-grid {
                grid-template-columns: 1fr;
            }

            .quick-actions {
                grid-template-columns: 1fr;
            }

            .stat-card {
                padding: 1.3rem;
            }

            .stat-icon {
                width: 55px;
                height: 55px;
                font-size: 1.7rem;
            }

            .stat-content h3 {
                font-size: 1.8rem;
            }

            table {
                font-size: 0.9rem;
            }

            th, td {
                padding: 0.8rem 0.5rem;
            }
        }

        @media (max-width: 480px) {
            .user-header {
                padding: 1rem;
            }

            .header-left h1 {
                font-size: 1.3rem;
            }

            .welcome-text {
                font-size: 0.9rem;
            }

            .user-avatar {
                width: 40px;
                height: 40px;
                font-size: 1.2rem;
            }

            .stat-card {
                padding: 1rem;
            }

            .stat-icon {
                width: 50px;
                height: 50px;
                font-size: 1.5rem;
            }

            .stat-content h3 {
                font-size: 1.5rem;
            }

            .action-card {
                padding: 1.5rem;
            }

            .action-card i {
                font-size: 2.5rem;
            }

            .action-card h3 {
                font-size: 1.1rem;
            }

            .table-card {
                padding: 1rem;
            }

            .table-card h2 {
                font-size: 1.2rem;
            }
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header class="user-header">
        <div class="header-content">
            <div class="header-left">
                <h1><i class="fas fa-tachometer-alt"></i> My Dashboard</h1>
                <p class="welcome-text">Welcome back, <?= htmlspecialchars($user['full_name'] ?? 'User') ?>!</p>
            </div>
            <div class="dashboard-clock" id="dashboardClock"></div>
            <div class="user-avatar">
                <?= strtoupper(substr($user['full_name'] ?? 'U', 0, 1)) ?>
            </div>
        </div>
    </header>

    <!-- Navigation -->
    <nav class="user-nav">
        <div class="nav-container">
            <div class="nav-links" id="navLinks">
                <a href="dashboard.php" class="nav-btn active"><i class="fas fa-home"></i> Dashboard</a>
                <a href="request_form.php" class="nav-btn"><i class="fas fa-plus-circle"></i> New Request</a>
                <a href="view_requests.php" class="nav-btn"><i class="fas fa-list"></i> My Requests</a>
                <a href="payment.php" class="nav-btn"><i class="fas fa-credit-card"></i> Payments</a>
                <a href="feedback.php" class="nav-btn"><i class="fas fa-comment"></i> Feedback</a>
            </div>
            <button class="mobile-menu-toggle" id="mobileMenuToggle">
                <i class="fas fa-bars"></i>
            </button>
            <a href="../logout.php" class="nav-btn logout-btn"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </div>
    </nav>

    <!-- Main Content -->
    <main>
        <!-- Statistics Cards -->
        <div class="stats-grid">
            <div class="stat-card card-total">
                <div class="stat-icon"><i class="fas fa-clipboard-list"></i></div>
                <div class="stat-content">
                    <h3><?= number_format($total_requests) ?></h3>
                    <p>Total Requests</p>
                </div>
            </div>
            <div class="stat-card card-collected">
                <div class="stat-icon"><i class="fas fa-recycle"></i></div>
                <div class="stat-content">
                    <h3><?= number_format($total_collected, 1) ?> kg</h3>
                    <p>Waste Collected</p>
                </div>
            </div>
            <div class="stat-card card-pending">
                <div class="stat-icon"><i class="fas fa-clock"></i></div>
                <div class="stat-content">
                    <h3><?= number_format($pending_requests) ?></h3>
                    <p>Pending Requests</p>
                </div>
            </div>
            <div class="stat-card card-approved">
                <div class="stat-icon"><i class="fas fa-check-circle"></i></div>
                <div class="stat-content">
                    <h3><?= number_format($approved_requests) ?></h3>
                    <p>Approved Requests</p>
                </div>
            </div>
            <div class="stat-card card-paid">
                <div class="stat-icon"><i class="fas fa-money-bill-wave"></i></div>
                <div class="stat-content">
                    <h3>UGX <?= number_format($total_paid, 0) ?></h3>
                    <p>Total Paid</p>
                </div>
            </div>
            <div class="stat-card card-payment-pending">
                <div class="stat-icon"><i class="fas fa-exclamation-circle"></i></div>
                <div class="stat-content">
                    <h3><?= number_format($pending_payments) ?></h3>
                    <p>Pending Payments</p>
                </div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="quick-actions">
            <a href="request_form.php" class="action-card green">
                <i class="fas fa-plus-circle"></i>
                <h3>New Request</h3>
                <p>Submit a new waste collection request</p>
            </a>
            <a href="view_requests.php" class="action-card">
                <i class="fas fa-list-alt"></i>
                <h3>View All Requests</h3>
                <p>Check status of all your requests</p>
            </a>
            <a href="payment.php" class="action-card orange">
                <i class="fas fa-wallet"></i>
                <h3>Make Payment</h3>
                <p>Pay for waste collection services</p>
            </a>
        </div>

        <!-- Recent Requests Table -->
        <div class="table-card">
            <h2><i class="fas fa-history"></i> Recent Requests</h2>
            <table>
                <thead>
                    <tr>
                        <th>Request ID</th>
                        <th>Waste Type</th>
                        <th>Quantity (kg)</th>
                        <th>Address</th>
                        <th>Status</th>
                        <th>Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($requests_res->num_rows > 0): ?>
                        <?php while($row = $requests_res->fetch_assoc()): ?>
                            <tr>
                                <td><strong>#<?= htmlspecialchars($row['request_id']) ?></strong></td>
                                <td><?= htmlspecialchars($row['waste_type']) ?></td>
                                <td><?= htmlspecialchars($row['quantity_kg']) ?> kg</td>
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
                            <td colspan="6" class="no-data">
                                <i class="fas fa-inbox" style="font-size: 3rem; color: #ddd; margin-bottom: 1rem; display: block;"></i>
                                No requests found. <a href="request_form.php">Create your first request!</a>
                            </td>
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
            const options = { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' };
            const date = now.toLocaleDateString(undefined, options);
            const time = now.toLocaleTimeString();
            document.getElementById('dashboardClock').innerHTML = `${date} | ${time}`;
        }
        setInterval(updateClock, 1000);
        updateClock();

        // Mobile Menu Toggle
        const mobileMenuToggle = document.getElementById('mobileMenuToggle');
        const navLinks = document.getElementById('navLinks');

        mobileMenuToggle.addEventListener('click', () => {
            navLinks.classList.toggle('show');
        });
    </script>
</body>
</html>
<?php $conn->close(); ?>
