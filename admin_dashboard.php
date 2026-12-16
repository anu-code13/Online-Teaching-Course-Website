<?php
require 'config.php';
if (!isset($_SESSION['admin_id'])) {
    header("Location: admin_login.php");
    exit();
}

try {
    $totalCourses = $conn->query("SELECT COUNT(*) FROM courses")->fetch_row()[0];
} catch (Exception $e) {
    $totalCourses = 0;
}

// CHANGED: Query register table instead of students
try {
    $totalStudents = $conn->query("SELECT COUNT(*) FROM register")->fetch_row()[0];
} catch (Exception $e) {
    $totalStudents = 0;
}

try {
    $revenue = $conn->query("SELECT SUM(amount) FROM payments WHERE payment_status = 'completed'")->fetch_row()[0];
} catch (Exception $e) {
    $revenue = 0;
}

try {
    $categories = $conn->query("SELECT COUNT(*) FROM categories")->fetch_row()[0];
} catch (Exception $e) {
    $categories = 0;
}

try {
    $recentCoursesResult = $conn->query("
        SELECT c.*, cat.name AS category_name 
        FROM courses c
        LEFT JOIN categories cat ON c.category_id = cat.category_id
        ORDER BY c.created_at DESC LIMIT 5
    ");
    if ($recentCoursesResult) {
        $recentCourses = $recentCoursesResult->fetch_all(MYSQLI_ASSOC);
    } else {
        $recentCourses = [];
        error_log("Courses query error: " . $conn->error);
    }
} catch (Exception $e) {
    $recentCourses = [];
    error_log("Courses query exception: " . $e->getMessage());
}

// CHANGED: Updated enrollment query to use register table
try {
    $recentEnrollmentsResult = $conn->query("
        SELECT e.*, c.title as course_name, r.user_name, r.email
        FROM enrollments e
        LEFT JOIN courses c ON e.course_id = c.course_id
        LEFT JOIN register r ON e.user_id = r.id
        ORDER BY e.enrollment_date DESC LIMIT 5
    ");
    if ($recentEnrollmentsResult) {
        $recentEnrollments = $recentEnrollmentsResult->fetch_all(MYSQLI_ASSOC);
    } else {
        $recentEnrollments = [];
        error_log("Enrollments query error: " . $conn->error);
    }
} catch (Exception $e) {
    $recentEnrollments = [];
    error_log("Enrollments query exception: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>LearnIT - Admin Dashboard</title>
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
    .card-icon.courses {
      background: var(--primary);
    }
    .card-icon.students {
      background: #10b981;
    }
    .card-icon.revenue {
      background: #f59e0b;
    }
    .card-icon.categories {
      background: var(--accent);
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
    .status-inactive {
      background: #fee2e2;
      color: #b91c1c;
    }
    .status-draft {
      background: #fef3c7;
      color: #92400e;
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
    .progress-bar {
      width: 100px;
      background: #e5e7eb;
      border-radius: 10px;
      height: 8px;
      display: inline-block;
      margin-right: 10px;
    }
    .progress-fill {
      height: 100%;
      background: var(--primary);
      border-radius: 10px;
    }
  </style>
</head>
<body>
  <div class="sidebar">
    <div class="sidebar-header">
      <h2><i class="fas fa-graduation-cap"></i> LearnIT Admin</h2>
    </div>
    <a href="admin_dashboard.php" class="nav-item active">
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
    <a href="enrollments.php" class="nav-item">
      <i class="fas fa-clipboard-list"></i> Enrollments
    </a>
    <a href="manage_videos.php" class="nav-item">
      <i class="fas fa-video"></i> Manage Videos
    </a>
    <a href="reports.php" class="nav-item">
        <i class="fas fa-chart-bar"></i> Reports
    </a>
  </div>
  <div class="main">
    <div class="topbar">
      <h1>Admin Dashboard</h1>
      <div class="user-info">
        <img src="data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHdpZHRoPSI0MCIgaGVpZ2h0PSI0MCIgdmlld0JveD0iMCAwIDI0IDI4IiBmaWxsPSJub25lIiBzdHJva2U9ImN1cnJlbnRDb2xvciIgc3Ryb2tlLXdpZHRoPSIyIiBzdHJva2UtbGluZWNhcD0icm91bmQiIHN0cm9rZS1saW5lam9pbj0icm91bmQiPjxwYXRoIGQ9Ik0yMCAyMXYtMmE4IDggMCAwIDAtOC04SDhhOCA4IDAgMCAwLTggOHYyIj48L3BhdGg+PGNpcmNsZSBjeD0iMTIiIGN5PSI5IiByPSI0Ij48L2NpcmNsZT48L3N2Zz4=" alt="Admin">
        <span>Welcome, <?= htmlspecialchars($_SESSION['admin_name']) ?></span>
        <button class="logout-btn" onclick="location.href='logout.php'">
          <i class="fas fa-sign-out-alt"></i> Logout
        </button>
      </div>
    </div>
    <div class="card-grid">
      <div class="card">
        <div class="card-header">
          <h3>Total Courses</h3>
          <div class="card-icon courses">
            <i class="fas fa-book"></i>
          </div>
        </div>
        <div class="card-value"><?= number_format($totalCourses) ?></div>
        <div class="card-footer"><?= $totalCourses > 0 ? 'Recently added' : 'No courses yet' ?></div>
      </div>
      <div class="card">
        <div class="card-header">
          <h3>Students</h3>
          <div class="card-icon students">
            <i class="fas fa-users"></i>
          </div>
        </div>
        <div class="card-value"><?= number_format($totalStudents) ?></div>
        <div class="card-footer"><?= $totalStudents > 0 ? 'Registered students' : 'No students yet' ?></div>
      </div>
      <div class="card">
        <div class="card-header">
          <h3>Revenue</h3>
          <div class="card-icon revenue">
            <i class="fas fa-rupee-sign"></i>
          </div>
        </div>
        <div class="card-value">₹<?= number_format($revenue ?? 0, 2) ?></div>
        <div class="card-footer">Completed payments</div>
      </div>
      <div class="card">
        <div class="card-header">
          <h3>Categories</h3>
          <div class="card-icon categories">
            <i class="fas fa-tags"></i>
          </div>
        </div>
        <div class="card-value"><?= number_format($categories) ?></div>
        <div class="card-footer">Course categories</div>
      </div>
    </div>
    <?php if (!empty($recentCourses)): ?>
    <div class="table-container">
      <h2><i class="fas fa-clock"></i> Recently Added Courses</h2>
      <table>
        <thead>
          <tr>
            <th>Course</th>
            <th>Category</th>
            <th>Price</th>
            <th>Duration</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($recentCourses as $course): ?>
          <tr>
            <td><?= htmlspecialchars($course['title']) ?></td>
            <td><?= htmlspecialchars($course['category_name'] ?? 'Uncategorized') ?></td>
            <td>₹<?= number_format($course['price'], 2) ?></td>
            <td><?= $course['duration_hours'] ?? 0 ?> hours</td>
            <td>
              <button class="action-btn edit-btn" 
                      onclick="location.href='edit_course.php?id=<?= $course['course_id'] ?>'">
                <i class="fas fa-edit"></i> Edit
              </button>
              <button class="action-btn delete-btn" 
                      onclick="confirmDelete(<?= $course['course_id'] ?>)">
                <i class="fas fa-trash"></i> Delete
              </button>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php else: ?>
    <div class="table-container">
      <h2><i class="fas fa-info-circle"></i> No Courses Found</h2>
      <p>There are no courses in the database yet. <a href="manage_courses.php">Add your first course</a> to get started.</p>
    </div>
    <?php endif; ?>
    <?php if (!empty($recentEnrollments)): ?>
    <div class="table-container">
      <h2><i class="fas fa-clipboard-list"></i> Recent Enrollments</h2>
      <table>
        <thead>
          <tr>
            <th>Student</th>
            <th>Course</th>
            <th>Enrollment Date</th>
            <th>Progress</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($recentEnrollments as $enrollment): ?>
          <tr>
            <!-- CHANGED: Display user_name from register table -->
            <td><?= htmlspecialchars($enrollment['user_name'] ?? 'Unknown User') ?></td>
            <td><?= htmlspecialchars($enrollment['course_name'] ?? 'Unknown Course') ?></td>
            <td><?= date('M j, Y', strtotime($enrollment['enrollment_date'])) ?></td>
            <td>
              <div class="progress-bar">
                <div class="progress-fill" style="width: <?= $enrollment['progress_percentage'] ?? 0 ?>%"></div>
              </div>
              <small><?= $enrollment['progress_percentage'] ?? 0 ?>%</small>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php endif; ?>
  </div>
  <script>
    function confirmDelete(courseId) {
      if (confirm('Are you sure you want to delete this course?')) {
        window.location.href = 'delete_course.php?id=' + courseId;
      }
    }
  </script>
</body>
</html>