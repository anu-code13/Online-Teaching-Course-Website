<?php
require 'config.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header("Location: admin_login.php");
    exit();
}

// Handle enrollment updates
if (isset($_POST['update_enrollment'])) {
    $enrollment_id = (int)$_POST['enrollment_id'];
    $progress = (int)$_POST['progress'];
    
    $stmt = $conn->prepare("UPDATE enrollments SET progress_percentage = ? WHERE id = ?");
    $stmt->bind_param("ii", $progress, $enrollment_id);
    
    if ($stmt->execute()) {
        $success_message = "Enrollment updated successfully!";
    } else {
        $error_message = "Error updating enrollment: " . $conn->error;
    }
}

// Handle enrollment deletion
if (isset($_GET['delete_id'])) {
    $enrollment_id = (int)$_GET['delete_id'];
    
    $delete_sql = "DELETE FROM enrollments WHERE id = $enrollment_id";
    if ($conn->query($delete_sql)) {
        $success_message = "Enrollment deleted successfully!";
    } else {
        $error_message = "Error deleting enrollment: " . $conn->error;
    }
}

// Search and filter functionality
$search = '';
$status_filter = '';

if (isset($_GET['search'])) {
    $search = $conn->real_escape_string($_GET['search']);
}

if (isset($_GET['status'])) {
    $status_filter = $conn->real_escape_string($_GET['status']);
}


// Get all enrollments - DIRECT JOIN APPROACH
$enrollments = [];
try {
    $query = "
        SELECT e.*, r.user_name, r.email,
               COALESCE((
                   SELECT COUNT(*) 
                   FROM payments p 
                   WHERE p.user_id = e.user_id 
                   AND p.course_id = c.course_id
                   AND p.payment_status = 'completed'
               ), 0) as payment_status
        FROM enrollments e 
        LEFT JOIN register r ON e.user_id = r.id 
        LEFT JOIN courses c ON e.course_name = c.title
        ORDER BY e.enrollment_date DESC
    ";
    
    $result = $conn->query($query);
    
    if ($result) {
        $enrollments = $result->fetch_all(MYSQLI_ASSOC);
        
        // Apply filters
        if (!empty($search) || !empty($status_filter)) {
            $filtered_enrollments = [];
            
            foreach ($enrollments as $enrollment) {
                $matches = true;
                
                // Search filter
                if (!empty($search)) {
                    $searchLower = strtolower($search);
                    $matches = $matches && (
                        stripos($enrollment['user_name'] ?? '', $search) !== false || 
                        stripos($enrollment['course_name'] ?? '', $search) !== false ||
                        stripos($enrollment['email'] ?? '', $search) !== false
                    );
                }
                
                // Status filter
                if (!empty($status_filter)) {
                    if ($status_filter === 'completed') {
                        $matches = $matches && ($enrollment['progress_percentage'] >= 100);
                    } elseif ($status_filter === 'active') {
                        $matches = $matches && ($enrollment['progress_percentage'] > 0 && $enrollment['progress_percentage'] < 100);
                    } elseif ($status_filter === 'pending') {
                        $matches = $matches && ($enrollment['progress_percentage'] == 0);
                    }
                }
                
                if ($matches) {
                    $filtered_enrollments[] = $enrollment;
                }
            }
            
            $enrollments = $filtered_enrollments;
        }
    } else {
        $error_message = "Query failed: " . $conn->error;
    }
} catch (Exception $e) {
    $error_message = "Error fetching enrollments: " . $e->getMessage();
}

// Debug: Check what data we're getting
error_log("Number of enrollments: " . count($enrollments));
if (!empty($enrollments)) {
    error_log("First enrollment: " . print_r($enrollments[0], true));
    
    // Check if courses table has matching data
    $course_check = $conn->query("
        SELECT course_id, title 
        FROM courses 
        WHERE title = '" . $enrollments[0]['course_name'] . "'
    ");
    if ($course_check) {
        $course_data = $course_check->fetch_assoc();
        error_log("Course match: " . print_r($course_data, true));
    }
}


// Get enrollment stats
$stats = [
    'total_enrollments' => 0,
    'active_enrollments' => 0,
    'completed_enrollments' => 0
];

try {
    $total_result = $conn->query("SELECT COUNT(*) as total FROM enrollments");
    if ($total_result) {
        $stats['total_enrollments'] = $total_result->fetch_assoc()['total'];
    }
    
    $active_result = $conn->query("SELECT COUNT(*) as total FROM enrollments WHERE progress_percentage > 0 AND progress_percentage < 100");
    if ($active_result) {
        $stats['active_enrollments'] = $active_result->fetch_assoc()['total'];
    }
    
    $completed_result = $conn->query("SELECT COUNT(*) as total FROM enrollments WHERE progress_percentage >= 100");
    if ($completed_result) {
        $stats['completed_enrollments'] = $completed_result->fetch_assoc()['total'];
    }
} catch (Exception $e) {
    // Silently fail
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>LearnIT - Manage Enrollments</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <style>
    :root {
      --primary: #6c63ff;
      --secondary: #4d44db;
      --accent: #ff6584;
      --dark: #2c3e50;
      --light: #f8f9fa;
    }
    
    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    }
    
    body {
      background-color: #f5f7fb;
      display: flex;
      min-height: 100vh;
    }
    
    .sidebar {
      width: 250px;
      background: var(--dark);
      color: white;
      height: 100vh;
      position: fixed;
      overflow-y: auto;
    }
    
    .sidebar-header {
      padding: 20px;
      text-align: center;
      border-bottom: 1px solid rgba(255,255,255,0.1);
    }
    
    .nav-item {
      display: block;
      padding: 15px 20px;
      color: white;
      text-decoration: none;
      transition: all 0.3s;
      border-left: 4px solid transparent;
    }
    
    .nav-item:hover, .nav-item.active {
      background: rgba(255,255,255,0.1);
      border-left: 4px solid var(--primary);
    }
    
    .nav-item i {
      margin-right: 10px;
      width: 20px;
      text-align: center;
    }
    
    .main {
      flex: 1;
      margin-left: 250px;
      padding: 20px;
    }
    
    .topbar {
      display: flex;
      justify-content: space-between;
      align-items: center;
      padding: 20px;
      background: white;
      border-radius: 10px;
      box-shadow: 0 4px 6px rgba(0,0,0,0.05);
      margin-bottom: 20px;
    }
    
    .user-info {
      display: flex;
      align-items: center;
      gap: 10px;
    }
    
    .user-info img {
      width: 40px;
      height: 40px;
      border-radius: 50%;
      object-fit: cover;
      background: #ddd;
    }
    
    .logout-btn {
      background: var(--primary);
      color: white;
      border: none;
      padding: 8px 15px;
      border-radius: 5px;
      cursor: pointer;
      transition: background 0.3s;
    }
    
    .logout-btn:hover {
      background: var(--secondary);
    }
    
    .card-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
      gap: 20px;
      margin-bottom: 30px;
    }
    
    .card {
      background: white;
      border-radius: 10px;
      padding: 20px;
      box-shadow: 0 4px 6px rgba(0,0,0,0.05);
    }
    
    .card-header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 15px;
    }
    
    .card-icon {
      width: 50px;
      height: 50px;
      border-radius: 10px;
      display: flex;
      align-items: center;
      justify-content: center;
      color: white;
      font-size: 20px;
    }
    
    .card-icon.enrollments {
      background: var(--primary);
    }
    
    .card-icon.active {
      background: #10b981;
    }
    
    .card-icon.completed {
      background: #f59e0b;
    }
    
    .card-value {
      font-size: 28px;
      font-weight: bold;
      margin-bottom: 10px;
    }
    
    .card-footer {
      color: #6b7280;
      font-size: 14px;
    }
    
    .table-container {
      background: white;
      border-radius: 10px;
      padding: 20px;
      box-shadow: 0 4px 6px rgba(0,0,0,0.05);
      margin-bottom: 20px;
    }
    
    .table-container h2 {
      margin-bottom: 15px;
      display: flex;
      align-items: center;
      justify-content: space-between;
    }
    
    table {
      width: 100%;
      border-collapse: collapse;
    }
    
    th, td {
      padding: 12px 15px;
      text-align: left;
      border-bottom: 1px solid #e5e7eb;
    }
    
    th {
      background: #f9fafb;
      font-weight: 600;
    }
    
    .action-btn {
      padding: 6px 12px;
      border: none;
      border-radius: 5px;
      cursor: pointer;
      margin-right: 5px;
      font-size: 12px;
      transition: opacity 0.3s;
    }
    
    .action-btn:hover {
      opacity: 0.8;
    }
    
    .edit-btn {
      background: var(--primary);
      color: white;
    }
    
    .delete-btn {
      background: var(--accent);
      color: white;
    }
    
    .save-btn {
      background: #10b981;
      color: white;
    }
    
    .btn-primary {
      background: var(--primary);
      color: white;
      padding: 10px 20px;
      border: none;
      border-radius: 5px;
      cursor: pointer;
      text-decoration: none;
      display: inline-block;
    }
    
    .btn-primary:hover {
      background: var(--secondary);
    }
    
    .btn-secondary {
      background: #6c757d;
      color: white;
      padding: 10px 20px;
      border: none;
      border-radius: 5px;
      cursor: pointer;
      font-size: 16px;
      text-decoration: none;
      display: inline-block;
    }
    
    .btn-secondary:hover {
      background: #5a6268;
    }
    
    .alert {
      padding: 12px;
      border-radius: 5px;
      margin-bottom: 20px;
    }
    
    .alert-success {
      background: #d1fae5;
      color: #065f46;
      border: 1px solid #a7f3d0;
    }
    
    .alert-error {
      background: #fee2e2;
      color: #b91c1c;
      border: 1px solid #fecaca;
    }
    
    .search-filter {
      display: flex;
      gap: 15px;
      margin-bottom: 20px;
      flex-wrap: wrap;
    }
    
    .search-box {
      flex: 1;
      min-width: 250px;
    }
    
    .search-box input {
      width: 100%;
      padding: 10px 15px;
      border: 1px solid #d1d5db;
      border-radius: 5px;
      font-size: 16px;
    }
    
    .filter-box {
      min-width: 150px;
    }
    
    .filter-box select {
      width: 100%;
      padding: 10px 15px;
      border: 1px solid #d1d5db;
      border-radius: 5px;
      font-size: 16px;
    }
    
    .stats-badge {
      background: #e5e7eb;
      color: #4b5563;
      padding: 4px 10px;
      border-radius: 20px;
      font-size: 12px;
      font-weight: 500;
    }
    
    .progress-bar {
      width: 100px;
      height: 8px;
      background: #e5e7eb;
      border-radius: 4px;
      display: inline-block;
      margin-right: 10px;
    }
    
    .progress-fill {
      height: 100%;
      background: var(--primary);
      border-radius: 4px;
    }
    
    .status-badge {
      padding: 5px 10px;
      border-radius: 20px;
      font-size: 12px;
      font-weight: 500;
    }
    
    .status-active {
      background: #d1fae5;
      color: #065f46;
    }
    
    .status-completed {
      background: #fef3c7;
      color: #92400e;
    }
    
    .status-pending {
      background: #fee2e2;
      color: #b91c1c;
    }
    
    .payment-badge {
      padding: 4px 8px;
      border-radius: 12px;
      font-size: 11px;
      font-weight: 500;
    }
    
    .payment-paid {
      background: #d1fae5;
      color: #065f46;
    }
    
    .payment-pending {
      background: #fef3c7;
      color: #92400e;
    }
    
    .form-control {
      padding: 6px 10px;
      border: 1px solid #d1d5db;
      border-radius: 4px;
      font-size: 14px;
      width: 80px;
    }
    
    .modal {
      display: none;
      position: fixed;
      top: 0;
      left: 0;
      width: 100%;
      height: 100%;
      background: rgba(0,0,0,0.5);
      z-index: 1000;
      justify-content: center;
      align-items: center;
    }
    
    .modal-content {
      background: white;
      border-radius: 10px;
      width: 400px;
      max-width: 90%;
      padding: 20px;
    }
    
    .modal-header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 20px;
    }
    
    .close {
      font-size: 24px;
      cursor: pointer;
    }
    
    @media (max-width: 768px) {
      .card-grid {
        grid-template-columns: 1fr;
      }
      
      .search-filter {
        flex-direction: column;
      }
      
      .search-box, .filter-box {
        min-width: 100%;
      }
    }
  </style>
</head>
<body>

  <!-- Sidebar Navigation -->
  <div class="sidebar">
    <div class="sidebar-header">
      <h2><i class="fas fa-graduation-cap"></i> LearnIT Admin</h2>
    </div>
    <a href="admin_dashboard.php" class="nav-item">
      <i class="fas fa-tachometer-alt"></i> Dashboard
    </a>
    <a href="manage_courses.php" class="nav-item">
      <i class="fas fa-book"></i> Manage Courses
    </a>
    <a href="manage_categories.php" class="nav-item">
      <i class="fas fa-tags"></i> Categories
    </a>
    <a href="students.php" class="nav-item">
      <i class="fas fa-users"></i> Students
    </a>
    <a href="enrollments.php" class="nav-item active">
      <i class="fas fa-clipboard-list"></i> Enrollments
    </a>
    <a href="manage_videos.php" class="nav-item">
      <i class="fas fa-video"></i> Manage Videos
    </a>
  </div>

  <!-- Main Content -->
  <div class="main">
    <div class="topbar">
      <h1>Manage Enrollments</h1>
      <div class="user-info">
        <img src="data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHdpZHRoPSI0MCIgaGVpZ2h0PSI0MCIgdmlld0JveD0iMCAwIDI0IDI0IiBmaWxsPSJub25lIiBzdHJva2U9ImN1cnJlbnRDb2xvciIgc3Ryb2tlLXdpZHRoPSIyIiBzdHJva2UtbGluZWNhcD0icm91bmQiIHN0cm9rZS1saNe5q9pbj0icm91bmQiPjxwYXRoIGQ9Ik0yMCAyMXYtMmE0IDQgMCAwIDAtNC00SDhhNCA0IDAgMCAwLTQgNHYyIj48L3BhdGg+PGNpcmNsZSBjeD0iMTIiIGN5PSI3IiByPSI0Ij48L2NpcmNsZT48L3N2Zz4=" alt="Admin">
        <span>Welcome, <?= htmlspecialchars($_SESSION['admin_name']) ?></span>
        <button class="logout-btn" onclick="location.href='logout.php'">
          <i class="fas fa-sign-out-alt"></i> Logout
        </button>
      </div>
    </div>

    <!-- Success/Error Messages -->
    <?php if (isset($success_message)): ?>
      <div class="alert alert-success">
        <?= $success_message ?>
      </div>
    <?php endif; ?>
    
    <?php if (isset($error_message)): ?>
      <div class="alert alert-error">
        <?= $error_message ?>
      </div>
    <?php endif; ?>

    <!-- Statistics Cards -->
    <div class="card-grid">
      <div class="card">
        <div class="card-header">
          <h3>Total Enrollments</h3>
          <div class="card-icon enrollments">
            <i class="fas fa-clipboard-list"></i>
          </div>
        </div>
        <div class="card-value"><?= number_format($stats['total_enrollments']) ?></div>
        <div class="card-footer">All course enrollments</div>
      </div>
      
      <div class="card">
        <div class="card-header">
          <h3>Active</h3>
          <div class="card-icon active">
            <i class="fas fa-chart-line"></i>
          </div>
        </div>
        <div class="card-value"><?= number_format($stats['active_enrollments']) ?></div>
        <div class="card-footer">Currently active</div>
      </div>
      
      <div class="card">
        <div class="card-header">
          <h3>Completed</h3>
          <div class="card-icon completed">
            <i class="fas fa-check-circle"></i>
          </div>
        </div>
        <div class="card-value"><?= number_format($stats['completed_enrollments']) ?></div>
        <div class="card-footer">Course completions</div>
      </div>
    </div>

    <!-- Enrollments Table -->
    <div class="table-container">
      <h2>
        <span><i class="fas fa-clipboard-list"></i> All Enrollments</span>
        <span class="stats-badge"><?= count($enrollments) ?> records</span>
      </h2>
      
      <form method="GET" class="search-filter">
        <div class="search-box">
          <input type="text" name="search" placeholder="Search students or courses..." 
                 value="<?= htmlspecialchars($search) ?>">
        </div>
        
        <div class="filter-box">
          <select name="status">
            <option value="">All Status</option>
            <option value="active" <?= $status_filter === 'active' ? 'selected' : '' ?>>Active</option>
            <option value="completed" <?= $status_filter === 'completed' ? 'selected' : '' ?>>Completed</option>
            <option value="pending" <?= $status_filter === 'pending' ? 'selected' : '' ?>>Pending</option>
          </select>
        </div>
        
        <button type="submit" class="btn-primary">
          <i class="fas fa-filter"></i> Apply Filters
        </button>
        
        <?php if (!empty($search) || !empty($status_filter)): ?>
          <a href="enrollments.php" class="btn-secondary">
            Clear Filters
          </a>
        <?php endif; ?>
      </form>
      
      <table>
        <thead>
          <tr>
            <th>Student</th>
            <th>Course</th>
            <th>Enrollment Date</th>
            <th>Progress</th>
            <th>Status</th>
            <th>Payment</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php if (!empty($enrollments)): ?>
            <?php foreach ($enrollments as $enrollment): ?>
              <tr>
                <td>
                  <div style="display: flex; align-items: center; gap: 10px;">
                    <div style="width: 35px; height: 35px; border-radius: 50%; background: var(--primary); display: flex; align-items: center; justify-content: center; color: white; font-weight: 600;">
                      <?= strtoupper(substr($enrollment['user_name'], 0, 1)) ?>
                    </div>
                    <div>
                      <div><?= htmlspecialchars($enrollment['user_name']) ?></div>
                      <small style="color: #6b7280;"><?= htmlspecialchars($enrollment['email']) ?></small>
                    </div>
                  </div>
                </td>
                <td><?= htmlspecialchars($enrollment['course_name']) ?></td>
                <td><?= date('M j, Y', strtotime($enrollment['enrollment_date'])) ?></td>
                <td>
                  <div style="display: flex; align-items: center;">
                    <div class="progress-bar">
                      <div class="progress-fill" style="width: <?= $enrollment['progress_percentage'] ?>%"></div>
                    </div>
                    <span><?= $enrollment['progress_percentage'] ?>%</span>
                  </div>
                </td>
                <td>
                  <?php if ($enrollment['progress_percentage'] >= 100): ?>
                    <span class="status-badge status-completed">Completed</span>
                  <?php elseif ($enrollment['progress_percentage'] > 0): ?>
                    <span class="status-badge status-active">Active</span>
                  <?php else: ?>
                    <span class="status-badge status-pending">Pending</span>
                  <?php endif; ?>
                </td>
                <td>
                  <?php if ($enrollment['payment_status'] > 0): ?>
                    <span class="payment-badge payment-paid">Paid</span>
                  <?php else: ?>
                    <span class="payment-badge payment-pending">Pending</span>
                  <?php endif; ?>
                </td>
                <td>
                  <form method="POST" style="display: inline;">
                    <input type="hidden" name="enrollment_id" value="<?= $enrollment['id'] ?>">
                    <input type="number" name="progress" value="<?= $enrollment['progress_percentage'] ?>" 
                           min="0" max="100" class="form-control">
                    <button type="submit" name="update_enrollment" class="action-btn save-btn">
                      <i class="fas fa-save"></i>
                    </button>
                  </form>
                  <button class="action-btn delete-btn" onclick="confirmDelete(<?= $enrollment['id'] ?>)">
                    <i class="fas fa-trash"></i>
                  </button>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php else: ?>
            <tr>
              <td colspan="7" style="text-align: center; padding: 20px;">
                <?php if (!empty($search) || !empty($status_filter)): ?>
                  No enrollments found matching your filters. 
                  <a href="enrollments.php">Clear filters</a>
                <?php else: ?>
                  No enrollments found.
                <?php endif; ?>
              </td>
            </tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <!-- Delete Confirmation Modal -->
  <div id="deleteModal" class="modal">
    <div class="modal-content">
      <div class="modal-header">
        <h3>Confirm Delete</h3>
        <span class="close" onclick="closeModal('deleteModal')">&times;</span>
      </div>
      <p>Are you sure you want to delete this enrollment record? This action cannot be undone.</p>
      <div style="display: flex; justify-content: flex-end; gap: 10px; margin-top: 20px;">
        <button class="logout-btn" onclick="closeModal('deleteModal')">Cancel</button>
        <a href="#" id="confirmDeleteBtn" class="action-btn delete-btn">Delete</a>
      </div>
    </div>
  </div>

  <script>
    function confirmDelete(enrollmentId) {
      document.getElementById('confirmDeleteBtn').href = `enrollments.php?delete_id=${enrollmentId}`;
      document.getElementById('deleteModal').style.display = 'flex';
    }
    
    function closeModal(modalId) {
      document.getElementById(modalId).style.display = 'none';
    }
    
    // Close modal when clicking outside
    window.addEventListener('click', function(event) {
      if (event.target.classList.contains('modal')) {
        event.target.style.display = 'none';
      }
    });
  </script>
</body>
</html>