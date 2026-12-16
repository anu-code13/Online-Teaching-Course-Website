<?php
require 'config.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header("Location: admin_login.php");
    exit();
}

// Handle student deletion
if (isset($_GET['delete_id'])) {
    $student_id = (int)$_GET['delete_id'];
    
    // Check if student has enrollments
    $check_sql = "SELECT COUNT(*) as enrollment_count FROM enrollments WHERE user_id = $student_id";
    $result = $conn->query($check_sql);
    $enrollment_count = $result->fetch_assoc()['enrollment_count'];
    
    if ($enrollment_count > 0) {
        $error_message = "Cannot delete student. They have $enrollment_count course enrollments.";
    } else {
        $delete_sql = "DELETE FROM register WHERE id = $student_id";
        if ($conn->query($delete_sql)) {
            $success_message = "Student deleted successfully!";
        } else {
            $error_message = "Error deleting student: " . $conn->error;
        }
    }
}

// Search functionality
$search = '';
if (isset($_GET['search'])) {
    $search = $conn->real_escape_string($_GET['search']);
}

// Build query with search
$where = '';
if (!empty($search)) {
    $where = "WHERE username LIKE '%$search%' OR email LIKE '%$search%'";
}

// Get all students from register table
$students = [];
try {
    $students_result = $conn->query("
        SELECT r.*, 
               (SELECT COUNT(*) FROM enrollments e WHERE e.user_id = r.id) as enrollment_count,
               (SELECT COUNT(*) FROM payments p WHERE p.user_id = r.id) as payment_count
        FROM register r 
        $where 
        ORDER BY r.date_created DESC
    ");
    
    if ($students_result) {
        $students = $students_result->fetch_all(MYSQLI_ASSOC);
    }
} catch (Exception $e) {
    $error_message = "Error fetching students: " . $e->getMessage();
}

// Get enrollment stats
$stats = [
    'total_students' => 0,
    'total_enrollments' => 0,
    'active_today' => 0
];

try {
    $stats_result = $conn->query("SELECT COUNT(*) as total FROM register");
    if ($stats_result) {
        $stats['total_students'] = $stats_result->fetch_assoc()['total'];
    }
    
    $enroll_result = $conn->query("SELECT COUNT(*) as total FROM enrollments");
    if ($enroll_result) {
        $stats['total_enrollments'] = $enroll_result->fetch_assoc()['total'];
    }
    
    $today_result = $conn->query("SELECT COUNT(DISTINCT user_id) as total FROM enrollments WHERE DATE(enrollment_date) = CURDATE()");
    if ($today_result) {
        $stats['active_today'] = $today_result->fetch_assoc()['total'];
    }
} catch (Exception $e) {
    // Silently fail - stats are not critical
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>LearnIT - Manage Students</title>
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
    
    .card-icon.active {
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
    
    .view-btn {
      background: var(--primary);
      color: white;
    }
    
    .delete-btn {
      background: var(--accent);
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
      justify-content: space-between;
      margin-bottom: 20px;
      gap: 15px;
    }
    
    .search-box {
      flex: 1;
      position: relative;
    }
    
    .search-box input {
      width: 100%;
      padding: 10px 15px 10px 40px;
      border: 1px solid #d1d5db;
      border-radius: 5px;
      font-size: 16px;
    }
    
    .search-icon {
      position: absolute;
      left: 15px;
      top: 50%;
      transform: translateY(-50%);
      color: #6b7280;
    }
    
    .stats-badge {
      background: #e5e7eb;
      color: #4b5563;
      padding: 4px 10px;
      border-radius: 20px;
      font-size: 12px;
      font-weight: 500;
    }
    
    .pagination {
      display: flex;
      justify-content: center;
      margin-top: 20px;
      gap: 10px;
    }
    
    .pagination a {
      padding: 8px 12px;
      border: 1px solid #d1d5db;
      border-radius: 5px;
      text-decoration: none;
      color: var(--dark);
    }
    
    .pagination a.active {
      background: var(--primary);
      color: white;
      border-color: var(--primary);
    }
    
    .avatar {
      width: 40px;
      height: 40px;
      border-radius: 50%;
      background: var(--primary);
      display: flex;
      align-items: center;
      justify-content: center;
      color: white;
      font-weight: 600;
      font-size: 16px;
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
    
    .student-details {
      margin-bottom: 20px;
    }
    
    .detail-item {
      display: flex;
      margin-bottom: 15px;
    }
    
    .detail-label {
      width: 120px;
      font-weight: 500;
      color: #6b7280;
    }
    
    .detail-value {
      flex: 1;
    }
    
    @media (max-width: 768px) {
      .card-grid {
        grid-template-columns: 1fr;
      }
      
      .search-filter {
        flex-direction: column;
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
      <h1>Manage Students</h1>
      <div class="user-info">
        <img src="data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHdpZHRoPSI0MCIgaGVpZ2h0PSI0MCIgdmlld0JveD0iMCAwIDI0IDI0IiBmaWxsPSJub25lIiBzdHJva2U9ImN1cnJlbnRDb2xvciIgc3Ryb2tlLXdpZHRoPSIyIiBzdHJva2UtbGluZWNhcD0icm91bmQiIHN0cm9rZS1saW5lam9pbj0icm91bmQiPjxwYXRoIGQ9Ik0yMCAyMXYtMmE0IDQgMCAwIDAtNC00SDhhNCA0IDAgMCAwLTQgNHYyIj48L3BhdGg+PGNpcmNsZSBjeD0iMTIiIGN5PSI7IiByPSI0Ij48L2NpcmNsZT48L3N2Zz4=" alt="Admin">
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
          <h3>Total Students</h3>
          <div class="card-icon students">
            <i class="fas fa-users"></i>
          </div>
        </div>
        <div class="card-value"><?= number_format($stats['total_students']) ?></div>
        <div class="card-footer">Registered students</div>
      </div>
      
      <div class="card">
        <div class="card-header">
          <h3>Total Enrollments</h3>
          <div class="card-icon enrollments">
            <i class="fas fa-clipboard-list"></i>
          </div>
        </div>
        <div class="card-value"><?= number_format($stats['total_enrollments']) ?></div>
        <div class="card-footer">Course enrollments</div>
      </div>
      
      <div class="card">
        <div class="card-header">
          <h3>Active Today</h3>
          <div class="card-icon active">
            <i class="fas fa-chart-line"></i>
          </div>
        </div>
        <div class="card-value"><?= number_format($stats['active_today']) ?></div>
        <div class="card-footer">Students active today</div>
      </div>
    </div>

    <!-- Students Table -->
    <div class="table-container">
      <h2>
        <span><i class="fas fa-users"></i> All Students</span>
        <span class="stats-badge"><?= count($students) ?> students</span>
      </h2>
      
      <div class="search-filter">
        <div class="search-box">
          <i class="fas fa-search search-icon"></i>
          <input type="text" placeholder="Search students..." id="searchInput" 
                 value="<?= htmlspecialchars($search) ?>" onkeyup="if(event.key === 'Enter') searchStudents()">
        </div>
        <button class="btn-primary" onclick="searchStudents()">
          <i class="fas fa-search"></i> Search
        </button>
      </div>
      
      <table>
        <thead>
          <tr>
            <th>Student</th>
            <th>Username</th>
            <th>Email</th>
            <th>Enrollments</th>
            <th>Joined</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php if (!empty($students)): ?>
            <?php foreach ($students as $student): ?>
              <tr>
                <td>
                  <div style="display: flex; align-items: center; gap: 10px;">
                    <div class="avatar">
                      <?= strtoupper(substr($student['user_name'], 0, 1)) ?>
                    </div>
                    <span><?= htmlspecialchars($student['user_name']) ?></span>
                  </div>
                </td>
                <td><?= htmlspecialchars($student['user_name']) ?></td>
                <td><?= htmlspecialchars($student['email']) ?></td>
                <td>
                  <span class="stats-badge"><?= $student['enrollment_count'] ?> courses</span>
                  <?php if ($student['payment_count'] > 0): ?>
                    <span class="stats-badge" style="background: #10b981; color: white;">
                      <?= $student['payment_count'] ?> payments
                    </span>
                  <?php endif; ?>
                </td>
                <td><?= date('M j, Y', strtotime($student['date_created'])) ?></td>
                <td>
                  <a href="student_details.php?id=<?= $student['id'] ?>" class="action-btn view-btn">
                    <i class="fas fa-eye"></i> View
                  </a>
                  <button class="action-btn delete-btn" onclick="confirmDelete(<?= $student['id'] ?>)">
                    <i class="fas fa-trash"></i> Delete
                  </button>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php else: ?>
            <tr>
              <td colspan="6" style="text-align: center; padding: 20px;">
                <?php if (!empty($search)): ?>
                  No students found matching "<?= htmlspecialchars($search) ?>". 
                  <a href="students.php">Clear search</a>
                <?php else: ?>
                  No students found.
                <?php endif; ?>
              </td>
            </tr>
          <?php endif; ?>
        </tbody>
      </table>
      
      <div class="pagination">
        <a href="#" class="active">1</a>
        <a href="#">2</a>
        <a href="#">3</a>
        <a href="#">Next</a>
      </div>
    </div>
  </div>

  <!-- Delete Confirmation Modal -->
  <div id="deleteModal" class="modal">
    <div class="modal-content">
      <div class="modal-header">
        <h3>Confirm Delete</h3>
        <span class="close" onclick="closeModal('deleteModal')">&times;</span>
      </div>
      <p>Are you sure you want to delete this student? This action cannot be undone.</p>
      <div style="display: flex; justify-content: flex-end; gap: 10px; margin-top: 20px;">
        <button class="logout-btn" onclick="closeModal('deleteModal')">Cancel</button>
        <a href="#" id="confirmDeleteBtn" class="action-btn delete-btn">Delete</a>
      </div>
    </div>
  </div>

  <!-- Student Details Modal -->
  <div id="studentModal" class="modal">
    <div class="modal-content">
      <div class="modal-header">
        <h3>Student Details</h3>
        <span class="close" onclick="closeModal('studentModal')">&times;</span>
      </div>
      <div id="studentDetails">
        <!-- Content will be loaded via AJAX -->
      </div>
    </div>
  </div>

  <script>
    function searchStudents() {
      const searchValue = document.getElementById('searchInput').value.trim();
      if (searchValue) {
        window.location.href = `students.php?search=${encodeURIComponent(searchValue)}`;
      } else {
        window.location.href = 'students.php';
      }
    }
    
    function viewStudent(studentId) {
      // In a real application, you would fetch this via AJAX
      // For now, we'll show a simple message
      document.getElementById('studentDetails').innerHTML = `
        <div class="student-details">
          <div class="detail-item">
            <div class="detail-label">Loading...</div>
            <div class="detail-value">Student details would be loaded here</div>
          </div>
        </div>
      `;
      document.getElementById('studentModal').style.display = 'flex';
      
      // Simulate loading (in real app, use fetch API)
      setTimeout(() => {
        document.getElementById('studentDetails').innerHTML = `
          <div class="student-details">
            <div class="detail-item">
              <div class="detail-label">Student ID:</div>
              <div class="detail-value">${studentId}</div>
            </div>
            <div class="detail-item">
              <div class="detail-label">Username:</div>
              <div class="detail-value">student_${studentId}</div>
            </div>
            <div class="detail-item">
              <div class="detail-label">Email:</div>
              <div class="detail-value">student${studentId}@example.com</div>
            </div>
            <div class="detail-item">
              <div class="detail-label">Joined:</div>
              <div class="detail-value">${new Date().toLocaleDateString()}</div>
            </div>
            <div class="detail-item">
              <div class="detail-label">Enrollments:</div>
              <div class="detail-value">3 courses</div>
            </div>
          </div>
          <div style="display: flex; justify-content: flex-end; margin-top: 20px;">
            <button class="logout-btn" onclick="closeModal('studentModal')">Close</button>
          </div>
        `;
      }, 500);
    }
    
    function confirmDelete(studentId) {
      document.getElementById('confirmDeleteBtn').href = `students.php?delete_id=${studentId}`;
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
    
    // Make search work on Enter key
    document.getElementById('searchInput').addEventListener('keypress', function(e) {
      if (e.key === 'Enter') {
        searchStudents();
      }
    });
  </script>
</body>
</html>