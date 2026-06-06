<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
  header('Location: ../login.php');
  exit();
}

include('../db_connect.php');

$filter = $_GET['filter'] ?? 'all';
$search = $_GET['search'] ?? '';

$query = "SELECT wr.request_id, u.full_name, wr.waste_type, wr.quantity_kg, wr.address, wr.status, wr.request_date 
          FROM waste_requests wr 
          JOIN users u ON wr.user_id = u.user_id";

$conditions = [];
if ($filter !== 'all') {
  $conditions[] = "wr.status = '" . $conn->real_escape_string($filter) . "'";
}
if (!empty($search)) {
  $conditions[] = "(u.full_name LIKE '%" . $conn->real_escape_string($search) . "%' OR wr.waste_type LIKE '%" . $conn->real_escape_string($search) . "%')";
}

if (!empty($conditions)) {
  $query .= " WHERE " . implode(" AND ", $conditions);
}
$query .= " ORDER BY wr.request_date DESC";

$res = $conn->query($query);
$stats = $conn->query("SELECT status, COUNT(*) as count FROM waste_requests GROUP BY status");
$statusCounts = [];
while ($stat = $stats->fetch_assoc()) {
  $statusCounts[$stat['status']] = $stat['count'];
}
?>
<!DOCTYPE html>
<html>

<head>
  <meta charset="utf-8">
  <title>View Requests</title>
  <link rel="stylesheet" href="../assets/css/style.css">
  <style>
    .dashboard-header {
      display: flex;
      align-items: center;
      justify-content: space-between;
      padding: 1rem 2rem;
      background: #0A9225FF;
      border-bottom: 1px solid #ddd;
    }

    .admin-info {
      font-weight: bold;
      color: #fff;
    }

    .dashboard-clock {
      font-size: 0.9rem;
      color: #fff;
      font-weight: bold;
    }

    .stats-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
      gap: 1rem;
      margin: 2rem 0;
    }

    .stat-card {
      background: white;
      padding: 1.5rem;
      border-radius: 8px;
      box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
      text-align: center;
    }

    .stat-card h3 {
      margin: 0;
      font-size: 2rem;
      color: #333;
    }

    .stat-card p {
      margin: 0.5rem 0 0 0;
      color: #666;
      font-size: 0.9rem;
    }

    .stat-pending {
      border-left: 4px solid #ffc107;
    }

    .stat-approved {
      border-left: 4px solid #28a745;
    }

    .stat-progress {
      border-left: 4px solid #007bff;
    }

    .stat-collected {
      border-left: 4px solid #6c757d;
    }

    .stat-rejected {
      border-left: 4px solid #dc3545;
    }

    .filters {
      background: white;
      padding: 1rem;
      border-radius: 8px;
      margin: 1rem 0;
      display: flex;
      gap: 1rem;
      flex-wrap: wrap;
      align-items: center;
    }

    .filters select,
    .filters input {
      padding: 0.5rem;
      border: 1px solid #ddd;
      border-radius: 4px;
    }

    .filters button {
      padding: 0.5rem 1rem;
      background: #007bff;
      color: white;
      border: none;
      border-radius: 4px;
      cursor: pointer;
    }

    .filters button:hover {
      background: #0056b3;
    }

    table {
      width: 100%;
      border-collapse: collapse;
      background: white;
      border-radius: 8px;
      overflow: hidden;
      box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
    }

    th,
    td {
      padding: 1rem;
      text-align: left;
      border-bottom: 1px solid #eee;
    }

    th {
      background: #38328FFF;
      color: white;
      font-weight: 600;
    }

    tr:hover {
      background: #f8f9fa;
    }

    .status-badge {
      padding: 0.25rem 0.75rem;
      border-radius: 12px;
      font-size: 0.85rem;
      font-weight: 500;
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

    .status-Canceled {
      background: #e2e3e5;
      color: #383d41;
    }

    .no-data {
      text-align: center;
      padding: 2rem;
      color: #999;
    }

    .btn {
      background: #28a745;
      color: white;
      padding: 0.5rem 1rem;
      border-radius: 4px;
      text-decoration: none;
      display: inline-block;
    }

    .btn:hover {
      background: #218838;
    }
  </style>
</head>

<body>
  <header class="dashboard-header">
    <div>
      <h1>Waste Requests</h1>
      <div class="admin-info">Admin: <?= htmlspecialchars($_SESSION['name'] ?? 'Guest') ?></div>
    </div>
    <div class="dashboard-clock" id="dashboardClock"></div>
    <a href="dashboard.php" class="btn">Back to Dashboard</a>
  </header>

  <main class="center">
    <div class="stats-grid">
      <div class="stat-card stat-pending">
        <h3><?= $statusCounts['Pending'] ?? 0 ?></h3>
        <p>Pending</p>
      </div>
      <div class="stat-card stat-approved">
        <h3><?= $statusCounts['Approved'] ?? 0 ?></h3>
        <p>Approved</p>
      </div>
      <div class="stat-card stat-progress">
        <h3><?= $statusCounts['In Progress'] ?? 0 ?></h3>
        <p>In Progress</p>
      </div>
      <div class="stat-card stat-collected">
        <h3><?= $statusCounts['Collected'] ?? 0 ?></h3>
        <p>Collected</p>
      </div>
      <div class="stat-card stat-rejected">
        <h3><?= $statusCounts['Rejected'] ?? 0 ?></h3>
        <p>Rejected</p>
      </div>
    </div>

    <div class="filters">
      <form method="get" style="display: flex; gap: 1rem; flex-wrap: wrap; width: 100%;">
        <select name="filter">
          <option value="all" <?= $filter === 'all' ? 'selected' : '' ?>>All Status</option>
          <option value="Pending" <?= $filter === 'Pending' ? 'selected' : '' ?>>Pending</option>
          <option value="Approved" <?= $filter === 'Approved' ? 'selected' : '' ?>>Approved</option>
          <option value="In Progress" <?= $filter === 'In Progress' ? 'selected' : '' ?>>In Progress</option>
          <option value="Collected" <?= $filter === 'Collected' ? 'selected' : '' ?>>Collected</option>
          <option value="Rejected" <?= $filter === 'Rejected' ? 'selected' : '' ?>>Rejected</option>
          <option value="Canceled" <?= $filter === 'Canceled' ? 'selected' : '' ?>>Canceled</option>
        </select>
        <input type="text" name="search" placeholder="Search by user or waste type..." value="<?= htmlspecialchars($search) ?>">
        <button type="submit">Filter</button>
        <a href="view_requests.php" style="padding: 0.5rem 1rem; background: #6c757d; color: white; border-radius: 4px; text-decoration: none;">Reset</a>
      </form>
    </div>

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
        <?php if ($res->num_rows > 0): ?>
          <?php while ($row = $res->fetch_assoc()): ?>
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
            <td colspan="7" class="no-data">No requests found.</td>
          </tr>
        <?php endif; ?>
      </tbody>
    </table>
  </main>

  <script>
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
      document.getElementById('dashboardClock').innerHTML = `${date} ${time}`;
    }
    setInterval(updateClock, 1000);
    updateClock();
  </script>
</body>

</html>
<?php $conn->close(); ?>