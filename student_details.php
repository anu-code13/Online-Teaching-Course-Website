<?php
require 'config.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header("Location: admin_login.php");
    exit();
}

// Get student ID from URL
$student_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$student_id) {
    header("Location: students.php");
    exit();
}

// Fetch student data
$student = null;
$stmt = $conn->prepare("SELECT * FROM register WHERE id = ?");
$stmt->bind_param("i", $student_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    header("Location: students.php");
    exit();
}

$student = $result->fetch_assoc();

// Fetch student enrollments
$enrollments = [];
$enroll_stmt = $conn->prepare("
    SELECT e.*, c.title as course_name, c.price as course_price
    FROM enrollments e 
    LEFT JOIN courses c ON e.course_id = c.course_id 
    WHERE e.user_id = ? 
    ORDER BY e.enrollment_date DESC
");
$enroll_stmt->bind_param("i", $student_id);
$enroll_stmt->execute();
$enroll_result = $enroll_stmt->get_result();

if ($enroll_result) {
    $enrollments = $enroll_result->fetch_all(MYSQLI_ASSOC);
}

// Fetch student payments
$payments = [];
$payment_stmt = $conn->prepare("
    SELECT p.*, c.title as course_name
    FROM payments p 
    LEFT JOIN courses c ON p.course_id = c.course_id 
    WHERE p.user_id = ? 
    ORDER BY p.created_at DESC
");
$payment_stmt->bind_param("i", $student_id);
$payment_stmt->execute();
$payment_result = $payment_stmt->get_result();

if ($payment_result) {
    $payments = $payment_result->fetch_all(MYSQLI_ASSOC);
}

// Calculate totals
$total_enrollments = count($enrollments);
$total_payments = count($payments);
$total_spent = 0;
foreach ($payments as $payment) {
    if ($payment['payment_status'] === 'completed') {
        $total_spent += (float)$payment['amount'];
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>LearnIT - Student Details</title>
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
    
    .card-icon.students {
      background: var(--primary);
    }
    
    .card-icon.enrollments {
      background: #10b981;
    }
    
    .card-icon.payments {
      background: #f59e0b;
    }
    
    .card-icon.revenue {
      background: #ef4444;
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
      gap: 10px;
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
    
    .view-btn {
      background: var(--primary);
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
    
    .student-header {
      display: flex;
      align-items: center;
      gap: 20px;
      margin-bottom: 30px;
      background: white;
      padding: 20px;
      border-radius: 10px;
      box-shadow: 0 4px 6px rgba(0,0,0,0.05);
    }
    
    .student-avatar {
      width: 80px;
      height: 80px;
      border-radius: 50%;
      background: var(--primary);
      display: flex;
      align-items: center;
      justify-content: center;
      color: white;
      font-weight: 600;
      font-size: 32px;
    }
    
    .student-info h2 {
      margin-bottom: 5px;
      color: var(--dark);
    }
    
    .student-info p {
      color: #6b7280;
      margin-bottom: 5px;
    }
    
    .stats-badge {
      background: #e5e7eb;
      color: #4b5563;
      padding: 4px 10px;
      border-radius: 20px;
      font-size: 12px;
      font-weight: 500;
    }
    
    .status-badge {
      padding: 5px 10px;
      border-radius: 20px;
      font-size: 12px;
      font-weight: 500;
    }
    
    .status-completed {
      background: #d1fae5;
      color: #065f46;
    }
    
    .status-pending {
      background: #fef3c7;
      color: #92400e;
    }
    
    .status-failed {
      background: #fee2e2;
      color: #b91c1c;
    }
    
    @media (max-width: 768px) {
      .card-grid {
        grid-template-columns: 1fr;
      }
      
      .student-header {
        flex-direction: column;
        text-align: center;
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
    <a href="students.php" class="nav-item active">
      <i class="fas fa-users"></i> Students
    </a>
    <a href="enrollments.php" class="nav-item">
      <i class="fas fa-clipboard-list"></i> Enrollments
    </a>
    <a href="manage_videos.php" class="nav-item">
      <i class="fas fa-video"></i> Manage Videos
    </a>
  </div>

  <!-- Main Content -->
  <div class="main">
    <div class="topbar">
      <h1>Student Details</h1>
      <div class="user-info">
        <img src="data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHdpZHRoPSI0MCIgaGVpZ2h0PSI0MCIgdmlld0JveD0iMCAwIDI0IDI0IiBmaWxsPSJub25lIiBzdHJva2U9ImN1cnJlbnRDb2xvciIgc3Ryb2tlLXdpZHRoPSIyIiBzdHJva2UtbGluZWNhcD0icm91bmQiIHN0cm9rZS1saW5lam9pbj0icm91bmQiPjxwYXRoIGQ9Ik0yMCAyMXYtMmE0IDQgMCAwIDAtNC00SDhhNCA0IDAgMCAwLTQgNHYyIj48L3BhdGg+PGNpcmNsZWRjeD0iMTIiIGN5PSI3IiByPSI0Ij48L2NpcmNsZT48L3N2Zz4=" alt="Admin">
        <span>Welcome, <?= htmlspecialchars($_SESSION['admin_name']) ?></span>
        <button class="logout-btn" onclick="location.href='logout.php'">
          <i class="fas fa-sign-out-alt"></i> Logout
        </button>
      </div>
    </div>

    <!-- Back Button -->
    <div style="margin-bottom: 20px;">
      <a href="students.php" class="btn-secondary">
        <i class="fas fa-arrow-left"></i> Back to Students
      </a>
    </div>

    <!-- Student Header -->
    <div class="student-header">
      <div class="student-avatar">
        <?= strtoupper(substr($student['username'], 0, 1)) ?>
      </div>
      <div class="student-info">
        <h2><?= htmlspecialchars($student['username']) ?></h2>
        <p><?= htmlspecialchars($student['email']) ?></p>
        <p>Joined: <?= date('M j, Y', strtotime($student['created_at'])) ?></p>
      </div>
    </div>

    <!-- Statistics Cards -->
    <div class="card-grid">
      <div class="card">
        <div class="card-header">
          <h3>Enrollments</h3>
          <div class="card-icon enrollments">
            <i class="fas fa-clipboard-list"></i>
          </div>
        </div>
        <div class="card-value"><?= number_format($total_enrollments) ?></div>
        <div class="card-footer">Course enrollments</div>
      </div>
      
      <div class="card">
        <div class="card-header">
          <h3>Payments</h3>
          <div class="card-icon payments">
            <i class="fas fa-credit-card"></i>
          </div>
        </div>
        <div class="card-value"><?= number_format($total_payments) ?></div>
        <div class="card-footer">Total payments</div>
      </div>
      
      <div class="card">
        <div class="card-header">
          <h3>Total Spent</h3>
          <div class="card-icon revenue">
            <i class="fas fa-rupee-sign"></i>
          </div>
        </div>
        <div class="card-value">₹<?= number_format($total_spent, 2) ?></div>
        <div class="card-footer">Total amount spent</div>
      </div>
    </div>

    <!-- Enrollments Table -->
    <div class="table-container">
      <h2>
        <span><i class="fas fa-clipboard-list"></i> Course Enrollments</span>
        <span class="stats-badge"><?= $total_enrollments ?> enrollments</span>
      </h2>
      
      <?php if (!empty($enrollments)): ?>
        <table>
          <thead>
            <tr>
              <th>Course</th>
              <th>Enrollment Date</th>
              <th>Progress</th>
              <th>Status</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($enrollments as $enrollment): ?>
              <tr>
                <td><?= htmlspecialchars($enrollment['course_name'] ?? 'Unknown Course') ?></td>
                <td><?= date('M j, Y', strtotime($enrollment['enrollment_date'])) ?></td>
                <td>
                  <div style="display: flex; align-items: center; gap: 10px;">
                    <div style="width: 100px; height: 8px; background: #e5e7eb; border-radius: 4px;">
                      <div style="width: <?= $enrollment['progress_percentage'] ?>%; height: 100%; background: var(--primary); border-radius: 4px;"></div>
                    </div>
                    <span><?= $enrollment['progress_percentage'] ?>%</span>
                  </div>
                </td>
                <td>
                  <?php if ($enrollment['progress_percentage'] >= 100): ?>
                    <span class="status-badge status-completed">Completed</span>
                  <?php else: ?>
                    <span class="status-badge status-pending">In Progress</span>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      <?php else: ?>
        <p style="text-align: center; padding: 20px; color: #6b7280;">
          This student hasn't enrolled in any courses yet.
        </p>
      <?php endif; ?>
    </div>

    <!-- Payments Table -->
    <div class="table-container">
      <h2>
        <span><i class="fas fa-credit-card"></i> Payment History</span>
        <span class="stats-badge"><?= $total_payments ?> payments</span>
      </h2>
      
      <?php if (!empty($payments)): ?>
        <table>
          <thead>
            <tr>
              <th>Course</th>
              <th>Amount</th>
              <th>Payment Date</th>
              <th>Method</th>
              <th>Status</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($payments as $payment): ?>
              <tr>
                <td><?= htmlspecialchars($payment['course_name'] ?? 'Unknown Course') ?></td>
                <td>₹<?= number_format($payment['amount'], 2) ?></td>
                <td><?= date('M j, Y', strtotime($payment['created_at'])) ?></td>
                <td><?= htmlspecialchars(ucfirst($payment['payment_method'])) ?></td>
                <td>
                  <?php if ($payment['payment_status'] === 'completed'): ?>
                    <span class="status-badge status-completed">Completed</span>
                  <?php elseif ($payment['payment_status'] === 'pending'): ?>
                    <span class="status-badge status-pending">Pending</span>
                  <?php else: ?>
                    <span class="status-badge status-failed">Failed</span>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      <?php else: ?>
        <p style="text-align: center; padding: 20px; color: #6b7280;">
          No payment history found for this student.
        </p>
      <?php endif; ?>
    </div>
  </div>

  <script>
    // Simple JavaScript for any interactive elements
    document.addEventListener('DOMContentLoaded', function() {
      console.log('Student details page loaded');
    });
  </script>
</body>
</html>